<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use Cake\I18n\DateTime;
use Exception;

/**
 * Admin: read-only activity log with search and filters.
 */
class ActivityLogsController extends AdminController
{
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
        $Logs = $this->fetchTable('ActivityLogs');
        $query = $Logs->find();
        if ($filters['q'] !== '') {
            $like = $this->like($filters['q']);
            $query->where(['OR' => ['user_name LIKE' => $like, 'description LIKE' => $like, 'ip_address LIKE' => $like]]);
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
        $actions = $Logs->find()->select(['action'])->distinct()->orderBy(['action' => 'ASC'])
            ->all()->combine('action', fn($log): string => ucfirst(str_replace('_', ' ', $log->action)))->toArray();
        $this->set('logs', $this->paginate($query));
        $this->set(compact('filters', 'actions'));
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
