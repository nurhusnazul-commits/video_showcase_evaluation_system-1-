<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Database\Schema\TableSchema;
use Cake\Datasource\ConnectionManager;

class SubmissionSetup
{
    public function run(): void
    {
        $db = ConnectionManager::get('default');

        $existing = $db->getSchemaCollection()->listTables();

        if (in_array('student_submissions', $existing, true)) {
            // forceRefresh: read the real table, not the remembered (cached) copy.
            $fresh = ['forceRefresh' => true];
            $columns = $db->getSchemaCollection()->describe('student_submissions', $fresh)->columns();
            $added = false;

            if (!in_array('video_url', $columns, true)) {
                $db->execute('ALTER TABLE student_submissions ADD video_url VARCHAR(2048) NULL');
                $added = true;
            }

            if (!in_array('category', $columns, true)) {
                $db->execute('ALTER TABLE student_submissions ADD category VARCHAR(100) NULL');
                $added = true;
            }

            if (!in_array('screenshot_file', $columns, true)) {
                $db->execute('ALTER TABLE student_submissions ADD screenshot_file VARCHAR(255) NULL');
                $added = true;
            }

            if (!in_array('github_url', $columns, true)) {
                $db->execute('ALTER TABLE student_submissions ADD github_url VARCHAR(255) NULL');
                $added = true;
            }

            if ($added) {
                $db->getSchemaCollection()->describe('student_submissions', $fresh);
            }

            return;
        }

        $schema = new TableSchema('student_submissions');

        $schema->addColumn('id', [
            'type' => 'integer',
            'null' => false,
            'unsigned' => true,
            'autoIncrement' => true,
        ]);

        $schema->addColumn('student_id', [
            'type' => 'integer',
            'null' => false,
            'unsigned' => $db->getSchemaCollection()->describe('users')->getColumn('id')['unsigned'] ?? false,
        ]);

        $schema->addColumn('title', [
            'type' => 'string',
            'length' => 200,
            'null' => false,
        ]);

        $schema->addColumn('description', [
            'type' => 'text',
            'null' => true,
        ]);

        $schema->addColumn('video_url', [
             'type' => 'string',
             'length' => 2048,
             'null' => true,
       ]);

        $schema->addColumn('category', [
             'type' => 'string',
             'length' => 100,
             'null' => true,
       ]);

        $schema->addColumn('video_file', [
            'type' => 'string',
            'length' => 255,
            'null' => true,
        ]);

        $schema->addColumn('document_file', [
            'type' => 'string',
            'length' => 255,
            'null' => true,
        ]);

        $schema->addColumn('screenshot_file', [
            'type' => 'string',
            'length' => 255,
            'null' => true,
        ]);

        $schema->addColumn('github_url', [
            'type' => 'string',
            'length' => 255,
            'null' => true,
        ]);

        $schema->addColumn('status', [
            'type' => 'string',
            'length' => 30,
            'default' => 'Pending',
            'null' => false,
        ]);

        $schema->addColumn('lecturer_comment', [
            'type' => 'text',
            'null' => true,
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

        $schema->addConstraint('student_submissions_student_fk', [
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