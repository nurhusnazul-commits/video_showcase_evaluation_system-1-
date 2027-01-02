<?php
declare(strict_types=1);

namespace App\Service;

use Cake\View\ViewBuilder;
use Dompdf\Dompdf;

/**
 * Turns a template into an A4 PDF report. Every report shares templates/layout/pdf.php.
 */
class PdfReport
{
    /**
     * @param string $path Template folder, for example "Admin/Users".
     * @param string $title Title at the top of the report.
     * @param array<string, mixed> $data Values for the template.
     * @return string The PDF file.
     */
    public function make(string $path, string $title, array $data): string
    {
        $html = (new ViewBuilder())
            ->setClassName('App')
            ->setTemplatePath($path)
            ->setTemplate('pdf')
            ->setLayout('pdf')
            ->addHelper('Time', ['outputTimezone' => 'Asia/Kuala_Lumpur'])
            ->setVars($data + ['title' => $title])
            ->build()
            ->render();

        $pdf = new Dompdf();
        $pdf->loadHtml($html);
        $pdf->setPaper('A4');
        $pdf->render();

        // The number of pages is only known after the PDF is rendered.
        $font = $pdf->getFontMetrics()->getFont('DejaVu Sans');
        $pdf->getCanvas()->page_text(480, 805, 'Page {PAGE_NUM} of {PAGE_COUNT}', $font, 8, [0.36, 0.39, 0.47]);

        return (string)$pdf->output();
    }
}
