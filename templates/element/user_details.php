<?php
/**
 * The details of one user, with the extra rows for their role.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 */
$rows = ['Name' => $user->name, 'Email' => $user->email, 'Role' => ucfirst($user->role)];
if ($user->role === 'student') {
    $rows['Matric number'] = $user->id_number;
    $rows['Class'] = $user->student_class->name ?? null;
    $rows['Lecturer'] = $user->student_class->lecturer->name ?? null;
} elseif ($user->role === 'company') {
    $rows['Company'] = $user->company->name ?? null;
    $rows['Registration number'] = $user->company->registration_no ?? null;
    $rows['Phone'] = $user->company->phone ?? null;
    $rows['Address'] = $user->company->address ?? null;
} else {
    $rows['Staff number'] = $user->id_number;
}
$rows['Last login'] = $user->last_login ? $this->Time->format($user->last_login, 'd MMM y, h:mm a') : 'Never';
?>
<dl class="info">
    <?php foreach ($rows as $label => $value) : ?>
        <div><dt><?= h($label) ?></dt><dd><?= h($value ?: '-') ?></dd></div>
    <?php endforeach; ?>
</dl>
