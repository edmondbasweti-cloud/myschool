CREATE TABLE IF NOT EXISTS finance_accounts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    account_code VARCHAR(20) NOT NULL UNIQUE,
    account_name VARCHAR(120) NOT NULL,
    account_type ENUM('Asset','Liability','Equity','Income','Expense') NOT NULL,
    normal_balance ENUM('Debit','Credit') NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_finance_account_type (account_type, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS finance_journal_entries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    entry_number VARCHAR(40) NOT NULL UNIQUE,
    entry_date DATE NOT NULL,
    description VARCHAR(255) NOT NULL,
    source_type VARCHAR(40) NOT NULL,
    source_id BIGINT UNSIGNED NOT NULL,
    entry_kind ENUM('Original','Reversal') NOT NULL DEFAULT 'Original',
    reverses_entry_id BIGINT UNSIGNED NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_finance_journal_reverses FOREIGN KEY (reverses_entry_id) REFERENCES finance_journal_entries(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_journal_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY uq_finance_journal_source (source_type, source_id, entry_kind),
    INDEX idx_finance_journal_date (entry_date, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS finance_journal_lines (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    journal_entry_id BIGINT UNSIGNED NOT NULL,
    account_id INT UNSIGNED NOT NULL,
    description VARCHAR(255) NULL,
    debit DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    credit DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    CONSTRAINT fk_finance_line_entry FOREIGN KEY (journal_entry_id) REFERENCES finance_journal_entries(id) ON DELETE RESTRICT,
    CONSTRAINT fk_finance_line_account FOREIGN KEY (account_id) REFERENCES finance_accounts(id) ON DELETE RESTRICT,
    INDEX idx_finance_line_account (account_id, journal_entry_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO finance_accounts (account_code, account_name, account_type, normal_balance) VALUES
('1000','Cash and mobile money','Asset','Debit'),
('1100','Student fees receivable','Asset','Debit'),
('2100','Student unapplied payments','Liability','Credit'),
('3000','Opening balance equity','Equity','Credit'),
('4000','School fee income','Income','Credit'),
('5000','School operating expenses','Expense','Debit');
