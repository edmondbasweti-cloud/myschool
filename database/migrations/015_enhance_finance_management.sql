ALTER TABLE invoices
    MODIFY COLUMN status ENUM('Unpaid','Partial','Partially Paid','Paid','Overdue','Waived','Cancelled')
    NOT NULL DEFAULT 'Unpaid';

CREATE TABLE IF NOT EXISTS finance_student_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO finance_student_categories (name, description) VALUES ('General', 'Default fee category');

CREATE TABLE IF NOT EXISTS finance_student_category_assignments (
    student_id INT UNSIGNED PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    assigned_by INT UNSIGNED NULL,
    assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_finance_category_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_category_assignment FOREIGN KEY (category_id) REFERENCES finance_student_categories(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_category_assigned_by FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_finance_category_assignment_category (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO finance_student_category_assignments (student_id, category_id)
SELECT s.id, c.id
FROM students s
CROSS JOIN finance_student_categories c
WHERE c.name = 'General';

CREATE TABLE IF NOT EXISTS finance_fee_structure_targets (
    fee_structure_id INT UNSIGNED PRIMARY KEY,
    stream_id INT UNSIGNED NULL,
    category_id INT UNSIGNED NULL,
    due_date DATE NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_finance_fee_target_structure FOREIGN KEY (fee_structure_id) REFERENCES fee_structures(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_fee_target_stream FOREIGN KEY (stream_id) REFERENCES streams(id) ON DELETE SET NULL,
    CONSTRAINT fk_finance_fee_target_category FOREIGN KEY (category_id) REFERENCES finance_student_categories(id) ON DELETE SET NULL,
    INDEX idx_finance_fee_target_stream (stream_id),
    INDEX idx_finance_fee_target_category (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS finance_invoice_fee_structures (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    fee_structure_id INT UNSIGNED NOT NULL,
    invoice_id INT UNSIGNED NOT NULL,
    invoice_item_id INT UNSIGNED NOT NULL,
    status ENUM('Billed','Cancelled') NOT NULL DEFAULT 'Billed',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_finance_invoice_fee_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_invoice_fee_structure FOREIGN KEY (fee_structure_id) REFERENCES fee_structures(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_invoice_fee_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_invoice_fee_item FOREIGN KEY (invoice_item_id) REFERENCES invoice_items(id) ON DELETE RESTRICT,
    UNIQUE KEY uq_finance_invoice_fee (invoice_id, fee_structure_id),
    UNIQUE KEY uq_finance_invoice_fee_item (invoice_item_id),
    INDEX idx_finance_invoice_fee_student (student_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS finance_payment_reviews (
    payment_id INT UNSIGNED PRIMARY KEY,
    status ENUM('Pending','Approved','Rejected','Reversed') NOT NULL DEFAULT 'Pending',
    requested_by INT UNSIGNED NULL,
    decision_by INT UNSIGNED NULL,
    requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decision_at TIMESTAMP NULL,
    decision_notes VARCHAR(500) NULL,
    CONSTRAINT fk_finance_review_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_review_requester FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_finance_review_decider FOREIGN KEY (decision_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_finance_payment_review_status (status, requested_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO finance_payment_reviews
    (payment_id, status, requested_by, decision_by, requested_at, decision_at, decision_notes)
SELECT id, 'Approved', received_by, received_by, created_at, created_at, 'Existing payment before approval workflow'
FROM payments;

CREATE TABLE IF NOT EXISTS finance_payment_references (
    normalized_reference VARCHAR(100) PRIMARY KEY,
    payment_id INT UNSIGNED NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_finance_payment_reference_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO finance_payment_references (normalized_reference, payment_id)
SELECT UPPER(TRIM(reference_number)), MIN(id)
FROM payments
WHERE reference_number IS NOT NULL AND TRIM(reference_number) <> ''
GROUP BY UPPER(TRIM(reference_number));

CREATE TABLE IF NOT EXISTS finance_payment_allocation_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payment_id INT UNSIGNED NOT NULL,
    invoice_item_id INT UNSIGNED NULL,
    amount DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_finance_allocation_request_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_allocation_request_item FOREIGN KEY (invoice_item_id) REFERENCES invoice_items(id) ON DELETE RESTRICT,
    INDEX idx_finance_allocation_request_payment (payment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS finance_payment_allocations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payment_id INT UNSIGNED NOT NULL,
    invoice_item_id INT UNSIGNED NULL,
    amount DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_finance_allocation_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_allocation_item FOREIGN KEY (invoice_item_id) REFERENCES invoice_items(id) ON DELETE RESTRICT,
    INDEX idx_finance_allocation_payment (payment_id),
    INDEX idx_finance_allocation_item (invoice_item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS finance_student_credits (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    source_payment_id INT UNSIGNED NOT NULL UNIQUE,
    amount DECIMAL(12,2) NOT NULL,
    applied_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status ENUM('Available','Partially Applied','Applied','Reversed') NOT NULL DEFAULT 'Available',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_finance_credit_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_credit_payment FOREIGN KEY (source_payment_id) REFERENCES payments(id) ON DELETE RESTRICT,
    INDEX idx_finance_credit_student (student_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS finance_credit_applications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    credit_id INT UNSIGNED NOT NULL,
    invoice_id INT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    applied_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_finance_credit_application_credit FOREIGN KEY (credit_id) REFERENCES finance_student_credits(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_credit_application_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_credit_application_user FOREIGN KEY (applied_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY uq_finance_credit_application (credit_id, invoice_id),
    INDEX idx_finance_credit_application_invoice (invoice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS finance_adjustments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id INT UNSIGNED NOT NULL,
    adjustment_type ENUM('Discount','Bursary','Scholarship','Waiver') NOT NULL,
    description VARCHAR(255) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
    invoice_item_id INT UNSIGNED NULL,
    requested_by INT UNSIGNED NULL,
    decided_by INT UNSIGNED NULL,
    requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decided_at TIMESTAMP NULL,
    decision_notes VARCHAR(500) NULL,
    CONSTRAINT fk_finance_adjustment_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_adjustment_item FOREIGN KEY (invoice_item_id) REFERENCES invoice_items(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_adjustment_requester FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_finance_adjustment_decider FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_finance_adjustment_status (status, requested_at),
    INDEX idx_finance_adjustment_invoice (invoice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS finance_invoice_cancellations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id INT UNSIGNED NOT NULL,
    reason VARCHAR(500) NOT NULL,
    status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
    requested_by INT UNSIGNED NULL,
    decided_by INT UNSIGNED NULL,
    requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decided_at TIMESTAMP NULL,
    decision_notes VARCHAR(500) NULL,
    CONSTRAINT fk_finance_cancellation_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_cancellation_requester FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_finance_cancellation_decider FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_finance_cancellation_status (status, requested_at),
    INDEX idx_finance_cancellation_invoice (invoice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS finance_opening_balances (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    academic_year VARCHAR(9) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    invoice_id INT UNSIGNED NOT NULL UNIQUE,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_finance_opening_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_opening_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_opening_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY uq_finance_opening_student_year (student_id, academic_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS finance_audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_id INT UNSIGNED NULL,
    entity_type VARCHAR(60) NOT NULL,
    entity_id BIGINT UNSIGNED NOT NULL,
    action VARCHAR(80) NOT NULL,
    before_data JSON NULL,
    after_data JSON NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_finance_audit_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_finance_audit_entity (entity_type, entity_id, created_at),
    INDEX idx_finance_audit_actor (actor_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS finance_notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NULL,
    invoice_id INT UNSIGNED NULL,
    payment_id INT UNSIGNED NULL,
    channel ENUM('SMS','Email') NOT NULL,
    recipient VARCHAR(255) NOT NULL,
    status ENUM('Sent','Failed','Not Configured') NOT NULL,
    message TEXT NOT NULL,
    response TEXT NULL,
    sent_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_finance_notification_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE SET NULL,
    CONSTRAINT fk_finance_notification_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE SET NULL,
    CONSTRAINT fk_finance_notification_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL,
    CONSTRAINT fk_finance_notification_user FOREIGN KEY (sent_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_finance_notification_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissions (permission_key, name, description, category)
VALUES ('finance.approve', 'Approve Finance Transactions', 'Approve or reject pending finance transactions and adjustments', 'Finance')
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    category = VALUES(category);

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.name = 'Super Admin' AND p.permission_key = 'finance.approve'
ON DUPLICATE KEY UPDATE role_id = role_id;

INSERT IGNORE INTO finance_invoice_fee_structures
    (student_id, fee_structure_id, invoice_id, invoice_item_id, status)
SELECT i.student_id, fs.id, i.id, ii.id, 'Billed'
FROM invoices i
JOIN invoice_items ii ON ii.invoice_id = i.id
JOIN fee_structures fs
  ON ii.description = CONCAT(fs.name, ' (', fs.fee_type, ')')
 AND fs.academic_year = i.academic_year
 AND fs.term = i.term;
