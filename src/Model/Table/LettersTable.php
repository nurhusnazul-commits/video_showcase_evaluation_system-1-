<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

/**
 * Appreciation letters. One letter for each approved submission.
 */
class LettersTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('letters');
        $this->addBehavior('Timestamp');
        $this->belongsTo('StudentSubmissions', ['foreignKey' => 'submission_id']);
    }
}
