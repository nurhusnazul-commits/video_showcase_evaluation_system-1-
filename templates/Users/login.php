<?php
/**
 * @var \App\View\AppView $this
 */
$this->assign('title', 'Log in');
?>
<h1>Log in</h1>
<p class="text-secondary">Students, lecturers, companies and admin all log in here.</p>
<?= $this->Form->create(null) ?>
<?= $this->Form->control('email', ['type' => 'email', 'label' => 'Email', 'required' => true, 'maxlength' => 150, 'autocomplete' => 'username', 'autofocus' => true]) ?>
<?= $this->Form->control('password', ['type' => 'password', 'label' => 'Password', 'required' => true, 'value' => '', 'autocomplete' => 'current-password']) ?>
<button class="btn btn-primary w-100 mt-1">Log in</button>
<?= $this->Form->end() ?>
<p class="small mt-3 mb-1"><?= $this->Html->link('Forgot password?', ['action' => 'forgotPassword']) ?></p>
<p class="small mb-0">No account yet? Register as a <?= $this->Html->link('student', ['action' => 'register']) ?> or <?= $this->Html->link('company', ['action' => 'register', '?' => ['type' => 'company']]) ?>.</p>
