<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Cache\Cache;
use Cake\Database\Schema\TableSchema;
use Cake\Datasource\ConnectionManager;
use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * Creates the Explore page tables and sample projects the first time the page is opened,
 * so nobody in the group has to import SQL by hand.
 */
class ExploreSetup
{
    use LocatorAwareTrait;

    public function run(): void
    {
        /** @var \Cake\Database\Connection $db */
        $db = ConnectionManager::get('default');
        $existing = $db->getSchemaCollection()->listTables();

        if (!in_array('explore_offers', $existing, true)) {
            $this->createTable('explore_offers', [
                'project_id' => ['type' => 'integer', 'null' => false],
                'company' => ['type' => 'string', 'length' => 150, 'null' => false],
                'email' => ['type' => 'string', 'length' => 150, 'null' => false],
                'type' => ['type' => 'string', 'length' => 20, 'null' => false],
                'message' => ['type' => 'text', 'null' => true],
                'created' => ['type' => 'datetime', 'null' => true],
            ]);
        }

        if (!in_array('explore_projects', $existing, true)) {
            $this->createTable('explore_projects', [
                'title' => ['type' => 'string', 'length' => 200, 'null' => false],
                'description' => ['type' => 'text', 'null' => true],
                'category' => ['type' => 'string', 'length' => 60, 'null' => false],
                'tech_stack' => ['type' => 'string', 'length' => 150, 'null' => false],
                'programme' => ['type' => 'string', 'length' => 100, 'null' => false],
                'year' => ['type' => 'integer', 'null' => false],
                'thumbnail' => ['type' => 'string', 'length' => 255, 'null' => true],
                'video' => ['type' => 'string', 'length' => 255, 'null' => true],
                'is_published' => ['type' => 'boolean', 'null' => false, 'default' => false],
                'created' => ['type' => 'datetime', 'null' => true],
            ]);
        }
        $this->translateSamples();

        $samples = [
            ['Smart Campus Navigation App', 'Interactive campus map with room search.', 'Mobile App', 'Flutter, Firebase', 2026, 'campus'],
            ['Local Food Ordering Website', 'Order food from local stalls online.', 'E-Commerce', 'PHP, MySQL, Bootstrap', 2026, 'food'],
            ['Library Seat Booking System', 'Reserve a seat in the library.', 'Booking', 'PHP, MySQL, JavaScript', 2026, 'library'],
            ['Online Charity Portal', 'Browse donation campaigns and track their progress.', 'Community', 'PHP, MySQL', 2025, 'charity'],
            ['Event Registration Platform', 'Register for events with one click.', 'Management', 'PHP, MySQL, Bootstrap', 2025, 'event'],
            ['Clinic Appointment Scheduler', 'Book clinic appointments online and skip the queue.', 'Healthcare', 'Laravel, MySQL', 2026, 'clinic'],
            ['Campus Lost and Found Tracker', 'Report, search and claim lost items on campus.', 'Utility', 'React, Node.js', 2025, 'lostfound'],
            ['Student Budget Planner', 'Track monthly spending and set saving limits.', 'Finance', 'Kotlin, SQLite', 2024, 'budget'],
            ['Recycling Reward System', 'Earn points for recycling and redeem rewards.', 'Environment', 'Python, Django', 2024, 'recycle'],
        ];
        // Add only the samples that are not saved yet.
        $Projects = $this->fetchTable('Projects');
        $saved = $Projects->find()->all()->extract('title')->toList();
        foreach ($samples as [$title, $description, $category, $tech, $year, $file]) {
            if (in_array($title, $saved, true)) {
                continue;
            }
            $Projects->saveOrFail($Projects->newEntity([
                'title' => $title,
                'description' => $description,
                'category' => $category,
                'tech_stack' => $tech,
                'programme' => 'CDIM262',
                'year' => $year,
                'thumbnail' => 'projek/' . $file . '.jpg',
                'video' => 'videos/' . $file . '.mp4',
                'is_published' => true,
            ]));
        }

        $this->addStudentDetails();
    }

