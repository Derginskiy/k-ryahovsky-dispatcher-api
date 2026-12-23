ALTER TABLE users ADD COLUMN IF NOT EXISTS token_until DATETIME NULL;
ALTER TABLE appeals ADD COLUMN IF NOT EXISTS result VARCHAR(1000) NULL;
CREATE INDEX IF NOT EXISTS idx_queue ON appeals (status, deadline_at);

CREATE TABLE IF NOT EXISTS appeal_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    appeal_id INT UNSIGNED NOT NULL,
    actor_id INT UNSIGNED NOT NULL,
    action VARCHAR(24) NOT NULL,
    result VARCHAR(1000) NULL,
    status VARCHAR(20) NOT NULL,
    priority VARCHAR(20) NOT NULL,
    executor_id INT UNSIGNED NULL,
    deadline_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_history (appeal_id,id),
    CONSTRAINT fk_event_appeal FOREIGN KEY (appeal_id) REFERENCES appeals(id),
    CONSTRAINT fk_event_user FOREIGN KEY (actor_id) REFERENCES users(id),
    CONSTRAINT fk_event_executor FOREIGN KEY (executor_id) REFERENCES executors(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE appeal_events ADD COLUMN IF NOT EXISTS result VARCHAR(1000) NULL;

CREATE TABLE IF NOT EXISTS appeal_photos (
    appeal_id INT UNSIGNED NOT NULL PRIMARY KEY,
    mime VARCHAR(16) NOT NULL,
    content MEDIUMBLOB NOT NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_photo_appeal FOREIGN KEY (appeal_id) REFERENCES appeals(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
