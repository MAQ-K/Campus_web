-- An invitation to join a workspace. The link holds a secret token; we store only its hash.
CREATE TABLE invitations (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    workspace_id INT UNSIGNED NOT NULL,
    email        VARCHAR(190) NOT NULL,
    role         ENUM('admin', 'member') NOT NULL DEFAULT 'member',
    token_hash   CHAR(64) NOT NULL UNIQUE,
    invited_by   INT UNSIGNED NOT NULL,
    expires_at   DATETIME NOT NULL,
    accepted_at  DATETIME NULL,                     -- NULL = not used yet
    FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE,
    FOREIGN KEY (invited_by)   REFERENCES users(id)      ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
