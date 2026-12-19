<?php
// Courses: everyone reads; owner and admins add, edit and delete.

// The course with this id in MY workspace, or the "not found" page.
function find_course(array $me, int $id): array
{
    $query = db()->prepare('SELECT * FROM courses WHERE id = ? AND workspace_id = ?');
    $query->execute([$id, $me['workspace_id']]);
    return $query->fetch() ?: not_found();
}

// Reads the course form. Returns [the values, an error message or null].
function course_input(array $me, int $ignoreId = 0): array
{
    $course = ['code' => trim(post('code')), 'name' => trim(post('name')), 'instructor' => trim(post('instructor'))];

    $error = null;
    if ($course['code'] === '' || mb_strlen($course['code']) > 20) {
        $error = 'Enter a course code (up to 20 characters).';
    } elseif ($course['name'] === '' || mb_strlen($course['name']) > 150) {
        $error = 'Enter a course name (up to 150 characters).';
    } elseif (mb_strlen($course['instructor']) > 100) {
        $error = 'The instructor name can be up to 100 characters.';
    } else {
        $query = db()->prepare('SELECT 1 FROM courses WHERE workspace_id = ? AND code = ? AND id <> ?');
        $query->execute([$me['workspace_id'], $course['code'], $ignoreId]);
        if ($query->fetch()) {
            $error = 'There is already a course with this code.';
        }
    }
    return [$course, $error];
}

// Every course of a workspace, with its number of items and its nearest deadline that has not passed.
// Used by the Courses page and by Home (both show the same cards).
function course_list(int $workspaceId): array
{
    $query = db()->prepare(
        'SELECT c.id, c.code, c.name, c.instructor,
                COUNT(i.id) AS items,
                MIN(CASE WHEN i.due_at >= ? THEN i.due_at END) AS next_due
         FROM courses c
         LEFT JOIN course_items i ON i.course_id = c.id
         WHERE c.workspace_id = ?
         GROUP BY c.id
         ORDER BY c.code'
    );
    $query->execute([date('Y-m-d H:i:s'), $workspaceId]);
    return $query->fetchAll();
}

// Shows the list. $old and $error refill the "add" form after a mistake.
function show_courses(array $me, array $old = [], ?string $error = null): void
{
    view('courses', ['title' => 'Courses', 'me' => $me, 'courses' => course_list((int) $me['workspace_id']),
                     'old' => $old, 'error' => $error]);
}

function courses_page(): void
{
    show_courses(require_login());
}

function course_create(): void
{
    verify_csrf();
    $me = require_role('owner', 'admin');
    [$course, $error] = course_input($me);

    if ($error) {
        show_courses($me, $course, $error);
        return;
    }

    // We checked the code above, but two people could add the same code at the same moment.
    // The database's UNIQUE rule then refuses the second one (error 1062): show it as a normal form error.
    try {
        db()->prepare('INSERT INTO courses (workspace_id, code, name, instructor, created_by) VALUES (?, ?, ?, ?, ?)')
            ->execute([$me['workspace_id'], $course['code'], $course['name'], $course['instructor'], $me['id']]);
    } catch (PDOException $exception) {
        if (($exception->errorInfo[1] ?? 0) !== 1062) {
            throw $exception;                              // any other problem is a real error
        }
        show_courses($me, $course, 'There is already a course with this code.');
        return;
    }

    flash('Course added.');
    redirect('/courses');
}

function course_edit_page(): void
{
    $me     = require_role('owner', 'admin');
    $course = find_course($me, (int) ($_GET['id'] ?? 0));
    view('course_edit', ['title' => 'Edit course', 'course' => $course, 'old' => $course, 'error' => null]);
}

function course_update(): void
{
    verify_csrf();
    $me     = require_role('owner', 'admin');
    $course = find_course($me, (int) post('id'));
    [$new, $error] = course_input($me, (int) $course['id']);

    if ($error) {
        view('course_edit', ['title' => 'Edit course', 'course' => $course, 'old' => $new, 'error' => $error]);
        return;
    }

    try {                                                  // same reason as in course_create()
        db()->prepare('UPDATE courses SET code = ?, name = ?, instructor = ? WHERE id = ? AND workspace_id = ?')
            ->execute([$new['code'], $new['name'], $new['instructor'], $course['id'], $me['workspace_id']]);
    } catch (PDOException $exception) {
        if (($exception->errorInfo[1] ?? 0) !== 1062) {
            throw $exception;
        }
        view('course_edit', ['title' => 'Edit course', 'course' => $course, 'old' => $new,
                             'error' => 'There is already a course with this code.']);
        return;
    }

    flash('Course saved.');
    redirect('/course?id=' . $course['id']);
}

function course_delete(): void
{
    verify_csrf();
    $me     = require_role('owner', 'admin');
    $course = find_course($me, (int) post('id'));

    // The files of its items are on the disk, so they go first. Then the database also deletes
    // its items and their file rows (ON DELETE CASCADE).
    delete_stored_files('SELECT f.file_name FROM item_files f JOIN course_items i ON i.id = f.item_id WHERE i.course_id = ?',
                        [$course['id']]);
    db()->prepare('DELETE FROM courses WHERE id = ? AND workspace_id = ?')
        ->execute([$course['id'], $me['workspace_id']]);

    flash('Course deleted.');
    redirect('/courses');
}
