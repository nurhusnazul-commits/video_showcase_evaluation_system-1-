<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class StudentSubmission extends Entity
{
    protected array $_accessible = [
        'student_id' => true,
        'title' => true,
        'description' => true,
        'video_url' => true,
        'category' => true,
        'video_file' => true,
        'document_file' => true,
        'screenshot_file' => true,
        'github_url' => true,
        'status' => true,
        'lecturer_comment' => true,
        'created' => true,
        'modified' => true,
    ];
}
