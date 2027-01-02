<?php
/**
 * @var \App\View\AppView $this
 * @var iterable $classes
 * @var array $classMap
 * @var iterable $students
 * @var array $rosterStats
 */
$totalStudents = 0;
$withSubmission = 0;
$noSubmission = 0;
$totalPendingCorrection = 0;
$totalApproved = 0;
$totalLocked = 0;

foreach ($students as $stu) {
    $st = $rosterStats[$stu->id] ?? [];
    $totalStudents++;
    if (($st['total'] ?? 0) > 0) {
        $withSubmission++;
    } else {
        $noSubmission++;
    }
    $totalPendingCorrection += (int)($st['pending'] ?? 0) + (int)($st['needs_correction'] ?? 0);
    $totalApproved += (int)($st['approved'] ?? 0);
    $totalLocked += (int)($st['locked'] ?? 0);
}
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">Student Roster</h3>
        <p class="text-muted mb-0">Monitor all students across your classes and their submission progress.</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 text-center">
                <div class="fs-4 fw-bold"><?= $totalStudents ?></div>
                <div class="small text-muted">Total Students</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 text-center">
                <div class="fs-4 fw-bold text-success"><?= $withSubmission ?></div>
                <div class="small text-muted">Submitted</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 text-center">
                <div class="fs-4 fw-bold text-secondary"><?= $noSubmission ?></div>
                <div class="small text-muted">Not Submitted Yet</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 text-center">
                <div class="fs-4 fw-bold text-danger"><?= $totalPendingCorrection ?></div>
                <div class="small text-muted">Pending / Correction</div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3">
        <div class="row g-2 align-items-center">
            <div class="col-md-6">
                <input type="text" id="rosterSearch" class="form-control" placeholder="Search student, email, matric no or class...">
            </div>
            <div class="col-md-3">
                <select id="rosterFilter" class="form-select">
                    <option value="all">All students</option>
                    <option value="submitted">Has Submission</option>
                    <option value="none">No Submission Yet</option>
                </select>
            </div>
            <div class="col-md-3 text-md-end small text-muted">
                Showing <span id="rosterCount"><?= $totalStudents ?></span> student(s)
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="rosterTable">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Student</th>
                    <th>Matric No.</th>
                    <th>Class</th>
                    <th class="text-center">Submissions</th>
                    <th>Pending / Correction</th>
                    <th>Approved / Locked</th>
                    <th>Latest Submission</th>
                    <th class="pe-4"></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($students as $stu): ?>
                <?php
                $st = $rosterStats[$stu->id] ?? [
                    'total' => 0, 'pending' => 0, 'needs_correction' => 0,
                    'approved' => 0, 'locked' => 0, 'latest' => null,
                ];
                $cls = $classMap[$stu->class_id] ?? null;
                $latest = $st['latest'];
                $hasSub = ((int)$st['total'] > 0);
                ?>
                <tr data-status="<?= $hasSub ? 'submitted' : 'none' ?>"
                    data-search="<?= h(strtolower(($stu->name ?? '') . ' ' . ($stu->email ?? '') . ' ' . ($stu->id_number ?? '') . ' ' . ($cls->name ?? ''))) ?>">
                    <td class="ps-4">
                        <strong><?= h($stu->name ?? '-') ?></strong><br>
                        <small class="text-muted"><?= h($stu->email ?? '') ?></small>
                    </td>
                    <td><?= h($stu->id_number ?? '-') ?></td>
                    <td>
                        <span class="badge bg-light text-dark border">
                            <?= h($cls->name ?? '-') ?>
                        </span>
                    </td>
                    <td class="text-center">
                        <span class="badge <?= $hasSub ? 'bg-primary' : 'bg-light text-dark border' ?> fs-6">
                            <?= (int)$st['total'] ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($st['pending'] > 0): ?>
                            <span class="badge bg-warning text-dark me-1">Pending: <?= (int)$st['pending'] ?></span>
                        <?php endif; ?>
                        <?php if ($st['needs_correction'] > 0): ?>
                            <span class="badge bg-danger me-1">Correction: <?= (int)$st['needs_correction'] ?></span>
                        <?php endif; ?>
                        <?php if ($st['pending'] === 0 && $st['needs_correction'] === 0): ?>
                            <span class="text-muted small">None</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($st['approved'] > 0): ?>
                            <span class="badge bg-success me-1">Approved: <?= (int)$st['approved'] ?></span>
                        <?php endif; ?>
                        <?php if ($st['locked'] > 0): ?>
                            <span class="badge bg-dark me-1">Locked: <?= (int)$st['locked'] ?></span>
                        <?php endif; ?>
                        <?php if ($st['approved'] === 0 && $st['locked'] === 0): ?>
                            <span class="text-muted small">-</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($latest): ?>
                            <span class="fw-semibold"><?= h($latest->title ?? '-') ?></span>
                            <?php
                            $lBadge = match ($latest->status ?? 'Pending') {
                                'Approved' => 'bg-success',
                                'Needs Correction' => 'bg-danger',
                                'Locked' => 'bg-dark',
                                default => 'bg-warning text-dark',
                            };
                            ?>
                            <span class="badge <?= $lBadge ?> ms-1"><?= h($latest->status ?? 'Pending') ?></span>
                            <div class="small text-muted mt-1">
                                <?= h($latest->category ?? 'Uncategorized') ?>
                            </div>
                        <?php else: ?>
                            <span class="badge bg-light text-secondary border">No submission yet</span>
                        <?php endif; ?>
                    </td>
                    <td class="pe-4 text-end">
                        <?php if ($latest): ?>
                            <?= $this->Html->link(
                                'Review',
                                ['action' => 'viewSubmission', $latest->id],
                                ['class' => 'btn btn-sm btn-teal']
                            ) ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (empty($students)): ?>
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">No students assigned to your classes yet.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const search = document.getElementById('rosterSearch');
    const filter = document.getElementById('rosterFilter');
    const rows = Array.from(document.querySelectorAll('#rosterTable tbody tr'));
    const countEl = document.getElementById('rosterCount');

    function apply() {
        const q = (search.value || '').toLowerCase().trim();
        const f = filter.value;
        let visible = 0;

        rows.forEach(tr => {
            if (!tr.dataset.search) return;
            const matchesSearch = q === '' || tr.dataset.search.includes(q);
            const matchesFilter = f === 'all' || tr.dataset.status === f;
            const show = matchesSearch && matchesFilter;
            tr.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        if (countEl) countEl.textContent = visible;
    }

    if (search) search.addEventListener('input', apply);
    if (filter) filter.addEventListener('change', apply);
})();
</script>