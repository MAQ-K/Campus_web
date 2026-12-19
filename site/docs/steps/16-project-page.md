# Step 16: The full Project page (2026-12-17)

The Project page now has the features of the original Campus project page (created and owned by MA.ALQERSH).
This reverses the Step 7 agreement ("no phases, checklists, materials or calendar"): the owner asked for them.
Tests: 82 passed, 0 failed (27 new).

## Database (migrations 013-020)
| File | What |
| --- | --- |
| 013 | `projects.starts_on` (timeline start) and `projects.archived_at` (archive = hide, not delete) |
| 014 | `project_members` (project_id, user_id): the project's team |
| 015 | `project_requirements`: what the project is graded on, with `is_done` |
| 016 | `phases`: name, goal, dates, status, `position` (the order) |
| 017 | `tasks.phase_id` (SET NULL when the phase goes), `tasks.description`, `tasks.priority` (low/normal/high) |
| 018 | `checklist_items`: small steps inside a task |
| 019 | `task_comments`: comments under a task |
| 020 | `project_materials`: file / link / note, in a folder (NULL = General) |

Everything belongs to a project or a task with ON DELETE CASCADE, so deleting a project removes it all.
Uploaded files are deleted from the disk by `project_delete()` and `material_delete()` (the database cannot).

## Routes and controllers
- `projects.php`: start date and team in the form (`project_team()`, `save_project_team()`; only ids of our own
  team are kept), `project_archive()`, and `show_project()`, which loads everything the page shows plus
  `project_calendar()` (the month grid, `?month=YYYY-MM`). `show_project($me, $project, $form, $old, $error)`
  reopens the add form that failed.
- `phases.php` (new): phases (`/phase`, `/phase/edit`, `/phase/update`, `/phase/move`, `/phase/delete`) and
  requirements (`/requirement`, `/requirement/toggle`, `/requirement/delete`). Managers only.
  `phase_move()` swaps with the neighbour and renumbers 1, 2, 3...; `current_phase()` = first in progress, else first not started.
- `tasks.php`: phase, priority and description on the form (a phase must belong to the same project);
  `GET /task` = the Task page; checklist (`/check`, `/check/toggle`, `/check/delete`); comments (`/comment`, `/comment/delete`).
  Only the assignee ticks a task or its steps (`can_tick`); a comment is deleted by its writer or a manager (`can_delete_item`).
- `materials.php` (new): `/material?project=N` adds files (several at once), a link or a note; `/material/edit`,
  `/material/update`, `/material/delete`; `GET /file?id=N` sends a file to the same team only.
- `members.php`: a removed member also leaves every project team.
- Home, Manage and the deadlines skip archived projects. Home and deadlines link a task to its Task page.
  Search also looks in task descriptions and project materials.

## Files: the safety rules
- Allowed types only (`FILE_TYPES`: pdf, Office, txt, csv, md, sql, zip/rar/7z, images); 10 MB each (`FILE_MAX`). Step 17 moved these rules to `app/uploads.php`, raised it to 20 MB and added HTML (opened in a sandbox).
- Stored in `storage/files/` (outside `public/`) under a random name; the visitor's name is only the title.
- Served by `file_download()`: the type comes from our list, never from the file; only pdf and images open in the
  browser, everything else is downloaded (`Content-Disposition: attachment`), so an uploaded page can never run in our site.
- Links: only `http`/`https` (a `javascript:` link would run code when clicked).
- A too-big upload (PHP drops the whole form) gets a clear message, like the profile photo.

## Views
- `project.php`: band (dates, current phase, team pictures, progress; New task, Edit, Archive/Restore, Delete),
  the side rail (`proj-rail`, a row of tabs on small screens), Brief and Requirements boxes, then the parts:
  `project_plan.php` (plan diagram + phase cards + Add a phase), `project_timeline.php` (bars placed with left/width
  in %), `project_tasks.php` (a column for every team member, "+ New" pre-fills the form), `project_materials.php`
  (one card per folder + three add forms), `project_calendar.php`.
- New pages: `task.php`, `task_edit.php` (now with phase/priority/description), `phase_edit.php`, `material_edit.php`.
- CSS: calendar, checklist, disclosure, plan and phase components back in `ds/campus.css` (copied from the original);
  page layouts in `app.css`. `app.js`: `data-open` opens a closed form; the rail marks the section in view.

## Not taken from the original
- Markdown in notes and descriptions: the original loads EasyMDE/marked/DOMPurify from CDNs, which our
  Content-Security-Policy blocks. Text keeps its line breaks instead.
- The calendar shows task deadlines and the project due date only (we have no events table).
- Activity log, semesters, "final" files: not part of this site.

## Demo data
`demo.php` now adds start dates, teams, 7 phases, 7 requirements, priorities, descriptions, 6 checklist steps,
3 comments and 5 materials (links and notes, no files). `remove` still removes exactly the demo data.

## Checked
Screens with headless Edge at 1440 px and 390 px (phone), signed in as the demo admin Sara and the demo member Omar.
Fixed while checking: links in phase cards and materials were red (specificity), tick boxes were full width, the band
progress bar was squeezed, demo comment times were in the future.
