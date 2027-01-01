<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class LecturerCommentsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('lecturer_comments');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');

        $this->belongsTo('StudentSubmissions', [
            'foreignKey' => 'submission_id',
        ]);

        $this->belongsTo('Lecturers', [
            'className' => 'Users',
            'foreignKey' => 'lecturer_id',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->requirePresence('submission_id', 'create')
            ->integer('submission_id')
            ->notEmptyString('submission_id');

        $validator
            ->requirePresence('lecturer_id', 'create')
            ->integer('lecturer_id')
            ->notEmptyString('lecturer_id');

        $validator
            ->scalar('comment')
            ->requirePresence('comment', 'create')
            ->notEmptyString('comment', 'Please enter a comment.');

        return $validator;
    }
}