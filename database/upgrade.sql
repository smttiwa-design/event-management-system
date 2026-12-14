USE event_management;

-- Upgrade an existing v1-v5 Event Management System database.
-- Back up first. Already assigned login details, passwords and passes are preserved.
-- Current v5 installations do not need a database change for this file cleanup.
-- Safe to rerun. New installations should use database.sql instead.

-- Account fields and event photos (includes the former v2-v4 schema changes).
SET @ems_column_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'roll_number');
SET @ems_upgrade_sql = IF(@ems_column_exists = 0, 'ALTER TABLE users ADD COLUMN roll_number VARCHAR(50) NULL AFTER name', 'SELECT 1');
PREPARE ems_upgrade FROM @ems_upgrade_sql;
EXECUTE ems_upgrade;
DEALLOCATE PREPARE ems_upgrade;

SET @ems_column_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'college');
SET @ems_upgrade_sql = IF(@ems_column_exists = 0, 'ALTER TABLE users ADD COLUMN college VARCHAR(190) NOT NULL DEFAULT '''' AFTER roll_number', 'SELECT 1');
PREPARE ems_upgrade FROM @ems_upgrade_sql;
EXECUTE ems_upgrade;
DEALLOCATE PREPARE ems_upgrade;

SET @ems_column_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'event_registrations' AND COLUMN_NAME = 'attendee_name');
SET @ems_upgrade_sql = IF(@ems_column_exists = 0, 'ALTER TABLE event_registrations ADD COLUMN attendee_name VARCHAR(100) NULL AFTER user_id', 'SELECT 1');
PREPARE ems_upgrade FROM @ems_upgrade_sql;
EXECUTE ems_upgrade;
DEALLOCATE PREPARE ems_upgrade;

SET @ems_column_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'events' AND COLUMN_NAME = 'image_path');
SET @ems_upgrade_sql = IF(@ems_column_exists = 0, 'ALTER TABLE events ADD COLUMN image_path VARCHAR(255) NULL AFTER capacity', 'SELECT 1');
PREPARE ems_upgrade FROM @ems_upgrade_sql;
EXECUTE ems_upgrade;
DEALLOCATE PREPARE ems_upgrade;

-- Give existing accounts a unique temporary login ID. No password is reset.
-- The original demo administrator receives ADMIN001; other IDs use the primary key.
SET @ems_demo_admin_id = (SELECT MIN(id) FROM users WHERE role = 'admin' AND email = 'admin@eventora.test');
SET @ems_demo_roll_free = (SELECT COUNT(*) = 0 FROM users WHERE roll_number = 'ADMIN001');
UPDATE users
SET roll_number = CASE
    WHEN id = @ems_demo_admin_id AND @ems_demo_roll_free = 1 THEN 'ADMIN001'
    WHEN role = 'admin' THEN CONCAT('ADMIN-', id)
    ELSE CONCAT('USER-', id)
END
WHERE roll_number IS NULL OR TRIM(roll_number) = '';

ALTER TABLE users MODIFY COLUMN roll_number VARCHAR(50) NOT NULL;

SET @ems_roll_index_exists = (
    SELECT COUNT(*) FROM (
        SELECT INDEX_NAME FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND NON_UNIQUE = 0
        GROUP BY INDEX_NAME
        HAVING COUNT(*) = 1 AND MAX(COLUMN_NAME) = 'roll_number'
    ) AS roll_indexes
);
SET @ems_upgrade_sql = IF(@ems_roll_index_exists = 0,
    'ALTER TABLE users ADD UNIQUE KEY uq_users_roll_number (roll_number)', 'SELECT 1');
PREPARE ems_upgrade FROM @ems_upgrade_sql;
EXECUTE ems_upgrade;
DEALLOCATE PREPARE ems_upgrade;

UPDATE event_registrations r JOIN users u ON u.id = r.user_id
SET r.attendee_name = u.name
WHERE r.attendee_name IS NULL OR r.attendee_name = '';

-- Categories, QR admission and optional email (former v5 changes).
SET @ems_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='events' AND COLUMN_NAME='category');
SET @ems_sql = IF(@ems_exists=0, 'ALTER TABLE events ADD COLUMN category VARCHAR(30) NOT NULL DEFAULT ''Community''', 'SELECT 1');
PREPARE ems_stmt FROM @ems_sql; EXECUTE ems_stmt; DEALLOCATE PREPARE ems_stmt;

SET @ems_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='event_registrations' AND COLUMN_NAME='pass_token');
SET @ems_sql = IF(@ems_exists=0, 'ALTER TABLE event_registrations ADD COLUMN pass_token CHAR(64) NULL', 'SELECT 1');
PREPARE ems_stmt FROM @ems_sql; EXECUTE ems_stmt; DEALLOCATE PREPARE ems_stmt;

SET @ems_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='event_registrations' AND COLUMN_NAME='pass_code');
SET @ems_sql = IF(@ems_exists=0, 'ALTER TABLE event_registrations ADD COLUMN pass_code CHAR(12) NULL', 'SELECT 1');
PREPARE ems_stmt FROM @ems_sql; EXECUTE ems_stmt; DEALLOCATE PREPARE ems_stmt;

