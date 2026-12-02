CREATE TABLE IF NOT EXISTS elearning_courses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_id INT UNSIGNED NOT NULL,
    teacher_id INT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    curriculum VARCHAR(20) NOT NULL DEFAULT 'CBE',
    description TEXT NULL,
    created_by INT UNSIGNED NOT NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_elearning_course_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE RESTRICT,
    CONSTRAINT fk_elearning_course_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE RESTRICT,
    CONSTRAINT fk_elearning_course_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_elearning_courses_class (class_id, is_published),
    INDEX idx_elearning_courses_teacher (teacher_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS elearning_sections (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    strand VARCHAR(180) NULL,
    substrand VARCHAR(180) NULL,
    topic VARCHAR(180) NULL,
    description TEXT NULL,
    position INT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_elearning_section_course FOREIGN KEY (course_id) REFERENCES elearning_courses(id) ON DELETE CASCADE,
    UNIQUE KEY uq_elearning_section_position (course_id, position),
    INDEX idx_elearning_sections_course (course_id, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS elearning_lessons (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    section_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    lesson_type ENUM('text','link') NOT NULL DEFAULT 'text',
    content MEDIUMTEXT NULL,
    resource_url VARCHAR(1000) NULL,
    position INT UNSIGNED NOT NULL DEFAULT 1,
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_elearning_lesson_section FOREIGN KEY (section_id) REFERENCES elearning_sections(id) ON DELETE CASCADE,
    UNIQUE KEY uq_elearning_lesson_position (section_id, position),
    INDEX idx_elearning_lessons_section (section_id, is_published, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions (permission_key, name, description, category) VALUES
('elearning.view', 'View eLearning', 'Access courses and learning dashboard for permitted classes', 'eLearning'),
('elearning.manage', 'Manage assigned eLearning', 'Create courses and lessons for assigned classes', 'eLearning'),
('elearning.manage_all', 'Manage all eLearning', 'Manage courses and lessons across the school', 'eLearning')
ON DUPLICATE KEY UPDATE name=VALUES(name), description=VALUES(description), category=VALUES(category);

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.permission_key='elearning.view'
WHERE LOWER(r.name) IN ('superadmin','super admin','admin','dean of studies','teacher','parent','student');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.permission_key='elearning.manage'
WHERE LOWER(r.name)='teacher';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.permission_key='elearning.manage_all'
WHERE LOWER(r.name) IN ('superadmin','super admin','admin','dean of studies');
