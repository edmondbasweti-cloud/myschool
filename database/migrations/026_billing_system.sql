-- ============================================================
-- Billing System for Multitenant Platform
-- M-Pesa till/paybill integration + manual payment recording
-- ============================================================

USE ebas_registry;

CREATE TABLE IF NOT EXISTS billing_plans (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(50) NOT NULL UNIQUE,
    description     VARCHAR(255),
    price_monthly   DECIMAL(10,2) NOT NULL,
    price_annually  DECIMAL(10,2) NOT NULL,
    setup_fee       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    max_students    INT UNSIGNED NOT NULL DEFAULT 1000,
    max_users       INT UNSIGNED NOT NULL DEFAULT 50,
    max_storage_gb  INT UNSIGNED NOT NULL DEFAULT 10,
    features        JSON NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS billing_subscriptions (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id       INT UNSIGNED NOT NULL,
    plan_id         INT UNSIGNED NOT NULL,
    billing_cycle   ENUM('monthly','annually') NOT NULL DEFAULT 'monthly',
    amount          DECIMAL(10,2) NOT NULL,
    starts_at       DATE NOT NULL,
    expires_at      DATE NOT NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    auto_renew      TINYINT(1) NOT NULL DEFAULT 0,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES billing_plans(id) ON DELETE RESTRICT,
    INDEX idx_tenant_id (tenant_id),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS billing_payments (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    subscription_id     BIGINT UNSIGNED NOT NULL,
    tenant_id           INT UNSIGNED NOT NULL,
    amount              DECIMAL(10,2) NOT NULL,
    currency            VARCHAR(3) NOT NULL DEFAULT 'KES',
    payment_method      ENUM('mpesa_till','mpesa_paybill','bank_transfer','manual') NOT NULL,
    mpesa_code          VARCHAR(50) NULL COMMENT 'M-Pesa confirmation code',
    mpesa_phone         VARCHAR(20) NULL COMMENT 'Phone number used',
    mpesa_message       TEXT NULL COMMENT 'Full M-Pesa SMS message',
    status              ENUM('pending','completed','failed','refunded') NOT NULL DEFAULT 'pending',
    paid_at             TIMESTAMP NULL,
    verified_by         INT UNSIGNED NULL COMMENT 'Super-admin who verified',
    verification_notes  TEXT NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (subscription_id) REFERENCES billing_subscriptions(id) ON DELETE CASCADE,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    INDEX idx_tenant_id (tenant_id),
    INDEX idx_status (status),
    INDEX idx_mpesa_code (mpesa_code),
    INDEX idx_paid_at (paid_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS billing_invoices (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id       INT UNSIGNED NOT NULL,
    subscription_id BIGINT UNSIGNED NOT NULL,
    invoice_number  VARCHAR(50) NOT NULL UNIQUE,
    amount          DECIMAL(10,2) NOT NULL,
    currency        VARCHAR(3) NOT NULL DEFAULT 'KES',
    due_date        DATE NOT NULL,
    status          ENUM('draft','sent','paid','overdue','cancelled') NOT NULL DEFAULT 'draft',
    paid_at         TIMESTAMP NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (subscription_id) REFERENCES billing_subscriptions(id) ON DELETE CASCADE,
    INDEX idx_tenant_id (tenant_id),
    INDEX idx_status (status),
    INDEX idx_due_date (due_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed default billing plans
INSERT INTO billing_plans (name, description, price_monthly, price_annually, setup_fee, max_students, max_users, max_storage_gb, features) VALUES
('Free Trial', 'Free 30-day trial', 0.00, 0.00, 0.00, 100, 10, 1, JSON_ARRAY('Basic features', '30 days free')),
('Starter', 'Small schools', 1000.00, 10000.00, 5999.00, 500, 20, 5, JSON_ARRAY('All core features', 'Email support')),
('Standard', 'Growing schools', 1800.00, 18000.00, 7999.00, 2000, 50, 20, JSON_ARRAY('All core features', 'Priority support', 'Custom branding')),
('Premium', 'Large schools', 2900.00, 29000.00, 9999.00, 10000, 200, 100, JSON_ARRAY('All features', 'Dedicated support', 'Custom domain', 'SLA guarantee'))
ON DUPLICATE KEY UPDATE name = name;
