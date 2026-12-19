-- A to-do inside a project. assignee_id is the one person responsible (or NULL).
CREATE TABLE tasks (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    workspace_id INT UNSIGNED NOT NULL,
    project_id   INT UNSIGNED NOT NULL,
    title        VARCHAR(200) NOT NULL,
    status       ENUM('todo', 'done') NOT NULL DEFAULT 'todo',
    assignee_id  INT UNSIGNED NULL,
    due_at       DATETIME NULL,
    created_by   INT UNSIGNED NULL,
    FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id)   REFERENCES projects(id)   ON DELETE CASCADE,
    FOREIGN KEY (assignee_id)  REFERENCES users(id)      ON DELETE SET NULL,
    FOREIGN KEY (created_by)   REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
