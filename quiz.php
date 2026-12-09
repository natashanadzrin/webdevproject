<?php
/*
 * quiz.php             - choose a category
 * quiz.php?category=1  - take a quiz (up to 5 random questions)
 * quiz.php?result=1    - see the result of the last quiz
 *
 * The correct answers stay in the session on the server, so they
 * cannot be found or changed in the browser.
 */
require __DIR__ . '/includes/auth.php';

const QUESTIONS_PER_QUIZ = 5;

$user = current_user();   // null for guests: they can play, but scores are not saved

// ---------- Answers submitted: mark the quiz ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $quiz = $_SESSION['quiz'] ?? null;
    unset($_SESSION['quiz']);              // a quiz can only be marked once

    // The key is different if the user started another quiz in a second tab
    if (!$quiz || !hash_equals($quiz['key'], post_text('quiz_key'))) {
        set_flash('error', t('This quiz has expired. Please start a new one.'));
        redirect('quiz.php');
    }

    $answers = is_array($_POST['answers'] ?? null) ? $_POST['answers'] : [];
    $score   = 0;
    $review  = [];
    foreach ($quiz['questions'] as $number => $question) {
        $given = $answers[$number] ?? '';
        // Only accept one of the options that we offered
        if (!in_array($given, $question['options'], true)) {
            $given = '';
        }
        $correct = $given === $question['word'];
        if ($correct) {
            $score++;
        }
        $review[] = ['given' => $given, 'word' => $question['word'], 'correct' => $correct];
    }
    $total = count($quiz['questions']);

    if ($user) {
        $stmt = $pdo->prepare('INSERT INTO quiz_results (user_id, category_id, score, total) VALUES (?, ?, ?, ?)');
        $stmt->execute([$user['id'], $quiz['category_id'], $score, $total]);
    }

    $_SESSION['quiz_result'] = [
        'category_id' => $quiz['category_id'],
        'category'    => $quiz['category'],
        'score'       => $score,
        'total'       => $total,
        'review'      => $review,
        'saved'       => $user !== null,
    ];
    // Redirect after POST: refreshing the page cannot submit the quiz twice
    redirect('quiz.php?result=1');
}

// ---------- Decide what to show ----------
$result   = isset($_GET['result']) ? ($_SESSION['quiz_result'] ?? null) : null;
$category = null;

if (!$result && isset($_GET['category'])) {
    $id   = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);
    $stmt = $pdo->prepare('SELECT id, name, name_ms FROM categories WHERE id = ?');
    $stmt->execute([$id ?: 0]);
    $category = $stmt->fetch();
    if (!$category) {
        error_page(404, t('Quiz not found'), t('This quiz category does not exist.'));
    }

    // Pick random active questions from this category
    $stmt = $pdo->prepare(
        'SELECT q.question_text, s.word, s.media_type, s.media_url, s.still_url
         FROM quiz_questions q
         JOIN signs s ON s.id = q.sign_id
         WHERE s.category_id = ? AND q.is_active = 1
           AND s.media_url NOT LIKE "%placeholder%"   -- skip signs without media
         ORDER BY RAND() LIMIT ' . QUESTIONS_PER_QUIZ   // a constant, not user input
    );
    $stmt->execute([$category['id']]);
    $questions = $stmt->fetchAll();

    if (!$questions) {
        set_flash('error', t('This category has no quiz questions yet.'));
        redirect('quiz.php');
    }

    // Pick 3 wrong words for each question: same category first, then others
    $wrong = $pdo->prepare(
        'SELECT word FROM signs WHERE word <> ?
         GROUP BY word
         ORDER BY MAX(category_id = ?) DESC, RAND() LIMIT 3'
    );
    foreach ($questions as $number => $question) {
        $wrong->execute([$question['word'], $category['id']]);
        $options   = $wrong->fetchAll(PDO::FETCH_COLUMN);
        $options[] = $question['word'];
        shuffle($options);
        $questions[$number]['options'] = $options;
    }

    $_SESSION['quiz'] = [
        'key'         => bin2hex(random_bytes(16)),
        'category_id' => $category['id'],
        'category'    => local($category, 'name'),
        'questions'   => $questions,
    ];
}

$pageTitle = $category ? t('Quiz: %s', local($category, 'name')) : t('Quiz');
require __DIR__ . '/includes/header.php';
?>

<?php if ($result): /* ----- RESULT ----- */ ?>
<?php $percent = (int) round($result['score'] / $result['total'] * 100); ?>
<div class="page-head">
<div class="score-head">
<?php percent_ring($percent); ?>
<div>
<h1><?= e(t('Your score: %d out of %d', $result['score'], $result['total'])) ?></h1>
<p><?= e(t('Category: %s', $result['category'])) ?></p>
<?php if ($percent >= 60): ?>
<p>
    <span class="applause" aria-hidden="true"><span class="icon icon-hand"></span><span class="icon icon-hand"></span><span class="icon icon-hand"></span></span>
    <?= e(t('Well done! Waving hands is how Deaf people applaud.')) ?>
