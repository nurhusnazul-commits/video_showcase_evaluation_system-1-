<?php
declare(strict_types=1);

namespace App\Controller;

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

        $this->set(compact('submissions'));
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

        $uploadDirectory = WWW_ROOT . 'uploads' . DS . 'submissions' . DS;

        if (!is_dir($uploadDirectory)) {
            mkdir($uploadDirectory, 0775, true);
        }

        $uploadFields = [
            'video_file' => ['mp4', 'mov', 'avi', 'webm'],
            'document_file' => ['pdf', 'doc', 'docx'],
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