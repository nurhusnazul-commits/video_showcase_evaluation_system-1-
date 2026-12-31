<?php
/**
 * @var \App\View\AppView $this
 * @var string $name
 * @var string $email
 * @var bool $approved
 */
?>
Hello <?= $name ?>,

<?php if ($approved) : ?>
Your System Repository account has been approved. You can now log in with <?= $email ?>:

<?= $this->Url->build(['prefix' => false, 'controller' => 'Users', 'action' => 'login'], ['fullBase' => true]) ?>

<?php else : ?>
Your System Repository registration was not approved. Please contact the admin if you think this is a mistake.
<?php endif; ?>

If you did not register, you can ignore this email.
