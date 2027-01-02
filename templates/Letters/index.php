<?php
/**
 * @var \App\View\AppView $this
 * @var iterable $letters
 * @var string $q
 * @var \App\Model\Entity\User $authUser
 */
$this->assign('title', 'Appreciation Letters');
?>
<h2 class="my-3">Appreciation Letters</h2>
<?php if ($authUser->role === 'admin') : ?>
    <div class="mb-3">
        <?= $this->Form->postLink('Generate missing letters', ['action' => 'generate'], ['class' => 'btn btn-success']) ?>
    </div>
<?php endif; ?>
<form method="get" class="input-group mb-3">
    <input type="search" name="q" value="<?= h($q) ?>" class="form-control" placeholder="Search reference no., title or name">
    <button class="btn btn-primary">Search</button>
</form>
<div class="table-responsive">
    <table class="table table-hover">
        <tr><th>Reference No.</th><th>Student</th><th>Project</th><th></th></tr>
        <?php foreach ($letters as $letter) : ?>
            <tr>
                <td><?= h($letter->ref_no) ?></td>
                <td><?= h($letter->student_submission->student->name) ?></td>
                <td><?= h($letter->student_submission->title) ?></td>
                <td><?= $this->Html->link('Download PDF', ['action' => 'download', $letter->id], ['class' => 'btn btn-sm btn-outline-primary']) ?>
                    <?php if ($authUser->role === 'admin') : ?>
                        <?= $this->Form->postLink('Resend email', ['action' => 'resend', $letter->id], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
                        <?= $this->Form->postLink('Delete', ['action' => 'delete', $letter->id], ['class' => 'btn btn-sm btn-outline-danger', 'confirm' => 'Delete this letter?']) ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php if ($letters->isEmpty()) : ?>
    <p class="text-muted">No letters yet.</p>
<?php endif; ?>
