<?php

declare(strict_types=1);

namespace E2060\Repositories;

use E2060\Core\Database;
use E2060\Core\TenantManager;

/**
 * Student Repository
 * 
 * Handles all database operations for students.
 */
class StudentRepository
{
    private Database $db;

    public function __construct(Database $db, private TenantManager $tenantManager)
    {
        $this->db = $db;
    }

    /**
     * Find student by ID with all details
     */
    public function findById(int $id): ?array
    {
        $sql = "
            SELECT s.*, g.name as grade_name, st.name as stream_name
            FROM students s
            LEFT JOIN grades g ON s.grade_id = g.id AND g.tenant_id=s.tenant_id
            LEFT JOIN streams st ON s.stream_id = st.id AND st.tenant_id=s.tenant_id
            WHERE s.id = ? AND s.tenant_id = ? AND s.deleted_at IS NULL
        ";
        
        return $this->db->queryOne($sql, [$id, $this->tenantManager->tenantId()]);
    }

    /** Released assessment marks for a student's profile. */
    public function getAssessmentScores(int $studentId): array
    {
        return $this->db->query(
            "SELECT a.id AS assessment_id, a.title, a.academic_year, a.term, a.assessment_date,
                    at.name AS assessment_type, sub.code AS subject_code, sub.name AS subject_name,
                    sm.score, sm.percentage, sm.grade_code, sm.special_code,
                    COALESCE(NULLIF(a.max_score, 0), NULLIF(at.max_score, 0), 100) AS max_score
             FROM student_marks sm
             JOIN assessments a ON a.id=sm.assessment_id
             JOIN classes c ON c.id=a.class_id
             JOIN subjects sub ON sub.id=c.subject_id
             JOIN assessment_types at ON at.id=a.assessment_type_id
             LEFT JOIN assessment_submissions submission
               ON submission.assessment_id=a.id AND submission.class_id=c.id
             WHERE sm.student_id=? AND sm.tenant_id=? AND a.tenant_id=sm.tenant_id
               AND c.tenant_id=sm.tenant_id AND sub.tenant_id=sm.tenant_id
               AND at.tenant_id=sm.tenant_id AND sm.is_marked=1 AND a.status <> 'Cancelled'
               AND (submission.status IN ('Approved','Locked') OR a.is_locked=1)
               AND NOT EXISTS (
                   SELECT 1 FROM elearning_online_exams online_exam
                   WHERE online_exam.assessment_id=a.id
               )
             ORDER BY a.assessment_date DESC, a.id DESC, sub.name",
            [$studentId, $this->tenantManager->tenantId()]
        );
    }

    /** Submitted online exam scores for a student's profile. */
    public function getOnlineExamScores(int $studentId): array
    {
        return $this->db->query(
            "SELECT exam.id AS exam_id, exam.title, attempt.score_points,
                    attempt.max_points, attempt.percentage, attempt.submitted_at,
                    c.academic_year, subject.code AS subject_code, subject.name AS subject_name
             FROM elearning_online_attempts attempt
             JOIN elearning_online_exams exam ON exam.id=attempt.exam_id
             JOIN elearning_courses course ON course.id=exam.course_id
             JOIN classes c ON c.id=course.class_id
             JOIN students student ON student.id=attempt.student_id AND student.tenant_id=?
             JOIN subjects subject ON subject.id=c.subject_id
             WHERE attempt.student_id=? AND c.tenant_id=student.tenant_id
               AND subject.tenant_id=student.tenant_id AND attempt.status='Submitted'
             ORDER BY attempt.submitted_at DESC, attempt.id DESC",
            [$this->tenantManager->tenantId(), $studentId]
        );
    }

