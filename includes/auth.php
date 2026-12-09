<?php
/*
 * auth.php - sessions, CSRF protection, login and access control.
 * Every page starts with: require __DIR__ . '/includes/auth.php';
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/lang.php';          // English / Bahasa Melayu

const MAX_ATTEMPTS = 5;      // failed logins allowed per email
const LOCK_SECONDS = 300;    // lock time: 5 minutes

// ---------- Security headers ----------
header('X-Content-Type-Options: nosniff');          // browser must not guess file types
header('X-Frame-Options: SAMEORIGIN');              // other sites cannot put us in a frame
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' https://i.ytimg.com; frame-src https://www.youtube-nocookie.com; form-action 'self'; base-uri 'self'; object-src 'none'");

// ---------- Session ----------
ini_set('session.use_strict_mode', '1');            // reject session IDs we did not create
ini_set('session.use_only_cookies', '1');           // never put the session ID in the URL
session_name('ISYARATKU_SESSION');
session_set_cookie_params([
    'lifetime' => 0,                                // until the browser closes
    'path'     => BASE_URL . '/',                   // not shared with other htdocs projects
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,                             // JavaScript cannot read the cookie
    'samesite' => 'Lax',                            // not sent with POSTs from other sites
]);
session_start();

// ---------- CSRF protection ----------
// Each session has a secret token that other websites cannot read.
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Put this inside every form that changes data.
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

// Call this before processing any POST request.
function csrf_check(): void
{
    // hash_equals() compares in constant time, so the token cannot be guessed by timing
    if (!hash_equals(csrf_token(), post_text('csrf_token'))) {
        error_page(403, t('Request blocked'), t('The security token is missing or has expired. Please reload the form and try again.'));
    }
}

// ---------- Who is logged in? ----------
// Returns the user's row, or null for a guest. Reading it from the database
// on each page means a changed role or deleted account takes effect immediately.
function current_user(): ?array
{
    global $pdo;
    static $cache = [];                // avoids repeating the query on the same page
    $id = $_SESSION['user_id'] ?? null;
    if ($id === null) {
        return null;
    }
    if (!array_key_exists($id, $cache)) {
        $stmt = $pdo->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $cache[$id] = $stmt->fetch() ?: null;
    }
    return $cache[$id];
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && $user['role'] === 'admin';
}

// Put at the top of pages for members only.
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        // Remember the page so we can return to it after login.
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $_SESSION['after_login'] = $_SERVER['SCRIPT_NAME']
                . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING']);
        }
        set_flash('error', t('Please log in to continue.'));
        redirect('login.php');
    }
    return $user;
}

// Put at the top of EVERY admin page.
function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        error_page(403, t('Access denied'), t('This page is for administrators only.'));
    }
    return $user;
}

// ---------- Login and logout ----------
function log_in(int $userId): void
{
    session_regenerate_id(true);       // new session ID: prevents session fixation
    unset($_SESSION['csrf_token']);    // new CSRF token for the new session
    $_SESSION['user_id'] = $userId;
}

function log_out(): void
{
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', [    // delete the cookie by making it expire in the past
        'expires'  => time() - 3600,
        'path'     => $p['path'],
        'secure'   => $p['secure'],
        'httponly' => $p['httponly'],
        'samesite' => $p['samesite'],
    ]);
    session_destroy();
}

// ---------- Login rate limiting ----------
// 5 failures lock the email until 5 minutes after the last failure.
function is_locked(string $email): bool
{
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS failures,
                TIMESTAMPDIFF(SECOND, MAX(attempted_at), NOW()) AS seconds_ago
         FROM login_attempts WHERE email = ?'
    );
    $stmt->execute([$email]);
    $row = $stmt->fetch();

    if ($row['failures'] > 0 && $row['seconds_ago'] >= LOCK_SECONDS) {
        clear_attempts($email);        // the wait is over: start counting again
        return false;
    }
    return $row['failures'] >= MAX_ATTEMPTS;
}

function record_failure(string $email): void
{
    global $pdo;
    $stmt = $pdo->prepare('INSERT INTO login_attempts (email, ip) VALUES (?, ?)');
    $stmt->execute([$email, $_SERVER['REMOTE_ADDR']]);
}

function clear_attempts(string $email): void
{
    global $pdo;
    $stmt = $pdo->prepare('DELETE FROM login_attempts WHERE email = ?');
    $stmt->execute([$email]);
}
