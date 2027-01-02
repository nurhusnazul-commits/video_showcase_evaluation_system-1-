<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Entity\User;
use Cake\Log\Log;
use Cake\Mailer\Mailer;
use Throwable;

/**
 * Account emails: the result of a registration, and the "Forgot password" link.
 * The mail account is set in config/app_local.php (see LOGIN_MODULE.md, part 2).
 */
class AccountMailer
{
    /**
     * Send the result to the registered email.
     *
     * @param \App\Model\Entity\User $user The user.
     * @param bool $approved True for approved, false for rejected.
     * @return bool False when the email could not be sent. The reason is in logs/error.log.
     */
    public function sendResult(User $user, bool $approved): bool
    {
        $subject = $approved ? 'Your account has been approved' : 'Your registration was not approved';

        return $this->send($user, $subject, 'account_result', ['email' => $user->email, 'approved' => $approved]);
    }

    /**
     * Send the link for choosing a new password.
     *
     * @param \App\Model\Entity\User $user The user.
     * @param string $token Secret code for the link.
     * @return bool False when the email could not be sent.
     */
    public function sendReset(User $user, string $token): bool
    {
        $data = ['token' => $token, 'minutes' => PasswordReset::MINUTES];

        return $this->send($user, 'Reset your password', 'password_reset', $data);
    }

    /**
     * @param \App\Model\Entity\User $user Who gets the email.
     * @param string $subject Subject.
     * @param string $template File name in templates/email.
     * @param array<string, mixed> $data Values for the template.
     * @return bool
     */
    private function send(User $user, string $subject, string $template, array $data): bool
    {
        try {
            $mailer = new Mailer('default');
            $mailer
                ->setTo($user->email, $user->name)
                ->setSubject($subject)
                ->setEmailFormat('both')
                ->setViewVars($data + ['name' => $user->name])
                ->viewBuilder()->setTemplate($template);
            $mailer->deliver();

            return true;
        } catch (Throwable $error) {
            // A mail problem must never stop the page itself.
            Log::error('Account email not sent: ' . $error->getMessage());

            return false;
        }
    }
}
