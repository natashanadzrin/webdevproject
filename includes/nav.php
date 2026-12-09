<?php
/*
 * nav.php - main menu. Links depend on who is logged in.
 * Hiding links is only for convenience: the real protection is
 * require_login() / require_admin() at the top of each page.
 */
$navUser = current_user();
$links = [
    'index.php'      => t('Home'),
    'lessons.php'    => t('Lessons'),
    'dictionary.php' => t('Dictionary'),
    'quiz.php'       => t('Quiz'),
    'requests.php'   => t('Ask / Request'),
    'about.php'      => t('About BIM'),
];
if ($navUser) {
    $links['progress.php'] = t('My Progress');
}
if (is_admin()) {
    $links['admin/index.php'] = t('Admin');
}
if (!$navUser) {
    $links['login.php'] = t('Login / Register');
}
?>
<button type="button" class="menu-button" id="menu-button" aria-expanded="false" aria-controls="main-nav"><span class="menu-icon" aria-hidden="true"></span><?= e(t('Menu')) ?></button>
<nav id="main-nav" class="main-nav" aria-label="<?= e(t('Main')) ?>">
    <ul>
        <?php foreach ($links as $file => $label): ?>
        <li><a href="<?= e(url($file)) ?>"<?= $_SERVER['SCRIPT_NAME'] === url($file) ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
        <?php endforeach; ?>
        <?php if ($navUser): ?>
        <li>
            <form method="post" action="<?= e(url('logout.php')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="nav-button"><?= e(t('Logout')) ?></button>
            </form>
        </li>
        <?php endif; ?>
    </ul>
</nav>
