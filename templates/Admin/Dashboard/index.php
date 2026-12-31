<?php
/**
 * @var \App\View\AppView $this
 * @var array<string, int> $counts
 * @var \Cake\Collection\CollectionInterface $pending
 * @var \Cake\Collection\CollectionInterface $logs
 */
$this->assign('title', 'Admin dashboard');
$stats = [
    'Students' => [$counts['student'], ['controller' => 'Users', 'action' => 'index', '?' => ['role' => 'student']]],
    'Lecturers' => [$counts['lecturer'], ['controller' => 'Users', 'action' => 'index', '?' => ['role' => 'lecturer']]],
    'Companies' => [$counts['company'], ['controller' => 'Users', 'action' => 'index', '?' => ['role' => 'company']]],
    'Classes' => [$counts['class'], ['controller' => 'StudentClasses', 'action' => 'index']],
];
?>
<section class="hero">
    <h1>Admin dashboard</h1>
    <p>Approve registrations and manage accounts.</p>
</section>
<div class="row g-3 mb-3">
    <?php foreach ($stats as $label => [$number, $url]) : ?>
        <div class="col-6 col-lg-3">
            <a class="box stat" href="<?= $this->Url->build($url) ?>"><strong><?= h($number) ?></strong><?= h($label) ?></a>
        </div>
    <?php endforeach; ?>
</div>

<section class="box mb-3">
    <h2>Registrations waiting for approval</h2>
    <?php if ($pending->isEmpty()) : ?>
        <p class="text-secondary mb-0">Nothing is waiting.</p>
    <?php else : ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Name</th><th>Role</th><th>Number</th><th>Class or company</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody>
                <?php foreach ($pending as $user) : ?>
                    <tr>
                        <td><?= $this->Html->link($user->name, ['controller' => 'Users', 'action' => 'view', $user->id]) ?><br><small><?= h($user->email) ?></small></td>
                        <td><?= h(ucfirst($user->role)) ?></td>
                        <td><?= h($user->company->registration_no ?? $user->id_number ?? '-') ?></td>
                        <td><?= h($user->company->name ?? $user->student_class->name ?? '-') ?></td>
                        <td><div class="row-actions">
                            <?= $this->Form->postLink('Approve', ['controller' => 'Users', 'action' => 'status', $user->id, 'active'], ['class' => 'btn btn-sm btn-primary']) ?>
                            <?= $this->Form->postLink('Reject', ['controller' => 'Users', 'action' => 'status', $user->id, 'blocked'], ['class' => 'btn btn-sm btn-outline-danger', 'confirm' => 'Reject this registration?']) ?>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="box">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="mb-0">Latest activity</h2>
        <?= $this->Html->link('See all', ['controller' => 'ActivityLogs', 'action' => 'index']) ?>
    </div>
    <?= $this->element('activity_rows', ['logs' => $logs]) ?>
</section>
