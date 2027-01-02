<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Entity\User;
use App\Service\AccountSetup;
use App\Service\PasswordReset;
use Cake\Http\Response;

/**
 * Login, logout, registration, "Forgot password" and "My account".
 */
class UsersController extends AppController
{
    /**
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();
        $public = ['login', 'register', 'logout', 'forgotPassword', 'resetPassword'];
        if (in_array($this->request->getParam('action'), $public, true)) {
            $this->usePortal('auth');
        } else {
            // Everything else here needs a login.
            $this->allowedRoles = [];
            $this->usePortal();
        }
    }

    /**
     * One login page for everybody. The role comes from the account, then opens the right page.
     *
     * @return \Cake\Http\Response|null
     */
    public function login(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $user = $this->Auth->user();
        if ($user) {
            return $this->redirect($this->Auth::HOME[$user->role]);
        }

        if ($this->request->is('post')) {
            $email = $this->request->getData('email');
            $password = $this->request->getData('password');
            if (!is_string($email) || !is_string($password) || trim($email) === '' || $password === '') {
                $error = 'Please enter your email and password.';
            } else {
                $error = $this->Auth->login($email, $password);
            }
            if ($error === null) {
                return $this->redirect($this->safeTarget() ?? $this->Auth::HOME[$this->Auth->user()->role]);
            }
            $this->Flash->error($error);
        }

        return null;
    }

    /**
     * Log out. POST only, so another website cannot log people out with a link.
     *
     * @return \Cake\Http\Response|null
     */
    public function logout(): ?Response
    {
        $this->request->allowMethod('post');
        $this->Auth->logout();
        $this->Flash->success('You have been logged out.');

        return $this->redirect(['action' => 'login']);
    }

    /**
     * Student registration, or company registration with ?type=company.
     * The account stays "pending" until an admin approves it.
     *
     * @return \Cake\Http\Response|null
     */
    public function register(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        $current = $this->Auth->user();
        if ($current) {
            return $this->redirect($this->Auth::HOME[$current->role]);
        }
        (new AccountSetup())->run();

        // Only these two types can register. Lecturers and admins are added by an admin.
        $type = $this->request->getQuery('type') === 'company' ? 'company' : 'student';
        $Users = $this->fetchTable('Users');
        $user = $Users->newEmptyEntity();
        if ($this->request->is('post')) {
            $user = $this->newAccount($type);
            if ($Users->save($user)) {
                $name = $type === 'company' ? $user->company->name : $user->name;
                $this->Auth->record('register', "Registered $type $name", $user);
                $this->Flash->success('Registration sent. We will email you after the admin checks it.');

                return $this->redirect(['action' => 'login']);
            }
            $this->Flash->error('Registration not sent. Please check the form.');
        }
        $classes = $this->fetchTable('StudentClasses')->find('list')->orderBy(['name' => 'ASC'])->all();
        $this->set(compact('user', 'type', 'classes'));

        return null;
    }

    /**
     * Build a pending account from the registration form.
     * Role and status are set here, never by the visitor.
     *
     * @param string $type "student" or "company".
     * @return \App\Model\Entity\User
     */
    private function newAccount(string $type): User
    {
        $fields = ['name', 'email', 'password', 'password_confirm'];
        $fields = array_merge($fields, $type === 'student' ? ['id_number', 'class_id'] : ['company']);
        $data = array_intersect_key((array)$this->request->getData(), array_flip($fields));
        // Missing fields become empty, so they show a normal error message.
        $data += $type === 'student' ? ['id_number' => '', 'class_id' => ''] : ['company' => []];
        $data['role'] = $type;

        /** @var \App\Model\Entity\User $user */
        $user = $this->fetchTable('Users')->newEntity($data, [
            'validate' => 'register',
            'fields' => $fields,
            'associated' => ['Companies' => ['fields' => ['name', 'registration_no', 'phone', 'address']]],
        ]);
        $user->role = $type;
        $user->status = 'pending';

        return $user;
    }

