# Campus Web: project handoff (read this first, every session)

Whoever works here (Claude in chat, Claude Code in VS Code, or a teammate) reads this file first.
**After every step, update section 3 (status) and section 4 (next step) in the same session.**

## 1. What this is
A university **Web Engineering** project: a trimmed version of the owner's real app "Campus" (a private study hub).
Built from scratch, step by step, so the owner (Mr. Ayman / Mohamed Ayman) understands every line and can explain it
to 5 teammates and the instructor at the live discussion on Saturday.
Campus's design (dark theme, one red accent) is reused. The original Campus project (`F:\campus`) is NEVER edited.
Campus is created and owned by MA.ALQERSH; keep that credit in docs.

## 2. Fixed decisions
- Stack: plain PHP 8.1+, MySQL/MariaDB on XAMPP, HTML, CSS, vanilla JS. No framework, no Composer, no npm.
- Code is procedural: controller functions, view templates, helper functions (no classes).
- English only, left to right. Runs at `http://localhost/campus-web/site/`.
- Pages (7): Home, Project, Courses, Course, Members, Edit profile, Manager dashboard (manager only). Plus Login and invite-accept,
  and (Step 16) the Task page and small edit pages for a task, phase or material.
- Database: ONLY the tables these pages need (not Campus's 26). At the end, update the final ERD, class diagram and
  Phase 2 report in `../` (the `campus-web` folder: Phase1_Report.pdf, Phase2_Report.pdf, Team_Guide.pdf, diagrams/) to match what was built.
- Search/filter requirement: use the existing approach (a global `/search` page with LIKE + a filter on the calendar/lists we build). No extra sort/filter work unless asked.
- Roles: owner, admin, member. Registration is invite-only.
- Requirements to cover: registration/login/roles, responsive UI, database + CRUD, validation + error handling,
  search/filter/sort where appropriate, admin dashboard, basic security, testing and documentation.

## 3. Current status
- Step 1 DONE: foundation. Router (`public/index.php`), `app/bootstrap.php` helpers (`e url redirect view render not_found config env_value`),
  layout, home page, 404, `theme.css`. See `docs/steps/01-foundation.md`.
- Step 1 tested on the owner's XAMPP (PHP 8.5.13) on 2026-12-09: home, 404, hidden `.env` all work.
- Team explanation pages in `explanations/` (open `explanations/index.html`); Step 1 written.
- `.env` must be created by hand from `.env.example` (tools cannot write `.env`).
- Step 2 DONE (2026-12-09): `db()` in `app/bootstrap.php`, `database/migrate.php` (one SQL statement per file), migrations 001-003
  (users, workspaces, workspace_members) applied on the owner's MariaDB 10.11. See `docs/steps/02-database.md`.
  The database `campus` on this server is not ours (ours is `campus_web`): never touch it.

- Step 3 DONE (2026-12-09): sign-in/out + invite accept. `app/auth.php` (`post csrf_field verify_csrf current_user require_login sign_in account_error`),
  migration 004 (invitations), `database/create_owner.php`, `config('site_url')`.
  Tested end to end, then test data removed (no accounts yet: the owner runs `create_owner.php`). See `docs/steps/03-sign-in.md`.
  Open for polish: limit wrong-password attempts. Note: never write `?>` inside a `//` comment (it ends PHP).
- Step 4 DONE (2026-12-09): Members page (invite, cancel, role, remove) with `require_role`, `can_*`, `flash()`, `public/assets/app.js`.
  Invitations are made there (`database/invite.php` removed). Permission tests passed. See `docs/steps/04-members.md`.

- Step 5 DONE (2026-12-09): Edit profile + photo upload (`avatar()` helper, migration 005, `storage/avatars/`). GD is off: no resizing.
  The owner has created their account: test only with temporary data and remove just that. See `docs/steps/05-profile.md`.

- Step 6 DONE (2026-12-09): Courses + Course (migrations 006-007: courses, course_items; type filter; members add/edit items,
  delete own; managers manage courses). No semesters, files or progress (owner agreed; Step 17 added files on items). See `docs/steps/06-courses.md`.

- Step 7 DONE (2026-12-09): Projects + tasks (migrations 008-009; only the assignee ticks; `valid_date()`). No phases, checklists,
  materials or calendar (owner agreed then; Step 16 added them at the owner's request). See `docs/steps/07-projects.md`.

- Steps 8-12 DONE (2026-12-09): Home, Manager dashboard (`/manage`, notes, last seen), Search, polish (login limit, error page,
  menu, phone layout), tests (`tests/run.php`, 50 passing). Migrations 010-012. Fixed: `render()` used to ignore a `name` value.
  GD is still off. See `docs/steps/08..12`.

- Step 13 design pass DONE (2026-12-09): hero picture, `<details>` add forms, phone cards. See `docs/steps/13-design.md`.
- Documents: `../report-sources/` text (phase1, phase2, guide) rewritten to match the site; originals in `../old-full-campus/`.
  (The diagrams and PDFs were redone after Step 17, see the last entry.)
- `site/README.md` and `../campus-site.zip` (no .env, logs, uploads or CLAUDE.md).
- Step 14 DONE (2026-12-17): fixes from a full code review (forged assignee id, paused projects' deadlines, only the owner
  changes admins, per-IP sign-in limit, too-big upload message, duplicate course code race), log emptied.
  Tests: 55 passing. See `docs/steps/14-fixes.md`.

- Step 15 DONE (2026-12-17): the original Campus design system applied (`public/assets/ds/tokens.css`, `ds/campus.css`,
  `app.css`; `theme.css` deleted; Urbanist font). Helpers `icon() initials() due_label()`; `course_list()` / `project_list()`
  shared by Home and the list pages; Home = full-screen hero (`'home' => true`); Project tasks = one column per person.
  No new features or tables. Tests: 55 passing. Checked by screenshot at 1440 px and 390 px. See `docs/steps/15-design-system.md`.

- Demo data (2026-12-17): `database/demo.php` adds 5 teammates (`*@demo.local`, password `demo12345`), 5 courses
  (CS350 empty on purpose), 17 items, 4 projects (since Step 16 with teams, 7 phases, requirements, checklists, comments,
  links and notes; no files), 16 tasks (some for the owner, one overdue), 2 notes, 1 invite, into
  the owner's team; `demo.php remove` deletes exactly that (everything demo is created by a demo user). It is LOADED now.
  The owner's own course `ads` existed before and is not demo data.

- Step 16 DONE (2026-12-17): the full Project page from the original Campus (the owner asked for it, reversing the Step 7
  "no phases, checklists, materials or calendar"). Migrations 013-020 (starts_on, archived_at, project_members,
  project_requirements, phases, task phase/priority/description, checklist_items, task_comments, project_materials).
  New controllers `phases.php`, `materials.php`; Task page `GET /task`; uploads in `storage/files/` served by `/file`.
  No Markdown (the original's CDN scripts are blocked by our CSP). Demo data now fills all of it (reloaded, LOADED).
  Tests: 82 passing. Checked by screenshot at 1440 px and 390 px. See `docs/steps/16-project-page.md`.
- `FEATURES.md` (in `site/`, outside `public/`, so not reachable in a browser) lists every feature of the site.
  Keep it up to date when a feature changes.
- Step 17 DONE (2026-12-17): full check (tests + a crawl of every page as every role + bad input to every form: 0 problems),
  then the gaps fixed: files on course items (migration 021 `item_files`, `GET /item/file`, `POST /item/file/delete`;
  item forms post to `/item?course=N` and `/item/update?id=N`), all upload rules in `app/uploads.php` (20 MB, HTML allowed
  and opened in a CSP sandbox), `linked()` for clickable addresses in notes, change password (`POST /profile/password`),
  menu tab marked on inner pages. Tests: 104 passing. Beginner pages: `explanations/17-files-and-checks.html` and
  `explanations/try-everything.html` (a click-by-click checklist). See `docs/steps/17-files-and-checks.md`.
- Documents DONE (2026-12-17): the 6 diagrams are drawn by `../report-sources/build-diagrams.php` (plain PHP writes SVG and
  Mermaid `.mmd`; Edge makes PNG and PDF; the final ERD is read from `campus_web`, 17 tables). The 3 PDFs are printed by
  `../report-sources/build-reports.php` from `phase1.html`, `phase2.html`, `guide.html` (Phase 1 use case: add a lecture
  with a file). `../README.md` explains both commands. `../campus-site.zip` rebuilt (no .env, CLAUDE.md, logs or uploads).
  After any change to the site, re-run both scripts and rebuild the zip.

- Study material DONE (2026-12-17, Claude in chat): `explanations/` now has the training plan, glossary, `walk-00-request`
  (one request through the files), `build-story`, 14 code walkthroughs `walk-01..14` (each built from the REAL function
  source, with screenshots in `explanations/img/`), `questions.html` (question bank), `quiz.html` (45-question self-test),
  `cheat-sheet.html`, and `study-pack.html` (all of it on one page; `build-reports.php` prints it to `../Team_Study_Pack.pdf`).
  Old step pages got a yellow "Changed later" box; `03-sign-in.html` had an unclosed code block (fixed). Reports: team
  written as M1-M6. FEATURES.md fixed: every member may EDIT any course item (only deleting is limited). Re-checked on a
  fresh Apache + PHP 8.3 + MariaDB 10.11: migrate, create_owner, demo, `tests/run.php` 104 passed, error log empty.
  If the code changes, the walkthroughs quote it: regenerate or edit the matching `walk-*.html`.

## 4. Next step
DONE 2026-12-17: the hand-in folder `../FINAL/` (and `../Campus_Final_Submission.zip`): 1 Reports (Phase 1, Phase 2),
2 Diagrams (PDF, PNG, Mermaid sources), 3 Website (campus-site.zip, checked: unzips, migrates, 104 tests pass),
4 Team documentation (Team_Guide.pdf, Team_Study_Pack.pdf), README.md for the instructor. The 4 PDFs were printed with
Chrome (font Inter); `build-reports.php` can reprint them with Edge if wanted. Not handed in: HANDOFF.md, old-full-campus/,
.env, CLAUDE.md, logs. Now: the team follows `explanations/training-plan.html`. If the site changes, rebuild
campus-site.zip and the FINAL folder.

## 5. Rules (non-negotiable)
- The owner must understand everything: small steps, explain what each file does and why, in plain English. Beginner-friendly comments in code.
  Never add code the owner has not seen explained.
- `e()` on every printed value. `db()->prepare()` with `?` for every query. Never put input into SQL text.
- `csrf_field()` in every form that changes data and `verify_csrf()` first in every POST route.
- Every signed-in route: `require_login()`, then a role check, and filter data by the user's `workspace_id`.
- Passwords: `password_hash` / `password_verify`. Tokens: random, store only the hash.
- Schema changes = a new migration file; never edit a migration that has run.
- Colors only from `public/assets/ds/tokens.css` variables (the Campus design system); build pages from the `cp-*`
  components in `ds/campus.css`, page layouts go in `app.css`. Site name only from `config('name')`.
- Keep it simple: no abstractions until there are three real uses. Keep PHP 8.1-compatible.
- Never commit or share `.env`.

## 6. How to add a page
1. A function in `app/controllers/<area>.php` that calls `view('name', [...])`.
2. One line in the route table in `public/index.php`.
3. A view file `app/views/name.php`.
4. POST routes: `verify_csrf()`, role check, workspace check, work, then `redirect()`.

## 7. Working agreement
- One step at a time; test it in the browser before moving on.
- When a step is done: update this file, add `docs/steps/NN-name.md` (what and why).
- Also add `explanations/NN-name.html` (plain English, for the owner and team: what, why, code walk-through, likely questions) and link it in `explanations/index.html`.
- Each piece of work should leave something the team can explain in the discussion.
