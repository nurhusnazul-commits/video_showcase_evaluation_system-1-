<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Entity\User;
use App\Model\Table\UsersTable;
use App\Service\AccountMailer;
use App\Service\PdfReport;
use Cake\Http\Response;
use Cake\ORM\Query\SelectQuery;

/**
 * Admin: list, export, view, add, edit, approve, block and delete accounts.
 */
class UsersController extends AdminController
{
    protected array $paginate = [
        'limit' => 10,
        'sortableFields' => ['name', 'email', 'role', 'status', 'last_login'],
        'order' => ['Users.name' => 'ASC'],
    ];

    /**
     * List with search and filters. "Lecturers" in the menu is this page with ?role=lecturer.
     *
     * @return void
     */
    public function index(): void
    {
        $filters = $this->filters(['q', 'role', 'status']);
        $this->set('users', $this->paginate($this->search($filters)));
        $this->set(compact('filters'));
        $this->setOptions();
    }

    /**
     * Download the list as a PDF, with the same search and filters as the page.
     *
     * @return \Cake\Http\Response
     */
    public function exportPdf(): Response
    {
        $filters = $this->filters(['q', 'role', 'status']);
        $users = $this->search($filters)->orderBy(['Users.name' => 'ASC', 'Users.id' => 'ASC'])->all();
        $title = $filters['role'] === 'lecturer' ? 'Lecturers' : 'Users';
        $pdf = (new PdfReport())->make('Admin/Users', "$title list", [
            'users' => $users,
            'filters' => $filters,
            'roles' => UsersTable::ROLES,
            'statuses' => UsersTable::STATUSES,
        ]);
        $this->Auth->record('export', "Exported $title list to PDF ({$users->count()} rows)");

        return $this->response
            ->withType('pdf')
            ->withStringBody($pdf)
            ->withDownload(strtolower($title) . '-' . date('Y-m-d') . '.pdf');
    }

    /**
     * Users that match the search and filters. Used by the page and the PDF.
     *
     * @param array<string, string> $filters Values from filters().
     * @return \Cake\ORM\Query\SelectQuery
     */
    private function search(array $filters): SelectQuery
    {
        $query = $this->fetchTable('Users')->find()->contain(['StudentClasses', 'TaughtClasses', 'Companies']);
        if ($filters['q'] !== '') {
            $like = $this->like($filters['q']);
            $query->where(['OR' => [
                'Users.name LIKE' => $like,
                'Users.email LIKE' => $like,
                'Users.id_number LIKE' => $like,
                'Companies.name LIKE' => $like,
                'StudentClasses.name LIKE' => $like,
            ]]);
        }
        foreach (['role', 'status'] as $key) {
            if ($filters[$key] !== '') {
                $query->where(["Users.$key" => $filters[$key]]);
            }
        }

        return $query;
    }

    /**
     * @param string|null $id User ID.
     * @return void
     */
    public function view(?string $id = null): void
    {
        $user = $this->fetchTable('Users')->get(
            (int)$id,
            contain: ['StudentClasses.Lecturers', 'TaughtClasses', 'Companies'],
        );
        $logs = $this->fetchTable('ActivityLogs')->find()
            ->where(['user_id' => $user->id])->orderBy(['id' => 'DESC'])->limit(10)->all();
        $this->set(compact('user', 'logs'));
        $this->setOptions();
    }

    /**
     * @return \Cake\Http\Response|null
     */
    public function add(): ?Response
    {
        $user = $this->fetchTable('Users')->newEmptyEntity();
        $role = $this->request->getData('role') ?? $this->request->getQuery('role');
        $user->role = is_string($role) && isset(UsersTable::ROLES[$role]) ? $role : 'student';

        return $this->form($user);
    }

    /**
     * @param string|null $id User ID.
     * @return \Cake\Http\Response|null
     */
    public function edit(?string $id = null): ?Response
    {
        return $this->form($this->fetchTable('Users')->get((int)$id, contain: ['Companies']));
    }

