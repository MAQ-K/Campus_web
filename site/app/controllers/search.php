<?php
// One search box for the whole workspace, using SQL LIKE.

function search_page(): void
{
    $me = require_login();
    $q  = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
    $results = [];

    if (mb_strlen($q) >= 2) {
        // % and _ mean "anything" inside LIKE, so we escape the ones the visitor typed.
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $ws   = $me['workspace_id'];

        // group name => [query, how many of its ? get the search word]. The first ? is the workspace.
        $searches = [
            'Courses' => ["SELECT CONCAT(code, ' · ', name) AS title, instructor AS detail, CONCAT('/course?id=', id) AS link
                           FROM courses WHERE workspace_id = ? AND (code LIKE ? OR name LIKE ? OR instructor LIKE ?)", 3],
            'Course items' => ["SELECT i.title, c.code AS detail, CONCAT('/course?id=', c.id) AS link
                           FROM course_items i JOIN courses c ON c.id = i.course_id
                           WHERE i.workspace_id = ? AND (i.title LIKE ? OR i.body LIKE ?)", 2],
            'Projects' => ["SELECT name AS title, '' AS detail, CONCAT('/project?id=', id) AS link
                           FROM projects WHERE workspace_id = ? AND (name LIKE ? OR description LIKE ?)", 2],
            'Tasks' => ["SELECT t.title, p.name AS detail, CONCAT('/task?id=', t.id) AS link
                           FROM tasks t JOIN projects p ON p.id = t.project_id
                           WHERE t.workspace_id = ? AND (t.title LIKE ? OR t.description LIKE ?)", 2],
            'Project materials' => ["SELECT m.title, p.name AS detail, CONCAT('/project?id=', p.id, '#materials') AS link
                           FROM project_materials m JOIN projects p ON p.id = m.project_id
                           WHERE m.workspace_id = ? AND (m.title LIKE ? OR m.folder LIKE ? OR m.body LIKE ?)", 3],
            'People' => ["SELECT u.name AS title, u.email AS detail, '/members' AS link
                           FROM users u JOIN workspace_members m ON m.user_id = u.id
                           WHERE m.workspace_id = ? AND (u.name LIKE ? OR u.email LIKE ? OR u.bio LIKE ?)", 3],
        ];

        foreach ($searches as $group => [$sql, $words]) {
            $query = db()->prepare($sql . ' LIMIT 20');
            $query->execute(array_merge([$ws], array_fill(0, $words, $like)));
            if ($rows = $query->fetchAll()) {
                $results[$group] = $rows;
            }
        }
    }

    view('search', ['title' => 'Search', 'q' => $q, 'results' => $results]);
}
