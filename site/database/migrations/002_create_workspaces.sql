-- A workspace is one team's private space. All content will belong to a workspace.
CREATE TABLE workspaces (
    id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
