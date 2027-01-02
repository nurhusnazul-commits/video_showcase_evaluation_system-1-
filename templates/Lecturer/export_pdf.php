<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\StudentClass $class
 * @var iterable $submissions
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?= h($class->name) ?> - Submission Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
        }
        body { padding: 24px; }
    </style>
</head>
<body>
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <a href="<?= $this->Url->build(['action' => 'classSubmissions', $class->id]) ?>" class="btn btn-outline-secondary">
            ← Back
        </a>
        <button onclick="window.print()" class="btn btn-primary">Print / Save as PDF</button>
    </div>

    <h2><?= h($class->name) ?> (<?= h($class->programme) ?>)</h2>
    <p class="text-muted">Submission Report — Generated: <?= (new \Cake\I18n\DateTime('now', 'Asia/Kuala_Lumpur'))->format('d M Y H:i') ?></p>

    <table class="table table-bordered table-sm">
        <thead class="table-light">
            <tr>
                <th>#</th>
                <th>Student</th>
                <th>Title</th>
                <th>Category</th>
                <th>Media / Files</th>
                <th>Status</th>
                <th>Lecturer Comment</th>
                <th>Submitted</th>
            </tr>
        </thead>
        <tbody>
            <?php $i = 1; ?>
            <?php foreach ($submissions as $s): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= h($s->student->name ?? '-') ?></td>
                    <td><?= h($s->title ?? '-') ?></td>
                    <td><?= h($s->category ?? 'Uncategorized') ?></td>
                    <td>
                        <?php
                        $media = [];
                        if (!empty($s->video_url) || !empty($s->video_file)) {
                            $media[] = 'Video';
                        }
                        if (!empty($s->document_file)) {
                            $media[] = 'Document';
                        }
                        if (!empty($s->screenshot_file)) {
                            $media[] = 'Image';
                        }
                        echo $media ? h(implode(', ', $media)) : '-';
                        ?>
                    </td>
                    <td><?= h($s->status ?? '-') ?></td>
                    <td><?= h($s->lecturer_comment ?? '-') ?></td>
                    <td><?= $s->created ? h($s->created->setTimezone('Asia/Kuala_Lumpur')->format('d M Y')) : '-' ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (empty($submissions)): ?>
                <tr>
                    <td colspan="8" class="text-center text-muted">No submissions found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>