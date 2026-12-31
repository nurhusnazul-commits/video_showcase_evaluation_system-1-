<?php
declare(strict_types=1);

namespace App\Model\Table;

use ArrayObject;
use Cake\Event\EventInterface;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Accounts for all four roles.
 */
class UsersTable extends Table
{
    public const ROLES = [
        'admin' => 'Admin',
        'lecturer' => 'Lecturer',
        'student' => 'Student',
        'company' => 'Company',
    ];

    public const STATUSES = [
        'active' => 'Active',
        'pending' => 'Pending',
        'blocked' => 'Blocked',
    ];

    /**
     * @param array<string, mixed> $config Table settings.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('users');
        $this->setDisplayField('name');
        $this->addBehavior('Timestamp');

        // A student belongs to one class; a lecturer can teach many classes.
        $this->belongsTo('StudentClasses', ['foreignKey' => 'class_id']);
        $this->hasMany('TaughtClasses', ['className' => 'StudentClasses', 'foreignKey' => 'lecturer_id']);
        $this->hasOne('Companies', ['foreignKey' => 'user_id', 'dependent' => true]);
    }

    /**
     * Clean the text before it is validated, so "ALI@x.com " and "ali@x.com" are the same account.
     *
     * @param \Cake\Event\EventInterface $event The event.
     * @param \ArrayObject $data Form data.
     * @return void
     */
    public function beforeMarshal(EventInterface $event, ArrayObject $data): void
    {
        foreach (['name', 'email', 'id_number'] as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                $data[$field] = trim($data[$field]);
            }
        }
        if (isset($data['email']) && is_string($data['email'])) {
            $data['email'] = mb_strtolower($data['email']);
        }
        // Empty numbers are saved as NULL, so they do not count as duplicates.
        if (($data['id_number'] ?? null) === '') {
            $data['id_number'] = null;
        }
    }

    /**
     * @param \Cake\Validation\Validator $validator The validator.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->requirePresence(['name', 'email'], 'create')
            ->scalar('name')
            ->notEmptyString('name', 'Please enter the name.')
            ->maxLength('name', 150)
            ->notEmptyString('email', 'Please enter the email.')
            ->email('email', false, 'Please enter a valid email.')
            ->maxLength('email', 150)
            ->scalar('id_number')
            ->allowEmptyString('id_number')
            ->maxLength('id_number', 30)
            ->integer('class_id')
            ->notEmptyString(
                'class_id',
                'Please choose a class for the student.',
                fn(array $context): bool => ($context['data']['role'] ?? '') === 'student',
            );

        return $this->validationPassword($validator);
    }

    /**
     * Same rules, but students who register themselves must give their matric number.
     *
     * @param \Cake\Validation\Validator $validator The validator.
     * @return \Cake\Validation\Validator
     */
    public function validationRegister(Validator $validator): Validator
    {
        return $this->validationDefault($validator)->notEmptyString(
            'id_number',
            'Please enter your matric number.',
            fn(array $context): bool => ($context['data']['role'] ?? '') === 'student',
        );
    }

    /**
     * Password rules. Also used alone on the "change password" form.
     *
     * @param \Cake\Validation\Validator $validator The validator.
     * @return \Cake\Validation\Validator
     */
    public function validationPassword(Validator $validator): Validator
    {
        return $validator
            ->requirePresence(['password', 'password_confirm'], 'create')
            ->scalar('password')
            ->notEmptyString('password', 'Please enter a password.')
            ->minLength('password', 8, 'Use at least 8 characters.')
            ->maxLengthBytes('password', 72, 'The password is too long.')
            ->add('password', 'mix', [
                'rule' => ['custom', '/^(?=.*[A-Za-z])(?=.*\d).+$/s'],
                'message' => 'Use at least one letter and one number.',
            ])
            ->notEmptyString('password_confirm', 'Please type the password again.')
            ->sameAs('password_confirm', 'password', 'The two passwords are not the same.');
    }

    /**
     * Checks that need the database.
     *
     * @param \Cake\ORM\RulesChecker $rules The rules.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['email'], 'This email is already registered.'));
        $rules->add($rules->isUnique(['id_number'], 'This number is already registered.'));
        $rules->add($rules->existsIn('class_id', 'StudentClasses', 'This class does not exist.'));

        return $rules;
    }
}
