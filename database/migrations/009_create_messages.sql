-- ============================================================
-- Messages & Conversations Table
-- ============================================================

CREATE TABLE IF NOT EXISTS messages (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id   INT UNSIGNED NOT NULL,
    sender_id         INT UNSIGNED NOT NULL,
    recipient_id      INT UNSIGNED NOT NULL,
    subject           VARCHAR(255),
    body              TEXT NOT NULL,
    attachment_path   VARCHAR(255),
    is_read           BOOLEAN       DEFAULT FALSE,
    read_at           TIMESTAMP     NULL,
    created_at        TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at        TIMESTAMP     NULL,
    FOREIGN KEY (sender_id)    REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_conversation_id (conversation_id),
    INDEX idx_sender_id       (sender_id),
    INDEX idx_recipient_id    (recipient_id),
    INDEX idx_is_read         (is_read),
    INDEX idx_created_at      (created_at),
    INDEX idx_deleted_at      (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conversations (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_1_id         INT UNSIGNED NOT NULL,
    user_2_id         INT UNSIGNED NOT NULL,
    last_message_id   INT UNSIGNED NULL,
    last_message_at   TIMESTAMP     NULL,
    is_active         BOOLEAN       DEFAULT TRUE,
    created_at        TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at        TIMESTAMP     NULL,
    FOREIGN KEY (user_1_id)     REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (user_2_id)     REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (last_message_id) REFERENCES messages(id) ON DELETE SET NULL,
    UNIQUE KEY unique_conversation (user_1_id, user_2_id),
    INDEX idx_user_1_id  (user_1_id),
    INDEX idx_user_2_id  (user_2_id),
    INDEX idx_last_message_at (last_message_at),
    INDEX idx_is_active  (is_active),
    INDEX idx_deleted_at (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
