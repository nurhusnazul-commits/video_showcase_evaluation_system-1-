<?php
declare(strict_types=1);

namespace App\Controller\Admin;

/**
 * Numbers, registrations waiting for approval and the latest activity.
 */
class DashboardController extends AdminController
{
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
        $this->set(compact('counts', 'pending', 'logs'));
    }
}
