<?php

declare(strict_types=1);

namespace E2060\Repositories;

use E2060\Core\Database;

class MessageRepository
{
    public function __construct(private Database $db) {}

    /**
     * Get or create a conversation between two users
     */
    public function getOrCreateConversation(int $userId1, int $userId2): int
    {
        // Ensure consistent ordering
        [$userId1, $userId2] = $userId1 < $userId2 ? [$userId1, $userId2] : [$userId2, $userId1];

        // Check if conversation exists
        $existing = $this->db->queryOne(
            "SELECT id,is_active FROM conversations WHERE user_1_id = ? AND user_2_id = ?",
            [$userId1, $userId2]
        );

        if ($existing) {
            if (empty($existing['is_active'])) {
                $this->db->execute('UPDATE conversations SET is_active=TRUE, deleted_at=NULL, updated_at=NOW() WHERE id=?', [$existing['id']]);
            }
            return (int)$existing['id'];
        }

        // Create new conversation
        $this->db->query(
            "INSERT INTO conversations (user_1_id, user_2_id, created_at) VALUES (?, ?, NOW())",
            [$userId1, $userId2]
        );

        return (int)$this->db->getConnection()->lastInsertId();
    }

    /**
     * Get all conversations for a user, ordered by most recent
     */
    public function getUserConversations(int $userId, int $limit = 50, int $offset = 0): array
    {
        $conversations = $this->db->query(
            "SELECT 
                c.id,
                CASE 
                    WHEN c.user_1_id = ? THEN c.user_2_id 
                    ELSE c.user_1_id 
                END AS other_user_id,
                CONCAT(u.first_name, ' ', u.last_name) AS other_user_name,
                u.email AS other_user_email,
                c.last_message_at,
                (SELECT COUNT(*) FROM messages m 
                 WHERE m.conversation_id = c.id 
                 AND m.recipient_id = ? 
                 AND m.is_read = FALSE) AS unread_count,
                (SELECT body FROM messages m 
                 WHERE m.conversation_id = c.id 
                 ORDER BY m.created_at DESC LIMIT 1) AS last_message,
                (SELECT sender_id FROM messages m 
                 WHERE m.conversation_id = c.id 
                 ORDER BY m.created_at DESC LIMIT 1) AS last_message_sender_id
            FROM conversations c
            JOIN users u ON (
                (c.user_1_id = ? AND u.id = c.user_2_id) OR 
                (c.user_2_id = ? AND u.id = c.user_1_id)
            )
            WHERE (c.user_1_id = ? OR c.user_2_id = ?)
            AND c.is_active = TRUE
            ORDER BY 
                CASE WHEN c.last_message_at IS NULL THEN 0 ELSE 1 END DESC,
                c.last_message_at DESC
            LIMIT ? OFFSET ?",
            [$userId, $userId, $userId, $userId, $userId, $userId, $limit, $offset]
        );
        return array_values(array_filter($conversations, fn(array $conversation): bool =>
            $this->canMessageUser($userId, (int)$conversation['other_user_id'])
        ));
    }

    /** Search accounts this user is allowed to contact. Parent accounts are linked by guardian email. */
    public function searchMessageContacts(int $userId, string $query, int $limit = 20): array
    {
        $user = $this->db->queryOne(
            'SELECT r.name AS role_name, u.email FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? AND u.is_active=1 AND u.deleted_at IS NULL',
            [$userId]
        );
        if (!$user) return [];
        $senderRole = strtolower((string)$user['role_name']);
        if (str_contains($senderRole, 'student')) return [];
        if (str_contains($senderRole, 'parent')) {
            $linked = $this->db->queryOne(
                'SELECT 1 AS linked FROM students s WHERE s.deleted_at IS NULL AND (
                    LOWER(TRIM(s.father_email))=LOWER(TRIM(?)) OR
                    LOWER(TRIM(s.mother_email))=LOWER(TRIM(?)) OR
                    LOWER(TRIM(s.guardian_email))=LOWER(TRIM(?))) LIMIT 1',
                [$user['email'],$user['email'],$user['email']]
            );
            if (!$linked) return [];
        }

