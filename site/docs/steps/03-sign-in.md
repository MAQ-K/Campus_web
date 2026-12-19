# Step 3: Sign in, sign out, invitations

Goal: only invited people get in, and every later page can ask "who is this?".

## Files
| File | Job |
| --- | --- |
| `app/auth.php` | `post()`, CSRF helpers, `current_user()`, `require_login()`, `sign_in()`, `account_error()` |
| `app/controllers/auth.php` | Login, logout, invite accept |
| `app/views/login.php`, `invite.php` | The two forms |
| `database/migrations/004` | `invitations` table |
| `database/create_owner.php` | Creates the first account (terminal) |
| `config/app.php` | New `site_url`, used in invitation links |

Changed: `layout.php` (name and Sign out), `home.php` (needs sign-in), `index.php` (5 routes), `theme.css` (form styles).

## Set up
Inside `site/`:
1. `C:\xampp\php\php.exe database\migrate.php`
2. `C:\xampp\php\php.exe database\create_owner.php`
3. Invite others from the Members page (Step 4).

## Security in this step
- Passwords stored with `password_hash`, checked with `password_verify`.
- CSRF token in every form, checked first in every POST.
- New session id on sign-in and sign-out.
- Invite token is random; only its SHA-256 hash is stored; works once, expires after 7 days.
- Same error for unknown email and wrong password.

## Known limits (for the polish step)
- No limit on repeated wrong passwords.

## Check it works (tested 2026-12-09)
Visitor opening `/` goes to `/login`; wrong password shows an error; a POST without the token gets 403;
an invite link creates a member and cannot be reused; sign out returns to `/login`.
