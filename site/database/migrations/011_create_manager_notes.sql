-- Short notes that only owner and admins can read.
CREATE TABLE manager_notes (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    workspace_id INT UNSIGNED NOT NULL,
    body         VARCHAR(500) NOT NULL,
    created_by   INT UNSIGNED NULL,
    created_at   DATETIME NOT NULL,
    FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by)   REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
