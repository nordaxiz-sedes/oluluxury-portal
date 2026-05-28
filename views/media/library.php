<?php
/** @var array $media */ /** @var int $count */
use Olh\Portal\Csrf;
?>
<div class="page-header">
    <h1 class="page-title">Media library</h1>
    <p class="page-sub">Drop images here once — they become available to every block in the system. Duplicate uploads are detected by content hash and reuse the existing image. JPEG/PNG/AVIF are converted to WebP for size.</p>
</div>

<div class="dropzone" data-dropzone>
    <input type="hidden" id="csrf-token" value="<?= e(Csrf::token()) ?>">
    <div class="dropzone-inner">
        <div class="dropzone-icon">&uarr;</div>
        <div class="dropzone-text">
            <strong>Drag &amp; drop images here</strong>
            <span>or <button type="button" class="link-button" data-dropzone-browse>browse files</button></span>
        </div>
        <input type="file" data-dropzone-input multiple accept="image/jpeg,image/png,image/webp,image/avif" hidden>
    </div>
    <div class="dropzone-progress" data-dropzone-progress hidden></div>
</div>

<div class="card mt-24">
    <h2 class="card-title">Library <span class="muted small">(<?= e((string)$count) ?>)</span></h2>
    <?php if (empty($media)): ?>
        <p class="empty-state">No images yet. Drop some above to get started.</p>
    <?php else: ?>
        <div class="media-grid" data-media-grid>
            <?php foreach ($media as $m): ?>
                <div class="media-card" data-id="<?= e((string)$m['id']) ?>">
                    <div class="media-card-thumb">
                        <img src="<?= e(url('/media/' . $m['id'] . '?thumb=1')) ?>" alt="<?= e($m['alt_text'] ?? $m['original_name']) ?>" loading="lazy">
                    </div>
                    <div class="media-card-body">
                        <div class="media-card-name" title="<?= e($m['original_name']) ?>"><?= e(mb_substr($m['original_name'], 0, 28)) ?></div>
                        <div class="media-card-meta">
                            <?= e($m['width'] . '&times;' . $m['height']) ?> &middot;
                            <?= e(number_format(($m['byte_size'] ?? 0) / 1024)) ?> KB
                        </div>
                        <details class="media-card-details">
                            <summary>Edit</summary>
                            <form method="post" action="<?= e(url('/media/update')) ?>" class="mini-form">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="id" value="<?= e((string)$m['id']) ?>">
                                <label class="label">Alt text</label>
                                <input type="text" name="alt_text" class="input" value="<?= e((string)($m['alt_text'] ?? '')) ?>" maxlength="255" placeholder="Describe this image for accessibility">
                                <label class="label">Caption</label>
                                <input type="text" name="caption" class="input" value="<?= e((string)($m['caption'] ?? '')) ?>" maxlength="500" placeholder="Optional caption shown under the image">
                                <div class="mini-form-actions">
                                    <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                </div>
                            </form>
                            <form method="post" action="<?= e(url('/media/delete')) ?>" class="mini-form" data-confirm="Delete this image? Any block referencing it will lose the image.">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="id" value="<?= e((string)$m['id']) ?>">
                                <button type="submit" class="btn btn-ghost btn-sm">Delete</button>
                            </form>
                        </details>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
