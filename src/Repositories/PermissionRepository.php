<?php

declare(strict_types=1);

namespace E2060\Repositories;

use E2060\Core\Database;

/**
 * Permission Repository
 * 
 * Handles database operations for permissions and roles.
 */
class PermissionRepository
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Get all permissions for a role
     */
    public function getPermissionsForRole(int $roleId): array
    {
        $sql = "
            SELECT p.*
            FROM permissions p
            INNER JOIN role_permissions rp ON p.id = rp.permission_id
            WHERE rp.role_id = ?
        ";
        
        return $this->db->query($sql, [$roleId]);
    }

    public function getRoleName(int $roleId): ?string
    {
        $rows = $this->db->query('SELECT name FROM roles WHERE id = ? LIMIT 1', [$roleId]);
        return $rows[0]['name'] ?? null;
    }

    public function isClassTeacher(int $userId): bool
    {
        return (bool)$this->db->queryOne(
            'SELECT id FROM streams WHERE form_teacher_id=? AND is_active=1 LIMIT 1',
            [$userId]
        );
    }

    /**
     * Get all permissions
     */
    public function getAllPermissions(): array
    {
        $sql = "SELECT * FROM permissions ORDER BY category, name";
        return $this->db->query($sql);
    }

    /**
     * Get all roles
     */
    public function getAllRoles(): array
    {
        $sql = "SELECT * FROM roles ORDER BY name";
        return $this->db->query($sql);
    }

    /**
     * Assign permission to role
     */
    public function assignPermissionToRole(int $roleId, int $permissionId): void
    {
        $sql = "INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)";
        $this->db->execute($sql, [$roleId, $permissionId]);
    }

    /**
     * Remove permission from role
     */
    public function removePermissionFromRole(int $roleId, int $permissionId): void
    {
        $sql = "DELETE FROM role_permissions WHERE role_id = ? AND permission_id = ?";
        $this->db->execute($sql, [$roleId, $permissionId]);
    }
}
