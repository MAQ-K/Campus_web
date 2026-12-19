# Campus web: every feature

A list of everything the site does, page by page, for the team to prepare the discussion.
This file is not part of the website: it sits outside `public/`, so a browser can never open it.
Campus is created and owned by MA.ALQERSH; this site is a trimmed version of it.

Roles: **owner** (one per team), **admin**, **member**. "Managers" = owner and admins.

---

## 1. Accounts and sign-in
- Sign in with email and password (passwords stored with `password_hash`, never as text).
- Sign out (a form with a CSRF token, so another site cannot sign you out).
- Too many wrong passwords are blocked for 15 minutes: 5 for one email, or 20 from one computer across any emails.
- Registration is by invitation only: the invitation link works once and expires after 7 days. The new person picks
  their name and password; their role was chosen by whoever invited them.
- The very first account (the owner) is made with `database/create_owner.php`.
- A member who is removed is signed out on their next click.
- Change your own password on Edit profile (current password first, then the new one twice).

## 2. Home
- Full-screen hero picture with a greeting and your open tasks ("You have 3 open tasks, 1 overdue").
- Three boxes that jump to Projects, Courses and Deadlines, with numbers (active projects, courses, due in 7 days).
- Project cards (active, not archived) and course cards.
- Deadlines: the next 14 days from every course and every active project, overdue ones in red with the word "Overdue".
- Your own tasks link to their Task page.

## 3. Projects
- **Projects page**: a card per project (number of tasks done, progress bar, one badge: Done, N overdue, Late, or the due date).
  Archived projects are listed apart, under "Archived".
- **Add / edit a project** (managers): name, description, status (Active, On hold, Done), start date, due date, and the team
  (tick boxes with pictures; only people from your own team can be picked). The due date cannot be before the start.
- **Archive / Restore** (managers): hides the project from Home and the cards without deleting anything.
- **Delete** (managers): removes the project with all its tasks, phases, requirements, materials and uploaded files.

### The Project page (one long page)
- **Band**: status, start and due dates, the current phase ("Phase 3 of 4 · Build"), Overdue/Due badge, the team's pictures,
  progress (% and "3 of 9 tasks done"). Managers: New task, Edit, Archive/Restore, Delete.
- **Side rail** (a row of tabs on phones): jumps to Overview, Plan, Timeline, Tasks, Materials, Calendar and marks the
  section you are looking at.
- **Brief**: the description, in a box that opens on click.
- **Project requirements**: what the project is graded on, one line each, with "3 of 5 met". Managers add, tick and remove.
- **Project plan**: the phases as steps joined by arrows (Done / Now / Next).
- **Phases**: one card per phase with its number, status, dates, goal, progress bar and its tasks (ticked or not).
  Managers add a phase (name, goal, status, dates), edit it, move it up or down, delete it (its tasks stay, with no phase),
  and add a task straight into a phase.
- **Timeline**: a bar per phase between its dates, coloured by status, with a red "Today" line and the project's due date.
  Phases with no dates are listed under it.
- **Tasks**: one column per team member (you first, with a red outline), then anyone else with a task here, then
  "Not assigned". Each task shows High priority, its phase, its checklist (2/3) and its due date (red when overdue).
  Only the assigned person sees the tick button. Managers get "+ New" under each column (the form opens with that
  person already chosen).
- **Add a task** (managers): title, description, person, due date and time, phase, priority (Low, Normal, High).
- **Materials**: files, links and notes in folders (General first), each folder a card.
  Managers upload files (several at once, up to 20 MB each, allowed types only), add links (https only), write notes,
  rename or move any of them to another folder, and delete them. Notes open in place. Files open in a new tab
  (PDF, pictures, text, and HTML pages inside a sandbox) or download (Word, PowerPoint, Excel, zip).
- **Calendar**: the month with each task on its due day (due, overdue, done look different) and the project's due date;
  arrows go to the previous and next month. On a phone each entry becomes a dot.

### The Task page
- Facts: status, priority, who it is assigned to, due date, phase, and who added it.
- **Mark as done / Open it again**: only the person it is assigned to (not even an admin).
- Description (keeps its line breaks).
- **Checklist**: small steps with "2 of 3". Managers add and remove steps; only the assigned person ticks them.
- **Comments**: everyone in the team comments; a comment is deleted by its writer or a manager.
- Managers: Edit (all the task fields) and Delete (with its checklist and comments).

## 4. Courses
- **Courses page**: a card per course (code, name, instructor, number of items). Managers add a course.
  The same course code twice in one team is refused.
- **Course page**: header band, then the items: lectures, sections, assignments and extras, each with notes and an
  optional due date. Tabs filter by type (All, Lectures, Sections, Assignments, Extras).
