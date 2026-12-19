<?php
// Projects: everyone reads; owner and admins add, edit, archive and delete.
// The Project page itself (show_project) gathers everything one project has: its team, requirements,
// phases, tasks, materials and a month calendar. The parts are changed by phases.php, tasks.php and materials.php.

function project_statuses(): array
{
    return ['active' => 'Active', 'on_hold' => 'On hold', 'done' => 'Done'];
}

function find_project(array $me, int $id): array
{
    $query = db()->prepare('SELECT * FROM projects WHERE id = ? AND workspace_id = ?');
    $query->execute([$id, $me['workspace_id']]);
    return $query->fetch() ?: not_found();
}

// Reads the project form. Returns [the values, an error message or null].
function project_input(array $me): array
{
    $project = [
        'name'        => trim(post('name')),
        'description' => trim(str_replace("\r\n", "\n", post('description'))),
        'status'      => post('status'),
        'starts_on'   => post('starts_on'),
        'due_on'      => post('due_on'),
        // The ticked team boxes. Only ids of people in MY team are kept: the form can be forged.
        'team'        => array_values(array_intersect(
            array_map('intval', array_column(team_members($me), 'id')),
            array_map('intval', is_array($_POST['team'] ?? null) ? $_POST['team'] : [])
        )),
    ];

    $error = null;
    if ($project['name'] === '' || mb_strlen($project['name']) > 150) {
        $error = 'Enter a project name (up to 150 characters).';
    } elseif (mb_strlen($project['description']) > 5000) {
        $error = 'The description can be up to 5000 characters.';
    } elseif (!isset(project_statuses()[$project['status']])) {
        $error = 'Choose a status.';
    } elseif (($project['starts_on'] !== '' && !valid_date($project['starts_on'], 'Y-m-d'))
              || ($project['due_on'] !== '' && !valid_date($project['due_on'], 'Y-m-d'))) {
        $error = 'Enter real dates, or leave them empty.';
    } elseif ($project['starts_on'] !== '' && $project['due_on'] !== '' && $project['due_on'] < $project['starts_on']) {
        $error = 'The due date cannot be before the start date.';   // 'Y-m-d' text compares like dates
    }
    return [$project, $error];
}

// The people on a project's team who are still in the workspace (a removed member drops off).
function project_team(array $me, int $projectId): array
{
    $query = db()->prepare(
        'SELECT u.id, u.name, u.avatar FROM project_members pm
         JOIN users u ON u.id = pm.user_id
         JOIN workspace_members m ON m.user_id = u.id AND m.workspace_id = ?
         WHERE pm.project_id = ?
         ORDER BY u.name'
    );
    $query->execute([$me['workspace_id'], $projectId]);
    return $query->fetchAll();
}

// Replaces the team: delete the old rows, add one row per ticked person.
function save_project_team(int $projectId, array $userIds): void
{
    db()->prepare('DELETE FROM project_members WHERE project_id = ?')->execute([$projectId]);
    $add = db()->prepare('INSERT INTO project_members (project_id, user_id) VALUES (?, ?)');
    foreach ($userIds as $userId) {
        $add->execute([$projectId, $userId]);
    }
}

// Every project of a workspace, with how many tasks it has, how many are done, and how many are overdue.
// Used by the Projects page and by Home (both show the same cards).
function project_list(int $workspaceId): array
{
    $query = db()->prepare(
        "SELECT p.id, p.name, p.status, p.due_on, p.archived_at,
                COUNT(t.id) AS tasks,
                COALESCE(SUM(t.status = 'done'), 0) AS done,
                COALESCE(SUM(t.status = 'todo' AND t.due_at < ?), 0) AS late
         FROM projects p
         LEFT JOIN tasks t ON t.project_id = p.id
         WHERE p.workspace_id = ?
         GROUP BY p.id
         ORDER BY p.due_on IS NULL, p.due_on, p.name"
    );
    $query->execute([date('Y-m-d H:i:s'), $workspaceId]);
    return $query->fetchAll();
}

