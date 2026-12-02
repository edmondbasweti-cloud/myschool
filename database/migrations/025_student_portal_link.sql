SET @portal_column_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='students' AND COLUMN_NAME='portal_user_id');
SET @portal_column_ddl = IF(@portal_column_exists=0,
    'ALTER TABLE students ADD COLUMN portal_user_id INT UNSIGNED NULL AFTER admission_number', 'SET @portal_noop=1');
PREPARE portal_column_stmt FROM @portal_column_ddl;
EXECUTE portal_column_stmt;
DEALLOCATE PREPARE portal_column_stmt;

SET @portal_index_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='students' AND COLUMN_NAME='portal_user_id' AND NON_UNIQUE=0);
SET @portal_index_ddl = IF(@portal_index_exists=0,
    'ALTER TABLE students ADD UNIQUE INDEX uq_students_portal_user (portal_user_id)', 'SET @portal_noop=1');
PREPARE portal_index_stmt FROM @portal_index_ddl;
EXECUTE portal_index_stmt;
DEALLOCATE PREPARE portal_index_stmt;

SET @portal_fk_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='students' AND CONSTRAINT_NAME='fk_students_portal_user');
SET @portal_fk_ddl = IF(@portal_fk_exists=0,
    'ALTER TABLE students ADD CONSTRAINT fk_students_portal_user FOREIGN KEY (portal_user_id) REFERENCES users(id) ON DELETE SET NULL', 'SET @portal_noop=1');
PREPARE portal_fk_stmt FROM @portal_fk_ddl;
EXECUTE portal_fk_stmt;
DEALLOCATE PREPARE portal_fk_stmt;
