<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\EntityInterface $class
 */
$this->assign('title', $class->name);
?>
<section class="hero d-flex flex-wrap justify-content-between align-items-center gap-3">
    <h1 class="mb-0"><?= h($class->name) ?></h1>
    <?= $this->Html->link('Edit', ['action' => 'edit', $class->id], ['class' => 'btn btn-light']) ?>
</section>
<div class="box">
    <dl class="info mb-4">
        <div><dt>Programme</dt><dd><?= h($class->programme) ?></dd></div>
        <div><dt>Lecturer</dt><dd><?= h($class->lecturer->name ?? 'Not set') ?></dd></div>
        <div><dt>Students</dt><dd><?= count($class->students) ?></dd></div>
    </dl>
    <h2>Students</h2>
    <?php if (!$class->students) : ?>
        <p class="mb-0 text-secondary">No students in this class yet.</p>
    <?php else : ?>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Name</th><th>Matric number</th><th>Email</th></tr></thead>
                <tbody>
                <?php foreach ($class->students as $student) : ?>
                    <tr>
                        <td><?= $this->Html->link($student->name, ['controller' => 'Users', 'action' => 'view', $student->id]) ?></td>
                        <td><?= h($student->id_number ?: '-') ?></td>
                        <td><?= h($student->email) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
