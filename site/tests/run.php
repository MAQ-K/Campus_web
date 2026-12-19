<?php
// Automated tests. They act like a browser: they send real requests to the running site and
// check the answers. Run inside the "site" folder, with Apache and MySQL started:
//     C:\xampp\php\php.exe tests\run.php
// They work only with their own temporary teams (names and emails starting with "zz-") and
// delete them at the end. Your data is not touched.

require dirname(__DIR__) . '/app/bootstrap.php';

if (!$debug) {
    exit("Tests only run on a development computer (APP_DEBUG = true).\n");
}

const PASSWORD = 'testpass123';
$passed  = 0;
$failed  = 0;
$cookies = [];                                   // one "browser" per person: $cookies['owner'] ...

// ---- Small tools ------------------------------------------------------------

function check(string $what, bool $ok): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? '  PASS  ' : '  FAIL  ') . $what . "\n";
}

// Sends one request as $who and returns ['code' => 200, 'body' => '...', 'to' => redirect address].
function request(string $who, string $method, string $path, $body = '', string $type = 'application/x-www-form-urlencoded'): array
{
    global $cookies;
    $headers = "Connection: close\r\n";
    if (isset($cookies[$who])) {
        $headers .= "Cookie: {$cookies[$who]}\r\n";
    }
    if ($method === 'POST') {
        $headers .= "Content-Type: $type\r\n";
    }

    $context = stream_context_create(['http' => [
        'method' => $method, 'header' => $headers, 'content' => $body,
        'follow_location' => 0, 'ignore_errors' => true, 'timeout' => 20,
    ]]);
    $stream = @fopen(config('site_url') . $path, 'r', false, $context);
    if ($stream === false) {
        exit("Cannot reach " . config('site_url') . ". Is Apache running?\n");
    }

    $result = ['code' => 0, 'body' => stream_get_contents($stream), 'to' => '',
               'headers' => implode("\n", stream_get_meta_data($stream)['wrapper_data'])];   // to check e.g. Content-Type
    foreach (stream_get_meta_data($stream)['wrapper_data'] as $line) {   // the response headers
        if (preg_match('#^HTTP/\S+ (\d+)#', $line, $m))          { $result['code'] = (int) $m[1]; }
        if (preg_match('#^Location: (.*)#i', $line, $m))          { $result['to'] = trim($m[1]); }
        if (preg_match('#^Set-Cookie: (PHPSESSID=[^;]+)#i', $line, $m)) { $cookies[$who] = $m[1]; }
    }
    return $result;
}

function get(string $who, string $path): array
{
    return request($who, 'GET', $path);
}

// The CSRF token of this person's session, read from a form.
function token(string $who): string
{
    $page = get($who, '/login');
    if ($page['code'] === 302) {                  // already signed in
        $page = get($who, '/profile');
    }
    preg_match('/name="_token" value="([a-f0-9]+)"/', $page['body'], $m);
    return $m[1] ?? '';
}

// A form submission, with the CSRF token added.
function send(string $who, string $path, array $data = []): array
{
    return request($who, 'POST', $path, http_build_query(['_token' => token($who)] + $data));
}

// The profile form with a photo attached ("multipart", the way a browser sends files).
function upload(string $who, string $fileName, string $content): array
{
    $line   = 'zz' . bin2hex(random_bytes(8));
    $body   = '';
    foreach (['_token' => token($who), 'name' => 'Member', 'bio' => '', 'avatar' => 'keep'] as $field => $value) {
        $body .= "--$line\r\nContent-Disposition: form-data; name=\"$field\"\r\n\r\n$value\r\n";
    }
    $body .= "--$line\r\nContent-Disposition: form-data; name=\"photo\"; filename=\"$fileName\"\r\n"
          . "Content-Type: image/png\r\n\r\n$content\r\n--$line--\r\n";
    return request($who, 'POST', '/profile', $body, "multipart/form-data; boundary=$line");
}

