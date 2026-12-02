-- e2060 SCHOOL - Grading & Assessments Schema
-- This migration creates tables for assessment types, marks, grades, and performance tracking

-- Grading scales (e.g., A, B, C, D, E or Excellent, Good, etc.)
CREATE TABLE IF NOT EXISTS grading_scales (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    scale_type VARCHAR(50),
    grade_level INT UNSIGNED,
    assessment_type VARCHAR(100),
    academic_year VARCHAR(10),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_scale (name, grade_level, assessment_type, academic_year),
    INDEX idx_name (name),
    INDEX idx_is_active (is_active),
    INDEX idx_grade_level (grade_level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE grading_scales
    ADD COLUMN IF NOT EXISTS grade_level INT UNSIGNED AFTER scale_type,
    ADD COLUMN IF NOT EXISTS assessment_type VARCHAR(100) AFTER grade_level,
    ADD COLUMN IF NOT EXISTS academic_year VARCHAR(10) AFTER assessment_type;

-- Grading scale ranges (A: 90-100, B: 80-89, etc.) - KNEC Compliant
CREATE TABLE IF NOT EXISTS grading_scale_ranges (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    grading_scale_id INT UNSIGNED NOT NULL,
    grade_code VARCHAR(10) NOT NULL,
    grade_name VARCHAR(50) NOT NULL,
    min_score DECIMAL(5, 2) NOT NULL,
    max_score DECIMAL(5, 2) NOT NULL,
    description TEXT,
    color_code VARCHAR(10),
    points DECIMAL(4, 2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (grading_scale_id) REFERENCES grading_scales(id) ON DELETE CASCADE,
    UNIQUE KEY unique_range (grading_scale_id, min_score, max_score),
    INDEX idx_grade_code (grade_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Assessment rubrics (for qualitative assessment)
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

-- Grading audit log (track changes)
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

-- Assessment submission status (draft/submitted)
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

-- Bulk marks import tracking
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

-- Assessment types (e.g., Quiz, Test, Assignment, Exam)
CREATE TABLE IF NOT EXISTS assessment_types (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    weight_percentage INT UNSIGNED DEFAULT 10,
    max_score INT UNSIGNED DEFAULT 100,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Assessments/Examinations
CREATE TABLE IF NOT EXISTS assessments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    assessment_type_id INT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    academic_year VARCHAR(10) NOT NULL,
    term INT UNSIGNED,
    assessment_date DATE NOT NULL,
    due_date DATE,
    max_score INT UNSIGNED DEFAULT 100,
    grading_scale_id INT UNSIGNED,
    created_by INT UNSIGNED,
    status ENUM('Scheduled', 'Active', 'Completed', 'Cancelled') DEFAULT 'Scheduled',
    is_locked BOOLEAN DEFAULT FALSE,
    locked_at TIMESTAMP NULL,
    locked_by INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT,
    FOREIGN KEY (assessment_type_id) REFERENCES assessment_types(id) ON DELETE RESTRICT,
    FOREIGN KEY (grading_scale_id) REFERENCES grading_scales(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES teachers(id) ON DELETE SET NULL,
    FOREIGN KEY (locked_by) REFERENCES teachers(id) ON DELETE SET NULL,
    INDEX idx_academic_year (academic_year),
    INDEX idx_term (term),
    INDEX idx_assessment_date (assessment_date),
    INDEX idx_status (status),
    INDEX idx_is_locked (is_locked)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Student marks/scores for assessments
CREATE TABLE IF NOT EXISTS student_marks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    assessment_id INT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    score DECIMAL(5, 2),
    percentage DECIMAL(5, 2),
    grade_code VARCHAR(10),
    performance_level VARCHAR(50),
    teacher_comment TEXT,
    is_marked BOOLEAN DEFAULT FALSE,
    marked_by INT UNSIGNED,
    marked_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (marked_by) REFERENCES teachers(id) ON DELETE SET NULL,
    UNIQUE KEY unique_mark (assessment_id, student_id),
    INDEX idx_student_id (student_id),
    INDEX idx_is_marked (is_marked),
    INDEX idx_grade_code (grade_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Term grades (consolidated grades for a term)
CREATE TABLE IF NOT EXISTS term_grades (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    academic_year VARCHAR(10) NOT NULL,
    term INT UNSIGNED NOT NULL,
    total_score DECIMAL(5, 2),
    weighted_score DECIMAL(5, 2),
    grade_code VARCHAR(10),
    grade_name VARCHAR(50),
    position_in_class INT UNSIGNED,
    position_in_grade INT UNSIGNED,
    remarks TEXT,
    grading_scale_id INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (grading_scale_id) REFERENCES grading_scales(id) ON DELETE SET NULL,
    UNIQUE KEY unique_term_grade (student_id, subject_id, class_id, academic_year, term),
    INDEX idx_academic_year (academic_year),
    INDEX idx_term (term),
    INDEX idx_grade_code (grade_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Student performance tracking
CREATE TABLE IF NOT EXISTS student_performance (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    academic_year VARCHAR(10) NOT NULL,
    term INT UNSIGNED NOT NULL,
    average_score DECIMAL(5, 2),
    progress_status VARCHAR(50),
    trend VARCHAR(20),
    strength TEXT,
    weakness TEXT,
    teacher_comments TEXT,
    needs_intervention BOOLEAN DEFAULT FALSE,
    intervention_type VARCHAR(100),
    updated_by INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT,
    FOREIGN KEY (updated_by) REFERENCES teachers(id) ON DELETE SET NULL,
    UNIQUE KEY unique_performance (student_id, subject_id, academic_year, term),
    INDEX idx_academic_year (academic_year),
    INDEX idx_needs_intervention (needs_intervention)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert KNEC-Compliant Grading Scales for different grade levels
-- Grade 1-3: Numeric Scale
INSERT INTO grading_scales (name, description, scale_type, grade_level, assessment_type, academic_year, is_active) VALUES
('Primary Early - Numeric', 'Grades 1-3 numeric grading', 'Numeric', 1, 'Overall', '2026', TRUE)
ON DUPLICATE KEY UPDATE is_active = TRUE;

-- Grade 4-5: Letter Scale
INSERT INTO grading_scales (name, description, scale_type, grade_level, assessment_type, academic_year, is_active) VALUES
('Primary Upper - Letter', 'Grades 4-5 letter grading', 'Letter', 4, 'Overall', '2026', TRUE)
ON DUPLICATE KEY UPDATE is_active = TRUE;

-- Grade 6: CBC Transition
INSERT INTO grading_scales (name, description, scale_type, grade_level, assessment_type, academic_year, is_active) VALUES
('Grade 6 - CBC', 'Grade 6 CBC grading scale', 'CBC', 6, 'Overall', '2026', TRUE)
ON DUPLICATE KEY UPDATE is_active = TRUE;

-- Form 1-2: KNEC Letter Scale
INSERT INTO grading_scales (name, description, scale_type, grade_level, assessment_type, academic_year, is_active) VALUES
('Secondary Lower - KNEC', 'Forms 1-2 KNEC grading', 'Letter', 9, 'Overall', '2026', TRUE)
ON DUPLICATE KEY UPDATE is_active = TRUE;

-- Form 3-4: KNEC A-E Scale (for final exams)
INSERT INTO grading_scales (name, description, scale_type, grade_level, assessment_type, academic_year, is_active) VALUES
('Secondary Upper - KNEC', 'Forms 3-4 KNEC final grading', 'Letter', 11, 'Exam', '2026', TRUE)
ON DUPLICATE KEY UPDATE is_active = TRUE;

-- Insert grading scale ranges for Primary Upper (4-5) - KNEC Compliant
INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, color_code, points) 
SELECT id, 'EE', 'Exceeds Expectation', 80, 100, '#059669', 4.0 FROM grading_scales WHERE name = 'Primary Upper - Letter'
ON DUPLICATE KEY UPDATE grade_code = VALUES(grade_code);

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, color_code, points) 
SELECT id, 'ME', 'Meets Expectation', 65, 79, '#0891b2', 3.5 FROM grading_scales WHERE name = 'Primary Upper - Letter'
ON DUPLICATE KEY UPDATE grade_code = VALUES(grade_code);

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, color_code, points) 
SELECT id, 'AE', 'Approaches Expectation', 50, 64, '#d97706', 2.5 FROM grading_scales WHERE name = 'Primary Upper - Letter'
ON DUPLICATE KEY UPDATE grade_code = VALUES(grade_code);

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, color_code, points) 
SELECT id, 'BE', 'Below Expectation', 0, 49, '#ef4444', 1.0 FROM grading_scales WHERE name = 'Primary Upper - Letter'
ON DUPLICATE KEY UPDATE grade_code = VALUES(grade_code);

-- Insert grading scale ranges for Secondary Upper (Forms 3-4) - Traditional A-E
INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, color_code, points) 
SELECT id, 'A', 'Excellent', 80, 100, '#059669', 5.0 FROM grading_scales WHERE name = 'Secondary Upper - KNEC'
ON DUPLICATE KEY UPDATE grade_code = VALUES(grade_code);

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, color_code, points) 
SELECT id, 'B', 'Good', 70, 79, '#0891b2', 4.0 FROM grading_scales WHERE name = 'Secondary Upper - KNEC'
ON DUPLICATE KEY UPDATE grade_code = VALUES(grade_code);

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, color_code, points) 
SELECT id, 'C', 'Satisfactory', 60, 69, '#f59e0b', 3.0 FROM grading_scales WHERE name = 'Secondary Upper - KNEC'
ON DUPLICATE KEY UPDATE grade_code = VALUES(grade_code);

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, color_code, points) 
SELECT id, 'D', 'Adequate', 50, 59, '#ef4444', 2.0 FROM grading_scales WHERE name = 'Secondary Upper - KNEC'
ON DUPLICATE KEY UPDATE grade_code = VALUES(grade_code);

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, color_code, points) 
SELECT id, 'E', 'Poor', 0, 49, '#dc2626', 1.0 FROM grading_scales WHERE name = 'Secondary Upper - KNEC'
ON DUPLICATE KEY UPDATE grade_code = VALUES(grade_code);

-- Insert default assessment types
INSERT INTO assessment_types (name, description, weight_percentage, max_score) VALUES
('Quiz', 'Short assessment quiz', 10, 20),
('Test', 'Formal test/exam', 20, 50),
('Assignment', 'Homework assignment', 15, 30),
('Project', 'Group or individual project', 15, 50),
('Exam', 'Major examination', 40, 100),
('Practical', 'Practical/Lab work', 10, 30)
ON DUPLICATE KEY UPDATE name = VALUES(name);
