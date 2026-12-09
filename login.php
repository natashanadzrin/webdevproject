<?php
/*
 * login.php - Login and Register.
 * login.php shows the login form; login.php?mode=register the register form.
 */
require __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('index.php');
}

$mode   = ($_GET['mode'] ?? '') === 'register' ? 'register' : 'login';
$errors = [];      // field name => message
$name   = '';
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name  = post_text('name');
    $email = strtolower(post_text('email'));
    // Passwords are not trimmed: spaces are allowed in them.
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm  = is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '';

    // ----- Validation for both forms -----
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors['email'] = t('Enter a valid email address.');
    }

    if ($mode === 'register') {
        // ----- REGISTER -----
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors['name'] = t('Name must be 2 to 100 characters.');
        }
        // bcrypt only uses the first 72 bytes, so we do not accept more
        if (strlen($password) < 8 || strlen($password) > 72
            || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors['password'] = t('Password must be 8 to 72 characters with letters and numbers.');
        }
        if ($password !== $confirm) {
            $errors['confirm'] = t('The passwords do not match.');
        }

        if (!$errors) {
            try {
                // The role is not taken from the form: new accounts are always 'user'
                $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
                $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                log_in((int) $pdo->lastInsertId());
                set_flash('success', t('Your account has been created. Welcome!'));
                redirect('index.php');
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') {   // 23000 = UNIQUE email already exists
                    throw $ex;
                }
                $errors['email'] = t('This email is already registered.');
            }
        }
    } else {
        // ----- LOGIN -----
        if ($password === '') {
            $errors['password'] = t('Enter your password.');
        }

        if (!$errors) {
            if (is_locked($email)) {
                $errors['form'] = t('Too many failed attempts. Please wait 5 minutes and try again.');
            } else {
                $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = ?');
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                // If the email is unknown we still check a dummy hash, so the response
                // takes the same time and does not reveal which emails exist.
                $hash    = $user ? $user['password_hash'] : '$2y$10$D9SBfjF1bAxFRzF4h4KYsOZ06.cEIOV3FpL0e5VPooETP.kSIALym';
                $correct = password_verify($password, $hash);

                if ($user && $correct) {
                    clear_attempts($email);
                    log_in((int) $user['id']);
                    // Return to the page that asked for login (only inside our site)
                    $next = $_SESSION['after_login'] ?? '';
                    unset($_SESSION['after_login']);
                    if (str_starts_with($next, BASE_URL . '/')) {
                        redirect(substr($next, strlen(BASE_URL) + 1));
                    }
                    redirect('index.php');
                }
                record_failure($email);
                // Same message for a wrong email or a wrong password
                $errors['form'] = t('Incorrect email or password.');
            }
        }
    }
}

$pageTitle = $mode === 'register' ? t('Register') : t('Login');
require __DIR__ . '/includes/header.php';
?>
<div class="auth">
<div class="auth-side" aria-hidden="true">
    <span class="icon icon-hand"></span>
    <p><?= e(t('Learn to sign. Include everyone.')) ?></p>
</div>
<div class="form-card">
    <h1><?= e($pageTitle) ?></h1>

    <?php if (isset($_GET['loggedout']) && !$errors): ?>
    <div class="alert alert-success" role="status"><?= e(t('You have been logged out.')) ?></div>
    <?php endif; ?>
    <?php if (isset($errors['form'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('login.php' . ($mode === 'register' ? '?mode=register' : ''))) ?>" data-validate>
        <?= csrf_field() ?>

        <?php if ($mode === 'register'): ?>
        <label for="name"><?= e(t('Name')) ?></label>
        <input type="text" id="name" name="name" value="<?= e($name) ?>" required minlength="2" maxlength="100"
               data-message="<?= e(t('Name must be 2 to 100 characters.')) ?>"
               autocomplete="name" aria-describedby="name-error"<?= isset($errors['name']) ? ' aria-invalid="true"' : '' ?>>
        <?php field_error($errors, 'name'); ?>
        <?php endif; ?>

        <label for="email"><?= e(t('Email')) ?></label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required maxlength="150"
               data-message="<?= e(t('Enter a valid email address.')) ?>"
               autocomplete="email" aria-describedby="email-error"<?= isset($errors['email']) ? ' aria-invalid="true"' : '' ?>>
        <?php field_error($errors, 'email'); ?>

        <label for="password"><?= e(t('Password')) ?></label>
        <?php if ($mode === 'register'): ?>
        <p class="hint" id="password-hint"><?= e(t('At least 8 characters, with letters and numbers.')) ?></p>
        <input type="password" id="password" name="password" required maxlength="72"
               pattern="(?=.*[A-Za-z])(?=.*[0-9]).{8,72}"
               data-message="<?= e(t('Password must be 8 to 72 characters with letters and numbers.')) ?>"
               autocomplete="new-password" aria-describedby="password-hint password-error"<?= isset($errors['password']) ? ' aria-invalid="true"' : '' ?>>
        <?php else: ?>
        <input type="password" id="password" name="password" required
               autocomplete="current-password" aria-describedby="password-error"<?= isset($errors['password']) ? ' aria-invalid="true"' : '' ?>>
        <?php endif; ?>
        <?php field_error($errors, 'password'); ?>

        <?php if ($mode === 'register'): ?>
        <label for="confirm"><?= e(t('Confirm password')) ?></label>
        <input type="password" id="confirm" name="confirm" required data-match="password"
               autocomplete="new-password" aria-describedby="confirm-error"<?= isset($errors['confirm']) ? ' aria-invalid="true"' : '' ?>>
        <?php field_error($errors, 'confirm'); ?>
        <?php endif; ?>

        <button type="submit" class="button"><?= e($pageTitle) ?></button>
    </form>

    <?php if ($mode === 'register'): ?>
    <p><?= e(t('Already have an account?')) ?> <a href="<?= e(url('login.php')) ?>"><?= e(t('Login')) ?></a></p>
    <?php else: ?>
    <p><?= e(t('New here?')) ?> <a href="<?= e(url('login.php?mode=register')) ?>"><?= e(t('Create an account')) ?></a></p>
    <?php endif; ?>
</div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