- **Files on items**: a lecture, section, assignment or extra can have files (PDF, Word, PowerPoint, Excel, HTML,
  pictures, text, zip; up to 20 MB each, several at once). They show as chips under the item and open in a new tab:
  a PDF shows in the browser, an HTML page opens in a sandbox (its scripts cannot run), Word/zip are downloaded.
  More files can be added on Edit; a file is removed by who uploaded it or a manager.
- Every member adds items and edits any item; an item is deleted by whoever added it, or a manager. Managers edit or
  delete the course (its items and their files go with it).

## 5. Members
- Everyone sees the team: picture, name, bio, email, role badge.
- Managers invite by email with a role; the page shows the link with a Copy button, and the waiting invitations,
  which can be cancelled.
- Managers change a member's role; only the owner can change an admin. Nobody changes the owner or themselves.
- Only the owner removes a member: their tasks go back to "Nobody" and they leave every project team.

## 6. Edit profile
- Change your name and bio (up to 300 characters).
- **Change password**: type the current one, then the new one (8 to 72 characters) twice.
- Picture: one of six built-in pictures, your own photo (JPG, PNG, WebP or GIF up to 2 MB, checked by looking inside the
  file), or none (your initials are shown).
- Photos are kept outside `public/` and shown only to your own team.

## 7. Manager dashboard (managers only)
- Numbers: overdue, due this week, people active today.
- Quick links.
- "Needs you": overdue deadlines, tasks with nobody on them, courses with no items.
- Team table: each person's role, open and done tasks, and when they were last seen.
- Manager notes: short private notes for the managers, with author and date; add and delete.

## 8. Search
- One search box for the whole team: courses, course items, projects, tasks (title and description), project materials
  (title, folder, note text) and people. At least 2 characters.
- `%` and `_` are searched as normal characters; quotes cannot break the query; another team's data never shows.

## 9. Security (on every page)
- Every printed value goes through `e()`, so typed HTML shows as text (no XSS). Web addresses in notes, descriptions
  and comments become clickable links (`linked()`: escaped first, then only `http(s)://` addresses are linked).
- Uploaded files live outside `public/` under random names and are sent only to your own team (`app/uploads.php`).
- Every query uses `?` placeholders (no SQL injection).
- Every form that changes data carries a CSRF token, checked first.
- Every page checks sign-in, then the role, then that the data belongs to your team (another team gets 404).
- Forms can be forged, so the server checks every value again: people must be from your team, a phase from the same
  project, dates must be real dates, links must be http/https, uploads must be an allowed type and size.
- Headers: Content-Security-Policy (scripts only from our site), no framing, no type sniffing.
- `app/`, `config/`, `database/`, `storage/` and `.env` cannot be opened in a browser.
- A friendly error page; the details go to `storage/logs/php-error.log`, never to the visitor.

## 10. Look and feel
- The original Campus design system: dark theme, one red accent, Urbanist font, line icons.
- The menu tab stays marked on inner pages (a task page marks Projects, an item page marks Courses).
- Works on phones: grids drop to one column, the tabs move to their own line, buttons are at least 44 px tall.
- Red is never the only sign: overdue always has the word "Overdue" and an icon.
- Works without JavaScript; JavaScript only adds: "are you sure?" before deleting, closing the account menu,
  copying the invitation link, the sticky bar, opening the add-task form, and marking the section in view.

## 11. For the team
- **Automated tests**: `C:\xampp\php\php.exe tests\run.php` sends real requests to the running site and checks 104 things
  (roles, other teams, validation, uploads, files on lectures, the Project page, password change...). It uses temporary `zz-` data and deletes it.
- **Demo data**: `database\demo.php` fills the team with 5 teammates (password `demo12345`), 5 courses, 4 projects with
  phases, requirements, checklists, comments, links and notes. `database\demo.php remove` takes it all away.
- **Migrations**: `database\migrate.php` builds or updates the database, one file per change (001-021).
- **Docs**: `docs/steps/` (technical notes per step) and `explanations/` (plain-English pages for the team; open
  `explanations/index.html`): the training plan, a glossary, "the journey of one request", a walkthrough of the real
  code for every part of the site, the build history, a question bank with model answers, a self-test quiz, a cheat
  sheet, and `try-everything.html`, a click-by-click checklist of every feature. `study-pack.html` is all of it on one
  page, printed to `../Team_Study_Pack.pdf`.

## 12. Known limits (choices, not bugs)
- No "forgot password" (the site sends no email); changing a password does not sign out other browsers.
- Assignments have no "submitted" mark; courses have no progress.
- A task with nobody on it cannot be ticked (only the assigned person ticks).
- Photos are not resized; notes have no Markdown.
- Files: 20 MB each, 20 at once, 40 MB per form.
