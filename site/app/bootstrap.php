<?php
// bootstrap.php runs at the start of EVERY request. It prepares the app:
// settings, error handling, the session, and the small helper functions every page uses.

define('ROOT', dirname(__DIR__));                      // the project folder (…/site)

// 1. Settings --------------------------------------------------------------
$env    = is_file(ROOT . '/.env') ? parse_ini_file(ROOT . '/.env') : [];   // secrets (DB password...)
$config = require ROOT . '/config/app.php';                                // names and options
date_default_timezone_set($config['timezone']);

function config(string $key)  { global $config; return $config[$key] ?? null; }
function env_value(string $key, $default = null) { global $env; return $env[$key] ?? $default; }

// 2. Errors: shown while developing, hidden (but logged) on a real server --
$debug = filter_var(env_value('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', ROOT . '/storage/logs/php-error.log');
error_reporting(E_ALL);

// 3. BASE = the folder the site lives in, e.g. "/campus-web/site" on XAMPP, "" on a real domain.
//    Every link goes through url() so the site works in both places.
define('BASE', rtrim(str_replace('/public', '', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/\\'));

// If something breaks on a real server, show a calm page instead of a blank screen. The details
// go to storage/logs. While developing (APP_DEBUG = true) PHP shows the full error instead.
if (!$debug && PHP_SAPI !== 'cli') {
    set_exception_handler(function (Throwable $error) {
        error_log((string) $error);
        http_response_code(500);
        echo '<!doctype html><meta charset="utf-8"><title>Something went wrong</title>'
            . '<h1>Something went wrong</h1><p>Please try again. <a href="' . htmlspecialchars(BASE . '/') . '">Home</a></p>';
    });
}

// 4. Security headers (the browser enforces these) and the session ---------
if (PHP_SAPI !== 'cli') {
    header('X-Frame-Options: DENY');              // nobody can put our pages inside their <iframe>
    header('X-Content-Type-Options: nosniff');    // the browser must trust the file type we send
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
        . "font-src https://fonts.gstatic.com; img-src 'self' data:; script-src 'self'; frame-ancestors 'none'");
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['path' => BASE . '/', 'httponly' => true, 'samesite' => 'Lax',
                               'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();                              // gives us $_SESSION (who is signed in, flash messages)
}

// 5. Helpers ----------------------------------------------------------------
require ROOT . '/app/auth.php';                   // sign-in and form protection
require ROOT . '/app/uploads.php';                // uploaded files: allowed types, storage, sending

// e() = escape. EVERY value printed in a page goes through it, so a name like <script>
// shows as text instead of running as code (this stops XSS attacks).
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Like e(), but web addresses in the text become links you can click (for notes, descriptions, comments).
// SAFE ORDER: first e() makes the WHOLE text harmless, THEN we look for "http://" or "https://" in it.
// So nothing a user types can become HTML; we only add <a> tags around addresses we found ourselves.
// The link opens in a new tab; rel="noopener noreferrer" stops that tab from controlling ours.
function linked($text): string
{
    // An address stops at a space, or at a quote or < > (which e() has already turned into &quot; &#039; &lt; &gt;).
    return preg_replace_callback('~https?://(?:(?!&quot;|&#039;|&lt;|&gt;)[^\s<>"\'])+~i', function (array $match): string {
        $address = $match[0];
        $after   = '';
        // "see https://x.com." : the full stop ends the sentence, it is not part of the address.
        while ($address !== '' && strpos('.,;:!?)', substr($address, -1)) !== false) {
            $after   = substr($address, -1) . $after;
            $address = substr($address, 0, -1);
        }
        return '<a class="text-link" href="' . $address . '" target="_blank" rel="noopener noreferrer">'
            . $address . '</a>' . $after;
    }, e($text));
}

// url('/courses') -> '/campus-web/site/courses'
function url(string $path = '/'): string
{
    return BASE . $path;
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

// Renders app/views/<name>.php and puts it inside app/views/layout.php.
function view(string $name, array $data = []): void
{
    $content = render($name, $data);
    echo render('layout', ['content' => $content] + $data);
}

// Runs one template file and RETURNS its HTML as text (instead of printing it).
// Its own variables have long names on purpose: a page may pass 'name', and EXTR_SKIP would
// silently ignore it if this function already had a $name.
function render(string $viewName, array $viewData = []): string
{
    extract($viewData, EXTR_SKIP);                // turns ['title' => 'Home'] into the variable $title
    ob_start();                                   // start catching output
    require ROOT . "/app/views/$viewName.php";
    return ob_get_clean();                        // stop catching, give back what was printed
}

// db() gives the connection to the database (PDO). It connects the FIRST time it is called and
// then hands back the same connection, so one page never opens two. Login details come from .env.
function db(): PDO
{
    static $pdo = null;                           // "static" = the value is kept between calls

    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . env_value('DB_HOST', '127.0.0.1')
                . ';dbname=' . env_value('DB_NAME', 'campus_web') . ';charset=utf8mb4',
            env_value('DB_USER', 'root'),
            env_value('DB_PASS', ''),
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // a wrong query stops with an error
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // rows come as ['name' => ...]
                PDO::ATTR_EMULATE_PREPARES   => false,                    // the database itself fills in the ?
            ]
        );
    }
    return $pdo;
}

// "Sara Adel" -> "SA", "Sara" -> "SA": the letters shown when a person has no picture.
function initials(string $name): string
{
    $words = preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [''];
    $text  = count($words) > 1 ? mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1) : mb_substr($words[0], 0, 2);
    return mb_strtoupper($text);
}

// The round picture of a person: a built-in avatar, their photo, or their initials.
// $person needs 'id', 'name' and 'avatar'. $size adds a design-system size: 'cp-avatar-sm' or 'cp-avatar-xs'.
function avatar(array $person, string $size = ''): string
{
    $class = trim('cp-avatar ' . $size);
    if ($person['avatar'] === '') {
        return '<span class="' . $class . '" aria-hidden="true">' . e(initials($person['name'])) . '</span>';
    }
    $src = str_ends_with($person['avatar'], '.svg')
        ? url('/assets/avatars/' . $person['avatar'])                       // built-in
        : url('/avatar?u=' . $person['id'] . '&v=' . $person['avatar']);    // uploaded; v= avoids a stale copy
    return '<img class="' . $class . '" src="' . e($src) . '" alt="">';
}

// Icons: small line drawings (SVG) from the Campus design system. icon('clock') prints one.
// They take the colour of the text around them, and screen readers skip them (aria-hidden):
// the words next to an icon always say the same thing.
const ICONS = [
    'search'   => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
    'folder'   => '<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/>',
    'book'     => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
    'calendar' => '<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>',
    'arrow'    => '<path d="M7 7h10v10"/><path d="M7 17 17 7"/>',
    'clock'    => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
    'alert'    => '<circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/>',
    'check'    => '<path d="M20 6 9 17l-5-5"/>',
    'users'    => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    'left'     => '<path d="m15 18-6-6 6-6"/>',
    'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
    'plus'     => '<path d="M5 12h14"/><path d="M12 5v14"/>',
    'pencil'   => '<path d="M21.17 6.81a1 1 0 0 0-3.99-3.99L3.84 16.17a2 2 0 0 0-.5.83l-1.32 4.35a.5.5 0 0 0 .62.62l4.35-1.32a2 2 0 0 0 .83-.5z"/>',
    'trash'    => '<path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
    'file'     => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/>',
    'note'     => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
    'layers'   => '<path d="M12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/>',
    'circle'   => '<circle cx="12" cy="12" r="10"/>',
    'circle-check' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
    'copy'     => '<rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>',
    // Used by the Project page (Step 16).
    'right'    => '<path d="m9 18 6-6-6-6"/>',
    'up'       => '<path d="m18 15-6-6-6 6"/>',
    'down'     => '<path d="m6 9 6 6 6-6"/>',
    'archive'  => '<rect width="20" height="5" x="2" y="3" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/>',
    'link'     => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
    'checklist' => '<path d="m3 17 2 2 4-4"/><path d="m3 7 2 2 4-4"/><path d="M13 6h8"/><path d="M13 12h8"/><path d="M13 18h8"/>',
    'bulb'     => '<path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/>',
    'info'     => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
    'map'      => '<path d="M14.1 6.3 9.9 4.2a2 2 0 0 0-1.8 0L3.6 6.5A1 1 0 0 0 3 7.4v12.1a1 1 0 0 0 1.4.9l4.7-2.3a2 2 0 0 1 1.8 0l4.2 2.1a2 2 0 0 0 1.8 0l4.5-2.3a1 1 0 0 0 .6-.9V5.9a1 1 0 0 0-1.4-.9l-4.7 2.3a2 2 0 0 1-1.8 0Z"/><path d="M15 5.8v15"/><path d="M9 3.2v15"/>',
    'gantt'    => '<path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M7 7h8"/><path d="M11 12h7"/><path d="M9 17h6"/>',
];

function icon(string $name): string
{
    return '<svg class="cp-icon" viewBox="0 0 24 24" aria-hidden="true">' . ICONS[$name] . '</svg>';
}

// A deadline as text with its icon: "Due Mon 3 Dec, 14:00", or red "Overdue · Mon 3 Dec, 14:00"
// with the alert icon (colour is never the only sign). $done = a finished task is never overdue.
function due_label(string $dueAt, bool $done = false): string
{
    $late = !$done && strtotime($dueAt) < time();
    $text = ($late ? 'Overdue · ' : 'Due ') . date('D j M, H:i', strtotime($dueAt));
    return '<span class="due' . ($late ? ' is-overdue' : '') . '">' . icon($late ? 'alert' : 'clock') . e($text) . '</span>';
}

// A one-time message: saved now, shown on the next page (after a redirect).
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// A date is good only if reading it and writing it again gives the same text ("31 February" fails).
function valid_date(string $value, string $format): bool
{
    $date = DateTime::createFromFormat($format, $value);
    return $date !== false && $date->format($format) === $value;
}

// One tab of the top menu; the open page is marked for the eye (a red dash) and for screen readers.
// One menu tab. It is marked (aria-current) when you are on its page or one of its inner pages.
function nav_link(string $path, string $label): string
{
    // The pages that belong to each menu tab, so the tab stays marked on its inner pages too
    // (a task page is "inside" Projects, an item edit page is "inside" Courses).
    $sections = [
        '/projects' => ['/projects', '/project', '/task', '/phase', '/material'],
        '/courses'  => ['/courses', '/course', '/item'],
        '/members'  => ['/members'],
        '/manage'   => ['/manage'],
    ];
    $open = false;
    foreach ($sections[$path] ?? [$path] as $start) {
        // "/task" matches /task and /task/edit, but not /tasks-something-else.
        if (defined('PATH') && (PATH === $start || str_starts_with(PATH, $start . '/'))) {
            $open = true;
        }
    }
    $current = $open ? ' aria-current="page"' : '';
    return '<li><a class="cp-tab" href="' . e(url($path)) . '"' . $current . '>' . e($label) . '</a></li>';
}

function not_found(): never
{
    http_response_code(404);
    view('404', ['title' => 'Page not found']);
    exit;
}
