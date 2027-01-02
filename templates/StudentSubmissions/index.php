<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>My Submissions</h2>
            <p class="text-muted">Manage and track your project submissions.</p>
        </div>

        <?= $this->Html->link(
            '+ New Submission',
            ['action' => 'add'],
            ['class' => 'btn btn-primary']
        ) ?>
    </div>

    <?php if ($submissions->isEmpty()): ?>

        <div class="card p-4 text-center">
            <h5>No submissions yet</h5>
            <p class="text-muted">You have not submitted any projects.</p>
        </div>

    <?php else: ?>

        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead>
                    <tr>
                        <th>Project Title</th>
                        <th>Category</th>
                        <th>Video</th>
                        <th>Assignment</th>
                        <th>Status</th>
                        <th>Lecturer Comment</th>
                        <th>Submitted Date</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($submissions as $submission): ?>
                        <tr>
                            <td><?= h($submission->title) ?></td>

                            <td>
                                <?= h($submission->category ?: 'Not specified') ?>
                            </td>

                            <td>
                                <?php if (!empty($submission->video_url)): ?>
                                    <a href="<?= h($submission->video_url) ?>"
                                       target="_blank"
                                       rel="noopener noreferrer">
                                        View Video URL
                                    </a>
                                <?php elseif (!empty($submission->video_file)): ?>
                                    <a href="<?= h($this->Url->build('/' . $submission->video_file)) ?>"
                                       target="_blank"
                                       rel="noopener noreferrer">
                                        View Uploaded Video
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">No video</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if (!empty($submission->document_file)): ?>
                                    <a href="<?= h($this->Url->build('/' . $submission->document_file)) ?>"
                                       target="_blank"
                                       rel="noopener noreferrer">
                                        View Document
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">No document</span>
                                <?php endif; ?>

                                <?php if (!empty($submission->screenshot_file)): ?>
                                    <br>
                                    <a href="<?= h($this->Url->build('/' . $submission->screenshot_file)) ?>"
                                       target="_blank"
                                       rel="noopener noreferrer">
                                        View Screenshot
                                    </a>
                                <?php endif; ?>

                                <?php if (!empty($submission->github_url)): ?>
                                    <br>
                                    <a href="<?= h($submission->github_url) ?>"
                                       target="_blank"
                                       rel="noopener noreferrer">
                                        GitHub
                                    </a>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="badge bg-warning">
                                    <?= h($submission->status) ?>
                                </span>
                            </td>

                            <td>
                                <?= h($submission->lecturer_comment ?: 'No comment yet') ?>
                            </td>

                            <td>
                                <?= h($submission->created?->setTimezone('Asia/Kuala_Lumpur')->format('d M Y')) ?>
                            </td>

                            <td>
                                <?= $this->Html->link(
                                    'Request Change',
                                    [
                                        'controller' => 'StudentSubmissionChangeRequests',
                                        'action' => 'add',
                                        'submissionId' => $submission->id
                                    ],
                                    ['class' => 'btn btn-sm btn-outline-primary']
                                ) ?>

                                <?php if (in_array($submission->id, $published)): ?>
                                    <?= $this->Form->postLink(
                                        'Remove from Explore',
                                        ['action' => 'unpublish', $submission->id],
                                        ['class' => 'btn btn-sm btn-outline-danger mt-1']
                                    ) ?>
                                <?php elseif (in_array($submission->status, ['Approved', 'Locked'])): ?>
                                    <?= $this->Html->link(
                                        'Publish to Explore',
                                        ['action' => 'publish', $submission->id],
                                        ['class' => 'btn btn-sm btn-success mt-1']
                                    ) ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>

</div>
