<?php
/*
 * admin/signs.php         - list of signs
 * admin/signs.php?new=1   - add a sign
 * admin/signs.php?edit=3  - edit a sign
 * Media files are checked and saved by includes/upload.php.
 */
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/upload.php';
require_admin();

const PLACEHOLDER = 'assets/media/placeholder.jpg';

// Returns one sign, or shows a 404 page.
function find_sign(int $id): array
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM signs WHERE id = ?');
    $stmt->execute([$id]);
    $sign = $stmt->fetch();
    if (!$sign) {
        error_page(404, 'Sign not found', 'This sign does not exist.');
    }
    return $sign;
}

$categories  = $pdo->query('SELECT id, name FROM categories ORDER BY id')->fetchAll();
$categoryIds = array_map('intval', array_column($categories, 'id'));

// Get the 11-character video id from a YouTube link. Returns '' if it is not a YouTube link.
function youtube_id(string $link): string
{
    $pattern = '~^https://(?:www\.youtube\.com/watch\?v=|youtu\.be/|www\.youtube(?:-nocookie)?\.com/embed/)([A-Za-z0-9_-]{11})(?:[?&].*)?$~D';
    return preg_match($pattern, $link, $match) ? $match[1] : '';
}

$errors   = [];
$showForm = false;
// A new, empty sign. Without an upload it uses the placeholder image.
$sign = [
    'id' => 0, 'category_id' => 0, 'word' => '', 'description' => '', 'description_ms' => '',
    'media_type' => 'image', 'media_url' => PLACEHOLDER, 'still_url' => null,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // If a file is bigger than post_max_size, PHP throws away the whole form
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        set_flash('error', 'The file must be 5 MB or smaller.');
        redirect('admin/signs.php');
    }
    csrf_check();

    $id = (int) post_text('id');
    if ($id > 0) {
        $sign = find_sign($id);
    }

    // ---------- DELETE ----------
    if (post_text('action') === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM signs WHERE id = ?');
        $stmt->execute([$id]);
        if ($id > 0) {
            delete_upload($sign['media_url']);
            delete_upload($sign['still_url']);
        }
        set_flash('success', 'Sign deleted.');
        redirect('admin/signs.php');
    }

    // ---------- CREATE or UPDATE: validate ----------
    $showForm            = true;
    $sign['word']        = post_text('word');
    $sign['description'] = post_text('description');
    $sign['description_ms'] = post_text('description_ms');   // Malay (optional)
    $sign['category_id'] = (int) post_text('category_id');

    if ($sign['word'] === '' || mb_strlen($sign['word']) > 100) {
        $errors['word'] = 'Enter a word of up to 100 characters.';
    }
    if (mb_strlen($sign['description']) < 5 || mb_strlen($sign['description']) > 2000) {
        $errors['description'] = 'Description must be 5 to 2000 characters.';
    }
    if (mb_strlen($sign['description_ms']) > 2000) {
        $errors['description_ms'] = 'Malay description must be 2000 characters or fewer.';
    }
    if (!in_array($sign['category_id'], $categoryIds, true)) {
        $errors['category_id'] = 'Choose a category from the list.';
    }

    $youtubeLink = post_text('youtube');
    $youtubeId   = youtube_id($youtubeLink);
    if ($youtubeLink !== '' && $youtubeId === '') {
        $errors['youtube'] = 'Enter a YouTube link, such as https://youtu.be/uQiZ5mBhers';
    }

    $mediaError = $stillError = null;
    $mediaExt   = check_upload('media', MEDIA_TYPES, $mediaError);
    $stillExt   = check_upload('still', STILL_TYPES, $stillError);
    if ($mediaError) {
        $errors['media'] = $mediaError;
    }
    if ($stillError) {
        $errors['still'] = $stillError;
    }

    // ---------- CREATE or UPDATE: save ----------
    if (!$errors) {
        $oldFiles = [];   // replaced files, deleted after the database is updated
        if ($mediaExt !== '') {
            $oldFiles[]         = $sign['media_url'];
            $sign['media_url']  = save_upload('media', $mediaExt);
            $sign['media_type'] = media_type($mediaExt);
        } elseif ($youtubeId !== '') {
            // No file was uploaded, so use the YouTube video
            $oldFiles[]         = $sign['media_url'];
            $sign['media_url']  = $youtubeId;
            $sign['media_type'] = 'youtube';
        } elseif ($sign['media_type'] === 'youtube') {
            // The YouTube link was removed
            $sign['media_url']  = PLACEHOLDER;
            $sign['media_type'] = 'image';
        }
        if ($stillExt !== '') {
            $oldFiles[]        = $sign['still_url'];
            $sign['still_url'] = save_upload('still', $stillExt);
        }

        $values = [$sign['category_id'], $sign['word'], $sign['description'], $sign['description_ms'] ?: null,
                   $sign['media_type'], $sign['media_url'], $sign['still_url']];
        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE signs SET category_id = ?, word = ?, description = ?, description_ms = ?,
                        media_type = ?, media_url = ?, still_url = ? WHERE id = ?'
            );
            $values[] = $id;
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO signs (category_id, word, description, description_ms, media_type, media_url, still_url)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
        }
        $stmt->execute($values);

        foreach ($oldFiles as $file) {
            delete_upload($file);
        }
        set_flash('success', 'Sign saved.');
        redirect('admin/signs.php');
    }
} elseif (isset($_GET['edit'])) {
    $sign     = find_sign(get_int('edit'));
    $showForm = true;
} elseif (isset($_GET['new'])) {
    $showForm = true;
}

