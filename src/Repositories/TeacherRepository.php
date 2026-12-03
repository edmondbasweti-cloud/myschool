<?php

declare(strict_types=1);

namespace E2060\Repositories;

use E2060\Core\Database;
use E2060\Core\TenantManager;

class TeacherRepository
{
    public function __construct(private Database $db, private TenantManager $tenantManager)
    {
    }

    /**
     * Get all active teachers
     */
    public function all(bool $activeOnly = true): array
    {
        $query = 'SELECT t.*, u.email, u.first_name, u.last_name FROM teachers t 
                  INNER JOIN users u ON t.user_id = u.id
                  WHERE t.tenant_id=? AND u.tenant_id=t.tenant_id
                    AND t.deleted_at IS NULL AND u.deleted_at IS NULL';
        $params = [$this->tenantManager->tenantId()];
        
        if ($activeOnly) {
            $query .= ' AND t.is_active = TRUE';
        }
        
        $query .= ' ORDER BY u.first_name, u.last_name';
        
        return $this->db->query($query, $params);
    }

    /**
     * Get teacher by ID
     */
    public function find(int $id): ?array
    {
        return $this->db->queryOne(
            'SELECT t.*, u.email, u.first_name, u.last_name FROM teachers t 
             INNER JOIN users u ON t.user_id = u.id AND u.tenant_id=t.tenant_id
             WHERE t.id = ? AND t.tenant_id=?',
            [$id, $this->tenantManager->tenantId()]
        );
    }

    /**
     * Get teacher by user ID
     */
    public function findByUserId(int $userId): ?array
    {
        return $this->db->queryOne(
            'SELECT t.*, u.email, u.first_name, u.last_name FROM teachers t 
             INNER JOIN users u ON t.user_id = u.id AND u.tenant_id=t.tenant_id
             WHERE t.user_id = ? AND t.tenant_id=?',
            [$userId, $this->tenantManager->tenantId()]
        );
    }

    /**
     * Get teacher by employee number
     */
    public function findByEmployeeNumber(string $employeeNumber): ?array
    {
        return $this->db->queryOne(
            'SELECT t.*, u.email, u.first_name, u.last_name FROM teachers t 
             INNER JOIN users u ON t.user_id = u.id AND u.tenant_id=t.tenant_id
             WHERE t.employee_number = ? AND t.tenant_id=?',
            [$employeeNumber, $this->tenantManager->tenantId()]
        );
    }

    /**
     * Create new teacher
     */
    public function create(array $data): int
    {
        $tenantId = $this->tenantManager->tenantId();
        $userId = (int)($data['user_id'] ?? 0);
        if ($userId < 1 || !$this->db->queryOne(
            'SELECT id FROM users WHERE id=? AND tenant_id=? AND deleted_at IS NULL',
            [$userId, $tenantId]
        )) {
            throw new \InvalidArgumentException('Choose a valid user from this school.');
        }

        $this->db->query(
            'INSERT INTO teachers (tenant_id, user_id, employee_number, qualification, specialization,
             date_of_joining, department, department_id, photo_path, office_number, phone_number, experience_years, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $tenantId,
                $userId,
                $data['employee_number'] ?? null,
                $data['qualification'] ?? null,
                $data['specialization'] ?? null,
                $data['date_of_joining'] ?? null,
                $data['department'] ?? null,
                $data['department_id'] ?? null,
                $data['photo_path'] ?? null,
                $data['office_number'] ?? null,
                $data['phone_number'] ?? null,
                $data['experience_years'] ?? 0,
                $data['is_active'] ?? true,
            ]
        );

