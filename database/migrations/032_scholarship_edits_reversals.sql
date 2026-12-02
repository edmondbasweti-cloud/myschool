ALTER TABLE finance_adjustments
    MODIFY COLUMN status ENUM('Pending','Approved','Rejected','Reversed') NOT NULL DEFAULT 'Pending';

CREATE TABLE IF NOT EXISTS finance_credit_application_reversals (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    credit_application_id INT UNSIGNED NOT NULL,
    credit_id INT UNSIGNED NOT NULL,
    invoice_id INT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    applied_by INT UNSIGNED NULL,
    reversed_by INT UNSIGNED NULL,
    reason VARCHAR(500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_finance_credit_application_reversal (credit_application_id),
    INDEX idx_finance_credit_reversal_credit (credit_id),
    CONSTRAINT fk_finance_credit_reversal_credit FOREIGN KEY (credit_id) REFERENCES finance_student_credits(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_credit_reversal_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_credit_reversal_applier FOREIGN KEY (applied_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_finance_credit_reversal_user FOREIGN KEY (reversed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
