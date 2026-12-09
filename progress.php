<?php
/*
 * progress.php - My Progress (members only).
 * Every query uses the logged-in user's id, so users only see their own data.
 */
require __DIR__ . '/includes/auth.php';
$user = require_login();

// Progress per category. The user id is in the JOIN, not in WHERE,
// so categories where nothing is learned yet still appear with 0.
$stmt = $pdo->prepare(
    'SELECT c.id, c.name, c.name_ms, COUNT(s.id) AS total, COUNT(p.id) AS learned
     FROM categories c
     JOIN signs s ON s.category_id = c.id
     LEFT JOIN progress p ON p.sign_id = s.id AND p.user_id = ?
     GROUP BY c.id
     ORDER BY c.id'
);
$stmt->execute([$user['id']]);
$categories = $stmt->fetchAll();

$totalLearned = array_sum(array_column($categories, 'learned'));
$totalSigns   = array_sum(array_column($categories, 'total'));

// Signs learned, newest first
$stmt = $pdo->prepare(
    'SELECT s.id, s.word, s.category_id, p.learned_at
     FROM progress p
     JOIN signs s ON s.id = p.sign_id
     WHERE p.user_id = ?
     ORDER BY p.learned_at DESC, p.id DESC'
);
$stmt->execute([$user['id']]);
$learned = $stmt->fetchAll();

// Last 20 quizzes
$stmt = $pdo->prepare(
    'SELECT c.name, c.name_ms, r.score, r.total, r.taken_at
     FROM quiz_results r
     JOIN categories c ON c.id = r.category_id
     WHERE r.user_id = ?
     ORDER BY r.taken_at DESC, r.id DESC
     LIMIT 20'
);
$stmt->execute([$user['id']]);
$results = $stmt->fetchAll();

$pageTitle = t('My Progress');
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div class="score-head">
        <?php percent_ring($totalSigns > 0 ? (int) round($totalLearned / $totalSigns * 100) : 0); ?>
        <div>
            <h1><?= e(t('My Progress')) ?></h1>
            <p><?= t_html('You have learned %s of %d signs.', '<strong>' . e($totalLearned) . '</strong>', $totalSigns) ?></p>
        </div>
    </div>
</div>

<section>
    <h2><?= e(t('Progress by category')) ?></h2>
    <ul class="card-grid">
        <?php foreach ($categories as $row): ?>
        <li class="card card-link">
            <h3><a href="<?= e(url('lesson.php?id=' . $row['id'])) ?>"><?= e(local($row, 'name')) ?></a></h3>
            <progress value="<?= e($row['learned']) ?>" max="<?= e($row['total']) ?>" aria-label="<?= e(t('%s progress', local($row, 'name'))) ?>"></progress>
            <p><?= e(t('%d of %d learned', $row['learned'], $row['total'])) ?></p>
        </li>
        <?php endforeach; ?>
    </ul>
</section>

<section>
    <h2><?= e(t('Quiz history')) ?></h2>
    <?php if (!$results): ?>
    <p><?= e(t('You have not taken a quiz yet.')) ?> <a href="<?= e(url('quiz.php')) ?>"><?= e(t('Take a quiz')) ?></a></p>
    <?php else: ?>
    <div class="table-wrap" tabindex="0" role="region" aria-label="<?= e(t('Quiz history')) ?>">
        <table>
            <thead>
                <tr><th scope="col"><?= e(t('Category')) ?></th><th scope="col"><?= e(t('Score')) ?></th><th scope="col"><?= e(t('Date')) ?></th></tr>
            </thead>
            <tbody>
                <?php foreach ($results as $row): ?>
                <tr>
                    <td><?= e(local($row, 'name')) ?></td>
                    <td><?= e($row['score']) ?> / <?= e($row['total']) ?></td>
                    <td><?= e(local_date($row['taken_at'], true)) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<section>
    <h2><?= e(t('Signs learned')) ?></h2>
    <?php if (!$learned): ?>
    <p><?= e(t('No signs yet.')) ?> <a href="<?= e(url('lessons.php')) ?>"><?= e(t('Start a lesson')) ?></a></p>
    <?php else: ?>
    <ul>
        <?php foreach ($learned as $row): ?>
        <li>
            <a href="<?= e(url('lesson.php?id=' . $row['category_id'] . '#sign-' . $row['id'])) ?>"><?= e($row['word']) ?></a>
            <span class="muted">(<?= e(local_date($row['learned_at'])) ?>)</span>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