    /**
     * Approve or reject a registration, or block / unblock an account.
     * The user gets an email when the account becomes active or the registration is rejected.
     *
     * @param string|null $id User ID.
     * @param string|null $status New status: active or blocked.
     * @return \Cake\Http\Response|null
     */
    public function status(?string $id = null, ?string $status = null): ?Response
    {
        $this->request->allowMethod('post');
        $Users = $this->fetchTable('Users');
        $user = $Users->get((int)$id);
        $back = $this->referer(['action' => 'index'], true);

        if ($user->id === $this->Auth->user()->id || !in_array($status, ['active', 'blocked'], true)) {
            $this->Flash->error('You cannot change this status.');

            return $this->redirect($back);
        }
        $wasPending = $user->status === 'pending';
        $user->status = $status;
        $Users->saveOrFail($user);

        [$action, $word] = match (true) {
            $status === 'blocked' && $wasPending => ['reject', 'Rejected'],
            $status === 'blocked' => ['block', 'Blocked'],
            $wasPending => ['approve', 'Approved'],
            default => ['unblock', 'Unblocked'],
        };
        $this->Auth->record($action, "$word {$user->name} ({$user->email})");
        if ($status === 'active' || $wasPending) {
            if ((new AccountMailer())->sendResult($user, $status === 'active')) {
                $this->Flash->success("$word {$user->name}. An email was sent to {$user->email}.");
            } else {
                $this->Flash->error("$word {$user->name}, but the email was not sent. Please tell them yourself.");
            }
        } else {
            $this->Flash->success("$word {$user->name}.");
        }

        return $this->redirect($back);
    }

    /**
     * @param string|null $id User ID.
     * @return \Cake\Http\Response|null
     */
    public function delete(?string $id = null): ?Response
    {
        $this->request->allowMethod(['post', 'delete']);
        $Users = $this->fetchTable('Users');
        $user = $Users->get((int)$id);
        // The admin who is logged in can never be deleted, so at least one admin always remains.
        if ($user->id === $this->Auth->user()->id) {
            $this->Flash->error('You cannot delete your own account.');
        } else {
            $Users->deleteOrFail($user);
            $this->Auth->record('delete', "Deleted {$user->role} {$user->name} ({$user->email})");
            $this->Flash->success("Deleted {$user->name}.");
        }

        return $this->redirect(['action' => 'index', '?' => ['role' => $user->role]]);
    }

    /**
     * Shared by add and edit.
     *
     * @param \App\Model\Entity\User $user The user.
     * @return \Cake\Http\Response|null
     */
    private function form(User $user): ?Response
    {
        $Users = $this->fetchTable('Users');
        $isNew = $user->isNew();
        if ($this->request->is(['post', 'put', 'patch'])) {
            $data = (array)$this->request->getData();
            // The role is fixed after the account is made, so its class or company data always matches.
            $data['role'] = $user->role;
            if ($user->role === 'student') {
                $data += ['class_id' => ''];
            } else {
                $data['class_id'] = null;
            }
            if ($user->role === 'company') {
                $data += ['company' => []];
            } else {
                unset($data['company']);
            }
            // On edit, an empty password means "keep the old one".
            if (!$isNew && ($data['password'] ?? '') === '') {
                unset($data['password'], $data['password_confirm']);
            }
            $user = $Users->patchEntity($user, $data, [
                'fields' => ['name', 'email', 'password', 'password_confirm', 'id_number', 'class_id', 'company'],
                'associated' => ['Companies' => ['fields' => ['name', 'registration_no', 'phone', 'address']]],
            ]);
            if ($isNew) {
                $user->status = 'active';
            }
            if ($Users->save($user)) {
                if ($user->id === $this->Auth->user()->id) {
                    // Keeps the admin logged in after changing their own password here.
                    $this->Auth->start($user);
                }
                $word = $isNew ? 'Added' : 'Updated';
                $this->Auth->record($isNew ? 'create' : 'update', "$word {$user->role} {$user->name} ({$user->email})");
                $this->Flash->success("$word {$user->name}.");

                return $this->redirect(['action' => 'view', $user->id]);
            }
            $this->Flash->error('Not saved. Please check the form.');
        }
        $classes = $this->fetchTable('StudentClasses')->find('list')->orderBy(['name' => 'ASC'])->all();
        $this->set(compact('user', 'classes'));
        $this->setOptions();

        return $this->render('form');
    }

    /**
     * Labels used by the templates.
     *
     * @return void
     */
    private function setOptions(): void
    {
        $this->set('roles', UsersTable::ROLES);
        $this->set('statuses', UsersTable::STATUSES);
    }
}
