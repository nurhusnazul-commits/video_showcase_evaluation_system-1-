<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $authUser
 * @var \Cake\Datasource\Paging\PaginatedInterface $users
 * @var array<string, string> $filters
 * @var array<string, string> $roles
 * @var array<string, string> $statuses
 */
$isLecturers = $filters['role'] === 'lecturer';
$title = $isLecturers ? 'Lecturers' : 'Users';
$this->assign('title', $title);
?>
<section class="hero d-flex flex-wrap justify-content-between align-items-center gap-3">
    <h1 class="mb-0"><?= h($title) ?></h1>
    <?= $this->Html->link($isLecturers ? 'Add lecturer' : 'Add user', ['action' => 'add', '?' => array_filter(['role' => $filters['role']])], ['class' => 'btn btn-light']) ?>
</section>
<?= $this->Form->create(null, ['type' => 'get', 'valueSources' => ['query'], 'class' => 'box mb-3']) ?>
<div class="row g-2 align-items-end">
    <div class="col-md-5"><?= $this->Form->control('q', ['label' => 'Search by name, email, number, class or company']) ?></div>
    <div class="col-6 col-md-2"><?= $this->Form->control('role', ['label' => 'Role', 'options' => $roles, 'empty' => 'All']) ?></div>
    <div class="col-6 col-md-2"><?= $this->Form->control('status', ['label' => 'Status', 'options' => $statuses, 'empty' => 'All']) ?></div>
    <div class="col-md-3 mb-3 d-flex gap-2">
        <button class="btn btn-primary">Search</button>
        <?= $this->Html->link('Clear', ['action' => 'index', '?' => $isLecturers ? ['role' => 'lecturer'] : []], ['class' => 'btn btn-outline-primary']) ?>
    </div>
</div>
<?= $this->Form->end() ?>

<div class="box">
<?php if (count($users) === 0) : ?>
    <p class="mb-0">No users found.</p>
<?php else : ?>
    <div class="table-responsive">
        <table class="table">
            <thead><tr>
                <th><?= $this->Paginator->sort('name', 'Name') ?></th>
                <th><?= $this->Paginator->sort('role', 'Role') ?></th>
                <th>Class or company</th>
                <th><?= $this->Paginator->sort('status', 'Status') ?></th>
                <th><?= $this->Paginator->sort('last_login', 'Last login') ?></th>
                <th><span class="visually-hidden">Actions</span></th>
            </tr></thead>
            <tbody>
            <?php foreach ($users as $user) : ?>
                <?php
                $detail = match ($user->role) {
                    'student' => $user->student_class->name ?? '-',
                    'company' => $user->company->name ?? '-',
                    'lecturer' => implode(', ', array_column($user->taught_classes, 'name')) ?: '-',
                    default => '-',
                };
                ?>
                <tr>
                    <td><?= $this->Html->link($user->name, ['action' => 'view', $user->id]) ?><br><small><?= h($user->email) ?></small></td>
                    <td><?= h($roles[$user->role] ?? $user->role) ?></td>
                    <td><?= h($detail) ?></td>
                    <td><span class="tag <?= h($user->status) ?>"><?= h($statuses[$user->status] ?? $user->status) ?></span></td>
                    <td class="nowrap"><?= $user->last_login ? h($this->Time->format($user->last_login, 'd MMM y')) : 'Never' ?></td>
                    <td><div class="row-actions">
                        <?php if ($user->status === 'pending') : ?>
                            <?= $this->Form->postLink('Approve', ['action' => 'status', $user->id, 'active'], ['class' => 'btn btn-sm btn-primary']) ?>
                        <?php endif; ?>
                        <?= $this->Html->link('Edit', ['action' => 'edit', $user->id], ['class' => 'btn btn-sm btn-outline-primary']) ?>
                        <?php if ($user->id !== $authUser->id) : ?>
                            <?= $this->Form->postLink('Delete', ['action' => 'delete', $user->id], ['class' => 'btn btn-sm btn-outline-danger', 'confirm' => "Delete {$user->name}? This cannot be undone."]) ?>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->element('pagination') ?>
<?php endif; ?>
</div>
