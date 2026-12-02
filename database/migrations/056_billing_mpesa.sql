-- Migration 056: Platform-level M-Pesa STK Push for subscription billing

CREATE TABLE IF NOT EXISTS billing_mpesa_token_cache (
    cache_key  VARCHAR(64)  NOT NULL PRIMARY KEY,
    token      VARCHAR(512) NOT NULL,
    expires_at DATETIME     NOT NULL,
    updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS billing_mpesa_settings (
    id              TINYINT UNSIGNED NOT NULL PRIMARY KEY DEFAULT 1,
    consumer_key    TEXT             NOT NULL DEFAULT '',
    consumer_secret TEXT             NOT NULL DEFAULT '',
    passkey         TEXT             NOT NULL DEFAULT '',
    shortcode       VARCHAR(20)      NOT NULL DEFAULT '',
    environment     ENUM('sandbox','production') NOT NULL DEFAULT 'sandbox',
    enabled         TINYINT(1)       NOT NULL DEFAULT 0,
    callback_secret VARCHAR(64)      NOT NULL DEFAULT '',
    updated_at      DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS billing_mpesa_transactions (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    tenant_id           INT UNSIGNED NOT NULL,
    invoice_id          INT UNSIGNED NULL,
    checkout_request_id VARCHAR(100) NOT NULL UNIQUE,
    merchant_request_id VARCHAR(100) NOT NULL DEFAULT '',
    phone               VARCHAR(20)  NOT NULL,
    amount_cents        INT UNSIGNED NOT NULL,
    paid_amount_cents   INT UNSIGNED NULL,
    mpesa_receipt       VARCHAR(50)  NULL UNIQUE,
    status              ENUM('Pending','Completed','Failed') NOT NULL DEFAULT 'Pending',
    result_desc         VARCHAR(500) NULL,
    created_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_tenant    (tenant_id),
    INDEX idx_status    (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
