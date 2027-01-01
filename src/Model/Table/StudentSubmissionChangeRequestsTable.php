<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class StudentSubmissionChangeRequestsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('student_submission_change_requests');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');

        $this->belongsTo('StudentSubmissions', [
            'foreignKey' => 'submission_id',
        ]);

        $this->belongsTo('Students', [
            'className' => 'Users',
            'foreignKey' => 'student_id',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->requirePresence('submission_id', 'create')
            ->notEmptyString('submission_id');

        $validator
            ->requirePresence('student_id', 'create')
            ->notEmptyString('student_id');

        $validator
            ->requirePresence('reason', 'create')
            ->notEmptyString('reason');

        return $validator;
    }
}
