<?php
/**
 * Layout with the side menu, for every page after login.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $authUser
 */
$controller = $this->request->getParam('controller');
$lecturers = $controller === 'Users' && $this->request->getQuery('role') === 'lecturer';
$admin = ['prefix' => 'Admin', 'action' => 'index'];
if ($authUser->role === 'admin') {
    // [label, link, is this the current page?]
    $menu = [
        ['Dashboard', $admin + ['controller' => 'Dashboard'], $controller === 'Dashboard'],
        ['Users', $admin + ['controller' => 'Users'], $controller === 'Users' && !$lecturers && $this->request->getParam('action') !== 'account'],
        ['Lecturers', $admin + ['controller' => 'Users', '?' => ['role' => 'lecturer']], $lecturers],
        ['Classes', $admin + ['controller' => 'StudentClasses'], $controller === 'StudentClasses'],
        ['Activity log', $admin + ['controller' => 'ActivityLogs'], $controller === 'ActivityLogs'],
    ];
} elseif ($authUser->role === 'company') {
    $menu = [];
} else {
    $menu = [['Dashboard', ['prefix' => false, 'controller' => 'Dashboard', 'action' => 'index'], $controller === 'Dashboard']];

    $menu[] = ['My Submissions', ['prefix' => false, 'controller' => 'StudentSubmissions', 'action' => 'index'], $controller === 'StudentSubmissions'];
}

if (in_array($authUser->role, ['company', 'admin'], true)) {
    $menu[] = ['Explore projects', ['prefix' => false, 'controller' => 'Projects', 'action' => 'index'], false];
}
if ($authUser->role !== 'company') {
    $menu[] = ['Appreciation Letters', ['prefix' => false, 'controller' => 'Letters', 'action' => 'index'], $controller === 'Letters'];
}
$menu[] = ['My account', ['prefix' => false, 'controller' => 'Users', 'action' => 'account'], $this->request->getParam('action') === 'account'];
$brand = ['prefix' => false, 'controller' => 'Projects', 'action' => 'index'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($this->fetch('title')) ?> - System Repository</title>
    <?= $this->Html->css(['/vendor/bootstrap/bootstrap.min', 'portal']) ?>
</head>
<body>
<header class="topbar d-flex d-lg-none justify-content-between align-items-center">
    <?= $this->Html->link('System<span>Repository</span>', $brand, ['class' => 'brand', 'escape' => false]) ?>
    <button class="menu-btn" type="button" data-bs-toggle="offcanvas" data-bs-target="#side" aria-controls="side">Menu</button>
</header>
<aside class="side offcanvas-lg offcanvas-start" tabindex="-1" id="side" aria-label="Menu">
    <div class="side-inner">
        <?= $this->Html->link('System<span>Repository</span>', $brand, ['class' => 'brand', 'escape' => false]) ?>
        <nav>
            <?php foreach ($menu as [$label, $url, $current]) : ?>
                <?= $this->Html->link($label, $url, $current ? ['class' => 'active', 'aria-current' => 'page'] : []) ?>
            <?php endforeach; ?>
        </nav>
        <div class="who">
            <div class="fw-bold"><?= h($authUser->name) ?></div>
            <small><?= h(ucfirst($authUser->role)) ?></small>
            <?= $this->Form->create(null, [
                'url' => ['prefix' => false, 'controller' => 'Users', 'action' => 'logout'],
                'class' => 'mt-2',
                'type' => 'post'
            ]) ?>
            <button type="submit" class="btn btn-sm btn-outline-light">Log out</button>
            <?= $this->Form->end() ?>
        </div>
    </div>
</aside>
<main class="content">
    <div class="container-xl px-3 px-lg-4">
        <?= $this->Flash->render() ?>
        <?= $this->fetch('content') ?>
    </div>
</main>
<?= $this->Html->script(['/vendor/bootstrap/bootstrap.bundle.min', 'portal']) ?>
</body>
</html>
