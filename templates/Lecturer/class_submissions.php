<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\StudentClass $class
 * @var iterable $submissions
 * @var string $q
 * @var string $status
 */
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <?= $this->Html->link('← Back', ['action' => 'index'], ['class' => 'text-decoration-none']) ?>
        <h3 class="mt-2 mb-0">
            <?= h($class->name) ?>
            <small class="text-muted">(<?= h($class->programme) ?>)</small>
        </h3>
    </div>
    <?= $this->Html->link(
        'Export PDF',
        ['action' => 'exportPdf', $class->id],
        ['class' => 'btn btn-danger', 'target' => '_blank']
    ) ?>
</div>

<?= $this->Form->create(null, ['type' => 'get', 'class' => 'row g-2 mb-3']) ?>
    <div class="col-md-5">
        <?= $this->Form->control('q', [
            'label' => false,
            'value' => $q,
            'placeholder' => 'Search title or student name...',
            'class' => 'form-control',
        ]) ?>
    </div>
    <div class="col-md-3">
        <?= $this->Form->select('status', [
            '' => 'All statuses',
            'Pending' => 'Pending',
            'Needs Correction' => 'Needs Correction',
            'Approved' => 'Approved',
            'Locked' => 'Locked',
        ], ['value' => $status, 'class' => 'form-select']) ?>
    </div>
    <div class="col-md-2">
        <button class="btn btn-outline-secondary w-100">Filter</button>
    </div>
<?= $this->Form->end() ?>

<div class="table-responsive">
    <table class="table table-hover bg-white align-middle">
        <thead class="table-light">
            <tr>
                <th>Student</th>
                <th>Title</th>
                <th>Status</th>
                <th>Submitted</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($submissions as $s): ?>
            <?php
            $badge = match ($s->status ?? 'Pending') {
                'Approved' => 'bg-success',
                'Needs Correction' => 'bg-danger',
                'Locked' => 'bg-dark',
                default => 'bg-warning text-dark',
            };
            ?>
            <tr>
                <td><?= h($s->student->name ?? '-') ?></td>
                <td><?= h($s->title ?? '-') ?></td>
                <td><span class="badge <?= $badge ?>"><?= h($s->status ?? 'Pending') ?></span></td>
                <td><?= $s->created ? h($s->created->format('d M Y H:i')) : '-' ?></td>
                <td>
                    <?= $this->Html->link(
                        'Review',
                        ['action' => 'viewSubmission', $s->id],
                        ['class' => 'btn btn-sm btn-primary']
                    ) ?>
                </td>
            </tr>
        <?php endforeach; ?>

        <?php if (empty($submissions)): ?>
            <tr>
                <td colspan="5" class="text-center text-muted">No submissions found.</td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>