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
