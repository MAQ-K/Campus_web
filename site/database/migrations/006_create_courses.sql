-- A course belongs to one workspace.
CREATE TABLE courses (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    workspace_id INT UNSIGNED NOT NULL,
    code         VARCHAR(20) NOT NULL,
    name         VARCHAR(150) NOT NULL,
    instructor   VARCHAR(100) NOT NULL DEFAULT '',
    created_by   INT UNSIGNED NULL,
    UNIQUE (workspace_id, code),                    -- one team cannot have the same code twice
    FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by)   REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
