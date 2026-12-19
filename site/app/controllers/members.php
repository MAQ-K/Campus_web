<?php
// The Members page: everyone sees the team; owner and admins manage it.
// Every query is filtered by $me['workspace_id'], so one team can never touch another.

function members_page(): void
{
    $me = require_login();

    $query = db()->prepare(
        "SELECT u.id, u.name, u.email, u.bio, u.avatar, m.role, m.joined_at
         FROM workspace_members m
         JOIN users u ON u.id = m.user_id
         WHERE m.workspace_id = ?
         ORDER BY FIELD(m.role, 'owner', 'admin', 'member'), u.name"
    );
    $query->execute([$me['workspace_id']]);
    $members = $query->fetchAll();

    $invites = [];                                       // only managers get the waiting invitations
    if (is_manager($me)) {
        $query = db()->prepare(
            'SELECT id, email, role, expires_at FROM invitations
             WHERE workspace_id = ? AND accepted_at IS NULL AND expires_at > ?
             ORDER BY id DESC'
        );
        $query->execute([$me['workspace_id'], date('Y-m-d H:i:s')]);
        $invites = $query->fetchAll();
    }

    // A new invitation link is shown ONE time, then removed from the session.
    $link = $_SESSION['invite_link'] ?? null;
    unset($_SESSION['invite_link']);

    view('members', ['title' => 'Members', 'me' => $me, 'members' => $members,
                     'invites' => $invites, 'link' => $link]);
}

function member_invite(): void
{
    verify_csrf();
    $me    = require_role('owner', 'admin');
    $email = trim(post('email'));
    $role  = post('role');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190 || !in_array($role, ['admin', 'member'], true)) {
        flash('Enter a valid email and choose a role.', 'error');
        redirect('/members');
    }

    $query = db()->prepare(
        'SELECT 1 FROM users u JOIN workspace_members m ON m.user_id = u.id
         WHERE m.workspace_id = ? AND u.email = ?'
    );
    $query->execute([$me['workspace_id'], $email]);
    if ($query->fetch()) {
        flash('That person is already in the team.', 'error');
        redirect('/members');
    }

    // A new invitation replaces an older unused one for the same email.
    db()->prepare('DELETE FROM invitations WHERE workspace_id = ? AND email = ? AND accepted_at IS NULL')
        ->execute([$me['workspace_id'], $email]);

    $token = bin2hex(random_bytes(32));                  // the secret that goes in the link
    db()->prepare('INSERT INTO invitations (workspace_id, email, role, token_hash, invited_by, expires_at)
                   VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$me['workspace_id'], $email, $role, hash('sha256', $token), $me['id'],
                   date('Y-m-d H:i:s', strtotime('+7 days'))]);

    $_SESSION['invite_link'] = config('site_url') . '/invite?token=' . $token;
    flash('Invitation created.');
    redirect('/members');
}

function invite_revoke(): void
{
    verify_csrf();
    $me = require_role('owner', 'admin');

    db()->prepare('DELETE FROM invitations WHERE id = ? AND workspace_id = ? AND accepted_at IS NULL')
        ->execute([(int) post('invite_id'), $me['workspace_id']]);

    flash('Invitation cancelled.');
    redirect('/members');
}

// The member with this id in MY workspace, or the "not found" page.
function find_member(array $me, int $userId): array
{
    $query = db()->prepare('SELECT user_id AS id, role FROM workspace_members WHERE workspace_id = ? AND user_id = ?');
    $query->execute([$me['workspace_id'], $userId]);
    return $query->fetch() ?: not_found();
}

// Invitations a person made stop working when they lose the right to invite.
function cancel_invites_by(array $me, int $userId): void
{
    db()->prepare('DELETE FROM invitations WHERE workspace_id = ? AND invited_by = ? AND accepted_at IS NULL')
        ->execute([$me['workspace_id'], $userId]);
}

function member_role(): void
{
    verify_csrf();
    $me     = require_role('owner', 'admin');
    $target = find_member($me, (int) post('user_id'));
    $role   = post('role');

    if (!can_change_role($me, $target) || !in_array($role, ['admin', 'member'], true)) {
        forbidden();
    }

    db()->prepare('UPDATE workspace_members SET role = ? WHERE workspace_id = ? AND user_id = ?')
        ->execute([$role, $me['workspace_id'], $target['id']]);
    if ($role === 'member') {
        cancel_invites_by($me, (int) $target['id']);
    }

    flash('Role updated.');
    redirect('/members');
}

function member_remove(): void
{
    verify_csrf();
    $me     = require_role('owner');
    $target = find_member($me, (int) post('user_id'));

    if (!can_remove($me, $target)) {
        forbidden();
    }

    // Only the membership is deleted. The account stays, so their future work keeps its author.
    db()->prepare('DELETE FROM workspace_members WHERE workspace_id = ? AND user_id = ?')
        ->execute([$me['workspace_id'], $target['id']]);
    cancel_invites_by($me, (int) $target['id']);

    // Their tasks go back to "Nobody", so someone else can be chosen.
    db()->prepare('UPDATE tasks SET assignee_id = NULL WHERE workspace_id = ? AND assignee_id = ?')
        ->execute([$me['workspace_id'], $target['id']]);

    // And they leave the teams of this workspace's projects.
    db()->prepare('DELETE pm FROM project_members pm JOIN projects p ON p.id = pm.project_id
                   WHERE p.workspace_id = ? AND pm.user_id = ?')
        ->execute([$me['workspace_id'], $target['id']]);

    flash('Member removed.');
    redirect('/members');
}
