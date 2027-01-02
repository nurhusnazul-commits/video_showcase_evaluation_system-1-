<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User|null $authUser
 */
$controller = $this->request->getParam('controller');
$action = $this->request->getParam('action');
$reviewStatus = $this->request->getQuery('review_status', '');

$isClassesActive = ($controller === 'Lecturer' && $action === 'index' && $reviewStatus === '');
$isPendingActive = ($controller === 'Lecturer' && $action === 'index' && $reviewStatus === 'pending');
$isNeedsCorrectionActive = ($controller === 'Lecturer' && $action === 'index' && $reviewStatus === 'needs_correction');
$isReviewedActive = ($controller === 'Lecturer' && $action === 'index' && $reviewStatus === 'all_reviewed');
$isLockedActive = ($controller === 'Lecturer' && $action === 'index' && $reviewStatus === 'locked');
$isRosterActive = ($controller === 'Lecturer' && $action === 'roster');
$isReportsActive = ($controller === 'Lecturer' && $action === 'reports');
$isAccountActive = ($controller === 'Lecturer' && $action === 'account');
$isExploreActive = ($controller === 'Projects' && $action === 'index');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->fetch('title') ?: 'Lecturer Portal | System Repository' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .btn-teal {
            background: #007a87;
            color: #fff;
            border-radius: 999px;
            border: 0;
            padding: .6rem 1rem;
            font-weight: 500;
        }
        .btn-teal:hover { background: #00606b; color: #fff; }

        body {
            background: #f5f7fb;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            margin: 0;
        }
        .lp-sidebar {
            width: 260px;
            min-height: 100vh;
            background: #0f172a;
            color: #fff;
            position: fixed;
            top: 0;
            left: 0;
            display: flex;
            flex-direction: column;
            padding: 1.5rem 1rem;
            z-index: 1030;
        }
        .lp-brand {
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            margin-bottom: .25rem;
        }
        .lp-brand span { color: #fbbf24; }
        .lp-portal-tag {
            font-size: .7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #94a3b8;
            margin-bottom: 1.5rem;
        }
        .lp-nav-label {
            font-size: .68rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #64748b;
            margin: 1rem 0 .4rem .75rem;
        }
        .lp-nav .nav-link {
            color: #cbd5e1;
            border-radius: .65rem;
            padding: .55rem .85rem;
            margin-bottom: .2rem;
            font-weight: 500;
            font-size: .92rem;
        }
        .lp-nav .nav-link:hover {
            background: rgba(255,255,255,0.07);
            color: #fff;
        }
        .lp-nav .nav-link.active {
            background: #0d9488;
            color: #fff;
        }
        .lp-sidebar-footer {
            margin-top: auto;
            border-top: 1px solid rgba(255,255,255,0.1);
            padding-top: 1rem;
        }
        .lp-user-name { font-weight: 600; font-size: .95rem; }
        .lp-user-role {
            font-size: .78rem;
            color: #94a3b8;
            text-transform: capitalize;
        }
        .lp-logout {
            display: inline-block;
            margin-top: .65rem;
            border: 1px solid #475569;
            border-radius: 999px;
            padding: .3rem .9rem;
            font-size: .82rem;
            color: #e2e8f0;
            text-decoration: none;
            background: none;
            cursor: pointer;
        }
        .lp-logout:hover { background: #fff; color: #0f172a; }
        .lp-main {
            margin-left: 260px;
            padding: 2rem 2.25rem;
            min-height: 100vh;
        }
        @media (max-width: 991.98px) {
            .lp-sidebar { position: static; width: 100%; min-height: auto; }
            .lp-main { margin-left: 0; padding: 1.25rem; }
            .lp-sidebar-footer { margin-top: 1.5rem; }
        }
    </style>
</head>
<body>

<aside class="lp-sidebar">
    <div class="lp-brand">System<span>Repository</span></div>
    <div class="lp-portal-tag">Lecturer Portal</div>

    <div class="lp-nav-label">Workspace</div>
    <nav class="nav flex-column lp-nav">
        <?= $this->Html->link('My Classes', ['controller' => 'Lecturer', 'action' => 'index'], ['class' => 'nav-link ' . ($isClassesActive ? 'active' : '')]) ?>
        <?= $this->Html->link('Pending Reviews', ['controller' => 'Lecturer', 'action' => 'index', '?' => ['review_status' => 'pending']], ['class' => 'nav-link ' . ($isPendingActive ? 'active' : '')]) ?>
        <?= $this->Html->link('Needs Correction', ['controller' => 'Lecturer', 'action' => 'index', '?' => ['review_status' => 'needs_correction']], ['class' => 'nav-link ' . ($isNeedsCorrectionActive ? 'active' : '')]) ?>
        <?= $this->Html->link('Reviewed Classes', ['controller' => 'Lecturer', 'action' => 'index', '?' => ['review_status' => 'all_reviewed']], ['class' => 'nav-link ' . ($isReviewedActive ? 'active' : '')]) ?>
        <?= $this->Html->link('Locked Projects', ['controller' => 'Lecturer', 'action' => 'index', '?' => ['review_status' => 'locked']], ['class' => 'nav-link ' . ($isLockedActive ? 'active' : '')]) ?>
    </nav>

        <div class="lp-nav-label">Monitoring & Reports</div>
    <nav class="nav flex-column lp-nav">
        <?= $this->Html->link('Student Roster', ['controller' => 'Lecturer', 'action' => 'roster'], ['class' => 'nav-link ' . ($isRosterActive ? 'active' : '')]) ?>
        <?= $this->Html->link('Reports & PDF', ['controller' => 'Lecturer', 'action' => 'reports'], ['class' => 'nav-link ' . ($isReportsActive ? 'active' : '')]) ?>
        <?= $this->Html->link('Appreciation Letters', ['controller' => 'Letters', 'action' => 'index'], ['class' => 'nav-link ' . ($this->getRequest()->getParam('controller') === 'Letters' ? 'active' : '')]) ?>
        <?= $this->Html->link('Explore Projects', ['controller' => 'Projects', 'action' => 'index'], ['class' => 'nav-link ' . ($isExploreActive ? 'active' : '')]) ?>
    </nav>

    <div class="lp-nav-label">Account</div>
    <nav class="nav flex-column lp-nav">
        <?= $this->Html->link('My Account', ['controller' => 'Lecturer', 'action' => 'account'], ['class' => 'nav-link ' . ($isAccountActive ? 'active' : '')]) ?>
    </nav>

    <div class="lp-sidebar-footer">
        <div class="lp-user-name"><?= h($authUser->name ?? 'Lecturer') ?></div>
        <div class="lp-user-role"><?= h($authUser->role ?? 'lecturer') ?></div>

        <?= $this->Form->create(null, [
            'url' => ['controller' => 'Users', 'action' => 'logout'],
            'style' => 'display:inline;'
        ]) ?>
            <button type="submit" class="lp-logout">Log out</button>
        <?= $this->Form->end() ?>
    </div>
</aside>

<main class="lp-main">
    <?= $this->Flash->render() ?>
    <?= $this->fetch('content') ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>