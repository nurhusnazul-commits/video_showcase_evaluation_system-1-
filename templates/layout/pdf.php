<?php
/**
 * Layout for PDF reports. Dompdf reads this, not a browser, so the styles stay simple.
 *
 * @var \App\View\AppView $this
 * @var string $title
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?= h($title) ?></title>
    <style>
        @page { margin: 40px 40px 60px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 8pt; color: #13213c; }
        h1 { font-size: 16pt; margin: 0 0 4px; color: #006d7e; }
        .info { margin: 0 0 14px; color: #5b6478; }
        /* Fixed widths, so a long email wraps instead of pushing columns off the page. */
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th { background: #006d7e; color: #ffffff; text-align: left; }
        th, td { padding: 5px; border: 1px solid #d4dae4; vertical-align: top; overflow-wrap: anywhere; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <h1><?= h($title) ?></h1>
    <?= $this->fetch('content') ?>
</body>
</html>
