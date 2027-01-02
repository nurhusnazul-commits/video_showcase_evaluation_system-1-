<?php
/**
 * @var \App\View\AppView $this
 * @var iterable $classes
 * @var array $classStats
 */
$sumClasses = 0;
$sumStudents = 0;
$sumSubmissions = 0;
$sumPending = 0;
$sumApproved = 0;
$sumLocked = 0;

foreach ($classes as $c) {
    $st = $classStats[$c->id] ?? [];
    $sumClasses++;
    $sumStudents += (int)($st['students'] ?? 0);
    $sumSubmissions += (int)($st['submissions'] ?? 0);
    $sumPending += (int)($st['pending_total'] ?? 0);
    $sumApproved += (int)($st['approved'] ?? 0);
    $sumLocked += (int)($st['locked'] ?? 0);
}
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">Reports & Export</h3>
        <p class="text-muted mb-0">Summary of submissions by class. Export professional PDF reports.</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-2">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 text-center">
                <div class="fs-4 fw-bold"><?= $sumClasses ?></div>
                <div class="small text-muted">Classes</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 text-center">
                <div class="fs-4 fw-bold"><?= $sumStudents ?></div>
                <div class="small text-muted">Students</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 text-center">
                <div class="fs-4 fw-bold text-primary"><?= $sumSubmissions ?></div>
                <div class="small text-muted">Submissions</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 text-center">
                <div class="fs-4 fw-bold text-warning"><?= $sumPending ?></div>
                <div class="small text-muted">Pending</div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 text-center">
                <div class="fs-4 fw-bold text-success"><?= $sumApproved ?></div>
                <div class="small text-muted">Approved (<?= $sumLocked ?> locked)</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <?php foreach ($classes as $class): ?>
        <?php
        $st = $classStats[$class->id] ?? [
            'students' => 0, 'submissions' => 0, 'pending' => 0,
            'needs_correction' => 0, 'pending_total' => 0, 'approved' => 0, 'locked' => 0,
        ];
        $totalSub = (int)$st['submissions'];
        $approvedPct = $totalSub > 0 ? round(((int)$st['approved'] / $totalSub) * 100) : 0;
        $lockedPct = $totalSub > 0 ? round(((int)$st['locked'] / $totalSub) * 100) : 0;
        $pendingPct = $totalSub > 0 ? max(0, 100 - $approvedPct - $lockedPct) : 0;
        ?>
        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="badge bg-light text-dark border">
                            <?= h($class->programme ?? '-') ?>
                        </span>
                        <?php if ((int)$st['pending_total'] > 0): ?>
                            <span class="badge bg-warning text-dark"><?= (int)$st['pending_total'] ?> pending</span>
                        <?php else: ?>
                            <span class="badge bg-success">All reviewed</span>
                        <?php endif; ?>
                    </div>

                    <h5 class="fw-bold mb-3"><?= h($class->name) ?></h5>

                    <div class="row g-2 mb-3 text-center">
                        <div class="col-4">
                            <div class="p-2 bg-light rounded-3">
                                <div class="fw-bold fs-5"><?= (int)$st['students'] ?></div>
                                <div class="small text-muted">Students</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 bg-light rounded-3">
                                <div class="fw-bold fs-5"><?= (int)$st['submissions'] ?></div>
                                <div class="small text-muted">Submissions</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 bg-warning bg-opacity-25 rounded-3">
                                <div class="fw-bold fs-5 text-warning-emphasis"><?= (int)$st['pending_total'] ?></div>
                                <div class="small text-muted">Pending</div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Review Progress</span>
                            <span><?= $approvedPct + $lockedPct ?>% reviewed</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-success" style="width: <?= $approvedPct ?>%" title="Approved"></div>
                            <div class="progress-bar bg-dark" style="width: <?= $lockedPct ?>%" title="Locked"></div>
                            <div class="progress-bar bg-warning" style="width: <?= $pendingPct ?>%" title="Pending"></div>
                        </div>
                        <div class="small text-muted mt-2">
                            Approved: <strong><?= (int)$st['approved'] ?></strong> ·
                            Locked: <strong><?= (int)$st['locked'] ?></strong>
                        </div>
                    </div>

                    <div class="mt-auto d-flex gap-2">
                        <?= $this->Html->link(
                            'Export PDF',
                            ['action' => 'exportPdf', $class->id],
                            ['class' => 'btn btn-outline-danger flex-grow-1', 'target' => '_blank']
                        ) ?>
                        <?= $this->Html->link(
                            'Open Class',
                            ['action' => 'classSubmissions', $class->id],
                            ['class' => 'btn btn-teal flex-grow-1']
                        ) ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <?php if (empty($classes)): ?>
        <div class="col-12">
            <div class="alert alert-light border text-center py-4 rounded-4">
                No classes available for reporting.
            </div>
        </div>
    <?php endif; ?>
</div>