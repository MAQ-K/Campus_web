<?php
// The Manager dashboard: owner and admins only. Every function here starts with require_role().

function manage_page(): void
{
    $me = require_role('owner', 'admin');            // anyone else gets the 403 page
    $ws = (int) $me['workspace_id'];

    $week    = upcoming($ws, 7);
    $overdue = array_filter($week, fn ($d) => is_past($d['due_at']));
    $dueSoon = array_filter($week, fn ($d) => !is_past($d['due_at']));

    $query = db()->prepare(
        "SELECT t.title, p.id AS project_id, p.name AS project
         FROM tasks t JOIN projects p ON p.id = t.project_id
         WHERE t.workspace_id = ? AND t.status = 'todo' AND t.assignee_id IS NULL AND p.archived_at IS NULL
         ORDER BY p.name, t.id"
    );
    $query->execute([$ws]);
    $unassigned = $query->fetchAll();

    $query = db()->prepare(
        'SELECT c.id, c.code, c.name FROM courses c
         LEFT JOIN course_items i ON i.course_id = c.id
         WHERE c.workspace_id = ? AND i.id IS NULL
         ORDER BY c.code'
    );
    $query->execute([$ws]);
    $emptyCourses = $query->fetchAll();

    // Each member with their task counts.
    $query = db()->prepare(
        "SELECT u.id, u.name, u.avatar, u.last_seen_at, m.role,
                COALESCE(SUM(t.status = 'todo'), 0) AS open_tasks,
                COALESCE(SUM(t.status = 'done'), 0) AS done_tasks
         FROM workspace_members m
         JOIN users u ON u.id = m.user_id
         LEFT JOIN tasks t ON t.assignee_id = u.id AND t.workspace_id = m.workspace_id
         WHERE m.workspace_id = ?
         GROUP BY u.id, m.role
         ORDER BY u.name"
    );
    $query->execute([$ws]);
    $team = $query->fetchAll();

    $today       = date('Y-m-d');
    $activeToday = count(array_filter($team, fn ($m) => str_starts_with((string) $m['last_seen_at'], $today)));

    $query = db()->prepare(
        'SELECT n.id, n.body, n.created_at, u.name AS author
         FROM manager_notes n LEFT JOIN users u ON u.id = n.created_by
         WHERE n.workspace_id = ? ORDER BY n.id DESC'
    );
    $query->execute([$ws]);

    view('manage', ['title' => 'Manage', 'me' => $me, 'overdue' => $overdue, 'dueSoon' => $dueSoon,
                    'activeToday' => $activeToday, 'unassigned' => $unassigned, 'emptyCourses' => $emptyCourses,
                    'team' => $team, 'notes' => $query->fetchAll()]);
}

function note_create(): void
{
    verify_csrf();
    $me   = require_role('owner', 'admin');
    $body = trim(str_replace("\r\n", "\n", post('body')));

    if ($body === '' || mb_strlen($body) > 500) {
        flash('Write a note of up to 500 characters.', 'error');
        redirect('/manage');
    }

    db()->prepare('INSERT INTO manager_notes (workspace_id, body, created_by, created_at) VALUES (?, ?, ?, ?)')
        ->execute([$me['workspace_id'], $body, $me['id'], date('Y-m-d H:i:s')]);

    flash('Note added.');
    redirect('/manage');
}

function note_delete(): void
{
    verify_csrf();
    $me = require_role('owner', 'admin');

    db()->prepare('DELETE FROM manager_notes WHERE id = ? AND workspace_id = ?')
        ->execute([(int) post('id'), $me['workspace_id']]);

    flash('Note deleted.');
    redirect('/manage');
}
