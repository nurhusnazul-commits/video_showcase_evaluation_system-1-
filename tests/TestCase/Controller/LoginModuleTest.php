<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Service\AccountSetup;
use Cake\Core\Configure;
use Cake\Datasource\ConnectionManager;
use Cake\I18n\DateTime;
use Cake\Mailer\TransportFactory;
use Cake\TestSuite\EmailTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\TestSuite\TestEmailTransport;

/**
 * Tests for login, company registration and the admin pages.
 */
class LoginModuleTest extends TestCase
{
    use EmailTrait;
    use IntegrationTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        Configure::write('debug', true);
        // Start every test with fresh tables and the demo accounts.
        $db = ConnectionManager::get('test');
        $db->disableConstraints(function ($db): void {
            foreach ($db->getSchemaCollection()->listTables() as $table) {
                $db->execute("DROP TABLE $table");
            }
        });
        (new AccountSetup())->run();
        $this->enableCsrfToken();
        $this->enableRetainFlashMessages();
    }

    private function user(string $role)
    {
        return $this->fetchTable('Users')->find()->where(['email' => "$role@showcase.test"])->firstOrFail();
    }

    private function loginAs(string $role): void
    {
        $user = $this->user($role);
        $this->session(['Auth' => ['id' => $user->id, 'key' => hash('sha256', $user->password)]]);
    }

    private function tryLogin(string $email, string $password = AccountSetup::DEMO_PASSWORD, string $query = ''): void
    {
        $this->post('/login' . $query, ['email' => $email, 'password' => $password]);
    }

    private function companyForm(array $change = []): array
    {
        return array_replace_recursive([
            'name' => 'Ali', 'email' => 'hr@new.test', 'password' => 'Secret123', 'password_confirm' => 'Secret123',
            'company' => ['name' => 'New Sdn Bhd', 'registration_no' => '202601000001', 'phone' => '03-1234 5678'],
        ], $change);
    }

    public function testEachRoleOpensItsOwnPage(): void
    {
        foreach (['admin' => '/admin', 'lecturer' => '/student', 'student' => '/student', 'company' => '/'] as $role => $page) {
            $this->tryLogin(strtoupper($role) . '@showcase.test ');
            $this->assertRedirectEquals($page, $role);
            $this->assertSession($this->user($role)->id, 'Auth.id');
        }
    }

    public function testWrongLoginAndLock(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->tryLogin('admin@showcase.test', 'wrong');
            $this->assertResponseContains('Wrong email or password.');
        }
        $this->assertResponseNotContains('value="wrong"');
        $this->tryLogin('admin@showcase.test');
        $this->assertResponseContains('Too many failed logins');
        $this->tryLogin('student@showcase.test');
        $this->assertRedirect();
    }

    public function testEmptyAndBrokenInput(): void
    {
        $this->tryLogin('', '');
        $this->assertResponseContains('Please enter your email and password.');
        $this->post('/login', ['email' => ['x'], 'password' => ['y']]);
        $this->assertResponseOk();
        $this->tryLogin("' OR 1=1 -- ");
        $this->assertResponseContains('Wrong email or password.');
    }

    public function testPendingAndBlockedCannotLogin(): void
    {
        $this->tryLogin('pending@showcase.test');
        $this->assertResponseContains('waiting for admin approval');
        $this->tryLogin('pending@showcase.test', 'wrong');
        $this->assertResponseNotContains('waiting for admin approval');
        $this->fetchTable('Users')->updateAll(['status' => 'blocked'], ['email' => 'student@showcase.test']);
        $this->tryLogin('student@showcase.test');
        $this->assertResponseContains('has been blocked');
    }

    public function testRedirectAfterLogin(): void
    {
        $this->get('/admin/users?role=student');
        $this->assertRedirectContains('/login?redirect=');
        $this->tryLogin('admin@showcase.test', AccountSetup::DEMO_PASSWORD, '?redirect=%2Fadmin%2Fusers%3Frole%3Dstudent');
        $this->assertRedirectEquals('/admin/users?role=student');
        foreach (['https://evil.test', '//evil.test', '/\\evil.test', "/\t/evil.test"] as $bad) {
            $this->tryLogin('admin@showcase.test', AccountSetup::DEMO_PASSWORD, '?redirect=' . urlencode($bad));
            $this->assertRedirectEquals('/admin');
        }
    }

    public function testRolesCannotOpenAdminPages(): void
    {
        $pages = ['/admin', '/admin/users', '/admin/users/add', '/admin/student-classes', '/admin/activity-logs'];
        foreach (['lecturer', 'student', 'company'] as $role) {
            foreach ($pages as $page) {
                $this->loginAs($role);
                $this->get($page);
                $this->assertRedirect(null, "$role $page");
            }
            $this->loginAs($role);
            $this->post('/admin/users/delete/' . $this->user('admin')->id);
            $this->assertRedirect();
            $this->user('admin');
        }
    }

    public function testEveryPageOpens(): void
    {
        $id = $this->user('lecturer')->id;
        $pages = [
            'admin' => [
                '/admin', '/admin/users', '/admin/users?q=demo&role=lecturer&status=active&sort=last_login&direction=desc',
                "/admin/users/view/$id", "/admin/users/edit/$id", '/admin/users/add?role=company',
                '/admin/users/edit/' . $this->user('company')->id, '/admin/users/edit/' . $this->user('student')->id,
                '/admin/student-classes', '/admin/student-classes/view/1', '/admin/student-classes/edit/1',
                '/admin/student-classes/add', '/admin/activity-logs', '/admin/activity-logs?from=2020-01-01&to=bad', '/account',
            ],
            'lecturer' => ['/lecturer'],
            'student' => ['/dashboard', '/account'],
            'company' => ['/account'],
        ];
        foreach ($pages as $role => $urls) {
            foreach ($urls as $url) {
                $this->loginAs($role);
                $this->get($url);
                $this->assertResponseOk($url);
            }
        }
    }

    public function testBlockedUserIsLoggedOutAtOnce(): void
    {
        $this->loginAs('student');
        $this->fetchTable('Users')->updateAll(['status' => 'blocked'], ['email' => 'student@showcase.test']);
        $this->get('/dashboard');
        $this->assertRedirectContains('/login');
    }

    public function testLogout(): void
    {
        $this->loginAs('student');
        $this->get('/logout');
        $this->assertResponseCode(405);
        $this->loginAs('student');
        $this->post('/logout');
        $this->assertRedirectContains('/login');
        $this->assertSame(1, $this->fetchTable('ActivityLogs')->find()->where(['action' => 'logout'])->count());
    }

    public function testRegisterThenApprove(): void
    {
        // A visitor cannot make themselves an active admin.
        $this->post('/register?type=company', $this->companyForm() + ['role' => 'admin', 'status' => 'active']);
        $this->assertRedirectContains('/login');
        $user = $this->fetchTable('Users')->find()->where(['email' => 'hr@new.test'])->contain('Companies')->firstOrFail();
        $this->assertSame(['company', 'pending', 'New Sdn Bhd'], [$user->role, $user->status, $user->company->name]);
        $this->assertNotSame('Secret123', $user->password);

        $this->loginAs('admin');
        $this->post("/admin/users/status/{$user->id}/active");
        $this->assertMailSentTo('hr@new.test');
        $this->_session = [];
        $this->tryLogin('hr@new.test', 'Secret123');
        $this->assertRedirectEquals('/');
    }

    public function testRegisterErrors(): void
    {
        $cases = [
            'This email is already registered.' => ['email' => 'Admin@showcase.test'],
            'This company is already registered.' => ['company' => ['registration_no' => 'DEMO-001']],
            'The two passwords are not the same.' => ['password_confirm' => 'Other123'],
            'Use at least 8 characters.' => ['password' => 'a1', 'password_confirm' => 'a1'],
            'Use at least one letter and one number.' => ['password' => 'abcdefgh', 'password_confirm' => 'abcdefgh'],
            'Please enter a valid email.' => ['email' => 'abc'],
            'Please enter a valid phone number.' => ['company' => ['phone' => 'abc']],
        ];
        $before = $this->fetchTable('Users')->find()->count();
        foreach ($cases as $message => $change) {
            $this->post('/register?type=company', $this->companyForm($change));
            $this->assertResponseContains($message);
        }
        $this->post('/register?type=company', ['company' => 'x']);
        $this->assertResponseOk();
        $this->assertSame($before, $this->fetchTable('Users')->find()->count());
    }

    public function testAdminManagesUsers(): void
    {
        $this->loginAs('admin');
        $form = ['name' => 'Siti', 'email' => 'siti@new.test', 'password' => 'Secret123', 'password_confirm' => 'Secret123'];
        $this->post('/admin/users/add', $form + ['role' => 'student', 'class_id' => '']);
        $this->assertResponseContains('Please choose a class for the student.');
        $this->post('/admin/users/add', $form + ['role' => 'student', 'class_id' => '1', 'id_number' => '123']);
        $this->assertRedirectContains('/admin/users/view/');
        $user = $this->fetchTable('Users')->find()->where(['email' => 'siti@new.test'])->firstOrFail();
        $old = $user->password;

        // Edit without a password keeps the old one, and the role cannot be changed.
        $this->post("/admin/users/edit/{$user->id}", [
            'name' => 'Siti Nur', 'email' => 'siti@new.test', 'class_id' => '2', 'role' => 'admin',
            'password' => '', 'password_confirm' => '',
        ]);
        $this->assertRedirect();
        $user = $this->fetchTable('Users')->get($user->id);
        $this->assertSame(['Siti Nur', 'student', 2, $old], [$user->name, $user->role, $user->class_id, $user->password]);

        $company = ['name' => 'Co', 'registration_no' => 'X1', 'phone' => '0312345678'];
        $this->post('/admin/users/add', ['email' => 'co@new.test', 'role' => 'company', 'company' => $company] + $form);
        $this->assertRedirect();
        $made = $this->fetchTable('Users')->find()->where(['email' => 'co@new.test'])->contain('Companies')->firstOrFail();
        $this->post("/admin/users/edit/{$made->id}", ['name' => 'Co HR', 'company' => ['name' => 'Co 2'] + $company]);
        $this->assertRedirect();
        $this->assertSame(1, $this->fetchTable('Companies')->find()->where(['user_id' => $made->id, 'name' => 'Co 2'])->count());
        $this->post("/admin/users/delete/{$made->id}");
        $this->assertSame(0, $this->fetchTable('Companies')->find()->where(['user_id' => $made->id])->count());

        $admin = $this->user('admin')->id;
        $this->post("/admin/users/delete/$admin");
        $this->post("/admin/users/status/$admin/blocked");
        $this->assertSame('active', $this->user('admin')->status);
    }

    public function testAdminManagesClasses(): void
    {
        $this->loginAs('admin');
        $lecturer = $this->user('lecturer');
        $this->post('/admin/student-classes/add', ['name' => 'NEW1', 'programme' => 'P', 'lecturer_id' => $lecturer->id]);
        $this->assertRedirect();
        $this->post('/admin/student-classes/add', ['name' => 'NEW1', 'programme' => 'P', 'lecturer_id' => '']);
        $this->assertResponseContains('This class already exists.');
        $this->post('/admin/student-classes/add', ['name' => 'NEW2', 'programme' => 'P', 'lecturer_id' => $this->user('student')->id]);
        $this->assertResponseContains('Please choose a lecturer.');
        $this->post('/admin/student-classes/delete/1');
        $this->assertFlashMessage('CDIM2625A still has students. Move them to another class first.');

        // Deleting a lecturer keeps the class, without a lecturer.
        $this->post("/admin/users/delete/{$lecturer->id}");
        $this->assertRedirect();
        $class = $this->fetchTable('StudentClasses')->find()->where(['name' => 'NEW1'])->firstOrFail();
        $this->assertNull($class->lecturer_id);
        $this->post("/admin/student-classes/delete/{$class->id}");
        $this->assertFalse($this->fetchTable('StudentClasses')->exists(['name' => 'NEW1']));
    }

    public function testChangePassword(): void
    {
        $this->loginAs('student');
        $form = ['current_password' => 'wrong', 'password' => 'Newpass123', 'password_confirm' => 'Newpass123'];
        $this->post('/account', $form);
        $this->assertResponseContains('The current password is wrong.');
        $this->post('/account', ['current_password' => AccountSetup::DEMO_PASSWORD] + $form);
        $this->assertRedirectContains('/account');
        $this->assertTrue(password_verify('Newpass123', $this->user('student')->password));
        // The old session (made with the old password) no longer works.
        $this->get('/account');
        $this->assertRedirectContains('/login');
    }

    public function testNamesAreEscaped(): void
    {
        $this->fetchTable('Users')->updateAll(['name' => '<script>x</script>'], ['email' => 'student@showcase.test']);
        $this->loginAs('admin');
        $this->get('/admin/users');
        $this->assertResponseNotContains('<script>x</script>');
    }

    private function studentForm(array $change = []): array
    {
        return $change + [
            'name' => 'Aina', 'email' => 'aina@new.test', 'id_number' => '2026555555', 'class_id' => '1',
            'password' => 'Secret123', 'password_confirm' => 'Secret123',
        ];
    }

    public function testStudentRegistersAndGetsEmail(): void
    {
        $this->get('/register');
        $this->assertResponseContains('CDIM2625A');
        $this->post('/register', $this->studentForm(['role' => 'admin', 'status' => 'active', 'company' => ['name' => 'x']]));
        $this->assertRedirectContains('/login');
        $user = $this->fetchTable('Users')->find()->where(['email' => 'aina@new.test'])->contain('Companies')->firstOrFail();
        $this->assertSame(['student', 'pending', 1, null], [$user->role, $user->status, $user->class_id, $user->company]);
        $this->tryLogin('aina@new.test', 'Secret123');
        $this->assertResponseContains('waiting for admin approval');
        $this->assertNoMailSent();

        $this->loginAs('admin');
        $this->get('/admin');
        $this->assertResponseContains('2026555555');
        $this->post("/admin/users/status/{$user->id}/active");
        $this->assertMailCount(1);
        $this->assertMailSentTo('aina@new.test');
        $this->assertMailSubjectContains('approved');
        $this->assertMailContainsText('/login');

        $this->_session = [];
        $this->tryLogin('aina@new.test', 'Secret123');
        $this->assertRedirectEquals('/student');
    }

    public function testStudentRegisterErrors(): void
    {
        $cases = [
            'Please enter your matric number.' => ['id_number' => ''],
            'This number is already registered.' => ['id_number' => '2026100001'],
            'Please choose a class for the student.' => ['class_id' => ''],
            'This class does not exist.' => ['class_id' => '999'],
        ];
        foreach ($cases as $message => $change) {
            $this->post('/register', $this->studentForm($change));
            $this->assertResponseContains($message);
        }
    }

    public function testRejectSendsEmailButBlockDoesNot(): void
    {
        $this->loginAs('admin');
        $this->post('/admin/users/status/' . $this->user('newstudent')->id . '/blocked');
        $this->assertMailSubjectContains('not approved');
        $this->post('/admin/users/status/' . $this->user('student')->id . '/blocked');
        $this->assertMailCount(1);
    }

    public function testApprovalStillWorksWhenEmailFails(): void
    {
        $old = TransportFactory::getConfig('default');
        TransportFactory::drop('default');
        TransportFactory::setConfig('default', ['className' => 'Smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 1]);
        $this->loginAs('admin');
        $this->post('/admin/users/status/' . $this->user('newstudent')->id . '/active');
        TransportFactory::drop('default');
        TransportFactory::setConfig('default', $old);
        $this->assertRedirect();
        $this->assertSame('active', $this->user('newstudent')->status);
        $this->assertFlashMessage('Approved Pending Student, but the email was not sent. Please tell them yourself.');
    }

    /**
     * Ask for a link and return its code from the email.
     */
    private function askForLink(string $email): string
    {
        $this->post('/forgot-password', ['email' => $email]);
        $this->assertRedirectContains('/login');
        $messages = TestEmailTransport::getMessages();
        preg_match('#/reset-password/([0-9a-f]{64})#', end($messages)->getBodyText(), $match);

        return $match[1];
    }

    public function testForgotPassword(): void
    {
        $old = $this->user('student')->password;
        $token = $this->askForLink(' Student@showcase.test');
        $this->assertMailSentTo('student@showcase.test');
        $saved = $this->fetchTable('PasswordResets')->find()->firstOrFail();
        $this->assertNotSame($token, $saved->token_hash);

        // A weak or different password keeps the link open.
        $this->get("/reset-password/$token");
        $this->assertResponseOk();
        $this->assertHeader('Referrer-Policy', 'no-referrer');
        $this->post("/reset-password/$token", ['password' => 'short', 'password_confirm' => 'short']);
        $this->assertResponseContains('Use at least 8 characters.');
        $this->post("/reset-password/$token", ['password' => 'Newpass123', 'password_confirm' => 'Other123']);
        $this->assertResponseContains('The two passwords are not the same.');
        $this->post("/reset-password/$token", ['password' => ['x']]);
        $this->assertResponseOk();
        $this->assertSame($old, $this->user('student')->password);

        // Extra fields cannot change anything else, and an old login lock is removed.
        for ($i = 0; $i < 5; $i++) {
            $this->tryLogin('student@showcase.test', 'wrong');
        }
        $good = ['password' => 'Newpass123', 'password_confirm' => 'Newpass123'];
        $this->post("/reset-password/$token", $good + ['role' => 'admin', 'email' => 'x@x.test']);
        $this->assertRedirectContains('/login');
        $this->assertSame('student', $this->user('student')->role);

        // The link works only once.
        $this->post("/reset-password/$token", ['password' => 'Hacker123', 'password_confirm' => 'Hacker123']);
        $this->assertRedirectContains('/forgot-password');
        $this->tryLogin('student@showcase.test');
        $this->assertResponseContains('Wrong email or password.');
        $this->tryLogin('student@showcase.test', 'Newpass123');
        $this->assertRedirectEquals('/student');
    }

    public function testForgotPasswordLinkExpiresAndNewestWins(): void
    {
        $Resets = $this->fetchTable('PasswordResets');
        $first = $this->askForLink('student@showcase.test');
        // Asking again at once sends nothing.
        $this->post('/forgot-password', ['email' => 'student@showcase.test']);
        $this->assertMailCount(1);

        $Resets->updateAll(['created' => DateTime::now()->subMinutes(59)], []);
        $this->get("/reset-password/$first");
        $this->assertResponseOk();
        $second = $this->askForLink('student@showcase.test');
        $this->get("/reset-password/$first");
        $this->assertRedirectContains('/forgot-password');

        $Resets->updateAll(['created' => DateTime::now()->subMinutes(61)], []);
        $this->get("/reset-password/$second");
        $this->assertRedirectContains('/forgot-password');
        foreach (['/reset-password', '/reset-password/abc'] as $bad) {
            $this->get($bad);
            $this->assertRedirectContains('/forgot-password');
        }
    }

    public function testForgotPasswordDoesNotTellWhoHasAnAccount(): void
    {
        $message = 'If this email has an active account, a link is on its way. Check Spam too. No email? Ask the admin.';
        foreach (['nobody@showcase.test', 'pending@showcase.test', 'student@showcase.test'] as $email) {
            $this->post('/forgot-password', ['email' => $email]);
            $this->assertFlashMessage($message);
        }
        $this->assertMailCount(1);
        $this->post('/forgot-password', ['email' => ['x']]);
        $this->assertResponseOk();
    }

    public function testBlockedUserCannotUseLink(): void
    {
        $token = $this->askForLink('student@showcase.test');
        $this->fetchTable('Users')->updateAll(['status' => 'blocked'], ['email' => 'student@showcase.test']);
        $this->get("/reset-password/$token");
        $this->assertRedirectContains('/forgot-password');
    }

    public function testExportUsersPdf(): void
    {
        $this->loginAs('admin');
        $this->get('/admin/users?role=student&q=demo');
        $this->assertResponseContains('/admin/users/export-pdf?q=demo&amp;role=student');
        foreach (['', '?role=student&q=demo', '?q=nobody-here', '?role[]=x'] as $query) {
            $this->loginAs('admin');
            $this->get('/admin/users/export-pdf' . $query);
            $this->assertResponseOk($query);
            $this->assertContentType('application/pdf');
            $this->assertStringStartsWith('%PDF-', (string)$this->_response->getBody());
        }
        $this->assertTrue($this->fetchTable('ActivityLogs')->exists(['action' => 'export']));
        $this->loginAs('student');
        $this->get('/admin/users/export-pdf');
        $this->assertRedirect();
    }

    public function testExportActivityLogPdf(): void
    {
        $this->tryLogin('student@showcase.test');
        foreach (['', '?action=login&from=2026-01-01&to=2099-01-01', '?q=nothing-here', '?from=bad'] as $query) {
            $this->loginAs('admin');
            $this->get('/admin/activity-logs/export-pdf' . $query);
            $this->assertResponseOk($query);
            $this->assertContentType('application/pdf');
            $this->assertStringStartsWith('%PDF-', (string)$this->_response->getBody());
        }
        $this->loginAs('lecturer');
        $this->get('/admin/activity-logs/export-pdf');
        $this->assertRedirect();
    }

    public function testDashboardCharts(): void
    {
        $Users = $this->fetchTable('Users');
        // 1 Jan 00:30 in Malaysia is still 31 Dec in UTC. It must count as January.
        DateTime::setTestNow(new DateTime('2027-01-15 04:00:00', 'UTC'));
        $Users->updateAll(['created' => '2026-08-10 00:00:00'], []);
        $Users->updateAll(['created' => '2026-12-31 16:30:00'], ['role' => 'student']);
        $Users->updateAll(['created' => '2026-07-01 00:00:00'], ['role' => 'company']);
        $students = $Users->find()->where(['role' => 'student'])->count();
        $active = $Users->find()->where(['role' => 'student', 'status' => 'active', 'class_id' => 1])->count();
        $others = $Users->find()->where(['role IN' => ['admin', 'lecturer']])->count();
        $this->loginAs('admin');
        $this->get('/admin');
        DateTime::setTestNow(null);
        $this->assertResponseOk();
        $this->assertSame(
            ['Aug 2026' => $others, 'Sep 2026' => 0, 'Oct 2026' => 0, 'Nov 2026' => 0, 'Dec 2026' => 0, 'Jan 2027' => $students],
            $this->viewVariable('months'),
        );
        $this->assertSame(['id' => 1, 'name' => 'CDIM2625A', 'total' => $active], $this->viewVariable('classes')[0]);

        // No classes and no new accounts must not break the page.
        $Users->updateAll(['created' => null, 'class_id' => null], []);
        $this->fetchTable('StudentClasses')->deleteAll([]);
        $this->loginAs('admin');
        $this->get('/admin');
        $this->assertResponseContains('No classes yet.');
    }
}
