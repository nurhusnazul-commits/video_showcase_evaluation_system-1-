<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Http\Response;

class StudentSubmissionChangeRequestsController extends AppController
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

        $requests = $this->fetchTable('StudentSubmissionChangeRequests')
            ->find()
            ->where([
                  'StudentSubmissionChangeRequests.student_id' => $user->id
            ])
            ->contain(['StudentSubmissions'])
            ->orderBy([
                'StudentSubmissionChangeRequests.created' => 'DESC'
         ])
            ->all();

        $this->set(compact('requests'));
    }

    public function add($submissionId = null): ?Response
    {
        $user = $this->Auth->user();

        $submissions = $this->fetchTable('StudentSubmissions');

        $submission = $submissions->find()
            ->where([
                'id' => $submissionId,
                'student_id' => $user->id,
            ])
            ->first();

        if (!$submission) {
            $this->Flash->error('Submission not found.');
            return $this->redirect(['controller' => 'StudentSubmissions', 'action' => 'index']);
        }

        $table = $this->fetchTable('StudentSubmissionChangeRequests');
        $request = $table->newEmptyEntity();

        if ($this->request->is('post')) {
            $data = $this->request->getData();

            $data['submission_id'] = $submission->id;
            $data['student_id'] = $user->id;
            $data['status'] = 'Pending';

            $request = $table->newEntity($data);

            if ($table->save($request)) {
                $this->Flash->success('Change request submitted successfully.');
                return $this->redirect(['action' => 'index']);
            }

            $this->Flash->error('Unable to submit change request.');
        }

        $this->set(compact('request', 'submission'));
        return null;
    }
}