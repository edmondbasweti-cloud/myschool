-- ============================================================
-- Tenant Usage Analytics
-- Tracks per-school usage: requests, storage, DB size, users
-- ============================================================

USE ebas_registry;

CREATE TABLE IF NOT EXISTS tenant_usage_daily (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id       INT UNSIGNED NOT NULL,
    date            DATE NOT NULL,
    request_count   INT UNSIGNED NOT NULL DEFAULT 0,
    unique_users    INT UNSIGNED NOT NULL DEFAULT 0,
    storage_mb      DECIMAL(10,2) NOT NULL DEFAULT 0,
    db_size_mb      DECIMAL(10,2) NOT NULL DEFAULT 0,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    UNIQUE KEY unique_tenant_date (tenant_id, date),
    INDEX idx_tenant_id (tenant_id),
    INDEX idx_date (date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tenant_usage_realtime (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id       INT UNSIGNED NOT NULL,
    metric          VARCHAR(50) NOT NULL,
    value           BIGINT NOT NULL,
    timestamp       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    INDEX idx_tenant_metric (tenant_id, metric),
    INDEX idx_timestamp (timestamp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tenant_usage_users_daily (
    tenant_id       INT UNSIGNED NOT NULL,
    date            DATE NOT NULL,
    user_id         INT UNSIGNED NOT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (tenant_id, date, user_id),
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Metrics: 'request', 'login', 'error', 'slow_query'
