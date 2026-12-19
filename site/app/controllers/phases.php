<?php
// The plan of a project: its phases (steps like Requirements, Design, Build) and its requirements
// (what the project is graded on). Everyone sees them; only the owner and admins change them.

function phase_statuses(): array
{
    return ['not_started' => 'Not started', 'in_progress' => 'In progress', 'done' => 'Done'];
}

function find_phase(array $me, int $id): array
{
    $query = db()->prepare('SELECT * FROM phases WHERE id = ? AND workspace_id = ?');
    $query->execute([$id, $me['workspace_id']]);
    return $query->fetch() ?: not_found();
}

// A project's phases in order, each with how many tasks it has and how many are done.
function project_phases(int $projectId): array
{
    $query = db()->prepare(
        "SELECT ph.*, COUNT(t.id) AS task_total, COALESCE(SUM(t.status = 'done'), 0) AS task_done
         FROM phases ph
         LEFT JOIN tasks t ON t.phase_id = ph.id
         WHERE ph.project_id = ?
         GROUP BY ph.id
         ORDER BY ph.position, ph.id"
    );
    $query->execute([$projectId]);
    return $query->fetchAll();
}

// The phase that is happening now: the first one in progress, else the first not started. Null when all are done.
function current_phase(array $phases): ?array
{
    foreach ($phases as $phase) {
        if ($phase['status'] === 'in_progress') {
            return $phase;
        }
    }
    foreach ($phases as $phase) {
        if ($phase['status'] === 'not_started') {
            return $phase;
        }
    }
    return null;
}

// Reads the phase form. Returns [the values, an error message or null].
function phase_input(): array
{
    $phase = [
        'name'      => trim(post('name')),
        'goal'      => trim(str_replace("\r\n", "\n", post('goal'))),
        'starts_on' => post('starts_on'),
        'ends_on'   => post('ends_on'),
        'status'    => post('status'),
    ];

    $error = null;
    if ($phase['name'] === '' || mb_strlen($phase['name']) > 150) {
        $error = 'Enter a phase name (up to 150 characters).';
    } elseif (mb_strlen($phase['goal']) > 2000) {
        $error = 'The goal can be up to 2000 characters.';
    } elseif (($phase['starts_on'] !== '' && !valid_date($phase['starts_on'], 'Y-m-d'))
              || ($phase['ends_on'] !== '' && !valid_date($phase['ends_on'], 'Y-m-d'))) {
        $error = 'Enter real dates, or leave them empty.';
    } elseif ($phase['starts_on'] !== '' && $phase['ends_on'] !== '' && $phase['ends_on'] < $phase['starts_on']) {
        $error = 'The end cannot be before the start.';
    } elseif (!isset(phase_statuses()[$phase['status']])) {
        $error = 'Choose a status.';
    }
    return [$phase, $error];
}

function phase_create(): void
{
    verify_csrf();
    $me      = require_role('owner', 'admin');
    $project = find_project($me, (int) post('project_id'));
    [$phase, $error] = phase_input();

    if ($error) {
        show_project($me, $project, 'phase', $phase, $error);
        return;
    }

    // A new phase goes last: its position is one more than the biggest so far.
    $query = db()->prepare('SELECT COALESCE(MAX(position), 0) + 1 FROM phases WHERE project_id = ?');
    $query->execute([$project['id']]);

    db()->prepare('INSERT INTO phases (workspace_id, project_id, position, name, goal, starts_on, ends_on, status, created_by)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$me['workspace_id'], $project['id'], $query->fetchColumn(), $phase['name'], $phase['goal'],
                   $phase['starts_on'] ?: null, $phase['ends_on'] ?: null, $phase['status'], $me['id']]);

    flash('Phase added.');
    redirect('/project?id=' . $project['id'] . '#phases');
}

function phase_edit_page(): void
{
    $me    = require_role('owner', 'admin');
    $phase = find_phase($me, (int) ($_GET['id'] ?? 0));
    view('phase_edit', ['title' => 'Edit phase', 'phase' => $phase, 'old' => $phase, 'error' => null]);
}

