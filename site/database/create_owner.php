<?php
// Creates the FIRST account (the owner). Everyone else joins by invitation.
// Run inside the "site" folder:  C:\xampp\php\php.exe database\create_owner.php

require dirname(__DIR__) . '/app/bootstrap.php';

function ask(string $question): string
{
    echo $question . ': ';
    return trim((string) fgets(STDIN));
}

if (db()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
    exit("An account already exists. Invite more people on the Members page\n");
}

$workspace = ask('Workspace (team) name');
$name      = ask('Your name');
$email     = ask('Your email');
$password  = ask('Password (8+ characters, it WILL show on screen)');

$error = account_error($name, $password);
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
    $error = 'That is not a valid email.';
}
if ($workspace === '' || mb_strlen($workspace) > 100) {
    $error = 'Enter a workspace name (up to 100 characters).';
}
if ($error) {
    exit("$error Nothing was saved.\n");
}

db()->beginTransaction();
db()->prepare('INSERT INTO workspaces (name) VALUES (?)')->execute([$workspace]);
$workspaceId = db()->lastInsertId();
db()->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)')
    ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
db()->prepare("INSERT INTO workspace_members (workspace_id, user_id, role) VALUES (?, ?, 'owner')")
    ->execute([$workspaceId, db()->lastInsertId()]);
db()->commit();

echo "Owner created. Sign in at " . config('site_url') . "/login\n";