        return (int)$this->db->getConnection()->lastInsertId();
    }

    /**
     * Update teacher
     */
    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = [];

        foreach ($data as $key => $value) {
            if (in_array($key, ['employee_number', 'qualification', 'specialization', 'date_of_joining', 
                                'department', 'department_id', 'photo_path', 'office_number', 'phone_number', 'experience_years', 'is_active'], true)) {
                $fields[] = "{$key} = ?";
                $params[] = $value;
            }
        }

        $params[] = $id;
        $params[] = $this->tenantManager->tenantId();

        if (empty($fields)) {
            return false;
        }

        return $this->db->query(
            'UPDATE teachers SET ' . implode(', ', $fields) . ', updated_at = NOW() WHERE id = ? AND tenant_id = ?',
            $params
        ) !== false;
    }

    /** Assign or clear a teacher's class-teacher (homeroom) stream. */
    public function assignAsClassTeacher(int $teacherId, ?int $streamId, bool $allowReassign = false): void
    {
        $teacher = $this->find($teacherId);
        if (!$teacher || empty($teacher['is_active'])) {
            throw new \InvalidArgumentException('Choose an active teacher.');
        }
        $userId = (int)$teacher['user_id'];
        $oldStreamId = (int)($teacher['form_teacher_stream_id'] ?? 0);

        $this->db->beginTransaction();
        try {
            if (!$streamId) {
                if ($oldStreamId) {
                    $this->db->execute('UPDATE streams SET form_teacher_id=NULL WHERE id=? AND form_teacher_id=? AND tenant_id=?', [$oldStreamId, $userId, $this->tenantManager->tenantId()]);
                }
                $this->db->execute('UPDATE teachers SET form_teacher_stream_id=NULL, is_form_teacher=0, updated_at=NOW() WHERE id=? AND tenant_id=?', [$teacherId, $this->tenantManager->tenantId()]);
                $this->db->commit();
                return;
            }

            $stream = $this->db->queryOne(
                'SELECT id, form_teacher_id FROM streams WHERE id=? AND tenant_id=? AND is_active=1',
                [$streamId, $this->tenantManager->tenantId()]
            );
            if (!$stream) throw new \InvalidArgumentException('Choose an active stream.');
            $currentUserId = (int)($stream['form_teacher_id'] ?? 0);
            if ($currentUserId && $currentUserId !== $userId && !$allowReassign) {
                throw new \RuntimeException('This stream already has a class teacher. Select the transfer option to reassign it.');
            }

            if ($currentUserId && $currentUserId !== $userId) {
                $this->db->execute(
                    'UPDATE teachers SET form_teacher_stream_id=NULL, is_form_teacher=0, updated_at=NOW() WHERE user_id=? AND tenant_id=?',
                    [$currentUserId, $this->tenantManager->tenantId()]
                );
            }
            if ($oldStreamId && $oldStreamId !== $streamId) {
                $this->db->execute('UPDATE streams SET form_teacher_id=NULL WHERE id=? AND form_teacher_id=? AND tenant_id=?', [$oldStreamId, $userId, $this->tenantManager->tenantId()]);
            }

            $this->db->execute('UPDATE streams SET form_teacher_id=? WHERE id=? AND tenant_id=?', [$userId, $streamId, $this->tenantManager->tenantId()]);
            $this->db->execute('UPDATE teachers SET form_teacher_stream_id=?, is_form_teacher=1, updated_at=NOW() WHERE id=? AND tenant_id=?', [$streamId, $teacherId, $this->tenantManager->tenantId()]);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Get subjects taught by teacher
     */
    public function getSubjectsTaught(int $teacherId, string $academicYear): array
    {
        return $this->db->query(
            'SELECT DISTINCT s.* FROM subjects s
             INNER JOIN subject_teachers st ON s.id = st.subject_id
             WHERE st.teacher_id = ? AND st.academic_year = ? AND s.tenant_id=?
               AND EXISTS (SELECT 1 FROM teachers t WHERE t.id=st.teacher_id AND t.tenant_id=?)
             ORDER BY s.name',
            [$teacherId, $academicYear, $this->tenantManager->tenantId(), $this->tenantManager->tenantId()]
        );
    }

    /**
     * Get classes assigned to teacher
     */
    public function getClasses(int $teacherId, string $academicYear): array
    {
        return $this->db->query(
            'SELECT c.*, s.name as subject_name, g.name as grade_name, st.name as stream_name
             FROM classes c
             INNER JOIN subjects s ON c.subject_id = s.id AND s.tenant_id=c.tenant_id
             INNER JOIN grades g ON c.grade_id = g.id AND g.tenant_id=c.tenant_id
             INNER JOIN streams st ON c.stream_id = st.id AND st.tenant_id=c.tenant_id AND st.tenant_id=c.tenant_id
             WHERE c.teacher_id = ? AND c.academic_year = ? AND c.tenant_id=?
             ORDER BY g.level, st.name, s.name',
            [$teacherId, $academicYear, $this->tenantManager->tenantId()]
        );
    }

    /**
     * Get form teacher details (if applicable)
     */
    public function getFormTeacherStream(int $teacherId): ?array
    {
        return $this->db->queryOne(
            'SELECT s.*, g.name as grade_name FROM streams s
             INNER JOIN grades g ON s.grade_id = g.id AND g.tenant_id=s.tenant_id
             INNER JOIN teachers t ON s.id = t.form_teacher_stream_id AND t.tenant_id=s.tenant_id AND t.tenant_id=s.tenant_id
             WHERE t.id = ? AND t.tenant_id=?',
            [$teacherId, $this->tenantManager->tenantId()]
        );
    }

    /**
     * Get teachers by department
     */
    public function getByDepartment(string $department): array
    {
        return $this->db->query(
            'SELECT t.*, u.email, u.first_name, u.last_name FROM teachers t
             INNER JOIN users u ON t.user_id = u.id
             WHERE t.department = ? AND t.tenant_id=? AND u.tenant_id=t.tenant_id AND t.is_active = TRUE
             ORDER BY u.first_name, u.last_name',
            [$department, $this->tenantManager->tenantId()]
        );
    }

    /**
     * Search teachers
     */
    public function search(string $query): array
    {
        return $this->db->query(
            'SELECT t.*, u.email, u.first_name, u.last_name FROM teachers t
             INNER JOIN users u ON t.user_id = u.id
             WHERE (u.first_name LIKE ? OR u.last_name LIKE ? OR t.employee_number LIKE ?) 
             AND t.is_active = TRUE AND t.tenant_id=? AND u.tenant_id=t.tenant_id
             ORDER BY u.first_name, u.last_name',
            ["%{$query}%", "%{$query}%", "%{$query}%", $this->tenantManager->tenantId()]
        );
    }

    /**
     * Delete teacher (soft delete)
     */
    public function delete(int $id): bool
    {
        $tenantId = $this->tenantManager->tenantId();
        $teacher = $this->db->queryOne('SELECT user_id FROM teachers WHERE id=? AND tenant_id=? AND deleted_at IS NULL', [$id, $tenantId]);
        if (!$teacher) return false;

        $this->db->beginTransaction();
        try {
            $this->db->execute('UPDATE streams SET form_teacher_id=NULL WHERE form_teacher_id=? AND tenant_id=?', [(int)$teacher['user_id'], $tenantId]);
            $this->db->execute('UPDATE teachers SET is_active=0, is_form_teacher=0, form_teacher_stream_id=NULL, deleted_at=NOW(), updated_at=NOW() WHERE id=? AND tenant_id=?', [$id, $tenantId]);
            $this->db->execute('UPDATE users SET is_active=0, deleted_at=NOW(), updated_at=NOW() WHERE id=? AND tenant_id=?', [(int)$teacher['user_id'], $tenantId]);
            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollback();
            throw $e;
        }
    }
}
