-- When the person last opened a page.
ALTER TABLE users ADD COLUMN last_seen_at DATETIME NULL;
