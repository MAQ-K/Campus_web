<?php
// A project's materials: uploaded files, links and written notes, sorted into folders.
// Everyone in the team sees and opens them; only the owner and admins add, edit and delete them.
// Uploaded files are kept in storage/files/, OUTSIDE public/, so the only way to get one is
// GET /file?id=N (file_download), which checks that the file belongs to your team.

// The upload rules (allowed types, size, storage, sending) are in app/uploads.php, shared with course items.

function material_kinds(): array
{
    return ['file' => 'File', 'link' => 'Link', 'note' => 'Note'];
}

function find_material(array $me, int $id): array
{
    $query = db()->prepare('SELECT * FROM project_materials WHERE id = ? AND workspace_id = ?');
    $query->execute([$id, $me['workspace_id']]);
    return $query->fetch() ?: not_found();
}

// Reads the material form (title, folder, and the link or the note text). Returns [values, error or null].
function material_input(string $kind): array
{
    $material = [
        'kind'   => $kind,
        'title'  => trim(post('title')),
        'folder' => trim(preg_replace('/\s+/u', ' ', post('folder'))),   // "  Design   docs " -> "Design docs"
        'url'    => trim(post('url')),
        'body'   => trim(str_replace("\r\n", "\n", post('body'))),
    ];
    // Only http and https links: a "javascript:" link would run code when someone clicks it.
    $scheme = strtolower((string) parse_url($material['url'], PHP_URL_SCHEME));

    $error = null;
    if (mb_strlen($material['folder']) > 60) {
        $error = 'A folder name can be up to 60 characters.';
    } elseif (mb_strlen($material['title']) > 255) {
        $error = 'The title can be up to 255 characters.';
    } elseif ($kind === 'link' && (!filter_var($material['url'], FILTER_VALIDATE_URL)
              || !in_array($scheme, ['http', 'https'], true) || strlen($material['url']) > 2000)) {
        $error = 'Enter a full link that starts with https://';
    } elseif ($kind === 'note' && $material['title'] === '') {
        $error = 'Give the note a title.';
    } elseif ($kind === 'note' && mb_strlen($material['body']) > 20000) {
        $error = 'The note can be up to 20000 characters.';
    }
    return [$material, $error];
}

// POST /material?project=N adds a file (or several), a link or a note.
// The project id is in the address, not in the form: a too-big upload makes PHP throw the whole form away.
function material_create(): void
{
    $me      = require_login();
    $project = find_project($me, (int) ($_GET['project'] ?? 0));
    $back    = '/project?id=' . $project['id'] . '#materials';

    if (upload_too_big()) {
        flash('Those files are too big together. Each file can be up to ' . file_size(FILE_MAX) . '.', 'error');
        redirect($back);
    }
    verify_csrf();
    $me = require_role('owner', 'admin');

    $kind = post('kind');
    if (!isset(material_kinds()[$kind])) {
        not_found();
    }
    [$material, $error] = material_input($kind);

    // Files: check EVERY file before storing any, so a bad one does not leave half the files saved.
    $files = $kind === 'file' ? picked_files() : [];
    if (!$error && $kind === 'file' && !$files) {
        $error = 'Choose at least one file.';
    }
    $error = $error ?: files_problem($files);
    if ($error) {
        show_project($me, $project, $kind, $material, $error);
        return;
    }

    $folder = $material['folder'] === '' ? null : $material['folder'];
    $add = db()->prepare('INSERT INTO project_materials (workspace_id, project_id, kind, folder, title, url, body, file_name, size_bytes, created_by)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');

    if ($kind === 'file') {
        foreach ($files as $file) {
            // Stored under our own random name; the visitor's name is kept only as the title people see.
            if ($stored = store_file($file)) {
                $add->execute([$me['workspace_id'], $project['id'], 'file', $folder, mb_substr($file['name'], 0, 255),
                               null, null, $stored, $file['size'], $me['id']]);
            }
        }
        flash(count($files) === 1 ? 'File uploaded.' : count($files) . ' files uploaded.');
    } else {
        $title = $kind === 'link' && $material['title'] === '' ? (string) parse_url($material['url'], PHP_URL_HOST) : $material['title'];
        $add->execute([$me['workspace_id'], $project['id'], $kind, $folder, $title,
                       $kind === 'link' ? $material['url'] : null, $kind === 'note' ? $material['body'] : null,
                       null, null, $me['id']]);
        flash($kind === 'link' ? 'Link added.' : 'Note added.');
    }
    redirect($back);
}

function material_edit_page(): void
{
    $me       = require_role('owner', 'admin');
    $material = find_material($me, (int) ($_GET['id'] ?? 0));
    view('material_edit', ['title' => 'Edit ' . strtolower(material_kinds()[$material['kind']]),
                           'material' => $material, 'old' => $material, 'error' => null]);
}

// Renames, moves to another folder, or changes the link or note text. A file itself is not replaced.
function material_update(): void
{
    verify_csrf();
    $me       = require_role('owner', 'admin');
    $material = find_material($me, (int) post('id'));
    [$new, $error] = material_input($material['kind']);

    if (!$error && $material['kind'] === 'file' && $new['title'] === '') {
        $error = 'Enter the file name.';
    }
    if ($error) {
        view('material_edit', ['title' => 'Edit ' . strtolower(material_kinds()[$material['kind']]),
                               'material' => $material, 'old' => $new, 'error' => $error]);
        return;
    }

    $title = $material['kind'] === 'link' && $new['title'] === '' ? (string) parse_url($new['url'], PHP_URL_HOST) : $new['title'];
    db()->prepare('UPDATE project_materials SET title = ?, folder = ?, url = ?, body = ? WHERE id = ? AND workspace_id = ?')
        ->execute([$title, $new['folder'] === '' ? null : $new['folder'],
                   $material['kind'] === 'link' ? $new['url'] : null, $material['kind'] === 'note' ? $new['body'] : null,
                   $material['id'], $me['workspace_id']]);

    flash('Saved.');
    redirect('/project?id=' . $material['project_id'] . '#materials');
}

function material_delete(): void
{
    verify_csrf();
    $me       = require_role('owner', 'admin');
    $material = find_material($me, (int) post('id'));

    delete_stored_files('SELECT file_name FROM project_materials WHERE id = ? AND file_name IS NOT NULL', [$material['id']]);
    db()->prepare('DELETE FROM project_materials WHERE id = ? AND workspace_id = ?')->execute([$material['id'], $me['workspace_id']]);

    flash('Deleted.');
    redirect('/project?id=' . $material['project_id'] . '#materials');
}

// GET /file?id=N sends one uploaded file, only to someone in the same team.
function file_download(): void
{
    $me       = require_login();
    $material = find_material($me, (int) ($_GET['id'] ?? 0));

    if ($material['kind'] !== 'file') {
        not_found();
    }
    send_file((string) $material['file_name'], $material['title']);   // app/uploads.php
}
