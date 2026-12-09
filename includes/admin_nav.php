<?php
/*
 * admin_nav.php - second menu, shown on admin pages only.
 */
$adminLinks = [
    'admin/index.php'      => 'Dashboard',
    'admin/categories.php' => 'Categories',
    'admin/signs.php'      => 'Signs',
    'admin/questions.php'  => 'Quiz questions',
    'admin/requests.php'   => 'Requests',
];
?>
<nav class="admin-nav" aria-label="Admin">
    <ul>
        <?php foreach ($adminLinks as $file => $label): ?>
        <li><a href="<?= e(url($file)) ?>"<?= $_SERVER['SCRIPT_NAME'] === url($file) ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
        <?php endforeach; ?>
    </ul>
</nav>
