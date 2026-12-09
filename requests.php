<?php
/*
 * requests.php - Ask / Request a Sign (full CRUD on the user's OWN requests).
 *   Create: the form            Read:   the lists
 *   Update: requests.php?edit=3 Delete: POST with action=delete
 *
 * IDOR protection: every query on one request checks BOTH its id and its owner
 * (WHERE id = ? AND user_id = ?). Changing the id in the URL or form to
 * somebody else's request therefore finds nothing.
 */
require __DIR__ . '/includes/auth.php';
$user = current_user();   // guests can read answered requests

// Returns the user's own request, or shows a 404 page.
function find_own_request(int $id, int $userId): array
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM sign_requests WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
    $request = $stmt->fetch();
    if (!$request) {
        error_page(404, t('Request not found'), t('This request does not exist or does not belong to you.'));
    }
    return $request;
}

$errors  = [];
$editId  = 0;       // 0 = new request
$word    = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = require_login();
    csrf_check();
    $editId = (int) post_text('id');

    // ---------- DELETE ----------
    if (post_text('action') === 'delete') {
        find_own_request($editId, $user['id']);
        $stmt = $pdo->prepare('DELETE FROM sign_requests WHERE id = ? AND user_id = ?');
        $stmt->execute([$editId, $user['id']]);
        set_flash('success', t('Your request has been deleted.'));
        redirect('requests.php');
    }

    // ---------- CREATE or UPDATE ----------
    if ($editId > 0) {
        find_own_request($editId, $user['id']);
    }
    $word    = post_text('word');
    $message = post_text('message');
    if ($word === '' || mb_strlen($word) > 100) {
        $errors['word'] = t('Enter a word or topic of up to 100 characters.');
    }
    if (mb_strlen($message) < 5 || mb_strlen($message) > 1000) {
        $errors['message'] = t('Message must be 5 to 1000 characters.');
    }

    if (!$errors && $editId > 0) {
        // Back to 'new', so an admin checks the edited text before it is public again
        $stmt = $pdo->prepare("UPDATE sign_requests SET word = ?, message = ?, status = 'new' WHERE id = ? AND user_id = ?");
        $stmt->execute([$word, $message, $editId, $user['id']]);
        set_flash('success', t('Your request has been updated.'));
        redirect('requests.php');
    }
    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO sign_requests (user_id, word, message) VALUES (?, ?, ?)');
        $stmt->execute([$user['id'], $word, $message]);
        set_flash('success', t('Thank you! Your request has been sent.'));
        redirect('requests.php');
    }
} elseif (isset($_GET['edit'])) {
    // ---------- Open the form to edit ----------
    $user    = require_login();
    $request = find_own_request((int) filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT), $user['id']);
    $editId  = (int) $request['id'];
    $word    = $request['word'];
    $message = $request['message'];
}

// ---------- READ ----------
$myRequests = [];
if ($user) {
    $stmt = $pdo->prepare('SELECT * FROM sign_requests WHERE user_id = ? ORDER BY created_at DESC, id DESC');
    $stmt->execute([$user['id']]);
    $myRequests = $stmt->fetchAll();
}

// Public list: only requests an admin has resolved, and without names
$answered = $pdo->query(
    "SELECT word, message, admin_reply FROM sign_requests
     WHERE status = 'resolved' AND admin_reply IS NOT NULL
     ORDER BY updated_at DESC LIMIT 20"
)->fetchAll();

$pageTitle = $editId ? t('Edit Request') : t('Ask / Request a Sign');
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <h1><?= e($pageTitle) ?></h1>
</div>

<?php if ($user): ?>
<section class="form-card form-left">
    <h2><?= e($editId ? t('Change your request') : t('Send a request')) ?></h2>
    <p class="hint"><?= e(t('Once answered, your question may be shown to everyone, without your name.')) ?></p>
    <form method="post" action="<?= e(url('requests.php')) ?>" data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($editId) ?>">

        <label for="word"><?= e(t('Word or topic')) ?></label>
        <input type="text" id="word" name="word" value="<?= e($word) ?>" required maxlength="100"
               aria-describedby="word-error"<?= isset($errors['word']) ? ' aria-invalid="true"' : '' ?>>
        <?php field_error($errors, 'word'); ?>

        <label for="message"><?= e(t('Your question or message')) ?></label>
        <textarea id="message" name="message" rows="4" required minlength="5" maxlength="1000"
                  data-message="<?= e(t('Message must be 5 to 1000 characters.')) ?>"
                  aria-describedby="message-error"<?= isset($errors['message']) ? ' aria-invalid="true"' : '' ?>><?= e($message) ?></textarea>
        <?php field_error($errors, 'message'); ?>

        <button type="submit" class="button"><?= e($editId ? t('Save changes') : t('Send request')) ?></button>
        <?php if ($editId): ?>
        <a class="button button-outline" href="<?= e(url('requests.php')) ?>"><?= e(t('Cancel')) ?></a>
        <?php endif; ?>
    </form>
</section>

<section>
    <h2><?= e(t('My requests')) ?></h2>
    <?php if (!$myRequests): ?>
    <p><?= e(t('You have not sent any requests yet.')) ?></p>
    <?php else: ?>
    <ul class="card-grid">
        <?php foreach ($myRequests as $row): ?>
        <li class="card">
            <h3><?= e($row['word']) ?></h3>
            <p><span class="badge badge-<?= e($row['status']) ?>"><?= e(status_label($row['status'])) ?></span></p>
            <p><?= nl2br(e($row['message'])) ?></p>
            <?php if ($row['admin_reply'] !== null): ?>
            <p class="reply"><strong><?= e(t('Admin reply:')) ?></strong> <?= nl2br(e($row['admin_reply'])) ?></p>
            <?php endif; ?>
            <div class="actions">
                <a class="button button-outline button-small" href="<?= e(url('requests.php?edit=' . $row['id'])) ?>" aria-label="<?= e(t('Edit %s', $row['word'])) ?>"><?= e(t('Edit')) ?></a>
                <form method="post" action="<?= e(url('requests.php')) ?>" data-confirm="<?= e(t('Delete this request?')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= e($row['id']) ?>">
                    <button type="submit" class="button button-danger button-small" aria-label="<?= e(t('Delete %s', $row['word'])) ?>"><?= e(t('Delete')) ?></button>
                </form>
            </div>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>
<?php else: ?>
<p><?= t_html('Have a question, or need a sign we do not have? %s or %s to ask us.',
    '<a href="' . e(url('login.php')) . '">' . e(t('Log in')) . '</a>',
    '<a href="' . e(url('login.php?mode=register')) . '">' . e(t('create an account')) . '</a>') ?></p>
<?php endif; ?>

<section>
    <h2><?= e(t('Answered questions')) ?></h2>
    <?php if (!$answered): ?>
    <p><?= e(t('No answered questions yet.')) ?></p>
    <?php else: ?>
    <ul class="card-grid">
        <?php foreach ($answered as $row): ?>
        <li class="card">
            <h3><?= e($row['word']) ?></h3>
            <p><?= nl2br(e($row['message'])) ?></p>
            <p class="reply"><strong><?= e(t('Admin reply:')) ?></strong> <?= nl2br(e($row['admin_reply'])) ?></p>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
