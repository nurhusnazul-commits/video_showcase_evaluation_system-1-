<?php
/**
 * @var \App\View\AppView $this
 * @var iterable $classes
 * @var array $classStats
 * @var array $programmes
 * @var string $q
 * @var string $programme
 * @var string $reviewStatus
 * @var string $sort
 * @var \App\Model\Entity\User|null $authUser
 */
$totalClasses = 0;
$totalPending = 0;
$totalApproved = 0;
$totalLocked = 0;
foreach ($classes as $c) {
    $st = $classStats[$c->id] ?? [];
    $totalClasses++;
    $totalPending += (int)($st['pending_total'] ?? 0);
    $totalApproved += (int)($st['approved'] ?? 0);
    $totalLocked += (int)($st['locked'] ?? 0);
}
?>
<style>
    .lecturer-hero {
        background: linear-gradient(135deg, #007a87 0%, #005b66 100%);
        color: #fff;
        border-radius: 1.25rem;
        padding: 2rem 2.2rem;
        margin-bottom: 1.5rem;
    }
    .lecturer-filter-card {
        background: #fff;
        border-radius: 1.1rem;
        padding: 1.25rem 1.5rem;
        box-shadow: 0 6px 18px rgba(0,0,0,0.05);
        margin-bottom: 1.5rem;
    }
    .lecturer-class-card {
        background: #fff;
        border: 0;
        border-radius: 1.1rem;
        box-shadow: 0 6px 18px rgba(0,0,0,0.05);
        transition: transform .15s ease, box-shadow .15s ease;
        height: 100%;
    }
    .lecturer-class-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px rgba(0,0,0,0.09);
    }
    .stat-box {
        background: #f4f8fa;
        border-radius: .75rem;
        padding: .65rem .5rem;
        text-align: center;
    }
    .stat-box .num {
        font-size: 1.25rem;
        font-weight: 700;
        line-height: 1.1;
    }
    .stat-box .lbl {
        font-size: .75rem;
        color: #667085;
    }
    .stat-pending .num { color: #b45309; }
</style>

<div class="lecturer-hero">
    <h2 class="mb-1 fw-bold">Hello, <?= h($authUser->name ?? 'Lecturer') ?> 👋</h2>
    <p class="mb-3 opacity-75">Manage your classes, review student video submissions, and lock approved projects.</p>
    <div class="d-flex flex-wrap gap-2">
        <span class="badge rounded-pill bg-white text-dark px-3 py-2">Classes: <?= $totalClasses ?></span>
        <span class="badge rounded-pill bg-warning text-dark px-3 py-2">Pending Review: <?= $totalPending ?></span>
        <span class="badge rounded-pill bg-success px-3 py-2">Approved: <?= $totalApproved ?></span>
        <span class="badge rounded-pill bg-dark px-3 py-2">Locked: <?= $totalLocked ?></span>
    </div>
</div>

<div class="lecturer-filter-card">
    <form method="get" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label class="form-label fw-semibold small">Search</label>
            <input type="text" name="q" value="<?= h($q) ?>" class="form-control" placeholder="Class name or programme...">
        </div>
        <div class="col-md-2">
            <label class="form-label fw-semibold small">Programme</label>
            <select name="programme" class="form-select">
                <option value="">All</option>
                <?php foreach ($programmes as $p): ?>
                    <option value="<?= h($p) ?>" <?= $programme === $p ? 'selected' : '' ?>><?= h($p) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label fw-semibold small">Review status</label>
            <select name="review_status" class="form-select">
                <option value="">All</option>
                <option value="pending" <?= $reviewStatus === 'pending' ? 'selected' : '' ?>>Has Pending Review</option>
                <option value="needs_correction" <?= $reviewStatus === 'needs_correction' ? 'selected' : '' ?>>Has Needs Correction</option>
                <option value="all_reviewed" <?= $reviewStatus === 'all_reviewed' ? 'selected' : '' ?>>All Reviewed</option>
                <option value="locked" <?= $reviewStatus === 'locked' ? 'selected' : '' ?>>Has Locked Project</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label fw-semibold small">Sort by</label>
            <select name="sort" class="form-select">
                <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Name (A–Z)</option>
                <option value="pending_desc" <?= $sort === 'pending_desc' ? 'selected' : '' ?>>Most Pending</option>
                <option value="submissions_desc" <?= $sort === 'submissions_desc' ? 'selected' : '' ?>>Most Submissions</option>
                <option value="students_desc" <?= $sort === 'students_desc' ? 'selected' : '' ?>>Most Students</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-teal w-100">Search</button>
            <?= $this->Html->link('Reset', ['action' => 'index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
    </form>
</div>

<div class="row g-4">
    <?php foreach ($classes as $class): ?>
        <?php
        $stats = $classStats[$class->id] ?? [
            'students' => 0,
            'submissions' => 0,
            'pending' => 0,
            'needs_correction' => 0,
            'pending_total' => 0,
            'approved' => 0,
            'locked' => 0,
            'latest' => null,
        ];
        $latest = $stats['latest'] ?? null;
        ?>
        <div class="col-md-6 col-lg-4">
            <div class="lecturer-class-card p-4 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="badge bg-light text-dark border"><?= h($class->programme ?? '-') ?></span>
                    <?php if ((int)$stats['pending_total'] > 0): ?>
                        <span class="badge bg-warning text-dark"><?= (int)$stats['pending_total'] ?> pending</span>
                    <?php else: ?>
                        <span class="badge bg-success">All reviewed</span>
                    <?php endif; ?>
                </div>

                <h4 class="fw-bold mb-3"><?= h($class->name) ?></h4>

                <div class="row g-2 mb-3">
                    <div class="col-4">
                        <div class="stat-box">
                            <div class="num"><?= (int)$stats['students'] ?></div>
                            <div class="lbl">Students</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="stat-box">
                            <div class="num"><?= (int)$stats['submissions'] ?></div>
                            <div class="lbl">Submissions</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="stat-box stat-pending">
                            <div class="num"><?= (int)$stats['pending_total'] ?></div>
                            <div class="lbl">Pending</div>
                        </div>
                    </div>
                </div>

                <div class="small text-muted mb-3">
                    <?php if ($latest): ?>
                        Latest: <strong><?= h($latest->title ?? 'Untitled') ?></strong>
                        <span class="badge bg-secondary ms-1"><?= h($latest->status ?? 'Pending') ?></span>
                    <?php else: ?>
                        No submissions yet.
                    <?php endif; ?>
                </div>

                <div class="mt-auto d-flex gap-2">
                    <?= $this->Html->link(
                        'Open Class',
                        ['action' => 'classSubmissions', $class->id],
                        ['class' => 'btn btn-teal flex-grow-1']
                    ) ?>
                    <?= $this->Html->link(
                        'Export PDF',
                        ['action' => 'exportPdf', $class->id],
                        ['class' => 'btn btn-outline-danger', 'target' => '_blank']
                    ) ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

        <?php if (empty($classes)): ?>
        <?php
        $emptyMsg = 'No classes match your filter.';
        if ($reviewStatus === 'pending') {
            $emptyMsg = 'No classes with pending reviews right now.';
        } elseif ($reviewStatus === 'needs_correction') {
            $emptyMsg = 'No classes with submissions needing correction.';
        } elseif ($reviewStatus === 'all_reviewed') {
            $emptyMsg = 'No fully reviewed classes yet.';
        } elseif ($reviewStatus === 'locked') {
            $emptyMsg = 'No classes with locked projects yet.';
        }
        ?>
        <div class="col-12">
            <div class="alert alert-light border text-center py-4 rounded-4">
                <?= h($emptyMsg) ?>
            </div>
        </div>
    <?php endif; ?>
</div>