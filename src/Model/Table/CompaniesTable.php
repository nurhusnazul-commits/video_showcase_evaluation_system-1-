<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Company details. The login itself is in the users table.
 */
class CompaniesTable extends Table
{
    /**
     * @param array<string, mixed> $config Table settings.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('companies');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Users', ['foreignKey' => 'user_id']);
    }

    /**
     * @param \Cake\Validation\Validator $validator The validator.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->requirePresence(['name', 'registration_no', 'phone'], 'create')
            ->scalar('name')
            ->notBlank('name', 'Please enter the company name.')
            ->maxLength('name', 150)
            ->scalar('registration_no')
            ->notBlank('registration_no', 'Please enter the registration number.')
            ->maxLength('registration_no', 50)
            ->scalar('phone')
            ->notEmptyString('phone', 'Please enter the phone number.')
            ->regex('phone', '/^\+?[0-9 \-]{8,19}$/', 'Please enter a valid phone number.')
            ->scalar('address')
            ->allowEmptyString('address')
            ->maxLength('address', 255);
    }

    /**
     * @param \Cake\ORM\RulesChecker $rules The rules.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['registration_no'], 'This company is already registered.'));

        return $rules;
    }
}
