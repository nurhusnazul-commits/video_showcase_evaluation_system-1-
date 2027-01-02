<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Cache\Cache;
use Cake\Core\Configure;
use Cake\Database\Schema\TableSchema;
use Cake\Datasource\ConnectionManager;
use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * Creates the account tables the first time they are needed (same idea as ExploreSetup),
 * and adds demo accounts so every role can be tested straight away.
 */
class AccountSetup
{
    use LocatorAwareTrait;

    /**
     * Password of every demo account. Change it before putting the system online.
     */
    public const DEMO_PASSWORD = 'Showcase123';

    /**
     * Create any missing table, then the demo accounts if there are no users.
     *
     * @return void
     */
    public function run(): void
    {
        /** @var \Cake\Database\Connection $db */
        $db = ConnectionManager::get('default');
        $existing = $db->getSchemaCollection()->listTables();
        $created = false;
        foreach ($this->tables() as $name => $definition) {
            if (!in_array($name, $existing, true)) {
                $this->createTable($name, $definition);
                $created = true;
            }
        }
        $this->upgradeOldTables();
        if ($created && Configure::read('debug') && $this->fetchTable('Users')->find()->count() === 0) {
            $this->addDemoAccounts();
        }
        if (Configure::read('debug')) {
            $this->addTeamAccounts();
        }
    }

    /**
     * A database imported from the first version of the system has older account tables.
     * Update them once, so that it works with this code. No rows are deleted.
     *
     * @return void
     */
    private function upgradeOldTables(): void
    {
        /** @var \Cake\Database\Connection $db */
        $db = ConnectionManager::get('default');
        $schema = $db->getSchemaCollection();
        if ($schema->describe('activity_logs', ['forceRefresh' => true])->hasColumn('ip')) {
            return;
        }

        $db->execute('ALTER TABLE users MODIFY name VARCHAR(150) NOT NULL,'
            . ' MODIFY role VARCHAR(20) NOT NULL, MODIFY status VARCHAR(20) NOT NULL');
        $db->execute("UPDATE users SET role = 'company' WHERE role = 'organisation'");
        $db->execute("UPDATE users SET status = 'blocked' WHERE status = 'inactive'");

        if (in_array('organisations', $schema->listTables(), true)) {
            $db->execute('INSERT INTO companies (user_id, name, registration_no, phone, created, modified)'
                . " SELECT o.user_id, o.company_name, o.registration_no, COALESCE(u.phone, '-'), o.created, o.modified"
                . ' FROM organisations o INNER JOIN users u ON u.id = o.user_id'
                . ' WHERE NOT EXISTS (SELECT 1 FROM companies c'
                . ' WHERE c.user_id = o.user_id OR c.registration_no = o.registration_no)');
        }

        // The group's test accounts get the same passwords on every laptop.
        $Users = $this->fetchTable('Users');
        $passwords = [
            'admin@vses.test' => 'Admin@123',
            'aisyah@vses.test' => 'Lecturer@123',
            'farid@vses.test' => 'Lecturer@123',
            'amir@vses.test' => 'Student@123',
            'nurul@vses.test' => 'Student@123',
            'daniel@vses.test' => 'Student@123',
            'hr@techmaju.test' => 'Org@12345',
            'contact@kreatif.test' => 'Org@12345',
        ];
        foreach ($Users->find()->where(['email IN' => array_keys($passwords)]) as $user) {
            $user->patch(['password' => $passwords[$user->email]], ['guard' => false]);
            $Users->saveOrFail($user);
        }

        // Last, because this column is also the sign that the update is finished.
        $db->execute('ALTER TABLE activity_logs ADD COLUMN ip VARCHAR(45) NULL');
        Cache::clear('_cake_model_');
    }

