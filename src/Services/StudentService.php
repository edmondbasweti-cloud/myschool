<?php

declare(strict_types=1);

namespace E2060\Services;

use E2060\Security\TemporaryPasswordGenerator;
use E2060\Repositories\StudentRepository;
use E2060\Core\Database;
use E2060\Core\TenantManager;
use Exception;
use Throwable;

/**
 * Student Service
 * 
 * Business logic for student management.
 */
class StudentService
{
    private StudentRepository $studentRepository;
    private Database $db;
    private FinanceService $finance;
    private TenantManager $tenantManager;

    public function __construct(
        StudentRepository $studentRepository,
        Database $db,
        FinanceService $finance,
        TenantManager $tenantManager
    )
    {
        $this->studentRepository = $studentRepository;
        $this->db = $db;
        $this->finance = $finance;
        $this->tenantManager = $tenantManager;
    }

    /**
     * Get student details
     */
    public function getStudent(int $studentId): ?array
    {
        return $this->studentRepository->findById($studentId);
    }

    /**
     * Get all students with pagination
     */
    public function getAllStudents(int $page = 1, int $perPage = 20): array
    {
        $students = $this->studentRepository->getAll($page, $perPage);
        $total = $this->studentRepository->count();
        $totalPages = ceil($total / $perPage);

        return [
            'data' => $students,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
            'hasNextPage' => $page < $totalPages,
            'hasPreviousPage' => $page > 1,
        ];
    }

    /**
     * Search students
     */
    public function searchStudents(string $query, int $page = 1, int $perPage = 20): array
    {
        $students = $this->studentRepository->search($query, $page, $perPage);
        $total = $this->studentRepository->searchCount($query);
        $totalPages = ceil($total / $perPage);

        return [
            'data' => $students,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
            'query' => $query,
        ];
    }

    public function searchStudentsInStream(string $query, int $streamId, int $page = 1, int $perPage = 20): array
    {
        $students = $this->studentRepository->searchInStream($query, $streamId, $page, $perPage);
        $total = $this->studentRepository->searchCountInStream($query, $streamId);
        $totalPages = (int)ceil($total / $perPage);
        return [
            'data'=>$students,'total'=>$total,'page'=>$page,'perPage'=>$perPage,
            'totalPages'=>$totalPages,'hasNextPage'=>$page<$totalPages,'hasPreviousPage'=>$page>1,
        ];
    }

    public function filterStudentDirectory(array $filters, int $page = 1, int $perPage = 20): array
    {
        $page = max(1, $page);
        $total = $this->studentRepository->countFiltered($filters);
        $totalPages = (int)ceil($total / $perPage);
        return [
            'data' => $this->studentRepository->getFiltered($filters, $page, $perPage),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
            'hasNextPage' => $page < $totalPages,
            'hasPreviousPage' => $page > 1,
        ];
    }

    /**
     * Get students by grade
     */
    public function getStudentsByGrade(int $gradeId, int $page = 1, int $perPage = 20): array
    {
        $students = $this->studentRepository->getByGrade($gradeId, $page, $perPage);
        $total = $this->studentRepository->countByGrade($gradeId);
        $totalPages = ceil($total / $perPage);

        return [
            'data' => $students,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
            'gradeId' => $gradeId,
        ];
    }

    /**
     * Get students by stream
     */
    public function getStudentsByStream(int $streamId, int $page = 1, int $perPage = 20): array
    {
        $students = $this->studentRepository->getByStream($streamId, $page, $perPage);
        $total = $this->studentRepository->countByStream($streamId);
        $totalPages = ceil($total / $perPage);

        return [
            'data' => $students,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
            'streamId' => $streamId,
        ];
    }

    /**
     * Create a new student
     *
     * @return array{student_id: int, temporary_password: string}
     */
    public function createStudent(array $data, int $userId): array
    {
        // Validate required fields
        $required = ['admission_number', 'first_name', 'last_name', 'grade_id', 'stream_id', 'admission_date'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new Exception("Field '{$field}' is required");
            }
        }

        // Check if admission number already exists
        if ($this->studentRepository->findByAdmissionNumber($data['admission_number'])) {
            throw new Exception("Admission number '{$data['admission_number']}' already exists");
        }

