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
