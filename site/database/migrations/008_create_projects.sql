-- A team project.
CREATE TABLE projects (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    workspace_id INT UNSIGNED NOT NULL,
    name         VARCHAR(150) NOT NULL,
    description  TEXT NOT NULL,
    status       ENUM('active', 'on_hold', 'done') NOT NULL DEFAULT 'active',
    due_on       DATE NULL,
    created_by   INT UNSIGNED NULL,
    FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by)   REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
