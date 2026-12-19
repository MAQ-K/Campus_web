-- Files attached to a course item: the slides of a lecture, an assignment sheet, a section's code...
-- An item can have several. file_name is OUR random name in storage/files/; title is the name people see.
-- Deleting the item deletes these rows too (the files on the disk are deleted by the PHP code).
CREATE TABLE item_files (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    workspace_id INT UNSIGNED NOT NULL,
    item_id      INT UNSIGNED NOT NULL,
    title        VARCHAR(255) NOT NULL,
    file_name    VARCHAR(64) NOT NULL,
    size_bytes   INT UNSIGNED NOT NULL,
    created_by   INT UNSIGNED NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (workspace_id) REFERENCES workspaces(id)   ON DELETE CASCADE,
    FOREIGN KEY (item_id)      REFERENCES course_items(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by)   REFERENCES users(id)        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
