<?php
/**
 * @var \App\View\AppView $this
 * @var array<string, int> $counts
 * @var \Cake\Collection\CollectionInterface $pending
 * @var \Cake\Collection\CollectionInterface $logs
 * @var array<string, int> $months
 * @var list<array{id: int, name: string, total: int}> $classes
 */
$this->assign('title', 'Admin dashboard');
$stats = [
    'Students' => [$counts['student'], ['controller' => 'Users', 'action' => 'index', '?' => ['role' => 'student']]],
    'Lecturers' => [$counts['lecturer'], ['controller' => 'Users', 'action' => 'index', '?' => ['role' => 'lecturer']]],
    'Companies' => [$counts['company'], ['controller' => 'Users', 'action' => 'index', '?' => ['role' => 'company']]],
    'Classes' => [$counts['class'], ['controller' => 'StudentClasses', 'action' => 'index']],
];
// The biggest value fills the chart. At least 1, so an empty chart never divides by 0.
$mostAccounts = max(1, ...array_values($months));
$mostStudents = max(1, ...array_column($classes, 'total'));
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

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <section class="box h-100">
            <h2>New accounts each month</h2>
            <ol class="columns">
                <?php foreach ($months as $month => $total) : ?>
                    <li title="<?= h("$month: $total new") ?>">
                        <span class="plot">
                            <span class="value"><?= $total ?></span>
                            <span class="bar" style="height: <?= round($total / $mostAccounts * 100) ?>%"></span>
                        </span>
                        <span class="name"><?= h($month) ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
    </div>
    <div class="col-lg-6">
        <section class="box h-100">
            <h2>Active students in each class</h2>
            <?php if (!$classes) : ?>
                <p class="text-secondary mb-0">No classes yet.</p>
            <?php endif; ?>
            <ol class="bars">
                <?php foreach ($classes as $class) : ?>
                    <li title="<?= h("{$class['name']}: {$class['total']}") ?>">
                        <?= $this->Html->link($class['name'], ['controller' => 'StudentClasses', 'action' => 'view', $class['id']], ['class' => 'name']) ?>
                        <span class="track"><span class="bar" style="width: <?= round($class['total'] / $mostStudents * 100) ?>%"></span></span>
                        <span class="value"><?= $class['total'] ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
            <?php if ($counts['class'] > count($classes)) : ?>
                <p class="small text-secondary mt-2 mb-0">Showing the <?= count($classes) ?> biggest of <?= $counts['class'] ?> classes.</p>
            <?php endif; ?>
        </section>
    </div>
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
