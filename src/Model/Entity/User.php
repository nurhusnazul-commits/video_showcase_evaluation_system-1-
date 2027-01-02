<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * One account in the system.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property string $role
 * @property string $status
 */
class User extends Entity
{
    /**
     * Role and status are not listed, so a form can never change them by itself.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'name' => true,
        'email' => true,
        'password' => true,
        'password_confirm' => true,
        'id_number' => true,
        'class_id' => true,
        'company' => true,
    ];

    /**
     * Never shown when a user is converted to an array or JSON.
     *
     * @var list<string>
     */
    protected array $_hidden = ['password', 'password_confirm'];

    /**
     * The class of a student, the classes of a lecturer, or the company name.
     *
     * @return string
     */
    public function groupName(): string
    {
        return match ($this->role) {
            'student' => $this->student_class->name ?? '-',
            'company' => $this->company->name ?? '-',
            'lecturer' => implode(', ', array_column($this->taught_classes ?? [], 'name')) ?: '-',
            default => '-',
        };
    }

    /**
     * Passwords are always hashed before they are saved.
     *
     * @param string $password Plain password.
     * @return string
     */
    protected function _setPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }
}
