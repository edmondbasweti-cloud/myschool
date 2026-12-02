<?php

declare(strict_types=1);

namespace E2060\Repositories;

use E2060\Core\Database;

class DepartmentRepository
{
    public function __construct(private Database $db) {}

    public function all(bool $activeOnly = false): array
    {
        return $this->db->query(
            'SELECT d.*, COUNT(t.id) AS teacher_count
             FROM departments d LEFT JOIN teachers t ON t.department_id=d.id AND t.deleted_at IS NULL
             ' . ($activeOnly ? 'WHERE d.is_active=1' : '') . '
             GROUP BY d.id ORDER BY d.name'
        );
    }

    public function find(int $id): ?array
    {
        return $this->db->queryOne('SELECT * FROM departments WHERE id=?', [$id]);
    }

    public function teachers(int $departmentId): array
    {
        return $this->db->query(
            'SELECT t.employee_number, t.specialization, t.phone_number, t.experience_years,
                    t.date_of_joining, t.is_active, u.first_name, u.last_name, u.email
             FROM teachers t JOIN users u ON u.id=t.user_id
             WHERE t.department_id=? AND t.deleted_at IS NULL AND u.deleted_at IS NULL
             ORDER BY u.first_name, u.last_name',
            [$departmentId]
        );
    }

    public function create(string $name, ?string $description): int
    {
        $this->db->query('INSERT INTO departments (name, description) VALUES (?, ?)', [$name, $description]);
        return (int)$this->db->getConnection()->lastInsertId();
    }

    public function update(int $id, string $name, ?string $description, bool $active): bool
    {
        $department = $this->find($id);
        if (!$department) return false;
        $this->db->query('UPDATE departments SET name=?, description=?, is_active=? WHERE id=?', [$name, $description, $active ? 1 : 0, $id]);
        $this->db->query('UPDATE teachers SET department=? WHERE department_id=?', [$name, $id]);
        return true;
    }

    public function delete(int $id): void
    {
        $count = $this->db->queryOne('SELECT COUNT(*) AS total FROM teachers WHERE department_id=? AND deleted_at IS NULL', [$id]);
        if ((int)($count['total'] ?? 0) > 0) {
            throw new \RuntimeException('Move the assigned teachers to another department before deleting this one.');
        }
        $this->db->query('DELETE FROM departments WHERE id=?', [$id]);
    }
}
