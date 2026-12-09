<?php
/*
 * functions.php - small helper functions used on every page.
 */

// Escape text before printing it in HTML. This prevents XSS.
function e($text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// Build a site link, e.g. url('login.php') gives /webdevproject/login.php
function url(string $path = ''): string
{
    return BASE_URL . '/' . $path;
}

// Link to a CSS/JS file. The ?v= number changes when the file is edited,
// so browsers never use an old cached copy.
function asset(string $path): string
{
    return url($path) . '?v=' . filemtime(__DIR__ . '/../' . $path);
}

// Go to another page and stop running this one.
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

// Read a form field safely: always returns a trimmed string.
// (An attacker could send an array such as email[]=x to cause errors.)
function post_text(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// Save a message to show once on the next page. $type is 'success' or 'error'.
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

// Print the validation message area for one form field.
// The input points to it with aria-describedby="<field>-error".
function field_error(array $errors, string $field): void
{
    echo '<p class="field-error" id="' . e($field) . '-error">' . e($errors[$field] ?? '') . '</p>';
}

// Show a full error page (for example 403 Forbidden) and stop.
function error_page(int $code, string $title, string $message): void
{
    http_response_code($code);
    $pageTitle = $title;
    require __DIR__ . '/header.php';
    echo '<div class="page-head"><h1>' . e($title) . '</h1><p>' . e($message) . '</p></div>';
    echo '<p><a class="button" href="' . e(url('index.php')) . '">' . e(t('Back to Home')) . '</a></p>';
    require __DIR__ . '/footer.php';
    exit;
}

// Text description of a sign, in the chosen language. Unfinished ones are marked [TO DO] in the database.
function sign_description(array $sign): string
{
    return str_starts_with($sign['description'], '[TO DO]')
        ? t('Description coming soon.')
        : local($sign, 'description');
}

// Print the YouTube video, uploaded video, GIF or image of a sign. $label is the alt text: the quiz
// passes its own, because the sign's word would give away the answer.
function sign_media(array $sign, ?string $label = null): void
{
    $isQuiz = $label !== null;
    $label = $label ?? t('How to sign: %s', $sign['word']);
    $media = url($sign['media_url']);
    $isYouTube = $sign['media_type'] === 'youtube';
    $still = sign_still($sign);   // also used for Lite Mode

    // The quiz never shows the YouTube player, because the player displays
    // the video's title, which is the answer. It shows moving pictures instead.
    if ($isYouTube && $isQuiz) {
        flipbook($sign, $label);
        return;
    }
    if ($sign['media_type'] === 'image') {
        echo '<img src="' . e($still) . '" alt="' . e($label) . '" width="640" height="480" loading="lazy">';
        return;
    }

    // .full-media is hidden in Lite Mode; .lite-media is shown only in Lite Mode
    echo '<div class="full-media">';
    $slowReplay = '<p class="media-buttons">'
        . '<button type="button" class="button button-small" data-action="slow" aria-pressed="false">' . e(t('Slow motion (0.5x)')) . '</button> '
        . '<button type="button" class="button button-small" data-action="replay">' . e(t('Replay')) . '</button></p>';

    if ($isYouTube) {
        // Only a small thumbnail is loaded at first. main.js replaces it with the YouTube
        // player when clicked, which saves data. Without JavaScript it is a normal link.
        $id = rawurlencode($sign['media_url']);
        echo '<div class="youtube" data-youtube="' . e($id) . '" data-title="' . e($label) . '">'
           . '<a class="youtube-play" href="https://www.youtube.com/watch?v=' . e($id) . '">'
           . '<img src="' . e($still) . '" alt="" width="480" height="270" loading="lazy">'
           . '<span>&#9654; ' . e(t('Play video')) . '<span class="visually-hidden">: ' . e($label) . '</span></span></a></div>';
        echo $slowReplay;
    } elseif ($sign['media_type'] === 'video') {
        // preload="none": nothing is downloaded until the user presses play
        echo '<video src="' . e($media) . '" poster="' . e($still) . '" aria-label="' . e($label) . '"'
           . ' width="640" height="480" controls muted playsinline preload="none"></video>';
        echo $slowReplay;
    } else {

        // Browsers cannot slow down a GIF, so it only has Replay
        echo '<img src="' . e($media) . '" alt="' . e($label) . '" width="640" height="480" loading="lazy">';
        echo '<p class="media-buttons"><button type="button" class="button button-small" data-action="replay">' . e(t('Replay')) . '</button></p>';
    }
    echo '</div>';
    if ($isYouTube) {
        flipbook($sign, $label, 'lite-media');
    } else {
        echo '<img class="lite-media" src="' . e($still) . '" alt="' . e($label) . '" width="640" height="480" loading="lazy">';
    }
}

// Print a "flipbook" of a YouTube sign: small pictures that loop like a GIF.
// It starts as one picture; main.js makes it move.
function flipbook(array $sign, string $label, string $class = ''): void
{
    // Screenshots of the whole sign, if we have them: assets/media/frames/<video id>.webp
    // New signs do not have any, so main.js uses three pictures from YouTube instead.
    $strip = 'assets/media/frames/' . basename($sign['media_url']) . '.webp';
    $strip = is_file(__DIR__ . '/../' . $strip) ? url($strip) : '';

    echo '<div class="flipbook ' . e($class) . '" data-video="' . e(rawurlencode($sign['media_url'])) . '" data-strip="' . e($strip) . '">'
       . '<img src="' . e(sign_still($sign)) . '" alt="' . e($label) . '" width="640" height="480" loading="lazy">'
       . '<p class="flip-buttons"><button type="button" class="flip-button" data-flip="play"><span>' . e(t('Play')) . '</span><span class="visually-hidden">: ' . e($label) . '</span></button>';
    // Not in the quiz: the YouTube player shows the answer in its title
    if ($class === 'lite-media') {
        echo ' <button type="button" class="flip-button" data-flip="video">' . e(t('Watch video')) . '<span class="visually-hidden">: ' . e($label) . '</span></button>';
    }
    echo '</p></div>';
}

// Readable name for a sign request status.
function status_label(string $status): string
{
    $labels = ['new' => t('New'), 'in_progress' => t('In Progress'), 'resolved' => t('Resolved')];
    return $labels[$status] ?? $status;
}

// Read a whole number from the URL, e.g. ?edit=3. Returns 0 if it is missing or invalid.
function get_int(string $key): int
{
    return (int) filter_input(INPUT_GET, $key, FILTER_VALIDATE_INT);
}

// Address of the still image of a sign.
function sign_still(array $sign): string
{
    if ($sign['media_type'] === 'image') {
        return url($sign['media_url']);
    }
    if ($sign['media_type'] === 'youtube' && !$sign['still_url']) {
        // For YouTube, media_url holds the video id. YouTube provides a thumbnail for it.
        return 'https://i.ytimg.com/vi/' . rawurlencode($sign['media_url']) . '/hqdefault.jpg';
    }
    return url($sign['still_url'] ?: 'assets/media/placeholder.jpg');
}

// Print the photo at the top of a card. It is decoration, so alt is empty.
// If there is no photo yet, a hand icon is shown.
function card_cover(?string $image): void
{
    if ($image === null || str_contains($image, 'placeholder')) {
        echo '<div class="cover"><span class="icon icon-hand" aria-hidden="true"></span></div>';
    } else {
        echo '<div class="cover"><img src="' . e($image) . '" alt="" width="480" height="270" loading="lazy"></div>';
    }
}

// The photo for each category: its first sign that has media.
// Returns [category id => image address].
function category_covers(): array
{
    global $pdo;
    $signs = $pdo->query(
        'SELECT s.*
         FROM signs s
         JOIN (SELECT MIN(id) AS first_id FROM signs
               WHERE media_url NOT LIKE "%placeholder%"
               GROUP BY category_id) f ON f.first_id = s.id'
    )->fetchAll();

    $covers = [];
    foreach ($signs as $sign) {
        $covers[$sign['category_id']] = sign_still($sign);
    }
    return $covers;
}

// Print a circle that shows a percentage. Hidden from screen readers,
// because the same number is always written beside it.
function percent_ring(int $percent): void
{
    echo '<svg class="ring" viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="52"/>';
    if ($percent > 0) {
        // pathLength="100" means: treat the circle as 100 units long
        echo '<circle class="ring-value" cx="60" cy="60" r="52" pathLength="100"'
           . ' stroke-dasharray="' . $percent . ' 100" transform="rotate(-90 60 60)"/>';
    }
    echo '<text x="60" y="60">' . $percent . '%</text></svg>';
}
