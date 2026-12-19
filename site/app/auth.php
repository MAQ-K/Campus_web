<?php
// auth.php: everything about "who are you?" and protecting forms.

// post('email') reads one form field as text. A missing or strange value becomes ''.
function post(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

// ---- CSRF: proof that a form was sent from OUR page ------------------------
// Another website could make your browser send a form to us, with your session. It cannot read
// our pages, so it cannot know the secret token that we put inside every real form.

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// Every form that changes data prints csrf_field() inside it (see app/views/login.php).
function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

// Call this FIRST in every POST function.
function verify_csrf(): void
{
    if (!hash_equals(csrf_token(), post('_token'))) {
        http_response_code(403);
        exit('This form has expired. Go back, refresh the page and try again.');
    }
}

// ---- The signed-in user -----------------------------------------------------

// The session only stores the user's id. Name, role and workspace are read fresh from the
// database, so a removed or changed member is affected at once. Returns null for a visitor.
function current_user(): ?array
{
    static $user = false;                              // false = "not looked up yet"

    if ($user === false) {
        $user = null;
        if (isset($_SESSION['user_id'])) {
            $query = db()->prepare(
                'SELECT u.id, u.name, u.email, u.bio, u.avatar, m.role, m.workspace_id, w.name AS workspace_name
                 FROM users u
                 JOIN workspace_members m ON m.user_id = u.id
                 JOIN workspaces w        ON w.id = m.workspace_id
                 WHERE u.id = ?
                 LIMIT 1'
            );
            $query->execute([$_SESSION['user_id']]);
            $user = $query->fetch() ?: null;

            // Note when they were last here, at most once every 5 minutes.
            if ($user) {
                db()->prepare('UPDATE users SET last_seen_at = ? WHERE id = ? AND (last_seen_at IS NULL OR last_seen_at < ?)')
                    ->execute([date('Y-m-d H:i:s'), $user['id'], date('Y-m-d H:i:s', time() - 300)]);
            }
        }
    }
    return $user;
}

// Put this at the top of every page that needs a signed-in user.
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        redirect('/login');
    }
    return $user;
}

// ---- Roles ------------------------------------------------------------------
// The same functions decide whether a button is SHOWN and whether the server ACCEPTS the
// request, so the two can never disagree. Hiding a button alone protects nothing.

function is_manager(array $user): bool
{
    return in_array($user['role'], ['owner', 'admin'], true);
}

// Owner and admin may switch someone between member and admin, but not the owner or themselves.
// Only the owner may change another admin: admins cannot demote each other.
function can_change_role(array $me, array $target): bool
{
    return is_manager($me)
        && $target['role'] !== 'owner'
        && (int) $target['id'] !== (int) $me['id']
        && ($target['role'] !== 'admin' || $me['role'] === 'owner');
}

// Only the owner removes people, and never themselves.
function can_remove(array $me, array $target): bool
{
    return $me['role'] === 'owner' && $target['role'] !== 'owner' && (int) $target['id'] !== (int) $me['id'];
}

// A course item may be deleted by a manager, or by whoever added it.
function can_delete_item(array $me, array $item): bool
{
    return is_manager($me) || (int) $item['created_by'] === (int) $me['id'];
}

// Only the assigned person ticks a task: people report their own work.
function can_tick(array $me, array $task): bool
{
    return (int) $task['assignee_id'] === (int) $me['id'];
}

function forbidden(): never
{
    http_response_code(403);
    view('403', ['title' => 'Not allowed']);
    exit;
}

// require_role('owner', 'admin'): signed in AND one of these roles.
function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        forbidden();
    }
    return $user;
}

function sign_in(int $userId): void
{
    session_regenerate_id(true);          // a new session id, so an old stolen one is useless
    unset($_SESSION['csrf']);             // and a new form token
    $_SESSION['user_id'] = $userId;
}

// Returns an error message for a new account, or null when everything is fine.
function account_error(string $name, string $password): ?string
{
    if ($name === '' || mb_strlen($name) > 100) {
        return 'Enter your name (up to 100 characters).';
    }
    if (strlen($password) < 8 || strlen($password) > 72) {   // 72 is the most password_hash reads
        return 'The password must be 8 to 72 characters.';
    }
    return null;
}
