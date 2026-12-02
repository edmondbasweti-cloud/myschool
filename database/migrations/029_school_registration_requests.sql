USE ebas_registry;

ALTER TABLE tenants
    MODIFY COLUMN plan VARCHAR(50) NOT NULL DEFAULT 'free_trial';

CREATE TABLE IF NOT EXISTS school_registration_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_name VARCHAR(255) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    admin_name VARCHAR(255) NOT NULL,
    admin_email VARCHAR(255) NOT NULL,
    plan_code VARCHAR(50) NOT NULL,
    plan_name VARCHAR(100) NOT NULL,
    status ENUM('pending', 'processing', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    tenant_id INT UNSIGNED NULL,
    reviewed_by VARCHAR(255) NULL,
    reviewed_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_registration_slug_status (slug, status),
    INDEX idx_registration_status_created (status, created_at),
    INDEX idx_registration_email (admin_email),
    CONSTRAINT fk_registration_tenant
        FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