// Show the link of a saved YouTube video, or what was just typed
if (!isset($youtubeLink)) {
    $youtubeLink = $sign['media_type'] === 'youtube' ? 'https://youtu.be/' . $sign['media_url'] : '';
}

$isEdit    = $sign['id'] > 0;
$pageTitle = !$showForm ? 'Manage Signs' : ($isEdit ? 'Edit Sign' : 'Add Sign');
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin_nav.php';
?>
<h1><?= e($pageTitle) ?></h1>

<?php if ($showForm): /* ----- FORM ----- */ ?>
<div class="form-card form-left">
    <?php /* enctype is needed to send files */ ?>
    <form method="post" action="<?= e(url('admin/signs.php')) ?>" enctype="multipart/form-data" data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($sign['id']) ?>">

        <label for="word">Word</label>
        <input type="text" id="word" name="word" value="<?= e($sign['word']) ?>" required maxlength="100"
               aria-describedby="word-error"<?= isset($errors['word']) ? ' aria-invalid="true"' : '' ?>>
        <?php field_error($errors, 'word'); ?>

        <label for="category_id">Category</label>
        <select id="category_id" name="category_id" required
                aria-describedby="category_id-error"<?= isset($errors['category_id']) ? ' aria-invalid="true"' : '' ?>>
            <option value="">Choose a category</option>
            <?php foreach ($categories as $row): ?>
            <option value="<?= e($row['id']) ?>"<?= (int) $row['id'] === (int) $sign['category_id'] ? ' selected' : '' ?>><?= e($row['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php field_error($errors, 'category_id'); ?>

        <label for="description">Description of handshape and movement</label>
        <textarea id="description" name="description" rows="5" required minlength="5" maxlength="2000"
                  aria-describedby="description-error"<?= isset($errors['description']) ? ' aria-invalid="true"' : '' ?>><?= e($sign['description']) ?></textarea>
        <?php field_error($errors, 'description'); ?>

        <label for="description_ms">Description in Malay (optional)</label>
        <p class="hint" id="description_ms-hint">Shown when the site is in Bahasa Melayu. If empty, the English description is shown.</p>
        <textarea id="description_ms" name="description_ms" rows="5" maxlength="2000" lang="ms"
                  aria-describedby="description_ms-hint description_ms-error"<?= isset($errors['description_ms']) ? ' aria-invalid="true"' : '' ?>><?= e($sign['description_ms']) ?></textarea>
        <?php field_error($errors, 'description_ms'); ?>

        <label for="youtube">YouTube link (optional)</label>
        <p class="hint" id="youtube-hint">If you also upload a file below, the file is used instead.</p>
        <input type="url" id="youtube" name="youtube" value="<?= e($youtubeLink) ?>" maxlength="200"
               aria-describedby="youtube-hint youtube-error"<?= isset($errors['youtube']) ? ' aria-invalid="true"' : '' ?>>
        <?php field_error($errors, 'youtube'); ?>

        <label for="media">Video, GIF or image</label>
        <p class="hint" id="media-hint">MP4, WebM, GIF, JPG or PNG, up to 5 MB.<?= $isEdit ? ' Leave empty to keep the current file.' : '' ?></p>
        <input type="file" id="media" name="media" accept=".mp4,.webm,.gif,.jpg,.jpeg,.png" data-max-mb="5"
               aria-describedby="media-hint media-error"<?= isset($errors['media']) ? ' aria-invalid="true"' : '' ?>>
        <?php field_error($errors, 'media'); ?>

        <label for="still">Still image for Lite Mode (optional)</label>
        <p class="hint" id="still-hint">JPG or PNG, up to 5 MB. Recommended for videos and GIFs.</p>
        <input type="file" id="still" name="still" accept=".jpg,.jpeg,.png" data-max-mb="5"
               aria-describedby="still-hint still-error"<?= isset($errors['still']) ? ' aria-invalid="true"' : '' ?>>
        <?php field_error($errors, 'still'); ?>

        <button type="submit" class="button">Save</button>
        <a class="button button-outline" href="<?= e(url('admin/signs.php')) ?>">Cancel</a>
    </form>
</div>

<?php if ($isEdit): ?>
<section class="sign form-left">
    <h2>Current media</h2>
    <?php sign_media($sign); ?>
</section>
<?php endif; ?>

<?php else: /* ----- LIST ----- */ ?>
<?php
$signs = $pdo->query(
    'SELECT s.*, c.name AS category
     FROM signs s
     JOIN categories c ON c.id = s.category_id
     ORDER BY c.id, s.word'
)->fetchAll();
?>
<p><a class="button" href="<?= e(url('admin/signs.php?new=1')) ?>">Add a sign</a></p>
<div class="table-wrap" tabindex="0" role="region" aria-label="All signs">
    <table>
        <thead><tr><th scope="col">Word</th><th scope="col">Category</th><th scope="col">Media</th><th scope="col">Still needed</th><th scope="col">Actions</th></tr></thead>
        <tbody>
            <?php foreach ($signs as $row): ?>
            <?php
            // What does the team still have to add to this sign?
            $todo = [];
            if (str_starts_with($row['description'], '[TO DO]')) {
                $todo[] = 'description';
            }
            if (empty($row['description_ms'])) {
                $todo[] = 'Malay description';
            }
            if ($row['media_url'] === PLACEHOLDER) {
                $todo[] = 'media';
            }
            ?>
            <tr>
                <td><?= e($row['word']) ?></td>
                <td><?= e($row['category']) ?></td>
                <td><?= e($row['media_type']) ?></td>
                <td><?= $todo ? e(implode(', ', $todo)) : 'Nothing' ?></td>
                <td>
                    <div class="actions">
                        <a class="button button-outline button-small" href="<?= e(url('admin/signs.php?edit=' . $row['id'])) ?>" aria-label="Edit <?= e($row['word']) ?>">Edit</a>
                        <form method="post" action="<?= e(url('admin/signs.php')) ?>" data-confirm="Delete this sign, its quiz questions and its learning records?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= e($row['id']) ?>">
                            <button type="submit" class="button button-danger button-small" aria-label="Delete <?= e($row['word']) ?>">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
