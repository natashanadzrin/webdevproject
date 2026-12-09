<?php
/*
 * lessons.php - all lessons. One category = one lesson.
 */
require __DIR__ . '/includes/auth.php';

$categories = $pdo->query(
    'SELECT c.id, c.name, c.name_ms, c.description, c.description_ms, COUNT(s.id) AS sign_count
     FROM categories c
     LEFT JOIN signs s ON s.category_id = c.id
     GROUP BY c.id
     ORDER BY c.id'
)->fetchAll();

$covers = category_covers();

$pageTitle = t('Lessons');
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <h1><?= e(t('Lessons')) ?></h1>
    <p><?= e(t('Choose a category to start. New to BIM? Begin with the alphabet.')) ?></p>
</div>

<ul class="card-grid">
    <?php foreach ($categories as $category): ?>
    <li class="card card-link">
        <?php card_cover($covers[$category['id']] ?? null); ?>
        <h2><a href="<?= e(url('lesson.php?id=' . $category['id'])) ?>"><?= e(local($category, 'name')) ?></a></h2>
        <p><?= e(local($category, 'description')) ?></p>
        <p class="more"><?= e(t('%d signs', $category['sign_count'])) ?></p>
    </li>
    <?php endforeach; ?>
</ul>
<?php require __DIR__ . '/includes/footer.php'; ?>
