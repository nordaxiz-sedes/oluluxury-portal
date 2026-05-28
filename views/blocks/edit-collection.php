<?php
/** @var array $block */ /** @var array $type */ /** @var array $items */ /** @var array $page */ /** @var array $mediaMap */
use Olh\Portal\Csrf;
$errors = $_SESSION['_errors'] ?? [];
unset($_SESSION['_errors']);
$content = is_array($block['content']) ? $block['content'] : [];
$hasContainer = !empty($type['container_fields']);
?>
<div class="page-header">
    <a class="back-link" href="<?= e(url('/pages/edit?slug=' . $page['slug'])) ?>">&larr; <?= e($page['title']) ?></a>
    <h1 class="page-title"><?= e($type['label']) ?></h1>
    <?php if (!empty($type['description'])): ?>
        <p class="page-sub"><?= e($type['description']) ?></p>
    <?php endif; ?>
</div>

<?php if ($hasContainer): ?>
<form method="post" action="<?= e(url('/blocks/save')) ?>" class="block-form">
    <?= Csrf::field() ?>
    <input type="hidden" name="block_id" value="<?= e((string)$block['id']) ?>">
    <div class="card">
        <h2 class="card-title">Section fields</h2>
        <?php foreach ($type['container_fields'] as $name => $spec):
            $value = $content[$name] ?? null;
            $namePrefix = $name;
            require PORTAL_VIEWS . '/partials/field.php';
        endforeach; ?>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save section fields</button>
        </div>
    </div>
</form>
<?php endif; ?>

<div class="card mt-24">
    <div class="card-header">
        <h2 class="card-title"><?= e($type['item_label'] ?? 'Items') ?>s</h2>
        <a class="btn btn-primary btn-sm" href="<?= e(url('/blocks/item/edit?block=' . $block['id'])) ?>">+ Add <?= e(strtolower($type['item_label'] ?? 'item')) ?></a>
    </div>

    <?php if (empty($items)): ?>
        <p class="empty-state">No items yet.</p>
    <?php else: ?>
        <ul class="item-list"
            data-reorder-list
            data-block-id="<?= e((string)$block['id']) ?>"
            data-reorder-url="<?= e(url('/blocks/item/reorder')) ?>">
            <?php foreach ($items as $it):
                $thumb = null;
                foreach (($type['item_fields'] ?? []) as $fn => $spec) {
                    if ($spec['type'] === 'media' && !empty($it['data'][$fn])) {
                        $thumb = $mediaMap[(int)$it['data'][$fn]] ?? null;
                        break;
                    }
                }
                $titleField = $it['data']['name'] ?? $it['data']['heading'] ?? $it['data']['question'] ?? $it['data']['service_name'] ?? $it['data']['category_label'] ?? $it['data']['label_text'] ?? $it['data']['main_heading'] ?? '(untitled)';
                ?>
                <li class="item-row" data-id="<?= e((string)$it['id']) ?>" draggable="true">
                    <span class="drag-handle" aria-label="Drag to reorder">&#x2630;</span>
                    <div class="item-thumb">
                        <?php if ($thumb): ?>
                            <img src="<?= e(url('/media/' . $thumb['id'] . '?thumb=1')) ?>" alt="">
                        <?php endif; ?>
                    </div>
                    <div class="item-info">
                        <div class="item-title"><?= e(mb_substr(strip_tags((string)$titleField), 0, 80)) ?></div>
                    </div>
                    <div class="item-actions">
                        <a class="btn btn-secondary btn-sm" href="<?= e(url('/blocks/item/edit?block=' . $block['id'] . '&id=' . $it['id'])) ?>">Edit</a>
                        <form method="post" action="<?= e(url('/blocks/item/delete')) ?>" data-confirm="Delete this item?" style="display:inline">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="block_id" value="<?= e((string)$block['id']) ?>">
                            <input type="hidden" name="item_id"  value="<?= e((string)$it['id']) ?>">
                            <button type="submit" class="btn btn-ghost btn-sm">Delete</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<?php require PORTAL_VIEWS . '/partials/media-picker-modal.php'; ?>