function show_projects(array $me, array $old = [], ?string $error = null): void
{
    $all = project_list((int) $me['workspace_id']);
    view('projects', ['title' => 'Projects', 'me' => $me, 'members' => team_members($me),
                      'projects' => array_filter($all, fn ($p) => $p['archived_at'] === null),
                      'archived' => array_filter($all, fn ($p) => $p['archived_at'] !== null),
                      'old' => $old ?: ['team' => [(int) $me['id']]], 'error' => $error]);
}

function projects_page(): void
{
    show_projects(require_login());
}

function project_create(): void
{
    verify_csrf();
    $me = require_role('owner', 'admin');
    [$project, $error] = project_input($me);

    if ($error) {
        show_projects($me, $project, $error);
        return;
    }

    db()->prepare('INSERT INTO projects (workspace_id, name, description, status, starts_on, due_on, created_by)
                   VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([$me['workspace_id'], $project['name'], $project['description'], $project['status'],
                   $project['starts_on'] ?: null, $project['due_on'] ?: null, $me['id']]);
    $id = (int) db()->lastInsertId();
    save_project_team($id, $project['team']);

    flash('Project added. Plan its phases next.');
    redirect('/project?id=' . $id);
}

function project_edit_page(): void
{
    $me      = require_role('owner', 'admin');
    $project = find_project($me, (int) ($_GET['id'] ?? 0));
    $old     = $project + ['team' => array_map('intval', array_column(project_team($me, (int) $project['id']), 'id'))];
    view('project_edit', ['title' => 'Edit project', 'project' => $project, 'members' => team_members($me),
                          'old' => $old, 'error' => null]);
}

function project_update(): void
{
    verify_csrf();
    $me      = require_role('owner', 'admin');
    $project = find_project($me, (int) post('id'));
    [$new, $error] = project_input($me);

    if ($error) {
        view('project_edit', ['title' => 'Edit project', 'project' => $project, 'members' => team_members($me),
                              'old' => $new, 'error' => $error]);
        return;
    }

    db()->prepare('UPDATE projects SET name = ?, description = ?, status = ?, starts_on = ?, due_on = ?
                   WHERE id = ? AND workspace_id = ?')
        ->execute([$new['name'], $new['description'], $new['status'], $new['starts_on'] ?: null,
                   $new['due_on'] ?: null, $project['id'], $me['workspace_id']]);
    save_project_team((int) $project['id'], $new['team']);

    flash('Project saved.');
    redirect('/project?id=' . $project['id']);
}

// Archive (archive=1) hides a project from Home and the project list; archive=0 brings it back.
// Nothing is deleted. The value is sent, not flipped, so pressing twice changes nothing.
function project_archive(): void
{
    verify_csrf();
    $me      = require_role('owner', 'admin');
    $project = find_project($me, (int) post('id'));
    $archive = post('archive') === '1';

    db()->prepare('UPDATE projects SET archived_at = ? WHERE id = ? AND workspace_id = ?')
        ->execute([$archive ? date('Y-m-d H:i:s') : null, $project['id'], $me['workspace_id']]);

    flash($archive ? 'Project archived. It is hidden from Home; restore it any time.' : 'Project restored.');
    redirect('/project?id=' . $project['id']);
}

function project_delete(): void
{
    verify_csrf();
    $me      = require_role('owner', 'admin');
    $project = find_project($me, (int) post('id'));

    // The database deletes the rows that belong to the project (tasks, phases, materials... ON DELETE CASCADE),
    // but it cannot delete uploaded files from the disk, so we do that first.
    delete_stored_files('SELECT file_name FROM project_materials WHERE project_id = ? AND file_name IS NOT NULL',
                          [$project['id']]);
    db()->prepare('DELETE FROM projects WHERE id = ? AND workspace_id = ?')
        ->execute([$project['id'], $me['workspace_id']]);

    flash('Project deleted.');
    redirect('/projects');
}

// ---- The Project page ----------------------------------------------------------------------------

function project_page(): void
{
    $me = require_login();
    show_project($me, find_project($me, (int) ($_GET['id'] ?? 0)));
}

// Draws the Project page. $form names the add form that failed ('task', 'phase', 'link'...), so the page
// opens that form again with what was typed ($old) and the error message.
function show_project(array $me, array $project, string $form = '', array $old = [], ?string $error = null): void
{
    $id = (int) $project['id'];
    $ws = (int) $me['workspace_id'];

    // Tasks with their person, phase and checklist counts. Open first, then high priority, then by date.
    $query = db()->prepare(
        'SELECT t.*, u.name AS assignee_name, u.avatar AS assignee_avatar, ph.name AS phase_name,
                (SELECT COUNT(*) FROM checklist_items c WHERE c.task_id = t.id) AS check_total,
                (SELECT COUNT(*) FROM checklist_items c WHERE c.task_id = t.id AND c.is_done = 1) AS check_done
         FROM tasks t
         LEFT JOIN users u ON u.id = t.assignee_id
         LEFT JOIN phases ph ON ph.id = t.phase_id
         WHERE t.project_id = ? AND t.workspace_id = ?
         ORDER BY t.status, t.priority DESC, t.due_at IS NULL, t.due_at, t.id'
    );
    $query->execute([$id, $ws]);
    $tasks = $query->fetchAll();

    $query = db()->prepare('SELECT * FROM project_requirements WHERE project_id = ? AND workspace_id = ? ORDER BY id');
    $query->execute([$id, $ws]);
    $requirements = $query->fetchAll();

    // Materials: "General" (no folder) first, then the folders A to Z.
    $query = db()->prepare(
        'SELECT m.*, u.name AS author FROM project_materials m
         LEFT JOIN users u ON u.id = m.created_by
         WHERE m.project_id = ? AND m.workspace_id = ?
         ORDER BY m.folder IS NOT NULL, m.folder, m.title'
    );
    $query->execute([$id, $ws]);
    $materials = $query->fetchAll();

    // The add-task form can be opened already filled in: "+ New" under a person or a phase links here
    // with ?assignee=5 or ?phase=3.
    if ($form === '' && (isset($_GET['assignee']) || isset($_GET['phase']))) {
        $form = 'task';
        $old  = ['assignee_id' => (string) (int) ($_GET['assignee'] ?? ''), 'phase_id' => (string) (int) ($_GET['phase'] ?? '')];
    }

    view('project', ['title' => $project['name'], 'me' => $me, 'project' => $project,
                     'team' => project_team($me, $id), 'phases' => project_phases($id),
                     'tasks' => $tasks, 'requirements' => $requirements, 'materials' => $materials,
                     'members' => team_members($me), 'calendar' => project_calendar($project, $tasks),
                     'form' => $form, 'old' => $old, 'error' => $error]);
}

// The month calendar on the Project page: which tasks are due on which day of one month.
// ?month=2026-12 picks the month; without it, this month. Weeks start on Monday.
function project_calendar(array $project, array $tasks): array
{
    $asked = $_GET['month'] ?? '';
    $month = is_string($asked) && valid_date($asked, 'Y-m')
        ? new DateTime($asked . '-01')
        : new DateTime('first day of this month');
    $month->setTime(0, 0);

    $start = (clone $month)->modify('monday this week');                           // first square of the grid
    $end   = (clone $month)->modify('last day of this month')->modify('sunday this week')->modify('+1 day');

    // 'Y-m-d' => list of entries. A task shows on the day it is due; the project's own due date too.
    $days = [];
    foreach ($tasks as $task) {
        if ($task['due_at']) {
            $days[date('Y-m-d', strtotime($task['due_at']))][] = $task;
        }
    }
    if ($project['due_on']) {
        $days[$project['due_on']][] = ['id' => 0, 'title' => 'Project due', 'status' => $project['status'] === 'done' ? 'done' : 'todo',
                                       'due_at' => $project['due_on'] . ' 23:59:00'];
    }
    return ['month' => $month, 'start' => $start, 'end' => $end, 'days' => $days];
}
