<?php /** @var string $title */ /** @var string $content */ ?>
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
<body class="auth-body">
    <main class="auth-shell">
        <div class="auth-card">
            <div class="auth-brand">
                <img src="<?= e(url('public/img/brand/logo-black.png')) ?>"
                     srcset="<?= e(url('public/img/brand/logo-black.png')) ?> 1x, <?= e(url('public/img/brand/logo-black@2x.png')) ?> 2x"
                     alt="Olu Luxury Holdings"
                     class="auth-brand-logo">
                <span class="auth-brand-name">Portal</span>
            </div>
            <?php require PORTAL_VIEWS . '/partials/flash.php'; ?>
            <?= $content ?>
        </div>
        <p class="auth-footer">&copy; <?= date('Y') ?> Olu Luxury Holdings &middot; Content Management</p>
    </main>
</body>
</html>