SET @ems_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='event_registrations' AND COLUMN_NAME='checked_in_at');
SET @ems_sql = IF(@ems_exists=0, 'ALTER TABLE event_registrations ADD COLUMN checked_in_at DATETIME NULL', 'SELECT 1');
PREPARE ems_stmt FROM @ems_sql; EXECUTE ems_stmt; DEALLOCATE PREPARE ems_stmt;

SET @ems_exists = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='event_registrations' AND COLUMN_NAME='checked_in_by');
SET @ems_sql = IF(@ems_exists=0, 'ALTER TABLE event_registrations ADD COLUMN checked_in_by INT UNSIGNED NULL', 'SELECT 1');
PREPARE ems_stmt FROM @ems_sql; EXECUTE ems_stmt; DEALLOCATE PREPARE ems_stmt;

SET @ems_exists = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='event_registrations' AND INDEX_NAME='uq_pass_token');
SET @ems_sql = IF(@ems_exists=0, 'ALTER TABLE event_registrations ADD UNIQUE KEY uq_pass_token (pass_token)', 'SELECT 1');
PREPARE ems_stmt FROM @ems_sql; EXECUTE ems_stmt; DEALLOCATE PREPARE ems_stmt;

SET @ems_exists = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='event_registrations' AND INDEX_NAME='uq_pass_code');
SET @ems_sql = IF(@ems_exists=0, 'ALTER TABLE event_registrations ADD UNIQUE KEY uq_pass_code (pass_code)', 'SELECT 1');
PREPARE ems_stmt FROM @ems_sql; EXECUTE ems_stmt; DEALLOCATE PREPARE ems_stmt;

SET @ems_exists = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='event_registrations' AND INDEX_NAME='idx_registration_status');
SET @ems_sql = IF(@ems_exists=0, 'ALTER TABLE event_registrations ADD INDEX idx_registration_status (interest_status, event_id)', 'SELECT 1');
PREPARE ems_stmt FROM @ems_sql; EXECUTE ems_stmt; DEALLOCATE PREPARE ems_stmt;

SET @ems_exists = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='event_registrations' AND INDEX_NAME='idx_registration_user');
SET @ems_sql = IF(@ems_exists=0, 'ALTER TABLE event_registrations ADD INDEX idx_registration_user (user_id, interest_status)', 'SELECT 1');
PREPARE ems_stmt FROM @ems_sql; EXECUTE ems_stmt; DEALLOCATE PREPARE ems_stmt;

SET @ems_exists = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='event_registrations' AND CONSTRAINT_NAME='fk_checkin_admin');
SET @ems_sql = IF(@ems_exists=0, 'ALTER TABLE event_registrations ADD CONSTRAINT fk_checkin_admin FOREIGN KEY (checked_in_by) REFERENCES users(id) ON DELETE SET NULL', 'SELECT 1');
PREPARE ems_stmt FROM @ems_sql; EXECUTE ems_stmt; DEALLOCATE PREPARE ems_stmt;


CREATE TABLE IF NOT EXISTS user_interests (
    user_id INT UNSIGNED NOT NULL,
    category VARCHAR(30) NOT NULL,
    PRIMARY KEY (user_id, category),
    CONSTRAINT fk_interest_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS email_outbox (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    registration_id INT UNSIGNED NULL,
    dedupe_key VARCHAR(80) NOT NULL UNIQUE,
    recipient VARCHAR(190) NOT NULL,
    subject VARCHAR(190) NOT NULL,
    body TEXT NOT NULL,
    status ENUM('pending','sent','skipped') NOT NULL DEFAULT 'pending',
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sent_at DATETIME NULL,
    INDEX idx_mail_pending (status, attempts),
    CONSTRAINT fk_mail_registration FOREIGN KEY (registration_id) REFERENCES event_registrations(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_resets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    code_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    used_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_password_reset_user (user_id, used_at),
    CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    identifier_hash CHAR(64) NOT NULL,
    ip_hash CHAR(64) NOT NULL,
    attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_attempt_account (identifier_hash, ip_hash, attempted_at),
    INDEX idx_login_attempt_ip (ip_hash, attempted_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS php_sessions (
    id VARCHAR(128) NOT NULL PRIMARY KEY,
    data MEDIUMBLOB NOT NULL,
    expires_at INT UNSIGNED NOT NULL,
    INDEX idx_php_sessions_expires (expires_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS event_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name CHAR(32) NOT NULL UNIQUE,
    mime VARCHAR(40) NOT NULL,
    bytes INT UNSIGNED NOT NULL,
    data MEDIUMBLOB NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS profile_photos (
    user_id INT UNSIGNED NOT NULL PRIMARY KEY,
    version CHAR(16) NOT NULL,
    mime VARCHAR(40) NOT NULL,
    bytes INT UNSIGNED NOT NULL,
    data MEDIUMBLOB NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_profile_photos_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;


-- Existing registrations receive their secure pass on first viewing.
SELECT 'Database upgrade complete' AS result;
