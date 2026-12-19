-- One thing inside a course: a lecture, a section, an assignment or an extra.
CREATE TABLE course_items (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    workspace_id INT UNSIGNED NOT NULL,
    course_id    INT UNSIGNED NOT NULL,
    type         ENUM('lecture', 'section', 'assignment', 'extra') NOT NULL DEFAULT 'lecture',
    title        VARCHAR(200) NOT NULL,
    body         TEXT NOT NULL,                     -- notes
    due_at       DATETIME NULL,                     -- NULL = no deadline
    created_by   INT UNSIGNED NULL,
    FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id)    REFERENCES courses(id)    ON DELETE CASCADE,
    FOREIGN KEY (created_by)   REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
