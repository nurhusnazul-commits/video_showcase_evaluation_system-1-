<?php
/**
 * Table of activity log rows.
 *
 * @var \App\View\AppView $this
 * @var iterable<\Cake\Datasource\EntityInterface> $logs
 */
?>
<div class="table-responsive">
    <table class="table">
        <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Details</th><th>IP address</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $log) : ?>
            <tr>
                <td class="nowrap"><?= h($this->Time->format($log->created, 'd MMM y, h:mm a')) ?></td>
                <td><?= h($log->user_name) ?></td>
                <td><span class="tag"><?= h(ucfirst(str_replace('_', ' ', $log->action))) ?></span></td>
                <td><?= h($log->description) ?></td>
                <td><?= h($log->ip) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
