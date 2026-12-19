-- The steps of a project's plan (Requirements, Design, Build...). position = the order, 1 first.
CREATE TABLE phases (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    workspace_id INT UNSIGNED NOT NULL,
    project_id   INT UNSIGNED NOT NULL,
    position     SMALLINT UNSIGNED NOT NULL,
    name         VARCHAR(150) NOT NULL,
    goal         TEXT NOT NULL,
    starts_on    DATE NULL,
    ends_on      DATE NULL,
    status       ENUM('not_started', 'in_progress', 'done') NOT NULL DEFAULT 'not_started',
    created_by   INT UNSIGNED NULL,
    FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id)   REFERENCES projects(id)   ON DELETE CASCADE,
    FOREIGN KEY (created_by)   REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
