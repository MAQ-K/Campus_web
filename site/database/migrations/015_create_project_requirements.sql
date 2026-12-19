-- What a project is graded on: one line each, ticked off when it is met.
CREATE TABLE project_requirements (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    workspace_id INT UNSIGNED NOT NULL,
    project_id   INT UNSIGNED NOT NULL,
    text         VARCHAR(300) NOT NULL,
    is_done      TINYINT(1) NOT NULL DEFAULT 0,
    created_by   INT UNSIGNED NULL,
    FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id)   REFERENCES projects(id)   ON DELETE CASCADE,
    FOREIGN KEY (created_by)   REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
