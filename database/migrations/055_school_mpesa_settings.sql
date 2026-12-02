CREATE TABLE IF NOT EXISTS school_mpesa_settings (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    business_shortcode VARCHAR(20) NOT NULL DEFAULT '',
    environment ENUM('sandbox', 'production') NOT NULL DEFAULT 'sandbox',
    enabled TINYINT(1) NOT NULL DEFAULT 0,
    consumer_key_ciphertext TEXT NOT NULL,
    consumer_secret_ciphertext TEXT NOT NULL,
    passkey_ciphertext TEXT NOT NULL,
    updated_by INT UNSIGNED NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