</p>
<?php endif; ?>
<?php if ($result['saved']): ?>
<p><?= t_html('Your score has been saved in %s.', '<a href="' . e(url('progress.php')) . '">' . e(t('My Progress')) . '</a>') ?></p>
<?php else: ?>
<p><?= t_html('%s before your next quiz to save your scores.', '<a href="' . e(url('login.php')) . '">' . e(t('Log in')) . '</a>') ?></p>
<?php endif; ?>
</div>
</div>
</div>

<h2><?= e(t('Your answers')) ?></h2>
<ol class="answers">
    <?php foreach ($result['review'] as $item): ?>
    <li<?= $item['correct'] ? ' class="is-correct"' : '' ?>>
        <?php if ($item['correct']): ?>
        <strong class="text-success"><?= e(t('Correct:')) ?></strong> <?= e($item['word']) ?>
        <?php else: ?>
        <strong class="text-error"><?= e(t('Wrong:')) ?></strong>
        <?= e($item['given'] !== ''
            ? t('you chose %s. The answer is %s.', $item['given'], $item['word'])
            : t('no answer. The answer is %s.', $item['word'])) ?>
        <?php endif; ?>
    </li>
    <?php endforeach; ?>
</ol>
<p>
    <a class="button" href="<?= e(url('quiz.php?category=' . $result['category_id'])) ?>"><?= e(t('Try again')) ?></a>
    <a class="button button-outline" href="<?= e(url('quiz.php')) ?>"><?= e(t('Choose another quiz')) ?></a>
</p>

<?php elseif ($category): /* ----- QUESTIONS ----- */ ?>
<div class="page-head">
<h1><?= e($pageTitle) ?></h1>
<?php if (!$user): ?>
<p><?= e(t('You are not logged in, so your score will not be saved.')) ?></p>
<?php endif; ?>
</div>

<form method="post" action="<?= e(url('quiz.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="quiz_key" value="<?= e($_SESSION['quiz']['key']) ?>">

    <div class="card-grid card-grid-wide">
        <?php foreach ($questions as $number => $question): ?>
        <fieldset class="card sign">
            <legend><?= e(t('Question %d: %s', $number + 1, t($question['question_text']))) ?></legend>
            <?php sign_media($question, t('Sign for question %d', $number + 1)); ?>
            <?php foreach ($question['options'] as $option): ?>
            <label class="option">
                <input type="radio" name="answers[<?= $number ?>]" value="<?= e($option) ?>" required>
                <?= e($option) ?>
            </label>
            <?php endforeach; ?>
        </fieldset>
        <?php endforeach; ?>
    </div>
    <div class="quiz-bar">
        <!-- main.js updates the number as questions are answered -->
        <div class="quiz-status">
            <p><?= t_html('%s of %d answered', '<span id="quiz-count">0</span>', count($questions)) ?></p>
            <progress id="quiz-progress" value="0" max="<?= count($questions) ?>" aria-label="<?= e(t('Questions answered')) ?>"></progress>
        </div>
        <button type="submit" class="button"><?= e(t('Check my answers')) ?></button>
    </div>
</form>

<?php else: /* ----- CHOOSE A CATEGORY ----- */ ?>
<?php
$categories = $pdo->query(
    'SELECT c.id, c.name, c.name_ms, COUNT(q.id) AS question_count
     FROM categories c
     LEFT JOIN signs s ON s.category_id = c.id AND s.media_url NOT LIKE "%placeholder%"
     LEFT JOIN quiz_questions q ON q.sign_id = s.id AND q.is_active = 1
     GROUP BY c.id
     ORDER BY c.id'
)->fetchAll();
?>
<div class="page-head">
    <h1><?= e(t('Quiz')) ?></h1>
    <p><?= e(t('Look at each sign and choose the correct word. Each quiz has up to %d questions.', QUESTIONS_PER_QUIZ)) ?></p>
</div>
<?php $covers = category_covers(); ?>
<ul class="card-grid">
    <?php foreach ($categories as $row): ?>
    <li class="card<?= $row['question_count'] > 0 ? ' card-link' : '' ?>">
        <?php card_cover($covers[$row['id']] ?? null); ?>
        <?php if ($row['question_count'] > 0): ?>
        <h2><a href="<?= e(url('quiz.php?category=' . $row['id'])) ?>"><?= e(local($row, 'name')) ?></a></h2>
        <p class="more"><?= e(t('%d questions', min(QUESTIONS_PER_QUIZ, $row['question_count']))) ?></p>
        <?php else: ?>
        <h2><?= e(local($row, 'name')) ?></h2>
        <p class="muted"><?= e(t('No questions yet')) ?></p>
        <?php endif; ?>
    </li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
