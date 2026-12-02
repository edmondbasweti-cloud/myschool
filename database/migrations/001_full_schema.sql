-- ============================================================
-- e2060 SCHOOL - Complete Database Schema
-- Version: 1.0.0
-- Company: e2060 Technologies
-- CBC/CBE School Management System for Kenyan Schools
--
-- TABLES INCLUDED:
--   Foundation  : roles, users, permissions, role_permissions, audit_logs
--   Students    : grades, streams, students, student_records
--   Finance     : fee_structures, invoices, invoice_items, payments, expenses
--   Academics   : subjects, teachers, subject_teachers, classes,
--                 class_enrollments, attendance
--   Timetable   : timetable_periods, school_days, class_timetables,
--                 teacher_availability, room_bookings
--   Grading     : grading_scales, grading_scale_ranges, assessment_types,
--                 assessments, student_marks, term_grades, student_performance
--   Transcripts : academic_transcripts, transcript_details, report_cards,
--                 report_card_subjects, student_activities, behavioral_records,
--                 discipline_cases, academic_achievements,
--                 student_progress_tracking
--
-- HOW TO RUN:
--   phpMyAdmin : Import this file
--   MySQL CLI  : SOURCE /path/to/001_full_schema.sql
--
-- Default login after migration:
--   Email    : admin@e2060.com
--   Password : admin123
--   !! CHANGE THIS PASSWORD IMMEDIATELY !!
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- ============================================================
-- PART 1: FOUNDATION
-- ============================================================

