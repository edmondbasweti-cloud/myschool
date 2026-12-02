-- e2060 SCHOOL - Transcripts & Report Cards Schema
-- This migration creates tables for student transcripts, report cards, and academic records

-- Academic certificates and transcripts
CREATE TABLE IF NOT EXISTS academic_transcripts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    transcript_type VARCHAR(50) NOT NULL,
    academic_year VARCHAR(10) NOT NULL,
    term INT UNSIGNED,
    overall_grade VARCHAR(10),
    overall_score DECIMAL(5, 2),
    gpa DECIMAL(4, 3),
    rank_in_class INT UNSIGNED,
    rank_in_grade INT UNSIGNED,
    total_subjects INT UNSIGNED,
    passed_subjects INT UNSIGNED,
    failed_subjects INT UNSIGNED,
    status VARCHAR(50),
    comments TEXT,
    generated_by INT UNSIGNED,
    generated_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (generated_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_academic_year (academic_year),
    INDEX idx_transcript_type (transcript_type),
    INDEX idx_student_id (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Transcript details (subject-wise breakdown)
CREATE TABLE IF NOT EXISTS transcript_details (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transcript_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    subject_code VARCHAR(20),
    subject_name VARCHAR(100),
    total_score DECIMAL(5, 2),
    grade_code VARCHAR(10),
    grade_name VARCHAR(50),
    position INT UNSIGNED,
    credit_hours INT UNSIGNED,
    teacher_name VARCHAR(100),
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (transcript_id) REFERENCES academic_transcripts(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL,
    INDEX idx_subject_id (subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Report cards
CREATE TABLE IF NOT EXISTS report_cards (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    academic_year VARCHAR(10) NOT NULL,
    term INT UNSIGNED NOT NULL,
    stream_id INT UNSIGNED NOT NULL,
    class_total INT UNSIGNED,
    overall_grade VARCHAR(10),
    overall_score DECIMAL(5, 2),
    gpa DECIMAL(4, 3),
    position INT UNSIGNED,
    next_term_comment TEXT,
    principal_comment TEXT,
    form_teacher_comment TEXT,
    printed_count INT UNSIGNED DEFAULT 0,
    last_printed_at TIMESTAMP NULL,
    is_finalized BOOLEAN DEFAULT FALSE,
    finalized_by INT UNSIGNED,
    finalized_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (stream_id) REFERENCES streams(id) ON DELETE RESTRICT,
    FOREIGN KEY (finalized_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_report_card (student_id, academic_year, term),
    INDEX idx_academic_year (academic_year),
    INDEX idx_is_finalized (is_finalized)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Report card subject lines
CREATE TABLE IF NOT EXISTS report_card_subjects (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_card_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    subject_code VARCHAR(20),
    subject_name VARCHAR(100),
    score DECIMAL(5, 2),
    grade VARCHAR(10),
    grade_name VARCHAR(50),
    position INT UNSIGNED,
    remarks TEXT,
    teacher_remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (report_card_id) REFERENCES report_cards(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL,
    UNIQUE KEY unique_subject_line (report_card_id, subject_id),
    INDEX idx_subject_id (subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Student co-curricular activities
CREATE TABLE IF NOT EXISTS student_activities (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    activity_name VARCHAR(100) NOT NULL,
    activity_type VARCHAR(50),
    academic_year VARCHAR(10) NOT NULL,
    term INT UNSIGNED,
    description TEXT,
    performance_rating VARCHAR(50),
    certificate_earned BOOLEAN DEFAULT FALSE,
    achievement_level VARCHAR(50),
    teacher_comments TEXT,
    recorded_by INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES teachers(id) ON DELETE SET NULL,
    INDEX idx_academic_year (academic_year),
    INDEX idx_activity_type (activity_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Behavioral records
CREATE TABLE IF NOT EXISTS behavioral_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    academic_year VARCHAR(10) NOT NULL,
    term INT UNSIGNED,
    conduct_grade VARCHAR(10),
    discipline_case INT UNSIGNED DEFAULT 0,
    warning_count INT UNSIGNED DEFAULT 0,
    suspension_count INT UNSIGNED DEFAULT 0,
    punctuality VARCHAR(50),
    cooperation VARCHAR(50),
    neatness VARCHAR(50),
    honesty VARCHAR(50),
    general_comments TEXT,
    form_teacher_id INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (form_teacher_id) REFERENCES teachers(id) ON DELETE SET NULL,
    UNIQUE KEY unique_conduct (student_id, academic_year, term),
    INDEX idx_academic_year (academic_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Discipline cases
CREATE TABLE IF NOT EXISTS discipline_cases (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    case_type VARCHAR(100) NOT NULL,
    case_date DATE NOT NULL,
    description TEXT NOT NULL,
    severity VARCHAR(50),
    action_taken VARCHAR(100),
    action_details TEXT,
    reported_by INT UNSIGNED,
    status ENUM('Reported', 'Under Review', 'Resolved', 'Closed') DEFAULT 'Reported',
    follow_up_date DATE,
    parent_notification_date DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (reported_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_case_type (case_type),
    INDEX idx_status (status),
    INDEX idx_case_date (case_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Grade/Academic achievements (honors list, awards)
CREATE TABLE IF NOT EXISTS academic_achievements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    achievement_type VARCHAR(100) NOT NULL,
    achievement_title VARCHAR(255) NOT NULL,
    description TEXT,
    academic_year VARCHAR(10) NOT NULL,
    term INT UNSIGNED,
    award_date DATE,
    criteria_met TEXT,
    certificate_issued BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    INDEX idx_academic_year (academic_year),
    INDEX idx_achievement_type (achievement_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Student progress tracking over multiple terms
CREATE TABLE IF NOT EXISTS student_progress_tracking (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    academic_year VARCHAR(10) NOT NULL,
    term1_score DECIMAL(5, 2),
    term1_grade VARCHAR(10),
    term2_score DECIMAL(5, 2),
    term2_grade VARCHAR(10),
    term3_score DECIMAL(5, 2),
    term3_grade VARCHAR(10),
    yearly_average DECIMAL(5, 2),
    yearly_grade VARCHAR(10),
    progress_trend VARCHAR(50),
    performance_summary TEXT,
    intervention_needed BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_tracking (student_id, subject_id, academic_year),
    INDEX idx_academic_year (academic_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
