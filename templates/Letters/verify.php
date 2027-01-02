<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\EntityInterface|null $letter
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Letter Verification</title>
    <?= $this->Html->css('/vendor/bootstrap/bootstrap.min') ?>
</head>
<body class="container py-5" style="max-width: 520px">
    <?php if ($letter) : ?>
        <div class="alert alert-success">
            <h4>Valid letter</h4>
            <p class="mb-0">
                Reference No.: <?= h($letter->ref_no) ?><br>
                Name: <?= h($letter->student_submission->student->name) ?><br>
                Project: <?= h($letter->student_submission->title) ?>
            </p>
        </div>
    <?php else : ?>
        <div class="alert alert-danger">This letter is not valid or has been cancelled.</div>
    <?php endif; ?>
</body>
</html>
