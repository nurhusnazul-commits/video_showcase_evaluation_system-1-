<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 * @var string $type
 * @var \Cake\Collection\CollectionInterface $classes
 */
$isStudent = $type === 'student';
$this->assign('title', $isStudent ? 'Register student' : 'Register company');
$this->assign('width', 'wide');
?>
<h1>Register</h1>
<p class="text-secondary">The admin checks every registration. We will email you the result.</p>
<nav class="tabs" aria-label="Account type">
    <?= $this->Html->link('Student', ['action' => 'register'], $isStudent ? ['class' => 'active', 'aria-current' => 'page'] : []) ?>
    <?= $this->Html->link('Company', ['action' => 'register', '?' => ['type' => 'company']], $isStudent ? [] : ['class' => 'active', 'aria-current' => 'page']) ?>
</nav>
<?= $this->Form->create($user) ?>
<div class="row">
    <?php if ($isStudent) : ?>
        <div class="col-md-6"><?= $this->Form->control('name', ['label' => 'Full name', 'autocomplete' => 'name']) ?></div>
        <div class="col-md-6"><?= $this->Form->control('id_number', ['label' => 'Matric number', 'required' => true]) ?></div>
        <div class="col-md-6"><?= $this->Form->control('class_id', ['label' => 'Class', 'type' => 'select', 'options' => $classes, 'empty' => 'Choose your class', 'required' => true]) ?></div>
    <?php else : ?>
        <div class="col-md-6"><?= $this->Form->control('company.name', ['label' => 'Company name', 'required' => true]) ?></div>
        <div class="col-md-6"><?= $this->Form->control('company.registration_no', ['label' => 'Registration number (SSM)', 'required' => true]) ?></div>
        <div class="col-md-6"><?= $this->Form->control('company.phone', ['label' => 'Phone', 'type' => 'tel', 'required' => true]) ?></div>
        <div class="col-md-6"><?= $this->Form->control('company.address', ['label' => 'Address (optional)', 'type' => 'text']) ?></div>
        <div class="col-md-6"><?= $this->Form->control('name', ['label' => 'Contact person', 'autocomplete' => 'name']) ?></div>
    <?php endif; ?>
    <div class="col-md-6"><?= $this->Form->control('email', ['label' => 'Email', 'type' => 'email', 'autocomplete' => 'username']) ?></div>
    <div class="col-md-6"><?= $this->Form->control('password', ['type' => 'password', 'label' => 'Password', 'value' => '', 'autocomplete' => 'new-password', 'templateVars' => ['help' => '<div class="form-text">At least 8 characters, with a letter and a number.</div>']]) ?></div>
    <div class="col-md-6"><?= $this->Form->control('password_confirm', ['type' => 'password', 'label' => 'Password again', 'value' => '', 'autocomplete' => 'new-password']) ?></div>
</div>
<button class="btn btn-primary">Register</button>
<?= $this->Form->end() ?>
<p class="small mt-3 mb-0">Already have an account? <?= $this->Html->link('Log in', ['action' => 'login']) ?></p>
