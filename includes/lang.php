<?php
/*
 * lang.php - English / Bahasa Melayu.
 *
 * Text in the pages is written in English and passed through t(), for example
 * t('Lessons'). In Malay, t() looks the English text up in lang_ms.php and
 * returns the translation. Text that is not in the list stays in English,
 * so a missing translation never breaks a page.
 *
 * The EN | BM buttons in the header link to the same page with ?lang=ms or
 * ?lang=en. The choice is saved in a cookie for a year.
 */

const LANGUAGES  = ['en' => 'English', 'ms' => 'Bahasa Melayu'];
const LANG_COOKIE = 'isyaratku_lang';

// ---------- A language button was pressed ----------
$chosen = $_GET['lang'] ?? null;
if (is_string($chosen) && isset(LANGUAGES[$chosen])) {
    setcookie(LANG_COOKIE, $chosen, [
        'expires'  => time() + 365 * 24 * 60 * 60,
        'path'     => BASE_URL . '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,      // only PHP needs it; JavaScript reads <html lang>
        'samesite' => 'Lax',
    ]);
    // Reload the same page without ?lang=, so the address stays clean.
    // (This only changes a display setting, never data, so a link is safe here.)
    $query = $_GET;
    unset($query['lang']);
    header('Location: ' . $_SERVER['SCRIPT_NAME'] . ($query ? '?' . http_build_query($query) : ''));
    exit;
}

// ---------- The language of this page ----------
$saved = $_COOKIE[LANG_COOKIE] ?? 'en';
define('LANG', is_string($saved) && isset(LANGUAGES[$saved]) ? $saved : 'en');

// English text => Malay text
$translations = LANG === 'ms' ? require __DIR__ . '/lang_ms.php' : [];

// Translate a piece of text. Extra values replace %s and %d, like sprintf:
//   t('Your score: %d out of %d', 4, 5)
function t(string $text, string|int ...$values): string
{
    global $translations;
    $text = $translations[$text] ?? $text;
    return $values ? vsprintf($text, $values) : $text;
}

// Like t(), but for text with HTML inside it, such as a link. The text is escaped,
// then the HTML pieces (which must already be safe) are put in place of %s.
//   t_html('%s to save your scores.', '<a href="login.php">' . e(t('Log in')) . '</a>')
function t_html(string $text, string ...$html): string
{
    return vsprintf(e(t($text)), $html);
}

// Text from the database in the chosen language. The Malay text is in a second
// column ending in _ms (e.g. name_ms). If it is empty, the English text is used.
function local(array $row, string $column): string
{
    if (LANG === 'ms' && !empty($row[$column . '_ms'])) {
        return $row[$column . '_ms'];
    }
    return (string) $row[$column];
}

// A date such as "7 Dec 2026" or "7 Dis 2026", optionally with the time.
function local_date(string $datetime, bool $withTime = false): string
{
    $time = strtotime($datetime);
    if (LANG === 'ms') {
        $months = ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
        return date('j ', $time) . $months[date('n', $time) - 1] . date(' Y', $time)
             . ($withTime ? date(', H:i', $time) : '');
    }
    return date($withTime ? 'j M Y, g:i a' : 'j M Y', $time);
}

// Address of this page in another language, keeping the rest of the address
function lang_url(string $code): string
{
    return $_SERVER['SCRIPT_NAME'] . '?' . http_build_query(array_merge($_GET, ['lang' => $code]));
}