// The "Upload files" form of a project's materials, with one file attached.
function upload_material(string $who, int $projectId, string $fileName, string $content): array
{
    $line = 'zz' . bin2hex(random_bytes(8));
    $body = '';
    foreach (['_token' => token($who), 'kind' => 'file', 'folder' => 'zz-docs'] as $field => $value) {
        $body .= "--$line\r\nContent-Disposition: form-data; name=\"$field\"\r\n\r\n$value\r\n";
    }
    $body .= "--$line\r\nContent-Disposition: form-data; name=\"files[]\"; filename=\"$fileName\"\r\n"
          . "Content-Type: application/octet-stream\r\n\r\n$content\r\n--$line--\r\n";
    return request($who, 'POST', "/material?project=$projectId", $body, "multipart/form-data; boundary=$line");
}

// Any form with files attached: $fields are the normal boxes, $files is [file name => content].
function send_files(string $who, string $path, array $fields, array $files): array
{
    $line = 'zz' . bin2hex(random_bytes(8));
    $body = '';
    foreach (['_token' => token($who)] + $fields as $field => $value) {
        $body .= "--$line\r\nContent-Disposition: form-data; name=\"$field\"\r\n\r\n$value\r\n";
    }
    foreach ($files as $fileName => $content) {
        $body .= "--$line\r\nContent-Disposition: form-data; name=\"files[]\"; filename=\"$fileName\"\r\n"
              . "Content-Type: application/octet-stream\r\n\r\n$content\r\n";
    }
    return request($who, 'POST', $path, $body . "--$line--\r\n", "multipart/form-data; boundary=$line");
}

// Where a stored file is on the disk.
function stored(string $fileName): string
{
    return ROOT . '/storage/files/' . $fileName;
}

function value(string $sql, array $values = [])
{
    $query = db()->prepare($sql);
    $query->execute($values);
    return $query->fetchColumn();
}

function make_user(string $short, int $workspaceId, string $role): int
{
    db()->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)')
        ->execute([ucfirst($short), "zz-$short@test.local", password_hash(PASSWORD, PASSWORD_DEFAULT)]);
    $id = (int) db()->lastInsertId();
    db()->prepare('INSERT INTO workspace_members (workspace_id, user_id, role) VALUES (?, ?, ?)')
        ->execute([$workspaceId, $id, $role]);
    return $id;
}

function sign_in_as(string $who, string $password = PASSWORD): array
{
    return send($who, '/login', ['email' => "zz-$who@test.local", 'password' => $password]);
}

