<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 */
$this->assign('title', 'My account');
?>
<section class="hero">
    <h1>My account</h1>
    <p>Your details and password.</p>
</section>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="box">
            <h2 class="mb-3">Details</h2>
            <?= $this->element('user_details', ['user' => $user]) ?>
            <p class="small text-secondary mt-3 mb-0">To change these details, please contact the admin.</p>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="box">
            <h2 class="mb-3">Change password</h2>
            <?= $this->Form->create($user) ?>
            <?= $this->Form->control('current_password', ['type' => 'password', 'label' => 'Current password', 'value' => '', 'required' => true, 'autocomplete' => 'current-password']) ?>
            <?= $this->Form->control('password', ['type' => 'password', 'label' => 'New password', 'value' => '', 'required' => true, 'autocomplete' => 'new-password', 'templateVars' => ['help' => '<div class="form-text">At least 8 characters, with a letter and a number.</div>']]) ?>
            <?= $this->Form->control('password_confirm', ['type' => 'password', 'label' => 'New password again', 'value' => '', 'required' => true, 'autocomplete' => 'new-password']) ?>
            <button class="btn btn-primary">Change password</button>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
