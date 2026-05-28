<?php
/** @var array $page */ /** @var array $blocks */ /** @var array $layout */ /** @var array $mediaMap */ /** @var array $types */
?>
<div class="page-header">
    <a class="back-link" href="<?= e(url('/pages')) ?>">&larr; All pages</a>
    <h1 class="page-title"><?= e($page['title']) ?></h1>
    <p class="page-sub">Edit the content blocks below in document order.</p>
</div>

<div class="block-list">
    <?php foreach ($blocks as $b):
        $type = $types[$b['block_type']] ?? null;
        if (!$type) continue;
        $isSingleton = $type['kind'] === 'singleton';
        $previewImg  = null;
        if ($isSingleton) {
            foreach (($type['fields'] ?? []) as $fn => $spec) {
                if ($spec['type'] === 'media' && !empty($b['content'][$fn])) {
                    $previewImg = $mediaMap[(int)$b['content'][$fn]] ?? null;
                    break;
                }
            }
        }
        $headingSnippet = '';
        if ($isSingleton) {
            foreach (['heading', 'page_title', 'main_heading', 'message_text', 'service_heading', 'phone_display'] as $k) {
                if (!empty($b['content'][$k])) { $headingSnippet = (string)$b['content'][$k]; break; }
            }
        }
        ?>
        <div class="block-row">
            <div class="block-row-thumb">
                <?php if ($previewImg): ?>
                    <img src="<?= e(url('/media/' . $previewImg['id'] . '?thumb=1')) ?>" alt="">
                <?php else: ?>
                    <span class="block-row-thumb-placeholder"><?= e(strtoupper(substr($type['kind'], 0, 1))) ?></span>
                <?php endif; ?>
            </div>
            <div class="block-row-info">
                <div class="block-row-key"><?= e($type['label'] ?? $b['block_key']) ?></div>
                <div class="block-row-meta">
                    <?= e($type['kind']) ?> &middot;
                    <span class="muted">
                        <?php if ($isSingleton): ?>
                            <?= $headingSnippet === '' ? '(empty)' : e(mb_substr(strip_tags($headingSnippet), 0, 80)) ?>
                        <?php else: ?>
                            <?php
                                $cnt = (int)(\Olh\Portal\Db::one('SELECT COUNT(*) c FROM block_items WHERE block_id = :b', ['b' => $b['id']])['c'] ?? 0);
                                echo e($cnt . ' item' . ($cnt === 1 ? '' : 's'));
                            ?>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
            <div class="block-row-actions">
                <a class="btn btn-secondary btn-sm" href="<?= e(url('/blocks/edit?id=' . $b['id'])) ?>">Edit</a>
            </div>
        </div>
    <?php endforeach; ?>
</div>
