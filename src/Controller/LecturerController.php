<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\LetterService;
use App\Service\LecturerSetup;
use Cake\Event\EventInterface;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;

class LecturerController extends AppController
{
    protected ?array $allowedRoles = ['lecturer'];

    public function initialize(): void
    {
        parent::initialize();
        $this->usePortal('lecturer_portal');
    }

    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        $user = $this->Auth->user();
        if ($user !== null && ($user->role ?? null) === 'lecturer') {
            (new LecturerSetup())->run();
        }
    }

    private function getOwnedClassOrFail(int $classId)
    {
        $lecturerId = (int)$this->Auth->user()->id;

        $class = $this->fetchTable('StudentClasses')
            ->find()
            ->where([
                'StudentClasses.id' => $classId,
                'StudentClasses.lecturer_id' => $lecturerId,
            ])
            ->first();

        if (!$class) {
            throw new NotFoundException('Kelas tidak dijumpai atau bukan milik anda.');
        }

        return $class;
    }

    private function getOwnedSubmissionOrFail(int $submissionId)
    {
        $submission = $this->fetchTable('StudentSubmissions')
            ->find()
            ->contain(['Students'])
            ->where(['StudentSubmissions.id' => $submissionId])
            ->first();

        if (!$submission) {
            throw new NotFoundException('Submission tidak dijumpai.');
        }

        $classId = $submission->student->class_id ?? null;
        if (!$classId) {
            throw new ForbiddenException('Pelajar ini tidak mempunyai kelas.');
        }

        $this->getOwnedClassOrFail((int)$classId);

        return $submission;
    }

    private function recordActivity(string $action, string $description): void
    {
        if (method_exists($this->Auth, 'record')) {
            $this->Auth->record($action, $description);
        }
    }

    /**
     * 1) Lecturer Dashboard — senarai kelas + filter + pending queue.
     */
    public function index(): void
    {
        $user = $this->Auth->user();
        $lecturerId = (int)$user->id;

        $q = trim((string)$this->request->getQuery('q', ''));
        $programme = trim((string)$this->request->getQuery('programme', ''));
        $reviewStatus = trim((string)$this->request->getQuery('review_status', ''));
        $sort = trim((string)$this->request->getQuery('sort', 'name_asc'));

        $allClasses = $this->fetchTable('StudentClasses')
            ->find()
            ->where(['StudentClasses.lecturer_id' => $lecturerId])
            ->orderBy(['StudentClasses.name' => 'ASC'])
            ->all()
            ->toList();

        $programmes = [];
        foreach ($allClasses as $c) {
            if (!empty($c->programme)) {
                $programmes[$c->programme] = $c->programme;
            }
        }
        $programmes = array_values($programmes);
        sort($programmes);

        $Users = $this->fetchTable('Users');
        $Submissions = $this->fetchTable('StudentSubmissions');

        $classStats = [];
        $filtered = [];

        foreach ($allClasses as $class) {
            $studentIds = $Users->find()
                ->select(['id'])
                ->where([
                    'Users.class_id' => $class->id,
                    'Users.role' => 'student',
                ])
                ->all()
                ->extract('id')
                ->toList();

            $total = 0;
            $pending = 0;
            $needsCorrection = 0;
            $approved = 0;
            $locked = 0;
            $latestSubmission = null;

            if (!empty($studentIds)) {
                $subs = $Submissions->find()
                    ->contain(['Students'])
                    ->where(['StudentSubmissions.student_id IN' => $studentIds])
                    ->orderBy(['StudentSubmissions.created' => 'DESC'])
                    ->all()
                    ->toList();

                $total = count($subs);

                foreach ($subs as $s) {
                    if ($latestSubmission === null) {
                        $latestSubmission = $s;
                    }
                    $st = $s->status ?? 'Pending';
                    if ($st === 'Pending') {
                        $pending++;
                    } elseif ($st === 'Needs Correction') {
                        $needsCorrection++;
                    } elseif ($st === 'Approved') {
                        $approved++;
                    } elseif ($st === 'Locked') {
                        $locked++;
                    }
                }
            }

            $pendingTotal = $pending + $needsCorrection;

            $classStats[$class->id] = [
                'students' => count($studentIds),
                'submissions' => $total,
                'pending' => $pending,
                'needs_correction' => $needsCorrection,
                'pending_total' => $pendingTotal,
                'approved' => $approved,
                'locked' => $locked,
                'latest' => $latestSubmission,
            ];

            if ($q !== '') {
                $haystack = strtolower(($class->name ?? '') . ' ' . ($class->programme ?? ''));
                if (!str_contains($haystack, strtolower($q))) {
                    continue;
                }
            }

            if ($programme !== '' && $class->programme !== $programme) {
                continue;
            }

            if ($reviewStatus === 'pending' && $pendingTotal === 0) {
                continue;
            }
            if ($reviewStatus === 'needs_correction' && $needsCorrection === 0) {
                continue;
            }
            if ($reviewStatus === 'all_reviewed' && $pendingTotal > 0) {
                continue;
            }
            if ($reviewStatus === 'locked' && $locked === 0) {
                continue;
            }

            $filtered[] = $class;
        }

        usort($filtered, function ($a, $b) use ($sort, $classStats) {
            $sa = $classStats[$a->id] ?? [];
            $sb = $classStats[$b->id] ?? [];
            switch ($sort) {
                case 'pending_desc':
                    return ($sb['pending_total'] ?? 0) <=> ($sa['pending_total'] ?? 0);
                case 'submissions_desc':
                    return ($sb['submissions'] ?? 0) <=> ($sa['submissions'] ?? 0);
                case 'students_desc':
                    return ($sb['students'] ?? 0) <=> ($sa['students'] ?? 0);
                case 'name_asc':
                default:
                    return strcasecmp($a->name ?? '', $b->name ?? '');
            }
        });

        $classes = $filtered;

        $classNames = [];
        foreach ($allClasses as $c) {
            $classNames[$c->id] = $c->name;
        }

        $allStudentIds = $Users->find()
            ->select(['id'])
            ->where([
                'Users.role' => 'student',
                'Users.class_id IN' => array_keys($classNames) ?: [0],
            ])
            ->all()
            ->extract('id')
            ->toList();

        $pendingQueue = [];
        if (!empty($allStudentIds)) {
            $pendingQueue = $Submissions->find()
                ->contain(['Students'])
                ->where([
                    'StudentSubmissions.student_id IN' => $allStudentIds,
                    'StudentSubmissions.status IN' => ['Pending', 'Needs Correction'],
                ])
                ->orderBy(['StudentSubmissions.created' => 'DESC'])
                ->limit(5)
                ->all()
                ->toList();
        }

        $this->set(compact(
            'classes',
            'classStats',
            'programmes',
            'q',
            'programme',
            'reviewStatus',
            'sort',
            'pendingQueue',
            'classNames'
        ));
    }

    /**
     * 2) Senarai submission ikut kelas + carian & filter status + category.
     */
    public function classSubmissions(int $classId): void
    {
        $class = $this->getOwnedClassOrFail($classId);

        $Users = $this->fetchTable('Users');
        $Submissions = $this->fetchTable('StudentSubmissions');

        $studentIds = $Users->find()
            ->select(['id'])
            ->where([
                'Users.class_id' => $class->id,
                'Users.role' => 'student',
            ])
            ->all()
            ->extract('id')
            ->toList();

        $q = trim((string)$this->request->getQuery('q', ''));
        $status = trim((string)$this->request->getQuery('status', ''));
        $category = trim((string)$this->request->getQuery('category', ''));

        $categories = [];
        if (!empty($studentIds)) {
            $catRows = $Submissions->find()
                ->select(['category'])
                ->distinct(['category'])
                ->where([
                    'StudentSubmissions.student_id IN' => $studentIds,
                    'StudentSubmissions.category IS NOT' => null,
                    'StudentSubmissions.category !=' => '',
                ])
                ->orderBy(['StudentSubmissions.category' => 'ASC'])
                ->all();
            foreach ($catRows as $row) {
                $categories[] = $row->category;
            }
        }

        $query = $Submissions->find()
            ->contain(['Students'])
            ->where(['StudentSubmissions.student_id IN' => $studentIds ?: [0]])
            ->orderBy(['StudentSubmissions.created' => 'DESC']);

        if ($q !== '') {
            $query->where(function ($exp) use ($q) {
                return $exp->or([
                    'StudentSubmissions.title LIKE' => "%{$q}%",
                    'StudentSubmissions.category LIKE' => "%{$q}%",
                    'Students.name LIKE' => "%{$q}%",
                ]);
            });
        }

        if ($status !== '') {
            $query->where(['StudentSubmissions.status' => $status]);
        }

        if ($category !== '') {
            $query->where(['StudentSubmissions.category' => $category]);
        }

        $submissions = $query->all();

        $this->set(compact('class', 'submissions', 'q', 'status', 'category', 'categories'));
    }

    /**
     * 3) Papar detail satu submission + history review + komen.
     */
    public function viewSubmission(int $id): void
    {
        $submission = $this->getOwnedSubmissionOrFail($id);

        $reviews = $this->fetchTable('LecturerReviews')
            ->find()
            ->contain(['Lecturers'])
            ->where(['LecturerReviews.submission_id' => $id])
            ->orderBy(['LecturerReviews.created' => 'DESC'])
            ->all();

        $comments = $this->fetchTable('LecturerComments')
            ->find()
            ->contain(['Lecturers'])
            ->where(['LecturerComments.submission_id' => $id])
            ->orderBy(['LecturerComments.created' => 'ASC'])
            ->all();

        $class = null;
        if (!empty($submission->student->class_id)) {
            $class = $this->fetchTable('StudentClasses')
                ->find()
                ->where(['StudentClasses.id' => $submission->student->class_id])
                ->first();
        }

        $this->set(compact('submission', 'reviews', 'comments', 'class'));
    }

    /**
     * 4) Review: approve atau minta pembetulan (revise).
     */
    public function review(int $id): Response
    {
        $this->request->allowMethod(['post']);

        $submission = $this->getOwnedSubmissionOrFail($id);

        if (($submission->status ?? '') === 'Locked') {
            $this->Flash->error('Projek ini telah dikunci (Locked) dan tidak boleh direview.');
            return $this->redirect(['action' => 'viewSubmission', $id]);
        }

        $decision = (string)$this->request->getData('decision');
        $comment = trim((string)$this->request->getData('comment'));

        if (!in_array($decision, ['approve', 'revise'], true)) {
            $this->Flash->error('Keputusan review tidak sah.');
            return $this->redirect(['action' => 'viewSubmission', $id]);
        }

        if ($decision === 'revise' && $comment === '') {
            $this->Flash->error('Sila tulis komen mengapa pembetulan diperlukan.');
            return $this->redirect(['action' => 'viewSubmission', $id]);
        }

        $Reviews = $this->fetchTable('LecturerReviews');
        $Submissions = $this->fetchTable('StudentSubmissions');

        $review = $Reviews->newEntity([
            'submission_id' => $submission->id,
            'lecturer_id' => (int)$this->Auth->user()->id,
            'decision' => $decision,
            'comment' => $comment,
        ]);

        if ($review->hasErrors()) {
            $this->Flash->error('Gagal menyimpan review.');
            return $this->redirect(['action' => 'viewSubmission', $id]);
        }

        $Reviews->save($review);

        if ($decision === 'approve') {
            $submission->status = 'Approved';
            $submission->lecturer_comment = $comment !== '' ? $comment : $submission->lecturer_comment;
            $this->recordActivity('review', "Approved submission #{$submission->id}");
            $this->Flash->success('Projek telah diluluskan (Approved).');
        } else {
            $submission->status = 'Needs Correction';
            $submission->lecturer_comment = $comment;
            $this->recordActivity('review', "Requested correction for submission #{$submission->id}");
            $this->Flash->success('Permintaan pembetulan dihantar (Needs Correction).');
        }

        // Create and email the appreciation letter after approval.
        if ($Submissions->save($submission) && $decision === 'approve') {
            try {
                $letters = new LetterService();
                $letter = $letters->issue($submission);
                if ($letters->notify($letter, $submission)) {
                    $this->Flash->success("Letter {$letter->ref_no} has been emailed to the student.");
                } else {
                    $this->Flash->error("Letter {$letter->ref_no} was created, but the email could not be sent.");
                }
                $this->recordActivity('letter', "Issued letter {$letter->ref_no}");
            } catch (\Throwable $error) {
                \Cake\Log\Log::error('Letter not created: ' . $error->getMessage());
                $this->Flash->error('The project was approved, but the letter could not be created.');
            }
        }

        return $this->redirect(['action' => 'viewSubmission', $id]);
    }

    /**
     * 5) Lock projek — hanya selepas status Approved.
     */
    public function lock(int $id): Response
    {
        $this->request->allowMethod(['post']);

        $submission = $this->getOwnedSubmissionOrFail($id);
        $Submissions = $this->fetchTable('StudentSubmissions');

        if (($submission->status ?? '') === 'Locked') {
            $this->Flash->error('Projek telah pun dikunci.');
            return $this->redirect(['action' => 'viewSubmission', $id]);
        }

        if (($submission->status ?? '') !== 'Approved') {
            $this->Flash->error('Hanya projek berstatus Approved boleh dikunci.');
            return $this->redirect(['action' => 'viewSubmission', $id]);
        }

        $submission->status = 'Locked';
        $Submissions->save($submission);

        $this->fetchTable('LecturerReviews')->save(
            $this->fetchTable('LecturerReviews')->newEntity([
                'submission_id' => $submission->id,
                'lecturer_id' => (int)$this->Auth->user()->id,
                'decision' => 'lock',
                'comment' => 'Project locked after approval.',
            ])
        );

        $this->recordActivity('lock', "Locked submission #{$submission->id}");
        $this->Flash->success('Projek berjaya dikunci (Locked).');

        return $this->redirect(['action' => 'viewSubmission', $id]);
    }

    /**
     * 6) Tambah komen pada submission.
     */
    public function addComment(int $id): Response
    {
        $this->request->allowMethod(['post']);

        $submission = $this->getOwnedSubmissionOrFail($id);

        if (($submission->status ?? '') === 'Locked') {
            $this->Flash->error('Projek telah dikunci. Komen tidak dibenarkan.');
            return $this->redirect(['action' => 'viewSubmission', $id]);
        }

        $commentText = trim((string)$this->request->getData('comment'));

        if ($commentText === '') {
            $this->Flash->error('Komen tidak boleh kosong.');
            return $this->redirect(['action' => 'viewSubmission', $id]);
        }

        $Comments = $this->fetchTable('LecturerComments');
        $entity = $Comments->newEntity([
            'submission_id' => $submission->id,
            'lecturer_id' => (int)$this->Auth->user()->id,
            'comment' => $commentText,
        ]);

        if (!$entity->hasErrors()) {
            $Comments->save($entity);
            $this->recordActivity('comment', "Commented on submission #{$submission->id}");
            $this->Flash->success('Komen berjaya ditambah.');
        } else {
            $this->Flash->error('Gagal menyimpan komen.');
        }

        return $this->redirect(['action' => 'viewSubmission', $id]);
    }

    /**
     * 7) Padam komen sendiri.
     */
    public function deleteComment(int $id): Response
    {
        $this->request->allowMethod(['post']);

        $Comments = $this->fetchTable('LecturerComments');
        $comment = $Comments->find()
            ->where(['LecturerComments.id' => $id])
            ->first();

        if (!$comment) {
            throw new NotFoundException('Komen tidak dijumpai.');
        }

        $submission = $this->getOwnedSubmissionOrFail((int)$comment->submission_id);

        if (($submission->status ?? '') === 'Locked') {
            $this->Flash->error('Projek telah dikunci.');
            return $this->redirect(['action' => 'viewSubmission', $submission->id]);
        }

        if ((int)$comment->lecturer_id !== (int)$this->Auth->user()->id) {
            throw new ForbiddenException('Anda hanya boleh memadam komen anda sendiri.');
        }

        $Comments->delete($comment);
        $this->recordActivity('comment', "Deleted comment #{$id}");
        $this->Flash->success('Komen berjaya dipadam.');

        return $this->redirect(['action' => 'viewSubmission', $submission->id]);
    }

    /**
     * 8) Student Roster — pantau semua pelajar dalam kelas lecturer ini.
     */
    public function roster(): void
    {
        $lecturerId = (int)$this->Auth->user()->id;
        $Classes = $this->fetchTable('StudentClasses');
        $Users = $this->fetchTable('Users');
        $Submissions = $this->fetchTable('StudentSubmissions');

        $classes = $Classes->find()
            ->where(['StudentClasses.lecturer_id' => $lecturerId])
            ->orderBy(['StudentClasses.name' => 'ASC'])
            ->all()
            ->toList();

        $classMap = [];
        foreach ($classes as $c) {
            $classMap[$c->id] = $c;
        }
        $classIds = array_keys($classMap);

        $students = [];
        if (!empty($classIds)) {
            $students = $Users->find()
                ->where([
                    'Users.role' => 'student',
                    'Users.class_id IN' => $classIds,
                ])
                ->orderBy(['Users.class_id' => 'ASC', 'Users.name' => 'ASC'])
                ->all()
                ->toList();
        }

        $studentIds = array_map(fn($s) => $s->id, $students);
        $subsByStudent = [];
        if (!empty($studentIds)) {
            $subs = $Submissions->find()
                ->where(['StudentSubmissions.student_id IN' => $studentIds])
                ->orderBy(['StudentSubmissions.created' => 'DESC'])
                ->all()
                ->toList();
            foreach ($subs as $s) {
                $subsByStudent[$s->student_id][] = $s;
            }
        }

        $rosterStats = [];
        foreach ($students as $stu) {
            $list = $subsByStudent[$stu->id] ?? [];
            $counts = [
                'total' => count($list),
                'pending' => 0,
                'needs_correction' => 0,
                'approved' => 0,
                'locked' => 0,
                'latest' => null,
            ];
            foreach ($list as $s) {
                if ($counts['latest'] === null) {
                    $counts['latest'] = $s;
                }
                $st = $s->status ?? 'Pending';
                if ($st === 'Pending') {
                    $counts['pending']++;
                } elseif ($st === 'Needs Correction') {
                    $counts['needs_correction']++;
                } elseif ($st === 'Approved') {
                    $counts['approved']++;
                } elseif ($st === 'Locked') {
                    $counts['locked']++;
                }
            }
            $rosterStats[$stu->id] = $counts;
        }

        $this->set(compact('classes', 'classMap', 'students', 'rosterStats'));
    }

    /**
     * 9) Reports & Export PDF — ringkasan setiap kelas.
     */
    public function reports(): void
    {
        $lecturerId = (int)$this->Auth->user()->id;
        $Users = $this->fetchTable('Users');
        $Submissions = $this->fetchTable('StudentSubmissions');

        $classes = $this->fetchTable('StudentClasses')
            ->find()
            ->where(['StudentClasses.lecturer_id' => $lecturerId])
            ->orderBy(['StudentClasses.name' => 'ASC'])
            ->all()
            ->toList();

        $classStats = [];
        foreach ($classes as $class) {
            $studentIds = $Users->find()
                ->select(['id'])
                ->where([
                    'Users.class_id' => $class->id,
                    'Users.role' => 'student',
                ])
                ->all()
                ->extract('id')
                ->toList();

            $total = 0;
            $pending = 0;
            $needsCorrection = 0;
            $approved = 0;
            $locked = 0;

            if (!empty($studentIds)) {
                $subs = $Submissions->find()
                    ->where(['StudentSubmissions.student_id IN' => $studentIds])
                    ->all()
                    ->toList();

                $total = count($subs);
                foreach ($subs as $s) {
                    $st = $s->status ?? 'Pending';
                    if ($st === 'Pending') {
                        $pending++;
                    } elseif ($st === 'Needs Correction') {
                        $needsCorrection++;
                    } elseif ($st === 'Approved') {
                        $approved++;
                    } elseif ($st === 'Locked') {
                        $locked++;
                    }
                }
            }

            $classStats[$class->id] = [
                'students' => count($studentIds),
                'submissions' => $total,
                'pending' => $pending,
                'needs_correction' => $needsCorrection,
                'pending_total' => $pending + $needsCorrection,
                'approved' => $approved,
                'locked' => $locked,
            ];
        }

        $this->set(compact('classes', 'classStats'));
    }

    /**
     * 10) My Account — kekal dalam Lecturer Portal layout.
     */
    public function account(): ?Response
    {
        $authUser = $this->Auth->user();
        $Users = $this->fetchTable('Users');
        $entity = $Users->get($authUser->id);

        if ($this->request->is(['post', 'put'])) {
            $current = (string)$this->request->getData('current_password');
            $new = (string)$this->request->getData('new_password');
            $confirm = (string)$this->request->getData('new_password_again');

            $valid = password_verify($current, (string)$entity->password);
            if (!$valid && method_exists($Users, 'checkPassword')) {
                $valid = $Users->checkPassword($entity, $current);
            }

            if (!$valid) {
                $this->Flash->error('Current password is incorrect.');
            } elseif (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) {
                $this->Flash->error('New password must be at least 8 characters, with a letter and a number.');
            } elseif ($new !== $confirm) {
                $this->Flash->error('New password and confirmation do not match.');
            } else {
                $entity->password = $new;
                if ($Users->save($entity)) {
                    $this->Flash->success('Password changed successfully.');
                    return $this->redirect(['action' => 'account']);
                }
                $this->Flash->error('Could not save new password.');
            }
        }

        $this->set(compact('entity'));
        return null;
    }

    /**
     * 11) Export laporan kelas ke PDF (print-ready Chrome).
     */
    public function exportPdf(int $classId): void
    {
        $class = $this->getOwnedClassOrFail($classId);

        $Users = $this->fetchTable('Users');
        $Submissions = $this->fetchTable('StudentSubmissions');

        $studentIds = $Users->find()
            ->select(['id'])
            ->where([
                'Users.class_id' => $class->id,
                'Users.role' => 'student',
            ])
            ->all()
            ->extract('id')
            ->toList();

        $submissions = $Submissions->find()
            ->contain(['Students'])
            ->where(['StudentSubmissions.student_id IN' => $studentIds ?: [0]])
            ->orderBy(['StudentSubmissions.created' => 'DESC'])
            ->all();

        $this->viewBuilder()->disableAutoLayout();
        $this->set(compact('class', 'submissions'));
    }
}