-- e2060 SCHOOL - Student Management Schema
-- This migration creates all student-related tables

-- Grades/Streams table
CREATE TABLE IF NOT EXISTS grades (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    level INT UNSIGNED NOT NULL,
    description VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name),
    INDEX idx_level (level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Streams/Classes table
CREATE TABLE IF NOT EXISTS streams (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    grade_id INT UNSIGNED NOT NULL,
    name VARCHAR(50) NOT NULL,
    class_code VARCHAR(20),
    capacity INT UNSIGNED DEFAULT 50,
    form_teacher_id INT UNSIGNED NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (grade_id) REFERENCES grades(id) ON DELETE RESTRICT,
    FOREIGN KEY (form_teacher_id) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_grade_stream (grade_id, name),
    INDEX idx_grade_id (grade_id),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Students table
CREATE TABLE IF NOT EXISTS students (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admission_number VARCHAR(50) NOT NULL UNIQUE,
    first_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100),
    last_name VARCHAR(100) NOT NULL,
    gender VARCHAR(10),
    date_of_birth DATE,
    place_of_birth VARCHAR(100),
    nationality VARCHAR(50) DEFAULT 'Kenyan',
    national_id_number VARCHAR(50),
    
    -- Current enrollment
    grade_id INT UNSIGNED NOT NULL,
    stream_id INT UNSIGNED NOT NULL,
    admission_date DATE NOT NULL,
    status ENUM('Active', 'Inactive', 'Transferred', 'Graduated', 'Suspended') DEFAULT 'Active',
    
    -- Home address
    home_address TEXT,
    postal_code VARCHAR(20),
    city VARCHAR(100),
    county VARCHAR(100),
    
    -- Parents/Guardians
    father_name VARCHAR(100),
    father_phone VARCHAR(20),
    father_email VARCHAR(100),
    mother_name VARCHAR(100),
    mother_phone VARCHAR(20),
    mother_email VARCHAR(100),
    
    -- Guardian (if applicable)
    guardian_name VARCHAR(100),
    guardian_phone VARCHAR(20),
    guardian_email VARCHAR(100),
    guardian_relationship VARCHAR(50),
    guardian_address TEXT,
    
    -- Health information (optional)
    blood_group VARCHAR(5),
    allergies TEXT,
    medical_conditions TEXT,
    emergency_contact_name VARCHAR(100),
    emergency_contact_phone VARCHAR(20),
    emergency_contact_relationship VARCHAR(50),
    
    -- Files and media
    photo_path VARCHAR(255),
    birth_certificate_path VARCHAR(255),
    other_documents_path VARCHAR(255),
    
    -- Metadata
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT UNSIGNED,
    updated_by INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (grade_id) REFERENCES grades(id) ON DELETE RESTRICT,
    FOREIGN KEY (stream_id) REFERENCES streams(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
    
    INDEX idx_admission_number (admission_number),
    INDEX idx_first_name (first_name),
    INDEX idx_last_name (last_name),
    INDEX idx_grade_id (grade_id),
    INDEX idx_stream_id (stream_id),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at),
    INDEX idx_deleted_at (deleted_at),
    FULLTEXT INDEX idx_fulltext_student (first_name, middle_name, last_name, admission_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Student academic records
CREATE TABLE IF NOT EXISTS student_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    record_type VARCHAR(50) NOT NULL,
    description TEXT,
    academic_year VARCHAR(10),
    term INT,
    data JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    INDEX idx_student_id (student_id),
    INDEX idx_record_type (record_type),
    INDEX idx_academic_year (academic_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default grades
INSERT INTO grades (name, level, description) VALUES
('Grade 1', 1, 'Primary Grade 1'),
('Grade 2', 2, 'Primary Grade 2'),
('Grade 3', 3, 'Primary Grade 3'),
('Grade 4', 4, 'Primary Grade 4'),
('Grade 5', 5, 'Primary Grade 5'),
('Grade 6', 6, 'Primary Grade 6'),
('Form 1', 7, 'Secondary Form 1 (Grade 7)'),
('Form 2', 8, 'Secondary Form 2 (Grade 8)'),
('Form 3', 9, 'Secondary Form 3 (Grade 9)'),
('Form 4', 10, 'Secondary Form 4 (Grade 10)')
ON DUPLICATE KEY UPDATE name = name;

-- Insert default streams for Grade 1
INSERT INTO streams (grade_id, name, class_code, capacity, is_active)
SELECT g.id, 'Stream A', '1A', 50, TRUE
FROM grades g WHERE g.name = 'Grade 1'
ON DUPLICATE KEY UPDATE streams.name = 'Stream A';

INSERT INTO streams (grade_id, name, class_code, capacity, is_active)
SELECT g.id, 'Stream B', '1B', 50, TRUE
FROM grades g WHERE g.name = 'Grade 1'
ON DUPLICATE KEY UPDATE streams.name = 'Stream B';
