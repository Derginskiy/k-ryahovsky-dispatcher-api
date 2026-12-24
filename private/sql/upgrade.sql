-- MariaDB. Переход с версии 2.0 после резервного копирования.
ALTER TABLE users ADD COLUMN IF NOT EXISTS executor_id INT UNSIGNED NULL,
    ALTER COLUMN role SET DEFAULT 'resident',
    ADD CONSTRAINT fk_user_team FOREIGN KEY (executor_id) REFERENCES executors(id);
ALTER TABLE appeals ADD COLUMN IF NOT EXISTS resident_id INT UNSIGNED NULL,
    ADD CONSTRAINT fk_resident FOREIGN KEY (resident_id) REFERENCES users(id);
ALTER TABLE appeal_events ADD COLUMN IF NOT EXISTS actor_role VARCHAR(20) NULL,
    ADD COLUMN IF NOT EXISTS reason VARCHAR(1000) NULL;
ALTER TABLE appeals MODIFY status VARCHAR(32) NOT NULL DEFAULT 'new';
ALTER TABLE appeal_events MODIFY status VARCHAR(32) NOT NULL;
UPDATE appeal_events e JOIN users u ON e.actor_id=u.id SET e.actor_role=u.role WHERE e.actor_role IS NULL;
ALTER TABLE appeal_events MODIFY actor_role VARCHAR(20) NOT NULL;
UPDATE users SET auth_key=NULL, token_until=NULL WHERE auth_key IS NOT NULL;
DELETE FROM appeal_events WHERE action='photo';
DROP TABLE IF EXISTS appeal_photos;
ALTER TABLE appeals DROP COLUMN IF EXISTS photo_path;
