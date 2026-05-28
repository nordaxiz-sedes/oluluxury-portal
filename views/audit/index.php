<?php
/** @var array $rows */ /** @var int $total */ /** @var int $page */ /** @var int $pages */
/** @var array $actions */ /** @var array $entities */ /** @var array $users */ /** @var array $filter */
?>
<div class="page-header">
    <h1 class="page-title">Audit log</h1>
    <p class="page-sub">Every state-changing action is logged here. <?= e((string)$total) ?> events total.</p>
</div>

<div class="card">
    <form method="get" action="<?= e(url('/audit')) ?>" class="audit-filters">
        <div class="field">
            <label class="label" for="filter-action">Action</label>
            <select id="filter-action" name="action" class="select">
                <option value="">All actions</option>
                <?php foreach ($actions as $a): ?>
                    <option value="<?= e((string)$a) ?>" <?= $filter['action'] === $a ? 'selected' : '' ?>><?= e((string)$a) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label class="label" for="filter-entity">Entity</label>
            <select id="filter-entity" name="entity" class="select">
                <option value="">All entities</option>
                <?php foreach ($entities as $en): ?>
                    <option value="<?= e((string)$en) ?>" <?= $filter['entity'] === $en ? 'selected' : '' ?>><?= e((string)$en) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label class="label" for="filter-user">User</label>
            <select id="filter-user" name="user_id" class="select">
                <option value="0">Any user</option>
                <?php foreach ($users as $u): ?>
                    <option value="<?= e((string)$u['id']) ?>" <?= (int)$filter['user_id'] === (int)$u['id'] ? 'selected' : '' ?>><?= e((string)$u['name']) ?> (<?= e((string)$u['email']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="audit-filter-actions">
            <button type="submit" class="btn btn-primary btn-sm">Apply</button>
            <a href="<?= e(url('/audit')) ?>" class="btn btn-ghost btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="card mt-24">
    <?php if (empty($rows)): ?>
        <p class="empty-state">No audit events match these filters.</p>
    <?php else: ?>
        <table class="table audit-table">
            <thead>
                <tr><th>Time</th><th>User</th><th>Action</th><th>Entity</th><th>IP</th><th>Details</th></tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td class="nowrap"><?= e((string)$r['created_at']) ?></td>
                        <td><?= e((string)($r['user_name'] ?? 'system')) ?></td>
                        <td><code class="audit-action-code"><?= e((string)$r['action']) ?></code></td>
                        <td><?= e((string)($r['entity'] ?? '—')) ?><?= !empty($r['entity_id']) ? ' #' . e((string)$r['entity_id']) : '' ?></td>
                        <td class="muted small"><?= e((string)($r['ip'] ?? '')) ?></td>
                        <td>
                            <?php if (!empty($r['payload'])): ?>
                                <details>
                                    <summary class="muted small">view</summary>
                                    <pre class="audit-payload"><?= e(json_encode(json_decode((string)$r['payload'], true), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?></pre>
                                </details>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($pages > 1):
            $qs = $_GET;
            unset($qs['page']);
            $base = url('/audit') . '?' . http_build_query($qs);
            $sep = '&';
        ?>
            <div class="pager">
                <?php for ($p = 1; $p <= $pages; $p++): ?>
                    <?php if ($p === $page): ?>
                        <span class="pager-current"><?= $p ?></span>
                    <?php else: ?>
                        <a href="<?= e($base . $sep . 'page=' . $p) ?>" class="pager-link"><?= $p ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
