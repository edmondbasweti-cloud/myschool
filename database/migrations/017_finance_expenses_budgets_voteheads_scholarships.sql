CREATE TABLE IF NOT EXISTS finance_voteheads (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_finance_votehead_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_finance_votehead_active (is_active, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO finance_voteheads (name, description) VALUES
    ('Salaries', 'Staff salaries and related costs'),
    ('Tuition', 'Teaching and learning costs'),
    ('Utilities', 'Water, electricity and communications'),
    ('Supplies', 'School supplies and consumables'),
    ('Maintenance', 'Buildings, grounds and equipment'),
    ('Transport', 'School transport costs'),
    ('Events', 'School events and activities'),
    ('Other', 'Other approved school expenditure');

ALTER TABLE expenses
    ADD COLUMN IF NOT EXISTS votehead_id INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS vendor VARCHAR(150) NULL,
    ADD COLUMN IF NOT EXISTS reference_number VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS payment_method ENUM('Cash','M-Pesa','Bank Transfer','Cheque','Card','Other') NOT NULL DEFAULT 'Other',
    ADD COLUMN IF NOT EXISTS status ENUM('Posted','Reversed') NOT NULL DEFAULT 'Posted',
    ADD COLUMN IF NOT EXISTS reversed_by INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS reversed_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS reversal_reason VARCHAR(500) NULL,
    ADD INDEX IF NOT EXISTS idx_expenses_votehead_year (votehead_id, expense_date, status),
    ADD UNIQUE INDEX IF NOT EXISTS uq_expenses_reference (reference_number);

ALTER TABLE payments
    MODIFY COLUMN payment_method ENUM('Cash','M-Pesa','Bank Transfer','Cheque','Card','Other','Scholarship')
    NOT NULL DEFAULT 'Cash';

CREATE TABLE IF NOT EXISTS finance_budgets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    votehead_id INT UNSIGNED NOT NULL,
    calendar_year SMALLINT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_finance_budget_votehead FOREIGN KEY (votehead_id) REFERENCES finance_voteheads(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_budget_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_finance_budget_updater FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY uq_finance_budget_votehead_year (votehead_id, calendar_year),
    INDEX idx_finance_budget_year (calendar_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS finance_scholarship_awards (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    invoice_id INT UNSIGNED NOT NULL,
    scholarship_type ENUM('Free','Paid') NOT NULL,
    payer_name VARCHAR(150) NULL,
    description VARCHAR(255) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    award_date DATE NOT NULL,
    adjustment_id INT UNSIGNED NULL UNIQUE,
    payment_id INT UNSIGNED NULL UNIQUE,
    status ENUM('Pending','Approved','Rejected','Reversed') NOT NULL DEFAULT 'Pending',
    requested_by INT UNSIGNED NULL,
    decided_by INT UNSIGNED NULL,
    decided_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_finance_scholarship_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_scholarship_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_scholarship_adjustment FOREIGN KEY (adjustment_id) REFERENCES finance_adjustments(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_scholarship_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_scholarship_requester FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_finance_scholarship_decider FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_finance_scholarship_student (student_id, award_date),
    INDEX idx_finance_scholarship_status (status, award_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
