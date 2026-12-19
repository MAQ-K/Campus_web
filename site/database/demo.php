<?php
// demo.php fills the owner's team with DEMO data, for showing the site, and removes it again.
// Run inside the "site" folder:
//     C:\xampp\php\php.exe database\demo.php           adds the demo data
//     C:\xampp\php\php.exe database\demo.php remove    removes ALL of it (your own data stays)
//
// How "remove" knows what is demo: the demo teammates have emails ending in @demo.local, and every demo course,
// project, note and invitation is created by one of them. Your own account only gets some tasks assigned and
// a place on some project teams; all of that (and the phases, checklists, comments and materials) belongs to
// demo projects, so it goes when the projects go (ON DELETE CASCADE).
// Dates are counted from today, so the deadlines always look fresh.

require dirname(__DIR__) . '/app/bootstrap.php';

const DEMO_PASSWORD = 'demo12345';
$remove = ($argv[1] ?? '') === 'remove';

// The team = the workspace of the owner (there is one).
$workspaceId = (int) db()->query("SELECT workspace_id FROM workspace_members WHERE role = 'owner' ORDER BY workspace_id LIMIT 1")->fetchColumn();
$ownerId     = (int) db()->query("SELECT user_id FROM workspace_members WHERE role = 'owner' ORDER BY workspace_id LIMIT 1")->fetchColumn();
if (!$workspaceId) {
    exit("No owner yet. Run database\\create_owner.php first.\n");
}

$demoIds = db()->query("SELECT id FROM users WHERE email LIKE '%@demo.local'")->fetchAll(PDO::FETCH_COLUMN);

