-- e2060 SCHOOL - SMS Logs Table
CREATE TABLE IF NOT EXISTS sms_logs (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    phone        VARCHAR(20)  NOT NULL,
    message      TEXT         NOT NULL,
    status       ENUM('sent','failed') DEFAULT 'sent',
    api_response TEXT,
    sent_by      INT UNSIGNED NULL,
    created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sent_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_status     (status),
    INDEX idx_created_at (created_at),
    INDEX idx_phone      (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
