<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Service\PdfReport;
use Cake\Http\Response;
use Cake\I18n\DateTime;
use Cake\ORM\Query\SelectQuery;
use Exception;

/**
 * Admin: read-only activity log with search, filters and PDF export.
 */
class ActivityLogsController extends AdminController
{
    /**
     * The log keeps growing, so the PDF stops here to stay fast.
     */
    private const PDF_ROWS = 500;

    protected array $paginate = [
        'limit' => 20,
        'sortableFields' => ['created'],
        'order' => ['ActivityLogs.id' => 'DESC'],
    ];

    /**
     * @return void
     */
    public function index(): void
    {
        $filters = $this->filters(['q', 'action', 'from', 'to']);
        $actions = $this->fetchTable('ActivityLogs')->find()->select(['action'])->distinct()->orderBy(['action' => 'ASC'])
            ->all()->combine('action', fn($log): string => ucfirst(str_replace('_', ' ', $log->action)))->toArray();
        $this->set('logs', $this->paginate($this->search($filters)));
        $this->set(compact('filters', 'actions'));
    }

    /**
     * Download the log as a PDF, with the same search and filters as the page.
     *
     * @return \Cake\Http\Response
     */
    public function exportPdf(): Response
    {
        $filters = $this->filters(['q', 'action', 'from', 'to']);
        $query = $this->search($filters);
        $total = $query->count();
        $logs = $query->orderBy(['ActivityLogs.id' => 'DESC'])->limit(self::PDF_ROWS)->all();
        $pdf = (new PdfReport())->make('Admin/ActivityLogs', 'Activity log', compact('logs', 'total', 'filters'));
        $this->Auth->record('export', "Exported activity log to PDF ({$logs->count()} rows)");

        return $this->response
            ->withType('pdf')
            ->withStringBody($pdf)
            ->withDownload('activity-log-' . date('Y-m-d') . '.pdf');
    }

    /**
     * Activity that matches the search and filters. Used by the page and the PDF.
     *
     * @param array<string, string> $filters Values from filters().
     * @return \Cake\ORM\Query\SelectQuery
     */
    private function search(array $filters): SelectQuery
    {
        $query = $this->fetchTable('ActivityLogs')->find();
        if ($filters['q'] !== '') {
            $like = $this->like($filters['q']);
            $query->where(['OR' => ['user_name LIKE' => $like, 'description LIKE' => $like, 'ip LIKE' => $like]]);
        }
        if ($filters['action'] !== '') {
            $query->where(['action' => $filters['action']]);
        }
        $from = $this->day($filters['from']);
        if ($from) {
            $query->where(['created >=' => $from]);
        }
        $to = $this->day($filters['to']);
        if ($to) {
            $query->where(['created <' => $to->addDays(1)]);
        }

        return $query;
    }

    /**
     * Start of a Malaysian day, converted to UTC because the database stores UTC.
     *
     * @param string $date Date as YYYY-MM-DD.
     * @return \Cake\I18n\DateTime|null
     */
    private function day(string $date): ?DateTime
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
            return null;
        }
        try {
            return (new DateTime($date . ' 00:00:00', 'Asia/Kuala_Lumpur'))->setTimezone('UTC');
        } catch (Exception) {
            return null;
        }
    }
}
