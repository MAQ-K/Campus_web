<?php
// Tasks inside a project, the Task page, a task's checklist and its comments.
// Managers (owner and admins) add, edit and delete tasks and checklist lines.
// Only the person a task is assigned to ticks it, and its checklist lines (can_tick).
// Everyone in the team can comment; a comment is deleted by its writer or a manager.

function task_priorities(): array
{
    return ['low' => 'Low', 'normal' => 'Normal', 'high' => 'High'];
}

function find_task(array $me, int $id): array
{
    $query = db()->prepare('SELECT * FROM tasks WHERE id = ? AND workspace_id = ?');
    $query->execute([$id, $me['workspace_id']]);
    return $query->fetch() ?: not_found();
}

// The people in my workspace, for the "assigned to" list and the project team boxes.
function team_members(array $me): array
{
    $query = db()->prepare(
        'SELECT u.id, u.name, u.avatar FROM users u
         JOIN workspace_members m ON m.user_id = u.id
         WHERE m.workspace_id = ?
         ORDER BY u.name'
    );
    $query->execute([$me['workspace_id']]);
    return $query->fetchAll();
}

// Reads the task form. Returns [the values, an error message or null].
// $projectId: the phase must be one of THIS project's phases (the list in the form can be forged).
function task_input(array $me, int $projectId): array
{
    $task = [
        'title'       => trim(post('title')),
        'description' => trim(str_replace("\r\n", "\n", post('description'))),
        'assignee_id' => post('assignee_id'),
        'phase_id'    => post('phase_id'),
        'priority'    => post('priority') ?: 'normal',
        'due_at'      => post('due_at'),
    ];

    // Keep only the number: a forged "5abc" becomes "5", the same value we check below and save.
    // '' (or 0) means "nobody" / "no phase".
    foreach (['assignee_id', 'phase_id'] as $field) {
        $task[$field] = (int) $task[$field] > 0 ? (string) (int) $task[$field] : '';
    }

    $error = null;
    if ($task['title'] === '' || mb_strlen($task['title']) > 200) {
        $error = 'Enter a task title (up to 200 characters).';
    } elseif (mb_strlen($task['description']) > 5000) {
        $error = 'The description can be up to 5000 characters.';
    } elseif ($task['assignee_id'] !== ''
              && !in_array((int) $task['assignee_id'], array_column(team_members($me), 'id'), false)) {
        $error = 'Choose someone from your team.';     // the list in the form can be forged
    } elseif ($task['phase_id'] !== ''
              && !in_array((int) $task['phase_id'], array_column(project_phases($projectId), 'id'), false)) {
        $error = 'Choose a phase of this project.';
    } elseif (!isset(task_priorities()[$task['priority']])) {
        $error = 'Choose a priority.';
    } elseif ($task['due_at'] !== '' && !valid_date($task['due_at'], 'Y-m-d\TH:i')) {
        $error = 'Enter a real date and time.';
    }
    return [$task, $error];
}

function task_create(): void
{
    verify_csrf();
    $me      = require_role('owner', 'admin');
    $project = find_project($me, (int) post('project_id'));
    [$task, $error] = task_input($me, (int) $project['id']);

    if ($error) {
        show_project($me, $project, 'task', $task, $error);
        return;
    }

    db()->prepare('INSERT INTO tasks (workspace_id, project_id, phase_id, title, description, priority, assignee_id, due_at, created_by)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$me['workspace_id'], $project['id'], $task['phase_id'] ?: null, $task['title'], $task['description'],
                   $task['priority'], $task['assignee_id'] ?: null, due_for_database($task['due_at']), $me['id']]);

    flash('Task added.');
    redirect('/project?id=' . $project['id'] . '#tasks');
}

// GET /task?id=5: one task with its details, checklist and comments.
function task_page(): void
{
    $me = require_login();

    $query = db()->prepare(
        'SELECT t.*, u.name AS assignee_name, ph.name AS phase_name, a.name AS author
         FROM tasks t
         LEFT JOIN users u ON u.id = t.assignee_id
         LEFT JOIN phases ph ON ph.id = t.phase_id
         LEFT JOIN users a ON a.id = t.created_by
         WHERE t.id = ? AND t.workspace_id = ?'
    );
    $query->execute([(int) ($_GET['id'] ?? 0), $me['workspace_id']]);
    $task = $query->fetch() ?: not_found();

    $query = db()->prepare('SELECT * FROM checklist_items WHERE task_id = ? ORDER BY id');
    $query->execute([$task['id']]);
    $checklist = $query->fetchAll();

    $query = db()->prepare(
        'SELECT c.*, u.name, u.avatar FROM task_comments c
         JOIN users u ON u.id = c.created_by
         WHERE c.task_id = ? AND c.workspace_id = ?
         ORDER BY c.id'
    );
    $query->execute([$task['id'], $me['workspace_id']]);

    view('task', ['title' => $task['title'], 'me' => $me, 'task' => $task,
                  'project' => find_project($me, (int) $task['project_id']),
                  'checklist' => $checklist, 'comments' => $query->fetchAll()]);
}

function task_edit_page(): void
{
    $me   = require_role('owner', 'admin');
    $task = find_task($me, (int) ($_GET['id'] ?? 0));
    $old  = $task;
    $old['due_at'] = $task['due_at'] ? date('Y-m-d\TH:i', strtotime($task['due_at'])) : '';

    view('task_edit', ['title' => 'Edit task', 'task' => $task, 'members' => team_members($me),
                       'phases' => project_phases((int) $task['project_id']), 'old' => $old, 'error' => null]);
}

