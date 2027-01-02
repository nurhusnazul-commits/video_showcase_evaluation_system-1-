<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\StudentClass $class
 * @var iterable $submissions
 * @var string $q
 * @var string $status
 * @var string $category
 * @var array $categories
 */
$categories = $categories ?? [];
$category = $category ?? '';

$countPending = 0;
$countCorrection = 0;
$countApproved = 0;
$countLocked = 0;

foreach ($submissions as $s) {
    $st = $s->status ?? 'Pending';
    if ($st === 'Pending') {
        $countPending++;
    } elseif ($st === 'Needs Correction') {
        $countCorrection++;
    } elseif ($st === 'Approved') {
        $countApproved++;
    } elseif ($st === 'Locked') {
        $countLocked++;
    }
}
$totalShown = count($submissions);
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <?= $this->Html->link('← Back', ['action' => 'index'], ['class' => 'text-decoration-none']) ?>
        <h3 class="mt-2 mb-0 fw-bold">
            <?= h($class->name) ?>
            <small class="text-muted fw-normal">(<?= h($class->programme) ?>)</small>
        </h3>
    </div>
    <?= $this->Html->link(
        'Export PDF',
        ['action' => 'exportPdf', $class->id],
        ['class' => 'btn btn-outline-danger', 'target' => '_blank']
    ) ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 text-center">
                <div class="fs-4 fw-bold"><?= $totalShown ?></div>
                <div class="small text-muted">Submissions Shown</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 text-center">
                <div class="fs-4 fw-bold text-warning"><?= $countPending + $countCorrection ?></div>
                <div class="small text-muted">Pending / Correction</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 text-center">
                <div class="fs-4 fw-bold text-success"><?= $countApproved ?></div>
                <div class="small text-muted">Approved</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 text-center">
                <div class="fs-4 fw-bold text-dark"><?= $countLocked ?></div>
                <div class="small text-muted">Locked</div>
            </div>
        </div>
    </div>
</div>

<?= $this->Form->create(null, ['type' => 'get', 'class' => 'row g-2 mb-3']) ?>
    <div class="col-md-4">
        <?= $this->Form->control('q', [
            'label' => false,
            'value' => $q,
            'placeholder' => 'Search title, category or student name...',
            'class' => 'form-control',
        ]) ?>
    </div>
    <div class="col-md-3">
        <select name="category" class="form-select">
            <option value="">All categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= h($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
                    <?= h($cat) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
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
    <div class="col-md-1">
        <?= $this->Html->link('Reset', ['action' => 'classSubmissions', $class->id], ['class' => 'btn btn-outline-secondary w-100']) ?>
    </div>
<?= $this->Form->end() ?>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Student</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Media / Files</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th class="pe-4"></th>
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
                    <td class="ps-4"><?= h($s->student->name ?? '-') ?></td>
                    <td class="fw-semibold"><?= h($s->title ?? '-') ?></td>
                    <td>
                        <span class="badge bg-light text-dark border">
                            <?= h($s->category ?? 'Uncategorized') ?>
                        </span>
                    </td>
                    <td>
                        <?php if (!empty($s->video_url) || !empty($s->video_file)): ?>
                            <span class="badge bg-info text-dark me-1">Video</span>
                        <?php endif; ?>
                        <?php if (!empty($s->document_file)): ?>
                            <span class="badge bg-secondary me-1">Doc</span>
                        <?php endif; ?>
                        <?php if (!empty($s->screenshot_file)): ?>
                            <span class="badge bg-light text-dark border">Img</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge <?= $badge ?>"><?= h($s->status ?? 'Pending') ?></span></td>
                    <td><?= $s->created ? h($s->created->setTimezone('Asia/Kuala_Lumpur')->format('d M Y H:i')) : '-' ?></td>
                    <td class="pe-4 text-end">
                        <?= $this->Html->link(
                            'Review',
                            ['action' => 'viewSubmission', $s->id],
                            ['class' => 'btn btn-sm btn-teal']
                        ) ?>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (empty($submissions)): ?>
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">No submissions found.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>