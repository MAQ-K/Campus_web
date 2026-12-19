# Step 17: Full check, files on course items, links, password change (2026-12-17)

The owner asked: "make sure everything is ready, every feature works (for example: add a PDF or an HTML file as a
lecture and open it)". This step checked every page and form, then fixed what was missing.
Tests: 104 passed, 0 failed (22 new). Error log empty.

## How it was checked
1. **Automated tests** (`tests/run.php`): 104 checks with real requests to the running site.
2. **A crawl of every page** (a throwaway script, not part of the site): 22 pages opened as owner, member, someone from
   another team and a visitor who is not signed in, plus odd addresses (`?id=abc`, `?id[]=1`, ids that do not exist).
   Then every form was sent empty, with huge text, and with a list where one value is expected. Destructive actions were
   tried as a plain member (they must answer 403). Result: 0 problems: no PHP warnings, no error pages, every
   page answered with the right code, and the error log stayed empty.
3. **Screenshots** at laptop width (1440 px) and phone width (390 px) of the changed pages.

## What did not work, and is fixed now
| Problem | Fix |
| --- | --- |
| A lecture (or any course item) could not have a file: no PDF, no HTML, nothing | Files on course items (below) |
| A web address typed in notes was plain text, you had to copy it | `linked()` turns `http(s)://` addresses into links |
| There was no way to change your password | "Change password" on the Edit profile page |
| On a Task, Phase, Material or Item page, no menu tab was marked | `nav_link()` knows each tab's inner pages |
| An uploaded HTML file could not be opened in the browser, only downloaded | It opens, inside a browser sandbox |

## Files on course items
- Migration **021** `item_files` (id, workspace_id, item_id -> course_items CASCADE, title, file_name, size_bytes,
  created_by, created_at). One item can have many files.
- **New file `app/uploads.php`** (loaded by bootstrap): every upload rule in ONE place, used by course items AND project
  materials. `FILE_MAX` (20 MB), `FILE_TYPES` (allowed extensions, now with `html`/`htm`), `FILE_OPEN` (types that open
  in the tab), `picked_files()`, `file_problem()`, `files_problem()`, `store_file()`, `delete_stored_files()`,
  `send_file()`, `upload_too_big()`. `materials.php` now uses these instead of its own copies.
- `items.php`: the add form posts to `/item?course=N` and the edit form to `/item/update?id=N` (the id is in the address
  so that a too-big upload, which empties `$_POST`, still knows where to go back). Files are checked with the rest of
  the form: one bad file and nothing is saved. Editing ADDS files.
  New: `GET /item/file?id=N` (open), `POST /item/file/delete` (by who uploaded it, or a manager).
- Deleting an item, a course (`courses.php`) or the demo data (`demo.php remove`) deletes the files from the disk first;
  the database deletes the rows by itself (CASCADE).
- Views: `course.php` shows a chip per file (type, name, size; opens in a new tab); `item_fields.php` has the file
  picker (`multiple`, `accept`); `item_edit.php` lists the files with Remove. The forms have `enctype="multipart/form-data"`.

## How a file is opened (`send_file()`)
- PDF, pictures, txt/md/csv/sql open in the tab; Word, PowerPoint, Excel, zip are downloaded.
- HTML opens as a web page, with the header `Content-Security-Policy: sandbox; default-src 'none'; ...`.
  `sandbox` makes the browser treat the page as coming from nowhere: its scripts do not run, its forms cannot send,
  and it cannot read our cookies or pages. Its own CSS and pictures still show.
- The type comes from OUR list (`FILE_OPEN`), never from what the uploader's browser said.

## Links in text: `linked()` (bootstrap.php)
`e()` first (the whole text becomes harmless), THEN `http://` / `https://` addresses are wrapped in
`<a target="_blank" rel="noopener noreferrer">`. A full stop or bracket at the end stays outside the link.
`javascript:` is never matched. Used for: item notes, project brief, phase goal, task description, comments,
material notes, manager notes.

## Change password (`profile.php`)
`POST /profile/password`: the current password must be right (`password_verify`), the new one 8 to 72 characters
(the same rule as invitations) and typed twice the same. Saved with `password_hash`; then `sign_in()` gives the
session a new id.

## Tests added (22)
PDF + HTML upload on a lecture; the course page shows them; PDF opens inline as `application/pdf`; HTML opens as
`text/html` with the sandbox header; another team gets 404; a visitor goes to sign-in; `.php` refused (and nothing saved);
editing adds a file; a member cannot remove someone else's file; removing deletes it from the disk; deleting the item and
the course deletes the files; a typed address becomes a link while typed HTML stays text; the menu tab on inner pages;
wrong current password, mismatch and too short refused; the old password stops working and the new one works.
Note: the tests now forget their own sign-in attempts before the password part, because the earlier sign-in tests block
the computer for 15 minutes on purpose.

## Known limits (not bugs, choices)
- No "forgot password" (the site sends no email). A manager can remove and re-invite someone instead.
- Changing a password does not sign out your other open sessions (other browsers stay signed in until they sign out).
- Assignments have no "submitted / done" mark; Courses have no progress.
- A task with nobody on it cannot be ticked (only the assigned person ticks).
- Photos are not resized (GD is off in XAMPP); there is no Markdown (CDN scripts are blocked by our CSP).
- One file can be up to 20 MB, and one form up to 40 MB in all (XAMPP's `post_max_size`).