    /** Latest term with published assessment marks or saved report-card grades. */
    public function getLatestReportPeriod(int $studentId): ?array
    {
        return $this->db->queryOne(
            "SELECT academic_year, term
             FROM (
                 SELECT a.academic_year, a.term, a.assessment_date AS period_date
                 FROM student_marks sm
                 JOIN assessments a ON a.id=sm.assessment_id
                 LEFT JOIN assessment_submissions submission
                   ON submission.assessment_id=a.id AND submission.class_id=a.class_id
                 WHERE sm.student_id=? AND sm.tenant_id=? AND a.tenant_id=sm.tenant_id
                   AND sm.is_marked=1
                   AND (submission.status IN ('Approved','Locked') OR a.is_locked=1)
                   AND NOT EXISTS (
                       SELECT 1 FROM elearning_online_exams online_exam
                       WHERE online_exam.assessment_id=a.id
                   )
                 UNION ALL
                 SELECT academic_year, term, updated_at AS period_date
                 FROM term_grades
                 WHERE student_id=? AND tenant_id=?
             ) report_periods
             ORDER BY academic_year DESC, term DESC, period_date DESC
             LIMIT 1",
            [$studentId, $this->tenantManager->tenantId(), $studentId, $this->tenantManager->tenantId()]
        );
    }

    /**
     * Find student by admission number
     */
    public function findByAdmissionNumber(string $admissionNumber): ?array
    {
        $sql = "
            SELECT s.*, g.name as grade_name, st.name as stream_name
            FROM students s
            LEFT JOIN grades g ON s.grade_id = g.id AND g.tenant_id=s.tenant_id
            LEFT JOIN streams st ON s.stream_id = st.id AND st.tenant_id=s.tenant_id
            WHERE s.admission_number = ? AND s.tenant_id = ? AND s.deleted_at IS NULL
        ";
        
        return $this->db->queryOne($sql, [$admissionNumber, $this->tenantManager->tenantId()]);
    }

    /**
     * Create a new student
     */
    public function create(array $data): int
    {
        $sql = "
            INSERT INTO students (
                tenant_id, admission_number, first_name, middle_name, last_name,
                gender, date_of_birth, place_of_birth, nationality,
                national_id_number, grade_id, stream_id, admission_date, status,
                home_address, postal_code, city, county,
                father_name, father_phone, father_email,
                mother_name, mother_phone, mother_email,
                guardian_name, guardian_phone, guardian_email,
                guardian_relationship, guardian_address,
                blood_group, allergies, medical_conditions,
                emergency_contact_name, emergency_contact_phone,
                emergency_contact_relationship,
                photo_path, birth_certificate_path, other_documents_path,
                is_active, created_by, created_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, NOW()
            )
        ";
        
        $this->db->execute($sql, [
            $this->tenantManager->tenantId(),
            $data['admission_number'],
            $data['first_name'],
            $data['middle_name'] ?? null,
            $data['last_name'],
            $data['gender'] ?? null,
            $data['date_of_birth'] ?? null,
            $data['place_of_birth'] ?? null,
            $data['nationality'] ?? 'Kenyan',
            $data['national_id_number'] ?? null,
            $data['grade_id'],
            $data['stream_id'],
            $data['admission_date'],
            $data['status'] ?? 'Active',
            $data['home_address'] ?? null,
            $data['postal_code'] ?? null,
            $data['city'] ?? null,
            $data['county'] ?? null,
            $data['father_name'] ?? null,
            $data['father_phone'] ?? null,
            $data['father_email'] ?? null,
            $data['mother_name'] ?? null,
            $data['mother_phone'] ?? null,
            $data['mother_email'] ?? null,
            $data['guardian_name'] ?? null,
            $data['guardian_phone'] ?? null,
            $data['guardian_email'] ?? null,
            $data['guardian_relationship'] ?? null,
            $data['guardian_address'] ?? null,
            $data['blood_group'] ?? null,
            $data['allergies'] ?? null,
            $data['medical_conditions'] ?? null,
            $data['emergency_contact_name'] ?? null,
            $data['emergency_contact_phone'] ?? null,
            $data['emergency_contact_relationship'] ?? null,
            $data['photo_path'] ?? null,
            $data['birth_certificate_path'] ?? null,
            $data['other_documents_path'] ?? null,
            $data['is_active'] ?? true,
            $data['created_by'] ?? null,
        ]);
        
        return (int)$this->db->lastInsertId();
    }

