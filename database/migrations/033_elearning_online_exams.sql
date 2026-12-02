CREATE TABLE IF NOT EXISTS elearning_online_exams (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_id BIGINT UNSIGNED NOT NULL,
    assessment_id INT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    instructions TEXT NULL,
    opens_at DATETIME NULL,
    closes_at DATETIME NULL,
    status ENUM('Draft','Published','Closed') NOT NULL DEFAULT 'Published',
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_elearning_online_exam_assessment (assessment_id),
    INDEX idx_elearning_online_exam_course (course_id, status),
    CONSTRAINT fk_elearning_online_exam_course FOREIGN KEY (course_id) REFERENCES elearning_courses(id) ON DELETE CASCADE,
    CONSTRAINT fk_elearning_online_exam_assessment FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE,
    CONSTRAINT fk_elearning_online_exam_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS elearning_online_questions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    exam_id BIGINT UNSIGNED NOT NULL,
    question_type ENUM('multiple_choice','true_false') NOT NULL,
    prompt TEXT NOT NULL,
    points INT UNSIGNED NOT NULL DEFAULT 1,
    position INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_elearning_online_question_position (exam_id, position),
    CONSTRAINT fk_elearning_online_question_exam FOREIGN KEY (exam_id) REFERENCES elearning_online_exams(id) ON DELETE CASCADE,
    INDEX idx_elearning_online_question_exam (exam_id, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS elearning_online_options (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    question_id BIGINT UNSIGNED NOT NULL,
    option_text VARCHAR(500) NOT NULL,
    is_correct TINYINT(1) NOT NULL DEFAULT 0,
    position INT UNSIGNED NOT NULL,
    UNIQUE KEY uq_elearning_online_option_position (question_id, position),
    CONSTRAINT fk_elearning_online_option_question FOREIGN KEY (question_id) REFERENCES elearning_online_questions(id) ON DELETE CASCADE,
    INDEX idx_elearning_online_option_question (question_id, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS elearning_online_attempts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    exam_id BIGINT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    status ENUM('InProgress','Submitted') NOT NULL DEFAULT 'InProgress',
    started_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    submitted_at TIMESTAMP NULL,
    score_points INT UNSIGNED NULL,
    max_points INT UNSIGNED NULL,
    percentage DECIMAL(5,2) NULL,
    UNIQUE KEY uq_elearning_online_attempt_student (exam_id, student_id),
    CONSTRAINT fk_elearning_online_attempt_exam FOREIGN KEY (exam_id) REFERENCES elearning_online_exams(id) ON DELETE CASCADE,
    CONSTRAINT fk_elearning_online_attempt_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    INDEX idx_elearning_online_attempt_status (exam_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS elearning_online_answers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    attempt_id BIGINT UNSIGNED NOT NULL,
    question_id BIGINT UNSIGNED NOT NULL,
    option_id BIGINT UNSIGNED NULL,
    is_correct TINYINT(1) NOT NULL DEFAULT 0,
    points_awarded INT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY uq_elearning_online_answer_question (attempt_id, question_id),
    CONSTRAINT fk_elearning_online_answer_attempt FOREIGN KEY (attempt_id) REFERENCES elearning_online_attempts(id) ON DELETE CASCADE,
    CONSTRAINT fk_elearning_online_answer_question FOREIGN KEY (question_id) REFERENCES elearning_online_questions(id) ON DELETE CASCADE,
    CONSTRAINT fk_elearning_online_answer_option FOREIGN KEY (option_id) REFERENCES elearning_online_options(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
