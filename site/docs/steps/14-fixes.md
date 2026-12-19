# Step 14: Fixes after the code review (2026-12-17)

Everything was made ready before the UI redesign. Tests: 55 passed, 0 failed (5 new).

- **Forged assignee** (`tasks.php`, `task_input`): a value like `5abc` was checked as 5 but saved as `5abc`,
  which the database refused (error page). Now it is turned into the number first, so what we check is what we save.
- **Deadlines of paused projects** (`home.php`, `upcoming`): tasks of projects that are Done or On hold no longer
  show as deadlines on Home and Manage. "My tasks" still lists them: they are still yours.
- **Admins cannot demote each other** (`auth.php`, `can_change_role`): only the owner changes another admin.
  The Members page uses the same function, so the button hides by itself.
- **Sign-in limit** (`controllers/auth.php`): a second limit, 20 wrong passwords from one computer for any emails in
  15 minutes (stops one password tried on many people). Old rows are now deleted after every wrong try,
  not only after a success. We still never block an email from every computer (anyone could lock a teammate out).
- **Too-big photo** (`profile.php`): a file over PHP's `post_max_size` (40 MB on XAMPP) empties the whole form,
  so the visitor saw "This form has expired". Now they see "The photo must be 2 MB or smaller." Checked by hand.
- **Same course code at the same moment** (`courses.php`): the database's UNIQUE rule (error 1062) is now shown as
  the normal form error instead of the error page.
- Emptied `storage/logs/php-error.log` (only old errors from 9 Dec, while building).

## Known limits (unchanged)
- No resizing of photos (GD is off); no "forgot password".
