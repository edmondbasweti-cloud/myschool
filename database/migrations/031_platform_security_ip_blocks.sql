USE ebas_registry;

CREATE TABLE IF NOT EXISTS platform_security_ip_blocks (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip_address   VARCHAR(45) NOT NULL,
    reason       VARCHAR(255) NOT NULL,
    source       ENUM('automatic', 'manual') NOT NULL,
    blocked_by   VARCHAR(254) NULL,
    blocked_until DATETIME NOT NULL,
    released_at  DATETIME NULL,
    released_by  VARCHAR(254) NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_security_ip_block_address (ip_address),
    INDEX idx_security_ip_block_active (released_at, blocked_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
