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
?>

<?= $this->Html->link(
    '← Back to class',
    ['action' => 'classSubmissions', $class->id ?? 0],
    ['class' => 'text-decoration-none']
) ?>

<div class="card mt-3 mb-4">
    <div class="card-body">
        <h4><?= h($submission->title ?? 'Untitled Submission') ?></h4>
        <p class="text-muted mb-1">Student: <?= h($submission->student->name ?? '-') ?></p>

        <p class="mb-2">
            Status:
            <?php
            $badge = match ($submission->status ?? 'Pending') {
                'Approved' => 'bg-success',
                'Needs Correction' => 'bg-danger',
                'Locked' => 'bg-dark',
                default => 'bg-warning text-dark',
            };
            ?>
            <span class="badge <?= $badge ?>"><?= h($submission->status ?? 'Pending') ?></span>
        </p>

        <p><?= nl2br(h($submission->description ?? '')) ?></p>

        <?php if (!empty($submission->video_file)): ?>
            <div class="mb-2">
                <strong>Video:</strong><br>
                <a href="<?= h('/' . ltrim($submission->video_file, '/')) ?>" target="_blank" class="btn btn-outline-primary btn-sm mt-1">
                    Open Video File
                </a>
            </div>
        <?php endif; ?>

        <?php if (!empty($submission->document_file)): ?>
            <div class="mb-2">
                <strong>Document:</strong><br>
                <a href="<?= h('/' . ltrim($submission->document_file, '/')) ?>" target="_blank" class="btn btn-outline-secondary btn-sm mt-1">
                    Open Document
                </a>
            </div>
        <?php endif; ?>

        <?php if (!empty($submission->screenshot_file)): ?>
            <div class="mb-2">
                <strong>Screenshot:</strong><br>
                <a href="<?= h('/' . ltrim($submission->screenshot_file, '/')) ?>" target="_blank">
                    <img src="<?= h('/' . ltrim($submission->screenshot_file, '/')) ?>"
                         alt="Screenshot" class="img-fluid rounded border mt-1" style="max-height:180px;">
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (!$isLocked): ?>
    <div class="card mb-4">
        <div class="card-body">
            <h5>Review Submission</h5>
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
                <button name="decision" value="approve" class="btn btn-success">Approve</button>
                <button name="decision" value="revise" class="btn btn-warning">Request Correction</button>
            <?= $this->Form->end() ?>
        </div>
    </div>
<?php endif; ?>

<?php if (($submission->status ?? '') === 'Approved'): ?>
    <div class="card mb-4">
        <div class="card-body">
            <h5>Lock Project</h5>
            <p class="text-muted">Locking prevents any further changes or comments.</p>
            <?= $this->Form->postLink(
                'Lock Project',
                ['action' => 'lock', $submission->id],
                ['class' => 'btn btn-dark', 'confirm' => 'Lock this project permanently?']
            ) ?>
        </div>
    </div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-body">
        <h5>Review History</h5>
        <?php foreach ($reviews as $r): ?>
            <div class="border-bottom pb-2 mb-2">
                <strong><?= h($r->lecturer->name ?? 'Lecturer') ?></strong>
                <span class="badge bg-info text-dark"><?= h($r->decision) ?></span>
                <small class="text-muted"><?= $r->created ? h($r->created->format('d M Y H:i')) : '' ?></small>
                <p class="mb-0"><?= nl2br(h($r->comment ?? '')) ?></p>
            </div>
        <?php endforeach; ?>

        <?php if (empty($reviews)): ?>
            <p class="text-muted mb-0">No reviews yet.</p>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h5>Comments</h5>
        <?php foreach ($comments as $c): ?>
            <div class="border-bottom pb-2 mb-2 d-flex justify-content-between">
                <div>
                    <strong><?= h($c->lecturer->name ?? 'Lecturer') ?></strong>
                    <small class="text-muted"><?= $c->created ? h($c->created->format('d M Y H:i')) : '' ?></small>
                    <p class="mb-0"><?= nl2br(h($c->comment)) ?></p>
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