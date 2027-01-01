<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Database\Schema\TableSchema;
use Cake\Datasource\ConnectionManager;

class LecturerSetup
{
    public function run(): void
    {
        $db = ConnectionManager::get('default');

        // 1) Table lecturer_reviews
        $existing = $db->getSchemaCollection()->listTables();

        if (!in_array('lecturer_reviews', $existing, true)) {
            $submissionIdUnsigned =
                $db->getSchemaCollection()->describe('student_submissions')->getColumn('id')['unsigned'] ?? false;
            $userIdUnsigned =
                $db->getSchemaCollection()->describe('users')->getColumn('id')['unsigned'] ?? false;

            $schema = new TableSchema('lecturer_reviews');

            $schema->addColumn('id', [
                'type' => 'integer',
                'null' => false,
                'unsigned' => true,
                'autoIncrement' => true,
            ]);
            $schema->addColumn('submission_id', [
                'type' => 'integer',
                'null' => false,
                'unsigned' => $submissionIdUnsigned,
            ]);
            $schema->addColumn('lecturer_id', [
                'type' => 'integer',
                'null' => false,
                'unsigned' => $userIdUnsigned,
            ]);
            $schema->addColumn('decision', [
                'type' => 'string',
                'length' => 30,
                'null' => false,
            ]);
            $schema->addColumn('comment', [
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
            $schema->addConstraint('lecturer_reviews_submission_fk', [
                'type' => 'foreign',
                'columns' => ['submission_id'],
                'references' => ['student_submissions', 'id'],
                'update' => 'cascade',
                'delete' => 'cascade',
            ]);
            $schema->addConstraint('lecturer_reviews_lecturer_fk', [
                'type' => 'foreign',
                'columns' => ['lecturer_id'],
                'references' => ['users', 'id'],
                'update' => 'cascade',
                'delete' => 'cascade',
            ]);

            foreach ($schema->createSql($db) as $sql) {
                $db->execute($sql);
            }
        }

        // 2) Table lecturer_comments
        $existing = $db->getSchemaCollection()->listTables();

        if (!in_array('lecturer_comments', $existing, true)) {
            $submissionIdUnsigned =
                $db->getSchemaCollection()->describe('student_submissions')->getColumn('id')['unsigned'] ?? false;
            $userIdUnsigned =
                $db->getSchemaCollection()->describe('users')->getColumn('id')['unsigned'] ?? false;

            $schema = new TableSchema('lecturer_comments');

            $schema->addColumn('id', [
                'type' => 'integer',
                'null' => false,
                'unsigned' => true,
                'autoIncrement' => true,
            ]);
            $schema->addColumn('submission_id', [
                'type' => 'integer',
                'null' => false,
                'unsigned' => $submissionIdUnsigned,
            ]);
            $schema->addColumn('lecturer_id', [
                'type' => 'integer',
                'null' => false,
                'unsigned' => $userIdUnsigned,
            ]);
            $schema->addColumn('comment', [
                'type' => 'text',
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
            $schema->addConstraint('lecturer_comments_submission_fk', [
                'type' => 'foreign',
                'columns' => ['submission_id'],
                'references' => ['student_submissions', 'id'],
                'update' => 'cascade',
                'delete' => 'cascade',
            ]);
            $schema->addConstraint('lecturer_comments_lecturer_fk', [
                'type' => 'foreign',
                'columns' => ['lecturer_id'],
                'references' => ['users', 'id'],
                'update' => 'cascade',
                'delete' => 'cascade',
            ]);

            foreach ($schema->createSql($db) as $sql) {
                $db->execute($sql);
            }
        }
    }
}