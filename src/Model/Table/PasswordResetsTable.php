<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

/**
 * Password reset links that are still open. Only a hash of each link's code is saved.
 */
class PasswordResetsTable extends Table
{
    /**
     * @param array<string, mixed> $config Table settings.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('password_resets');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Users', ['foreignKey' => 'user_id']);
    }
}