    /**
     * The accounts the whole group uses, so every laptop has the same ones.
     * Added once, also to a database that already has users. Nothing is deleted.
     *
     * @return void
     */
    private function addTeamAccounts(): void
    {
        $Users = $this->fetchTable('Users');
        if ($Users->exists(['email' => 'aisyah@vses.test'])) {
            return;
        }

        $Classes = $this->fetchTable('StudentClasses');
        $classIds = [];
        foreach (['CDIM2625A', 'CDIM2625B'] as $name) {
            $class = $Classes->find()->where(['name' => $name])->first()
                ?? $Classes->saveOrFail($Classes->newEntity(['name' => $name, 'programme' => 'CDIM262']));
            $classIds[] = $class->id;
        }

        $add = function (string $name, string $email, string $password, string $role, array $extra = []) use ($Users) {
            $user = $Users->find()->where(['email' => $email])->first();
            if ($user !== null) {
                return $user;
            }
            $user = $Users->newEmptyEntity();
            $user->patch(
                $extra + compact('name', 'email', 'password', 'role') + ['status' => 'active'],
                ['guard' => false]
            );

            return $Users->saveOrFail($user);
        };

        $add('System Admin', 'admin@vses.test', 'Admin@123', 'admin');
        $add('Amir', 'amir@vses.test', 'Student@123', 'student', ['class_id' => $classIds[0]]);
        $add('Nurul', 'nurul@vses.test', 'Student@123', 'student', ['class_id' => $classIds[1]]);

        $Companies = $this->fetchTable('Companies');
        $companies = [
            ['Tech Maju', 'hr@techmaju.test', 'active', 'TEAM-001'],
            ['Kreatif', 'contact@kreatif.test', 'pending', 'TEAM-002'],
        ];
        foreach ($companies as [$name, $email, $status, $number]) {
            $user = $add($name . ' HR', $email, 'Org@12345', 'company', ['status' => $status]);
            if (!$Companies->exists(['user_id' => $user->id])) {
                $company = $Companies->newEntity(['name' => $name, 'registration_no' => $number, 'phone' => '0300000000']);
                $company->user_id = $user->id;
                $Companies->saveOrFail($company);
            }
        }

        // The lecturers are added last: Aisyah is also the sign that all of this is done.
        $farid = $add('Farid', 'farid@vses.test', 'Lecturer@123', 'lecturer');
        $aisyah = $add('Aisyah', 'aisyah@vses.test', 'Lecturer@123', 'lecturer');
        $Classes->updateAll(['lecturer_id' => $aisyah->id], ['id' => $classIds[0]]);
        $Classes->updateAll(['lecturer_id' => $farid->id], ['id' => $classIds[1]]);
    }

    /**
     * Table definitions. The order matters because of the foreign keys.
     *
     * @return array<string, array<string, array>>
     */
    private function tables(): array
    {
        $string = fn(int $length, bool $null = false): array => [
            'type' => 'string', 'length' => $length, 'null' => $null,
        ];
        $id = ['type' => 'integer', 'null' => true, 'unsigned' => true];
        $date = ['type' => 'datetime', 'null' => true];

        return [
            'users' => [
                'columns' => [
                    'name' => $string(150),
                    'email' => $string(150),
                    'password' => $string(255),
                    'role' => $string(20),
                    'status' => $string(20),
                    'id_number' => $string(30, true),
                    'class_id' => $id,
                    'last_login' => $date,
                    'created' => $date,
                    'modified' => $date,
                ],
                'unique' => ['email'],
            ],
            'student_classes' => [
                'columns' => [
                    'name' => $string(50),
                    'programme' => $string(100),
                    'lecturer_id' => $id,
                    'created' => $date,
                    'modified' => $date,
                ],
                'unique' => ['name'],
                'foreign' => ['lecturer_id' => ['users', 'setNull']],
            ],
            'companies' => [
                'columns' => [
                    'user_id' => ['type' => 'integer', 'null' => false,'unsigned' => true],
                    'name' => $string(150),
                    'registration_no' => $string(50),
                    'phone' => $string(20),
                    'address' => $string(255, true),
                    'created' => $date,
                    'modified' => $date,
                ],
                'unique' => ['user_id', 'registration_no'],
                'foreign' => ['user_id' => ['users', 'cascade']],
            ],
            'activity_logs' => [
                'columns' => [
                    'user_id' => $id,
                    'user_name' => $string(150),
                    'action' => $string(30),
                    'description' => $string(255),
                    'ip' => $string(45, true),
                    'created' => $date,
                ],
                'foreign' => ['user_id' => ['users', 'setNull']],
            ],
            'password_resets' => [
                'columns' => [
                    'user_id' => ['type' => 'integer', 'null' => false, 'unsigned' => true],
                    'token_hash' => $string(64),
                    'created' => $date,
                ],
                'unique' => ['token_hash'],
                'foreign' => ['user_id' => ['users', 'cascade']],
            ],
            'login_attempts' => [
                'columns' => [
                    'email' => $string(150),
                    'ip' => $string(45),
                    'created' => $date,
                ],
            ],
        ];
    }

