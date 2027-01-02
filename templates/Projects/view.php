<?= $this->Html->link('← Back to projects', $back, ['class' => 'btn outline back']) ?>

<section class="hero">
    <h1><?= h($project->title) ?></h1>
    <p><?= h($project->category) ?> · <?= h($project->tech_stack) ?> · <?= h($project->year) ?></p>
</section>

<div class="detail">
    <div class="box">
        <?php
        $isLink = preg_match('~^https?://~i', (string)$video) === 1;
        preg_match('~(?:youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([\w-]{11})~', (string)$video, $youtube);
        ?>
        <?php if ($youtube) : ?>
            <iframe src="https://www.youtube.com/embed/<?= h($youtube[1]) ?>" title="Project video" allowfullscreen
                    referrerpolicy="strict-origin-when-cross-origin"
                    style="width: 100%; aspect-ratio: 16 / 9; border: 0;"></iframe>
        <?php elseif ($isLink) : ?>
            <p><a class="btn" href="<?= h($video) ?>" target="_blank" rel="noopener noreferrer">Watch video</a></p>
        <?php elseif ($video) : ?>
            <div class="vp paused" tabindex="0">
                <video preload="metadata" playsinline poster="<?= $this->Url->image($project->thumbnail) ?>">
                    <source src="<?= $this->Url->build('/' . $video) ?>">
                </video>
                <div class="vp-flash" aria-hidden="true"></div>
                <div class="vp-bar">
                    <input type="range" class="vp-seek" min="0" max="1000" value="0" aria-label="Seek">
                    <div class="vp-row">
                        <button type="button" class="vp-play" title="Play / pause (Space)"><svg class="i i-on" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg><svg class="i i-off" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg></button>
                        <button type="button" class="vp-back" title="Back 10 seconds (Left arrow)"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5V2L7 6l5 4V7a6.5 6.5 0 1 1-6.5 6.5h-2A8.5 8.5 0 1 0 12 5z"/><text x="12" y="16.5" text-anchor="middle" font-size="7.5" font-weight="700">10</text></svg></button>
                        <button type="button" class="vp-forward" title="Forward 10 seconds (Right arrow)"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><g transform="matrix(-1 0 0 1 24 0)"><path d="M12 5V2L7 6l5 4V7a6.5 6.5 0 1 1-6.5 6.5h-2A8.5 8.5 0 1 0 12 5z"/></g><text x="12" y="16.5" text-anchor="middle" font-size="7.5" font-weight="700">10</text></svg></button>
                        <button type="button" class="vp-mute" title="Mute (M)"><svg class="i i-on" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9v6h4l5 5V4L7 9H3zm11-1v8a4.5 4.5 0 0 0 0-8zm0-4.7v2.1a7 7 0 0 1 0 13.2v2.1a9 9 0 0 0 0-17.4z"/></svg><svg class="i i-off" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9v6h4l5 5V4L7 9H3z"/><path d="M15 9l6 6m0-6l-6 6" stroke="#fff" stroke-width="2"/></svg></button>
                        <input type="range" class="vp-volume" min="0" max="1" step="0.05" value="1" aria-label="Volume">
                        <span class="vp-time">0:00 / 0:00</span>
                        <button type="button" class="vp-speed" title="Playback speed">1x</button>
                        <button type="button" class="vp-full" title="Full screen (F)"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h6v2H6v4H4zM14 4h6v6h-2V6h-4zM4 14h2v4h4v2H4zM18 14h2v6h-6v-2h4z"/></svg></button>
                    </div>
                </div>
            </div>
        <?php else : ?>
            <p>No video for this project.</p>
        <?php endif; ?>
        <h2>About this project</h2>
        <p><?= h($project->description) ?></p>
        <p><?= h($project->about) ?></p>

        <?php if ($project->features) : ?>
            <h3>Main features</h3>
            <ul>
                <?php foreach (explode(';', $project->features) as $feature) : ?>
                    <li><?= h(ucfirst(trim($feature))) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <h3>Student details</h3>
        <dl class="info">
            <?php foreach (['Student' => $project->student, 'Class' => $project->class_name, 'Programme' => $project->programme, 'Year' => $project->year, 'Category' => $project->category, 'Tech stack' => $project->tech_stack] as $label => $value) : ?>
                <div><dt><?= h($label) ?></dt><dd><?= h($value ?? '-') ?></dd></div>
            <?php endforeach; ?>
        </dl>
        <?= $this->Form->postLink(isset($bookmarks[$project->id]) ? '★ Saved' : '☆ Bookmark', ['action' => 'bookmark', $project->id], ['class' => 'btn outline', 'id' => 'bookmark']) ?>
    </div>

    <div class="box" id="offer">
        <h2>Send an offer</h2>
        <?= $this->Form->create(null, ['url' => ['action' => 'offer', $project->id]]) ?>
        <?= $this->Form->control('company', ['label' => 'Company name', 'required' => true, 'maxlength' => 150]) ?>
        <?= $this->Form->control('email', ['label' => 'Email', 'type' => 'email', 'required' => true, 'maxlength' => 150]) ?>
        <?= $this->Form->control('type', ['label' => 'Offer type', 'options' => ['internship' => 'Internship', 'contract' => 'Contract', 'demo' => 'Demo Request'], 'default' => $type]) ?>
        <?= $this->Form->control('message', ['label' => 'Message (optional)', 'type' => 'textarea', 'rows' => 4, 'maxlength' => 1000]) ?>
        <button class="btn">Send</button>
        <?= $this->Form->end() ?>
    </div>
</div>
<?= $this->Html->script('player', ['block' => true]) ?>
<?php // Bookmark reloads the page, so keep what was already typed in the offer form. ?>
<?php $this->Html->scriptStart(['block' => true]); ?>
(function () {
    var key = 'offer:' + location.pathname;
    var fields = document.querySelectorAll('#offer input:not([type=hidden]), #offer select, #offer textarea');
    var saved = sessionStorage.getItem(key);
    if (saved) {
        JSON.parse(saved).forEach(function (value, i) { fields[i].value = value; });
        sessionStorage.removeItem(key);
    }
    document.getElementById('bookmark').addEventListener('click', function () {
        sessionStorage.setItem(key, JSON.stringify(Array.from(fields, function (f) { return f.value; })));
    });
})();
<?php $this->Html->scriptEnd(); ?>