function task_update(): void
{
    verify_csrf();
    $me   = require_role('owner', 'admin');
    $task = find_task($me, (int) post('id'));
    [$new, $error] = task_input($me, (int) $task['project_id']);

    if ($error) {
        view('task_edit', ['title' => 'Edit task', 'task' => $task, 'members' => team_members($me),
                           'phases' => project_phases((int) $task['project_id']), 'old' => $new, 'error' => $error]);
        return;
    }

    db()->prepare('UPDATE tasks SET title = ?, description = ?, phase_id = ?, priority = ?, assignee_id = ?, due_at = ?
                   WHERE id = ? AND workspace_id = ?')
        ->execute([$new['title'], $new['description'], $new['phase_id'] ?: null, $new['priority'],
                   $new['assignee_id'] ?: null, due_for_database($new['due_at']), $task['id'], $me['workspace_id']]);

    flash('Task saved.');
    redirect('/task?id=' . $task['id']);
}

function task_delete(): void
{
    verify_csrf();
    $me   = require_role('owner', 'admin');
    $task = find_task($me, (int) post('id'));

    db()->prepare('DELETE FROM tasks WHERE id = ? AND workspace_id = ?')    // its checklist and comments go too
        ->execute([$task['id'], $me['workspace_id']]);

    flash('Task deleted.');
    redirect('/project?id=' . $task['project_id'] . '#tasks');
}

// Ticks a task (status=done) or opens it again (status=todo). back=task returns to the Task page.
function task_tick(): void
{
    verify_csrf();
    $me   = require_login();
    $task = find_task($me, (int) post('id'));

    if (!can_tick($me, $task)) {
        forbidden();
    }

    $status = post('status') === 'done' ? 'done' : 'todo';
    db()->prepare('UPDATE tasks SET status = ? WHERE id = ? AND workspace_id = ?')
        ->execute([$status, $task['id'], $me['workspace_id']]);

    redirect(post('back') === 'task' ? '/task?id=' . $task['id'] : '/project?id=' . $task['project_id'] . '#task-' . $task['id']);
}

// ---- Checklist: small steps inside one task ------------------------------------------------------

// One checklist line, only if its task is in my workspace.
function find_check(array $me, int $id): array
{
    $query = db()->prepare(
        'SELECT c.*, t.assignee_id FROM checklist_items c
         JOIN tasks t ON t.id = c.task_id
         WHERE c.id = ? AND t.workspace_id = ?'
    );
    $query->execute([$id, $me['workspace_id']]);
    return $query->fetch() ?: not_found();
}

function check_create(): void
{
    verify_csrf();
    $me   = require_role('owner', 'admin');
    $task = find_task($me, (int) post('task_id'));
    $text = trim(post('text'));

    if ($text === '' || mb_strlen($text) > 300) {
        flash('Write the step (up to 300 characters).', 'error');
    } else {
        db()->prepare('INSERT INTO checklist_items (task_id, text, created_by) VALUES (?, ?, ?)')
            ->execute([$task['id'], $text, $me['id']]);
    }
    redirect('/task?id=' . $task['id'] . '#checklist');
}

// Like the task itself, only the person it is assigned to ticks a line. done=1 ticks, done=0 unticks.
function check_toggle(): void
{
    verify_csrf();
    $me    = require_login();
    $check = find_check($me, (int) post('id'));

    if (!can_tick($me, $check)) {               // $check carries its task's assignee_id
        forbidden();
    }

    db()->prepare('UPDATE checklist_items SET is_done = ? WHERE id = ?')->execute([post('done') === '1' ? 1 : 0, $check['id']]);
    redirect('/task?id=' . $check['task_id'] . '#checklist');
}

function check_delete(): void
{
    verify_csrf();
    $me    = require_role('owner', 'admin');
    $check = find_check($me, (int) post('id'));

    db()->prepare('DELETE FROM checklist_items WHERE id = ?')->execute([$check['id']]);
    redirect('/task?id=' . $check['task_id'] . '#checklist');
}

// ---- Comments under a task --------------------------------------------------------------------------

function comment_create(): void
{
    verify_csrf();
    $me   = require_login();                     // every member may comment
    $task = find_task($me, (int) post('task_id'));
    $body = trim(str_replace("\r\n", "\n", post('body')));

    if ($body === '' || mb_strlen($body) > 2000) {
        flash('Write a comment (up to 2000 characters).', 'error');
        redirect('/task?id=' . $task['id'] . '#comments');
    }

    db()->prepare('INSERT INTO task_comments (workspace_id, task_id, body, created_by) VALUES (?, ?, ?, ?)')
        ->execute([$me['workspace_id'], $task['id'], $body, $me['id']]);
    redirect('/task?id=' . $task['id'] . '#comment-' . db()->lastInsertId());
}

function comment_delete(): void
{
    verify_csrf();
    $me    = require_login();
    $query = db()->prepare('SELECT * FROM task_comments WHERE id = ? AND workspace_id = ?');
    $query->execute([(int) post('id'), $me['workspace_id']]);
    $comment = $query->fetch() ?: not_found();

    if (!can_delete_item($me, $comment)) {       // your own comment, or you are a manager
        forbidden();
    }

    db()->prepare('DELETE FROM task_comments WHERE id = ?')->execute([$comment['id']]);
    flash('Comment deleted.');
    redirect('/task?id=' . $comment['task_id'] . '#comments');
}
