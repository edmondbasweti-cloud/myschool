-- Migration 054: M-Pesa STK Push transaction tracking

CREATE TABLE IF NOT EXISTS mpesa_token_cache (
    cache_key   VARCHAR(64)   NOT NULL PRIMARY KEY,
    token       VARCHAR(512)  NOT NULL,
    expires_at  DATETIME      NOT NULL,
    updated_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mpesa_transactions (
    id                    INT UNSIGNED    NOT NULL AUTO_INCREMENT PRIMARY KEY,
    invoice_id            INT UNSIGNED    NOT NULL,
    checkout_request_id   VARCHAR(100)    NOT NULL UNIQUE,
    merchant_request_id   VARCHAR(100)    NOT NULL DEFAULT '',
    phone                 VARCHAR(20)     NOT NULL,
    amount_cents          INT UNSIGNED    NOT NULL,
    paid_amount_cents     INT UNSIGNED    NULL,
    mpesa_receipt         VARCHAR(50)     NULL UNIQUE,
    status                ENUM('Pending','Completed','Failed','RecordingFailed') NOT NULL DEFAULT 'Pending',
    result_desc           VARCHAR(500)    NULL,
    created_at            DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at            DATETIME        NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_invoice     (invoice_id),
    INDEX idx_status      (status),
    INDEX idx_created     (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
