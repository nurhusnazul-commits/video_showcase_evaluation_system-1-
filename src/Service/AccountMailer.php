<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Entity\User;
use Cake\Log\Log;
use Cake\Mailer\Mailer;
use Throwable;

/**
 * Emails a student or company after the admin approves or rejects their registration.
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
        try {
            $mailer = new Mailer('default');
            $mailer
                ->setTo($user->email, $user->name)
                ->setSubject($approved ? 'Your account has been approved' : 'Your registration was not approved')
                ->setEmailFormat('both')
                ->setViewVars(['name' => $user->name, 'email' => $user->email, 'approved' => $approved])
                ->viewBuilder()->setTemplate('account_result');
            $mailer->deliver();

            return true;
        } catch (Throwable $error) {
            // A mail problem must never stop the approval itself.
            Log::error('Account email not sent: ' . $error->getMessage());

            return false;
        }
    }
}
