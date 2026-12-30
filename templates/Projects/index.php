<section class="hero">
    <h1><?= $onlyBookmarks ? 'My Bookmarks' : 'Explore Student Projects' ?></h1>
    <p>Discover student talent for internships or contracts.</p>
</section>

<?= $this->Form->create(null, ['type' => 'get', 'valueSources' => ['query']]) ?>
<div class="box filters">
    <?= $this->Form->control('year', ['label' => 'Year', 'options' => $years, 'empty' => 'All']) ?>
    <?= $this->Form->control('category', ['label' => 'Category', 'options' => $categories, 'empty' => 'All']) ?>
    <?= $this->Form->control('tech', ['label' => 'Tech stack', 'options' => $techs, 'empty' => 'All']) ?>
    <?= $this->Form->control('programme', ['label' => 'Programme', 'options' => $programmes, 'empty' => 'All']) ?>
    <?= $this->Form->control('sort', ['label' => 'Sort by', 'options' => ['newest' => 'Newest', 'oldest' => 'Oldest', 'title' => 'Title A-Z']]) ?>
</div>
<div class="search">
    <?= $this->Form->control('q', ['label' => 'Search by title, category or tech stack']) ?>
    <button class="btn">Search</button>
</div>
<?= $this->Form->end() ?>

<?php if ($projects->isEmpty()) : ?>
    <div class="box">No projects found.</div>
<?php endif; ?>

<div class="grid">
<?php foreach ($projects as $p) : ?>
    <article class="box card">
        <?= $this->Form->postLink(isset($bookmarks[$p->id]) ? '★' : '☆', ['action' => 'bookmark', $p->id], ['class' => 'mark', 'title' => 'Bookmark']) ?>
        <?= $this->Html->link($this->Html->image($p->thumbnail, ['alt' => $p->title]), ['action' => 'view', $p->id], ['escape' => false]) ?>
        <h2><?= $this->Html->link($p->title, ['action' => 'view', $p->id]) ?></h2>
        <p><?= h($p->category) ?> · <?= h($p->tech_stack) ?></p>
        <div class="actions">
            <?= $this->Html->link('Offer Internship', ['action' => 'view', $p->id, '?' => ['type' => 'internship'], '#' => 'offer'], ['class' => 'btn']) ?>
            <?= $this->Html->link('Contract', ['action' => 'view', $p->id, '?' => ['type' => 'contract'], '#' => 'offer'], ['class' => 'btn outline']) ?>
        </div>
    </article>
<?php endforeach; ?>
</div>