    /**
     * Adds the student columns, then fills them for the sample projects.
     * The student names and classes are made-up examples.
     */
    private function addStudentDetails(): void
    {
        /** @var \Cake\Database\Connection $db */
        $db = ConnectionManager::get('default');
        $columns = $db->getSchemaCollection()->describe('explore_projects', ['forceRefresh' => true])->columns();
        $new = ['student' => 'VARCHAR(150)', 'class_name' => 'VARCHAR(50)', 'about' => 'TEXT', 'features' => 'TEXT', 'submission_id' => 'INT'];
        $missing = array_diff_key($new, array_flip($columns));
        foreach ($missing as $column => $type) {
            $db->execute("ALTER TABLE explore_projects ADD COLUMN $column $type");
        }
        if ($missing) {
            Cache::clear('_cake_model_');
            $this->getTableLocator()->clear();
        }

        $details = [
            'Smart Campus Navigation App' => ['Aiman Hakimi', 'CDIM2625A', 'Built for new students who struggle to find rooms on campus. Users search for a room and follow a simple route to it.', 'Room search; step-by-step directions; list of campus facilities'],
            'Local Food Ordering Website' => ['Nur Aisyah', 'CDIM2625B', 'Helps students avoid long queues at food stalls by ordering before they arrive.', 'Menu with prices; online order; pick-up time'],
            'Library Seat Booking System' => ['Muhammad Danish', 'CDIM2625A', 'Shows which library seats are free so students do not waste time looking for one.', 'Live seat map; booking by time slot; booking history'],
            'Online Charity Portal' => ['Siti Hajar', 'CDIM2625C', 'Gives donors a clear view of each campaign and how close it is to its goal.', 'Campaign list; progress bar; donation record'],
            'Event Registration Platform' => ['Arif Iskandar', 'CDIM2625B', 'Replaces paper sign-up forms for campus events with one online page.', 'Upcoming events; seats left; one-click registration'],
            'Clinic Appointment Scheduler' => ['Farah Nadia', 'CDIM2625C', 'Lets patients pick a doctor and time online to shorten waiting time at the clinic.', 'Doctor list; available time slots; visit history'],
            'Campus Lost and Found Tracker' => ['Haziq Zulkifli', 'CDIM2625A', 'One place to report lost items and check what has been found on campus.', 'Report item; lost and found status; claim request'],
            'Student Budget Planner' => ['Amirah Sofia', 'CDIM2625B', 'Helps students see where their allowance goes and stay within a monthly limit.', 'Spending record; category limits; monthly summary'],
            'Recycling Reward System' => ['Iman Firdaus', 'CDIM2625C', 'Encourages recycling on campus by turning each drop-off into points.', 'Points record; rewards list; drop-off points'],
        ];
        $Projects = $this->fetchTable('Projects');
        foreach ($Projects->find()->where(['student IS' => null])->all() as $project) {
            if (isset($details[$project->title])) {
                [$project->student, $project->class_name, $project->about, $project->features] = $details[$project->title];
                $Projects->saveOrFail($project);
            }
        }
    }

    /**
     * Sample projects saved by the first version had Malay descriptions.
     */
    private function translateSamples(): void
    {
        $Projects = $this->fetchTable('Projects');
        if (!$Projects->exists(['description LIKE' => 'Peta kampus%'])) {
            return;
        }
        $english = [
            'Peta kampus interaktif dengan carian bilik.' => 'Interactive campus map with room search.',
            'Tempah makanan gerai secara online.' => 'Order food from local stalls online.',
            'Tempah tempat duduk perpustakaan.' => 'Reserve a seat in the library.',
            'Lihat kempen derma dan perkembangannya.' => 'Browse donation campaigns and track their progress.',
            'Daftar acara dengan satu butang.' => 'Register for events with one click.',
        ];
        foreach ($english as $old => $new) {
            $Projects->updateAll(['description' => $new], ['description' => $old]);
        }
    }

    private function createTable(string $name, array $columns): void
    {
        /** @var \Cake\Database\Connection $db */
        $db = ConnectionManager::get('default');
        $schema = new TableSchema($name);
        $schema->addColumn('id', ['type' => 'integer', 'null' => false, 'autoIncrement' => true]);
        foreach ($columns as $column => $options) {
            $schema->addColumn($column, $options);
        }
        $schema->addConstraint('primary', ['type' => 'primary', 'columns' => ['id']]);
        foreach ($schema->createSql($db) as $sql) {
            $db->execute($sql);
        }
    }
}
