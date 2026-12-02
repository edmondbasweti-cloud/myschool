ALTER TABLE assessments MODIFY COLUMN max_score INT UNSIGNED NULL DEFAULT NULL;
ALTER TABLE assessments ADD COLUMN IF NOT EXISTS is_locked BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE assessments ADD COLUMN IF NOT EXISTS locked_at TIMESTAMP NULL;
ALTER TABLE assessments ADD COLUMN IF NOT EXISTS locked_by INT UNSIGNED NULL;
ALTER TABLE assessments ADD COLUMN IF NOT EXISTS created_by_user_id INT UNSIGNED NULL;

ALTER TABLE student_marks ADD COLUMN IF NOT EXISTS percentage DECIMAL(5,2) NULL;
ALTER TABLE student_marks ADD COLUMN IF NOT EXISTS performance_level VARCHAR(100) NULL;
ALTER TABLE student_marks ADD COLUMN IF NOT EXISTS teacher_comment TEXT NULL;
ALTER TABLE student_marks ADD COLUMN IF NOT EXISTS special_code VARCHAR(1) NULL;
ALTER TABLE student_marks ADD COLUMN IF NOT EXISTS is_missing BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE student_marks ADD COLUMN IF NOT EXISTS is_irregular BOOLEAN NOT NULL DEFAULT FALSE;

-- Some installations were created without migration 006, so create the
-- submissions table here before altering it. This is safe on databases where
-- the table already exists.
CREATE TABLE IF NOT EXISTS assessment_submissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    assessment_id INT UNSIGNED NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    submitted_by INT UNSIGNED NULL,
    submitted_at TIMESTAMP NULL,
    status ENUM('Draft','Submitted','Approved','Locked','Rejected') NOT NULL DEFAULT 'Draft',
    rejection_reason TEXT NULL,
    submitted_count INT UNSIGNED NOT NULL DEFAULT 0,
    total_marks_entered INT UNSIGNED NOT NULL DEFAULT 0,
    total_students INT UNSIGNED NOT NULL DEFAULT 0,
    submitted_by_user_id INT UNSIGNED NULL,
    approved_by_user_id INT UNSIGNED NULL,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_assessment_submissions_assessment
        FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE,
    CONSTRAINT fk_assessment_submissions_class
        FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    CONSTRAINT fk_assessment_submissions_teacher
        FOREIGN KEY (submitted_by) REFERENCES teachers(id) ON DELETE SET NULL,
    UNIQUE KEY unique_submission (assessment_id, class_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE assessment_submissions MODIFY COLUMN submitted_by INT UNSIGNED NULL;
ALTER TABLE assessment_submissions MODIFY COLUMN status ENUM('Draft','Submitted','Approved','Locked','Rejected') NOT NULL DEFAULT 'Draft';
ALTER TABLE assessment_submissions ADD COLUMN IF NOT EXISTS submitted_by_user_id INT UNSIGNED NULL;
ALTER TABLE assessment_submissions ADD COLUMN IF NOT EXISTS approved_by_user_id INT UNSIGNED NULL;
ALTER TABLE assessment_submissions ADD COLUMN IF NOT EXISTS approved_at TIMESTAMP NULL;

CREATE TABLE IF NOT EXISTS assessment_mark_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    assessment_id INT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    actor_user_id INT UNSIGNED NOT NULL,
    action VARCHAR(30) NOT NULL,
    old_value TEXT NULL,
    new_value TEXT NULL,
    reason TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_mark_history (assessment_id, student_id, created_at),
    INDEX idx_mark_history_actor (actor_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS assessment_workflow_audit (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    assessment_id INT UNSIGNED NOT NULL,
    actor_user_id INT UNSIGNED NOT NULL,
    action VARCHAR(30) NOT NULL,
    details TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_assessment_workflow (assessment_id, created_at),
    INDEX idx_assessment_workflow_actor (actor_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
