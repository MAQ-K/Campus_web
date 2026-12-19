# Campus: Web Engineering project

A private study hub for a university team: courses (lectures, sections, assignments, files), team projects (plan, phases, tasks, materials, calendar), members with roles, and every deadline on one screen.
Built with plain PHP 8, MySQL/MariaDB, HTML, CSS and a little JavaScript (no framework).
Team: M1, M2, M3, M4, M5, M6. Campus © 2026 MA.ALQERSH (owner).

## What is in this folder

| Folder | Contents |
|---|---|
| 1 Reports | **Phase1_Report.pdf**: use case diagram, two described use cases (main and alternative paths), initial ERD, sequence diagram (add a lecture with a file, from the button to the saved row). **Phase2_Report.pdf**: final ERD (17 tables), class diagram, site map. |
| 2 Diagrams | The six diagrams as PDF and PNG; `source/` has the editable Mermaid files (open them at mermaid.live or in draw.io). |
| 3 Website | **campus-site.zip**: the full source code, ready to install. |
| 4 Team documentation | **Team_Quick_Guide.pdf** (the short guide the team studies from), **Team_Guide.pdf** (a sheet for every page, the requirements checklist, the tests) and **Team_Study_Pack.pdf** (the long version: the real code of every page, explained). |

## Run it (Windows, XAMPP)

1. Install XAMPP (PHP 8.1 or newer) and start **Apache** and **MySQL**.
2. Unzip `campus-site.zip` into `C:\xampp\htdocs\campus-web\` (you get `C:\xampp\htdocs\campus-web\site`).
3. In `site`, copy `.env.example` and name the copy `.env`.
4. Open a terminal in the `site` folder and run:

       C:\xampp\php\php.exe database\migrate.php
       C:\xampp\php\php.exe database\create_owner.php
       C:\xampp\php\php.exe database\demo.php

   The first command builds the 17 tables, the second creates the owner account, the third adds a demo team.
5. Open <http://localhost/campus-web/site/login>.
   Demo accounts (password `demo12345`): `sara@demo.local` (admin), `omar@demo.local` (member).

## Tests

    C:\xampp\php\php.exe tests\run.php

104 automated end-to-end checks (roles, other teams, validation, uploads, CSRF...). Result: **104 passed, 0 failed**.

## Requirements covered

| Requirement | Where |
|---|---|
| Registration, login, role-based access | Invite-only registration, sign-in with a limit on wrong passwords, roles owner / admin / member |
| Responsive interface | Works from phone width (390 px) to desktop |
| Database and CRUD | 17 tables; create, read, update and delete on courses, items and files, projects, phases, tasks, checklists, comments, materials, notes |
| Form validation and error handling | Every form is checked again on the server; clear messages; 403, 404 and error pages |
| Search, filtering, sorting | Global search; filters on course items and projects; sorted deadlines and tasks |
| Administrative dashboard | Manager dashboard (owner and admins only) |
| Security and input validation | Prepared statements, output escaping, CSRF tokens, password hashing, safe uploads, security headers |
| Testing and documentation | 104 automated tests, README, step notes, team documentation |
