<?php

declare(strict_types=1);

namespace E2060\Repositories;

use E2060\Core\Database;
use E2060\Core\TenantManager;

/**
 * User Repository
 * 
 * Handles all database operations for users.
 */
class UserRepository
{
    private Database $db;

    public function __construct(Database $db, private TenantManager $tenantManager)
    {
        $this->db = $db;
    }

    /**
     * Find user by ID
     */
    public function findById(int $id): ?array
    {
        $sql = "
            SELECT u.*, r.name as role_name,
                   EXISTS(SELECT 1 FROM streams st WHERE st.form_teacher_id=u.id AND st.is_active=1) AS is_class_teacher
            FROM users u
            LEFT JOIN roles r ON u.role_id = r.id
            WHERE u.id = ? AND u.tenant_id = ? AND r.tenant_id = u.tenant_id
              AND u.is_active = 1 AND u.deleted_at IS NULL
        ";
        
        return $this->db->queryOne($sql, [$id, $this->tenantManager->tenantId()]);
    }

    /**
     * Find user by email
     */
    public function findByEmail(string $email): ?array
    {
        $sql = "
            SELECT u.*, r.name as role_name
            FROM users u
            LEFT JOIN roles r ON u.role_id = r.id
            WHERE u.email = ? AND u.tenant_id = ? AND r.tenant_id = u.tenant_id
              AND u.deleted_at IS NULL
        ";
        
        return $this->db->queryOne($sql, [$email, $this->tenantManager->tenantId()]);
    }

    /**
     * Find an active student account by its linked admission number.
     */
    public function findByAdmissionNumber(string $admissionNumber): ?array
    {
        return $this->db->queryOne(
            "SELECT u.*,r.name AS role_name
             FROM users u
             JOIN roles r ON r.id=u.role_id
             JOIN students s ON s.portal_user_id=u.id
             WHERE s.admission_number=? AND s.tenant_id=? AND u.tenant_id=s.tenant_id
               AND r.tenant_id=u.tenant_id AND s.status='Active' AND s.is_active=1
               AND s.deleted_at IS NULL AND u.is_active=1 AND u.deleted_at IS NULL
               AND LOWER(r.name)='student'
             LIMIT 1",
            [$admissionNumber, $this->tenantManager->tenantId()]
        );
    }

    /**
     * Create a new user
     */
    public function create(array $data): int
    {
        $sql = "
            INSERT INTO users (
                tenant_id, email, password_hash, first_name, last_name,
                role_id, is_active, include_in_payroll, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ";
        
        $this->db->execute($sql, [
            $this->tenantManager->tenantId(),
            $data['email'],
            $data['password_hash'],
            $data['first_name'],
            $data['last_name'],
            $data['role_id'],
            $data['is_active'] ?? true,
            $data['include_in_payroll'] ?? 1,
        ]);
        
        return (int)$this->db->lastInsertId();
    }

    /**
     * Update user password
     */
    public function updatePassword(int $userId, string $passwordHash): void
    {
        $sql = "UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ? AND tenant_id = ?";
        $this->db->execute($sql, [$passwordHash, $userId, $this->tenantManager->tenantId()]);
    }

    /**
     * Update last login timestamp
     */
    public function updateLastLogin(int $userId, string $ipAddress): void
    {
        $sql = "
            UPDATE users 
            SET last_login_at = NOW(), last_login_ip = ?, updated_at = NOW()
            WHERE id = ? AND tenant_id = ?
        ";
        $this->db->execute($sql, [$ipAddress, $userId, $this->tenantManager->tenantId()]);
    }

    /**
     * Get all users with pagination
     */
    public function getAll(int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        
        $sql = "
            SELECT u.*, r.name as role_name
            FROM users u
            LEFT JOIN roles r ON u.role_id = r.id
            WHERE u.tenant_id = ? AND r.tenant_id = u.tenant_id AND u.deleted_at IS NULL
            ORDER BY u.created_at DESC
            LIMIT ? OFFSET ?
        ";
        
        return $this->db->query($sql, [$this->tenantManager->tenantId(), $perPage, $offset]);
    }

    /**
     * Count total users
     */
    public function count(): int
    {
        $sql = "SELECT COUNT(*) as total FROM users WHERE deleted_at IS NULL AND tenant_id = ?";
        $result = $this->db->queryOne($sql, [$this->tenantManager->tenantId()]);
        return (int)($result['total'] ?? 0);
    }

    /**
     * Soft delete a user
     */
    public function delete(int $userId): void
    {
        $sql = "UPDATE users SET deleted_at = NOW() WHERE id = ? AND tenant_id = ?";
        $this->db->execute($sql, [$userId, $this->tenantManager->tenantId()]);
    }
}