function phase_update(): void
{
    verify_csrf();
    $me    = require_role('owner', 'admin');
    $phase = find_phase($me, (int) post('id'));
    [$new, $error] = phase_input();

    if ($error) {
        view('phase_edit', ['title' => 'Edit phase', 'phase' => $phase, 'old' => $new, 'error' => $error]);
        return;
    }

    db()->prepare('UPDATE phases SET name = ?, goal = ?, starts_on = ?, ends_on = ?, status = ? WHERE id = ? AND workspace_id = ?')
        ->execute([$new['name'], $new['goal'], $new['starts_on'] ?: null, $new['ends_on'] ?: null, $new['status'],
                   $phase['id'], $me['workspace_id']]);

    flash('Phase saved.');
    redirect('/project?id=' . $phase['project_id'] . '#phases');
}

// Moves a phase one place up (dir=up) or down (dir=down) by swapping it with its neighbour.
// Then every phase is numbered again 1, 2, 3..., so two phases can never end up with the same position.
function phase_move(): void
{
    verify_csrf();
    $me     = require_role('owner', 'admin');
    $phase  = find_phase($me, (int) post('id'));
    $phases = project_phases((int) $phase['project_id']);

    $here  = array_search($phase['id'], array_column($phases, 'id'));
    $there = post('dir') === 'up' ? $here - 1 : $here + 1;
    if (isset($phases[$there])) {
        [$phases[$here], $phases[$there]] = [$phases[$there], $phases[$here]];
        $save = db()->prepare('UPDATE phases SET position = ? WHERE id = ?');
        foreach ($phases as $number => $each) {
            $save->execute([$number + 1, $each['id']]);
        }
    }
    redirect('/project?id=' . $phase['project_id'] . '#phases');
}

// Deletes the phase. Its tasks stay; they just have no phase any more (ON DELETE SET NULL).
function phase_delete(): void
{
    verify_csrf();
    $me    = require_role('owner', 'admin');
    $phase = find_phase($me, (int) post('id'));

    db()->prepare('DELETE FROM phases WHERE id = ? AND workspace_id = ?')->execute([$phase['id'], $me['workspace_id']]);

    flash('Phase deleted. Its tasks are kept, with no phase.');
    redirect('/project?id=' . $phase['project_id'] . '#phases');
}

// ---- Requirements: a checklist of what the project is graded on ----------------------------------

function find_requirement(array $me, int $id): array
{
    $query = db()->prepare('SELECT * FROM project_requirements WHERE id = ? AND workspace_id = ?');
    $query->execute([$id, $me['workspace_id']]);
    return $query->fetch() ?: not_found();
}

function requirement_create(): void
{
    verify_csrf();
    $me      = require_role('owner', 'admin');
    $project = find_project($me, (int) post('project_id'));
    $text    = trim(post('text'));

    if ($text === '' || mb_strlen($text) > 300) {
        flash('Write the requirement (up to 300 characters).', 'error');
    } else {
        db()->prepare('INSERT INTO project_requirements (workspace_id, project_id, text, created_by) VALUES (?, ?, ?, ?)')
            ->execute([$me['workspace_id'], $project['id'], $text, $me['id']]);
    }
    redirect('/project?id=' . $project['id'] . '#requirements');
}

// done=1 ticks it, done=0 unticks it. The value is sent, not flipped, so a double click changes nothing.
function requirement_toggle(): void
{
    verify_csrf();
    $me          = require_role('owner', 'admin');
    $requirement = find_requirement($me, (int) post('id'));

    db()->prepare('UPDATE project_requirements SET is_done = ? WHERE id = ?')
        ->execute([post('done') === '1' ? 1 : 0, $requirement['id']]);
    redirect('/project?id=' . $requirement['project_id'] . '#requirements');
}

function requirement_delete(): void
{
    verify_csrf();
    $me          = require_role('owner', 'admin');
    $requirement = find_requirement($me, (int) post('id'));

    db()->prepare('DELETE FROM project_requirements WHERE id = ?')->execute([$requirement['id']]);
    redirect('/project?id=' . $requirement['project_id'] . '#requirements');
}
