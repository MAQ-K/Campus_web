-- Wrong passwords, kept for a short time to slow down guessing.
CREATE TABLE login_attempts (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email        VARCHAR(190) NOT NULL,
    ip           VARCHAR(45) NOT NULL,
    attempted_at DATETIME NOT NULL,
    KEY (email, ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
