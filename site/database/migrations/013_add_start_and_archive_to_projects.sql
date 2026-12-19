-- A project can have a start date (the timeline starts there) and can be archived:
-- hidden from Home and the project list, but not deleted, so it can be restored.
ALTER TABLE projects
    ADD COLUMN starts_on   DATE NULL AFTER status,
    ADD COLUMN archived_at DATETIME NULL;
