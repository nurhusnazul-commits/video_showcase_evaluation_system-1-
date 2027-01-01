<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class LecturerComment extends Entity
{
    protected array $_accessible = [
        'submission_id' => true,
        'lecturer_id' => true,
        'comment' => true,
        'created' => true,
        'modified' => true,
        'student_submission' => true,
        'lecturer' => true,
    ];
}