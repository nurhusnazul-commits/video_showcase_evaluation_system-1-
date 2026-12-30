<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class ProjectOffersTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('explore_offers');
        $this->addBehavior('Timestamp');
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->requirePresence(['company', 'email', 'type'], 'create')
            ->notEmptyString('company')
            ->maxLength('company', 150)
            ->email('email')
            ->maxLength('email', 150)
            ->inList('type', ['internship', 'contract', 'demo'])
            ->allowEmptyString('message')
            ->maxLength('message', 1000);
    }
}
