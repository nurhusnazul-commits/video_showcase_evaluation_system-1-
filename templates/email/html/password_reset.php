<?php
/**
 * @var \App\View\AppView $this
 * @var string $name
 * @var string $token
 * @var int $minutes
 */
?>
<div style="font-family: 'Segoe UI', sans-serif; color: #13213c; max-width: 520px;">
    <p>Hello <?= h($name) ?>,</p>
    <p>Someone asked to reset the password of your System Repository account. Click the button to choose a new password.</p>
    <p><a href="<?= h($this->Url->build(['prefix' => false, 'controller' => 'Users', 'action' => 'resetPassword', $token], ['fullBase' => true, 'escape' => false])) ?>" style="display: inline-block; background: #006d7e; color: #ffffff; padding: 10px 22px; border-radius: 30px; text-decoration: none; font-weight: bold;">Choose a new password</a></p>
    <p>The link works once and expires after <?= h($minutes) ?> minutes.</p>
    <p style="color: #5b6478; font-size: 13px;">If you did not ask for this, you can ignore this email. Your password stays the same.</p>
</div>