        // Add user ID
        $data['created_by'] = $userId;

        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }
        try {
            $studentId = $this->studentRepository->create($data);

            $tenantId = $this->tenantManager->tenantId();
            $studentRole = $this->db->queryOne(
                "SELECT id FROM roles WHERE LOWER(TRIM(name))='student' AND tenant_id=? LIMIT 1",
                [$tenantId]
            );
            if (!$studentRole) {
                throw new Exception('The Student role is missing; the student portal account could not be created.');
            }
            $studentEmail = sprintf('student-%d@students.e2060.local', $studentId);
            $studentIsActive = ($data['status'] ?? 'Active') === 'Active' && (bool)($data['is_active'] ?? true);
            $temporaryPassword = TemporaryPasswordGenerator::generate();
            $this->db->execute(
                'INSERT INTO users (tenant_id,email,password_hash,first_name,last_name,role_id,is_active,must_change_password,created_at)
                 VALUES (?,?,?,?,?,?,?,1,NOW())',
                [
                    $tenantId,
                    $studentEmail,
                    password_hash($temporaryPassword, PASSWORD_ARGON2ID),
                    $data['first_name'],
                    $data['last_name'],
                    (int)$studentRole['id'],
                    $studentIsActive ? 1 : 0,
                ]
            );
            $portalUserId = (int)$this->db->lastInsertId();
            $linked = $this->db->execute(
                'UPDATE students SET portal_user_id=? WHERE id=? AND tenant_id=? AND portal_user_id IS NULL',
                [$portalUserId, $studentId, $tenantId]
            );
            if ($linked !== 1) {
                throw new Exception('The student portal account could not be linked to the new student record.');
            }

            $this->db->execute(
                "INSERT INTO finance_student_category_assignments (student_id, category_id, assigned_by)
                 SELECT ?, id, ? FROM finance_student_categories WHERE name='General'",
                [$studentId, $userId]
            );
            $this->finance->applyCurrentFeesToNewStudent($studentId, $userId);
            if ($ownsTransaction) {
                $this->db->commit();
            }
            return ['student_id' => $studentId, 'temporary_password' => $temporaryPassword];
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollback();
            }
            throw new Exception("Failed to create student: " . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Update student
     */
    public function updateStudent(int $studentId, array $data, int $userId): void
    {
        // Check student exists
        $student = $this->getStudent($studentId);
        if (!$student) {
            throw new Exception("Student not found");
        }

        // If updating admission number, check uniqueness
        if (isset($data['admission_number']) && $data['admission_number'] !== $student['admission_number']) {
            if ($this->studentRepository->findByAdmissionNumber($data['admission_number'])) {
                throw new Exception("Admission number '{$data['admission_number']}' already exists");
            }
        }

        $data['updated_by'] = $userId;

        try {
            $this->studentRepository->update($studentId, $data);
        } catch (Exception $e) {
            throw new Exception("Failed to update student: " . $e->getMessage());
        }
    }

    /**
     * Delete student (soft delete)
     */
    public function deleteStudent(int $studentId): void
    {
        $student = $this->getStudent($studentId);
        if (!$student) {
            throw new Exception("Student not found");
        }

        try {
            $this->studentRepository->delete($studentId);
        } catch (Exception $e) {
            throw new Exception("Failed to delete student: " . $e->getMessage());
        }
    }

    /**
     * Get student summary stats
     */
    public function getStudentStats(): array
    {
        $totalStudents = $this->studentRepository->count();
        $activeStudents = $this->studentRepository->getActiveCount();

        return [
            'total' => $totalStudents,
            'active' => $activeStudents,
            'inactive' => $totalStudents - $activeStudents,
        ];
    }

    /**
     * Get grades and streams for selection
     */
    public function getGradesAndStreams(): array
    {
        $tenantId = $this->tenantManager->tenantId();
        $grades = $this->db->query(
            "SELECT id, name, level FROM grades WHERE tenant_id=? AND is_active = TRUE ORDER BY level ASC",
            [$tenantId]
        );
        
        $streams = [];
        foreach ($grades as $grade) {
            $gradeStreams = $this->db->query(
                "SELECT id, name, class_code FROM streams WHERE grade_id = ? AND tenant_id=? AND is_active = TRUE ORDER BY name ASC",
                [$grade['id'], $tenantId]
            );
            $streams[$grade['id']] = $gradeStreams;
        }

        return [
            'grades' => $grades,
            'streams' => $streams,
        ];
    }

    /**
     * Generate next admission number
     */
    public function generateAdmissionNumber(): string
    {
        $year = date('Y');
        $result = $this->db->queryOne(
            "SELECT COUNT(*) as count FROM students WHERE YEAR(created_at) = ? AND tenant_id=?",
            [$year, $this->tenantManager->tenantId()]
        );
        $count = ($result['count'] ?? 0) + 1;
        return "{$year}/" . str_pad((string)$count, 5, '0', STR_PAD_LEFT);
    }
}
