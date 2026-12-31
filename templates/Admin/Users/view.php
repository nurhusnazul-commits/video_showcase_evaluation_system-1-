<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $authUser
 * @var \App\Model\Entity\User $user
 * @var \Cake\Collection\CollectionInterface $logs
 * @var array<string, string> $statuses
 */
$this->assign('title', $user->name);
?>
<section class="hero d-flex flex-wrap justify-content-between align-items-center gap-3">
    <h1 class="mb-0"><?= h($user->name) ?> <span class="tag align-middle <?= h($user->status) ?>"><?= h($statuses[$user->status] ?? $user->status) ?></span></h1>
    <div class="d-flex flex-wrap gap-2">
        <?= $this->Html->link('Edit', ['action' => 'edit', $user->id], ['class' => 'btn btn-light']) ?>
        <?php if ($user->id !== $authUser->id) : ?>
            <?php if ($user->status === 'pending') : ?>
                <?= $this->Form->postLink('Approve', ['action' => 'status', $user->id, 'active'], ['class' => 'btn btn-light']) ?>
                <?= $this->Form->postLink('Reject', ['action' => 'status', $user->id, 'blocked'], ['class' => 'btn btn-outline-light', 'confirm' => "Reject {$user->name}?"]) ?>
            <?php elseif ($user->status === 'active') : ?>
                <?= $this->Form->postLink('Block', ['action' => 'status', $user->id, 'blocked'], ['class' => 'btn btn-outline-light', 'confirm' => "Block {$user->name}? They will be logged out."]) ?>
            <?php else : ?>
                <?= $this->Form->postLink('Unblock', ['action' => 'status', $user->id, 'active'], ['class' => 'btn btn-light']) ?>
            <?php endif; ?>
            <?= $this->Form->postLink('Delete', ['action' => 'delete', $user->id], ['class' => 'btn btn-outline-light', 'confirm' => "Delete {$user->name}? This cannot be undone."]) ?>
        <?php endif; ?>
    </div>
</section>
<div class="box mb-3">
    <?= $this->element('user_details', ['user' => $user]) ?>
    <?php if ($user->role === 'lecturer') : ?>
        <h2 class="mt-4">Classes</h2>
        <?php if (!$user->taught_classes) : ?>
            <p class="mb-0 text-secondary">No class yet. Choose this lecturer on the class page.</p>
        <?php endif; ?>
        <ul class="mb-0">
            <?php foreach ($user->taught_classes as $class) : ?>
                <li><?= $this->Html->link($class->name, ['controller' => 'StudentClasses', 'action' => 'view', $class->id]) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<div class="box">
    <h2>Latest activity</h2>
    <?php if ($logs->isEmpty()) : ?>
        <p class="mb-0 text-secondary">No activity yet.</p>
    <?php else : ?>
        <?= $this->element('activity_rows', ['logs' => $logs]) ?>
    <?php endif; ?>
</div>
