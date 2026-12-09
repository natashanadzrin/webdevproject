<?php
/*
 * nav.php - main menu. Links depend on who is logged in.
 * Hiding links is only for convenience: the real protection is
 * require_login() / require_admin() at the top of each page.
 */
$navUser = current_user();
$links = [
    'index.php'      => 'Home',
    'lessons.php'    => 'Lessons',
    'dictionary.php' => 'Dictionary',
    'quiz.php'       => 'Quiz',
    'requests.php'   => 'Ask / Request',
    'about.php'      => 'About BIM',
];
if ($navUser) {
    $links['progress.php'] = 'My Progress';
}
if (is_admin()) {
    $links['admin/index.php'] = 'Admin';
}
if (!$navUser) {
    $links['login.php'] = 'Login / Register';
}
?>
<button type="button" class="menu-button" id="menu-button" aria-expanded="false" aria-controls="main-nav"><span class="menu-icon" aria-hidden="true"></span>Menu</button>
<nav id="main-nav" class="main-nav" aria-label="Main">
    <ul>
        <?php foreach ($links as $file => $label): ?>
        <li><a href="<?= e(url($file)) ?>"<?= $_SERVER['SCRIPT_NAME'] === url($file) ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
        <?php endforeach; ?>
        <?php if ($navUser): ?>
        <li>
            <form method="post" action="<?= e(url('logout.php')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="nav-button">Logout</button>
            </form>
        </li>
        <?php endif; ?>
    </ul>
</nav>
