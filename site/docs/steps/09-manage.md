# Step 9: Manager dashboard

Goal: an overview for owner and admins. Members get 403.

## Files
| File | Job |
| --- | --- |
| `app/controllers/manage.php` | `manage_page()`, `note_create()`, `note_delete()` |
| `app/views/manage.php` | Three numbers, "needs you" lists, notes, team table |
| `database/migrations/010, 011` | `users.last_seen_at`, `manager_notes` |
| `app/auth.php` | Records "last seen" at most once every 5 minutes |
