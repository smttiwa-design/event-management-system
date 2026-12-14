CREATE DATABASE IF NOT EXISTS event_management_local CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE event_management_local;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    roll_number VARCHAR(50) NOT NULL,
    college VARCHAR(190) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    phone VARCHAR(30) NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_roll_number (roll_number)
) ENGINE=InnoDB;


CREATE TABLE google_accounts (
    subject VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(160) NOT NULL,
    category VARCHAR(30) NOT NULL DEFAULT 'Community',
    description TEXT NOT NULL,
    venue VARCHAR(180) NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    capacity INT UNSIGNED NOT NULL DEFAULT 50,
    image_path VARCHAR(255) NULL,
    status ENUM('draft', 'published', 'completed') NOT NULL DEFAULT 'draft',
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_events_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_events_status_date (status, starts_at)
) ENGINE=InnoDB;

CREATE TABLE event_registrations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    attendee_name VARCHAR(100) NULL,
    pass_token CHAR(64) NULL,
    pass_code CHAR(12) NULL,
    checked_in_at DATETIME NULL,
    checked_in_by INT UNSIGNED NULL,
    interest_status ENUM('interested', 'registered', 'cancelled') NOT NULL DEFAULT 'interested',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pass_token (pass_token),
    UNIQUE KEY uq_pass_code (pass_code),
    INDEX idx_registration_status (interest_status, event_id),
    INDEX idx_registration_user (user_id, interest_status),
    CONSTRAINT fk_checkin_admin FOREIGN KEY (checked_in_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_event_user (event_id, user_id),
    CONSTRAINT fk_reg_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    CONSTRAINT fk_reg_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE feedback (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    event_id INT UNSIGNED NULL,
    rating TINYINT UNSIGNED NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_feedback_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_feedback_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE SET NULL,
    CONSTRAINT chk_feedback_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;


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

-- Demo admin login: ADMIN001 / Admin@123 (change details and password in Profile)
INSERT INTO users (name, roll_number, college, email, phone, password, role) VALUES
('System Administrator', 'ADMIN001', 'Demo College', 'admin@ems.test', '+91 90000 00000', '$2y$12$xHC/FJDg1GaJKABIn9JzZeiASL06haxfjxw8cuQoeqQ8z27xumVLG', 'admin');




-- Original design demo events, now backed by MySQL (illustrative schedules).
INSERT INTO events (title, category, description, venue, starts_at, ends_at, capacity, image_path, status, created_by) VALUES
('Afterglow: Campus Indie Night', 'Music', 'Three student bands take the stage at sunset, opening with stripped-back acoustic sets and closing with a full electric jam. Come early for a spot on the steps and vote for the song that closes the night.', 'Open Air Amphitheatre', '2027-01-09 17:30:00', '2027-01-09 21:00:00', 350, 'uploads/events/bab24589547e8e16f3e836a3b3c9a65e.jpg', 'published', 1),
('Pixel Clash: 5v5 Esports Cup', 'Technology', 'Sixteen squads compete in a knockout bracket with a best-of-three final on the big screen. Register individually, then check in with your five-player squad or join the team draw. PCs and headsets are provided.', 'Innovation Hub, Gaming Lab', '2027-01-16 10:00:00', '2027-01-16 17:00:00', 80, 'uploads/events/07327df64aed3e49bcbc367af1cc8fe4.jpg', 'published', 1),
('Boundary Rush: T10 Cricket Cup', 'Sports', 'Four college teams, two semifinals and a ten-over final. Watch the opening pairs face the new ball, follow the chase from the pavilion and help choose the player of the day. Registration is for spectator seating.', 'Main Cricket Ground', '2027-01-24 08:00:00', '2027-01-24 15:30:00', 180, 'uploads/events/d47f0d763d015feab28542ae6fb19799.jpg', 'published', 1),
('Golden Hour: Campus Photo Walk', 'Design', 'Using a phone or camera, turn a familiar route into a three-photo story. Start with shadows around the library, practice framing in the courtyard and finish with portraits in the evening light. Bring a charged device for the group review.', 'Central Library Steps', '2027-01-30 15:30:00', '2027-01-30 18:00:00', 30, 'uploads/events/b67b82cb80db9ed4c0cabe8d4afb78a8.jpg', 'published', 1),
('Floodlight Fives: Football Night', 'Sports', 'Take the pitch under the lights for a five-a-side tournament. Twelve teams play short group matches before the knockout rounds, with penalties to settle tied finals. Sign up as a player and bring turf shoes and shin guards.', 'South Campus Football Turf', '2027-02-06 17:00:00', '2027-02-06 21:00:00', 60, 'uploads/events/88c4d0deaf794b2854d0eddb4ba9dce9.jpg', 'published', 1);

CREATE TABLE IF NOT EXISTS booking_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    event_id INT UNSIGNED NOT NULL,
    registration_id INT UNSIGNED NULL UNIQUE,
    original_registration INT UNSIGNED NOT NULL,
    title VARCHAR(160) NOT NULL,
    venue VARCHAR(180) NOT NULL,
    attendee_name VARCHAR(100) NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    booked_at DATETIME NOT NULL,
    checked_in_at DATETIME NULL,
    cancelled TINYINT(1) NOT NULL DEFAULT 0,
    INDEX history_owner (user_id, booked_at),
    FOREIGN KEY (registration_id) REFERENCES event_registrations(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS event_landmarks (
    event_id INT UNSIGNED PRIMARY KEY,
    landmark VARCHAR(180) NOT NULL,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO booking_history
    (user_id,event_id,registration_id,original_registration,title,venue,attendee_name,starts_at,ends_at,booked_at,checked_in_at,cancelled)
SELECT r.user_id,e.id,IF(r.interest_status='registered',r.id,NULL),r.id,e.title,e.venue,
       COALESCE(NULLIF(r.attendee_name,''),u.name),e.starts_at,e.ends_at,r.created_at,r.checked_in_at,
       r.interest_status='cancelled'
FROM event_registrations r JOIN events e ON e.id=r.event_id JOIN users u ON u.id=r.user_id
WHERE r.interest_status IN ('registered','cancelled')
  AND NOT EXISTS (SELECT 1 FROM booking_history h WHERE h.original_registration=r.id);

INSERT IGNORE INTO event_landmarks (event_id,landmark)
SELECT id,'Central Library' FROM events WHERE venue='Central Library Steps'
UNION ALL SELECT id,'Innovation Hub' FROM events WHERE venue='Innovation Hub, Gaming Lab';
