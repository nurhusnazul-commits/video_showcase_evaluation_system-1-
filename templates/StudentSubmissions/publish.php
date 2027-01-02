<div class="container py-4" style="max-width: 640px;">
    <h2>Publish to Explore</h2>
    <p class="text-muted"><?= h($submission->title) ?></p>

    <?= $this->Form->create(null) ?>
    <div class="mb-3">
        <label class="form-label" for="tech_stack">Tech stack</label>
        <input class="form-control" id="tech_stack" name="tech_stack" maxlength="150"
               placeholder="Example: PHP, MySQL, Bootstrap" required>
    </div>
    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" id="consent" name="consent" value="1" required>
        <label class="form-check-label" for="consent">
            I agree that my name, class, project details and video are shown to the public,
            including companies. I can remove it at any time.
        </label>
    </div>
    <button class="btn btn-success">Publish</button>
    <?= $this->Html->link('Cancel', ['action' => 'index'], ['class' => 'btn btn-link']) ?>
    <?= $this->Form->end() ?>
</div>
