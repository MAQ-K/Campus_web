-- A project's materials, sorted into folders: an uploaded file, a link, or a written note.
-- folder NULL = "General". file_name is OUR random name in storage/files/; title is what people see.
CREATE TABLE project_materials (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    workspace_id INT UNSIGNED NOT NULL,
    project_id   INT UNSIGNED NOT NULL,
    kind         ENUM('file', 'link', 'note') NOT NULL,
    folder       VARCHAR(60) NULL,
    title        VARCHAR(255) NOT NULL,
    url          VARCHAR(2000) NULL,
    body         TEXT NULL,
    file_name    VARCHAR(64) NULL,
    size_bytes   INT UNSIGNED NULL,
    created_by   INT UNSIGNED NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id)   REFERENCES projects(id)   ON DELETE CASCADE,
    FOREIGN KEY (created_by)   REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
