<?php
/** @var array $block */ /** @var array $type */ /** @var ?array $item */ /** @var array $page */ /** @var array $mediaMap */
use Olh\Portal\Csrf;
$errors = $_SESSION['_errors'] ?? [];
unset($_SESSION['_errors']);
$data = $item['data'] ?? [];
?>
<div class="page-header">
    <a class="back-link" href="<?= e(url('/blocks/edit?id=' . $block['id'])) ?>">&larr; <?= e($type['label']) ?></a>
    <h1 class="page-title"><?= e(($item ? 'Edit ' : 'Add ') . ($type['item_label'] ?? 'item')) ?></h1>
</div>

<form method="post" action="<?= e(url('/blocks/item/save')) ?>" class="block-form">
    <?= Csrf::field() ?>
    <input type="hidden" name="block_id" value="<?= e((string)$block['id']) ?>">
    <input type="hidden" name="item_id"  value="<?= e((string)($item['id'] ?? 0)) ?>">

    <div class="card">
        <?php foreach (($type['item_fields'] ?? []) as $name => $spec):
            $value = $data[$name] ?? null;
            $namePrefix = $name;
            require PORTAL_VIEWS . '/partials/field.php';
        endforeach; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Save</button>
        <a class="btn btn-ghost" href="<?= e(url('/blocks/edit?id=' . $block['id'])) ?>">Cancel</a>
    </div>
</form>

<?php require PORTAL_VIEWS . '/partials/media-picker-modal.php'; ?>
