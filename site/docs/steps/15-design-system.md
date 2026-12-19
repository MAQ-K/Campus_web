# Step 15: The Campus design system (2026-12-17)

The site now uses the design of the original Campus (created and owned by MA.ALQERSH), not its older `theme.css`.
No new features, tables or routes. Tests: 55 passed, 0 failed.

## Files
- `public/assets/ds/tokens.css`: every colour, space, corner and shadow, copied from Campus. Plus a few hero shades
  (`--shade-*`, `--glass*`, `--red-tint`) that the original wrote as raw colours in its page styles.
- `public/assets/ds/campus.css`: the design-system components (button, input, top bar, tabs, badge, nav box, card,
  progress bar, announcements box, avatars, task columns), copied. Left out: calendar, checklist, phases, plan diagram.
- `public/assets/app.css`: our page layouts, cut down from Campus's `app.css` and `home.css`.
- `public/assets/theme.css`: deleted. Font: Urbanist (was Manrope).
- `app.js`: closes the account menu on an outside click, the Copy link button, and the sticky bar
  (`--bar-h`, and `.is-scrolled` to make the Home bar solid when you scroll).

## Code
- `bootstrap.php`: `icon()` + `ICONS` (SVG line icons), `initials()`, `due_label()` (Due / red "Overdue" with the
  alert icon); `avatar()` takes a size and uses `cp-avatar`; `nav_link()` prints a design-system tab (the Course page
  counts as Courses).
- `course_list()` and `project_list()` (courses.php, projects.php) hold the two card queries, so Home and the list pages
  show the same cards. `project_list()` also counts overdue tasks.
- `home_page()` passes `'home' => true`: the layout floats the bar over the full-screen hero.
- New partials: `course_cards.php`, `project_cards.php`.

## Pages
- Home: full-screen hero ("Build Something Big"), your open tasks in the announcements box, three nav boxes, then
  Projects and Courses cards and the Deadlines list.
- Course and Project: the header band with the hero picture. Course: type tabs (the filter) and rows with an icon per type.
  Project: one column per person; your column first with a red outline; only you see tick buttons in it.
- Courses, Projects: cards. Members: table with role badges and a Copy link box. Manage: big numbers, quick links,
  two columns, notes on the side. Profile: round picture choices. Sign in and Join: a card over the hero picture.

## Checked
Screens taken with headless Edge at 1440 px and 390 px (phone), with temporary `zz-shot` data, deleted afterwards.
