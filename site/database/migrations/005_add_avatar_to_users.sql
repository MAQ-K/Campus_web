-- The picture: '' = show initials, otherwise a file name (a built-in avatar or an uploaded photo).
ALTER TABLE users ADD COLUMN avatar VARCHAR(255) NOT NULL DEFAULT '' AFTER password_hash;
