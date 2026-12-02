<?php

declare(strict_types=1);

namespace E2060\Repositories;

use E2060\Core\Database;
use PDO;

class SubjectRepository
{
    public function __construct(private Database $db)
    {
    }

    /**
     * Get all active subjects
     */
    public function all(bool $activeOnly = true): array
    {
        $query = 'SELECT * FROM subjects';
        
        if ($activeOnly) {
            $query .= ' WHERE is_active = TRUE';
        }
        
        $query .= ' ORDER BY name';
        
        return $this->db->query($query);
    }

    /**
     * Get subject by ID
     */
    public function find(int $id): ?array
    {
        $result = $this->db->queryOne(
            'SELECT * FROM subjects WHERE id = ?',
            [$id]
        );
        
        return $result ?: null;
    }

    /**
     * Get subject by code
     */
    public function findByCode(string $code): ?array
    {
        $result = $this->db->queryOne(
            'SELECT * FROM subjects WHERE code = ?',
            [$code]
        );
        
        return $result ?: null;
    }

    /**
     * Create new subject
     */
    public function create(array $data): int
    {
        $this->db->query(
            'INSERT INTO subjects (code, name, description, category, department, credit_hours, is_compulsory, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['code'] ?? null,
                $data['name'] ?? null,
                $data['description'] ?? null,
                $data['category'] ?? null,
                $data['department'] ?? null,
                $data['credit_hours'] ?? 1,
                $data['is_compulsory'] ?? true,
                $data['is_active'] ?? true,
            ]
        );

        return (int)$this->db->getConnection()->lastInsertId();
    }

    /**
     * Update subject
     */
    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = [];

        foreach ($data as $key => $value) {
            if (in_array($key, ['name', 'code', 'description', 'category', 'department', 'credit_hours', 'is_compulsory', 'is_active'])) {
                $fields[] = "{$key} = ?";
                $params[] = $value;
            }
        }

        $params[] = $id;

        if (empty($fields)) {
            return false;
        }

        return $this->db->query(
            'UPDATE subjects SET ' . implode(', ', $fields) . ', updated_at = NOW() WHERE id = ?',
            $params
        ) !== false;
    }

    /** Remove a subject from active use while preserving linked class and assessment history. */
    public function delete(int $id): bool
    {
        return $this->db->execute(
            'UPDATE subjects SET is_active = FALSE, updated_at = NOW() WHERE id = ?',
            [$id]
        ) > 0;
    }

    /** Remove multiple subjects from active use while preserving linked history. */
    public function deleteMany(array $ids): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
        if ($ids === []) {
            return 0;
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        return $this->db->execute(
            "UPDATE subjects SET is_active = FALSE, updated_at = NOW()
             WHERE is_active = TRUE AND id IN ({$placeholders})",
            $ids
        );
    }

    /**
     * Get subjects by category
     */
    public function getByCategory(string $category): array
    {
        return $this->db->query(
            'SELECT * FROM subjects WHERE category = ? AND is_active = TRUE ORDER BY name',
            [$category]
        );
    }

    /**
     * Search subjects
     */
    public function search(string $query): array
    {
        return $this->db->query(
            'SELECT * FROM subjects WHERE name LIKE ? OR code LIKE ? AND is_active = TRUE ORDER BY name',
            ["%{$query}%", "%{$query}%"]
        );
    }
}
