<?php
/*
 * upload.php - safe file uploads (used by admin/signs.php).
 *
 * Protection against uploading harmful files:
 *   1. whitelist of extensions       2. real content checked with finfo
 *   3. maximum size 5 MB             4. new random file name
 *   5. uploads/.htaccess blocks everything except media files
 */
const MAX_UPLOAD_BYTES = 5 * 1024 * 1024;   // 5 MB

// Allowed extension => allowed real file types (MIME types)
const MEDIA_TYPES = [
    'mp4'  => ['video/mp4', 'video/x-m4v'],
    'webm' => ['video/webm'],
    'gif'  => ['image/gif'],
    'jpg'  => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png'  => ['image/png'],
];

// Still images for Lite Mode cannot be videos or GIFs
const STILL_TYPES = [
    'jpg'  => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png'  => ['image/png'],
];

// Check an uploaded file. Returns its extension if it is safe, '' if no file
// was chosen, or '' with a message in $error if the file is not allowed.
function check_upload(string $field, array $allowed, ?string &$error): string
{
    $file = $_FILES[$field] ?? null;

    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    if (is_array($file['error'])) {          // somebody sent media[] instead of media
        $error = 'Upload only one file.';
        return '';
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['size'] > MAX_UPLOAD_BYTES) {
        $error = 'The file must be 5 MB or smaller.';
        return '';
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'The upload failed. Please try again.';
        return '';
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!isset($allowed[$extension])) {
        $error = 'Allowed file types: ' . implode(', ', array_keys($allowed)) . '.';
        return '';
    }

    // finfo reads the file's content, so renaming shell.php to shell.jpg does not work.
    // (We never trust $file['type'], because the browser sends it.)
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($mime, $allowed[$extension], true)) {
        $error = 'The content of this file does not match its type.';
        return '';
    }
    return $extension;
}

// Save a checked file with a random name. Returns its path, e.g. uploads/3f9a...mp4
function save_upload(string $field, string $extension): string
{
    $path = 'uploads/' . bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], __DIR__ . '/../' . $path)) {
        throw new RuntimeException('Could not save the uploaded file.');
    }
    return $path;
}

// Delete an old uploaded file. Files outside uploads/ (the placeholder) are kept.
function delete_upload(?string $path): void
{
    if ($path !== null && str_starts_with($path, 'uploads/')) {
        $file = __DIR__ . '/../uploads/' . basename($path);
        if (is_file($file)) {
            unlink($file);
        }
    }
}

// video, gif or image?
function media_type(string $extension): string
{
    if ($extension === 'mp4' || $extension === 'webm') {
        return 'video';
    }
    return $extension === 'gif' ? 'gif' : 'image';
}
