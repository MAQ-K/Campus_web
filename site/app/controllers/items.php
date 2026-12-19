<?php
// The Course page and its items. Every member may add and edit; deleting is for
// managers, or the person who added the item.
// An item can carry files (lecture slides, an assignment sheet...): the upload rules are in app/uploads.php.

function item_types(): array
{
    return ['lecture', 'section', 'assignment', 'extra'];
}

function find_item(array $me, int $id): array
{
    $query = db()->prepare('SELECT * FROM course_items WHERE id = ? AND workspace_id = ?');
    $query->execute([$id, $me['workspace_id']]);
    return $query->fetch() ?: not_found();
}

// Reads the item form. Returns [the values, an error message or null].
// The files picked in the form are checked here too, so a bad file stops the whole save.
function item_input(): array
{
    $item = [
        'type'   => post('type'),
        'title'  => trim(post('title')),
        'body'   => trim(str_replace("\r\n", "\n", post('body'))),
        'due_at' => post('due_at'),                       // from the date field: 2026-12-31T23:59
    ];

    $error = null;
    if (!in_array($item['type'], item_types(), true)) {
        $error = 'Choose a type.';
    } elseif ($item['title'] === '' || mb_strlen($item['title']) > 200) {
        $error = 'Enter a title (up to 200 characters).';
    } elseif (mb_strlen($item['body']) > 5000) {
        $error = 'The notes can be up to 5000 characters.';
    } elseif ($item['due_at'] !== '' && !valid_date($item['due_at'], 'Y-m-d\TH:i')) {
        $error = 'Enter a real date and time.';
    } else {
        $error = files_problem(picked_files());           // null when there are no files, or all are fine
    }
    return [$item, $error];
}

// "2026-12-31T23:59" -> "2026-12-31 23:59:00" for the database; empty -> NULL.
function due_for_database(string $value): ?string
{
    return $value === '' ? null : str_replace('T', ' ', $value) . ':00';
}

// Stores the files picked in the form and links them to the item. Returns how many were saved.
function save_item_files(array $me, int $itemId): int
{
    $saved = 0;
    foreach (picked_files() as $file) {
        if ($stored = store_file($file)) {
            db()->prepare('INSERT INTO item_files (workspace_id, item_id, title, file_name, size_bytes, created_by) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$me['workspace_id'], $itemId, mb_substr($file['name'], 0, 255), $stored, $file['size'], $me['id']]);
            $saved++;
        }
    }
    return $saved;
}

// The files of several items at once: [item id => [file, file...]]. One query for the whole page.
function item_files(array $me, array $itemIds): array
{
    if (!$itemIds) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($itemIds), '?'));          // "?,?,?" — one ? per id
    $query = db()->prepare("SELECT * FROM item_files WHERE workspace_id = ? AND item_id IN ($marks) ORDER BY id");
    $query->execute(array_merge([$me['workspace_id']], array_map('intval', $itemIds)));
    $files = [];
    foreach ($query->fetchAll() as $file) {
        $files[$file['item_id']][] = $file;
    }
    return $files;
}

// The Course page. ?type=lecture shows only that type.
function show_course(array $me, array $course, array $old = [], ?string $error = null): void
{
    $type = $_GET['type'] ?? '';
    $sql  = 'SELECT * FROM course_items WHERE course_id = ? AND workspace_id = ?';
    $values = [$course['id'], $me['workspace_id']];

    if (in_array($type, item_types(), true)) {
        $sql     .= ' AND type = ?';
        $values[] = $type;
    } else {
        $type = '';
    }

    $query = db()->prepare($sql . ' ORDER BY due_at IS NULL, due_at, id');   // deadlines first
    $query->execute($values);
    $items = $query->fetchAll();

    view('course', ['title' => $course['code'], 'me' => $me, 'course' => $course, 'items' => $items,
                    'files' => item_files($me, array_column($items, 'id')),
                    'type' => $type, 'old' => $old, 'error' => $error]);
}

function course_page(): void
{
    $me = require_login();
    show_course($me, find_course($me, (int) ($_GET['id'] ?? 0)));
}

