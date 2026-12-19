# Campus

A private study hub for a university team: courses, projects, tasks, members and deadlines.
Web Engineering project. Plain PHP 8.1+, MySQL/MariaDB, HTML, CSS and a little JavaScript; no framework.
Campus © 2026 MA.ALQERSH (owner).

## Install on XAMPP (Windows)

1. Install XAMPP (PHP 8.1 or newer). Start **Apache** and **MySQL** in the control panel.
2. Put this folder at `C:\xampp\htdocs\campus-web\site`.
3. Copy `.env.example` and name the copy `.env`. The defaults match a fresh XAMPP.
4. Open a terminal in the `site` folder and build the database:

       C:\xampp\php\php.exe database\migrate.php

5. Create the first account (the owner). The password shows on screen as you type:

       C:\xampp\php\php.exe database\create_owner.php

6. Open <http://localhost/campus-web/site/login>. Invite everyone else from the **Members** page.

If you put the folder somewhere else, change `site_url` in `config/app.php`.

## Demo data (optional)

To show the site with something in it (5 teammates, 5 courses, 4 projects, tasks, notes):

    C:\xampp\php\php.exe database\demo.php

The teammates sign in with `sara@demo.local`, `omar@demo.local`, `nour@demo.local`, `youssef@demo.local` or
`mariam@demo.local`, password `demo12345`. Some tasks are assigned to the owner. To take it all out again
(your own data stays):

    C:\xampp\php\php.exe database\demo.php remove

## Run the tests

    C:\xampp\php\php.exe tests\run.php

They use temporary data and delete it afterwards.

## Folders

| Folder | Contents |
| --- | --- |
| `public/` | The only folder the browser can reach: router, CSS, JavaScript, images |
| `app/` | Helpers, controllers (logic) and views (HTML) |
| `config/` | Site name, address, time zone |
| `database/` | Migrations and the setup scripts |
| `storage/` | Error log, uploaded photos (`avatars/`) and uploaded files of course items and projects (`files/`) |
| `docs/steps/` | Short technical notes, one per step |
| `explanations/` | Plain-English pages for the team (open `explanations/index.html`) |
| `tests/` | Automated tests |

## Before putting it on a real server

Set `APP_DEBUG = false` in `.env`, use a database user with a password, and serve the site over HTTPS.

## Known limits

Uploaded photos are not resized and keep hidden data such as location. There is no "forgot password" link (the site
sends no email; you can change your password on Edit profile while signed in). Uploaded files: up to 20 MB each,
20 at once, 40 MB per form (XAMPP's `php.ini`).

## Problems

| What you see | Fix |
| --- | --- |
| "Database error" from `migrate.php` | Start MySQL and check `.env` |
| "Page not found" on every address | Apache's `mod_rewrite` must be on, and the folder path must match |
| Old colours after an update | Refresh with Ctrl+F5 |
