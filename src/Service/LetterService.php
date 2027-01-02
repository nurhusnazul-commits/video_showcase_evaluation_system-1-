<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Entity\StudentSubmission;
use Cake\Datasource\ConnectionManager;
use Cake\Datasource\EntityInterface;
use Cake\Log\Log;
use Cake\Mailer\Mailer;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\Routing\Router;
use chillerlan\QRCode\QRCode;
use Dompdf\Dompdf;
use Throwable;

/**
 * Creates the appreciation letter: record, reference number, PDF with QR code, email.
 */
class LetterService
{
    use LocatorAwareTrait;

    /**
     * Create the letters table the first time it is needed (same idea as AccountSetup).
     */
    public function ensureTable(): void
    {
        /** @var \Cake\Database\Connection $db */
        $db = ConnectionManager::get('default');
        if (in_array('letters', $db->getSchemaCollection()->listTables(), true)) {
            return;
        }
        $auto = $db->getDriver() instanceof \Cake\Database\Driver\Sqlite
            ? 'INTEGER PRIMARY KEY AUTOINCREMENT'
            : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $db->execute("CREATE TABLE letters (
            id $auto,
            submission_id INT NOT NULL UNIQUE,
            ref_no VARCHAR(30) NULL UNIQUE,
            token VARCHAR(32) NOT NULL UNIQUE,
            created DATETIME NULL,
            modified DATETIME NULL
        )");
    }

    /**
     * Issue the letter for an approved submission. Approving twice keeps the same letter.
     */
    public function issue(StudentSubmission $submission): EntityInterface
    {
        $this->ensureTable();
        $Letters = $this->fetchTable('Letters');
        $letter = $Letters->find()->where(['submission_id' => $submission->id])->first();
        if ($letter !== null) {
            return $letter;
        }
        $letter = $Letters->newEmptyEntity();
        $letter->patch(['submission_id' => $submission->id, 'token' => bin2hex(random_bytes(16))], ['guard' => false]);
        $Letters->saveOrFail($letter);
        // The id is unique, so the reference number is unique too.
        $letter->set('ref_no', sprintf('VSES/%s/%04d', date('Y'), $letter->id), ['guard' => false]);
        $Letters->saveOrFail($letter);

        return $letter;
    }

    /**
     * Build the PDF. It is made on demand, so no file is kept on the server.
     */
    public function pdf(EntityInterface $letter, StudentSubmission $submission): string
    {
        $url = Router::url(['prefix' => false, 'controller' => 'Letters', 'action' => 'verify', $letter->token], true);
        $qr = (new QRCode())->render($url);
        $date = $letter->created->setTimezone('Asia/Kuala_Lumpur')->format('d/m/Y');

        $html = '<style>body{font-family:DejaVu Sans;font-size:12pt;line-height:1.6;margin:30px}
            h2{text-align:center;color:#006d7e}</style>'
            . '<p>Reference: <b>' . h($letter->ref_no) . '</b><br>Date: ' . $date . '</p>'
            . '<h2>LETTER OF APPRECIATION</h2>'
            . '<p>Dear <b>' . h($submission->student->name) . '</b>,</p>'
            . '<p>Congratulations. We are pleased to recognise that your project titled '
            . '<b>' . h($submission->title) . '</b> has been successfully approved.</p>'
            . '<p>Your effort and commitment are highly appreciated. We wish you continued success.</p>'
            . '<p>Thank you.</p>'
            . '<div style="margin-top:50px"><img src="' . $qr . '" width="120"><br>'
            . '<small>Scan to verify this letter.<br>This letter is computer generated, no signature is required.</small></div>';

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4');
        $dompdf->render();

        return (string)$dompdf->output();
    }

    /**
     * Email the letter to the student. Returns false if it fails, approval still goes on.
     */
    public function notify(EntityInterface $letter, StudentSubmission $submission): bool
    {
        try {
            $mailer = new Mailer('default');
            $mailer
                ->setTo($submission->student->email, $submission->student->name)
                ->setSubject('Letter of Appreciation ' . $letter->ref_no)
                ->setAttachments(['appreciation-letter.pdf' => [
                    'data' => $this->pdf($letter, $submission),
                    'mimetype' => 'application/pdf',
                ]]);
            $mailer->deliver(
                "Hi {$submission->student->name},\n\n"
                . "Your project \"{$submission->title}\" has been approved. Your letter of appreciation is attached."
            );

            return true;
        } catch (Throwable $error) {
            Log::error('Letter email not sent: ' . $error->getMessage());

            return false;
        }
    }
}
