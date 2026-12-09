<?php
/*
 * admin/questions.php - create, read, update and delete quiz questions.
 * A question shows one sign. The correct answer is always that sign's word.
 */
require __DIR__ . '/../includes/auth.php';
require_admin();

// Returns one question, or shows a 404 page.
function find_question(int $id): array
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM quiz_questions WHERE id = ?');
    $stmt->execute([$id]);
    $question = $stmt->fetch();
    if (!$question) {
        error_page(404, 'Question not found', 'This question does not exist.');
    }
    return $question;
}

$signs = $pdo->query(
    'SELECT s.id, s.word, c.name AS category
     FROM signs s
     JOIN categories c ON c.id = s.category_id
     ORDER BY c.id, s.id'
)->fetchAll();
$signIds = array_map('intval', array_column($signs, 'id'));

$errors   = [];
$question = ['id' => 0, 'sign_id' => 0, 'question_text' => 'What does this sign mean?', 'is_active' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) post_text('id');
    if ($id > 0) {
        $question = find_question($id);
    }

    // ---------- DELETE ----------
    if (post_text('action') === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM quiz_questions WHERE id = ?');
        $stmt->execute([$id]);
        set_flash('success', 'Question deleted.');
        redirect('admin/questions.php');
    }

    // ---------- CREATE or UPDATE ----------
    $question['sign_id']       = (int) post_text('sign_id');
    $question['question_text'] = post_text('question_text');
    $question['is_active']     = post_text('is_active') === '1' ? 1 : 0;   // unticked boxes are not sent

    if (!in_array($question['sign_id'], $signIds, true)) {
        $errors['sign_id'] = 'Choose a sign from the list.';
    }
    if (mb_strlen($question['question_text']) < 5 || mb_strlen($question['question_text']) > 255) {
        $errors['question_text'] = 'Question must be 5 to 255 characters.';
    }

    if (!$errors) {
        $values = [$question['sign_id'], $question['question_text'], $question['is_active']];
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE quiz_questions SET sign_id = ?, question_text = ?, is_active = ? WHERE id = ?');
            $values[] = $id;
        } else {
            $stmt = $pdo->prepare('INSERT INTO quiz_questions (sign_id, question_text, is_active) VALUES (?, ?, ?)');
        }
        $stmt->execute($values);
        set_flash('success', 'Question saved.');
        redirect('admin/questions.php');
    }
} elseif (isset($_GET['edit'])) {
    $question = find_question(get_int('edit'));
}

// ---------- READ ----------
$questions = $pdo->query(
    'SELECT q.*, s.word, c.name AS category
     FROM quiz_questions q
     JOIN signs s      ON s.id = q.sign_id
     JOIN categories c ON c.id = s.category_id
     ORDER BY c.id, q.id'
)->fetchAll();

$pageTitle = 'Manage Quiz Questions';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin_nav.php';
?>
<h1>Manage Quiz Questions</h1>

<section class="form-card form-left">
    <h2><?= $question['id'] ? 'Edit question' : 'Add a question' ?></h2>
    <form method="post" action="<?= e(url('admin/questions.php')) ?>" data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($question['id']) ?>">

        <label for="sign_id">Sign to show (its word is the correct answer)</label>
        <select id="sign_id" name="sign_id" required
                aria-describedby="sign_id-error"<?= isset($errors['sign_id']) ? ' aria-invalid="true"' : '' ?>>
            <option value="">Choose a sign</option>
            <?php foreach ($signs as $row): ?>
            <option value="<?= e($row['id']) ?>"<?= (int) $row['id'] === (int) $question['sign_id'] ? ' selected' : '' ?>><?= e($row['category'] . ': ' . $row['word']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php field_error($errors, 'sign_id'); ?>

        <label for="question_text">Question</label>
        <input type="text" id="question_text" name="question_text" value="<?= e($question['question_text']) ?>" required minlength="5" maxlength="255"
               aria-describedby="question_text-error"<?= isset($errors['question_text']) ? ' aria-invalid="true"' : '' ?>>
        <?php field_error($errors, 'question_text'); ?>

        <label class="option">
            <input type="checkbox" name="is_active" value="1"<?= $question['is_active'] ? ' checked' : '' ?>>
            Use in quizzes
        </label>

        <button type="submit" class="button">Save</button>
        <?php if ($question['id']): ?>
        <a class="button button-outline" href="<?= e(url('admin/questions.php')) ?>">Cancel</a>
        <?php endif; ?>
    </form>
</section>

<h2>All questions</h2>
<div class="table-wrap" tabindex="0" role="region" aria-label="All questions">
    <table>
        <thead><tr><th scope="col">Category</th><th scope="col">Sign (answer)</th><th scope="col">Question</th><th scope="col">In quizzes</th><th scope="col">Actions</th></tr></thead>
        <tbody>
            <?php foreach ($questions as $row): ?>
            <tr>
                <td><?= e($row['category']) ?></td>
                <td><?= e($row['word']) ?></td>
                <td><?= e($row['question_text']) ?></td>
                <td><?= $row['is_active'] ? 'Yes' : 'No' ?></td>
                <td>
                    <div class="actions">
                        <a class="button button-outline button-small" href="<?= e(url('admin/questions.php?edit=' . $row['id'])) ?>" aria-label="Edit question for <?= e($row['word']) ?>">Edit</a>
                        <form method="post" action="<?= e(url('admin/questions.php')) ?>" data-confirm="Delete this question?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= e($row['id']) ?>">
                            <button type="submit" class="button button-danger button-small" aria-label="Delete question for <?= e($row['word']) ?>">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
