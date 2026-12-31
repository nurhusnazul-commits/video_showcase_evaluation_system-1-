<?php
/**
 * Add and edit use the same form.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 * @var \Cake\Collection\CollectionInterface $classes
 * @var array<string, string> $roles
 */
$isNew = $user->isNew();
$title = $isNew ? 'Add user' : 'Edit user';
$this->assign('title', $title);
$help = $isNew ? 'At least 8 characters, with a letter and a number.' : 'Leave empty to keep the current password.';
// On edit the role is fixed, so only the fields of that role are printed.
$show = fn(string $role): bool => $isNew || $user->role === $role;
?>
<section class="hero">
    <h1><?= h($title) ?></h1>
    <p><?= $isNew ? 'New accounts made here can log in straight away.' : h($user->email) ?></p>
</section>
<div class="box">
    <?= $this->Form->create($user) ?>
    <div class="row">
        <div class="col-md-6">
            <?php if ($isNew) : ?>
                <?= $this->Form->control('role', ['label' => 'Role', 'options' => $roles, 'data-role-picker' => '1']) ?>
            <?php else : ?>
                <?= $this->Form->control('role_name', ['label' => 'Role', 'value' => $roles[$user->role], 'disabled' => true]) ?>
            <?php endif; ?>
        </div>
        <div class="col-md-6"><?= $this->Form->control('name', ['label' => 'Full name']) ?></div>
        <div class="col-md-6"><?= $this->Form->control('email', ['label' => 'Email', 'type' => 'email']) ?></div>
        <?php if ($isNew || $user->role !== 'company') : ?>
            <fieldset class="col-md-6" data-role="admin lecturer student">
                <?= $this->Form->control('id_number', ['label' => 'Matric or staff number (optional)']) ?>
            </fieldset>
        <?php endif; ?>
    </div>
    <?php if ($show('student')) : ?>
        <fieldset data-role="student">
            <?= $this->Form->control('class_id', ['label' => 'Class', 'type' => 'select', 'options' => $classes, 'empty' => 'Choose a class', 'required' => true]) ?>
            <?php if ($classes->isEmpty()) : ?>
                <p>There are no classes yet. <?= $this->Html->link('Add a class first', ['controller' => 'StudentClasses', 'action' => 'add']) ?>.</p>
            <?php endif; ?>
        </fieldset>
    <?php endif; ?>
    <?php if ($show('company')) : ?>
        <fieldset class="row" data-role="company">
            <div class="col-md-6"><?= $this->Form->control('company.name', ['label' => 'Company name', 'required' => true]) ?></div>
            <div class="col-md-6"><?= $this->Form->control('company.registration_no', ['label' => 'Registration number (SSM)', 'required' => true]) ?></div>
            <div class="col-md-6"><?= $this->Form->control('company.phone', ['label' => 'Phone', 'type' => 'tel', 'required' => true]) ?></div>
            <div class="col-md-6"><?= $this->Form->control('company.address', ['label' => 'Address (optional)', 'type' => 'text']) ?></div>
        </fieldset>
    <?php endif; ?>
    <div class="row">
        <div class="col-md-6"><?= $this->Form->control('password', ['type' => 'password', 'label' => $isNew ? 'Password' : 'New password', 'value' => '', 'required' => $isNew, 'autocomplete' => 'new-password', 'templateVars' => ['help' => '<div class="form-text">' . h($help) . '</div>']]) ?></div>
        <div class="col-md-6"><?= $this->Form->control('password_confirm', ['type' => 'password', 'label' => 'Password again', 'value' => '', 'required' => $isNew, 'autocomplete' => 'new-password']) ?></div>
    </div>
    <button class="btn btn-primary">Save</button>
    <?= $this->Html->link('Cancel', $isNew ? ['action' => 'index'] : ['action' => 'view', $user->id], ['class' => 'btn btn-outline-primary']) ?>
    <?= $this->Form->end() ?>
</div>
