<div class="container mt-4">
    <h2>My Change Requests</h2>

    <p>View the status of your project change requests.</p>

    <?php if ($requests->isEmpty()): ?>

        <div class="alert alert-info">
            You have not submitted any change requests yet.
        </div>

    <?php else: ?>

        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Project Title</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Date Submitted</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($requests as $key => $item): ?>
                        <tr>
                            <td><?= $key + 1 ?></td>

                            <td>
                                <?= h($item->student_submission->title ?? 'N/A') ?>
                            </td>

                            <td><?= h($item->reason) ?></td>

                            <td>
                                <span class="badge bg-warning">
                                    <?= h($item->status) ?>
                                </span>
                            </td>

                            <td>
                                <?= h($item->created?->setTimezone('Asia/Kuala_Lumpur')->format('d/m/Y')) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>

    <?= $this->Html->link(
        'Back to My Submissions',
        ['controller' => 'StudentSubmissions', 'action' => 'index'],
        ['class' => 'btn btn-secondary']
    ) ?>
</div>