<?php
/*
 * header.php - top of every page. Set $pageTitle before including it.
 */
$flash = $_SESSION['flash'] ?? null;   // one-time message from the previous page
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Home') ?> | <?= e(SITE_NAME) ?></title>
    <link rel="icon" href="<?= e(url('assets/media/icon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
    <script src="<?= e(asset('assets/js/prefs.js')) ?>"></script>
    <script src="<?= e(asset('assets/js/main.js')) ?>" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Skip to main content</a>
<?php require __DIR__ . '/toolbar.php'; ?>
<header class="site-header">
    <div class="container header-row">
        <a class="logo" href="<?= e(url('index.php')) ?>"><span class="icon icon-hand" aria-hidden="true"></span><?= e(SITE_NAME) ?></a>
        <?php require __DIR__ . '/nav.php'; ?>
    </div>
</header>
<main id="main" class="container" tabindex="-1">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
