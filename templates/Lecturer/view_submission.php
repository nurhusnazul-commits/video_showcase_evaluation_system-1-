<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\StudentSubmission $submission
 * @var iterable $reviews
 * @var iterable $comments
 * @var \App\Model\Entity\StudentClass|null $class
 * @var \App\Model\Entity\User $authUser
 */
$isLocked = ($submission->status ?? '') === 'Locked';

$rawVideoUrl = trim((string)($submission->video_url ?? ''));
$safeVideoUrl = $rawVideoUrl;
if ($rawVideoUrl !== '' && !preg_match('#^https?://#i', $rawVideoUrl)) {
    $safeVideoUrl = 'https://' . $rawVideoUrl;
}

$status = $submission->status ?? 'Pending';
$badge = match ($status) {
    'Approved' => 'bg-success',
    'Needs Correction' => 'bg-danger',
    'Locked' => 'bg-dark',
    default => 'bg-warning text-dark',
};
?>

<?= $this->Html->link(
    '← Back to class',
    ['action' => 'classSubmissions', $class->id ?? 0],
    ['class' => 'text-decoration-none']
) ?>

<div class="card mt-3 mb-4 border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
            <div>
                <h4 class="mb-1 fw-bold"><?= h($submission->title ?? 'Untitled Submission') ?></h4>
                <p class="text-muted mb-0">
                    Student: <strong><?= h($submission->student->name ?? '-') ?></strong>
                </p>
            </div>
            <span class="badge bg-info bg-opacity-10 text-dark border border-info px-3 py-2">
                Category: <?= h($submission->category ?? 'Uncategorized') ?>
            </span>
        </div>

        <p class="mb-3">
            Status:
            <span class="badge <?= $badge ?> px-3 py-2"><?= h($status) ?></span>
        </p>

        <?php if (!empty($submission->description)): ?>
            <div class="p-3 bg-light rounded-3 mb-3">
                <?= nl2br(h($submission->description)) ?>
            </div>
        <?php endif; ?>

        <?php if ($rawVideoUrl !== ''): ?>
            <div class="mb-3">
                <strong>Video URL:</strong>
                <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                    <a href="<?= h($safeVideoUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm">
                        Open Video Link
                    </a>
                    <span class="small text-muted text-break"><?= h($rawVideoUrl) ?></span>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($submission->github_url)): ?>
            <div class="mb-3">
                <strong>GitHub:</strong><br>
                <a href="<?= h($submission->github_url) ?>" target="_blank" rel="noopener noreferrer" class="text-break">
                    <?= h($submission->github_url) ?>
                </a>
            </div>
        <?php endif; ?>

        <?php if (!empty($submission->video_file)): ?>
            <div class="mb-3">
                <strong>Uploaded Video:</strong><br>
                <a href="<?= h($this->Url->build('/' . ltrim($submission->video_file, '/'))) ?>" target="_blank" class="btn btn-outline-primary btn-sm mt-1">
                    Open Uploaded Video
                </a>
            </div>
        <?php endif; ?>

        <?php if (!empty($submission->document_file)): ?>
            <div class="mb-3">
                <strong>Assignment / Document:</strong><br>
                <a href="<?= h($this->Url->build('/' . ltrim($submission->document_file, '/'))) ?>" target="_blank" class="btn btn-outline-secondary btn-sm mt-1">
                    Open Document
                </a>
            </div>
        <?php endif; ?>

        <?php if (!empty($submission->screenshot_file)): ?>
            <div class="mb-0">
                <strong>Screenshot:</strong><br>
                <a href="<?= h($this->Url->build('/' . ltrim($submission->screenshot_file, '/'))) ?>" target="_blank">
                    <img src="<?= h($this->Url->build('/' . ltrim($submission->screenshot_file, '/'))) ?>"
                         alt="Screenshot" class="img-fluid rounded border mt-2" style="max-height:200px;">
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (!$isLocked): ?>
    <div class="card mb-4 border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Review Submission</h5>
            <?= $this->Form->create(null, ['url' => ['action' => 'review', $submission->id]]) ?>
                <div class="mb-3">
                    <?= $this->Form->control('comment', [
                        'label' => 'Feedback / Comment',
                        'type' => 'textarea',
                        'rows' => 3,
                        'class' => 'form-control',
                        'required' => false,
                    ]) ?>
                </div>
                <div class="d-flex gap-2">
                    <button name="decision" value="approve" class="btn btn-success">Approve</button>
                    <button name="decision" value="revise" class="btn btn-warning">Request Correction</button>
                </div>
            <?= $this->Form->end() ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($status === 'Approved'): ?>
    <div class="card mb-4 border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-1">Lock Project</h5>
            <p class="text-muted mb-3">Locking prevents any further changes or comments.</p>
            <?= $this->Form->postLink(
                'Lock Project',
                ['action' => 'lock', $submission->id],
                ['class' => 'btn btn-dark', 'confirm' => 'Lock this project permanently?']
            ) ?>
        </div>
    </div>
<?php endif; ?>

<div class="card mb-4 border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <h5 class="fw-bold mb-3">Review History</h5>
        <?php foreach ($reviews as $r): ?>
            <div class="border-bottom pb-3 mb-3">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <strong><?= h($r->lecturer->name ?? 'Lecturer') ?></strong>
                    <span class="badge bg-info text-dark"><?= h($r->decision) ?></span>
                    <small class="text-muted"><?= $r->created ? h($r->created->setTimezone('Asia/Kuala_Lumpur')->format('d M Y H:i')) : '' ?></small>
                </div>
                <p class="mb-0"><?= nl2br(h($r->comment ?? '')) ?></p>
            </div>
        <?php endforeach; ?>

        <?php if (empty($reviews)): ?>
            <p class="text-muted mb-0">No reviews yet.</p>
        <?php endif; ?>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <h5 class="fw-bold mb-3">Comments</h5>
        <?php foreach ($comments as $c): ?>
            <div class="border-bottom pb-3 mb-3 d-flex justify-content-between align-items-start gap-2">
                <div>
                    <strong><?= h($c->lecturer->name ?? 'Lecturer') ?></strong>
                    <small class="text-muted ms-1"><?= $c->created ? h($c->created->setTimezone('Asia/Kuala_Lumpur')->format('d M Y H:i')) : '' ?></small>
                    <p class="mb-0 mt-1"><?= nl2br(h($c->comment)) ?></p>
                </div>

                <?php if (!$isLocked && (int)$c->lecturer_id === (int)$authUser->id): ?>
                    <?= $this->Form->postLink(
                        'Delete',
                        ['action' => 'deleteComment', $c->id],
                        ['class' => 'btn btn-sm btn-outline-danger', 'confirm' => 'Delete this comment?']
                    ) ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <?php if (!$isLocked): ?>
            <?= $this->Form->create(null, ['url' => ['action' => 'addComment', $submission->id]]) ?>
                <div class="input-group mt-3">
                    <input type="text" name="comment" class="form-control" placeholder="Add a comment..." required>
                    <button type="submit" class="btn btn-primary">Send</button>
                </div>
            <?= $this->Form->end() ?>
        <?php else: ?>
            <p class="text-muted mt-3 mb-0"><em>Project is locked — comments are disabled.</em></p>
        <?php endif; ?>
    </div>
</div>