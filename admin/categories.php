<?php
/*
 * admin/categories.php - create, read, update and delete categories.
 */
require __DIR__ . '/../includes/auth.php';
require_admin();

// Returns one category, or shows a 404 page.
function find_category(int $id): array
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([$id]);
    $category = $stmt->fetch();
    if (!$category) {
        error_page(404, 'Category not found', 'This category does not exist.');
    }
    return $category;
}

$errors      = [];
$editId      = 0;      // 0 = new category
$name        = '';
$nameMs      = '';      // Malay (optional)
$description = '';
$descriptionMs = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $editId = (int) post_text('id');
    if ($editId > 0) {
        find_category($editId);
    }

    // ---------- DELETE ----------
    if (post_text('action') === 'delete') {
        try {
            $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
            $stmt->execute([$editId]);
            set_flash('success', 'Category deleted.');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            // The foreign key (ON DELETE RESTRICT) stopped the delete
            set_flash('error', 'This category still has signs. Move or delete them first.');
        }
        redirect('admin/categories.php');
    }

    // ---------- CREATE or UPDATE ----------
    $name          = post_text('name');
    $nameMs        = post_text('name_ms');
    $description   = post_text('description');
    $descriptionMs = post_text('description_ms');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
        $errors['name'] = 'Name must be 2 to 60 characters.';
    }
    if (mb_strlen($nameMs) > 60) {
        $errors['name_ms'] = 'Malay name must be 60 characters or fewer.';
    }
    if (mb_strlen($description) > 255) {
        $errors['description'] = 'Description must be 255 characters or fewer.';
    }
    if (mb_strlen($descriptionMs) > 255) {
        $errors['description_ms'] = 'Malay description must be 255 characters or fewer.';
    }

    if (!$errors) {
        try {
            if ($editId > 0) {
                $stmt = $pdo->prepare('UPDATE categories SET name = ?, name_ms = ?, description = ?, description_ms = ? WHERE id = ?');
                $stmt->execute([$name, $nameMs ?: null, $description, $descriptionMs ?: null, $editId]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO categories (name, name_ms, description, description_ms) VALUES (?, ?, ?, ?)');
                $stmt->execute([$name, $nameMs ?: null, $description, $descriptionMs ?: null]);
            }
            set_flash('success', 'Category saved.');
            redirect('admin/categories.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            $errors['name'] = 'A category with this name already exists.';
        }
    }
} elseif (isset($_GET['edit'])) {
    $category    = find_category(get_int('edit'));
    $editId      = (int) $category['id'];
    $name          = $category['name'];
    $nameMs        = (string) $category['name_ms'];
    $description   = $category['description'];
    $descriptionMs = (string) $category['description_ms'];
}

// ---------- READ ----------
$categories = $pdo->query(
    'SELECT c.*, COUNT(s.id) AS sign_count
     FROM categories c
     LEFT JOIN signs s ON s.category_id = c.id
     GROUP BY c.id
     ORDER BY c.id'
)->fetchAll();

$pageTitle = 'Manage Categories';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/admin_nav.php';
?>
<h1>Manage Categories</h1>

<section class="form-card form-left">
    <h2><?= $editId ? 'Edit category' : 'Add a category' ?></h2>
    <form method="post" action="<?= e(url('admin/categories.php')) ?>" data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($editId) ?>">

        <label for="name">Name</label>
        <input type="text" id="name" name="name" value="<?= e($name) ?>" required minlength="2" maxlength="60"
               aria-describedby="name-error"<?= isset($errors['name']) ? ' aria-invalid="true"' : '' ?>>
        <?php field_error($errors, 'name'); ?>

        <label for="name_ms">Name in Malay (optional)</label>
        <input type="text" id="name_ms" name="name_ms" value="<?= e($nameMs) ?>" maxlength="60" lang="ms"
               aria-describedby="name_ms-error"<?= isset($errors['name_ms']) ? ' aria-invalid="true"' : '' ?>>
        <?php field_error($errors, 'name_ms'); ?>

        <label for="description">Description</label>
        <input type="text" id="description" name="description" value="<?= e($description) ?>" maxlength="255"
               aria-describedby="description-error"<?= isset($errors['description']) ? ' aria-invalid="true"' : '' ?>>
        <?php field_error($errors, 'description'); ?>

        <label for="description_ms">Description in Malay (optional)</label>
        <input type="text" id="description_ms" name="description_ms" value="<?= e($descriptionMs) ?>" maxlength="255" lang="ms"
               aria-describedby="description_ms-error"<?= isset($errors['description_ms']) ? ' aria-invalid="true"' : '' ?>>
        <?php field_error($errors, 'description_ms'); ?>

        <button type="submit" class="button">Save</button>
        <?php if ($editId): ?>
        <a class="button button-outline" href="<?= e(url('admin/categories.php')) ?>">Cancel</a>
        <?php endif; ?>
    </form>
</section>

<h2>All categories</h2>
<div class="table-wrap" tabindex="0" role="region" aria-label="All categories">
    <table>
        <thead><tr><th scope="col">Name</th><th scope="col">Malay name</th><th scope="col">Description</th><th scope="col">Signs</th><th scope="col">Actions</th></tr></thead>
        <tbody>
            <?php foreach ($categories as $row): ?>
            <tr>
                <td><?= e($row['name']) ?></td>
                <td lang="ms"><?= e($row['name_ms']) ?></td>
                <td><?= e($row['description']) ?></td>
                <td><?= e($row['sign_count']) ?></td>
                <td>
                    <div class="actions">
                        <a class="button button-outline button-small" href="<?= e(url('admin/categories.php?edit=' . $row['id'])) ?>" aria-label="Edit <?= e($row['name']) ?>">Edit</a>
                        <form method="post" action="<?= e(url('admin/categories.php')) ?>" data-confirm="Delete this category and all of its quiz scores?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= e($row['id']) ?>">
                            <button type="submit" class="button button-danger button-small" aria-label="Delete <?= e($row['name']) ?>">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
