<?php
/**
 * @var \App\View\AppView $this
 * @var string $name
 * @var string $token
 * @var int $minutes
 */
?>
Hello <?= $name ?>,

Someone asked to reset the password of your System Repository account. Open this link to choose a new password:

<?= $this->Url->build(['prefix' => false, 'controller' => 'Users', 'action' => 'resetPassword', $token], ['fullBase' => true]) ?>


The link works once and expires after <?= $minutes ?> minutes.

If you did not ask for this, you can ignore this email. Your password stays the same.
