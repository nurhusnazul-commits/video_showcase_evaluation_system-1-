<?php
/**
 * @var \App\View\AppView $this
 */
$this->assign('title', 'Forgot password');
?>
<h1>Forgot password</h1>
<p class="text-secondary">Type the email you registered with. We will send you a link to choose a new password.</p>
<?= $this->Form->create(null) ?>
<?= $this->Form->control('email', ['type' => 'email', 'label' => 'Email', 'required' => true, 'maxlength' => 150, 'autocomplete' => 'username', 'autofocus' => true]) ?>
<button class="btn btn-primary w-100 mt-1">Send link</button>
<?= $this->Form->end() ?>
<p class="small mt-3 mb-0"><?= $this->Html->link('Back to log in', ['action' => 'login']) ?></p>