// ---- remove ---------------------------------------------------------------------------------------------
if ($remove) {
    if (!$demoIds) {
        exit("There is no demo data.\n");
    }
    $in = implode(',', array_map('intval', $demoIds));          // numbers only, so safe inside the SQL text
    // Files uploaded into demo courses and projects are on the disk: the database cannot delete those, so we do.
    delete_stored_files("SELECT f.file_name FROM item_files f JOIN course_items i ON i.id = f.item_id
                         JOIN courses c ON c.id = i.course_id WHERE c.created_by IN ($in)", []);
    delete_stored_files("SELECT m.file_name FROM project_materials m JOIN projects p ON p.id = m.project_id
                         WHERE p.created_by IN ($in) AND m.file_name IS NOT NULL", []);
    db()->beginTransaction();
    // Courses take their items with them, projects their tasks (ON DELETE CASCADE).
    foreach (['courses', 'projects', 'manager_notes'] as $table) {
        db()->exec("DELETE FROM $table WHERE created_by IN ($in)");
    }
    db()->exec("DELETE FROM invitations WHERE invited_by IN ($in)");
    db()->exec("DELETE FROM login_attempts WHERE email LIKE '%@demo.local'");
    db()->exec("DELETE FROM users WHERE id IN ($in)");           // their memberships go too (CASCADE)
    db()->commit();
    exit("Demo data removed.\n");
}

// ---- add ------------------------------------------------------------------------------------------------
if ($demoIds) {
    exit("The demo data is already there. To start again: database\\demo.php remove, then run this again.\n");
}

// '+3 days 18:00' -> '2026-12-20 18:00:00'. With no time given, the deadline is the end of that day (23:59).
$at  = fn (string $when) => date('Y-m-d H:i:s', strtotime(str_contains($when, ':') ? $when : "$when 23:59"));
$day = fn (string $when) => date('Y-m-d', strtotime($when));
function add(string $sql, array $values): int
{
    db()->prepare($sql)->execute($values);
    return (int) db()->lastInsertId();
}

db()->beginTransaction();

// 1. Five teammates. [name, short email name, role, picture, bio, last seen]
$people = [];
$hash = password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT);
foreach ([
    ['Sara Adel',     'sara',    'admin',  '02-pixels.svg',  'Frontend and design. Ask me about CSS.', '-20 minutes'],
    ['Omar Khaled',   'omar',    'member', '03-waves.svg',   'Databases and SQL.',                     '-2 hours'],
    ['Nour Hassan',   'nour',    'member', '',               'Testing and documentation.',             '-1 day'],
    ['Youssef Ali',   'youssef', 'admin',  '05-peaks.svg',   'Networks lab lead.',                     '-3 hours'],
    ['Mariam Tarek',  'mariam',  'member', '06-stripes.svg', '',                                       null],
] as [$name, $short, $role, $avatar, $bio, $seen]) {
    $id = add('INSERT INTO users (name, email, password_hash, avatar, bio, last_seen_at) VALUES (?, ?, ?, ?, ?, ?)',
              [$name, "$short@demo.local", $hash, $avatar, $bio, $seen ? $at($seen) : null]);
    db()->prepare('INSERT INTO workspace_members (workspace_id, user_id, role, joined_at) VALUES (?, ?, ?, ?)')
        ->execute([$workspaceId, $id, $role, $at('-' . (count($people) + 2) . ' weeks')]);
    $people[$short] = $id;
}
$sara = $people['sara'];                                          // the demo admin who "made" the courses and projects

// 2. Courses and their items. A course code must be new in the team; an existing one is skipped.
$courses = [
    ['CS301', 'Web Engineering', 'Dr. Hany Mahmoud', [
        ['lecture', 'Lecture 1: How the web works', "HTTP, requests and responses.\nSlides on the drive.", null],
        ['lecture', 'Lecture 2: PHP basics', '', null],
        ['lecture', 'Lecture 3: Forms and validation', 'Never trust what the browser sends.', null],
        ['lecture', 'Lecture 4: Sessions and cookies', 'Read chapter 7 before the section.', null],
        ['section', 'Section 2: PDO practice', 'Bring your laptop with XAMPP installed.', null],
        ['assignment', 'Assignment 2: CRUD app', "Submit on the university system.\nTeams of two.", '+3 days 23:59'],
        ['extra', 'OWASP Top 10 summary', 'Good for the exam.', null],
    ]],
    ['CS305', 'Databases II', 'Dr. Mona Fathy', [
        ['lecture', 'Lecture 3: Normalisation', '1NF, 2NF, 3NF with examples.', null],
        ['lecture', 'Lecture 4: Transactions', 'ACID, and what COMMIT really does.', null],
        ['section', 'Section 3: Writing JOINs', '', null],
        ['assignment', 'ERD for the library case', 'Draw it by hand or in draw.io.', '+6 days 23:59'],
    ]],
    ['CS321', 'Software Engineering', 'Dr. Ahmed Samir', [
        ['lecture', 'Lecture 5: Use case diagrams', '', null],
        ['assignment', 'Phase 2 report', 'Class diagram, final ERD and site map.', '+10 days 12:00'],
        ['extra', 'Past exam 2025', 'With model answers.', null],
    ]],
    ['MA210', 'Probability and Statistics', 'Dr. Laila Mostafa', [
        ['lecture', 'Lecture 6: Normal distribution', '', null],
        ['section', 'Section 5: Problem sheet 3', 'Questions 1 to 8.', null],
        ['assignment', 'Quiz 2', 'In the section, 20 minutes.', '+12 days 10:00'],
    ]],
    ['CS350', 'Operating Systems', 'Dr. Tamer Nabil', []],      // empty on purpose: the Manage page lists it
];
$courseCount = $itemCount = 0;
foreach ($courses as [$code, $name, $instructor, $items]) {
    $exists = db()->prepare('SELECT 1 FROM courses WHERE workspace_id = ? AND code = ?');
    $exists->execute([$workspaceId, $code]);
    if ($exists->fetch()) {
        continue;
    }
    $courseId = add('INSERT INTO courses (workspace_id, code, name, instructor, created_by) VALUES (?, ?, ?, ?, ?)',
                    [$workspaceId, $code, $name, $instructor, $sara]);
    $courseCount++;
    foreach ($items as [$type, $title, $body, $due]) {
        add('INSERT INTO course_items (workspace_id, course_id, type, title, body, due_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$workspaceId, $courseId, $type, $title, $body, $due ? $at($due) : null, $sara]);
        $itemCount++;
    }
}

// 3. Projects with everything the Project page shows. 'you' = your own account.
//    phases:    [name, goal, starts, ends, status]
//    tasks:     [title, who (null = nobody), due, done?, phase name or null, priority, description]
//    checklist: task title => [[step, done?], ...]       comments: task title => [[who, text], ...]
//    materials: [kind, folder (null = General), title, the link or the note text]
$people['you'] = $ownerId;
$projects = [
    [
        'name' => 'Campus web', 'status' => 'active', 'starts' => '-30 days', 'due' => '+10 days',
        'description' => "The Web Engineering project: a trimmed version of Campus, built step by step and shown at the discussion.\n"
                       . 'Goal: every page works on a phone, every form is validated, and the team can explain every line.',
        'team' => ['you', 'sara', 'omar', 'nour'],
        'requirements' => [['Sign-in with roles (owner, admin, member)', true], ['Create, edit and delete on at least two tables', true],
                           ['Search and filter', true], ['Works on a phone', false], ['Automated tests', false]],
        'phases' => [
            ['Requirements', 'Agree on the pages and the database tables.', '-30 days', '-23 days', 'done'],
            ['Design', 'Wireframes and the design system for every page.', '-22 days', '-13 days', 'done'],
            ['Build', 'All seven pages working, with validation and security.', '-12 days', '+4 days', 'in_progress'],
            ['Testing and demo', 'Automated tests, demo data, and the rehearsal.', '+3 days', '+10 days', 'not_started'],
        ],
        'tasks' => [
            ['Write the Phase 2 report', 'you', '-1 day 18:00', false, 'Build', 'high',               // overdue: shows in red
             "Class diagram, final ERD and site map.\nUse the template from the course page."],
            ['Rebuild the diagrams', 'you', '+2 days 20:00', false, 'Build', 'normal', ''],
            ['Design the home page', 'sara', '-14 days', true, 'Design', 'normal', 'Hero picture, the open tasks, and the project cards.'],
            ['Members page and invites', 'sara', '+1 day 22:00', false, 'Build', 'high', 'Invite by email; the link works once and expires after 7 days.'],
            ['Write the database migrations', 'omar', '-11 days', true, 'Build', 'normal', ''],
            ['Search page', 'omar', '+4 days 20:00', false, 'Build', 'normal', 'One box for courses, items, projects, tasks and people.'],
            ['Automated tests', 'nour', '+5 days 20:00', false, 'Testing and demo', 'normal', ''],
            ['Agree on the page list', 'nour', '-24 days', true, 'Requirements', 'low', ''],
            ['Add demo data', null, '+6 days', false, 'Testing and demo', 'low', ''],                // nobody yet: Manage lists it
        ],
        'checklist' => [
            'Write the Phase 2 report' => [['Class diagram', true], ['Final ERD', false], ['Site map', false]],
            'Members page and invites' => [['Invite form', true], ['Copy link button', true], ['Cancel an invitation', false]],
        ],
        'comments' => [
            'Members page and invites' => [['sara', 'The copy button works now.'], ['omar', 'Can we show when the invitation expires?']],
            'Write the Phase 2 report' => [['nour', 'I can proofread it tomorrow evening.']],
        ],
        'materials' => [
            ['link', 'Design', 'Figma designs', 'https://www.figma.com/'],
            ['link', 'Code', 'Code repository', 'https://github.com/'],
            ['note', 'Meetings', 'Meeting 3 notes', "Sara finishes Members by Friday.\nOmar starts on Search.\nNext meeting: Sunday after the lecture."],
            ['note', null, 'Discussion checklist', "Laptop charged, XAMPP running.\nDemo data loaded.\nEach of us explains one page."],
        ],
    ],
    [
        'name' => 'Library database', 'status' => 'active', 'starts' => '-10 days', 'due' => '+20 days',
        'description' => 'Databases II project: design and build the database of a small library.',
        'team' => ['you', 'omar', 'mariam'],
        'requirements' => [['At least 8 tables, all in third normal form', false], ['10 sample queries with JOINs', false]],
        'phases' => [
            ['Requirements', 'What the library needs to keep track of.', '-10 days', '-3 days', 'done'],
            ['ERD', '', '-2 days', '+6 days', 'in_progress'],
            ['SQL scripts', '', '+7 days', '+20 days', 'not_started'],
        ],
        'tasks' => [
            ['Collect the requirements', 'omar', '-4 days', true, 'Requirements', 'normal', ''],
            ['Draw the ERD', 'omar', '+6 days 23:00', false, 'ERD', 'high', 'Books, copies, members, loans, fines.'],
            ['Write the SQL scripts', 'you', '+12 days', false, 'SQL scripts', 'normal', ''],
            ['Sample queries', 'mariam', null, false, 'SQL scripts', 'low', ''],
        ],
        'checklist' => [], 'comments' => [],
        'materials' => [['link', null, 'Case description', 'https://example.com/library-case']],
    ],
    [
        'name' => 'Networks lab report', 'status' => 'on_hold', 'starts' => null, 'due' => null,
        'description' => 'Waiting for the lab schedule.', 'team' => ['youssef'], 'requirements' => [], 'phases' => [],
        'tasks' => [['Book the lab', 'youssef', null, false, null, 'normal', '']],
        'checklist' => [], 'comments' => [], 'materials' => [],
    ],
    [
        'name' => 'Mobile app prototype', 'status' => 'done', 'starts' => '-60 days', 'due' => '-30 days',
        'description' => "Last term's project, kept for reference.", 'team' => ['sara', 'youssef'], 'requirements' => [], 'phases' => [],
        'tasks' => [['Screens in Figma', 'sara', '-40 days', true, null, 'normal', ''],
                    ['Present the prototype', 'youssef', '-31 days', true, null, 'normal', '']],
        'checklist' => [], 'comments' => [], 'materials' => [],
    ],
];
$taskCount = $phaseCount = 0;
foreach ($projects as $p) {
    $projectId = add('INSERT INTO projects (workspace_id, name, description, status, starts_on, due_on, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)',
                     [$workspaceId, $p['name'], $p['description'], $p['status'], $p['starts'] ? $day($p['starts']) : null,
                      $p['due'] ? $day($p['due']) : null, $sara]);
    foreach ($p['team'] as $who) {
        add('INSERT INTO project_members (project_id, user_id) VALUES (?, ?)', [$projectId, $people[$who]]);
    }
    foreach ($p['requirements'] as [$text, $met]) {
        add('INSERT INTO project_requirements (workspace_id, project_id, text, is_done, created_by) VALUES (?, ?, ?, ?, ?)',
            [$workspaceId, $projectId, $text, $met ? 1 : 0, $sara]);
    }
    $phaseIds = [];                                               // phase name => id, for the tasks below
    foreach ($p['phases'] as $position => [$phaseName, $goal, $from, $to, $phaseStatus]) {
        $phaseIds[$phaseName] = add('INSERT INTO phases (workspace_id, project_id, position, name, goal, starts_on, ends_on, status, created_by)
                                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$workspaceId, $projectId, $position + 1, $phaseName, $goal, $day($from), $day($to), $phaseStatus, $sara]);
        $phaseCount++;
    }
    foreach ($p['tasks'] as [$title, $who, $taskDue, $done, $phaseName, $priority, $taskText]) {
        $taskId = add('INSERT INTO tasks (workspace_id, project_id, phase_id, title, description, status, priority, assignee_id, due_at, created_by)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$workspaceId, $projectId, $phaseName ? $phaseIds[$phaseName] : null, $title, $taskText, $done ? 'done' : 'todo',
             $priority, $who ? $people[$who] : null, $taskDue ? $at($taskDue) : null, $sara]);
        $taskCount++;
        foreach ($p['checklist'][$title] ?? [] as [$step, $stepDone]) {
            add('INSERT INTO checklist_items (task_id, text, is_done, created_by) VALUES (?, ?, ?, ?)',
                [$taskId, $step, $stepDone ? 1 : 0, $sara]);
        }
        $comments = $p['comments'][$title] ?? [];
        foreach ($comments as $n => [$who, $text]) {                 // a few hours apart, oldest first
            add('INSERT INTO task_comments (workspace_id, task_id, body, created_by, created_at) VALUES (?, ?, ?, ?, ?)',
                [$workspaceId, $taskId, $text, $people[$who], date('Y-m-d H:i:s', strtotime('-' . (count($comments) - $n) . ' hours'))]);
        }
    }
    foreach ($p['materials'] as [$kind, $folder, $title, $content]) {
        add('INSERT INTO project_materials (workspace_id, project_id, kind, folder, title, url, body, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$workspaceId, $projectId, $kind, $folder, $title, $kind === 'link' ? $content : null, $kind === 'note' ? $content : null, $sara]);
    }
}

// 4. Manager notes and one waiting invitation (its link is never shown, so nobody can use it).
add('INSERT INTO manager_notes (workspace_id, body, created_by, created_at) VALUES (?, ?, ?, ?)',
    [$workspaceId, "Ask Dr. Hany about the discussion date.", $sara, $at('-2 days')]);
add('INSERT INTO manager_notes (workspace_id, body, created_by, created_at) VALUES (?, ?, ?, ?)',
    [$workspaceId, "Mariam has not signed in yet: check she got the invitation.", $people['youssef'], $at('-1 day')]);
add('INSERT INTO invitations (workspace_id, email, role, token_hash, invited_by, expires_at) VALUES (?, ?, ?, ?, ?, ?)',
    [$workspaceId, 'karim@demo.local', 'member', hash('sha256', bin2hex(random_bytes(32))), $sara, $at('+5 days')]);

db()->commit();

echo "Demo data added: 5 teammates, $courseCount courses, $itemCount items, " . count($projects) . " projects ($phaseCount phases), $taskCount tasks, 2 notes, 1 invitation.\n";
echo "Each teammate signs in with <name>@demo.local and the password " . DEMO_PASSWORD . " (for example sara@demo.local).\n";
echo "To remove it all: C:\\xampp\\php\\php.exe database\\demo.php remove\n";
