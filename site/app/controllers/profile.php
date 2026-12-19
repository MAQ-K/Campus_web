<?php
// Edit profile. This page NEVER takes a user id from the visitor: it always changes the
// signed-in person ($me['id']), so nobody can edit someone else's profile.

// The six ready-made pictures in public/assets/avatars/.
function built_in_avatars(): array
{
    return array_map('basename', glob(ROOT . '/public/assets/avatars/*.svg'));
}

function profile_page(): void
{
    $me = require_login();
    view('profile', ['title' => 'Edit profile', 'me' => $me, 'name' => $me['name'], 'bio' => $me['bio'], 'error' => null]);
}

function profile_save(): void
{
    // A file bigger than PHP's post_max_size makes PHP throw away the WHOLE form, token included.
    // Without this check the visitor would read "This form has expired", which is not the real reason.
    // Nothing is saved here, so it is safe to answer before checking the token.
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('The photo must be 2 MB or smaller.', 'error');
        redirect('/profile');
    }

    verify_csrf();
    $me     = require_login();
    $name   = trim(post('name'));
    $bio    = trim(str_replace("\r\n", "\n", post('bio')));   // a new line counts as 1 character
    $choice = post('avatar');
    $upload = $_FILES['photo'] ?? null;
    $hasUpload = $upload && $upload['error'] !== UPLOAD_ERR_NO_FILE;

    $error = null;
    if ($name === '' || mb_strlen($name) > 100) {
        $error = 'Enter your name (up to 100 characters).';
    } elseif (mb_strlen($bio) > 300) {
        $error = 'The bio can be up to 300 characters.';
    }

    // What the picture becomes. It stays as it is unless something else is chosen.
    $avatar = $me['avatar'];
    if ($choice === 'none') {
        $avatar = '';
    } elseif (in_array($choice, built_in_avatars(), true)) {  // only a file that really exists
        $avatar = $choice;
    }

    // An uploaded photo wins over the choice above. Check it BEFORE saving anything.
    $extension = null;
    if (!$error && $hasUpload) {
        [$extension, $error] = check_photo($upload);
    }

    if ($error) {
        view('profile', ['title' => 'Edit profile', 'me' => $me, 'name' => $name, 'bio' => $bio, 'error' => $error]);
        return;
    }

    if ($extension) {
        $avatar = bin2hex(random_bytes(16)) . '.' . $extension;    // our own name, never the visitor's
        if (!move_uploaded_file($upload['tmp_name'], ROOT . '/storage/avatars/' . $avatar)) {
            flash('The photo could not be saved.', 'error');
            redirect('/profile');
        }
    }

    db()->prepare('UPDATE users SET name = ?, bio = ?, avatar = ? WHERE id = ?')
        ->execute([$name, $bio, $avatar, $me['id']]);

    // The old uploaded photo is not needed any more.
    $old = ROOT . '/storage/avatars/' . $me['avatar'];
    if ($me['avatar'] !== '' && $me['avatar'] !== $avatar && is_file($old)) {
        unlink($old);
    }

    flash('Profile saved.');
    redirect('/profile');
}

// Returns [extension, null] for a good photo, or [null, error message].
function check_photo(array $upload): array
{
    if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 2 * 1024 * 1024) {
        return [null, 'The photo must be 2 MB or smaller.'];
    }
    // Look INSIDE the file. Its name and the type the browser claims can both be faked.
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $type  = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);

    if (!isset($types[$type]) || !getimagesize($upload['tmp_name'])) {
        return [null, 'Choose a JPG, PNG, WebP or GIF picture.'];
    }
    return [$types[$type], null];
}

// GET /avatar?u=5 sends a teammate's uploaded photo. Photos are outside public/, so this
// function is the only way to see them, and it checks who is asking.
function avatar_file(): void
{
    $me = require_login();

    $query = db()->prepare(
        'SELECT u.avatar FROM users u
         JOIN workspace_members m ON m.user_id = u.id
         WHERE u.id = ? AND m.workspace_id = ?'
    );
    $query->execute([(int) ($_GET['u'] ?? 0), $me['workspace_id']]);
    $avatar = (string) $query->fetchColumn();

    $path = ROOT . '/storage/avatars/' . $avatar;
    if ($avatar === '' || !is_file($path)) {
        not_found();
    }

    header('Content-Type: ' . (new finfo(FILEINFO_MIME_TYPE))->file($path));
    header('Cache-Control: private, max-age=86400');     // the browser may keep it for a day
    readfile($path);
}

// POST /profile/password: change your own password. You must type the CURRENT one first, so someone who
// finds your computer signed in cannot lock you out of your account.
function password_change(): void
{
    verify_csrf();
    $me = require_login();

    $query = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $query->execute([$me['id']]);
    $hash = (string) $query->fetchColumn();

    $new   = post('new_password');
    $error = null;
    if (!password_verify(post('current_password'), $hash)) {
        $error = 'Your current password is not right.';
    } elseif (strlen($new) < 8 || strlen($new) > 72) {          // the same rule as when the account was made
        $error = 'The new password must be 8 to 72 characters.';
    } elseif ($new !== post('repeat_password')) {
        $error = 'The two new passwords are not the same.';
    }

    if ($error) {
        view('profile', ['title' => 'Edit profile', 'me' => $me, 'name' => $me['name'], 'bio' => $me['bio'],
                         'error' => null, 'passwordError' => $error]);
        return;
    }

    db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
        ->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
    sign_in((int) $me['id']);                  // a new session id after a password change (like after signing in)

    flash('Password changed. Use the new one next time you sign in.');
    redirect('/profile');
}
