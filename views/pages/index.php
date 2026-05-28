<?php /** @var array $pages */ ?>
<div class="page-header">
    <h1 class="page-title">Pages</h1>
    <p class="page-sub">Edit content shown on the public website.</p>
</div>

<div class="grid grid-2">
    <?php foreach ($pages as $p): ?>
        <div class="card page-card">
            <h2 class="card-title"><?= e((string)$p['title']) ?></h2>
            <p class="muted">/<?= e((string)$p['slug']) ?>.html</p>
            <p class="muted small">Updated <?= e((string)$p['updated_at']) ?></p>
            <a class="btn btn-primary btn-sm" href="<?= e(url('/pages/edit?slug=' . $p['slug'])) ?>">Edit content</a>
        </div>
    <?php endforeach; ?>
</div>
