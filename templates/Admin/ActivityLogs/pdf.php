<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Collection\CollectionInterface $logs
 * @var int $total
 * @var array<string, string> $filters
 */
// Say which filters were used, so a printed list is never mistaken for the full log.
$names = ['q' => 'Search', 'action' => 'Action', 'from' => 'From', 'to' => 'To'];
$used = [];
foreach ($names as $key => $name) {
    if ($filters[$key] !== '') {
        $used[] = $name . ': ' . ($key === 'action' ? ucfirst(str_replace('_', ' ', $filters[$key])) : $filters[$key]);
    }
}
$shown = count($logs);
?>
<p class="info">
    System Repository | Made on <?= h($this->Time->format(new \Cake\I18n\DateTime(), 'd MMM y, h:mm a')) ?> | Total: <?= $total ?><br>
    <?= h($used ? implode(' | ', $used) : 'All activity') ?>
    <?php if ($shown < $total) : ?>
        <br>Only the newest <?= $shown ?> are shown. Choose dates to see older activity.
    <?php endif; ?>
</p>
<table>
    <thead><tr>
        <th style="width: 20%">Time</th><th style="width: 19%">User</th><th style="width: 14%">Action</th>
        <th style="width: 33%">Details</th><th style="width: 14%">IP address</th>
    </tr></thead>
    <tbody>
    <?php foreach ($logs as $log) : ?>
        <tr>
            <td><?= h($this->Time->format($log->created, 'd MMM y, h:mm a')) ?></td>
            <td><?= h($log->user_name) ?></td>
            <td><?= h(ucfirst(str_replace('_', ' ', $log->action))) ?></td>
            <td><?= h($log->description) ?></td>
            <td><?= h($log->ip) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if ($shown === 0) : ?>
        <tr><td colspan="5">No activity found.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
