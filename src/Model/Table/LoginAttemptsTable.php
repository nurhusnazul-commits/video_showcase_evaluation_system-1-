<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

/**
 * Failed logins, used to stop password guessing.
 */
class LoginAttemptsTable extends Table
{
    /**
     * @param array<string, mixed> $config Table settings.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('login_attempts');
        $this->addBehavior('Timestamp');
    }
}
