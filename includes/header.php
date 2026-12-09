<?php
/*
 * header.php - top of every page. Set $pageTitle before including it.
 */
$flash = $_SESSION['flash'] ?? null;   // one-time message from the previous page
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="<?= LANG ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? t('Home')) ?> | <?= e(SITE_NAME) ?></title>
    <link rel="icon" href="<?= e(url('assets/media/icon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
    <script src="<?= e(asset('assets/js/prefs.js')) ?>"></script>
    <script src="<?= e(asset('assets/js/main.js')) ?>" defer></script>
</head>
<body>
<a class="skip-link" href="#main"><?= e(t('Skip to main content')) ?></a>
<?php require __DIR__ . '/toolbar.php'; ?>
<header class="site-header">
    <div class="container header-row">
        <a class="logo" href="<?= e(url('index.php')) ?>"><span class="icon icon-hand" aria-hidden="true"></span><?= e(SITE_NAME) ?></a>
        <?php // Language buttons. lang="ms" tells screen readers to read "Bahasa Melayu" in Malay. ?>
        <div class="lang-switch" role="group" aria-label="<?= e(t('Language')) ?>">
            <?php foreach (['en' => 'EN', 'ms' => 'BM'] as $code => $short): ?>
            <?php $full = '<span class="visually-hidden"> ' . e(LANGUAGES[$code]) . '</span>'; ?>
            <?php if ($code === LANG): ?>
            <span lang="<?= $code ?>" aria-current="true"><?= $short . $full ?></span>
            <?php else: ?>
            <a href="<?= e(lang_url($code)) ?>" lang="<?= $code ?>" hreflang="<?= $code ?>"><?= $short . $full ?></a>
            <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php require __DIR__ . '/nav.php'; ?>
    </div>
</header>
<main id="main" class="container" tabindex="-1">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
