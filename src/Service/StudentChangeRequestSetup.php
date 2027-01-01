<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Database\Schema\TableSchema;
use Cake\Datasource\ConnectionManager;

class StudentChangeRequestSetup
{
    public function run(): void
    {
        $db = ConnectionManager::get('default');

        $existing = $db->getSchemaCollection()->listTables();

        if (in_array('student_submission_change_requests', $existing, true)) {
            return;
        }

        $schema = new TableSchema('student_submission_change_requests');

        $schema->addColumn('id', [
            'type' => 'integer',
            'null' => false,
            'unsigned' => true,
            'autoIncrement' => true,
        ]);

        $schema->addColumn('submission_id', [
            'type' => 'integer',
            'null' => false,
            'unsigned' => true,
        ]);

        $schema->addColumn('student_id', [
            'type' => 'integer',
            'null' => false,
            'unsigned' => $db->getSchemaCollection()->describe('users')->getColumn('id')['unsigned'] ?? false,        ]);

        $schema->addColumn('reason', [
            'type' => 'text',
            'null' => false,
        ]);

        $schema->addColumn('status', [
            'type' => 'string',
            'length' => 30,
            'default' => 'Pending',
            'null' => false,
        ]);

        $schema->addColumn('created', [
            'type' => 'datetime',
            'null' => true,
        ]);

        $schema->addColumn('modified', [
            'type' => 'datetime',
            'null' => true,
        ]);

        $schema->addConstraint('primary', [
            'type' => 'primary',
            'columns' => ['id'],
        ]);

        $schema->addConstraint('student_change_submission_fk', [
            'type' => 'foreign',
            'columns' => ['submission_id'],
            'references' => ['student_submissions', 'id'],
            'update' => 'cascade',
            'delete' => 'cascade',
        ]);

        $schema->addConstraint('student_change_student_fk', [
            'type' => 'foreign',
            'columns' => ['student_id'],
            'references' => ['users', 'id'],
            'update' => 'cascade',
            'delete' => 'cascade',
   ]);

        foreach ($schema->createSql($db) as $sql) {
            $db->execute($sql);
        }
    }
}