CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    first_name VARCHAR(150) NOT NULL,
    last_name VARCHAR(150) NOT NULL,
    phone VARCHAR(50) NOT NULL,
    position VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'dispatcher',
    is_blocked TINYINT(1) NOT NULL DEFAULT 1,
    auth_key VARCHAR(128) NULL DEFAULT NULL,
    token_until DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_phone (phone),
    UNIQUE KEY uq_users_auth_key (auth_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS houses (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    address VARCHAR(250) NOT NULL,
    district VARCHAR(100) NOT NULL,
    building_type VARCHAR(20) NOT NULL,
    floors INT NOT NULL,
    entrances INT NOT NULL,
    apartments_count INT NOT NULL,
    description VARCHAR(1000) NULL DEFAULT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_houses_address (address)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appeal_types (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_appeal_types_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS executors (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    specialization VARCHAR(20) NOT NULL,
    phone VARCHAR(50) NOT NULL,
    zone VARCHAR(150) NULL DEFAULT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_executors_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appeals (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    house_id INT UNSIGNED NOT NULL,
    apartment VARCHAR(20) NULL DEFAULT NULL,
    type_id INT UNSIGNED NOT NULL,
    priority VARCHAR(20) NOT NULL,
    source VARCHAR(30) NOT NULL,
    applicant_name VARCHAR(150) NOT NULL,
    applicant_phone VARCHAR(50) NOT NULL,
    description VARCHAR(2000) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'new',
    executor_id INT UNSIGNED NULL DEFAULT NULL,
    deadline_at DATETIME NOT NULL,
    completed_at DATETIME NULL DEFAULT NULL,
    result VARCHAR(1000) NULL,
    photo_path VARCHAR(255) NULL DEFAULT NULL,
    created_by INT UNSIGNED NULL DEFAULT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_queue (status, deadline_at),
    KEY idx_appeals_status (status),
    KEY idx_appeals_house (house_id),
    KEY idx_appeals_type (type_id),
    KEY idx_appeals_executor (executor_id),
    KEY idx_appeals_created_at (created_at),
    KEY idx_appeals_deadline (deadline_at),
    CONSTRAINT fk_appeals_house FOREIGN KEY (house_id) REFERENCES houses (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_appeals_type FOREIGN KEY (type_id) REFERENCES appeal_types (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_appeals_executor FOREIGN KEY (executor_id) REFERENCES executors (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_appeals_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
