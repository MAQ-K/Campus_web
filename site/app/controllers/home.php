<?php
// A controller is a plain function: it gathers the data a page needs, then calls view().

// Deadlines of one workspace up to $days ahead, from two places: course items and open tasks.
// A task that is past its date and not done is included too (it is overdue).
// Only tasks of ACTIVE projects count: a project that is done, on hold or archived has no deadlines.
function upcoming(int $workspaceId, int $days): array
{
    $now   = date('Y-m-d H:i:s');
    $until = date('Y-m-d H:i:s', strtotime("+$days days"));

    $query = db()->prepare(
        "SELECT 'course' AS kind, i.title, i.due_at, c.code AS source, CONCAT('/course?id=', c.id) AS link
         FROM course_items i JOIN courses c ON c.id = i.course_id
         WHERE i.workspace_id = ? AND i.due_at >= ? AND i.due_at <= ?
         UNION ALL
         SELECT 'task', t.title, t.due_at, p.name, CONCAT('/task?id=', t.id)
         FROM tasks t JOIN projects p ON p.id = t.project_id
         WHERE t.workspace_id = ? AND t.status = 'todo' AND p.status = 'active' AND p.archived_at IS NULL AND t.due_at <= ?
         ORDER BY due_at"
    );
    $query->execute([$workspaceId, $now, $until, $workspaceId, $until]);
    return $query->fetchAll();
}

// Is this deadline already in the past?
function is_past(string $dueAt): bool
{
    return strtotime($dueAt) < time();
}

function home_page(): void
{
    $me = require_login();
    $ws = (int) $me['workspace_id'];

    $query = db()->prepare(
        "SELECT t.id, t.title, t.due_at, p.id AS project_id, p.name AS project
         FROM tasks t JOIN projects p ON p.id = t.project_id
         WHERE t.workspace_id = ? AND t.assignee_id = ? AND t.status = 'todo' AND p.archived_at IS NULL
         ORDER BY t.due_at IS NULL, t.due_at"
    );
    $query->execute([$ws, $me['id']]);
    $myTasks = $query->fetchAll();

    // Only the active projects that are not archived: the same cards as the Projects page.
    $projects = array_filter(project_list($ws), fn ($project) => $project['status'] === 'active' && $project['archived_at'] === null);

    // 'home' => true tells the layout to float the top bar over the full-screen hero picture.
    view('home', ['title' => 'Home', 'home' => true, 'me' => $me, 'myTasks' => $myTasks,
                  'deadlines' => upcoming($ws, 14), 'projects' => $projects, 'courses' => course_list($ws)]);
}
