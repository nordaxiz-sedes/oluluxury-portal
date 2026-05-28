<?php
/** @var array $block */ /** @var array $type */ /** @var array $page */ /** @var array $mediaMap */
use Olh\Portal\Csrf;
$errors = $_SESSION['_errors'] ?? [];
unset($_SESSION['_errors']);
$content = is_array($block['content']) ? $block['content'] : [];
?>
<div class="page-header">
    <a class="back-link" href="<?= e(url('/pages/edit?slug=' . $page['slug'])) ?>">&larr; <?= e($page['title']) ?></a>
    <h1 class="page-title"><?= e($type['label']) ?></h1>
    <?php if (!empty($type['description'])): ?>
        <p class="page-sub"><?= e($type['description']) ?></p>
    <?php endif; ?>
</div>

<form method="post" action="<?= e(url('/blocks/save')) ?>" class="block-form">
    <?= Csrf::field() ?>
    <input type="hidden" name="block_id" value="<?= e((string)$block['id']) ?>">

    <div class="card">
        <?php foreach (($type['fields'] ?? []) as $name => $spec): ?>
            <?php
            $value     = $content[$name] ?? null;
            $namePrefix = $name;
            require PORTAL_VIEWS . '/partials/field.php';
            ?>
        <?php endforeach; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Save changes</button>
        <a class="btn btn-ghost" href="<?= e(url('/pages/edit?slug=' . $page['slug'])) ?>">Cancel</a>
    </div>
</form>

<?php require PORTAL_VIEWS . '/partials/media-picker-modal.php'; ?>
