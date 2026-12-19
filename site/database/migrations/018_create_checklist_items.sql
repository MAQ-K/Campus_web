-- Small steps inside one task. Only the person the task is assigned to ticks them.
CREATE TABLE checklist_items (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    task_id    INT UNSIGNED NOT NULL,
    text       VARCHAR(300) NOT NULL,
    is_done    TINYINT(1) NOT NULL DEFAULT 0,
    created_by INT UNSIGNED NULL,
    FOREIGN KEY (task_id)    REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