        $recipientRule = str_contains($senderRole, 'parent')
            ? "LOWER(r.name) NOT LIKE '%parent%' AND LOWER(r.name) NOT LIKE '%student%'"
            : "LOWER(r.name) NOT LIKE '%student%' AND (
                  LOWER(r.name) NOT LIKE '%parent%' OR EXISTS (
                      SELECT 1 FROM students ps WHERE ps.deleted_at IS NULL AND (
                          LOWER(TRIM(ps.father_email))=LOWER(TRIM(u.email)) OR
                          LOWER(TRIM(ps.mother_email))=LOWER(TRIM(u.email)) OR
                          LOWER(TRIM(ps.guardian_email))=LOWER(TRIM(u.email))
                      )
                  )
              )";

        return $this->db->query(
            "SELECT u.id,u.first_name,u.last_name,u.email,r.name AS role_name
             FROM users u JOIN roles r ON r.id=u.role_id
             WHERE u.id<>? AND u.is_active=1 AND u.deleted_at IS NULL AND ($recipientRule)
               AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)
             ORDER BY u.first_name,u.last_name LIMIT ?",
            [$userId, "%{$query}%", "%{$query}%", "%{$query}%", $limit]
        );
    }

    /** Allow school accounts to contact one another; parents can contact school staff and linked parents only. */
    public function canMessageUser(int $senderId, int $recipientId): bool
    {
        if ($senderId < 1 || $recipientId < 1 || $senderId === $recipientId) return false;
        $pair = $this->db->queryOne(
            "SELECT sr.name AS sender_role, rr.name AS recipient_role,
                EXISTS(SELECT 1 FROM students ss WHERE ss.deleted_at IS NULL AND (
                    LOWER(TRIM(ss.father_email))=LOWER(TRIM(su.email)) OR
                    LOWER(TRIM(ss.mother_email))=LOWER(TRIM(su.email)) OR
                    LOWER(TRIM(ss.guardian_email))=LOWER(TRIM(su.email)))) AS sender_is_linked_parent,
                EXISTS(SELECT 1 FROM students rs WHERE rs.deleted_at IS NULL AND (
                    LOWER(TRIM(rs.father_email))=LOWER(TRIM(ru.email)) OR
                    LOWER(TRIM(rs.mother_email))=LOWER(TRIM(ru.email)) OR
                    LOWER(TRIM(rs.guardian_email))=LOWER(TRIM(ru.email)))) AS recipient_is_linked_parent
             FROM users su JOIN roles sr ON sr.id=su.role_id
             CROSS JOIN users ru JOIN roles rr ON rr.id=ru.role_id
             WHERE su.id=? AND ru.id=? AND su.is_active=1 AND ru.is_active=1
               AND su.deleted_at IS NULL AND ru.deleted_at IS NULL",
            [$senderId,$recipientId]
        );
        if (!$pair) return false;
        $senderRole = strtolower((string)$pair['sender_role']);
        $recipientRole = strtolower((string)$pair['recipient_role']);
        if (str_contains($senderRole, 'student') || str_contains($recipientRole, 'student')) return false;
        if (str_contains($senderRole, 'parent')) {
            return !str_contains($recipientRole, 'parent') && !empty($pair['sender_is_linked_parent']);
        }
        if (str_contains($recipientRole, 'parent')) return !empty($pair['recipient_is_linked_parent']);
        return true;
    }

    public function isLinkedParentAccount(int $userId): bool
    {
        $linked = $this->db->queryOne(
            'SELECT 1 AS linked FROM users u JOIN roles r ON r.id=u.role_id
             JOIN students s ON s.deleted_at IS NULL AND (
                 LOWER(TRIM(s.father_email))=LOWER(TRIM(u.email)) OR
                 LOWER(TRIM(s.mother_email))=LOWER(TRIM(u.email)) OR
                 LOWER(TRIM(s.guardian_email))=LOWER(TRIM(u.email)))
             WHERE u.id=? AND u.is_active=1 AND LOWER(r.name) LIKE \'%parent%\' LIMIT 1',
            [$userId]
        );
        return (bool)$linked;
    }

    /**
     * Get all messages in a conversation
     */
    public function getConversationMessages(int $conversationId, int $limit = 50, int $offset = 0): array
    {
        return $this->db->query(
            "SELECT 
                m.id,
                m.sender_id,
                CONCAT(su.first_name, ' ', su.last_name) AS sender_name,
                m.recipient_id,
                CONCAT(ru.first_name, ' ', ru.last_name) AS recipient_name,
                m.subject,
                m.body,
                m.attachment_path,
                m.is_read,
                m.read_at,
                m.created_at,
                TIME_FORMAT(m.created_at, '%H:%i') AS time_only,
                DATE_FORMAT(m.created_at, '%d %b %Y') AS date_only
            FROM messages m
            JOIN users su ON su.id = m.sender_id
            JOIN users ru ON ru.id = m.recipient_id
            WHERE m.conversation_id = ? 
            AND m.deleted_at IS NULL
            ORDER BY m.created_at ASC
            LIMIT ? OFFSET ?",
            [$conversationId, $limit, $offset]
        );
    }

    /**
     * Send a message
     */
    public function sendMessage(int $conversationId, int $senderId, int $recipientId, string $body, ?string $subject = null, ?string $attachmentPath = null): int
    {
        $this->db->query(
            "INSERT INTO messages (conversation_id, sender_id, recipient_id, subject, body, attachment_path, created_at) 
             VALUES (?, ?, ?, ?, ?, ?, NOW())",
            [$conversationId, $senderId, $recipientId, $subject, $body, $attachmentPath]
        );

        $messageId = (int)$this->db->getConnection()->lastInsertId();

        // Update conversation's last_message_at
        $this->db->query(
            "UPDATE conversations SET last_message_at = NOW(), last_message_id = ? WHERE id = ?",
            [$messageId, $conversationId]
        );

        return $messageId;
    }

    /**
     * Mark message as read
     */
    public function markAsRead(int $messageId): void
    {
        $this->db->query(
            "UPDATE messages SET is_read = TRUE, read_at = NOW() WHERE id = ? AND is_read = FALSE",
            [$messageId]
        );
    }

    /**
     * Mark all messages in conversation as read for a user
     */
    public function markConversationAsRead(int $conversationId, int $userId): void
    {
        $this->db->query(
            "UPDATE messages SET is_read = TRUE, read_at = NOW() 
             WHERE conversation_id = ? AND recipient_id = ? AND is_read = FALSE",
            [$conversationId, $userId]
        );
    }

    /**
     * Get total unread message count for a user
     */
    public function getUnreadCount(int $userId): int
    {
        $result = $this->db->queryOne(
            "SELECT COUNT(*) as count FROM messages WHERE recipient_id = ? AND is_read = FALSE AND deleted_at IS NULL",
            [$userId]
        );
        return (int)($result['count'] ?? 0);
    }

    /**
     * Search conversations and messages
     */
    public function searchConversations(int $userId, string $query, int $limit = 20): array
    {
        return $this->db->query(
            "SELECT 
                c.id,
                CASE 
                    WHEN c.user_1_id = ? THEN c.user_2_id 
                    ELSE c.user_1_id 
                END AS other_user_id,
                CONCAT(u.first_name, ' ', u.last_name) AS other_user_name,
                c.last_message_at
            FROM conversations c
            JOIN users u ON (
                (c.user_1_id = ? AND u.id = c.user_2_id) OR 
                (c.user_2_id = ? AND u.id = c.user_1_id)
            )
            WHERE (c.user_1_id = ? OR c.user_2_id = ?)
            AND (CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR u.email LIKE ?)
            AND c.is_active = TRUE
            ORDER BY c.last_message_at DESC
            LIMIT ?",
            [$userId, $userId, $userId, $userId, $userId, "%{$query}%", "%{$query}%", $limit]
        );
    }

    /**
     * Delete a conversation
     */
    public function deleteConversation(int $conversationId): void
    {
        $this->db->query(
            "UPDATE conversations SET is_active = FALSE, deleted_at = NOW() WHERE id = ?",
            [$conversationId]
        );
    }
}
