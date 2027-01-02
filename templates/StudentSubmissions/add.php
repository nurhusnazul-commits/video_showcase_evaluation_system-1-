<div class="container py-4">

    <div class="mb-4">
        <h2>Submit Your Project</h2>
        <p class="text-muted">Complete the form and upload your project materials.</p>
    </div>

    <?= $this->Form->create($submission, [
        'type' => 'file'
    ]) ?>

    <div class="card p-4">

        <div class="mb-3">
            <?= $this->Form->control('title', [
                'label' => 'Project Title',
                'class' => 'form-control',
                'required' => true
            ]) ?>
        </div>

        <div class="mb-3">
            <?= $this->Form->control('description', [
                'type' => 'textarea',
                'label' => 'Project Description',
                'class' => 'form-control',
                'rows' => 4
            ]) ?>
        </div>

        <div class="mb-3">
            <?= $this->Form->control('category', [
                'type' => 'select',
                'label' => 'Project Category',
                'class' => 'form-select',
                'empty' => 'Select Project Category',
                'options' => [
                    'Website Development' => 'Website Development',
                    'Mobile Application' => 'Mobile Application',
                    'Information System' => 'Information System',
                    'Multimedia' => 'Multimedia',
                    'Database Management' => 'Database Management',
                    'Other' => 'Other'
                ],
                'required' => true
            ]) ?>
        </div>

        <div class="mb-3">
            <?= $this->Form->control('video_file', [
                'type' => 'file',
                'label' => 'Upload Project Video',
                'class' => 'form-control',
                'accept' => 'video/*'
            ]) ?>
        </div>

        <div class="mb-3">
            <?= $this->Form->control('video_url', [
                'type' => 'url',
                'label' => 'OR Enter Project Video URL',
                'class' => 'form-control',
                'placeholder' => 'https://www.youtube.com/...',
            ]) ?>
            <small class="text-muted">
                Paste your YouTube or Google Drive video link.
            </small>
        </div>

        <div class="mb-3">
            <?= $this->Form->control('document_file', [
                'type' => 'file',
                'label' => 'Upload Assignment / Document',
                'class' => 'form-control',
                'accept' => '.pdf,.doc,.docx'
            ]) ?>
        </div>

        <div class="mb-3">
            <?= $this->Form->control('screenshot_file', [
                'type' => 'file',
                'label' => 'Upload Screenshot (JPG or PNG)',
                'class' => 'form-control',
                'accept' => '.jpg,.jpeg,.png'
            ]) ?>
        </div>

        <div class="mb-3">
            <?= $this->Form->control('github_url', [
                'type' => 'url',
                'label' => 'GitHub Link',
                'class' => 'form-control',
                'placeholder' => 'https://github.com/name/project',
            ]) ?>
        </div>

        <div class="mt-3">
            <?= $this->Form->button('Submit Project', [
                'class' => 'btn btn-primary'
            ]) ?>

            <?= $this->Html->link(
                'Cancel',
                ['action' => 'index'],
                ['class' => 'btn btn-secondary ms-2']
            ) ?>
        </div>

    </div>

    <?= $this->Form->end() ?>

</div>
