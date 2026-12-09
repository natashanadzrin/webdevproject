<?php
/*
 * dictionary.php - search signs by word and filter by category.
 * The form uses GET because it only reads data (so results can be bookmarked).
 */
require __DIR__ . '/includes/auth.php';

$search     = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
$categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT) ?: 0;   // 0 = all

$categories = $pdo->query('SELECT id, name, name_ms FROM categories ORDER BY id')->fetchAll();

// Build the query. Only fixed SQL text is joined; user input goes in $params.
$sql = 'SELECT s.id, s.word, s.description, s.description_ms, s.category_id, s.media_type, s.media_url, s.still_url,
               c.name AS category, c.name_ms AS category_ms
        FROM signs s
        JOIN categories c ON c.id = s.category_id
        WHERE s.word LIKE ?';
// addcslashes: so that % and _ typed by the user are normal characters in LIKE
$params = ['%' . addcslashes($search, '%_\\') . '%'];

if ($categoryId > 0) {
    $sql .= ' AND s.category_id = ?';
    $params[] = $categoryId;
}
$sql .= ' ORDER BY s.word';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$signs = $stmt->fetchAll();

$pageTitle = t('Sign Dictionary');
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <h1><?= e(t('Sign Dictionary')) ?></h1>
</div>

<form method="get" action="<?= e(url('dictionary.php')) ?>" class="search-form panel" role="search">
    <div>
        <label for="q"><?= e(t('Word (Malay or English)')) ?></label>
        <input type="search" id="q" name="q" value="<?= e($search) ?>" maxlength="100">
    </div>
    <div>
        <label for="category"><?= e(t('Category')) ?></label>
        <select id="category" name="category">
            <option value="0"><?= e(t('All categories')) ?></option>
            <?php foreach ($categories as $category): ?>
            <option value="<?= e($category['id']) ?>"<?= (int) $category['id'] === $categoryId ? ' selected' : '' ?>><?= e(local($category, 'name')) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="button"><?= e(t('Search')) ?></button>
</form>

<h2><?= e(count($signs) === 1 ? t('%d sign found', 1) : t('%d signs found', count($signs))) ?></h2>

<?php if (!$signs): ?>
<p><?= t_html('Try another word, or %s.', '<a href="' . e(url('requests.php')) . '">' . e(t('request this sign')) . '</a>') ?></p>
<?php else: ?>
<ul class="card-grid">
    <?php foreach ($signs as $sign): ?>
    <li class="card card-link">
        <?php card_cover(sign_still($sign)); ?>
        <h3><a href="<?= e(url('lesson.php?id=' . $sign['category_id'] . '#sign-' . $sign['id'])) ?>"><?= e($sign['word']) ?></a></h3>
        <p class="muted"><?= e(local($sign, 'category')) ?></p>
        <p><?= e(sign_description($sign)) ?></p>
    </li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
