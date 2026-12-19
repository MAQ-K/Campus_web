<?php
// uploads.php: everything about uploaded files, in ONE place, used by course items (lecture slides...)
// and project materials. Same rules everywhere:
//  1. Only the file types in FILE_TYPES, up to FILE_MAX each.
//  2. Kept in storage/files/, OUTSIDE public/, under a random name WE choose. The browser cannot reach them
//     directly: a page like /item/file?id=5 checks your team first, then calls send_file().
//  3. send_file() decides how the browser treats the file. The type comes from OUR list, never from the file.

const FILE_MAX = 20 * 1024 * 1024;               // 20 MB per file (XAMPP allows 40 MB per form)

const FILE_TYPES = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'csv', 'md', 'sql', 'html', 'htm',
                    'zip', 'rar', '7z', 'png', 'jpg', 'jpeg', 'gif', 'webp'];

// These open in the browser tab; every other type (Word, PowerPoint, zip...) is downloaded.
const FILE_OPEN = [
    'pdf'  => 'application/pdf',
    'png'  => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp',
    'txt'  => 'text/plain; charset=utf-8', 'md' => 'text/plain; charset=utf-8',
    'csv'  => 'text/plain; charset=utf-8', 'sql' => 'text/plain; charset=utf-8',
    'html' => 'text/html; charset=utf-8', 'htm' => 'text/html; charset=utf-8',
];

// 1536000 -> "1.5 MB"
function file_size(int $bytes): string
{
    if ($bytes < 1024 * 1024) {
        return max(1, round($bytes / 1024)) . ' KB';
    }
    return round($bytes / 1024 / 1024, 1) . ' MB';
}

// "slides.PDF" -> "pdf"
function file_extension(string $name): string
{
    return strtolower(pathinfo($name, PATHINFO_EXTENSION));
}

// The files picked in a form's <input type="file" name="files[]" multiple>, as a simple list.
function picked_files(): array
{
    $files = [];
    foreach ((array) ($_FILES['files']['error'] ?? []) as $i => $fileError) {
        if ($fileError !== UPLOAD_ERR_NO_FILE) {
            $files[] = ['name' => (string) ($_FILES['files']['name'][$i] ?? ''), 'tmp_name' => (string) ($_FILES['files']['tmp_name'][$i] ?? ''),
                        'size' => (int) ($_FILES['files']['size'][$i] ?? 0), 'error' => (int) $fileError];
        }
    }
    return $files;
}

// What is wrong with one uploaded file, or null when it is fine.
function file_problem(array $file): ?string
{
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE || $file['size'] > FILE_MAX) {
        return $file['name'] . ' is bigger than ' . file_size(FILE_MAX) . '. For big things, put a link in the notes instead.';
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return $file['name'] . ' did not arrive. Try again.';
    }
    if (!in_array(file_extension($file['name']), FILE_TYPES, true)) {
        return $file['name'] . ': this type of file is not allowed.';
    }
    return null;
}

// The first problem among several files, or null. Check ALL of them before storing ANY.
function files_problem(array $files): ?string
{
    foreach ($files as $file) {
        if ($problem = file_problem($file)) {
            return $problem;
        }
    }
    return null;
}

// Moves one checked upload into storage/files/ under a new random name. Returns that name, or null if it failed.
function store_file(array $file): ?string
{
    $stored = bin2hex(random_bytes(16)) . '.' . file_extension($file['name']);
    if (!is_dir(ROOT . '/storage/files')) {
        mkdir(ROOT . '/storage/files', 0775, true);
    }
    return move_uploaded_file($file['tmp_name'], ROOT . '/storage/files/' . $stored) ? $stored : null;
}

// Deletes stored files from the disk. $sql selects their file_name column.
// (The database deletes its rows by itself with ON DELETE CASCADE, but it cannot touch the disk.)
function delete_stored_files(string $sql, array $values): void
{
    $query = db()->prepare($sql);
    $query->execute($values);
    foreach ($query->fetchAll(PDO::FETCH_COLUMN) as $fileName) {
        $path = ROOT . '/storage/files/' . basename((string) $fileName);
        if ($fileName && is_file($path)) {
            unlink($path);
        }
    }
}

// Sends a stored file to the browser. $title is the name people see (and the download name).
// Call it only AFTER checking that the file belongs to the visitor's team.
function send_file(string $fileName, string $title): void
{
    $path = ROOT . '/storage/files/' . basename($fileName);
    if (!is_file($path)) {
        not_found();
    }
    $extension = file_extension($path);
    $opens     = isset(FILE_OPEN[$extension]);
    if (file_extension($title) !== $extension) {
        $title .= '.' . $extension;                   // a renamed file still opens with the right program
    }

    if ($extension === 'html' || $extension === 'htm') {
        // An uploaded web page could contain a script. "sandbox" makes the browser treat it as coming from
        // nowhere: no scripts run, no forms send, and it cannot read anything of our site. Its own styles and
        // pictures still show. This header replaces the site's normal one for this answer only.
        header("Content-Security-Policy: sandbox; default-src 'none'; style-src 'unsafe-inline' https:; "
            . "img-src data: https:; font-src data: https:");
    }
    header('Content-Type: ' . ($opens ? FILE_OPEN[$extension] : 'application/octet-stream'));
    header('Content-Disposition: ' . ($opens ? 'inline' : 'attachment') . '; filename="'
        . preg_replace('/[^A-Za-z0-9._-]+/', '_', $title) . '"; filename*=UTF-8\'\'' . rawurlencode($title));
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, max-age=3600');
    readfile($path);
}

// "Too big for PHP": when a form is bigger than post_max_size, PHP throws ALL of it away (the CSRF token too),
// so $_POST is empty although something was sent. Pages with uploads check this first and say what happened.
function upload_too_big(): bool
{
    return empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}
