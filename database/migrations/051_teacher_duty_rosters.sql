CREATE TABLE IF NOT EXISTS teacher_duty_rosters (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    academic_year VARCHAR(9) NOT NULL,
    term TINYINT UNSIGNED NOT NULL,
    week_start DATE NOT NULL,
    teacher_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_teacher_duty_week_teacher (academic_year, term, week_start, teacher_id),
    INDEX idx_teacher_duty_term_week (academic_year, term, week_start),
    CONSTRAINT fk_teacher_duty_roster_teacher
        FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
