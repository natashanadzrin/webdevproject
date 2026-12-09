<?php
/*
 * lesson.php?id=1 - one lesson: every sign in a category.
 */
require __DIR__ . '/includes/auth.php';

// FILTER_VALIDATE_INT gives false/null if the id is missing or not a whole number
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$stmt = $pdo->prepare('SELECT id, name, name_ms, description, description_ms FROM categories WHERE id = ?');
$stmt->execute([$id ?: 0]);
$category = $stmt->fetch();

if (!$category) {
    error_page(404, t('Lesson not found'), t('This lesson does not exist.'));
}

// ---------- "Mark as learned" button ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = require_login();
    csrf_check();

    // The sign must exist and belong to this lesson
    $signId = (int) post_text('sign_id');
    $stmt = $pdo->prepare('SELECT id FROM signs WHERE id = ? AND category_id = ?');
    $stmt->execute([$signId, $category['id']]);
    if (!$stmt->fetch()) {
        error_page(404, t('Sign not found'), t('This sign does not exist.'));
    }

    if (post_text('action') === 'learn') {
        // INSERT IGNORE: pressing twice is harmless because of UNIQUE(user_id, sign_id)
        $stmt = $pdo->prepare('INSERT IGNORE INTO progress (user_id, sign_id) VALUES (?, ?)');
    } else {
        $stmt = $pdo->prepare('DELETE FROM progress WHERE user_id = ? AND sign_id = ?');
    }
    $stmt->execute([$user['id'], $signId]);
    redirect('lesson.php?id=' . $category['id'] . '#sign-' . $signId);
}

// ---------- Show the lesson ----------
$user = current_user();

// p.id is empty when this user has not learned the sign (user id 0 = guest)
$stmt = $pdo->prepare(
    'SELECT s.*, p.id AS progress_id
     FROM signs s
     LEFT JOIN progress p ON p.sign_id = s.id AND p.user_id = ?
     WHERE s.category_id = ?
     ORDER BY s.word'
);
$stmt->execute([$user['id'] ?? 0, $category['id']]);
$signs = $stmt->fetchAll();

$pageTitle = local($category, 'name');
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
<p><a href="<?= e(url('lessons.php')) ?>"><?= e(t('All lessons')) ?></a></p>
<h1><?= e($pageTitle) ?></h1>
<p><?= e(local($category, 'description')) ?> <a href="<?= e(url('quiz.php?category=' . $category['id'])) ?>"><?= e(t('Take the quiz')) ?></a></p>
<?php if (!$user): ?>
<p><?= t_html('%s to mark signs as learned.', '<a href="' . e(url('login.php')) . '">' . e(t('Log in')) . '</a>') ?></p>
<?php endif; ?>
</div>

<?php if (!$signs): ?>
<p><?= e(t('No signs have been added to this lesson yet.')) ?></p>
<?php else: ?>
<div class="card-grid card-grid-wide">
    <?php foreach ($signs as $sign): ?>
    <!-- The id lets the dictionary link straight to this sign -->
    <article class="card sign<?= $sign['progress_id'] ? ' is-learned' : '' ?>" id="sign-<?= e($sign['id']) ?>">
        <h2><?= e($sign['word']) ?></h2>
        <?php sign_media($sign); ?>
        <h3><?= e(t('About this sign')) ?></h3>
        <p><?= nl2br(e(sign_description($sign))) ?></p>
        <?php if ($user): ?>
        <form method="post" action="<?= e(url('lesson.php?id=' . $category['id'])) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="sign_id" value="<?= e($sign['id']) ?>">
            <?php if ($sign['progress_id']): ?>
            <input type="hidden" name="action" value="unlearn">
            <p class="text-success learned"><strong>&#10003; <?= e(t('Learned')) ?></strong></p>
            <button type="submit" class="button button-outline button-small"><?= e(t('Undo')) ?><span class="visually-hidden"> <?= e(t('learned: %s', $sign['word'])) ?></span></button>
            <?php else: ?>
            <input type="hidden" name="action" value="learn">
            <button type="submit" class="button button-small"><?= e(t('Mark as learned')) ?><span class="visually-hidden">: <?= e($sign['word']) ?></span></button>
            <?php endif; ?>
        </form>
        <?php endif; ?>
    </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<p class="muted"><?= t_html('YouTube sign videos by %s (Malaysian Federation of the Deaf).', '<a href="https://www.youtube.com/@bahasaisyaratmalaysiabymfd5532">Bahasa Isyarat Malaysia by MFD</a>') ?></p>
<?php require __DIR__ . '/includes/footer.php'; ?>
