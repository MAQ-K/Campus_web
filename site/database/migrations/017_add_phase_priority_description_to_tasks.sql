-- A task can belong to a phase, has a priority and a longer description.
-- Deleting a phase keeps its tasks: their phase_id just becomes NULL ("No phase").
ALTER TABLE tasks
    ADD COLUMN phase_id    INT UNSIGNED NULL AFTER project_id,
    ADD COLUMN description TEXT NOT NULL DEFAULT '' AFTER title,
    ADD COLUMN priority    ENUM('low', 'normal', 'high') NOT NULL DEFAULT 'normal' AFTER status,
    ADD FOREIGN KEY (phase_id) REFERENCES phases(id) ON DELETE SET NULL;
