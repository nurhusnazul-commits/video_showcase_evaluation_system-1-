<?php
/**
 * Add and edit use the same form.
 *
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\EntityInterface $class
 * @var \Cake\Collection\CollectionInterface $lecturers
 */
$title = $class->isNew() ? 'Add class' : 'Edit class';
$this->assign('title', $title);
?>
<section class="hero">
    <h1><?= h($title) ?></h1>
    <p>Students choose from these classes when they register.</p>
</section>
<div class="box">
    <?= $this->Form->create($class) ?>
    <?= $this->Form->control('name', ['label' => 'Class name, for example CDIM2625A']) ?>
    <?= $this->Form->control('programme', ['label' => 'Programme, for example CDIM262']) ?>
    <?= $this->Form->control('lecturer_id', ['label' => 'Lecturer', 'type' => 'select', 'options' => $lecturers, 'empty' => 'Not set']) ?>
    <button class="btn btn-primary">Save</button>
    <?= $this->Html->link('Cancel', ['action' => 'index'], ['class' => 'btn btn-outline-primary']) ?>
    <?= $this->Form->end() ?>
</div>
