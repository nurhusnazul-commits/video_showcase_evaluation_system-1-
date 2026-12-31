<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\Paging\PaginatedInterface $classes
 */
$this->assign('title', 'Classes');
?>
<section class="hero d-flex flex-wrap justify-content-between align-items-center gap-3">
    <h1 class="mb-0">Classes</h1>
    <?= $this->Html->link('Add class', ['action' => 'add'], ['class' => 'btn btn-light']) ?>
</section>
<?= $this->Form->create(null, ['type' => 'get', 'valueSources' => ['query'], 'class' => 'box mb-3']) ?>
<div class="row g-2 align-items-end">
    <div class="col-md-8"><?= $this->Form->control('q', ['label' => 'Search by class, programme or lecturer']) ?></div>
    <div class="col-md-4 mb-3 d-flex gap-2">
        <button class="btn btn-primary">Search</button>
        <?= $this->Html->link('Clear', ['action' => 'index'], ['class' => 'btn btn-outline-primary']) ?>
    </div>
</div>
<?= $this->Form->end() ?>

<div class="box">
<?php if (count($classes) === 0) : ?>
    <p class="mb-0">No classes found.</p>
<?php else : ?>
    <div class="table-responsive">
        <table class="table">
            <thead><tr>
                <th><?= $this->Paginator->sort('name', 'Class') ?></th>
                <th><?= $this->Paginator->sort('programme', 'Programme') ?></th>
                <th>Lecturer</th><th>Students</th><th><span class="visually-hidden">Actions</span></th>
            </tr></thead>
            <tbody>
            <?php foreach ($classes as $class) : ?>
                <tr>
                    <td><?= $this->Html->link($class->name, ['action' => 'view', $class->id]) ?></td>
                    <td><?= h($class->programme) ?></td>
                    <td><?= h($class->lecturer->name ?? 'Not set') ?></td>
                    <td><?= count($class->students) ?></td>
                    <td><div class="row-actions">
                        <?= $this->Html->link('Edit', ['action' => 'edit', $class->id], ['class' => 'btn btn-sm btn-outline-primary']) ?>
                        <?= $this->Form->postLink('Delete', ['action' => 'delete', $class->id], ['class' => 'btn btn-sm btn-outline-danger', 'confirm' => "Delete {$class->name}? This cannot be undone."]) ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->element('pagination') ?>
<?php endif; ?>
</div>
