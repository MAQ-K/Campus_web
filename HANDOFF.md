# HANDOFF: Campus Web Engineering project

> **OUTDATED (kept for history).** Written on 2026-12-09, before Steps 13-17. The current status, rules and next step are in
> `site/CLAUDE.md`; the deliverables and how to rebuild them are in `README.md`. Numbers below (tables, tests, dates) are old.

Written 2026-12-09 for a new Claude session. It summarises everything done so far. Also read `site/CLAUDE.md` (the project's own rules and step log, kept by Claude Code in VS Code).

## 1. The person and the goal
- User: Mohamed Ayman ("Mr. Ayman"), full stack developer, manager at KaTechs. Writes English, sometimes Arabic.
- He has a **university Web Engineering project** with **5 teammates**. The team knows only basic HTML/CSS; he knows HTML, CSS, JS, PHP up to CRUD and validation. He does 90 to 100% of the work, and **everyone must understand everything**, especially him. Explain simply, in small steps.
- Project = a **trimmed version of his real app "Campus"** (a private study hub; owned by MA.ALQERSH, which is his own handle). Keep that credit in docs.
- Pages required (7): Home, Project, Courses, Course, Members, Edit profile, Manager dashboard (manager only). Plus Login / invite accept.
- Deadlines: coding ends **Wed 2026-12-09**; **live discussion on Saturday 2026-12-12**.
- Bonus mark wanted, so quality, security and explanations must be near perfect.
- UI and docs in English; reuse Campus's design (dark theme, one blood-red accent `#B3141B`); XAMPP on Windows.

## 2. Course requirements
Baseline: registration/login/roles; responsive UI; database + CRUD; validation + error handling; search/filter/sort where appropriate; admin dashboard; basic security + input validation; testing + documentation.

Instructor deliverables (diagrams drawn with any tool, exported as PDF with the submission):
- **Phase 1:** (1) use case diagram + 2 described use cases (main and alternative paths); (2) initial ERD (tables, relations, keys); (3) Activity or Sequence diagram of one full scenario, button press to save.
- **Phase 2:** (4) final ERD; (5) class diagram; (6) site map.

## 3. Hard rules from the user
- **NEVER edit the original Campus project** (`F:\campus`, also `C:\xampp\htdocs\campus`). It was only read.
- Decisions he made: build **fresh, step by step** (not a copy of Campus); database has **only the tables the 7 pages need**; for search/filter/sort **use the existing search** (no extra sort/filter work); fill-in of team names and the 38 test cases are postponed.

## 4. Where things are (on his computer: `C:\xampp\htdocs\campus-web`)
Reach it with the device tools (`device_list_dir`, `device_stage_files`, `device_commit_files`; folder access is already granted).
```
campus-web/
  HANDOFF.md              this file
  README.md               OUTDATED (still says 26 tables)
  Phase1_Report.pdf, Phase2_Report.pdf, Team_Guide.pdf   OLD: describe the FULL Campus (26 tables), must be rebuilt
  diagrams/               OLD diagrams (full Campus); source/ has .dot, .mmd, python generators
  report-sources/         HTML sources of the 3 PDFs (text already rewritten by Claude Code for the trimmed site; diagrams/PDFs not rebuilt), build-diagrams.php (blocked, see 6)
  old-full-campus/        copy of the original full-Campus reports and diagrams
  campus-site.zip         clean copy of site/ (no .env, logs, CLAUDE.md)
  site/                   THE REAL PROJECT (plain PHP + MySQL)
    CLAUDE.md             project handoff + per-step log (keep it updated)
    README.md             install + folders + known limits
    .env / .env.example   DB settings (database name: campus_web)
    public/               index.php (router, route table), assets/ (theme.css, app.js, avatars, img)
    app/                  bootstrap.php (helpers), auth.php, controllers/, views/
    config/app.php        site name, timezone, site_url
    database/             migrate.php, create_owner.php, migrations/001..012
    docs/steps/           technical note per step (01..13)
    explanations/         plain-English HTML page per step for the team (index.html)
    tests/run.php         automated HTTP tests (50 reported passing; refuses to run unless APP_DEBUG=true)
    storage/              logs/, avatars/
```
URL: `http://localhost/campus-web/site/`. Run PHP scripts with `C:\xampp\php\php.exe`. Local DB on his machine: MariaDB 10.11 (note: a database named `campus` there belongs to the real Campus; ours is `campus_web`, never touch `campus`).

## 5. What has been done
**In this chat (Claude, cloud):**
1. Read the Campus code and wrote the first deliverable set for the FULL Campus: `Phase1_Report.pdf` (use case, UC-01 "Manager adds a course", UC-02 "Sign in", initial ERD, sequence diagram), `Phase2_Report.pdf` (final ERD 26 tables, class diagram, site map), `Team_Guide.pdf` (page sheets, 26 instructor Q&A, requirements checklist, 38 test cases). These are now superseded by the trimmed project.
2. Built **Step 1 of the site** (router, bootstrap helpers, layout, theme, 404, step doc) and the first `CLAUDE.md`.
3. Reviewed the folder (see 6).

**By Claude Code in VS Code (Steps 2 to 13, per `site/CLAUDE.md`):** database + migrations, sign-in/out + invite accept, Members (invite, cancel, role, remove), Edit profile + photo upload, Courses + Course (items, type filter), Projects + tasks (only the assignee ticks), Home, Manager dashboard (`/manage`: notes, last seen), global Search (LIKE), polish (login attempt limit, error page, menu, phone layout), tests, design pass.

Tables (about 10): users, workspaces, workspace_members, invitations, courses, course_items, projects, tasks, manager_notes, login_attempts. (Verify against `site/database/migrations/` before drawing.)

## 6. Review findings (2026-12-09 23:30)
- All PHP files pass a syntax check. All 23 POST routes call `verify_csrf()` first and check login/role; queries use `?` placeholders; output goes through `e()`; every controller filters by `workspace_id`. Not run by Claude (no MySQL in its container); the 50 passing tests are Claude Code's report.
- **BIGGEST GAP:** `diagrams/`, the three PDFs and the root `README.md` still show the full 26-table Campus. They must be rebuilt from the real migrations/controllers: use case + 2 described cases, initial ERD, sequence diagram, final ERD, class diagram (logical classes grouping the functions; the code is procedural), site map. `report-sources/build-diagrams.php` was blocked because it runs viz.js in Edge.
- `site/storage/logs/php-error.log` has old development errors; clear it and recheck after clicking through every page.
- Known limits: photos not resized (GD off); no "forgot password".
- Team names and ownership table are placeholders; the manual test cases and phone-width check are postponed by the user.

## 7. Next steps (suggested order)
1. **Rebuild the diagrams and the 3 PDFs** to match the trimmed site. The cloud container (where Claude runs shell) has Graphviz (`dot`), Mermaid CLI (`mmdc`) and headless Chrome; PDFs were made from HTML with Chrome using a named `@page wide` A3 landscape. Update ERD, class diagram, site map, use cases, Team_Guide (page sheets for the real files/functions/tables, instructor Q&A, requirements checklist with proof) and the root README (table count).
2. The user clicks through all 7 pages as owner and as member (normal and phone width) and runs `tests\run.php`.
3. Demo data (a few courses, tasks, members) and rehearsal Q&A for Saturday.
4. Keep `site/CLAUDE.md` and `site/docs/steps/` + `site/explanations/` updated after every step.

## 8. Working agreement and tool notes
- Explain every file in plain English; never add code the user has not seen explained. Test in the browser before moving on.
- Code rules: `e()` on every printed value; `db()->prepare()` with `?`; CSRF on every POST; `require_login()` + role check + `workspace_id` filter; passwords with `password_hash`; colors only from `theme.css`; site name only from `config('name')`; PHP 8.1-compatible, no framework/Composer/npm.
- Tool limits: the device tools **cannot write `.env`** (the user copies `.env.example` by hand); `device_commit_files` writes only inside the connected folder and has no delete; the first commit of one big PDF once failed and succeeded on retry.
- Only one writer at a time: if the user is working in VS Code, do not change `site/` files from chat without saying so.
