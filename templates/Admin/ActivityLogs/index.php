<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\Paging\PaginatedInterface $logs
 * @var array<string, string> $filters
 * @var array<string, string> $actions
 */
$this->assign('title', 'Activity log');
?>
<section class="hero d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
        <h1>Activity log</h1>
        <p class="mt-2 mb-0">Who did what, and when.</p>
    </div>
    <?= $this->Html->link('Export PDF', ['action' => 'exportPdf', '?' => array_filter($filters)], ['class' => 'btn btn-light']) ?>
</section>
<?= $this->Form->create(null, ['type' => 'get', 'valueSources' => ['query'], 'class' => 'box mb-3']) ?>
<div class="row g-2 align-items-end">
    <div class="col-md-6 col-xl-3"><?= $this->Form->control('q', ['label' => 'Search by user, details or IP']) ?></div>
    <div class="col-md-6 col-xl-2"><?= $this->Form->control('action', ['label' => 'Action', 'options' => $actions, 'empty' => 'All']) ?></div>
    <div class="col-6 col-xl-2"><?= $this->Form->control('from', ['label' => 'From', 'type' => 'date']) ?></div>
    <div class="col-6 col-xl-2"><?= $this->Form->control('to', ['label' => 'To', 'type' => 'date']) ?></div>
    <div class="col-xl-3 mb-3 d-flex gap-2">
        <button class="btn btn-primary">Search</button>
        <?= $this->Html->link('Clear', ['action' => 'index'], ['class' => 'btn btn-outline-primary']) ?>
    </div>
</div>
<?= $this->Form->end() ?>
<div class="box">
<?php if (count($logs) === 0) : ?>
    <p class="mb-0">No activity found.</p>
<?php else : ?>
    <?= $this->element('activity_rows', ['logs' => $logs]) ?>
    <?= $this->element('pagination') ?>
<?php endif; ?>
</div>
