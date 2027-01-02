<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 */
$this->assign('title', 'Choose a new password');
?>
<h1>Choose a new password</h1>
<p class="text-secondary">For <?= h($user->email) ?></p>
<?= $this->Form->create($user) ?>
<?= $this->Form->control('password', ['type' => 'password', 'label' => 'New password', 'value' => '', 'required' => true, 'autofocus' => true, 'autocomplete' => 'new-password', 'templateVars' => ['help' => '<div class="form-text">At least 8 characters, with a letter and a number.</div>']]) ?>
<?= $this->Form->control('password_confirm', ['type' => 'password', 'label' => 'New password again', 'value' => '', 'required' => true, 'autocomplete' => 'new-password']) ?>
<button class="btn btn-primary w-100 mt-1">Save new password</button>
<?= $this->Form->end() ?>