    /**
     * Build and run the CREATE TABLE statement for one table.
     *
     * @param string $name Table name.
     * @param array<string, array> $definition Columns, unique columns and foreign keys.
     * @return void
     */
    private function createTable(string $name, array $definition): void
    {
        /** @var \Cake\Database\Connection $db */
        $db = ConnectionManager::get('default');
        $schema = new TableSchema($name);
        $schema->addColumn('id', ['type' => 'integer', 'null' => false, 'unsigned' => true, 'autoIncrement' => true]);
        foreach ($definition['columns'] as $column => $options) {
            // A foreign key must have the same number type as the ID it points to.
            // Databases made with the first version have signed IDs, newer ones unsigned.
            if (isset($definition['foreign'][$column])) {
                $target = $db->getSchemaCollection()
                    ->describe($definition['foreign'][$column][0], ['forceRefresh' => true]);
                $options['unsigned'] = $target->getColumn('id')['unsigned'] ?? false;
            }
            $schema->addColumn($column, $options);
        }
        $schema->addConstraint('primary', ['type' => 'primary', 'columns' => ['id']]);
        foreach ($definition['unique'] ?? [] as $column) {
            $schema->addConstraint("{$name}_{$column}_unique", ['type' => 'unique', 'columns' => [$column]]);
        }
        foreach ($definition['foreign'] ?? [] as $column => [$table, $onDelete]) {
            $schema->addConstraint("{$name}_{$column}_fk", [
                'type' => 'foreign',
                'columns' => [$column],
                'references' => [$table, 'id'],
                'update' => 'cascade',
                'delete' => $onDelete,
            ]);
        }
        foreach ($schema->createSql($db) as $sql) {
            $db->execute($sql);
        }
    }

    /**
     * One demo account for each role, plus a student and a company waiting for approval.
     *
     * @return void
     */
    private function addDemoAccounts(): void
    {
        $Users = $this->fetchTable('Users');
        $Classes = $this->fetchTable('StudentClasses');

        $add = function (array $data) use ($Users) {
            $user = $Users->newEmptyEntity();
            $user->patch($data + ['password' => self::DEMO_PASSWORD, 'status' => 'active'], ['guard' => false]);

            return $Users->saveOrFail($user);
        };

        $add(['name' => 'System Admin', 'email' => 'admin@showcase.test', 'role' => 'admin']);
        $lecturer = $add([ 'name' => 'Demo Lecturer', 'email' => 'lecturer@showcase.test', 'role' => 'lecturer', 'id_number' => 'L1001',]);
        $firstClass = null;
        foreach (['CDIM2625A', 'CDIM2625B', 'CDIM2625C'] as $i => $name) {
            $class = $Classes->saveOrFail($Classes->newEntity([
                'name' => $name,
                'programme' => 'CDIM262',
                'lecturer_id' => $i === 0 ? $lecturer->id : null,
            ]));
            $firstClass ??= $class;
        }
        $add([
            'name' => 'Demo Student', 'email' => 'student@showcase.test', 'role' => 'student',
            'id_number' => '2026100001', 'class_id' => $firstClass->id,
        ]);

        $add([
            'name' => 'Pending Student', 'email' => 'newstudent@showcase.test', 'role' => 'student', 'status' => 'pending',
            'id_number' => '2026100002', 'class_id' => $firstClass->id,
        ]);

        $Companies = $this->fetchTable('Companies');
        $companies = [
            ['Demo Company', 'company@showcase.test', 'active', 'DEMO-001'],
            ['Pending Company', 'pending@showcase.test', 'pending', 'DEMO-002'],
        ];
        foreach ($companies as [$name, $email, $status, $number]) {
            $user = $add(['name' => $name . ' HR', 'email' => $email, 'role' => 'company', 'status' => $status]);
            $company = $Companies->newEntity(['name' => $name, 'registration_no' => $number, 'phone' => '0300000000']);
            $company->user_id = $user->id;
            $Companies->saveOrFail($company);
        }
    }
}
