CREATE TABLE IF NOT EXISTS teacher_duty_roster_notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    academic_year VARCHAR(9) NOT NULL,
    term TINYINT UNSIGNED NOT NULL,
    week_start DATE NOT NULL,
    teacher_id INT UNSIGNED NOT NULL,
    notification_type ENUM('reminder','good_duty') NOT NULL,
    recipient_email VARCHAR(254) NOT NULL DEFAULT '',
    status ENUM('sent','failed','not_configured') NOT NULL,
    attempt_count SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    last_attempt_at DATETIME NOT NULL,
    sent_at DATETIME NULL,
    last_error VARCHAR(1000) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_teacher_duty_notification (
        academic_year, term, week_start, teacher_id, notification_type
    ),
    INDEX idx_teacher_duty_notification_due (week_start, notification_type, sent_at),
    CONSTRAINT fk_teacher_duty_notification_teacher
        FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
