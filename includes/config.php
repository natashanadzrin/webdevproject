<?php
/*
 * config.php - settings and database connection.
 * Included first by every page. This is the ONLY file with DB credentials.
 */

// ---------- Site settings ----------
define('SITE_NAME', 'IsyaratKu');
define('BASE_URL', '/webdevproject');   // folder name inside htdocs
define('DEV_MODE', true);               // true = show errors, false = hide them (production)

// ---------- Database settings (XAMPP defaults) ----------
define('DB_HOST', 'localhost');
define('DB_NAME', 'isyaratku');
define('DB_USER', 'root');
define('DB_PASS', '');

// ---------- Error handling ----------
// Errors are always logged, but only displayed to the visitor in DEV_MODE.
error_reporting(E_ALL);
ini_set('display_errors', DEV_MODE ? '1' : '0');
ini_set('log_errors', '1');

date_default_timezone_set('Asia/Kuala_Lumpur');

// ---------- Database connection (PDO) ----------
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            // Throw an exception when a query fails
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Return rows as arrays, e.g. $row['word']
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Use real prepared statements: SQL and user data are sent separately
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    // Keep MySQL's clock the same as PHP's (Malaysia, UTC+8)
    $pdo->exec("SET time_zone = '+08:00'");
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    // Visitors never see the real error, because it can reveal server details.
    exit(DEV_MODE
        ? 'Database error: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')
        : 'Sorry, the site is temporarily unavailable.');
}