    /**
     * "Forgot password": email a link for choosing a new password.
     *
     * @return \Cake\Http\Response|null
     */
    public function forgotPassword(): ?Response
    {
        $this->request->allowMethod(['get', 'post']);
        (new AccountSetup())->run();
        if (!$this->request->is('post')) {
            return null;
        }

        $email = $this->request->getData('email');
        if (!is_string($email) || trim($email) === '') {
            $this->Flash->error('Please enter your email.');

            return null;
        }
        $user = (new PasswordReset())->request($email);
        if ($user) {
            $this->Auth->record('reset_request', 'Asked for a password reset link', $user);
        }
        // The same message every time, so nobody can use this page to find out who has an account.
        $this->Flash->success(
            'If this email has an active account, a link is on its way. Check Spam too. No email? Ask the admin.',
        );

        return $this->redirect(['action' => 'login']);
    }

    /**
     * Open the link from the email and choose a new password.
     *
     * @param string|null $token Secret code from the link.
     * @return \Cake\Http\Response|null
     */
    public function resetPassword(?string $token = null): ?Response
    {
        $this->request->allowMethod(['get', 'post', 'put', 'patch']);
        (new AccountSetup())->run();
        // The address of this page is secret: do not keep it or tell it to other websites.
        $this->response = $this->response->withDisabledCache()->withHeader('Referrer-Policy', 'no-referrer');

        $resets = new PasswordReset();
        $reset = $resets->find((string)$token);
        if ($reset === null) {
            $this->Flash->error('This link was already used or has expired. Please ask for a new one.');

            return $this->redirect(['action' => 'forgotPassword']);
        }

        /** @var \App\Model\Entity\User $user */
        $user = $reset->user;
        if ($this->request->is(['post', 'put', 'patch'])) {
            $this->fetchTable('Users')->patchEntity($user, [
                'password' => $this->request->getData('password') ?? '',
                'password_confirm' => $this->request->getData('password_confirm') ?? '',
            ], ['validate' => 'password', 'fields' => ['password', 'password_confirm']]);
            if (!$user->hasErrors()) {
                if ($resets->finish($reset, $user)) {
                    $this->Auth->record('password', 'Set a new password with a reset link', $user);
                    $this->Flash->success('Your password has been changed. Please log in.');

                    return $this->redirect(['action' => 'login']);
                }
                $this->Flash->error('This link was already used. Please ask for a new one.');

                return $this->redirect(['action' => 'forgotPassword']);
            }
            $this->Flash->error('Password not changed. Please check the form.');
        }
        $this->set(compact('user'));

        return null;
    }

    /**
     * Own details and password change.
     *
     * @return \Cake\Http\Response|null
     */
    public function account(): ?Response
    {
        $Users = $this->fetchTable('Users');
        $user = $Users->get($this->Auth->user()->id, contain: ['StudentClasses.Lecturers', 'Companies']);

        if ($this->request->is(['post', 'put', 'patch'])) {
            $current = $this->request->getData('current_password');
            if (!is_string($current) || !password_verify($current, $user->password)) {
                $user->setError('current_password', 'The current password is wrong.');
            } else {
                $Users->patchEntity($user, [
                    'password' => $this->request->getData('password') ?? '',
                    'password_confirm' => $this->request->getData('password_confirm') ?? '',
                ], ['validate' => 'password']);
                if ($Users->save($user)) {
                    $this->Auth->start($user);
                    $this->Auth->record('password', 'Changed own password');
                    $this->Flash->success('Your password has been changed.');

                    return $this->redirect(['action' => 'account']);
                }
            }
            $this->Flash->error('Password not changed. Please check the form.');
        }
        $this->set(compact('user'));

        return null;
    }

    /**
     * The page the user wanted before login. Only paths inside this system are accepted.
     *
     * @return string|null
     */
    private function safeTarget(): ?string
    {
        $target = $this->request->getQuery('redirect');
        if (!is_string($target) || !preg_match('#^/(?![/\\\\])[^\\\\\x00-\x20]*$#D', $target)) {
            return null;
        }

        return $target;
    }
}
