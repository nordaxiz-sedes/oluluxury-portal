<?php
/** @var string $title */
/** @var string $content */
use Olh\Portal\Auth;
$me = Auth::user();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?= e($title ?? 'OLH Portal') ?></title>
    <link rel="icon" href="<?= e(url('public/img/brand/favicon.ico')) ?>" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= e(url('public/img/brand/favicon-32x32.png')) ?>">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= e(url('public/img/brand/favicon-16x16.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(url('public/img/brand/apple-touch-icon.png')) ?>">
    <link rel="stylesheet" href="<?= e(url('public/css/portal.css')) ?>">
</head>
<body class="app-body">
    <aside class="app-sidebar">
        <a class="sidebar-brand" href="<?= e(url('/')) ?>" aria-label="Olu Luxury Holdings Portal">
            <img src="<?= e(url('public/img/brand/logo-white.png')) ?>"
                 srcset="<?= e(url('public/img/brand/logo-white.png')) ?> 1x, <?= e(url('public/img/brand/logo-white@2x.png')) ?> 2x"
                 alt="Olu Luxury Holdings"
                 class="sidebar-brand-logo">
            <span class="sidebar-brand-name">Portal</span>
        </a>
        <nav class="sidebar-nav" aria-label="Primary">
            <a href="<?= e(url('/')) ?>" class="nav-item">
                <span class="nav-icon" aria-hidden="true">&#9632;</span>
                <span>Dashboard</span>
            </a>
            <a href="<?= e(url('/pages')) ?>" class="nav-item">
                <span class="nav-icon" aria-hidden="true">&#9783;</span>
                <span>Pages</span>
            </a>
            <a href="<?= e(url('/media')) ?>" class="nav-item">
                <span class="nav-icon" aria-hidden="true">&#9635;</span>
                <span>Media</span>
            </a>
            <a href="<?= e(url('/settings')) ?>" class="nav-item">
                <span class="nav-icon" aria-hidden="true">&#9881;</span>
                <span>Settings</span>
            </a>
            <a href="<?= e(url('/audit')) ?>" class="nav-item">
                <span class="nav-icon" aria-hidden="true">&#9719;</span>
                <span>Audit log</span>
            </a>
            <?php if ($me && $me['role'] === 'owner'): ?>
                <a href="<?= e(url('/users')) ?>" class="nav-item">
                    <span class="nav-icon" aria-hidden="true">&#9786;</span>
                    <span>Users</span>
                </a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-footer">
            <div class="user-chip">
                <span class="user-chip-avatar"><?= e(strtoupper(substr((string)($me['name'] ?? '?'), 0, 1))) ?></span>
                <span class="user-chip-info">
                    <span class="user-chip-name"><?= e($me['name'] ?? '') ?></span>
                    <span class="user-chip-role"><?= e(ucfirst((string)($me['role'] ?? ''))) ?></span>
                </span>
            </div>
            <form method="post" action="<?= e(url('/logout')) ?>" class="logout-form">
                <?= \Olh\Portal\Csrf::field() ?>
                <button type="submit" class="btn btn-ghost btn-sm w-100">Sign out</button>
            </form>
        </div>
    </aside>
    <main class="app-main">
        <header class="app-topbar">
            <div class="topbar-title"><?= e($title ?? '') ?></div>
        </header>
        <div class="app-content">
            <?php require PORTAL_VIEWS . '/partials/flash.php'; ?>
            <?= $content ?>
        </div>
    </main>
    <?php require PORTAL_VIEWS . '/partials/media-picker-modal.php'; ?>
    <input type="hidden" id="csrf-token" value="<?= e(\Olh\Portal\Csrf::token()) ?>">
    <script src="<?= e(url('public/js/portal.js')) ?>"></script>
</body>
</html>
