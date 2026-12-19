# Step 12: Tests

Run inside `site/`, with Apache and MySQL started:

    C:\xampp\php\php.exe tests\run.php

`tests/run.php` sends real requests to the site and checks the answers: sign-in, roles, team separation,
validation, courses, projects, dashboard, search, uploads, private files. It creates temporary `zz-` teams
and deletes them. It refuses to run when `APP_DEBUG` is false. Last run 2026-12-09: 50 passed, 0 failed.

## Check by hand in a browser
1. Narrow the window to phone width: the menu wraps and nothing overlaps.
2. Press Tab: the focused link or button has a red outline.
3. Delete something: the browser asks "are you sure?" and Cancel keeps it.
4. Stop MySQL and open the site: an error appears; start it again and the site works.