CREATE TABLE IF NOT EXISTS roles (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(50)  NOT NULL UNIQUE,
    description VARCHAR(255),
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id              INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
    email           VARCHAR(255)  NOT NULL UNIQUE,
    password_hash   VARCHAR(255)  NOT NULL,
    first_name      VARCHAR(100)  NOT NULL,
    last_name       VARCHAR(100)  NOT NULL,
    role_id         INT UNSIGNED  NOT NULL,
    is_active       BOOLEAN       DEFAULT TRUE,
    last_login_at   TIMESTAMP     NULL,
    last_login_ip   VARCHAR(45)   NULL,
    created_at      TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      TIMESTAMP     NULL,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT,
    INDEX idx_email      (email),
    INDEX idx_role_id    (role_id),
    INDEX idx_deleted_at (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissions (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    permission_key VARCHAR(100) NOT NULL UNIQUE,
    name           VARCHAR(100) NOT NULL,
    description    VARCHAR(255),
    category       VARCHAR(50)  NOT NULL,
    created_at     TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_category       (category),
    INDEX idx_permission_key (permission_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id       INT UNSIGNED NOT NULL,
    permission_id INT UNSIGNED NOT NULL,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id)       REFERENCES roles(id)       ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE,
    UNIQUE KEY unique_role_permission (role_id, permission_id),
    INDEX idx_role_id       (role_id),
    INDEX idx_permission_id (permission_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NULL,
    action      VARCHAR(100) NOT NULL,
    description TEXT,
    metadata    JSON         NULL,
    ip_address  VARCHAR(45),
    user_agent  VARCHAR(255),
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id    (user_id),
    INDEX idx_action     (action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- PART 2: STUDENTS
-- ============================================================

CREATE TABLE IF NOT EXISTS grades (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(50)  NOT NULL UNIQUE,
    level       INT UNSIGNED NOT NULL,
    description VARCHAR(255),
    is_active   BOOLEAN      DEFAULT TRUE,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name  (name),
    INDEX idx_level (level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS streams (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    grade_id        INT UNSIGNED NOT NULL,
    name            VARCHAR(50)  NOT NULL,
    class_code      VARCHAR(20),
    capacity        INT UNSIGNED DEFAULT 50,
    form_teacher_id INT UNSIGNED NULL,
    is_active       BOOLEAN      DEFAULT TRUE,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (grade_id)        REFERENCES grades(id) ON DELETE RESTRICT,
    FOREIGN KEY (form_teacher_id) REFERENCES users(id)  ON DELETE SET NULL,
    UNIQUE KEY unique_grade_stream (grade_id, name),
    INDEX idx_grade_id  (grade_id),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS students (
    id                              INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
    admission_number                VARCHAR(50)   NOT NULL UNIQUE,
    first_name                      VARCHAR(100)  NOT NULL,
    middle_name                     VARCHAR(100),
    last_name                       VARCHAR(100)  NOT NULL,
    gender                          ENUM('Male','Female','Other'),
    date_of_birth                   DATE,
    place_of_birth                  VARCHAR(100),
    nationality                     VARCHAR(50)   DEFAULT 'Kenyan',
    national_id_number              VARCHAR(50),
    -- Enrollment
    grade_id                        INT UNSIGNED  NOT NULL,
    stream_id                       INT UNSIGNED  NOT NULL,
    admission_date                  DATE          NOT NULL,
    status                          ENUM('Active','Inactive','Transferred','Graduated','Suspended') DEFAULT 'Active',
    -- Address
    home_address                    TEXT,
    postal_code                     VARCHAR(20),
    city                            VARCHAR(100),
    county                          VARCHAR(100),
    -- Parents
    father_name                     VARCHAR(100),
    father_phone                    VARCHAR(20),
    father_email                    VARCHAR(100),
    mother_name                     VARCHAR(100),
    mother_phone                    VARCHAR(20),
    mother_email                    VARCHAR(100),
    -- Guardian
    guardian_name                   VARCHAR(100),
    guardian_phone                  VARCHAR(20),
    guardian_email                  VARCHAR(100),
    guardian_relationship           VARCHAR(50),
    guardian_address                TEXT,
    -- Health
    blood_group                     VARCHAR(5),
    allergies                       TEXT,
    medical_conditions              TEXT,
    emergency_contact_name          VARCHAR(100),
    emergency_contact_phone         VARCHAR(20),
    emergency_contact_relationship  VARCHAR(50),
    -- Files
    photo_path                      VARCHAR(255),
    birth_certificate_path          VARCHAR(255),
    other_documents_path            VARCHAR(255),
    -- Meta
    is_active                       BOOLEAN       DEFAULT TRUE,
    created_by                      INT UNSIGNED,
    updated_by                      INT UNSIGNED,
    created_at                      TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at                      TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at                      TIMESTAMP     NULL,
    FOREIGN KEY (grade_id)   REFERENCES grades(id)  ON DELETE RESTRICT,
    FOREIGN KEY (stream_id)  REFERENCES streams(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id)   ON DELETE SET NULL,
    FOREIGN KEY (updated_by) REFERENCES users(id)   ON DELETE SET NULL,
    INDEX idx_admission_number (admission_number),
    INDEX idx_grade_id         (grade_id),
    INDEX idx_stream_id        (stream_id),
    INDEX idx_status           (status),
    INDEX idx_deleted_at       (deleted_at),
    FULLTEXT INDEX idx_ft_student (first_name, middle_name, last_name, admission_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_records (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id    INT UNSIGNED NOT NULL,
    record_type   VARCHAR(50)  NOT NULL,
    description   TEXT,
    academic_year VARCHAR(10),
    term          INT,
    data          JSON,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    INDEX idx_student_id    (student_id),
    INDEX idx_record_type   (record_type),
    INDEX idx_academic_year (academic_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- PART 3: FINANCE
-- ============================================================

CREATE TABLE IF NOT EXISTS fee_structures (
    id            INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100)  NOT NULL,
    grade_id      INT UNSIGNED  NULL,
    amount        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    term          TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '1=Term1, 2=Term2, 3=Term3',
    academic_year VARCHAR(9)    NOT NULL DEFAULT '2024/2025',
    fee_type      ENUM('Tuition','Boarding','Lunch','Transport','Activity','Exam','Other') DEFAULT 'Tuition',
    is_active     BOOLEAN       DEFAULT TRUE,
    created_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (grade_id) REFERENCES grades(id) ON DELETE SET NULL,
    INDEX idx_grade_id      (grade_id),
    INDEX idx_academic_year (academic_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoices (
    id             INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(50)   NOT NULL UNIQUE,
    student_id     INT UNSIGNED  NOT NULL,
    academic_year  VARCHAR(9)    NOT NULL DEFAULT '2024/2025',
    term           TINYINT UNSIGNED NOT NULL DEFAULT 1,
    total_amount   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    paid_amount    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    balance        DECIMAL(12,2) GENERATED ALWAYS AS (total_amount - paid_amount) STORED,
    status         ENUM('Unpaid','Partial','Paid','Overdue','Waived') DEFAULT 'Unpaid',
    due_date       DATE,
    notes          TEXT,
    created_by     INT UNSIGNED  NULL,
    created_at     TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)    ON DELETE SET NULL,
    INDEX idx_student_id    (student_id),
    INDEX idx_status        (status),
    INDEX idx_academic_year (academic_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoice_items (
    id          INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
    invoice_id  INT UNSIGNED  NOT NULL,
    description VARCHAR(255)  NOT NULL,
    amount      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    created_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    INDEX idx_invoice_id (invoice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
    id               INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
    receipt_number   VARCHAR(50)   NOT NULL UNIQUE,
    invoice_id       INT UNSIGNED  NOT NULL,
    student_id       INT UNSIGNED  NOT NULL,
    amount           DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    payment_method   ENUM('Cash','M-Pesa','Bank Transfer','Cheque','Card','Other') DEFAULT 'Cash',
    reference_number VARCHAR(100),
    payment_date     DATE          NOT NULL,
    notes            TEXT,
    received_by      INT UNSIGNED  NULL,
    created_at       TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (invoice_id)   REFERENCES invoices(id)  ON DELETE RESTRICT,
    FOREIGN KEY (student_id)   REFERENCES students(id)  ON DELETE RESTRICT,
    FOREIGN KEY (received_by)  REFERENCES users(id)     ON DELETE SET NULL,
    INDEX idx_invoice_id   (invoice_id),
    INDEX idx_student_id   (student_id),
    INDEX idx_payment_date (payment_date),
    INDEX idx_payment_method (payment_method)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS expenses (
    id           INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(255)  NOT NULL,
    category     ENUM('Salaries','Utilities','Supplies','Maintenance','Transport','Events','Other') DEFAULT 'Other',
    amount       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    expense_date DATE          NOT NULL,
    description  TEXT,
    receipt_path VARCHAR(255),
    approved_by  INT UNSIGNED  NULL,
    created_by   INT UNSIGNED  NULL,
    created_at   TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by)  REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_expense_date (expense_date),
    INDEX idx_category     (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- PART 4: ACADEMICS
-- ============================================================

CREATE TABLE IF NOT EXISTS subjects (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code          VARCHAR(20)  NOT NULL UNIQUE,
    name          VARCHAR(100) NOT NULL,
    description   TEXT,
    category      VARCHAR(50),
    department    VARCHAR(100),
    credit_hours  INT UNSIGNED DEFAULT 1,
    is_compulsory BOOLEAN      DEFAULT TRUE,
    is_active     BOOLEAN      DEFAULT TRUE,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_code      (code),
    INDEX idx_name      (name),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS teachers (
    id                     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id                INT UNSIGNED NOT NULL UNIQUE,
    employee_number        VARCHAR(50)  NOT NULL UNIQUE,
    qualification          VARCHAR(255),
    specialization         VARCHAR(100),
    date_of_joining        DATE,
    department             VARCHAR(100),
    office_number          VARCHAR(20),
    phone_number           VARCHAR(20),
    experience_years       INT UNSIGNED DEFAULT 0,
    is_form_teacher        BOOLEAN      DEFAULT FALSE,
    form_teacher_stream_id INT UNSIGNED NULL,
    is_active              BOOLEAN      DEFAULT TRUE,
    created_at             TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at             TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at             TIMESTAMP    NULL,
    FOREIGN KEY (user_id)                REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (form_teacher_stream_id) REFERENCES streams(id) ON DELETE SET NULL,
    INDEX idx_employee_number (employee_number),
    INDEX idx_is_active       (is_active),
    INDEX idx_deleted_at      (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subject_teachers (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    subject_id    INT UNSIGNED NOT NULL,
    teacher_id    INT UNSIGNED NOT NULL,
    academic_year VARCHAR(10)  NOT NULL,
    grade_id      INT UNSIGNED NOT NULL,
    stream_id     INT UNSIGNED NULL,
    is_primary    BOOLEAN      DEFAULT FALSE,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id)  ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id)  ON DELETE CASCADE,
    FOREIGN KEY (grade_id)   REFERENCES grades(id)    ON DELETE CASCADE,
    FOREIGN KEY (stream_id)  REFERENCES streams(id)   ON DELETE CASCADE,
    UNIQUE KEY unique_assignment (subject_id, teacher_id, academic_year, grade_id, stream_id),
    INDEX idx_teacher_id    (teacher_id),
    INDEX idx_subject_id    (subject_id),
    INDEX idx_academic_year (academic_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS classes (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    subject_id       INT UNSIGNED NOT NULL,
    teacher_id       INT UNSIGNED NOT NULL,
    grade_id         INT UNSIGNED NOT NULL,
    stream_id        INT UNSIGNED NOT NULL,
    academic_year    VARCHAR(10)  NOT NULL,
    class_code       VARCHAR(50),
    description      TEXT,
    room_number      VARCHAR(20),
    capacity         INT UNSIGNED DEFAULT 50,
    enrollment_count INT UNSIGNED DEFAULT 0,
    created_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id)  ON DELETE RESTRICT,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id)  ON DELETE RESTRICT,
    FOREIGN KEY (grade_id)   REFERENCES grades(id)    ON DELETE RESTRICT,
    FOREIGN KEY (stream_id)  REFERENCES streams(id)   ON DELETE RESTRICT,
    UNIQUE KEY unique_class (subject_id, grade_id, stream_id, academic_year),
    INDEX idx_teacher_id    (teacher_id),
    INDEX idx_academic_year (academic_year),
    INDEX idx_grade_stream  (grade_id, stream_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS class_enrollments (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_id        INT UNSIGNED NOT NULL,
    student_id      INT UNSIGNED NOT NULL,
    enrollment_date DATE         NOT NULL,
    status          ENUM('Enrolled','Dropped','Transferred') DEFAULT 'Enrolled',
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id)   REFERENCES classes(id)   ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id)  ON DELETE CASCADE,
    UNIQUE KEY unique_enrollment (class_id, student_id),
    INDEX idx_student_id (student_id),
    INDEX idx_status     (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS attendance (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_id        INT UNSIGNED NOT NULL,
    student_id      INT UNSIGNED NOT NULL,
    attendance_date DATE         NOT NULL,
    status          ENUM('Present','Absent','Late','Excused') DEFAULT 'Present',
    remarks         TEXT,
    recorded_by     INT UNSIGNED NULL,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id)    REFERENCES classes(id)   ON DELETE CASCADE,
    FOREIGN KEY (student_id)  REFERENCES students(id)  ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES teachers(id)  ON DELETE SET NULL,
    UNIQUE KEY unique_attendance (class_id, student_id, attendance_date),
    INDEX idx_student_id      (student_id),
    INDEX idx_attendance_date (attendance_date),
    INDEX idx_status          (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- PART 5: TIMETABLE
-- ============================================================

CREATE TABLE IF NOT EXISTS timetable_periods (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    period_number    INT UNSIGNED NOT NULL,
    start_time       TIME         NOT NULL,
    end_time         TIME         NOT NULL,
    duration_minutes INT UNSIGNED,
    break_type       VARCHAR(50),
    is_active        BOOLEAN      DEFAULT TRUE,
    created_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_period (period_number),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS school_days (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    day_of_week   INT UNSIGNED NOT NULL,
    day_name      VARCHAR(20)  NOT NULL,
    is_school_day BOOLEAN      DEFAULT TRUE,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_day (day_of_week),
    INDEX idx_is_school_day (is_school_day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS class_timetables (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_id      INT UNSIGNED NOT NULL,
    period_id     INT UNSIGNED NOT NULL,
    day_of_week   INT UNSIGNED NOT NULL,
    room_number   VARCHAR(20),
    academic_year VARCHAR(10)  NOT NULL,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id)  REFERENCES classes(id)           ON DELETE CASCADE,
    FOREIGN KEY (period_id) REFERENCES timetable_periods(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_class_slot (class_id, period_id, day_of_week, academic_year),
    INDEX idx_day_of_week   (day_of_week),
    INDEX idx_academic_year (academic_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS teacher_availability (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    teacher_id    INT UNSIGNED NOT NULL,
    day_of_week   INT UNSIGNED NOT NULL,
    period_id     INT UNSIGNED NOT NULL,
    status        ENUM('Available','Unavailable','Blocked') DEFAULT 'Available',
    academic_year VARCHAR(10)  NOT NULL,
    reason        TEXT,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id)         ON DELETE CASCADE,
    FOREIGN KEY (period_id)  REFERENCES timetable_periods(id) ON DELETE CASCADE,
    UNIQUE KEY unique_availability (teacher_id, day_of_week, period_id, academic_year),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS room_bookings (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_number   VARCHAR(20)  NOT NULL,
    class_id      INT UNSIGNED NULL,
    booked_by     INT UNSIGNED NULL,
    day_of_week   INT UNSIGNED NOT NULL,
    period_id     INT UNSIGNED NOT NULL,
    academic_year VARCHAR(10)  NOT NULL,
    purpose       VARCHAR(255),
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id)  REFERENCES classes(id)           ON DELETE SET NULL,
    FOREIGN KEY (booked_by) REFERENCES teachers(id)          ON DELETE SET NULL,
    FOREIGN KEY (period_id) REFERENCES timetable_periods(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_room_slot (room_number, day_of_week, period_id, academic_year),
    INDEX idx_room_number (room_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- PART 6: GRADING & ASSESSMENTS
-- ============================================================

CREATE TABLE IF NOT EXISTS grading_scales (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    scale_type  VARCHAR(50),
    is_active   BOOLEAN      DEFAULT TRUE,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name      (name),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS grading_scale_ranges (
    id               INT UNSIGNED   AUTO_INCREMENT PRIMARY KEY,
    grading_scale_id INT UNSIGNED   NOT NULL,
    grade_code       VARCHAR(10)    NOT NULL,
    grade_name       VARCHAR(50)    NOT NULL,
    min_score        DECIMAL(5,2)   NOT NULL,
    max_score        DECIMAL(5,2)   NOT NULL,
    description      TEXT,
    color_code       VARCHAR(10),
    points           DECIMAL(4,2),
    created_at       TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (grading_scale_id) REFERENCES grading_scales(id) ON DELETE CASCADE,
    UNIQUE KEY unique_range (grading_scale_id, min_score, max_score),
    INDEX idx_grade_code (grade_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS assessment_types (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name              VARCHAR(100) NOT NULL UNIQUE,
    description       TEXT,
    weight_percentage INT UNSIGNED DEFAULT 10,
    max_score         INT UNSIGNED DEFAULT 100,
    is_active         BOOLEAN      DEFAULT TRUE,
    created_at        TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS assessments (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_id           INT UNSIGNED NOT NULL,
    subject_id         INT UNSIGNED NOT NULL,
    assessment_type_id INT UNSIGNED NOT NULL,
    title              VARCHAR(255) NOT NULL,
    description        TEXT,
    academic_year      VARCHAR(10)  NOT NULL,
    term               INT UNSIGNED,
    assessment_date    DATE         NOT NULL,
    due_date           DATE,
    max_score          INT UNSIGNED DEFAULT 100,
    grading_scale_id   INT UNSIGNED NULL,
    created_by         INT UNSIGNED NULL,
    status             ENUM('Scheduled','Active','Completed','Cancelled') DEFAULT 'Scheduled',
    created_at         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id)           REFERENCES classes(id)          ON DELETE CASCADE,
    FOREIGN KEY (subject_id)         REFERENCES subjects(id)         ON DELETE RESTRICT,
    FOREIGN KEY (assessment_type_id) REFERENCES assessment_types(id) ON DELETE RESTRICT,
    FOREIGN KEY (grading_scale_id)   REFERENCES grading_scales(id)   ON DELETE SET NULL,
    FOREIGN KEY (created_by)         REFERENCES teachers(id)         ON DELETE SET NULL,
    INDEX idx_academic_year   (academic_year),
    INDEX idx_term            (term),
    INDEX idx_assessment_date (assessment_date),
    INDEX idx_status          (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_marks (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    assessment_id INT UNSIGNED NOT NULL,
    student_id    INT UNSIGNED NOT NULL,
    score         DECIMAL(5,2),
    grade_code    VARCHAR(10),
    remarks       TEXT,
    is_marked     BOOLEAN      DEFAULT FALSE,
    marked_by     INT UNSIGNED NULL,
    marked_at     TIMESTAMP    NULL,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id)    REFERENCES students(id)    ON DELETE CASCADE,
    FOREIGN KEY (marked_by)     REFERENCES teachers(id)    ON DELETE SET NULL,
    UNIQUE KEY unique_mark (assessment_id, student_id),
    INDEX idx_student_id (student_id),
    INDEX idx_is_marked  (is_marked)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS term_grades (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id        INT UNSIGNED NOT NULL,
    subject_id        INT UNSIGNED NOT NULL,
    class_id          INT UNSIGNED NOT NULL,
    academic_year     VARCHAR(10)  NOT NULL,
    term              INT UNSIGNED NOT NULL,
    total_score       DECIMAL(5,2),
    weighted_score    DECIMAL(5,2),
    grade_code        VARCHAR(10),
    grade_name        VARCHAR(50),
    position_in_class INT UNSIGNED,
    position_in_grade INT UNSIGNED,
    remarks           TEXT,
    grading_scale_id  INT UNSIGNED NULL,
    created_at        TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id)       REFERENCES students(id)       ON DELETE CASCADE,
    FOREIGN KEY (subject_id)       REFERENCES subjects(id)       ON DELETE RESTRICT,
    FOREIGN KEY (class_id)         REFERENCES classes(id)        ON DELETE CASCADE,
    FOREIGN KEY (grading_scale_id) REFERENCES grading_scales(id) ON DELETE SET NULL,
    UNIQUE KEY unique_term_grade (student_id, subject_id, class_id, academic_year, term),
    INDEX idx_academic_year (academic_year),
    INDEX idx_term          (term)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_performance (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id        INT UNSIGNED NOT NULL,
    subject_id        INT UNSIGNED NOT NULL,
    academic_year     VARCHAR(10)  NOT NULL,
    term              INT UNSIGNED NOT NULL,
    average_score     DECIMAL(5,2),
    progress_status   VARCHAR(50),
    trend             VARCHAR(20),
    strength          TEXT,
    weakness          TEXT,
    teacher_comments  TEXT,
    needs_intervention BOOLEAN     DEFAULT FALSE,
    intervention_type VARCHAR(100),
    updated_by        INT UNSIGNED NULL,
    created_at        TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT,
    FOREIGN KEY (updated_by) REFERENCES teachers(id) ON DELETE SET NULL,
    UNIQUE KEY unique_performance (student_id, subject_id, academic_year, term),
    INDEX idx_academic_year      (academic_year),
    INDEX idx_needs_intervention (needs_intervention)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- PART 7: TRANSCRIPTS & REPORT CARDS
-- ============================================================

CREATE TABLE IF NOT EXISTS academic_transcripts (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id      INT UNSIGNED NOT NULL,
    transcript_type VARCHAR(50)  NOT NULL,
    academic_year   VARCHAR(10)  NOT NULL,
    term            INT UNSIGNED NULL,
    overall_grade   VARCHAR(10),
    overall_score   DECIMAL(5,2),
    gpa             DECIMAL(4,3),
    rank_in_class   INT UNSIGNED,
    rank_in_grade   INT UNSIGNED,
    total_subjects  INT UNSIGNED,
    passed_subjects INT UNSIGNED,
    failed_subjects INT UNSIGNED,
    status          VARCHAR(50),
    comments        TEXT,
    generated_by    INT UNSIGNED NULL,
    generated_at    TIMESTAMP    NULL,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id)   REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (generated_by) REFERENCES users(id)    ON DELETE SET NULL,
    INDEX idx_student_id      (student_id),
    INDEX idx_academic_year   (academic_year),
    INDEX idx_transcript_type (transcript_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transcript_details (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transcript_id INT UNSIGNED NOT NULL,
    subject_id    INT UNSIGNED NULL,
    subject_code  VARCHAR(20),
    subject_name  VARCHAR(100),
    total_score   DECIMAL(5,2),
    grade_code    VARCHAR(10),
    grade_name    VARCHAR(50),
    position      INT UNSIGNED,
    credit_hours  INT UNSIGNED,
    teacher_name  VARCHAR(100),
    remarks       TEXT,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transcript_id) REFERENCES academic_transcripts(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id)    REFERENCES subjects(id)             ON DELETE SET NULL,
    INDEX idx_subject_id (subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS report_cards (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id          INT UNSIGNED NOT NULL,
    academic_year       VARCHAR(10)  NOT NULL,
    term                INT UNSIGNED NOT NULL,
    stream_id           INT UNSIGNED NOT NULL,
    class_total         INT UNSIGNED,
    overall_grade       VARCHAR(10),
    overall_score       DECIMAL(5,2),
    gpa                 DECIMAL(4,3),
    position            INT UNSIGNED,
    next_term_comment   TEXT,
    principal_comment   TEXT,
    form_teacher_comment TEXT,
    printed_count       INT UNSIGNED DEFAULT 0,
    last_printed_at     TIMESTAMP    NULL,
    is_finalized        BOOLEAN      DEFAULT FALSE,
    finalized_by        INT UNSIGNED NULL,
    finalized_at        TIMESTAMP    NULL,
    created_at          TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id)   REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (stream_id)    REFERENCES streams(id)  ON DELETE RESTRICT,
    FOREIGN KEY (finalized_by) REFERENCES users(id)    ON DELETE SET NULL,
    UNIQUE KEY unique_report_card (student_id, academic_year, term),
    INDEX idx_academic_year (academic_year),
    INDEX idx_is_finalized  (is_finalized)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS report_card_subjects (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_card_id  INT UNSIGNED NOT NULL,
    subject_id      INT UNSIGNED NULL,
    subject_code    VARCHAR(20),
    subject_name    VARCHAR(100),
    score           DECIMAL(5,2),
    grade           VARCHAR(10),
    grade_name      VARCHAR(50),
    position        INT UNSIGNED,
    remarks         TEXT,
    teacher_remarks TEXT,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (report_card_id) REFERENCES report_cards(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id)     REFERENCES subjects(id)     ON DELETE SET NULL,
    UNIQUE KEY unique_subject_line (report_card_id, subject_id),
    INDEX idx_subject_id (subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_activities (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id        INT UNSIGNED NOT NULL,
    activity_name     VARCHAR(100) NOT NULL,
    activity_type     VARCHAR(50),
    academic_year     VARCHAR(10)  NOT NULL,
    term              INT UNSIGNED,
    description       TEXT,
    performance_rating VARCHAR(50),
    certificate_earned BOOLEAN     DEFAULT FALSE,
    achievement_level VARCHAR(50),
    teacher_comments  TEXT,
    recorded_by       INT UNSIGNED NULL,
    created_at        TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id)  REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES teachers(id) ON DELETE SET NULL,
    INDEX idx_academic_year (academic_year),
    INDEX idx_activity_type (activity_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS behavioral_records (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id       INT UNSIGNED NOT NULL,
    academic_year    VARCHAR(10)  NOT NULL,
    term             INT UNSIGNED,
    conduct_grade    VARCHAR(10),
    discipline_case  INT UNSIGNED DEFAULT 0,
    warning_count    INT UNSIGNED DEFAULT 0,
    suspension_count INT UNSIGNED DEFAULT 0,
    punctuality      VARCHAR(50),
    cooperation      VARCHAR(50),
    neatness         VARCHAR(50),
    honesty          VARCHAR(50),
    general_comments TEXT,
    form_teacher_id  INT UNSIGNED NULL,
    created_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id)      REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (form_teacher_id) REFERENCES teachers(id) ON DELETE SET NULL,
    UNIQUE KEY unique_conduct (student_id, academic_year, term),
    INDEX idx_academic_year (academic_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS discipline_cases (
    id                       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id               INT UNSIGNED NOT NULL,
    case_type                VARCHAR(100) NOT NULL,
    case_date                DATE         NOT NULL,
    description              TEXT         NOT NULL,
    severity                 VARCHAR(50),
    action_taken             VARCHAR(100),
    action_details           TEXT,
    reported_by              INT UNSIGNED NULL,
    status                   ENUM('Reported','Under Review','Resolved','Closed') DEFAULT 'Reported',
    follow_up_date           DATE,
    parent_notification_date DATE         NULL,
    created_at               TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at               TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id)  REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (reported_by) REFERENCES users(id)    ON DELETE SET NULL,
    INDEX idx_case_type (case_type),
    INDEX idx_status    (status),
    INDEX idx_case_date (case_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS academic_achievements (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id        INT UNSIGNED NOT NULL,
    achievement_type  VARCHAR(100) NOT NULL,
    achievement_title VARCHAR(255) NOT NULL,
    description       TEXT,
    academic_year     VARCHAR(10)  NOT NULL,
    term              INT UNSIGNED,
    award_date        DATE,
    criteria_met      TEXT,
    certificate_issued BOOLEAN     DEFAULT FALSE,
    created_at        TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    INDEX idx_academic_year   (academic_year),
    INDEX idx_achievement_type (achievement_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_progress_tracking (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id          INT UNSIGNED NOT NULL,
    subject_id          INT UNSIGNED NOT NULL,
    academic_year       VARCHAR(10)  NOT NULL,
    term1_score         DECIMAL(5,2),
    term1_grade         VARCHAR(10),
    term2_score         DECIMAL(5,2),
    term2_grade         VARCHAR(10),
    term3_score         DECIMAL(5,2),
    term3_grade         VARCHAR(10),
    yearly_average      DECIMAL(5,2),
    yearly_grade        VARCHAR(10),
    progress_trend      VARCHAR(50),
    performance_summary TEXT,
    intervention_needed BOOLEAN      DEFAULT FALSE,
    created_at          TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_tracking (student_id, subject_id, academic_year),
    INDEX idx_academic_year (academic_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- SEED DATA
-- ============================================================

-- Roles
INSERT INTO roles (name, description) VALUES
('Super Admin', 'Full system access'),
('Admin',       'Administrative access'),
('Teacher',     'Teacher access'),
('Student',     'Student access'),
('Parent',      'Parent/Guardian access')
ON DUPLICATE KEY UPDATE name = name;

-- Permissions
INSERT INTO permissions (permission_key, name, description, category) VALUES
('system.view_dashboard',   'View Dashboard',        'Access main dashboard',           'System'),
('system.view_settings',    'View Settings',         'View system settings',            'System'),
('system.manage_settings',  'Manage Settings',       'Modify system settings',          'System'),
('users.view',              'View Users',            'View user list',                  'Users'),
('users.create',            'Create Users',          'Add new users',                   'Users'),
('users.edit',              'Edit Users',            'Modify user details',             'Users'),
('users.delete',            'Delete Users',          'Remove users',                    'Users'),
('roles.view',              'View Roles',            'View roles and permissions',      'Roles'),
('roles.manage',            'Manage Roles',          'Create and modify roles',         'Roles'),
('audit.view',              'View Audit Logs',       'Access audit trail',              'Audit'),
('students.view',           'View Students',         'View student list',               'Students'),
('students.create',         'Create Students',       'Add new students',                'Students'),
('students.edit',           'Edit Students',         'Modify student details',          'Students'),
('students.delete',         'Delete Students',       'Remove students',                 'Students'),
('students.export',          'Export Students',       'Export authorized student roster data', 'Students'),
('students.import',          'Import Students',       'Preview and import validated student workbooks', 'Students'),
('teachers.view',           'View Teachers',         'View teacher list',               'Teachers'),
('teachers.create',         'Create Teachers',       'Add new teachers',                'Teachers'),
('teachers.edit',           'Edit Teachers',         'Modify teacher details',          'Teachers'),
('teachers.delete',         'Delete Teachers',       'Remove teachers',                 'Teachers'),
('academics.view',          'View Academics',        'View academic data',              'Academics'),
('academics.manage',        'Manage Academics',      'Manage subjects and classes',     'Academics'),
('timetable.view',          'View Timetable',        'View timetables',                 'Timetable'),
('timetable.manage',        'Manage Timetable',      'Create and edit timetables',      'Timetable'),
('grading.view',            'View Grades',           'View student grades',             'Grading'),
('grading.manage',          'Manage Grades',         'Enter and edit grades',           'Grading'),
('assessments.view',        'View Assessments',      'View assessments',                'Assessments'),
('assessments.manage',      'Manage Assessments',    'Create and manage assessments',   'Assessments'),
('transcripts.view',        'View Transcripts',      'View student transcripts',        'Transcripts'),
('transcripts.generate',    'Generate Transcripts',  'Generate and print transcripts',  'Transcripts'),
('reports.view',            'View Report Cards',     'View report cards',               'Reports'),
('reports.manage',          'Manage Report Cards',   'Generate and finalize report cards','Reports'),
('finance.view',            'View Finance',          'View financial records',          'Finance'),
('finance.manage',           'Manage Finance',        'Manage fees and payments',        'Finance'),
('finance.export',           'Export Finance',        'Export authorized invoices, payments, and expense reports', 'Finance')
ON DUPLICATE KEY UPDATE permission_key = permission_key;

-- Super Admin: all permissions
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'Super Admin'
ON DUPLICATE KEY UPDATE role_id = role_id;

-- Admin permissions
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'Admin'
AND p.permission_key IN (
    'system.view_dashboard','system.view_settings',
    'users.view','users.create','users.edit',
    'students.view','students.create','students.edit','students.export','students.import',
    'teachers.view','teachers.create','teachers.edit',
    'academics.view','academics.manage',
    'timetable.view','timetable.manage',
    'grading.view','grading.manage',
    'assessments.view','assessments.manage',
    'transcripts.view','transcripts.generate',
    'reports.view','reports.manage',
    'finance.view','finance.manage','finance.export',
    'audit.view'
)
ON DUPLICATE KEY UPDATE role_id = role_id;

-- Teacher permissions
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'Teacher'
AND p.permission_key IN (
    'system.view_dashboard',
    'students.view',
    'academics.view',
    'timetable.view',
    'grading.view','grading.manage',
    'assessments.view','assessments.manage',
    'transcripts.view',
    'reports.view'
)
ON DUPLICATE KEY UPDATE role_id = role_id;

-- Student permissions
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'Student'
AND p.permission_key IN (
    'system.view_dashboard',
    'timetable.view',
    'grading.view',
    'assessments.view',
    'transcripts.view',
    'reports.view'
)
ON DUPLICATE KEY UPDATE role_id = role_id;

-- Parent permissions
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'Parent'
AND p.permission_key IN (
    'system.view_dashboard',
    'grading.view',
    'transcripts.view',
    'reports.view',
    'finance.view'
)
ON DUPLICATE KEY UPDATE role_id = role_id;

-- Default Super Admin user (password: admin123)
INSERT INTO users (email, password_hash, first_name, last_name, role_id, is_active)
SELECT
    'admin@e2060.com',
    '$argon2id$v=19$m=65536,t=4,p=1$QWVQZ3dxekMzLmdkZ2hlNg$va2l3p2oyCOhiKdfrrsGzU9OXYmOlcGFuYOGOtcWjvM',
    'System', 'Administrator', r.id, TRUE
FROM roles r WHERE r.name = 'Super Admin'
ON DUPLICATE KEY UPDATE email = email;

-- ============================================================
-- GRADES (CBC Kenya: Grade 1-6 Primary, Form 1-4 Secondary)
-- ============================================================
INSERT INTO grades (name, level, description) VALUES
('Grade 1', 1,  'CBC Primary Grade 1'),
('Grade 2', 2,  'CBC Primary Grade 2'),
('Grade 3', 3,  'CBC Primary Grade 3'),
('Grade 4', 4,  'CBC Primary Grade 4'),
('Grade 5', 5,  'CBC Primary Grade 5'),
('Grade 6', 6,  'CBC Primary Grade 6'),
('Form 1',  7,  'Secondary Form 1 (Grade 7)'),
('Form 2',  8,  'Secondary Form 2 (Grade 8)'),
('Form 3',  9,  'Secondary Form 3 (Grade 9)'),
('Form 4',  10, 'Secondary Form 4 (Grade 10)')
ON DUPLICATE KEY UPDATE name = name;

-- Streams: Stream A and Stream B for every grade
INSERT INTO streams (grade_id, name, class_code, capacity)
SELECT g.id, 'Stream A', CONCAT(REPLACE(g.name,' ',''), 'A'), 50 FROM grades g
ON DUPLICATE KEY UPDATE class_code = VALUES(class_code);

INSERT INTO streams (grade_id, name, class_code, capacity)
SELECT g.id, 'Stream B', CONCAT(REPLACE(g.name,' ',''), 'B'), 50 FROM grades g
ON DUPLICATE KEY UPDATE class_code = VALUES(class_code);

-- ============================================================
-- SUBJECTS (CBC Kenya)
-- ============================================================
INSERT INTO subjects (code, name, description, category, is_compulsory) VALUES
('ENG',   'English',            'English Language and Literature',         'Language',   TRUE),
('KIS',   'Kiswahili',          'Kiswahili Language',                      'Language',   TRUE),
('MATH',  'Mathematics',        'Pure and Applied Mathematics',            'Science',    TRUE),
('SCI',   'Science',            'Integrated Science',                      'Science',    TRUE),
('SST',   'Social Studies',     'Social Studies and Life Skills',          'Humanities', TRUE),
('CRE',   'Religious Studies',  'Christian/Islamic Religious Education',   'Humanities', FALSE),
('HIST',  'History',            'History and Civic Education',             'Humanities', FALSE),
('GEO',   'Geography',          'Geography and Environmental Studies',     'Humanities', FALSE),
('COMP',  'Computer Science',   'Computer Studies and IT',                 'Technology', FALSE),
('ART',   'Art & Craft',        'Visual Arts and Design',                  'Creative',   FALSE),
('MUSIC', 'Music',              'Music Education',                         'Creative',   FALSE),
('PE',    'Physical Education', 'Sports and Physical Development',         'Health',     FALSE),
('AGRI',  'Agriculture',        'Agriculture and Nutrition',               'Science',    FALSE),
('BST',   'Business Studies',   'Business Studies and Commerce',           'Business',   FALSE),
('PHY',   'Physics',            'Physics (Secondary)',                     'Science',    FALSE),
('CHEM',  'Chemistry',          'Chemistry (Secondary)',                   'Science',    FALSE),
('BIO',   'Biology',            'Biology (Secondary)',                     'Science',    FALSE)
ON DUPLICATE KEY UPDATE code = code;

-- ============================================================
-- TIMETABLE PERIODS
-- ============================================================
INSERT INTO timetable_periods (period_number, start_time, end_time, duration_minutes, break_type) VALUES
(1, '08:00:00', '09:00:00', 60, NULL),
(2, '09:00:00', '10:00:00', 60, NULL),
(3, '10:00:00', '10:30:00', 30, 'Morning Break'),
(4, '10:30:00', '11:30:00', 60, NULL),
(5, '11:30:00', '12:30:00', 60, NULL),
(6, '12:30:00', '13:15:00', 45, 'Lunch Break'),
(7, '13:15:00', '14:15:00', 60, NULL),
(8, '14:15:00', '15:15:00', 60, NULL)
ON DUPLICATE KEY UPDATE start_time = start_time;

INSERT INTO school_days (day_of_week, day_name, is_school_day) VALUES
(1, 'Monday',    TRUE),
(2, 'Tuesday',   TRUE),
(3, 'Wednesday', TRUE),
(4, 'Thursday',  TRUE),
(5, 'Friday',    TRUE),
(6, 'Saturday',  FALSE),
(7, 'Sunday',    FALSE)
ON DUPLICATE KEY UPDATE day_name = day_name;

-- ============================================================
-- GRADING SCALES
-- ============================================================
INSERT INTO grading_scales (name, description, scale_type) VALUES
('Kenya CBC Scale', 'CBC competency-based grading scale', 'Letter'),
('Kenya A-E Scale', 'Standard A to E grading scale',      'Letter')
ON DUPLICATE KEY UPDATE name = name;

-- CBC Scale: EE, ME, AE, BE
INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, color_code, points)
SELECT id, 'EE', 'Exceeds Expectation',   80, 100, '#27ae60', 4.0 FROM grading_scales WHERE name = 'Kenya CBC Scale'
ON DUPLICATE KEY UPDATE grade_code = grade_code;

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, color_code, points)
SELECT id, 'ME', 'Meets Expectation',     60, 79,  '#3498db', 3.0 FROM grading_scales WHERE name = 'Kenya CBC Scale'
ON DUPLICATE KEY UPDATE grade_code = grade_code;

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, color_code, points)
SELECT id, 'AE', 'Approaches Expectation',40, 59,  '#f39c12', 2.0 FROM grading_scales WHERE name = 'Kenya CBC Scale'
ON DUPLICATE KEY UPDATE grade_code = grade_code;

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, color_code, points)
SELECT id, 'BE', 'Below Expectation',     0,  39,  '#e74c3c', 1.0 FROM grading_scales WHERE name = 'Kenya CBC Scale'
ON DUPLICATE KEY UPDATE grade_code = grade_code;

-- A-E Scale
INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, color_code, points)
SELECT id, 'A', 'Excellent',    80, 100, '#27ae60', 4.0 FROM grading_scales WHERE name = 'Kenya A-E Scale'
ON DUPLICATE KEY UPDATE grade_code = grade_code;

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, color_code, points)
SELECT id, 'B', 'Good',         70, 79,  '#3498db', 3.5 FROM grading_scales WHERE name = 'Kenya A-E Scale'
ON DUPLICATE KEY UPDATE grade_code = grade_code;

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, color_code, points)
SELECT id, 'C', 'Satisfactory', 60, 69,  '#f39c12', 3.0 FROM grading_scales WHERE name = 'Kenya A-E Scale'
ON DUPLICATE KEY UPDATE grade_code = grade_code;

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, color_code, points)
SELECT id, 'D', 'Adequate',     50, 59,  '#e67e22', 2.0 FROM grading_scales WHERE name = 'Kenya A-E Scale'
ON DUPLICATE KEY UPDATE grade_code = grade_code;

INSERT INTO grading_scale_ranges (grading_scale_id, grade_code, grade_name, min_score, max_score, color_code, points)
SELECT id, 'E', 'Poor',         0,  49,  '#c0392b', 1.0 FROM grading_scales WHERE name = 'Kenya A-E Scale'
ON DUPLICATE KEY UPDATE grade_code = grade_code;

-- ============================================================
-- ASSESSMENT TYPES
-- ============================================================
INSERT INTO assessment_types (name, description, weight_percentage, max_score) VALUES
('Quiz',       'Short assessment quiz',           10, 20),
('Test',       'Formal class test',               20, 50),
('Assignment', 'Homework/classwork assignment',   15, 30),
('Project',    'Group or individual project',     15, 50),
('Exam',       'End of term examination',         40, 100),
('Practical',  'Practical/Lab work',              10, 30),
('CAT',        'Continuous Assessment Test',      20, 40),
('Oral',       'Oral/Presentation assessment',    10, 20)
ON DUPLICATE KEY UPDATE name = name;

-- ============================================================
SET FOREIGN_KEY_CHECKS = 1;
-- ============================================================
-- MIGRATION COMPLETE
-- Tables created : 32
-- Default login  : admin@e2060.com / admin123
-- !! CHANGE THE DEFAULT PASSWORD IMMEDIATELY !!
-- ============================================================
