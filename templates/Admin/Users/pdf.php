<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Collection\CollectionInterface $users
 * @var array<string, string> $filters
 * @var array<string, string> $roles
 * @var array<string, string> $statuses
 */
// Say which filters were used, so a printed list is never mistaken for the full list.
$used = [];
if ($filters['q'] !== '') {
    $used[] = 'Search: ' . $filters['q'];
}
if ($filters['role'] !== '') {
    $used[] = 'Role: ' . ($roles[$filters['role']] ?? $filters['role']);
}
if ($filters['status'] !== '') {
    $used[] = 'Status: ' . ($statuses[$filters['status']] ?? $filters['status']);
}
?>
<p class="info">
    System Repository | Made on <?= h($this->Time->format(new \Cake\I18n\DateTime(), 'd MMM y, h:mm a')) ?> | Total: <?= count($users) ?><br>
    <?= h($used ? implode(' | ', $used) : 'All users') ?>
</p>
<table>
    <thead><tr>
        <th style="width: 6%">No.</th><th style="width: 21%">Name</th><th style="width: 26%">Email</th>
        <th style="width: 10%">Role</th><th style="width: 14%">Number</th><th style="width: 13%">Class or company</th><th style="width: 10%">Status</th>
    </tr></thead>
    <tbody>
    <?php $no = 0; ?>
    <?php foreach ($users as $user) : ?>
        <tr>
            <td><?= ++$no ?></td>
            <td><?= h($user->name) ?></td>
            <td><?= h($user->email) ?></td>
            <td><?= h($roles[$user->role] ?? $user->role) ?></td>
            <td><?= h($user->company->registration_no ?? $user->id_number ?? '-') ?></td>
            <td><?= h($user->groupName()) ?></td>
            <td><?= h($statuses[$user->status] ?? $user->status) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if ($no === 0) : ?>
        <tr><td colspan="7">No users found.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
