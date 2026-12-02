CREATE TABLE IF NOT EXISTS payroll_staff_profiles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    staff_user_id INT UNSIGNED NOT NULL,
    basic_salary DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    monthly_allowances DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    monthly_deductions DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    effective_from DATE NOT NULL,
    notes VARCHAR(1000) NULL,
    updated_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_payroll_profile_staff (staff_user_id),
    CONSTRAINT fk_payroll_profile_staff FOREIGN KEY (staff_user_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_payroll_profile_updater FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_payroll_profile_effective (effective_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payroll_runs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    period_month CHAR(7) NOT NULL,
    status ENUM('Draft','Posted') NOT NULL DEFAULT 'Draft',
    staff_count INT UNSIGNED NOT NULL DEFAULT 0,
    gross_total DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    deductions_total DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    net_total DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    created_by INT UNSIGNED NULL,
    posted_by INT UNSIGNED NULL,
    posted_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_payroll_run_month (period_month),
    CONSTRAINT fk_payroll_run_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_payroll_run_poster FOREIGN KEY (posted_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_payroll_run_status (status,period_month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payroll_run_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payroll_run_id INT UNSIGNED NOT NULL,
    staff_user_id INT UNSIGNED NOT NULL,
    staff_name_snapshot VARCHAR(201) NOT NULL,
    role_snapshot VARCHAR(100) NOT NULL,
    basic_salary DECIMAL(12,2) NOT NULL,
    allowances DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    gross_pay DECIMAL(12,2) NOT NULL,
    deductions DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    net_pay DECIMAL(12,2) NOT NULL,
    effective_from DATE NOT NULL,
    notes_snapshot VARCHAR(1000) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_payroll_run_staff (payroll_run_id,staff_user_id),
    CONSTRAINT fk_payroll_item_run FOREIGN KEY (payroll_run_id) REFERENCES payroll_runs(id) ON DELETE RESTRICT,
    CONSTRAINT fk_payroll_item_staff FOREIGN KEY (staff_user_id) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_payroll_item_staff (staff_user_id,payroll_run_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE expenses
    ADD COLUMN IF NOT EXISTS payroll_run_id INT UNSIGNED NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_expenses_payroll_run (payroll_run_id),
    ADD FOREIGN KEY IF NOT EXISTS fk_expenses_payroll_run (payroll_run_id) REFERENCES payroll_runs(id) ON DELETE RESTRICT;

INSERT INTO permissions (permission_key,name,description,category)
VALUES ('hr.payroll','Manage Payroll','Configure staff pay, process payroll, and post payroll expenses','HR')
ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description),category=VALUES(category);

