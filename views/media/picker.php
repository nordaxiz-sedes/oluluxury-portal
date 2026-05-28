<?php
/** @var array $media */ /** @var bool $multi */ /** @var string $field */
use Olh\Portal\Csrf;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Choose media</title>
    <link rel="stylesheet" href="<?= e(url('public/css/portal.css')) ?>">
</head>
<body class="picker-body">
<div class="picker-shell">
    <div class="picker-header">
        <h2><?= $multi ? 'Choose images' : 'Choose an image' ?></h2>
        <button type="button" class="btn btn-ghost btn-sm" data-picker-close>Close</button>
    </div>

    <div class="dropzone" data-dropzone>
        <input type="hidden" id="csrf-token" value="<?= e(Csrf::token()) ?>">
        <div class="dropzone-inner">
            <div class="dropzone-text">
                <strong>Drop images to upload</strong>
                <span>or <button type="button" class="link-button" data-dropzone-browse>browse</button></span>
            </div>
            <input type="file" data-dropzone-input multiple accept="image/jpeg,image/png,image/webp,image/avif" hidden>
        </div>
        <div class="dropzone-progress" data-dropzone-progress hidden></div>
    </div>

    <div class="media-grid picker-grid"
         data-picker-grid
         data-multi="<?= $multi ? '1' : '0' ?>"
         data-field="<?= e($field) ?>">
        <?php foreach ($media as $m): ?>
            <div class="media-tile media-picker-tile" data-id="<?= e((string)$m['id']) ?>">
                <img src="<?= e(url('/media/' . $m['id'] . '?thumb=1')) ?>" alt="<?= e($m['alt_text'] ?? $m['original_name']) ?>" loading="lazy">
            </div>
        <?php endforeach; ?>
    </div>

    <div class="picker-footer">
        <button type="button" class="btn btn-primary" data-picker-confirm>Use selected</button>
    </div>
</div>
<script src="<?= e(url('public/js/portal.js')) ?>"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () { OLH.initPickerWindow(); });
</script>
</body>
</html>
