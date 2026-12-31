<!DOCTYPE html>
<html lang="en">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>System Repository</title>
    <?= $this->Html->css('explore') ?>
</head>
<body>
<?php $action = $this->request->getParam('action'); ?>
<aside class="side">
    <?= $this->Html->link('System<span>Repository</span>', ['controller' => 'Projects', 'action' => 'index'], ['class' => 'brand', 'escape' => false]) ?>
    <nav>
        <?= $this->Html->link('Explore', ['controller' => 'Projects', 'action' => 'index'], ['class' => $action === 'bookmarks' ? '' : 'active']) ?>
        <?= $this->Html->link('Bookmarks (' . count($bookmarks) . ')', ['controller' => 'Projects', 'action' => 'bookmarks'], ['class' => $action === 'bookmarks' ? 'active' : '']) ?>
        <?php if (!empty($authUser)) : ?>
            <?php if ($authUser->role !== 'company') : ?>
                <?= $this->Html->link('Dashboard', $authUser->role === 'admin' ? ['prefix' => 'Admin', 'controller' => 'Dashboard', 'action' => 'index'] : ['controller' => 'Dashboard', 'action' => 'index']) ?>
            <?php endif; ?>
            <?= $this->Html->link('My account', ['controller' => 'Users', 'action' => 'account']) ?>
            <?= $this->Form->postLink('Log out', ['controller' => 'Users', 'action' => 'logout']) ?>
        <?php else : ?>
            <?= $this->Html->link('Log in', ['controller' => 'Users', 'action' => 'login']) ?>
            <?= $this->Html->link('Register', ['controller' => 'Users', 'action' => 'register']) ?>
        <?php endif; ?>
    </nav>
</aside>
<main class="content">
    <div class="wrap">
        <?= $this->Flash->render() ?>
        <?= $this->fetch('content') ?>
    </div>
</main>
<?= $this->fetch('script') ?>
</body>
</html>
