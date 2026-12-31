<?php
/**
 * @var \App\View\AppView $this
 * @var string $name
 * @var string $email
 * @var bool $approved
 */
?>
<div style="font-family: 'Segoe UI', sans-serif; color: #13213c; max-width: 520px;">
    <p>Hello <?= h($name) ?>,</p>
    <?php if ($approved) : ?>
        <p>Your System Repository account has been approved. You can now log in with <?= h($email) ?>.</p>
        <p><a href="<?= h($this->Url->build(['prefix' => false, 'controller' => 'Users', 'action' => 'login'], ['fullBase' => true, 'escape' => false])) ?>" style="display: inline-block; background: #006d7e; color: #ffffff; padding: 10px 22px; border-radius: 30px; text-decoration: none; font-weight: bold;">Log in</a></p>
    <?php else : ?>
        <p>Your System Repository registration was not approved. Please contact the admin if you think this is a mistake.</p>
    <?php endif; ?>
    <p style="color: #5b6478; font-size: 13px;">If you did not register, you can ignore this email.</p>
</div>
