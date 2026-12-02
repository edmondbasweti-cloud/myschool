-- e2060 SCHOOL - Enhanced Grading Schema
-- Adds support for rubrics, audit logging, and submission workflow

-- Update grading_scales table
ALTER TABLE grading_scales MODIFY COLUMN name VARCHAR(100) NOT NULL;
ALTER TABLE grading_scales ADD COLUMN IF NOT EXISTS grade_level INT UNSIGNED AFTER scale_type;
ALTER TABLE grading_scales ADD COLUMN IF NOT EXISTS assessment_type VARCHAR(100) AFTER grade_level;
ALTER TABLE grading_scales ADD COLUMN IF NOT EXISTS academic_year VARCHAR(10) AFTER assessment_type;
ALTER TABLE grading_scales DROP INDEX IF EXISTS name;
ALTER TABLE grading_scales ADD UNIQUE KEY IF NOT EXISTS unique_scale (name, grade_level, assessment_type, academic_year);

-- Add columns to assessments table
ALTER TABLE assessments ADD COLUMN IF NOT EXISTS is_locked BOOLEAN DEFAULT FALSE;
ALTER TABLE assessments ADD COLUMN IF NOT EXISTS locked_at TIMESTAMP NULL;
ALTER TABLE assessments ADD COLUMN IF NOT EXISTS locked_by INT UNSIGNED;
ALTER TABLE assessments ADD INDEX IF NOT EXISTS idx_is_locked (is_locked);
ALTER TABLE assessments ADD FOREIGN KEY IF NOT EXISTS fk_locked_by (locked_by) REFERENCES teachers(id) ON DELETE SET NULL;

-- Add columns to student_marks table
ALTER TABLE student_marks ADD COLUMN IF NOT EXISTS percentage DECIMAL(5, 2);
ALTER TABLE student_marks ADD COLUMN IF NOT EXISTS performance_level VARCHAR(50);
ALTER TABLE student_marks ADD COLUMN IF NOT EXISTS teacher_comment TEXT AFTER remarks;
UPDATE student_marks
SET teacher_comment = remarks
WHERE teacher_comment IS NULL AND remarks IS NOT NULL;
ALTER TABLE student_marks ADD INDEX IF NOT EXISTS idx_grade_code (grade_code);

-- Assessment rubrics table
CREATE TABLE IF NOT EXISTS assessment_rubrics (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    assessment_id INT UNSIGNED NOT NULL,
    criterion VARCHAR(255) NOT NULL,
    description TEXT,
    performance_level_1 VARCHAR(255),
    performance_level_2 VARCHAR(255),
    performance_level_3 VARCHAR(255),
    performance_level_4 VARCHAR(255),
    max_points INT UNSIGNED DEFAULT 10,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE,
    INDEX idx_assessment_id (assessment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Grading audit log table
CREATE TABLE IF NOT EXISTS grading_audit_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    assessment_id INT UNSIGNED,
    student_id INT UNSIGNED,
    action VARCHAR(100) NOT NULL,
    old_value TEXT,
    new_value TEXT,
    changed_by INT UNSIGNED NULL,
    ip_address VARCHAR(45),
    user_agent VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES teachers(id) ON DELETE SET NULL,
    INDEX idx_assessment_id (assessment_id),
    INDEX idx_student_id (student_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Assessment submission status table
CREATE TABLE IF NOT EXISTS assessment_submissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    assessment_id INT UNSIGNED NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    submitted_by INT UNSIGNED NULL,
    submitted_at TIMESTAMP NULL,
    status ENUM('Draft', 'Submitted', 'Locked', 'Rejected') DEFAULT 'Draft',
    rejection_reason TEXT,
    submitted_count INT UNSIGNED DEFAULT 0,
    total_marks_entered INT UNSIGNED DEFAULT 0,
    total_students INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (submitted_by) REFERENCES teachers(id) ON DELETE SET NULL,
    UNIQUE KEY unique_submission (assessment_id, class_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bulk marks import tracking table
CREATE TABLE IF NOT EXISTS marks_import_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    assessment_id INT UNSIGNED NOT NULL,
    imported_by INT UNSIGNED NULL,
    file_name VARCHAR(255),
    total_records INT UNSIGNED DEFAULT 0,
    successful_records INT UNSIGNED DEFAULT 0,
    failed_records INT UNSIGNED DEFAULT 0,
    import_data JSON,
    status ENUM('Pending', 'Processing', 'Completed', 'Failed') DEFAULT 'Pending',
    error_message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    
    FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE,
    FOREIGN KEY (imported_by) REFERENCES teachers(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Update KNEC-compliant grading scales
INSERT INTO grading_scales (name, description, scale_type, grade_level, assessment_type, academic_year, is_active) VALUES
('Primary Early - Numeric', 'Grades 1-3 numeric grading', 'Numeric', 1, 'Overall', '2026', TRUE)
ON DUPLICATE KEY UPDATE is_active = TRUE;

INSERT INTO grading_scales (name, description, scale_type, grade_level, assessment_type, academic_year, is_active) VALUES
('Primary Upper - Letter', 'Grades 4-5 letter grading', 'Letter', 4, 'Overall', '2026', TRUE)
ON DUPLICATE KEY UPDATE is_active = TRUE;

INSERT INTO grading_scales (name, description, scale_type, grade_level, assessment_type, academic_year, is_active) VALUES
('Grade 6 - CBC', 'Grade 6 CBC grading scale', 'CBC', 6, 'Overall', '2026', TRUE)
ON DUPLICATE KEY UPDATE is_active = TRUE;

INSERT INTO grading_scales (name, description, scale_type, grade_level, assessment_type, academic_year, is_active) VALUES
('Secondary Lower - KNEC', 'Forms 1-2 KNEC grading', 'Letter', 9, 'Overall', '2026', TRUE)
ON DUPLICATE KEY UPDATE is_active = TRUE;

INSERT INTO grading_scales (name, description, scale_type, grade_level, assessment_type, academic_year, is_active) VALUES
('Secondary Upper - KNEC', 'Forms 3-4 KNEC final grading', 'Letter', 11, 'Exam', '2026', TRUE)
ON DUPLICATE KEY UPDATE is_active = TRUE;
