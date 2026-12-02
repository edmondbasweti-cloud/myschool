-- e2060 SCHOOL - Academic Management Schema
-- This migration creates tables for academic subjects, teachers, and class assignments

-- Subjects table
CREATE TABLE IF NOT EXISTS subjects (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    category VARCHAR(50),
    department VARCHAR(100),
    credit_hours INT UNSIGNED DEFAULT 1,
    is_compulsory BOOLEAN DEFAULT TRUE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_code (code),
    INDEX idx_name (name),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Teachers table (extends users table)
CREATE TABLE IF NOT EXISTS teachers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    employee_number VARCHAR(50) NOT NULL UNIQUE,
    qualification VARCHAR(255),
    specialization VARCHAR(100),
    date_of_joining DATE,
    department VARCHAR(100),
    office_number VARCHAR(20),
    phone_number VARCHAR(20),
    experience_years INT UNSIGNED DEFAULT 0,
    is_form_teacher BOOLEAN DEFAULT FALSE,
    form_teacher_stream_id INT UNSIGNED NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (form_teacher_stream_id) REFERENCES streams(id) ON DELETE SET NULL,
    INDEX idx_employee_number (employee_number),
    INDEX idx_is_active (is_active),
    INDEX idx_deleted_at (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Subject-Teacher assignment (many-to-many)
CREATE TABLE IF NOT EXISTS subject_teachers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    subject_id INT UNSIGNED NOT NULL,
    teacher_id INT UNSIGNED NOT NULL,
    academic_year VARCHAR(10) NOT NULL,
    grade_id INT UNSIGNED NOT NULL,
    stream_id INT UNSIGNED,
    is_primary BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    FOREIGN KEY (grade_id) REFERENCES grades(id) ON DELETE CASCADE,
    FOREIGN KEY (stream_id) REFERENCES streams(id) ON DELETE CASCADE,
    UNIQUE KEY unique_assignment (subject_id, teacher_id, academic_year, grade_id, stream_id),
    INDEX idx_teacher_id (teacher_id),
    INDEX idx_subject_id (subject_id),
    INDEX idx_academic_year (academic_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Classes table (academic classes per subject)
CREATE TABLE IF NOT EXISTS classes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    subject_id INT UNSIGNED NOT NULL,
    teacher_id INT UNSIGNED NOT NULL,
    grade_id INT UNSIGNED NOT NULL,
    stream_id INT UNSIGNED NOT NULL,
    academic_year VARCHAR(10) NOT NULL,
    class_code VARCHAR(50),
    description TEXT,
    room_number VARCHAR(20),
    capacity INT UNSIGNED DEFAULT 50,
    enrollment_count INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE RESTRICT,
    FOREIGN KEY (grade_id) REFERENCES grades(id) ON DELETE RESTRICT,
    FOREIGN KEY (stream_id) REFERENCES streams(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_class (subject_id, grade_id, stream_id, academic_year),
    INDEX idx_teacher_id (teacher_id),
    INDEX idx_academic_year (academic_year),
    INDEX idx_grade_stream (grade_id, stream_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Class enrollments (students in classes)
CREATE TABLE IF NOT EXISTS class_enrollments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_id INT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    enrollment_date DATE NOT NULL,
    status ENUM('Enrolled', 'Dropped', 'Transferred') DEFAULT 'Enrolled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE KEY unique_enrollment (class_id, student_id),
    INDEX idx_student_id (student_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Attendance table (for tracking class attendance)
CREATE TABLE IF NOT EXISTS attendance (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_id INT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('Present', 'Absent', 'Late', 'Excused') DEFAULT 'Present',
    remarks TEXT,
    recorded_by INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES teachers(id) ON DELETE SET NULL,
    UNIQUE KEY unique_attendance (class_id, student_id, attendance_date),
    INDEX idx_student_id (student_id),
    INDEX idx_attendance_date (attendance_date),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default subjects
INSERT INTO subjects (code, name, description, category, is_compulsory) VALUES
('ENG', 'English', 'English Language and Literature', 'Language', TRUE),
('MATH', 'Mathematics', 'Pure and Applied Mathematics', 'Science', TRUE),
('SCI', 'Science', 'Integrated Science (Biology, Chemistry, Physics)', 'Science', TRUE),
('HIST', 'History', 'History and Civic Education', 'Humanities', FALSE),
('GEO', 'Geography', 'Geography and Environmental Studies', 'Humanities', FALSE),
('CRE', 'Religious Studies', 'Christian Religious Education', 'Humanities', FALSE),
('COMP', 'Computer Science', 'Computer Studies and IT', 'Technology', FALSE),
('ART', 'Art', 'Visual Arts and Design', 'Creative', FALSE),
('PE', 'Physical Education', 'Sports and Physical Development', 'Health', FALSE)
ON DUPLICATE KEY UPDATE code = code;
