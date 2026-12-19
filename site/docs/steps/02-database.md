# Step 2: Database

Goal: connect PHP to MySQL and create the first tables in a repeatable way.

## Files
| File | Job |
| --- | --- |
| `app/bootstrap.php` | New helper `db()`: one PDO connection per request, login from `.env` |
| `database/migrate.php` | Creates the database, then runs the `.sql` files that have not run yet |
| `database/migrations/001..003` | `users`, `workspaces`, `workspace_members` |
| `app/controllers/home.php` | New "Database" row in the environment check |

## Set up on a new computer
1. Start Apache and MySQL in XAMPP.
2. Copy `.env.example` to `.env`.
3. In a terminal, inside `site/`: `C:\xampp\php\php.exe database\migrate.php`

## Tables
- `users` (id, name, email UNIQUE, password_hash, bio)
- `workspaces` (id, name)
- `workspace_members` (workspace_id, user_id, role owner/admin/member, joined_at); primary key is the pair

The `migrations` table records which files have run.

## Rules
- Every query: `db()->prepare()` with `?`.
- A schema change is a NEW file with the next number. Never edit a file that has run.
- One SQL statement per migration file.

## Check it works
Running `migrate.php` twice prints "Nothing to do" the second time.
(The "Database" row on the home page was replaced in Step 3.)
