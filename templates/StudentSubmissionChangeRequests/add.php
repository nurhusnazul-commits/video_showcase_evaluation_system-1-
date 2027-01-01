<div class="container mt-4">
    <h2>Request Change</h2>

    <p>
        Project: <strong><?= h($submission->title) ?></strong>
    </p>

    <?= $this->Form->create($request) ?>

    <div class="mb-3">
        <?= $this->Form->control('reason', [
            'type' => 'textarea',
            'label' => 'Reason for Change',
            'placeholder' => 'Explain why you want to change your submission...',
            'required' => true,
            'rows' => 5,
            'class' => 'form-control'
        ]) ?>
    </div>

    <?= $this->Form->button('Submit Request', [
        'class' => 'btn btn-primary'
    ]) ?>

    <?= $this->Html->link(
        'Cancel',
        ['controller' => 'StudentSubmissions', 'action' => 'index'],
        ['class' => 'btn btn-secondary ms-2']
    ) ?>

    <?= $this->Form->end() ?>
</div>