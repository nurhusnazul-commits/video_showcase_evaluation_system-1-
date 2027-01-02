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

        $validator
            ->scalar('category')
            ->requirePresence('category', 'create')
            ->notEmptyString('category', 'Please select project category.');

        $validator
            ->allowEmptyString('video_url')
            ->add('video_url', 'validHttpUrl', [
                'rule' => function ($value) {
                    if ($value === null || $value === '') {
                        return true;
                    }

                    $scheme = strtolower(
                        (string)parse_url($value, PHP_URL_SCHEME)
                    );

                    return filter_var($value, FILTER_VALIDATE_URL)
                        && in_array($scheme, ['http', 'https'], true);
                },
                'message' => 'Please enter a valid HTTP or HTTPS URL.',
            ]);

        $validator
            ->allowEmptyString('github_url')
            ->maxLength('github_url', 255)
            ->add('github_url', 'githubLink', [
                'rule' => function ($value) {
                    return (bool)preg_match('#^https://(www\.)?github\.com/\S+$#i', (string)$value);
                },
                'message' => 'Please enter a GitHub link, for example https://github.com/name/project',
            ]);

        return $validator;
    }
}