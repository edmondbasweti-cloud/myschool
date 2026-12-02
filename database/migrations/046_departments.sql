CREATE TABLE IF NOT EXISTS departments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

ALTER TABLE teachers ADD COLUMN IF NOT EXISTS department_id INT UNSIGNED NULL AFTER department;

INSERT IGNORE INTO departments (name)
SELECT DISTINCT TRIM(department) FROM teachers
WHERE department IS NOT NULL AND TRIM(department) <> '';

INSERT IGNORE INTO departments (name)
SELECT DISTINCT TRIM(department) FROM subjects
WHERE department IS NOT NULL AND TRIM(department) <> '';

UPDATE teachers t
JOIN departments d ON LOWER(TRIM(d.name)) COLLATE utf8mb4_general_ci
                  = LOWER(TRIM(t.department)) COLLATE utf8mb4_general_ci
SET t.department_id = d.id
WHERE t.department_id IS NULL AND t.department IS NOT NULL AND TRIM(t.department) <> '';

SET @teachers_department_fk_exists = (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'teachers'
      AND CONSTRAINT_NAME = 'fk_teachers_department'
      AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @teachers_department_fk_sql = IF(
    @teachers_department_fk_exists = 0,
    'ALTER TABLE teachers ADD CONSTRAINT fk_teachers_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL',
    'DO 0'
);
PREPARE teachers_department_fk_stmt FROM @teachers_department_fk_sql;
EXECUTE teachers_department_fk_stmt;
DEALLOCATE PREPARE teachers_department_fk_stmt;
