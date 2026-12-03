<?php

declare(strict_types=1);

namespace E2060\Repositories;

use E2060\Core\Database;
use E2060\Core\TenantManager;

class DepartmentRepository
{
    public function __construct(private Database $db, private TenantManager $tenantManager) {}

    public function all(bool $activeOnly = false): array
    {
        return $this->db->query(
            'SELECT d.*, COUNT(t.id) AS teacher_count
             FROM departments d LEFT JOIN teachers t
               ON t.department_id=d.id AND t.tenant_id=d.tenant_id AND t.deleted_at IS NULL
             WHERE d.tenant_id=? ' . ($activeOnly ? 'AND d.is_active=1' : '') . '
             GROUP BY d.id ORDER BY d.name',
            [$this->tenantManager->tenantId()]
        );
    }

    public function find(int $id): ?array
    {
        return $this->db->queryOne(
            'SELECT * FROM departments WHERE id=? AND tenant_id=?',
            [$id, $this->tenantManager->tenantId()]
        );
    }

    public function teachers(int $departmentId): array
    {
        return $this->db->query(
            'SELECT t.employee_number, t.specialization, t.phone_number, t.experience_years,
                    t.date_of_joining, t.is_active, u.first_name, u.last_name, u.email
             FROM teachers t JOIN users u ON u.id=t.user_id
             WHERE t.department_id=? AND t.tenant_id=? AND u.tenant_id=t.tenant_id
               AND t.deleted_at IS NULL AND u.deleted_at IS NULL
             ORDER BY u.first_name, u.last_name',
            [$departmentId, $this->tenantManager->tenantId()]
        );
    }

    public function create(string $name, ?string $description): int
    {
        $this->db->query(
            'INSERT INTO departments (tenant_id, name, description) VALUES (?, ?, ?)',
            [$this->tenantManager->tenantId(), $name, $description]
        );
        return (int)$this->db->getConnection()->lastInsertId();
    }

    public function update(int $id, string $name, ?string $description, bool $active): bool
    {
        $department = $this->find($id);
        if (!$department) return false;
        $tenantId = $this->tenantManager->tenantId();
        $this->db->query(
            'UPDATE departments SET name=?, description=?, is_active=? WHERE id=? AND tenant_id=?',
            [$name, $description, $active ? 1 : 0, $id, $tenantId]
        );
        $this->db->query(
            'UPDATE teachers SET department=? WHERE department_id=? AND tenant_id=?',
            [$name, $id, $tenantId]
        );
        return true;
    }

    public function delete(int $id): void
    {
        $tenantId = $this->tenantManager->tenantId();
        $count = $this->db->queryOne(
            'SELECT COUNT(*) AS total FROM teachers WHERE department_id=? AND tenant_id=? AND deleted_at IS NULL',
            [$id, $tenantId]
        );
        if ((int)($count['total'] ?? 0) > 0) {
            throw new \RuntimeException('Move the assigned teachers to another department before deleting this one.');
        }
        $this->db->query('DELETE FROM departments WHERE id=? AND tenant_id=?', [$id, $tenantId]);
    }
}
