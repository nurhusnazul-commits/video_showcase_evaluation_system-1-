<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $authUser
 * @var \Cake\Collection\CollectionInterface $classes
 */
$this->assign('title', 'Dashboard');
$isLecturer = $authUser->role === 'lecturer';
?>
<section class="hero">
    <h1>Hello, <?= h($authUser->name) ?></h1>
    <p><?= $isLecturer ? 'These are the classes you teach.' : 'This is your class.' ?></p>
</section>

<?php if ($classes->isEmpty()) : ?>
    <div class="box">No class yet. The admin will add you to one.</div>
<?php endif; ?>

<?php foreach ($classes as $class) : ?>
    <section class="box mb-3">
        <h2><?= h($class->name) ?></h2>
        <p class="text-secondary"><?= h($class->programme) ?> · Lecturer: <?= h($class->lecturer->name ?? 'not set') ?> · Students: <?= count($class->students) ?></p>
        <?php if ($isLecturer && $class->students) : ?>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Name</th><th>Matric number</th><th>Email</th></tr></thead>
                    <tbody>
                    <?php foreach ($class->students as $student) : ?>
                        <tr><td><?= h($student->name) ?></td><td><?= h($student->id_number ?: '-') ?></td><td><?= h($student->email) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
