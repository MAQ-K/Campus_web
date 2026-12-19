<?php
// Sign in, sign out, and accepting an invitation.

function login_page(): void
{
    if (current_user()) {
        redirect('/');
    }
    view('login', ['title' => 'Sign in', 'email' => '', 'error' => null]);
}

function login_submit(): void
{
    verify_csrf();
    $email = mb_substr(trim(post('email')), 0, 190);
    $ip    = $_SERVER['REMOTE_ADDR'] ?? '';

    // Slow down guessing. Two limits, both over the last 15 minutes:
    //  - 5 wrong passwords for this email from this computer (someone guessing one person's password);
    //  - 20 wrong passwords from this computer for ANY emails (someone trying one password on many people).
    // We never block an email from every computer: then anyone could lock a teammate out on purpose.
    $since = date('Y-m-d H:i:s', time() - 15 * 60);
    $query = db()->prepare(
        'SELECT COALESCE(SUM(email = ?), 0) AS this_email, COUNT(*) AS all_emails
         FROM login_attempts WHERE ip = ? AND attempted_at > ?'
    );
    $query->execute([$email, $ip, $since]);
    $tries = $query->fetch();
    if ($tries['this_email'] >= 5 || $tries['all_emails'] >= 20) {
        view('login', ['title' => 'Sign in', 'email' => $email,
                       'error' => 'Too many attempts. Wait 15 minutes and try again.']);
        return;
    }

    // The JOIN means a removed member (no membership) cannot sign in.
    $query = db()->prepare(
        'SELECT u.id, u.password_hash FROM users u
         JOIN workspace_members m ON m.user_id = u.id
         WHERE u.email = ?'
    );
    $query->execute([$email]);
    $user = $query->fetch();

    if (!$user || !password_verify(post('password'), $user['password_hash'])) {
        db()->prepare('INSERT INTO login_attempts (email, ip, attempted_at) VALUES (?, ?, ?)')
            ->execute([$email, $ip, date('Y-m-d H:i:s')]);
        // Rows older than a day are no use any more: delete them, so the table cannot grow forever.
        db()->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')
            ->execute([date('Y-m-d H:i:s', time() - 86400)]);
        // One message for both cases, so nobody can find out which emails have accounts.
        view('login', ['title' => 'Sign in', 'email' => $email, 'error' => 'Wrong email or password.']);
        return;
    }

    // Success: forget the wrong tries for this email from this computer.
    db()->prepare('DELETE FROM login_attempts WHERE email = ? AND ip = ?')
        ->execute([$email, $ip]);

    sign_in((int) $user['id']);
    redirect('/');
}

function logout(): void
{
    verify_csrf();
    $_SESSION = [];                        // forget everything about this visitor
    session_regenerate_id(true);
    redirect('/login');
}

// Finds an invitation that is still usable: right token, not used, not expired.
function find_invitation(string $token): ?array
{
    $query = db()->prepare(
        'SELECT i.id, i.email, i.role, i.workspace_id, w.name AS workspace_name
         FROM invitations i
         JOIN workspaces w ON w.id = i.workspace_id
         WHERE i.token_hash = ? AND i.accepted_at IS NULL AND i.expires_at > ?'
    );
    $query->execute([hash('sha256', $token), date('Y-m-d H:i:s')]);   // we stored only the hash
    return $query->fetch() ?: null;
}

function invite_page(): void
{
    $token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
    view('invite', ['title' => 'Join', 'token' => $token, 'invite' => find_invitation($token),
                    'name' => '', 'error' => null]);
}

function invite_submit(): void
{
    verify_csrf();
    $token  = post('token');
    $invite = find_invitation($token);
    $name   = trim(post('name'));
    $error  = null;
    $existing = false;

    if ($invite) {
        $error = account_error($name, post('password'));

        // An account may already exist: someone who was removed from the team earlier.
        $query = db()->prepare(
            'SELECT u.id, m.workspace_id FROM users u
             LEFT JOIN workspace_members m ON m.user_id = u.id
             WHERE u.email = ?'
        );
        $query->execute([$invite['email']]);
        $existing = $query->fetch();
        if ($existing && $existing['workspace_id']) {
            $error = 'This email already has an account. Please sign in.';
        }
    }

    if (!$invite || $error) {
        view('invite', ['title' => 'Join', 'token' => $token, 'invite' => $invite,
                        'name' => $name, 'error' => $error]);
        return;
    }

    // A transaction: all three changes happen together, or none of them.
    db()->beginTransaction();

    $hash = password_hash(post('password'), PASSWORD_DEFAULT);
    if ($existing) {                                  // coming back: same account, new password
        db()->prepare('UPDATE users SET name = ?, password_hash = ? WHERE id = ?')
            ->execute([$name, $hash, $existing['id']]);
        $userId = (int) $existing['id'];
    } else {
        db()->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)')
            ->execute([$name, $invite['email'], $hash]);
        $userId = (int) db()->lastInsertId();
    }

    db()->prepare('INSERT INTO workspace_members (workspace_id, user_id, role) VALUES (?, ?, ?)')
        ->execute([$invite['workspace_id'], $userId, $invite['role']]);

    db()->prepare('UPDATE invitations SET accepted_at = ? WHERE id = ?')   // a link works only once
        ->execute([date('Y-m-d H:i:s'), $invite['id']]);

    db()->commit();

    sign_in($userId);
    redirect('/');
}
