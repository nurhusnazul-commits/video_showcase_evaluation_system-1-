# Login, user and admin module

## 1. Run it on your computer (XAMPP, PHP 8.3 or newer)

1. Start **Apache** and **MySQL** in XAMPP.
2. Open http://localhost/phpmyadmin and create a database named `video_showcase`.
   (If the project already works on your computer, keep the database you have.)
3. Open a terminal in the project folder and run `composer install`.
   If it says `ext-intl` is missing, open `php.ini` in XAMPP, change `;extension=intl` to `extension=intl`, and try again.
4. Open `config/app_local.php`. Under `Datasources` > `default`, set:
   - `'username' => 'root'`
   - `'password' => ''`
   - `'database' => 'video_showcase'`
5. Run `bin\cake server`, then open http://localhost:8765/login in Chrome.

The tables and demo accounts are created the first time you log in. You do not need to import SQL.

If you see "Unknown column" after changing or re-creating the database, run `bin\cake cache clear_all`.

## 2. Turn on email (Gmail)

Without this step everything else works, but approval emails are not sent.

1. Choose one Gmail account to send from. A new one for the project is best.
2. Turn on **2-Step Verification** for that account, then open https://myaccount.google.com/apppasswords and create an app password. Google shows 16 letters.
3. Open `config/app_local.php`. Replace the whole `'EmailTransport' => [ ... ],` part at the bottom with this:

```php
    'EmailTransport' => [
        'default' => [
            'className' => 'Smtp',
            'host' => 'smtp.gmail.com',
            'port' => 587,
            'timeout' => 15,
            'tls' => true,
            'username' => 'yourproject@gmail.com',
            'password' => 'the 16 letters, without spaces',
        ],
    ],
    'Email' => [
        'default' => [
            'transport' => 'default',
            'from' => ['yourproject@gmail.com' => 'System Repository'],
        ],
    ],
```

4. Test it: register as a student with your own real email, log in as admin, and click Approve. Check Spam too.

Never put the app password in another file or in the chat. `app_local.php` is not uploaded to GitHub, so it stays on your computer.
The demo emails end in `.test` and are not real, so they never receive anything.
If the email is not sent, the reason is in `logs/error.log`.

## 3. Demo accounts

The password for all of them is `Showcase123`.

| Role | Email | First page after login |
|---|---|---|
| Admin | admin@showcase.test | Admin dashboard |
| Lecturer | lecturer@showcase.test | Their classes |
| Student | student@showcase.test | Their class |
| Company | company@showcase.test | Explore projects |
| Student, not approved yet | newstudent@showcase.test | Cannot log in until the admin approves it |
| Company, not approved yet | pending@showcase.test | Cannot log in until the admin approves it |

These are for testing only. Change the passwords before putting the system online.
They are only created when `debug` is on.

## 4. How it works

- **Role detection:** there is one login page. After the password is checked, the `role` column in `users` decides the first page (`AuthComponent::HOME`).
- **Passwords:** saved as a hash, never as plain text (`User::_setPassword`).
- **Wrong password:** after 5 failed tries, that email is locked for 15 minutes on that connection.
- **Forgot password:** `/forgot-password` emails a link with a random code. The link works once and expires after 60 minutes. Only a hash of the code is saved (`PasswordReset`).
- **Access control:** every admin page extends `AdminController`, which only lets admins in.
- **Registration:** students and companies register at `/register`. The account is `pending` until the admin clicks Approve.
- **Email:** `AccountMailer` emails the user when the admin approves or rejects them. If the email fails, the approval is still saved and the admin sees a message.
- **Blocked user:** logged out on their next click.
- **Activity log:** saves who, what, when and the IP address. Nobody can edit it in the system.

## 5. Database tables (for the ERD)

- `users` (name, email, password, role, status, id_number, class_id, last_login)
- `student_classes` (name, programme, lecturer_id)
- `companies` (user_id, name, registration_no, phone, address)
- `activity_logs` (user_id, user_name, action, description, ip, created)
- `login_attempts` (email, ip, created)
- `password_resets` (user_id, token_hash, created)

Relationships:
- one class has many students (`users.class_id`)
- one lecturer has many classes (`student_classes.lecturer_id`)
- one company account has one company (`companies.user_id`)
- one user has many activity logs (`activity_logs.user_id`)
- one user has at most one open reset link (`password_resets.user_id`)

`users.class_id` is checked by CakePHP (`UsersTable::buildRules`), not by a database foreign key.

## 6. For the other group members

Protect your own controller by adding one line inside the class:

```php
protected ?array $allowedRoles = ['student'];            // only students
protected ?array $allowedRoles = ['student', 'lecturer']; // both
protected ?array $allowedRoles = [];                      // anyone logged in
```

If your controller has its own `beforeFilter` or `beforeRender`, call `parent::beforeFilter($event)` or `parent::beforeRender($event)` first.

Useful code in any controller:

```php
$user = $this->Auth->user();                          // the logged-in user, or null
$this->Auth->record('upload', 'Uploaded a video');    // add to the activity log
$this->usePortal();                                   // use the same side menu and Bootstrap design
```

## 7. Files changed in Explore

- `templates/layout/explore.php`: login, register and logout links in the menu
- `webroot/css/explore.css`: the menu wraps on phones
- `config/routes.php` and `src/Controller/AppController.php`: login routes and access check
