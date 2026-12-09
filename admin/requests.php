<?php
/*
 * admin/requests.php - reply to sign requests and change their status.
 */
require __DIR__ . '/../includes/auth.php';
require_admin();

const STATUSES = ['new', 'in_progress', 'resolved'];   // allowed values

// Returns one request, or shows a 404 page.
function find_request(int $id): array
{
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT r.*, u.name AS user_name
         FROM sign_requests r
         JOIN users u ON u.id = r.user_id
         WHERE r.id = ?'
    );
    $stmt->execute([$id]);
    $request = $stmt->fetch();
    if (!$request) {
        error_page(404, 'Request not found', 'This request does not exist.');
    }
    return $request;
}

$errors  = [];
$request = null;    // the request being answered

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $request = find_request((int) post_text('id'));
    $request['status']      = post_text('status');
    $request['admin_reply'] = post_text('admin_reply');

    if (!in_array($request['status'], STATUSES, true)) {
        $errors['status'] = 'Choose a status from the list.';
    }
    if (mb_strlen($request['admin_reply']) > 1000) {
        $errors['admin_reply'] = 'Reply must be 1000 characters or fewer.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('UPDATE sign_requests SET status = ?, admin_reply = ? WHERE id = ?');
        // An empty reply is saved as NULL (no reply)
        $stmt->execute([$request['status'], $request['admin_reply'] ?: null, $request['id']]);
        set_flash('success', 'Request updated.');
        redirect('admin/requests.php');
    }
} elseif (isset($_GET['edit'])) {
    $request = find_request(get_int('edit'));
}

// New requests first, then in progress, then resolved
$requests = $pdo->query(
    'SELECT r.*, u.name AS user_name
     FROM sign_requests r
     JOIN users u ON u.id = r.user_id
     ORDER BY r.status, r.created_at'
)->fetchAll();

$pageTitle = 'Manage Requests';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin_nav.php';
?>
<h1>Manage Requests</h1>

<?php if ($request): ?>
<section class="form-card form-left">
    <h2>Reply to: <?= e($request['word']) ?></h2>
    <p><strong><?= e($request['user_name']) ?>:</strong> <?= nl2br(e($request['message'])) ?></p>
    <form method="post" action="<?= e(url('admin/requests.php')) ?>" data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($request['id']) ?>">

        <label for="admin_reply">Your reply</label>
        <textarea id="admin_reply" name="admin_reply" rows="4" maxlength="1000"
                  aria-describedby="admin_reply-error"<?= isset($errors['admin_reply']) ? ' aria-invalid="true"' : '' ?>><?= e($request['admin_reply']) ?></textarea>
        <?php field_error($errors, 'admin_reply'); ?>

        <label for="status">Status</label>
        <p class="hint" id="status-hint">A resolved request with a reply is shown to everyone.</p>
        <select id="status" name="status" required
                aria-describedby="status-hint status-error"<?= isset($errors['status']) ? ' aria-invalid="true"' : '' ?>>
            <?php foreach (STATUSES as $status): ?>
            <option value="<?= e($status) ?>"<?= $status === $request['status'] ? ' selected' : '' ?>><?= e(status_label($status)) ?></option>
            <?php endforeach; ?>
        </select>
        <?php field_error($errors, 'status'); ?>

        <button type="submit" class="button">Save</button>
        <a class="button button-outline" href="<?= e(url('admin/requests.php')) ?>">Cancel</a>
    </form>
</section>
<?php endif; ?>

<h2>All requests</h2>
<?php if (!$requests): ?>
<p>There are no requests yet.</p>
<?php else: ?>
<ul class="card-grid">
    <?php foreach ($requests as $row): ?>
    <li class="card">
        <h3><?= e($row['word']) ?></h3>
        <p><span class="badge badge-<?= e($row['status']) ?>"><?= e(status_label($row['status'])) ?></span></p>
        <p class="muted"><?= e($row['user_name']) ?>, <?= e(date('j M Y', strtotime($row['created_at']))) ?></p>
        <p><?= nl2br(e($row['message'])) ?></p>
        <?php if ($row['admin_reply'] !== null): ?>
        <p class="reply"><strong>Admin reply:</strong> <?= nl2br(e($row['admin_reply'])) ?></p>
        <?php endif; ?>
        <a class="button button-outline button-small" href="<?= e(url('admin/requests.php?edit=' . $row['id'])) ?>" aria-label="Reply to <?= e($row['word']) ?>">Reply / change status</a>
    </li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
