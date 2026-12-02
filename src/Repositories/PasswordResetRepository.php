<?php

declare(strict_types=1);

namespace E2060\Repositories;

use E2060\Core\Database;
use Throwable;

class PasswordResetRepository
{
    public function __construct(private Database $db)
    {
    }

    public function wasRecentlyRequested(int $userId): bool
    {
        return $this->db->queryOne(
            'SELECT user_id FROM password_reset_tokens WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)',
            [$userId]
        ) !== null;
    }

    public function storeToken(int $userId, string $tokenHash): void
    {
        $this->db->execute(
            'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at, created_at)
             VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 60 MINUTE), NOW())
             ON DUPLICATE KEY UPDATE token_hash = VALUES(token_hash), expires_at = VALUES(expires_at), created_at = NOW()',
            [$userId, $tokenHash]
        );
    }

    public function deleteToken(int $userId, string $tokenHash): void
    {
        $this->db->execute(
            'DELETE FROM password_reset_tokens WHERE user_id = ? AND token_hash = ?',
            [$userId, $tokenHash]
        );
    }

    public function hasValidToken(string $tokenHash): bool
    {
        return $this->db->queryOne(
            'SELECT pr.user_id
             FROM password_reset_tokens pr
             INNER JOIN users u ON u.id = pr.user_id
             WHERE pr.token_hash = ? AND pr.expires_at > NOW()
               AND u.is_active = 1 AND u.deleted_at IS NULL
             LIMIT 1',
            [$tokenHash]
        ) !== null;
    }

    public function consumeToken(string $tokenHash, string $passwordHash): bool
    {
        $this->db->beginTransaction();

        try {
            $reset = $this->db->queryOne(
                'SELECT pr.user_id
                 FROM password_reset_tokens pr
                 INNER JOIN users u ON u.id = pr.user_id
                 WHERE pr.token_hash = ? AND pr.expires_at > NOW()
                   AND u.is_active = 1 AND u.deleted_at IS NULL
                 LIMIT 1 FOR UPDATE',
                [$tokenHash]
            );

            if ($reset === null) {
                $this->db->commit();
                return false;
            }

            $userId = (int)$reset['user_id'];
            $updated = $this->db->execute(
                'UPDATE users SET password_hash = ?, must_change_password = 0, updated_at = NOW()
                 WHERE id = ? AND is_active = 1 AND deleted_at IS NULL',
                [$passwordHash, $userId]
            );

            if ($updated !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->db->execute('DELETE FROM password_reset_tokens WHERE user_id = ?', [$userId]);
            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }
}
