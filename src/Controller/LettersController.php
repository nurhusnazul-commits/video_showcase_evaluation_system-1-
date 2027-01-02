<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\LetterService;
use Cake\Event\EventInterface;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;

/**
 * List, download and verify appreciation letters.
 */
class LettersController extends AppController
{
    private const VALID = ['Approved', 'Locked'];

    public function beforeFilter(EventInterface $event): void
    {
        // Anyone who scans the QR code may verify. Other pages need a login.
        if ($this->request->getParam('action') !== 'verify') {
            $this->allowedRoles = ['student', 'lecturer', 'admin'];
        }
        (new LetterService())->ensureTable();
        parent::beforeFilter($event);
    }

    public function index(): void
    {
        $this->usePortal($this->Auth->user()->role === 'lecturer' ? 'lecturer_portal' : 'portal');
        $query = $this->visible()->orderBy(['Letters.created' => 'DESC']);
        $q = trim((string)$this->request->getQuery('q'));
        if ($q !== '') {
            $query->where(['OR' => [
                'Letters.ref_no LIKE' => "%$q%",
                'StudentSubmissions.title LIKE' => "%$q%",
                'Students.name LIKE' => "%$q%",
            ]]);
        }
        $this->set(['letters' => $query->all(), 'q' => $q]);
    }

    public function download(int $id): Response
    {
        $letter = $this->visible()->where(['Letters.id' => $id])->first();
        if ($letter === null) {
            throw new NotFoundException('Letter not found.');
        }
        $pdf = (new LetterService())->pdf($letter, $letter->student_submission);

        return $this->response
            ->withType('pdf')
            ->withStringBody($pdf)
            ->withDownload('appreciation-letter-' . $letter->id . '.pdf');
    }

    public function verify(string $token): void
    {
        $letter = $this->fetchTable('Letters')->find()
            ->contain(['StudentSubmissions' => ['Students']])
            ->where(['Letters.token' => $token, 'StudentSubmissions.status IN' => self::VALID])
            ->first();
        $this->viewBuilder()->disableAutoLayout();
        $this->set(compact('letter'));
    }

    /**
     * Admin: email the letter to the student again.
     */
    public function resend(int $id): Response
    {
        $this->adminPost();
        $letter = $this->visible()->where(['Letters.id' => $id])->first();
        if ($letter === null) {
            throw new NotFoundException('Letter not found.');
        }
        if ((new LetterService())->notify($letter, $letter->student_submission)) {
            $this->Auth->record('letter', "Resent letter {$letter->ref_no}");
            $this->Flash->success('The email has been sent again.');
        } else {
            $this->Flash->error('The email could not be sent.');
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Admin: delete a letter. Its QR code then shows as not valid.
     */
    public function delete(int $id): Response
    {
        $this->adminPost();
        $Letters = $this->fetchTable('Letters');
        $letter = $Letters->get($id);
        $Letters->deleteOrFail($letter);
        $this->Auth->record('letter', "Deleted letter {$letter->ref_no}");
        $this->Flash->success('The letter has been deleted.');

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Admin: create letters for approved projects that have none. No email is sent.
     */
    public function generate(): Response
    {
        $this->adminPost();
        $submissions = $this->fetchTable('StudentSubmissions')->find()
            ->where(['status IN' => self::VALID])->all();
        $Letters = $this->fetchTable('Letters');
        $service = new LetterService();
        $count = 0;
        foreach ($submissions as $submission) {
            if (!$Letters->exists(['submission_id' => $submission->id])) {
                $service->issue($submission);
                $count++;
            }
        }
        $this->Auth->record('letter', "Generated {$count} letters");
        $this->Flash->success("{$count} new letters generated.");

        return $this->redirect(['action' => 'index']);
    }

    private function adminPost(): void
    {
        $this->request->allowMethod(['post']);
        if ($this->Auth->user()->role !== 'admin') {
            throw new ForbiddenException('Admins only.');
        }
    }

    /**
     * Students see their own letters, lecturers their own classes, admin sees all.
     */
    private function visible()
    {
        $user = $this->Auth->user();
        $query = $this->fetchTable('Letters')->find()
            ->contain(['StudentSubmissions' => ['Students']])
            ->where(['StudentSubmissions.status IN' => self::VALID]);

        if ($user->role === 'student') {
            $query->where(['StudentSubmissions.student_id' => $user->id]);
        } elseif ($user->role === 'lecturer') {
            $classes = $this->fetchTable('StudentClasses')->find()
                ->select(['id'])->where(['lecturer_id' => $user->id]);
            $query->where(['Students.class_id IN' => $classes]);
        }

        return $query;
    }
}
