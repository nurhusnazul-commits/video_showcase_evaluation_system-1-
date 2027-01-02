<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Entity\User;
use Cake\Datasource\EntityInterface;
use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * Makes, checks and uses the links for "Forgot password".
 */
class PasswordReset
{
    use LocatorAwareTrait;

    /**
     * How long a link works.
     */
    public const MINUTES = 60;

    /**
     * One account can ask for a new link once in this time, so nobody can fill an inbox.
     */
    private const WAIT_MINUTES = 2;

    /**
     * Email a link if the address belongs to an active account.
     *
     * @param string $email Email typed by the visitor.
     * @return \App\Model\Entity\User|null The user, only when an email was sent.
     */
    public function request(string $email): ?User
    {
        $email = mb_substr(mb_strtolower(trim($email)), 0, 150);
        /** @var \App\Model\Entity\User|null $user */
        $user = $this->fetchTable('Users')->find()->where(['email' => $email, 'status' => 'active'])->first();
        if ($user === null) {
            return null;
        }

        $Resets = $this->fetchTable('PasswordResets');
        $recent = DateTime::now()->subMinutes(self::WAIT_MINUTES);
        if ($Resets->exists(['user_id' => $user->id, 'created >' => $recent])) {
            return null;
        }

        // Only the newest link works.
        $Resets->deleteAll(['user_id' => $user->id]);
        $token = bin2hex(random_bytes(32));
        $reset = $Resets->newEmptyEntity();
        $reset->patch(['user_id' => $user->id, 'token_hash' => $this->hash($token)], ['guard' => false]);
        $Resets->saveOrFail($reset);

        if (!(new AccountMailer())->sendReset($user, $token)) {
            // Lets the user try again at once.
            $Resets->deleteOrFail($reset);

            return null;
        }

        return $user;
    }

    /**
     * Find the open link for a code.
     *
     * @param string $token Code from the link.
     * @return \Cake\Datasource\EntityInterface|null The link with its user, or null if it is wrong, used or too old.
     */
    public function find(string $token): ?EntityInterface
    {
        return $this->fetchTable('PasswordResets')->find()
            ->contain(['Users'])
            ->where([
                'PasswordResets.token_hash' => $this->hash($token),
                'PasswordResets.created >' => DateTime::now()->subMinutes(self::MINUTES),
                'Users.status' => 'active',
            ])
            ->first();
    }

    /**
     * Save the new password and close the link.
     *
     * @param \Cake\Datasource\EntityInterface $reset The link, from find().
     * @param \App\Model\Entity\User $user The user, with the new password already checked.
     * @return bool False when the link was used a moment ago.
     */
    public function finish(EntityInterface $reset, User $user): bool
    {
        $Resets = $this->fetchTable('PasswordResets');

        return (bool)$Resets->getConnection()->transactional(function () use ($Resets, $reset, $user): bool {
            // Deleting first means the same link can never be used twice, even at the same time.
            if ($Resets->deleteAll(['id' => $reset->id]) !== 1) {
                return false;
            }
            $this->fetchTable('Users')->saveOrFail($user);
            // The owner proved who they are, so the "too many failed logins" lock is removed.
            $this->fetchTable('LoginAttempts')->deleteAll(['email' => $user->email]);

            return true;
        });
    }

    /**
     * The database keeps this instead of the code, so reading the database does not give a working link.
     *
     * @param string $token Code from the link.
     * @return string
     */
    private function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
