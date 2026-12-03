<?php

declare(strict_types=1);

namespace E2060\Repositories;

use E2060\Core\Database;
use E2060\Core\TenantManager;

/**
 * Audit Log Repository
 * 
 * Handles logging of all important system events.
 */
class AuditLogRepository
{
    private Database $db;

    public function __construct(Database $db, private TenantManager $tenantManager)
    {
        $this->db = $db;
    }

    /**
     * Log an audit event
     */
    public function log(
        int $userId,
        string $action,
        string $description,
        array $metadata = []
    ): void {
        $sql = "
            INSERT INTO audit_logs (
                tenant_id, user_id, action, description, metadata,
                ip_address, user_agent, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ";
        
        $this->db->execute($sql, [
            $this->currentTenantId(),
            $userId,
            $action,
            $description,
            json_encode($metadata),
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        ]);
    }

    /**
     * Log an event without user (e.g., failed login)
     */
    public function logAnonymous(
        string $action,
        string $description,
        array $metadata = []
    ): void {
        $sql = "
            INSERT INTO audit_logs (
                tenant_id, user_id, action, description, metadata,
                ip_address, user_agent, created_at
            ) VALUES (?, NULL, ?, ?, ?, ?, ?, NOW())
        ";
        
        $this->db->execute($sql, [
            $this->currentTenantId(),
            $action,
            $description,
            json_encode($metadata),
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        ]);
    }

    /**
     * Get audit logs with pagination
     */
    public function getAll(int $page = 1, int $perPage = 50, ?int $userId = null): array
    {
        $offset = ($page - 1) * $perPage;
        
        $sql = "
            SELECT al.*, u.email as user_email, u.first_name, u.last_name
            FROM audit_logs al
            LEFT JOIN users u ON al.user_id = u.id AND u.tenant_id=al.tenant_id
        ";
        
        $params = [$this->tenantManager->tenantId()];
        $sql .= ' WHERE al.tenant_id = ?';
        
        if ($userId !== null) {
            $sql .= " AND al.user_id = ?";
            $params[] = $userId;
        }
        
        $sql .= " ORDER BY al.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $perPage;
        $params[] = $offset;
        
        return $this->db->query($sql, $params);
    }

    /**
     * Count audit logs
     */
    public function count(?int $userId = null): int
    {
        $sql = "SELECT COUNT(*) as total FROM audit_logs WHERE tenant_id = ?";
        $params = [$this->tenantManager->tenantId()];
        
        if ($userId !== null) {
            $sql .= " AND user_id = ?";
            $params[] = $userId;
        }
        
        $result = $this->db->queryOne($sql, $params);
        return (int)($result['total'] ?? 0);
    }

    private function currentTenantId(): ?int
    {
        return $this->tenantManager->hasTenant() ? $this->tenantManager->tenantId() : null;
    }
}