function cleanup(): void
{
    $files = db()->query("SELECT avatar FROM users WHERE email LIKE 'zz-%@test.local' AND avatar <> ''");
    foreach ($files->fetchAll(PDO::FETCH_COLUMN) as $file) {
        @unlink(ROOT . '/storage/avatars/' . $file);
    }
    $files = db()->query("SELECT m.file_name FROM project_materials m JOIN workspaces w ON w.id = m.workspace_id
                          WHERE w.name LIKE 'zz-test-%' AND m.file_name IS NOT NULL");
    foreach ($files->fetchAll(PDO::FETCH_COLUMN) as $file) {
        @unlink(ROOT . '/storage/files/' . $file);
    }
    $files = db()->query("SELECT f.file_name FROM item_files f JOIN workspaces w ON w.id = f.workspace_id WHERE w.name LIKE 'zz-test-%'");
    foreach ($files->fetchAll(PDO::FETCH_COLUMN) as $file) {
        @unlink(ROOT . '/storage/files/' . $file);
    }
    db()->exec("DELETE FROM workspaces WHERE name LIKE 'zz-test-%'");
    db()->exec("DELETE FROM users WHERE email LIKE 'zz-%@test.local'");
    db()->exec("DELETE FROM login_attempts WHERE email LIKE 'zz-%@test.local'");
}

// ---- Setup: two teams ---------------------------------------------------------

cleanup();
register_shutdown_function('cleanup');            // runs even if a test crashes

db()->exec("INSERT INTO workspaces (name) VALUES ('zz-test-A')");
$teamA = (int) db()->lastInsertId();
db()->exec("INSERT INTO workspaces (name) VALUES ('zz-test-B')");
$teamB = (int) db()->lastInsertId();

$ownerId  = make_user('owner', $teamA, 'owner');
$memberId = make_user('member', $teamA, 'member');
$otherId  = make_user('other', $teamB, 'owner');
$adminId  = make_user('admin', $teamA, 'admin');
$admin2Id = make_user('admin2', $teamA, 'admin');

// ---- Sign in --------------------------------------------------------------

echo "Sign in\n";
check('a visitor is sent to the sign-in page', str_ends_with(get('visitor', '/')['to'], '/login'));
check('a form without a CSRF token is refused (403)',
      request('visitor', 'POST', '/login', 'email=zz-owner@test.local&password=' . PASSWORD)['code'] === 403);
check('a wrong password shows an error', str_contains(sign_in_as('owner', 'nope-nope')['body'], 'Wrong email or password.'));
check('the right password signs in', sign_in_as('owner')['code'] === 302);
sign_in_as('member');
sign_in_as('other');
sign_in_as('admin');
for ($i = 0; $i < 5; $i++) {
    send('guesser', '/login', ['email' => 'zz-nobody@test.local', 'password' => 'x']);
}
check('the 6th wrong password is blocked',
      str_contains(send('guesser', '/login', ['email' => 'zz-nobody@test.local', 'password' => 'x'])['body'], 'Too many attempts'));
// Everyone signs in ABOVE this line: from here this computer is blocked for 15 minutes (test emails only are kept).
for ($i = 0; $i < 20; $i++) {
    send('sprayer', '/login', ['email' => "zz-spray$i@test.local", 'password' => 'x']);
}
check('one password tried on many emails is blocked',
      str_contains(send('sprayer', '/login', ['email' => 'zz-spray-last@test.local', 'password' => 'x'])['body'], 'Too many attempts'));

// ---- Members and roles ------------------------------------------------------

echo "Members and roles\n";
check('a member cannot open the Manager dashboard (403)', get('member', '/manage')['code'] === 403);
check('a member cannot invite (403)', send('member', '/members/invite', ['email' => 'zz-x@test.local', 'role' => 'admin'])['code'] === 403);
check('a member cannot remove the owner (403)', send('member', '/members/remove', ['user_id' => $ownerId])['code'] === 403);
check('the owner of another team cannot touch our member (404)',
      send('other', '/members/role', ['user_id' => $memberId, 'role' => 'admin'])['code'] === 404);
check('an admin cannot demote another admin (403)',
      send('admin', '/members/role', ['user_id' => $admin2Id, 'role' => 'member'])['code'] === 403);
send('owner', '/members/role', ['user_id' => $admin2Id, 'role' => 'member']);
check('the owner can demote an admin',
      value('SELECT role FROM workspace_members WHERE user_id = ?', [$admin2Id]) === 'member');

send('owner', '/members/invite', ['email' => 'zz-new@test.local', 'role' => 'member']);
preg_match('/invite\?token=([a-f0-9]+)/', get('owner', '/members')['body'], $m);
$invite = $m[1] ?? '';
check('the owner gets an invitation link', $invite !== '');
$accept = ['token' => $invite, 'name' => 'New Person', 'password' => PASSWORD];
check('the link creates an account', send('new', '/invite', $accept)['code'] === 302
      && value("SELECT COUNT(*) FROM users WHERE email = 'zz-new@test.local'") == 1);
check('the link works only once', str_contains(get('late', "/invite?token=$invite")['body'], 'Invitation not valid'));

// ---- Courses ----------------------------------------------------------------

echo "Courses and items\n";
check('a member cannot add a course (403)', send('member', '/courses', ['code' => 'X', 'name' => 'X'])['code'] === 403);
check('an empty course name is rejected',
      str_contains(send('owner', '/courses', ['code' => 'ZZ1', 'name' => ''])['body'], 'Enter a course name'));
send('owner', '/courses', ['code' => 'ZZ1', 'name' => '<b>Web</b> zzfind']);
$course = (int) value('SELECT id FROM courses WHERE workspace_id = ?', [$teamA]);
check('the owner adds a course', $course > 0);
check('the same code twice is rejected',
      str_contains(send('owner', '/courses', ['code' => 'ZZ1', 'name' => 'Again'])['body'], 'already a course'));
check('HTML typed by a user is shown as text, not run', str_contains(get('member', '/courses')['body'], '&lt;b&gt;Web&lt;/b&gt;'));
check('an impossible date is rejected', str_contains(send('member', '/item?course=' . $course,
      ['type' => 'lecture', 'title' => 'L', 'due_at' => '2026-02-31T10:00'])['body'], 'real date'));
send('member', '/item?course=' . $course, ['type' => 'assignment', 'title' => 'zz-homework',
                         'due_at' => date('Y-m-d\TH:i', strtotime('+3 days'))]);
send('owner', '/item?course=' . $course, ['type' => 'lecture', 'title' => 'zz-lecture']);
$lecture = (int) value("SELECT id FROM course_items WHERE title = 'zz-lecture' AND workspace_id = ?", [$teamA]);
$filtered = get('member', "/course?id=$course&type=lecture")['body'];
check('the type filter shows only that type', str_contains($filtered, 'zz-lecture') && !str_contains($filtered, 'zz-homework'));
check("a member cannot delete someone else's item (403)", send('member', '/item/delete', ['id' => $lecture])['code'] === 403);
check('another team cannot open the course (404)', get('other', "/course?id=$course")['code'] === 404);

echo "Files on course items (Step 17)\n";
$pdf  = "%PDF-1.4\nzz pdf content";
$html = '<h1>zz web page</h1><script>alert(1)</script>';
send_files('member', "/item?course=$course", ['type' => 'lecture', 'title' => 'zz-slides',
           'body' => 'Read https://example.com/zz-read. Then <b>stop</b>'], ['zz-slides.pdf' => $pdf, 'zz-page.html' => $html]);
$slides = (int) value("SELECT id FROM course_items WHERE title = 'zz-slides' AND workspace_id = ?", [$teamA]);
check('a lecture is added with a PDF and an HTML file', value('SELECT COUNT(*) FROM item_files WHERE item_id = ?', [$slides]) == 2);
$pdfId  = (int) value("SELECT id FROM item_files WHERE item_id = ? AND title = 'zz-slides.pdf'", [$slides]);
$htmlId = (int) value("SELECT id FROM item_files WHERE item_id = ? AND title = 'zz-page.html'", [$slides]);
$coursePage = get('owner', "/course?id=$course")['body'];
check('the course page shows the files as links', str_contains($coursePage, "/item/file?id=$pdfId") && str_contains($coursePage, 'zz-page.html'));
check('a web address in the notes becomes a link', str_contains($coursePage, 'href="https://example.com/zz-read"'));
check('...but HTML in the notes stays text', str_contains($coursePage, '&lt;b&gt;stop&lt;/b&gt;'));
$open = get('owner', "/item/file?id=$pdfId");
check('the PDF opens in the browser (inline, application/pdf)', $open['body'] === $pdf
      && stripos($open['headers'], 'Content-Type: application/pdf') !== false && stripos($open['headers'], 'inline') !== false);
$open = get('owner', "/item/file?id=$htmlId");
check('the HTML file opens as a web page', $open['body'] === $html && stripos($open['headers'], 'Content-Type: text/html') !== false);
check('...inside a sandbox, so its scripts cannot run', (bool) preg_match('/Content-Security-Policy: sandbox/i', $open['headers']));
check('another team cannot open the file (404)', get('other', "/item/file?id=$pdfId")['code'] === 404);
check('a visitor who is not signed in is sent to sign in', str_ends_with(get('visitor', "/item/file?id=$pdfId")['to'], '/login'));
check('a .php file is refused', str_contains(send_files('member', "/item?course=$course", ['type' => 'lecture', 'title' => 'zz-evil'],
      ['evil.php' => '<?php echo 1;'])['body'], 'not allowed') && !value("SELECT COUNT(*) FROM course_items WHERE title = 'zz-evil'"));
send_files('owner', "/item/update?id=$slides", ['type' => 'lecture', 'title' => 'zz-slides', 'body' => ''], ['zz-more.txt' => 'zz more']);
check('editing an item adds more files', value('SELECT COUNT(*) FROM item_files WHERE item_id = ?', [$slides]) == 3);
$moreId = (int) value("SELECT id FROM item_files WHERE title = 'zz-more.txt'");
check("a member cannot remove someone else's file (403)", send('member', '/item/file/delete', ['id' => $moreId])['code'] === 403);
$moreFile = (string) value('SELECT file_name FROM item_files WHERE id = ?', [$moreId]);
send('owner', '/item/file/delete', ['id' => $moreId]);
check('removing a file deletes it from the disk too', !value('SELECT COUNT(*) FROM item_files WHERE id = ?', [$moreId]) && !is_file(stored($moreFile)));
$slideFiles = db()->query("SELECT file_name FROM item_files WHERE item_id = $slides")->fetchAll(PDO::FETCH_COLUMN);
send('member', '/item/delete', ['id' => $slides]);
check('deleting an item deletes its files from the disk', $slideFiles && !array_filter(array_map('is_file', array_map('stored', $slideFiles))));
$homework = (int) value("SELECT id FROM course_items WHERE title = 'zz-homework'");
send_files('member', "/item/update?id=$homework", ['type' => 'assignment', 'title' => 'zz-homework', 'body' => '',
           'due_at' => date('Y-m-d\TH:i', strtotime('+3 days'))], ['zz-sheet.pdf' => $pdf]);
$sheetFile = (string) value('SELECT file_name FROM item_files WHERE item_id = ?', [$homework]);
check('the menu marks Courses on an item page', str_contains(get('member', "/item/edit?id=$homework")['body'], 'aria-current="page">Courses'));

// ---- Projects and tasks -------------------------------------------------------

echo "Projects and tasks\n";
send('owner', '/projects', ['name' => 'zz-project', 'status' => 'active']);
$project = (int) value('SELECT id FROM projects WHERE workspace_id = ?', [$teamA]);
check('the owner adds a project', $project > 0);
check('someone from another team cannot be assigned', str_contains(send('owner', '/task',
      ['project_id' => $project, 'title' => 'T', 'assignee_id' => $otherId])['body'], 'from your team'));
send('owner', '/task', ['project_id' => $project, 'title' => 'zz-task', 'assignee_id' => $memberId,
                        'due_at' => date('Y-m-d\TH:i', strtotime('-1 day'))]);
$task = (int) value('SELECT id FROM tasks WHERE workspace_id = ?', [$teamA]);
check('home shows my overdue task', str_contains(get('member', '/')['body'], 'overdue'));
check('home shows an assignment that is due soon', str_contains(get('member', '/')['body'], 'zz-homework'));
check("the owner cannot tick a member's task (403)", send('owner', '/task/tick', ['id' => $task, 'status' => 'done'])['code'] === 403);
send('member', '/task/tick', ['id' => $task, 'status' => 'done']);
check('the assigned person ticks it', value('SELECT status FROM tasks WHERE id = ?', [$task]) === 'done');
check('progress is shown', str_contains(get('member', '/projects')['body'], '1 of 1 tasks done'));

send('owner', '/projects', ['name' => 'zz-paused', 'status' => 'on_hold']);
$paused = (int) value("SELECT id FROM projects WHERE name = 'zz-paused' AND workspace_id = ?", [$teamA]);
send('owner', '/task', ['project_id' => $paused, 'title' => 'zz-paused-task',
                        'due_at' => date('Y-m-d\TH:i', strtotime('+2 days'))]);
check('a project on hold has no deadlines on Home', !str_contains(get('owner', '/')['body'], 'zz-paused-task'));
send('owner', '/task', ['project_id' => $paused, 'title' => 'zz-forged', 'assignee_id' => $memberId . 'abc']);
check('a forged assignee like "5abc" is saved as the number',
      value("SELECT assignee_id FROM tasks WHERE title = 'zz-forged'") == $memberId);

// ---- The Project page: team, plan, requirements, task page, checklist, comments, materials, archive ----

echo "Project page\n";
send('owner', '/project/update', ['id' => $project, 'name' => 'zz-project', 'status' => 'active',
                                  'team' => [$memberId, $otherId]]);
check('only people from our team can be put on a project team',
      value('SELECT GROUP_CONCAT(user_id) FROM project_members WHERE project_id = ?', [$project]) == $memberId);

check('a member cannot add a phase (403)',
      send('member', '/phase', ['project_id' => $project, 'name' => 'X', 'status' => 'not_started'])['code'] === 403);
check('a phase ending before it starts is rejected', str_contains(send('owner', '/phase',
      ['project_id' => $project, 'name' => 'X', 'status' => 'not_started', 'starts_on' => '2026-05-10', 'ends_on' => '2026-05-01'])['body'],
      'cannot be before'));
send('owner', '/phase', ['project_id' => $project, 'name' => 'zz-design', 'status' => 'in_progress']);
send('owner', '/phase', ['project_id' => $project, 'name' => 'zz-build', 'status' => 'not_started']);
$design = (int) value("SELECT id FROM phases WHERE name = 'zz-design'");
$build  = (int) value("SELECT id FROM phases WHERE name = 'zz-build'");
check('new phases go last, in order', value('SELECT position FROM phases WHERE id = ?', [$build]) == 2);
send('owner', '/phase/move', ['id' => $build, 'dir' => 'up']);
check('moving a phase up swaps it with the one above', value('SELECT position FROM phases WHERE id = ?', [$build]) == 1
      && value('SELECT position FROM phases WHERE id = ?', [$design]) == 2);
check('another team cannot open our phase (404)', get('other', "/phase/edit?id=$design")['code'] === 404);
send('owner', '/phase', ['project_id' => $paused, 'name' => 'zz-other-phase', 'status' => 'not_started']);
check("a task cannot use another project's phase", str_contains(send('owner', '/task', ['project_id' => $project, 'title' => 'T',
      'phase_id' => value("SELECT id FROM phases WHERE name = 'zz-other-phase'")])['body'], 'phase of this project'));

send('owner', '/task', ['project_id' => $project, 'title' => 'zz-phase-task', 'phase_id' => $design, 'priority' => 'high',
                        'assignee_id' => $memberId, 'description' => '<script>zz</script>']);
$phaseTask = (int) value("SELECT id FROM tasks WHERE title = 'zz-phase-task'");
check('a task keeps its phase and priority',
      value('SELECT CONCAT(phase_id, priority) FROM tasks WHERE id = ?', [$phaseTask]) === $design . 'high');
$taskPage = get('member', "/task?id=$phaseTask");
check('the Task page opens and shows the description as text',
      $taskPage['code'] === 200 && str_contains($taskPage['body'], '&lt;script&gt;zz'));
check('another team cannot open the Task page (404)', get('other', "/task?id=$phaseTask")['code'] === 404);

check('a member cannot add a requirement (403)', send('member', '/requirement', ['project_id' => $project, 'text' => 'X'])['code'] === 403);
send('owner', '/requirement', ['project_id' => $project, 'text' => 'zz-requirement']);
$requirement = (int) value("SELECT id FROM project_requirements WHERE text = 'zz-requirement'");
send('owner', '/requirement/toggle', ['id' => $requirement, 'done' => '1']);
check('a manager ticks a requirement', value('SELECT is_done FROM project_requirements WHERE id = ?', [$requirement]) == 1);

send('owner', '/check', ['task_id' => $phaseTask, 'text' => 'zz-step']);
$step = (int) value("SELECT id FROM checklist_items WHERE text = 'zz-step'");
check("the owner cannot tick a step of a member's task (403)", send('owner', '/check/toggle', ['id' => $step, 'done' => '1'])['code'] === 403);
send('member', '/check/toggle', ['id' => $step, 'done' => '1']);
check('the assigned person ticks a step', value('SELECT is_done FROM checklist_items WHERE id = ?', [$step]) == 1);

send('owner', '/comment', ['task_id' => $phaseTask, 'body' => 'zz-comment']);
$comment = (int) value("SELECT id FROM task_comments WHERE body = 'zz-comment'");
check("a member cannot delete someone else's comment (403)", send('member', '/comment/delete', ['id' => $comment])['code'] === 403);
check('another team cannot delete our comment (404)', send('other', '/comment/delete', ['id' => $comment])['code'] === 404);
send('member', '/comment', ['task_id' => $phaseTask, 'body' => 'zz-mine']);
send('member', '/comment/delete', ['id' => value("SELECT id FROM task_comments WHERE body = 'zz-mine'")]);
check('a member deletes their own comment', value("SELECT COUNT(*) FROM task_comments WHERE body = 'zz-mine'") == 0);

send('owner', '/phase/delete', ['id' => $design]);
check('deleting a phase keeps its tasks, with no phase',
      value('SELECT COUNT(*) FROM tasks WHERE id = ? AND phase_id IS NULL', [$phaseTask]) == 1);

check('a "javascript:" link is refused', str_contains(send('owner', "/material?project=$project",
      ['kind' => 'link', 'url' => 'javascript:alert(1)'])['body'], 'starts with https://'));
send('owner', "/material?project=$project", ['kind' => 'note', 'title' => 'zz-note-title', 'body' => 'zz note body', 'folder' => 'zz-docs']);
check('a note is saved in its folder', value("SELECT folder FROM project_materials WHERE title = 'zz-note-title'") === 'zz-docs');
check('a .php file cannot be uploaded', str_contains(upload_material('owner', $project, 'evil.php', '<?php echo 1;')['body'], 'not allowed'));
upload_material('owner', $project, 'zz-plan.txt', 'zz file content');
$file = (int) value("SELECT id FROM project_materials WHERE title = 'zz-plan.txt'");
$fileName = (string) value('SELECT file_name FROM project_materials WHERE id = ?', [$file]);
check('a teammate downloads an uploaded file', get('member', "/file?id=$file")['body'] === 'zz file content');
check('another team cannot download it (404)', get('other', "/file?id=$file")['code'] === 404);
send('owner', '/material/delete', ['id' => $file]);
check('deleting a file removes it from the disk', $fileName !== '' && !is_file(ROOT . '/storage/files/' . $fileName));

send('owner', '/project/archive', ['id' => $project, 'archive' => '1']);
check('an archived project is not on Home', !str_contains(get('owner', '/')['body'], 'zz-project'));
send('owner', '/project/archive', ['id' => $project, 'archive' => '0']);
check('a restored project is back on Home', str_contains(get('owner', '/')['body'], 'zz-project'));

// ---- Manager dashboard and search ---------------------------------------------

echo "Dashboard and search\n";
check('the owner opens the dashboard', get('owner', '/manage')['code'] === 200);
send('owner', '/manage/note', ['body' => 'zz-note']);
$note = (int) value('SELECT id FROM manager_notes WHERE workspace_id = ?', [$teamA]);
check('a manager note is saved and shown', str_contains(get('owner', '/manage')['body'], 'zz-note'));
send('other', '/manage/note/delete', ['id' => $note]);
check('another team cannot delete our note', value('SELECT COUNT(*) FROM manager_notes WHERE id = ?', [$note]) == 1);
check('last seen is recorded', (bool) value('SELECT last_seen_at FROM users WHERE id = ?', [$memberId]));
check('search finds a course', str_contains(get('member', '/search?q=zzfind')['body'], '/course?id=' . $course));
check("search never shows another team's data", str_contains(get('other', '/search?q=zzfind')['body'], 'Nothing found'));
check('% in a search is an ordinary character', str_contains(get('member', '/search?q=%25%25')['body'], 'Nothing found'));
check('a quote in a search does not break it', get('member', '/search?q=%27%20OR%201%3D1')['code'] === 200);

// ---- Profile and files ----------------------------------------------------------

echo "Profile and security\n";
check("the profile form is filled with the person's own name",
      str_contains(get('member', '/profile')['body'], 'name="name" value="Member"'));
check('a fake picture is refused', str_contains(upload('member', 'evil.png', '<?php echo 1;')['body'], 'Choose a JPG'));
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
upload('member', 'ok.png', $png);
check('a real picture is saved', str_ends_with((string) value('SELECT avatar FROM users WHERE id = ?', [$memberId]), '.png'));
check('a teammate can see the photo', get('owner', "/avatar?u=$memberId")['code'] === 200);
check('another team cannot see it (404)', get('other', "/avatar?u=$memberId")['code'] === 404);
foreach (['/.env', '/app/bootstrap.php', '/database/migrate.php', '/storage/logs/php-error.log'] as $private) {
    check("$private cannot be opened", get('visitor', $private)['code'] === 404);
}
check('an unknown page gives 404', get('visitor', '/no-such-page')['code'] === 404);

// ---- Removing a member, signing out ---------------------------------------------

echo "Changing a password (Step 17)\n";
check('the menu marks Projects on a task page', str_contains(get('owner', "/task?id=$task")['body'], 'aria-current="page">Projects'));
$change = ['current_password' => 'wrong-password', 'new_password' => 'zz-new-pass-1', 'repeat_password' => 'zz-new-pass-1'];
check('a wrong current password is refused', str_contains(send('new', '/profile/password', $change)['body'], 'not right'));
$change['current_password'] = PASSWORD;
check('two different new passwords are refused', str_contains(send('new', '/profile/password', ['repeat_password' => 'other-pass-2'] + $change)['body'], 'not the same'));
check('a too short new password is refused', str_contains(send('new', '/profile/password',
      ['new_password' => 'short', 'repeat_password' => 'short'] + $change)['body'], '8 to 72'));
send('new', '/profile/password', $change);
send('new', '/logout');
// The sign-in tests above blocked this computer for 15 minutes on purpose; forget those test attempts.
db()->exec("DELETE FROM login_attempts WHERE email LIKE 'zz-%@test.local'");
check('the old password no longer works', str_contains(sign_in_as('new')['body'], 'Wrong email or password'));
check('the new password works', sign_in_as('new', 'zz-new-pass-1')['code'] === 302);

echo "Removing and signing out\n";
send('owner', '/members/remove', ['user_id' => $memberId]);
check('a removed member is signed out at once', str_ends_with(get('member', '/')['to'], '/login'));
check('their task is unassigned', value('SELECT assignee_id FROM tasks WHERE id = ?', [$task]) === null);
check('they leave the project teams', value('SELECT COUNT(*) FROM project_members WHERE user_id = ?', [$memberId]) == 0);
send('owner', '/course/delete', ['id' => $course]);
check('deleting a course deletes its items', value('SELECT COUNT(*) FROM course_items WHERE course_id = ?', [$course]) == 0);
check('...and their files on the disk', $sheetFile !== '' && !is_file(stored($sheetFile)));
send('owner', '/logout');
check('signing out works', str_ends_with(get('owner', '/')['to'], '/login'));

echo "\n$passed passed, $failed failed.\n";
exit($failed ? 1 : 0);
