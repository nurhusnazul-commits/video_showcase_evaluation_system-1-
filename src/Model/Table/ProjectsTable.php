<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class ProjectsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('explore_projects');
        $this->addBehavior('Timestamp');
    }
}
