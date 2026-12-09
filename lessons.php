<?php
/*
 * lessons.php - all lessons. One category = one lesson.
 */
require __DIR__ . '/includes/auth.php';

$categories = $pdo->query(
    'SELECT c.id, c.name, c.description, COUNT(s.id) AS sign_count
     FROM categories c
     LEFT JOIN signs s ON s.category_id = c.id
     GROUP BY c.id, c.name, c.description
     ORDER BY c.id'
)->fetchAll();

$covers = category_covers();

$pageTitle = 'Lessons';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <h1>Lessons</h1>
    <p>Choose a category to start. New to BIM? Begin with the alphabet.</p>
</div>

<ul class="card-grid">
    <?php foreach ($categories as $category): ?>
    <li class="card card-link">
        <?php card_cover($covers[$category['id']] ?? null); ?>
        <h2><a href="<?= e(url('lesson.php?id=' . $category['id'])) ?>"><?= e($category['name']) ?></a></h2>
        <p><?= e($category['description']) ?></p>
        <p class="more"><?= e($category['sign_count']) ?> signs</p>
    </li>
    <?php endforeach; ?>
</ul>
<?php require __DIR__ . '/includes/footer.php'; ?>
