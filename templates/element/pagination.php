<?php
/**
 * @var \App\View\AppView $this
 */
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
    <span class="small text-secondary"><?= $this->Paginator->counter('Showing {{start}}-{{end}} of {{count}}') ?></span>
    <?php if ($this->Paginator->total() > 1) : ?>
        <nav aria-label="Pages"><ul class="pagination pagination-sm mb-0">
            <?= $this->Paginator->prev('Previous') ?>
            <?= $this->Paginator->numbers(['modulus' => 4]) ?>
            <?= $this->Paginator->next('Next') ?>
        </ul></nav>
    <?php endif; ?>
</div>
