CREATE TABLE IF NOT EXISTS finance_payment_batches (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference_number VARCHAR(100) NOT NULL,
    normalized_reference VARCHAR(100) NOT NULL UNIQUE,
    payment_date DATE NOT NULL,
    total_amount DECIMAL(12,2) NOT NULL,
    payment_method ENUM('Cheque') NOT NULL DEFAULT 'Cheque',
    notes VARCHAR(1000) NULL,
    recorded_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_finance_payment_batch_user FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_finance_payment_batch_date (payment_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS finance_payment_batch_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    batch_id INT UNSIGNED NOT NULL,
    payment_id INT UNSIGNED NOT NULL UNIQUE,
    student_id INT UNSIGNED NOT NULL,
    invoice_id INT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_finance_batch_item_batch FOREIGN KEY (batch_id) REFERENCES finance_payment_batches(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_batch_item_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_batch_item_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_batch_item_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE RESTRICT,
    INDEX idx_finance_batch_item_batch (batch_id),
    INDEX idx_finance_batch_item_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
