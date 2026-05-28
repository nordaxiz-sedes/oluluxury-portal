<?php
/**
 * Render a single field defined by the BlockRegistry (or ad-hoc).
 * Inputs: $name (string), $spec (array), $value (mixed), $errors (array), $namePrefix (string default '')
 */
$name        = $name        ?? '';
$spec        = $spec        ?? [];
$value       = $value       ?? null;
$errors      = $errors      ?? [];
$namePrefix  = $namePrefix  ?? '';
$inputName   = $namePrefix === '' ? $name : $namePrefix;
$label       = $spec['label'] ?? $name;
$required    = !empty($spec['required']);
$type        = $spec['type'] ?? 'text';
$placeholder = $spec['placeholder'] ?? '';
$help        = $spec['help'] ?? '';
$errorMsg    = $errors[$name] ?? '';
$mediaMap    = $mediaMap    ?? [];

// Auto-derived placeholder if none set: use label as a hint, prefixed with "e.g."
if ($placeholder === '' && in_array($type, ['text', 'textarea', 'html_inline', 'url_internal', 'url_external', 'icon_class', 'rich_text'], true)) {
    $placeholder = 'Enter ' . strtolower($label);
}
?>
<div class="field">
    <label class="label" for="f_<?= e($inputName) ?>">
        <?= e($label) ?><?php if ($required): ?><span class="req">*</span><?php endif; ?>
    </label>

    <?php switch ($type):
        case 'text':
        case 'html_inline':
        case 'url_internal':
        case 'url_external':
        case 'icon_class': ?>
            <input type="text"
                   id="f_<?= e($inputName) ?>"
                   name="<?= e($inputName) ?>"
                   class="input<?= $errorMsg ? ' is-error' : '' ?>"
                   maxlength="<?= e((string)($spec['max'] ?? 500)) ?>"
                   value="<?= e(is_scalar($value) ? (string)$value : '') ?>"
                   placeholder="<?= e($placeholder) ?>"
                   <?= $required ? 'required' : '' ?>>
            <?php break; ?>

        <?php case 'textarea': ?>
            <textarea id="f_<?= e($inputName) ?>"
                      name="<?= e($inputName) ?>"
                      class="textarea<?= $errorMsg ? ' is-error' : '' ?>"
                      maxlength="<?= e((string)($spec['max'] ?? 5000)) ?>"
                      rows="5"
                      placeholder="<?= e($placeholder) ?>"
                      <?= $required ? 'required' : '' ?>><?= e(is_scalar($value) ? (string)$value : '') ?></textarea>
            <?php break; ?>

        <?php case 'rich_text': ?>
            <div class="rich-text" data-rich-text>
                <div class="rich-toolbar" role="toolbar" aria-label="Formatting">
                    <button type="button" data-rich-cmd="bold"   title="Bold (Ctrl+B)"><strong>B</strong></button>
                    <button type="button" data-rich-cmd="italic" title="Italic (Ctrl+I)"><em>I</em></button>
                    <button type="button" data-rich-cmd="link"   title="Link (Ctrl+K)">&#128279;</button>
                    <button type="button" data-rich-cmd="unlink" title="Remove link">&#10005;</button>
                </div>
                <div class="rich-editor"
                     contenteditable="true"
                     data-rich-editor
                     data-placeholder="<?= e($placeholder) ?>"
                     role="textbox"
                     aria-multiline="true"><?= is_scalar($value) ? $value : '' ?></div>
                <textarea name="<?= e($inputName) ?>"
                          data-rich-sink
                          class="rich-sink"
                          maxlength="<?= e((string)($spec['max'] ?? 8000)) ?>"
                          <?= $required ? 'required' : '' ?>><?= e(is_scalar($value) ? (string)$value : '') ?></textarea>
                <p class="field-help">Use the toolbar (or Ctrl+B / Ctrl+I / Ctrl+K) for bold, italic, and links. Other formatting will be stripped on save.</p>
            </div>
            <?php break; ?>

        <?php case 'select': ?>
            <select id="f_<?= e($inputName) ?>"
                    name="<?= e($inputName) ?>"
                    class="select<?= $errorMsg ? ' is-error' : '' ?>">
                <option value=""><?= e($placeholder ?: '— Choose —') ?></option>
                <?php foreach (($spec['options'] ?? []) as $k => $lbl): ?>
                    <option value="<?= e((string)$k) ?>" <?= (string)$value === (string)$k ? 'selected' : '' ?>>
                        <?= e((string)$lbl) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php break; ?>

        <?php case 'boolean': ?>
            <label class="checkbox">
                <input type="checkbox"
                       id="f_<?= e($inputName) ?>"
                       name="<?= e($inputName) ?>"
                       value="1"
                       <?= !empty($value) ? 'checked' : '' ?>>
                <span><?= e($label) ?></span>
            </label>
            <?php break; ?>

        <?php case 'array_text': ?>
            <?php $val = is_array($value) ? implode("\n", $value) : (string)$value; ?>
            <textarea id="f_<?= e($inputName) ?>"
                      name="<?= e($inputName) ?>"
                      class="textarea<?= $errorMsg ? ' is-error' : '' ?>"
                      rows="4"
                      placeholder="<?= e($placeholder ?: 'One entry per line') ?>"><?= e($val) ?></textarea>
            <p class="field-help">One entry per line.</p>
            <?php break; ?>

        <?php case 'password': ?>
            <div class="password-field">
                <input type="password"
                       id="f_<?= e($inputName) ?>"
                       name="<?= e($inputName) ?>"
                       class="input<?= $errorMsg ? ' is-error' : '' ?>"
                       autocomplete="<?= e($spec['autocomplete'] ?? 'current-password') ?>"
                       placeholder="<?= e($placeholder ?: 'Enter password') ?>"
                       <?= !empty($spec['min']) ? 'minlength="' . e((string)$spec['min']) . '"' : '' ?>
                       <?= $required ? 'required' : '' ?>>
                <button type="button" class="password-toggle" data-password-toggle aria-label="Show password">
                    <span class="password-toggle-icon" aria-hidden="true">&#128065;</span>
                </button>
            </div>
            <?php break; ?>

        <?php case 'media': ?>
            <?php $mid = (int)($value ?? 0); $m = $mediaMap[$mid] ?? null; ?>
            <div class="media-field" data-media-field data-field="<?= e($inputName) ?>" data-multi="0">
                <input type="hidden" name="<?= e($inputName) ?>" value="<?= e((string)$mid) ?>" data-media-input>
                <div class="media-field-preview" data-media-preview>
                    <?php if ($m !== null): ?>
                        <div class="media-tile is-selected">
                            <img src="<?= e(url('/media/' . $m['id'] . '?thumb=1')) ?>" alt="<?= e($m['alt_text'] ?? $m['original_name']) ?>">
                        </div>
                    <?php else: ?>
                        <div class="media-tile media-tile-empty">No image selected</div>
                    <?php endif; ?>
                </div>
                <div class="media-field-actions">
                    <button type="button" class="btn btn-secondary btn-sm" data-media-open>Choose from library</button>
                    <?php if ($mid > 0): ?>
                        <button type="button" class="btn btn-ghost btn-sm" data-media-clear>Clear</button>
                    <?php endif; ?>
                </div>
            </div>
            <?php break; ?>

        <?php case 'media_collection': ?>
            <?php $ids = is_array($value) ? array_values(array_filter($value)) : []; ?>
            <div class="media-field media-field-gallery"
                 data-media-field
                 data-field="<?= e($inputName) ?>"
                 data-multi="1"
                 data-direct-upload="1">
                <input type="hidden" name="<?= e($inputName) ?>" value="<?= e(implode(',', array_map('intval', $ids))) ?>" data-media-input>
                <div class="media-gallery" data-media-gallery>
                    <?php foreach ($ids as $mid): ?>
                        <?php $m = $mediaMap[(int)$mid] ?? null; if (!$m) continue; ?>
                        <div class="media-tile is-selected" data-media-id="<?= e((string)$m['id']) ?>" draggable="true">
                            <img src="<?= e(url('/media/' . $m['id'] . '?thumb=1')) ?>" alt="<?= e($m['alt_text'] ?? $m['original_name']) ?>">
                            <button type="button" class="media-tile-remove" data-media-remove aria-label="Remove">&times;</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="media-field-actions">
                    <button type="button" class="btn btn-secondary btn-sm" data-media-open>Add from library</button>
                    <button type="button" class="btn btn-ghost btn-sm" data-media-direct-browse>Upload new</button>
                    <input type="file" data-media-direct-input multiple accept="image/jpeg,image/png,image/webp,image/avif" hidden>
                </div>
                <p class="field-help">Drag tiles to reorder. Drop images here to upload, or click "Upload new". Click &times; to remove.</p>
            </div>
            <?php break; ?>
    <?php endswitch; ?>

    <?php if ($help): ?><p class="field-help"><?= e($help) ?></p><?php endif; ?>
    <?php if ($errorMsg): ?>
        <p class="field-error"><?= e($errorMsg) ?></p>
    <?php endif; ?>
</div>
