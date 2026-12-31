<?php
declare(strict_types=1);

namespace App\Controller\Component;

use App\Model\Entity\User;
use App\Service\AccountSetup;
use Cake\Controller\Component;
use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * Login, logout, "who is logged in" and the activity log.
 *
 * In any controller: $this->Auth->user() and $this->Auth->record('upload', 'Uploaded a video').
 */
class AuthComponent extends Component
{
    use LocatorAwareTrait;

    /**
     * The first page each role sees after login.
     */
    public const HOME = [
        'admin' => ['prefix' => 'Admin', 'controller' => 'Dashboard', 'action' => 'index'],
        'lecturer' => ['prefix' => false, 'controller' => 'Dashboard', 'action' => 'index'],
        'student' => ['prefix' => false, 'controller' => 'Dashboard', 'action' => 'index'],
        'company' => ['prefix' => false, 'controller' => 'Projects', 'action' => 'index'],
    ];

    private const MAX_ATTEMPTS = 5;
    private const LOCK_MINUTES = 15;
    private const DUMMY_HASH = '$2y$10$3se/DsmcFaHoJBS6Zl43PeD/5dixOKI1vxgmjyqGyg8hbnPR4FsfS';

    private ?User $user = null;
    private bool $loaded = false;

    /**
     * The logged-in user, or null for a visitor.
     *
     * Read from the database on every request, so blocking an account or changing
     * its password logs that person out at once.
     *
     * @return \App\Model\Entity\User|null
     */
    public function user(): ?User
    {
        if ($this->loaded) {
            return $this->user;
        }
        $this->loaded = true;
        $session = $this->getController()->getRequest()->getSession();
        $saved = $session->read('Auth');
        if (!is_array($saved) || !isset($saved['id'], $saved['key'])) {
            return null;
        }
        (new AccountSetup())->run();
        /** @var \App\Model\Entity\User|null $user */
        $user = $this->fetchTable('Users')->find()->where(['id' => $saved['id'], 'status' => 'active'])->first();
        if ($user === null || !hash_equals($this->key($user), $saved['key'])) {
            $session->delete('Auth');

            return null;
        }

        return $this->user = $user;
    }

    /**
     * Check the email and password, and start the session if they are right.
     *
     * @param string $email Email typed by the user.
     * @param string $password Password typed by the user.
     * @return string|null Error message, or null when the login worked.
     */
    public function login(string $email, string $password): ?string
    {
        (new AccountSetup())->run();
        $email = mb_substr(mb_strtolower(trim($email)), 0, 150);
        $ip = $this->getController()->getRequest()->clientIp();
        $Attempts = $this->fetchTable('LoginAttempts');
        $limit = DateTime::now()->subMinutes(self::LOCK_MINUTES);
        $Attempts->deleteAll(['created <' => $limit]);

        if ($Attempts->find()->where(['email' => $email, 'ip' => $ip])->count() >= self::MAX_ATTEMPTS) {
            return sprintf('Too many failed logins. Please try again in %d minutes.', self::LOCK_MINUTES);
        }

        /** @var \App\Model\Entity\User|null $user */
        $user = $this->fetchTable('Users')->find()->where(['email' => $email])->first();

        // An unknown email is checked against a dummy hash, so it takes as long as a wrong password.
        $hash = $user->password ?? self::DUMMY_HASH;
        if (!password_verify($password, $hash) || $user === null) {
            $attempt = $Attempts->newEmptyEntity();
            $attempt->patch(['email' => $email, 'ip' => $ip], ['guard' => false]);
            $Attempts->saveOrFail($attempt);
            $this->record('login_failed', 'Failed login for ' . $email, $user);

            return 'Wrong email or password.';
        }

        // Only told to someone who knows the password.
        if ($user->status === 'pending') {
            return 'Your account is waiting for admin approval.';
        }
        if ($user->status !== 'active') {
            return 'Your account has been blocked. Please contact the admin.';
        }

        $Attempts->deleteAll(['email' => $email, 'ip' => $ip]);
        $user->last_login = DateTime::now();
        $this->fetchTable('Users')->saveOrFail($user);
        $this->start($user);
        $this->record('login', 'Logged in');

        return null;
    }

    /**
     * Put the user in a new session. Also called after a password change.
     *
     * @param \App\Model\Entity\User $user The user.
     * @return void
     */
    public function start(User $user): void
    {
        $session = $this->getController()->getRequest()->getSession();
        // A new session ID stops session fixation.
        $session->renew();
        $session->write('Auth', ['id' => $user->id, 'key' => $this->key($user)]);
        $this->user = $user;
        $this->loaded = true;
    }

    /**
     * Log out and clear the whole session.
     *
     * @return void
     */
    public function logout(): void
    {
        if ($this->user()) {
            $this->record('logout', 'Logged out');
        }
        $this->getController()->getRequest()->getSession()->destroy();
        $this->user = null;
        $this->loaded = true;
    }

    /**
     * Add one line to the activity log.
     *
     * @param string $action Short name, for example "create".
     * @param string $description What happened.
     * @param \App\Model\Entity\User|null $user Who did it. Default: the logged-in user.
     * @return void
     */
    public function record(string $action, string $description, ?User $user = null): void
    {
        $user ??= $this->user();
        $Logs = $this->fetchTable('ActivityLogs');
        $log = $Logs->newEmptyEntity();
        $log->patch([
            'user_id' => $user?->id,
            // The name is copied so the log still makes sense after the user is deleted.
            'user_name' => $user->name ?? 'Visitor',
            'action' => $action,
            'description' => mb_substr($description, 0, 255),
            'ip' => $this->getController()->getRequest()->clientIp(),
        ], ['guard' => false]);
        $Logs->saveOrFail($log);
    }

    /**
     * A value that changes when the password changes, so old sessions stop working.
     *
     * @param \App\Model\Entity\User $user The user.
     * @return string
     */
    private function key(User $user): string
    {
        return hash('sha256', $user->password);
    }
}
