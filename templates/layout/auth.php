<!DOCTYPE html>
<html lang="en">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($this->fetch('title')) ?> - System Repository</title>
    <?= $this->Html->css(['/vendor/bootstrap/bootstrap.min', 'portal']) ?>
</head>
<body>
<div class="auth">
    <?= $this->Html->link('System<span>Repository</span>', ['controller' => 'Projects', 'action' => 'index'], ['class' => 'brand', 'escape' => false]) ?>
    <main class="<?= h($this->fetch('width')) ?>">
        <?= $this->Flash->render() ?>
        <div class="box"><?= $this->fetch('content') ?></div>
    </main>
</div>
<?= $this->Html->script('portal') ?>
</body>
</html>
