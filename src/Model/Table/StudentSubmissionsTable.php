<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class StudentSubmissionsTable extends Table
{
    public function initialize(array $config): void
{
    parent::initialize($config);

    $this->setTable('student_submissions');
    $this->setDisplayField('title');
    $this->addBehavior('Timestamp');

    $this->belongsTo('Students', [
        'className' => 'Users',
        'foreignKey' => 'student_id',
    ]);

    $this->hasMany('StudentSubmissionChangeRequests', [
        'foreignKey' => 'submission_id',
    ]);
}

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('title')
            ->maxLength('title', 200)
            ->requirePresence('title', 'create')
            ->notEmptyString('title', 'Please enter project title.');

        return $validator;
    }
}