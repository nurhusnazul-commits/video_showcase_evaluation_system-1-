<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use Cake\I18n\DateTime;

/**
 * Numbers, charts, registrations waiting for approval and the latest activity.
 */
class DashboardController extends AdminController
{
    private const TIMEZONE = 'Asia/Kuala_Lumpur';

    /**
     * @return void
     */
    public function index(): void
    {
        $Users = $this->fetchTable('Users');
        $counts = [];
        foreach (['student', 'lecturer', 'company'] as $role) {
            $counts[$role] = $Users->find()->where(['role' => $role])->count();
        }
        $counts['class'] = $this->fetchTable('StudentClasses')->find()->count();

        $pending = $Users->find()->contain(['Companies', 'StudentClasses'])
            ->where(['Users.status' => 'pending'])
            ->orderBy(['Users.created' => 'ASC', 'Users.id' => 'ASC'])
            ->all();
        $logs = $this->fetchTable('ActivityLogs')->find()->orderBy(['id' => 'DESC'])->limit(8)->all();
        $months = $this->newAccounts(6);
        $classes = $this->studentsPerClass(8);
        $this->set(compact('counts', 'pending', 'logs', 'months', 'classes'));
    }

    /**
     * Chart 1: how many accounts were made in each of the last months, this month included.
     *
     * @param int $number How many months.
     * @return array<string, int> For example ['Dec 2026' => 3, 'Jan 2027' => 5].
     */
    private function newAccounts(int $number): array
    {
        $start = (new DateTime('now', self::TIMEZONE))->startOfMonth()->subMonths($number - 1);
        $months = [];
        for ($i = 0; $i < $number; $i++) {
            // A month without new accounts must still show as 0.
            $months[$start->addMonths($i)->format('M Y')] = 0;
        }

        // Grouped here and not in SQL, because the database stores UTC and the chart uses Malaysian time.
        $users = $this->fetchTable('Users')->find()
            ->select(['created'])
            ->where(['created >=' => $start->setTimezone('UTC')])
            ->all();
        foreach ($users as $user) {
            $month = $user->created->setTimezone(self::TIMEZONE)->format('M Y');
            if (isset($months[$month])) {
                $months[$month]++;
            }
        }

        return $months;
    }

    /**
     * Chart 2: active students in each class, biggest class first.
     *
     * @param int $limit How many classes.
     * @return list<array{id: int, name: string, total: int}>
     */
    private function studentsPerClass(int $limit): array
    {
        $classes = $this->fetchTable('StudentClasses')->find()
            ->contain(['Students' => ['conditions' => ['Students.status' => 'active']]])
            ->orderBy(['StudentClasses.name' => 'ASC'])
            ->all()
            ->map(fn($class): array => [
                'id' => $class->id,
                'name' => $class->name,
                'total' => count($class->students),
            ])
            ->toList();
        // Classes with the same number stay in name order.
        usort($classes, fn(array $a, array $b): int => $b['total'] <=> $a['total']);

        return array_slice($classes, 0, $limit);
    }
}
