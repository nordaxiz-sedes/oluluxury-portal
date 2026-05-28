<?php $messages = \flash_pull(); ?>
<?php if (!empty($messages)): ?>
    <div class="flash-stack">
        <?php foreach ($messages as $m): ?>
            <div class="flash flash-<?= e((string)$m['type']) ?>" role="status">
                <?= e((string)$m['message']) ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