// POST /item?course=N. The course id is in the address so a too-big upload still knows where to go back.
function item_create(): void
{
    $me     = require_login();
    $course = find_course($me, (int) ($_GET['course'] ?? 0));
    if (upload_too_big()) {
        flash('Those files are too big together. Each file can be up to ' . file_size(FILE_MAX) . '.', 'error');
        redirect('/course?id=' . $course['id']);
    }
    verify_csrf();
    [$item, $error] = item_input();

    if ($error) {
        show_course($me, $course, $item, $error);
        return;
    }

    db()->prepare('INSERT INTO course_items (workspace_id, course_id, type, title, body, due_at, created_by)
                   VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([$me['workspace_id'], $course['id'], $item['type'], $item['title'], $item['body'],
                   due_for_database($item['due_at']), $me['id']]);
    $saved = save_item_files($me, (int) db()->lastInsertId());

    flash($saved ? 'Item added with ' . ($saved === 1 ? '1 file.' : "$saved files.") : 'Item added.');
    redirect('/course?id=' . $course['id']);
}

function show_item_edit(array $me, array $item, array $old, ?string $error): void
{
    view('item_edit', ['title' => 'Edit item', 'me' => $me, 'item' => $item, 'old' => $old, 'error' => $error,
                       'files' => item_files($me, [$item['id']])[$item['id']] ?? []]);
}

function item_edit_page(): void
{
    $me   = require_login();
    $item = find_item($me, (int) ($_GET['id'] ?? 0));
    $old  = $item;
    $old['due_at'] = $item['due_at'] ? date('Y-m-d\TH:i', strtotime($item['due_at'])) : '';
    show_item_edit($me, $item, $old, null);
}

// POST /item/update?id=N (the id is in the address for the same reason as above). New files are added
// to the ones the item already has.
function item_update(): void
{
    $me   = require_login();
    $item = find_item($me, (int) ($_GET['id'] ?? 0));
    if (upload_too_big()) {
        flash('Those files are too big together. Each file can be up to ' . file_size(FILE_MAX) . '.', 'error');
        redirect('/item/edit?id=' . $item['id']);
    }
    verify_csrf();
    [$new, $error] = item_input();

    if ($error) {
        show_item_edit($me, $item, $new, $error);
        return;
    }

    db()->prepare('UPDATE course_items SET type = ?, title = ?, body = ?, due_at = ? WHERE id = ? AND workspace_id = ?')
        ->execute([$new['type'], $new['title'], $new['body'], due_for_database($new['due_at']),
                   $item['id'], $me['workspace_id']]);
    save_item_files($me, (int) $item['id']);

    flash('Item saved.');
    redirect('/course?id=' . $item['course_id']);
}

function item_delete(): void
{
    verify_csrf();
    $me   = require_login();
    $item = find_item($me, (int) post('id'));

    if (!can_delete_item($me, $item)) {
        forbidden();
    }

    delete_stored_files('SELECT file_name FROM item_files WHERE item_id = ?', [$item['id']]);   // the disk first
    db()->prepare('DELETE FROM course_items WHERE id = ? AND workspace_id = ?')                  // rows: CASCADE
        ->execute([$item['id'], $me['workspace_id']]);

    flash('Item deleted.');
    redirect('/course?id=' . $item['course_id']);
}

// ---- One file of an item ------------------------------------------------------------------------------

function find_item_file(array $me, int $id): array
{
    $query = db()->prepare('SELECT * FROM item_files WHERE id = ? AND workspace_id = ?');
    $query->execute([$id, $me['workspace_id']]);
    return $query->fetch() ?: not_found();
}

// GET /item/file?id=N opens (PDF, picture, web page, text) or downloads (Word, PowerPoint, zip) the file.
function item_file_download(): void
{
    $me   = require_login();
    $file = find_item_file($me, (int) ($_GET['id'] ?? 0));
    send_file($file['file_name'], $file['title']);
}

// Removing a file: the person who uploaded it, or a manager (the same rule as deleting an item).
function item_file_delete(): void
{
    verify_csrf();
    $me   = require_login();
    $file = find_item_file($me, (int) post('id'));

    if (!can_delete_item($me, $file)) {
        forbidden();
    }

    delete_stored_files('SELECT file_name FROM item_files WHERE id = ?', [$file['id']]);
    db()->prepare('DELETE FROM item_files WHERE id = ?')->execute([$file['id']]);

    flash('File removed.');
    redirect('/item/edit?id=' . $file['item_id']);
}
