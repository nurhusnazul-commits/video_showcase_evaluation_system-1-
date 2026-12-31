<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

/**
 * Who did what, and when. Rows are only ever added, never edited.
 */
class ActivityLogsTable extends Table
{
    /**
     * @param array<string, mixed> $config Table settings.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('activity_logs');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Users', ['foreignKey' => 'user_id']);
    }
}
