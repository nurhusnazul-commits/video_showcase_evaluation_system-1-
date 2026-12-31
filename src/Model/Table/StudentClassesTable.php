<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Classes such as CDIM2625A. Named "StudentClasses" because "Class" is a reserved word in PHP.
 */
class StudentClassesTable extends Table
{
    /**
     * @param array<string, mixed> $config Table settings.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('student_classes');
        $this->setDisplayField('name');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Lecturers', ['className' => 'Users', 'foreignKey' => 'lecturer_id']);
        $this->hasMany('Students', ['className' => 'Users', 'foreignKey' => 'class_id']);
    }

    /**
     * @param \Cake\Validation\Validator $validator The validator.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->requirePresence(['name', 'programme'], 'create')
            ->scalar('name')
            ->notBlank('name', 'Please enter the class name.')
            ->maxLength('name', 50)
            ->scalar('programme')
            ->notBlank('programme', 'Please enter the programme.')
            ->maxLength('programme', 100)
            ->integer('lecturer_id')
            ->allowEmptyString('lecturer_id');
    }

    /**
     * @param \Cake\ORM\RulesChecker $rules The rules.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['name'], 'This class already exists.'));
        $rules->add(
            fn($class): bool => $class->lecturer_id === null
                || $this->Lecturers->exists(['id' => $class->lecturer_id, 'role' => 'lecturer']),
            'isLecturer',
            ['errorField' => 'lecturer_id', 'message' => 'Please choose a lecturer.'],
        );

        return $rules;
    }
}
