<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Http\Response;

/**
 * First page after login for lecturers and students.
 * The other modules (upload, evaluation) can add their links to templates/Dashboard/index.php.
 */
class DashboardController extends AppController
{
    protected ?array $allowedRoles = ['lecturer', 'student'];

    /**
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();
        $this->usePortal();
    }

    /**
     * A lecturer sees their classes; a student sees their own class.
     *
     * @return \Cake\Http\Response|null
     */
    public function index(): ?Response
    {
        $user = $this->Auth->user();

        // Lecturer terus pergi ke Lecturer Dashboard (/lecturer)
        if ($user !== null && $user->role === 'lecturer') {
            return $this->redirect(['controller' => 'Lecturer', 'action' => 'index']);
        }

        $classes = $this->fetchTable('StudentClasses')->find()
            ->contain(['Lecturers', 'Students' => [
                // Only approved students are shown.
                'conditions' => ['Students.status' => 'active'],
                'sort' => ['Students.name' => 'ASC'],
            ]])
            ->where($user->role === 'lecturer'
                ? ['StudentClasses.lecturer_id' => $user->id]
                : ['StudentClasses.id' => $user->class_id ?? 0])
            ->orderBy(['StudentClasses.name' => 'ASC'])
            ->all();
        $this->set(compact('classes'));

        return null;
    }
}