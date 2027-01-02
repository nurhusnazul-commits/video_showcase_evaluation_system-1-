<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\ExploreSetup;
use Cake\Http\Response;

class StudentSubmissionsController extends AppController
{
    protected ?array $allowedRoles = ['student'];

    public function initialize(): void
    {
        parent::initialize();
        $this->usePortal();
    }

    public function index(): void
    {
        $user = $this->Auth->user();

        $submissions = $this->fetchTable('StudentSubmissions')
            ->find()
            ->where(['student_id' => $user->id])
            ->orderBy(['created' => 'DESC'])
            ->all();

        (new ExploreSetup())->run();
        $published = $this->fetchTable('Projects')->find()
            ->where(['submission_id IS NOT' => null])->all()->extract('submission_id')->toList();

        $this->set(compact('submissions', 'published'));
    }

    /**
     * Consent: the student agrees to show an approved project on the public Explore page.
     */
    public function publish(?string $id = null): ?Response
    {
        (new ExploreSetup())->run();
        $submission = $this->ownSubmission($id, ['status IN' => ['Approved', 'Locked']]);
        $Projects = $this->fetchTable('Projects');

        if ($this->request->is('post')) {
            $tech = mb_substr(trim((string)$this->request->getData('tech_stack')), 0, 150);
            if ($tech === '' || !$this->request->getData('consent')) {
                $this->Flash->error('Please fill in the tech stack and tick the consent box.');
            } else {
                $user = $this->Auth->user();
                $class = $user->class_id
                    ? $this->fetchTable('StudentClasses')->find()->where(['id' => $user->class_id])->first()
                    : null;
                $project = $Projects->find()->where(['submission_id' => $submission->id])->first()
                    ?? $Projects->newEmptyEntity();
                $project->patch([
                    'submission_id' => $submission->id,
                    'title' => $submission->title,
                    'description' => $submission->description,
                    'category' => $submission->category ?: 'Other',
                    'tech_stack' => $tech,
                    'programme' => $class->programme ?? '-',
                    'class_name' => $class->name ?? null,
                    'student' => $user->name,
                    'year' => (int)($submission->created?->format('Y') ?? date('Y')),
                    'thumbnail' => 'projek/default.svg',
                    'is_published' => true,
                ], ['guard' => false]);
                $Projects->saveOrFail($project);
                $this->Auth->record('publish', 'Published a project to Explore: ' . $submission->title);
                $this->Flash->success('Your project is now on the Explore page.');

                return $this->redirect(['action' => 'index']);
            }
        }

        $this->set(compact('submission'));

        return null;
    }

    /**
     * The student takes the consent back.
     */
    public function unpublish(?string $id = null): Response
    {
        $this->request->allowMethod('post');
        (new ExploreSetup())->run();
        $submission = $this->ownSubmission($id);
        $this->fetchTable('Projects')->deleteAll(['submission_id' => $submission->id]);
        $this->Auth->record('publish', 'Removed a project from Explore: ' . $submission->title);
        $this->Flash->success('Your project was removed from the Explore page.');

        return $this->redirect(['action' => 'index']);
    }

    /**
     * One submission of the logged-in student, or a 404 for anything else.
     */
    private function ownSubmission(?string $id, array $extra = [])
    {
        return $this->fetchTable('StudentSubmissions')->find()
            ->where(['id' => (int)$id, 'student_id' => $this->Auth->user()->id] + $extra)
            ->firstOrFail();
    }

    
public function add(): ?Response
{
    $table = $this->fetchTable('StudentSubmissions');
    $submission = $table->newEmptyEntity();

    if ($this->request->is('post')) {
        $data = $this->request->getData();

        $data['student_id'] = $this->Auth->user()->id;
        $data['status'] = 'Pending';

        // Validate video URL
        $videoUrl = trim((string)($data['video_url'] ?? ''));

        if ($videoUrl !== '') {
            $scheme = strtolower((string)parse_url($videoUrl, PHP_URL_SCHEME));

            if (
                !filter_var($videoUrl, FILTER_VALIDATE_URL) ||
                !in_array($scheme, ['http', 'https'], true)
            ) {
                $this->Flash->error(
                    'Please enter a valid HTTP or HTTPS video URL.'
                );

                $this->set(compact('submission'));
                return null;
            }
        }

        $data['github_url'] = trim((string)($data['github_url'] ?? '')) ?: null;

        $uploadDirectory = WWW_ROOT . 'uploads' . DS . 'submissions' . DS;

        if (!is_dir($uploadDirectory)) {
            mkdir($uploadDirectory, 0775, true);
        }

        $uploadFields = [
            'video_file' => ['mp4', 'mov', 'avi', 'webm'],
            'document_file' => ['pdf', 'doc', 'docx'],
            'screenshot_file' => ['jpg', 'jpeg', 'png'],
        ];

        $uploadError = false;

        foreach ($uploadFields as $field => $allowedExtensions) {
            $file = $data[$field] ?? null;

            if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
                $data[$field] = null;
                continue;
            }

            if ($file->getError() !== UPLOAD_ERR_OK) {
                $uploadError = true;
                break;
            }

            $extension = strtolower(
                pathinfo($file->getClientFilename(), PATHINFO_EXTENSION)
            );

            if (!in_array($extension, $allowedExtensions, true)) {
                $uploadError = true;
                break;
            }

            $filename = bin2hex(random_bytes(16)) . '.' . $extension;

            $file->moveTo($uploadDirectory . $filename);

            $data[$field] = 'uploads/submissions/' . $filename;
        }

        if (!$uploadError) {
            $submission = $table->newEntity($data);

            if ($table->save($submission)) {
                $this->Flash->success('Project submitted successfully.');

                return $this->redirect(['action' => 'index']);
            }
        }

        $this->Flash->error(
            'Unable to submit project. Please check your uploaded files.'
        );
    }

    $this->set(compact('submission'));

    return null;
}
}