    /**
     * Update student
     */
    public function update(int $studentId, array $data): void
    {
        $updates = [];
        $params = [];
        
        $allowedFields = [
            'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth',
            'place_of_birth', 'nationality', 'national_id_number',
            'grade_id', 'stream_id', 'status',
            'home_address', 'postal_code', 'city', 'county',
            'father_name', 'father_phone', 'father_email',
            'mother_name', 'mother_phone', 'mother_email',
            'guardian_name', 'guardian_phone', 'guardian_email',
            'guardian_relationship', 'guardian_address',
            'blood_group', 'allergies', 'medical_conditions',
            'emergency_contact_name', 'emergency_contact_phone',
            'emergency_contact_relationship',
            'photo_path', 'birth_certificate_path', 'other_documents_path',
            'is_active'
        ];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updates[] = "{$field} = ?";
                $params[] = $data[$field];
            }
        }
        
        if (empty($updates)) {
            return;
        }
        
        $updates[] = "updated_by = ?";
        $updates[] = "updated_at = NOW()";
        $params[] = $data['updated_by'] ?? null;
        $params[] = $studentId;
        $params[] = $this->tenantManager->tenantId();
        
        $sql = "UPDATE students SET " . implode(', ', $updates) . " WHERE id = ? AND tenant_id = ?";
        $this->db->execute($sql, $params);
    }

    /**
     * Get students by grade
     */
    public function getByGrade(int $gradeId, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        
        $sql = "
            SELECT s.*, g.name as grade_name, st.name as stream_name
            FROM students s
            LEFT JOIN grades g ON s.grade_id = g.id AND g.tenant_id=s.tenant_id
            LEFT JOIN streams st ON s.stream_id = st.id AND st.tenant_id=s.tenant_id
            WHERE s.grade_id = ? AND s.tenant_id=? AND s.deleted_at IS NULL
            ORDER BY s.first_name ASC, s.last_name ASC
            LIMIT ? OFFSET ?
        ";
        
        return $this->db->query($sql, [$gradeId, $this->tenantManager->tenantId(), $perPage, $offset]);
    }

    /**
     * Get students by stream
     */
    public function getByStream(int $streamId, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        
        $sql = "
            SELECT s.*, g.name as grade_name, st.name as stream_name
            FROM students s
            LEFT JOIN grades g ON s.grade_id = g.id AND g.tenant_id=s.tenant_id
            LEFT JOIN streams st ON s.stream_id = st.id AND st.tenant_id=s.tenant_id
            WHERE s.stream_id = ? AND s.tenant_id=? AND s.deleted_at IS NULL
            ORDER BY s.first_name ASC, s.last_name ASC
            LIMIT ? OFFSET ?
        ";
        
        return $this->db->query($sql, [$streamId, $this->tenantManager->tenantId(), $perPage, $offset]);
    }

    /**
     * Search students by name or admission number
     */
    public function search(string $query, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        $searchTerm = "%{$query}%";
        
        $sql = "
            SELECT s.*, g.name as grade_name, st.name as stream_name
            FROM students s
            LEFT JOIN grades g ON s.grade_id = g.id
            LEFT JOIN streams st ON s.stream_id = st.id
            WHERE s.tenant_id=? AND s.deleted_at IS NULL AND (
                s.first_name LIKE ? OR 
                s.middle_name LIKE ? OR 
                s.last_name LIKE ? OR 
                s.admission_number LIKE ?
            )
            ORDER BY s.first_name ASC, s.last_name ASC
            LIMIT ? OFFSET ?
        ";
        
        return $this->db->query($sql, [$this->tenantManager->tenantId(), $searchTerm, $searchTerm, $searchTerm, $searchTerm, $perPage, $offset]);
    }

    /**
     * Count search results
     */
    public function searchCount(string $query): int
    {
        $searchTerm = "%{$query}%";
        
        $sql = "
            SELECT COUNT(*) as total
            FROM students s
            WHERE s.tenant_id=? AND s.deleted_at IS NULL AND (
                s.first_name LIKE ? OR 
                s.middle_name LIKE ? OR 
                s.last_name LIKE ? OR 
                s.admission_number LIKE ?
            )
        ";
        
        $result = $this->db->queryOne($sql, [$this->tenantManager->tenantId(), $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        return (int)($result['total'] ?? 0);
    }

    public function searchInStream(string $query, int $streamId, int $page = 1, int $perPage = 20): array
    {
        $term = '%' . $query . '%';
        $offset = ($page - 1) * $perPage;
        return $this->db->query(
            'SELECT s.*,g.name AS grade_name,st.name AS stream_name FROM students s
             LEFT JOIN grades g ON g.id=s.grade_id AND g.tenant_id=s.tenant_id
             LEFT JOIN streams st ON st.id=s.stream_id AND st.tenant_id=s.tenant_id
             WHERE s.tenant_id=? AND s.deleted_at IS NULL AND s.stream_id=? AND
             (s.first_name LIKE ? OR s.middle_name LIKE ? OR s.last_name LIKE ? OR s.admission_number LIKE ?)
             ORDER BY s.first_name,s.last_name LIMIT ? OFFSET ?',
            [$this->tenantManager->tenantId(),$streamId,$term,$term,$term,$term,$perPage,$offset]
        );
    }

    public function searchCountInStream(string $query, int $streamId): int
    {
        $term = '%' . $query . '%';
        return (int)($this->db->queryOne(
            'SELECT COUNT(*) AS total FROM students WHERE tenant_id=? AND deleted_at IS NULL AND stream_id=? AND
             (first_name LIKE ? OR middle_name LIKE ? OR last_name LIKE ? OR admission_number LIKE ?)',
            [$this->tenantManager->tenantId(),$streamId,$term,$term,$term,$term]
        )['total'] ?? 0);
    }

    /** Filter the student directory while keeping its optional class-teacher scope. */
    public function getFiltered(array $filters, int $page = 1, int $perPage = 20): array
    {
        [$where, $params] = $this->studentDirectoryWhere($filters);
        $offset = (max(1, $page) - 1) * $perPage;
        return $this->db->query(
            'SELECT s.*, g.name AS grade_name, st.name AS stream_name
             FROM students s
             LEFT JOIN grades g ON g.id=s.grade_id AND g.tenant_id=s.tenant_id
             LEFT JOIN streams st ON st.id=s.stream_id AND st.tenant_id=s.tenant_id
             WHERE ' . $where . ' ORDER BY s.first_name,s.last_name LIMIT ? OFFSET ?',
            [...$params, $perPage, $offset]
        );
    }

    public function countFiltered(array $filters): int
    {
        [$where, $params] = $this->studentDirectoryWhere($filters);
        return (int)($this->db->queryOne('SELECT COUNT(*) AS total FROM students s WHERE ' . $where, $params)['total'] ?? 0);
    }

    private function studentDirectoryWhere(array $filters): array
    {
        $where = ['s.tenant_id=?', 's.deleted_at IS NULL'];
        $params = [$this->tenantManager->tenantId()];
        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = '(s.first_name LIKE ? OR s.middle_name LIKE ? OR s.last_name LIKE ? OR s.admission_number LIKE ?)';
            array_push($params, "%{$search}%", "%{$search}%", "%{$search}%", "%{$search}%");
        }
        foreach (['grade' => 'grade_id', 'stream' => 'stream_id'] as $key => $column) {
            $value = (int)($filters[$key] ?? 0);
            if ($value > 0) { $where[] = 's.' . $column . '=?'; $params[] = $value; }
        }
        $status = (string)($filters['status'] ?? '');
        if (in_array($status, ['Active','Inactive','Suspended','Transferred','Graduated'], true)) {
            $where[] = 's.status=?'; $params[] = $status;
        }
        $gender = (string)($filters['gender'] ?? '');
        if (in_array($gender, ['Male','Female'], true)) { $where[] = 's.gender=?'; $params[] = $gender; }
        return [implode(' AND ', $where), $params];
    }

    /**
     * Get all students with pagination
     */
    public function getAll(int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        
        $sql = "
            SELECT s.*, g.name as grade_name, st.name as stream_name
            FROM students s
            LEFT JOIN grades g ON s.grade_id = g.id
            LEFT JOIN streams st ON s.stream_id = st.id
            WHERE s.tenant_id=? AND s.deleted_at IS NULL
            ORDER BY s.created_at DESC
            LIMIT ? OFFSET ?
        ";
        
        return $this->db->query($sql, [$this->tenantManager->tenantId(), $perPage, $offset]);
    }

    /** List active students in the class's grade and stream who are not enrolled yet. */
    public function getEligibleForClass(int $classId): array
    {
        return $this->db->query(
            'SELECT s.*, g.name AS grade_name, st.name AS stream_name
             FROM classes c
             INNER JOIN students s ON s.grade_id=c.grade_id AND s.stream_id=c.stream_id
                                    AND s.tenant_id=c.tenant_id
             LEFT JOIN grades g ON g.id=s.grade_id AND g.tenant_id=s.tenant_id
             LEFT JOIN streams st ON st.id=s.stream_id AND st.tenant_id=s.tenant_id
             WHERE c.id=? AND c.tenant_id=? AND s.status=? AND s.deleted_at IS NULL
               AND NOT EXISTS (
                   SELECT 1 FROM class_enrollments ce
                   WHERE ce.class_id=c.id AND ce.student_id=s.id AND ce.status=?
               )
             ORDER BY s.first_name, s.last_name',
            [$classId, $this->tenantManager->tenantId(), 'Active', 'Enrolled']
        );
    }

    public function getPromotionClass(int $gradeId, int $streamId): ?array
    {
        return $this->db->queryOne(
            'SELECT g.id AS grade_id, g.name AS grade_name, g.level AS grade_level,
                    st.id AS stream_id, st.name AS stream_name
             FROM grades g JOIN streams st ON st.grade_id=g.id AND st.tenant_id=g.tenant_id
             WHERE g.id=? AND st.id=? AND g.tenant_id=? AND g.is_active=1 AND st.is_active=1',
            [$gradeId, $streamId, $this->tenantManager->tenantId()]
        );
    }

    public function getActiveStudentsInStream(int $gradeId, int $streamId): array
    {
        return $this->db->query(
            '            SELECT id, admission_number, first_name, middle_name, last_name, gender, status
             FROM students WHERE grade_id=? AND stream_id=? AND tenant_id=?
               AND status=? AND is_active=1 AND deleted_at IS NULL
             ORDER BY first_name, last_name',
            [$gradeId, $streamId, $this->tenantManager->tenantId(), 'Active']
        );
    }

    /** Move a class cohort into next year's grade/stream or graduate Grade 9 leavers. */
    public function transitionClassStudents(
        array $studentIds,
        int $sourceGradeId,
        int $sourceStreamId,
        string $sourceYear,
        string $targetYear,
        int $actorUserId,
        ?int $targetGradeId = null,
        ?int $targetStreamId = null
    ): array {
        $studentIds = array_values(array_unique(array_filter(array_map('intval', $studentIds), static fn($id) => $id > 0)));
        if (!$studentIds) throw new \InvalidArgumentException('Select at least one student.');
        if (!preg_match('/^\d{4}$/', $sourceYear) || !preg_match('/^\d{4}$/', $targetYear) || (int)$targetYear <= (int)$sourceYear) {
            throw new \InvalidArgumentException('The new academic year must be later than the current academic year.');
        }

        $source = $this->getPromotionClass($sourceGradeId, $sourceStreamId);
        if (!$source) throw new \InvalidArgumentException('The selected source class is unavailable.');
        $isGradeNine = preg_match('/^grade\s*9$/i', trim($source['grade_name'])) === 1;
        $isGraduation = $targetGradeId === null && $targetStreamId === null;
        if ($isGraduation && !$isGradeNine) throw new \InvalidArgumentException('Only Grade 9 students can be exited through the graduation workflow.');

        $target = null;
        if (!$isGraduation) {
            $target = $this->getPromotionClass((int)$targetGradeId, (int)$targetStreamId);
            if (!$target || (int)$target['grade_level'] !== (int)$source['grade_level'] + 1) {
                throw new \InvalidArgumentException('Choose a stream in the next grade.');
            }
        } elseif (!$isGradeNine) {
            throw new \InvalidArgumentException('Grade 9 is the final grade in this promotion workflow.');
        }

        $marks = implode(',', array_fill(0, count($studentIds), '?'));
        $this->db->beginTransaction();
        try {
            $eligible = $this->db->query(
                "SELECT id FROM students WHERE id IN ($marks) AND grade_id=? AND stream_id=?
                   AND tenant_id=? AND status='Active' AND is_active=1 AND deleted_at IS NULL FOR UPDATE",
                array_merge($studentIds, [$sourceGradeId, $sourceStreamId, $this->tenantManager->tenantId()])
            );
            if (count($eligible) !== count($studentIds)) {
                throw new \RuntimeException('Some selected students are no longer active in this source class. Refresh the list and try again.');
            }

            $targetClasses = [];
            if ($target) {
                $targetClasses = $this->db->query(
                    'SELECT id FROM classes WHERE grade_id=? AND stream_id=? AND academic_year=? AND tenant_id=?',
                    [$targetGradeId, $targetStreamId, $targetYear, $this->tenantManager->tenantId()]
                );
            }

            foreach ($studentIds as $studentId) {
                $this->db->execute(
                    "UPDATE class_enrollments ce JOIN classes c ON c.id=ce.class_id
                     SET ce.status='Transferred', ce.updated_at=NOW()
                     WHERE ce.student_id=? AND ce.status='Enrolled' AND c.academic_year=? AND c.tenant_id=?",
                    [$studentId, $sourceYear, $this->tenantManager->tenantId()]
                );

                if ($isGraduation) {
                    $this->db->execute(
                        "UPDATE students SET status='Graduated', is_active=0, updated_by=?, updated_at=NOW()
                         WHERE id=? AND tenant_id=?",
                        [$actorUserId, $studentId, $this->tenantManager->tenantId()]
                    );
                } else {
                    $this->db->execute(
                        "UPDATE students SET grade_id=?, stream_id=?, status='Active', is_active=1, updated_by=?, updated_at=NOW()
                         WHERE id=? AND tenant_id=?",
                        [$targetGradeId, $targetStreamId, $actorUserId, $studentId, $this->tenantManager->tenantId()]
                    );
                    foreach ($targetClasses as $class) {
                        $this->db->execute(
                            "INSERT INTO class_enrollments (class_id, student_id, enrollment_date, status)
                             VALUES (?, ?, ?, 'Enrolled')
                             ON DUPLICATE KEY UPDATE status='Enrolled', enrollment_date=VALUES(enrollment_date), updated_at=NOW()",
                            [$class['id'], $studentId, $targetYear . '-01-01']
                        );
                    }
                }

                $record = [
                    'from_grade' => $source['grade_name'],
                    'from_stream' => $source['stream_name'],
                    'from_year' => $sourceYear,
                    'to_grade' => $target['grade_name'] ?? null,
                    'to_stream' => $target['stream_name'] ?? null,
                    'to_year' => $targetYear,
                    'actor_user_id' => $actorUserId,
                ];
                $this->db->execute(
                    'INSERT INTO student_records (student_id, record_type, description, academic_year, data)
                     SELECT s.id, ?, ?, ?, ? FROM students s WHERE s.id=? AND s.tenant_id=?',
                    [$isGraduation ? 'graduation' : 'promotion', $isGraduation ? 'Exited school after Grade 9; student record retained.' : 'Promoted to the next grade for the new academic year.', $targetYear, json_encode($record, JSON_UNESCAPED_UNICODE), $studentId, $this->tenantManager->tenantId()]
                );
            }
            $this->db->commit();
            return ['count'=>count($studentIds), 'target_classes'=>count($targetClasses), 'graduated'=>$isGraduation];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Get active students count
     */
    public function getActiveCount(): int
    {
        $sql = "SELECT COUNT(*) as total FROM students WHERE status = 'Active' AND deleted_at IS NULL AND tenant_id=?";
        $result = $this->db->queryOne($sql, [$this->tenantManager->tenantId()]);
        return (int)($result['total'] ?? 0);
    }

    /**
     * Count total students
     */
    public function count(): int
    {
        $sql = "SELECT COUNT(*) as total FROM students WHERE deleted_at IS NULL AND tenant_id=?";
        $result = $this->db->queryOne($sql, [$this->tenantManager->tenantId()]);
        return (int)($result['total'] ?? 0);
    }

    /**
     * Count students in grade
     */
    public function countByGrade(int $gradeId): int
    {
        $sql = "SELECT COUNT(*) as total FROM students WHERE grade_id = ? AND deleted_at IS NULL AND tenant_id=?";
        $result = $this->db->queryOne($sql, [$gradeId, $this->tenantManager->tenantId()]);
        return (int)($result['total'] ?? 0);
    }

    /**
     * Count students in stream
     */
    public function countByStream(int $streamId): int
    {
        $sql = "SELECT COUNT(*) as total FROM students WHERE stream_id = ? AND deleted_at IS NULL AND tenant_id=?";
        $result = $this->db->queryOne($sql, [$streamId, $this->tenantManager->tenantId()]);
        return (int)($result['total'] ?? 0);
    }

    /**
     * Soft delete a student
     */
    public function delete(int $studentId): void
    {
        $sql = "UPDATE students SET deleted_at = NOW() WHERE id = ? AND tenant_id = ?";
        $this->db->execute($sql, [$studentId, $this->tenantManager->tenantId()]);
    }

    /**
     * Add academic record
     */
    public function addRecord(int $studentId, string $recordType, array $data): int
    {
        $sql = "
            INSERT INTO student_records (
                student_id, record_type, description, academic_year, term, data, created_at
            )
            SELECT s.id, ?, ?, ?, ?, ?, NOW()
            FROM students s WHERE s.id=? AND s.tenant_id=?
        ";

        $this->db->execute($sql, [
            $recordType,
            $data['description'] ?? null,
            $data['academic_year'] ?? null,
            $data['term'] ?? null,
            json_encode($data['data'] ?? []),
            $studentId,
            $this->tenantManager->tenantId(),
        ]);
        
        return (int)$this->db->lastInsertId();
    }

    /**
     * Get student records
     */
    public function getRecords(int $studentId, ?string $recordType = null): array
    {
        if ($recordType) {
            $sql = "
                SELECT sr.* FROM student_records sr
                JOIN students s ON s.id=sr.student_id
                WHERE sr.student_id = ? AND s.tenant_id=? AND sr.record_type = ?
                ORDER BY sr.created_at DESC
            ";
            return $this->db->query($sql, [$studentId, $this->tenantManager->tenantId(), $recordType]);
        }
        
        $sql = "
            SELECT sr.* FROM student_records sr
            JOIN students s ON s.id=sr.student_id
            WHERE sr.student_id = ? AND s.tenant_id=?
            ORDER BY sr.created_at DESC
        ";
        return $this->db->query($sql, [$studentId, $this->tenantManager->tenantId()]);
    }
}
