<?php
/** @var array $user */
/** @var array $pages */
/** @var array $recent */
?>
<div class="page-header">
    <h1 class="page-title">Welcome back, <?= e(explode(' ', (string)$user['name'])[0] ?? '') ?></h1>
    <p class="page-sub">Manage the public site content from here.</p>
</div>

<section class="grid grid-2 mt-24">
    <div class="card">
        <h2 class="card-title">Editable pages</h2>
        <ul class="page-list">
            <?php foreach ($pages as $p): ?>
                <li class="page-list-item">
                    <span class="page-list-title"><?= e((string)$p['title']) ?></span>
                    <span class="page-list-meta">Updated <?= e((string)$p['updated_at']) ?></span>
                    <a class="btn btn-secondary btn-sm" href="<?= e(url('/pages/edit?slug=' . $p['slug'])) ?>">Edit</a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="card">
        <h2 class="card-title">Recent activity</h2>
        <?php if (empty($recent)): ?>
            <p class="muted">No activity yet.</p>
        <?php else: ?>
            <ul class="audit-list">
                <?php foreach ($recent as $a): ?>
                    <li class="audit-item">
                        <span class="audit-action"><?= e((string)$a['action']) ?></span>
                        <span class="audit-meta">
                            <?= e((string)($a['user_name'] ?? 'system')) ?> &middot; <?= e((string)$a['created_at']) ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
