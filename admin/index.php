<?php
/*
 * admin/index.php - dashboard with counts and statistics.
 */
require __DIR__ . '/../includes/auth.php';
require_admin();

// ---------- Counts ----------
$counts = $pdo->query(
    "SELECT (SELECT COUNT(*) FROM users WHERE role = 'user')          AS `Users`,
            (SELECT COUNT(*) FROM categories)                         AS `Categories`,
            (SELECT COUNT(*) FROM signs)                              AS `Signs`,
            (SELECT COUNT(*) FROM quiz_results)                       AS `Quizzes taken`,
            (SELECT COUNT(*) FROM sign_requests WHERE status = 'new') AS `New requests`"
)->fetch();

// ---------- JOIN + GROUP BY 1: average quiz score per category ----------
$averages = $pdo->query(
    'SELECT c.name, COUNT(r.id) AS attempts, ROUND(AVG(r.score / r.total * 100)) AS average
     FROM categories c
     LEFT JOIN quiz_results r ON r.category_id = c.id
     GROUP BY c.id, c.name
     ORDER BY c.id'
)->fetchAll();

// ---------- JOIN + GROUP BY 2: most-learned signs in each category ----------
$rows = $pdo->query(
    'SELECT c.name AS category, s.word, COUNT(p.id) AS learners
     FROM progress p
     JOIN signs s      ON s.id = p.sign_id
     JOIN categories c ON c.id = s.category_id
     GROUP BY c.id, c.name, s.id, s.word
     ORDER BY c.id, learners DESC, s.word'
)->fetchAll();

// Keep the top 3 signs of each category
$mostLearned = [];
foreach ($rows as $row) {
    if (count($mostLearned[$row['category']] ?? []) < 3) {
        $mostLearned[$row['category']][] = $row;
    }
}

$pageTitle = 'Admin Dashboard';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin_nav.php';
?>
<h1>Admin Dashboard</h1>

<dl class="stats">
    <?php foreach ($counts as $label => $number): ?>
    <div class="card"><dt><?= e($label) ?></dt><dd><?= e($number) ?></dd></div>
    <?php endforeach; ?>
</dl>

<section>
    <h2>Average quiz score by category</h2>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Average quiz scores">
        <table>
            <thead><tr><th scope="col">Category</th><th scope="col">Quizzes taken</th><th scope="col">Average score</th></tr></thead>
            <tbody>
                <?php foreach ($averages as $row): ?>
                <tr>
                    <td><?= e($row['name']) ?></td>
                    <td><?= e($row['attempts']) ?></td>
                    <td><?= $row['average'] === null ? 'No data' : e($row['average']) . '%' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section>
    <h2>Most-learned signs by category</h2>
    <?php if (!$mostLearned): ?>
    <p>No signs have been learned yet.</p>
    <?php else: ?>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Most-learned signs">
        <table>
            <thead><tr><th scope="col">Category</th><th scope="col">Sign</th><th scope="col">Learners</th></tr></thead>
            <tbody>
                <?php foreach ($mostLearned as $category => $signs): ?>
                <?php foreach ($signs as $row): ?>
                <tr><td><?= e($category) ?></td><td><?= e($row['word']) ?></td><td><?= e($row['learners']) ?></td></tr>
                <?php endforeach; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
