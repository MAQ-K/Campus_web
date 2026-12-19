-- One row per person who can sign in.
CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(190) NOT NULL UNIQUE,     -- UNIQUE: two accounts cannot share an email
    password_hash VARCHAR(255) NOT NULL,            -- never the password itself
    bio           VARCHAR(300) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
