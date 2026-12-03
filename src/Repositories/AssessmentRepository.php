<?php

declare(strict_types=1);

namespace E2060\Repositories;

use E2060\Core\Database;
use E2060\Core\TenantManager;
use PDO;

class AssessmentRepository
{
    public function __construct(private Database $db, private TenantManager $tenantManager)
    {
    }

    /**
     * Get all assessments for an academic year/term
     */
    public function all(string $academicYear = '', int $term = 0, ?int $teacherUserId = null): array
    {
        $query = 'SELECT a.*, s.name as subject_name, s.code as subject_code, 
                  at.name as assessment_type_name, 
                  c.class_code, g.name as grade_name, st.name as stream_name,
                  u.first_name, u.last_name, submission.status AS submission_status,
                  submission.submitted_count, submission.total_students
                  FROM assessments a
                  INNER JOIN subjects s ON a.subject_id = s.id AND s.tenant_id=a.tenant_id
                  INNER JOIN assessment_types at ON a.assessment_type_id = at.id AND at.tenant_id=a.tenant_id
                  INNER JOIN classes c ON a.class_id = c.id AND c.tenant_id=a.tenant_id
                  INNER JOIN grades g ON c.grade_id = g.id AND g.tenant_id=a.tenant_id
                  INNER JOIN streams st ON c.stream_id = st.id AND st.tenant_id=a.tenant_id
                  LEFT JOIN assessment_submissions submission ON submission.assessment_id=a.id AND submission.class_id=a.class_id AND submission.tenant_id=a.tenant_id
                  LEFT JOIN teachers t ON a.created_by = t.id AND t.tenant_id=a.tenant_id
                  LEFT JOIN teachers t_assigned ON c.teacher_id=t_assigned.id AND t_assigned.tenant_id=a.tenant_id
                  LEFT JOIN users u ON t.user_id = u.id AND u.tenant_id=a.tenant_id';
        $params = [$this->tenantManager->tenantId()];
        $conditions = ['a.tenant_id=?', 'NOT EXISTS (SELECT 1 FROM elearning_online_exams legacy_exam WHERE legacy_exam.assessment_id=a.id)'];

        if (!empty($academicYear)) {
            $conditions[] = 'a.academic_year = ?';
            $params[] = $academicYear;
        }

        if ($term > 0) {
            $conditions[] = 'a.term = ?';
            $params[] = $term;
        }

        if ($teacherUserId !== null) {
            $conditions[] = 't_assigned.user_id = ?';
            $params[] = $teacherUserId;
        }

        if (!empty($conditions)) {
            $query .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $query .= ' ORDER BY a.assessment_date DESC';

        return $this->db->query($query, $params);
    }

    /**
     * Get assessment by ID
     */
    public function find(int $id): ?array
    {
        $result = $this->db->queryOne(
            'SELECT a.*, s.name as subject_name, s.code as subject_code, 
             at.name as assessment_type_name, at.max_score AS default_max_score,
             COALESCE(NULLIF(a.max_score, 0), NULLIF(at.max_score, 0), 100) AS effective_max_score, c.class_code,c.grade_id,c.stream_id,
             g.name as grade_name, st.name as stream_name,
             u.first_name, u.last_name
             FROM assessments a
             INNER JOIN subjects s ON a.subject_id = s.id AND s.tenant_id=a.tenant_id
             INNER JOIN assessment_types at ON a.assessment_type_id = at.id AND at.tenant_id=a.tenant_id
             INNER JOIN classes c ON a.class_id = c.id AND c.tenant_id=a.tenant_id
             INNER JOIN grades g ON c.grade_id = g.id AND g.tenant_id=a.tenant_id
             INNER JOIN streams st ON c.stream_id = st.id AND st.tenant_id=a.tenant_id
             LEFT JOIN teachers t ON a.created_by = t.id AND t.tenant_id=a.tenant_id
             LEFT JOIN users u ON t.user_id = u.id AND u.tenant_id=a.tenant_id
             WHERE a.id = ? AND a.tenant_id = ?',
            [$id, $this->tenantManager->tenantId()]
        );
        
        return $result ?: null;
    }

    /** Mark sheets generated together for the same assessment event. */
    public function getMarkingSheetsForAssessment(array $assessment, ?int $teacherId = null): array
    {
        $teacherFilter = '';
        $params = [
            $this->tenantManager->tenantId(),
            $assessment['title'], $assessment['academic_year'], $assessment['term'],
            $assessment['assessment_type_id'], $assessment['assessment_date'],
        ];
        $classFilter = '';
        if ($teacherId !== null) {
            $classFilter = ' AND c.grade_id=? AND c.stream_id=?';
            $params[] = (int)$assessment['grade_id'];
            $params[] = (int)$assessment['stream_id'];
            // Class assignments are the source of truth used by mark-entry access checks.
            // Filtering only through subject_teachers hid valid sheets when that legacy
            // allocation table was missing or out of sync with classes.teacher_id.
            $teacherFilter = ' AND c.teacher_id=?';
            $params[] = $teacherId;
        }
        $sql = 'SELECT a.id AS assessment_id, a.subject_id, c.id AS class_id, c.grade_id, c.stream_id,
                    g.name AS grade_name, st.name AS stream_name, g.level, s.name AS subject_name
             FROM assessments a
             JOIN classes c ON c.id=a.class_id AND c.tenant_id=a.tenant_id
             JOIN grades g ON g.id=c.grade_id AND g.tenant_id=a.tenant_id
             JOIN streams st ON st.id=c.stream_id AND st.tenant_id=a.tenant_id
             JOIN subjects s ON s.id=a.subject_id AND s.tenant_id=a.tenant_id
             WHERE a.tenant_id=? AND a.title=? AND a.academic_year=? AND a.term=? AND a.assessment_type_id=?
               AND a.assessment_date=?
               AND NOT EXISTS (SELECT 1 FROM elearning_online_exams legacy_exam WHERE legacy_exam.assessment_id=a.id)' . $classFilter . $teacherFilter . '
             ORDER BY g.level, st.name, s.name';
        return $this->db->query($sql, $params);
    }

    /** Return active streams with students for grades represented in an assessment event. */
    public function getStreamsWithActiveStudentsForGrades(array $gradeIds, ?array $allowedClassIds = null): array
    {
        $gradeIds = array_values(array_unique(array_filter(array_map('intval', $gradeIds), static fn(int $id): bool => $id > 0)));
        if (!$gradeIds) return [];

        $params = [$this->tenantManager->tenantId(), ...$gradeIds];
        $classFilter = '';
        if ($allowedClassIds !== null) {
            $allowedClassIds = array_values(array_unique(array_filter(array_map('intval', $allowedClassIds), static fn(int $id): bool => $id > 0)));
            if (!$allowedClassIds) return [];
            $classFilter = ' AND EXISTS (
                SELECT 1 FROM classes allowed_class
                WHERE allowed_class.grade_id=g.id AND allowed_class.stream_id=st.id
                  AND allowed_class.tenant_id=g.tenant_id
                  AND allowed_class.id IN (' . implode(',', array_fill(0, count($allowedClassIds), '?')) . ')
            )';
            array_push($params, ...$allowedClassIds);
        }

        return $this->db->query(
            "SELECT DISTINCT st.id, st.grade_id, st.name AS stream_name, g.name AS grade_name
             FROM streams st
             JOIN grades g ON g.id=st.grade_id AND g.tenant_id=st.tenant_id AND g.is_active=1
             JOIN students s ON s.grade_id=g.id AND s.stream_id=st.id
                            AND s.tenant_id=st.tenant_id AND s.status='Active' AND s.is_active=1 AND s.deleted_at IS NULL
             WHERE st.tenant_id=? AND st.is_active=1 AND g.id IN (" . implode(',', array_fill(0, count($gradeIds), '?')) . ")
             {$classFilter}
             ORDER BY g.level, st.name",
            $params
        );
    }

    /** Return active students for a grade or stream, including students without assessment sheets. */
    public function getActiveStudentsForScope(?int $streamId, ?int $gradeId, ?array $allowedClassIds = null): array
    {
        if (($streamId === null) === ($gradeId === null)) {
            throw new \InvalidArgumentException('Select exactly one grade or stream for assessment results.');
        }
        $scopeColumn = $streamId !== null ? 's.stream_id' : 's.grade_id';
        $params = [$this->tenantManager->tenantId(), $streamId ?? $gradeId];
        $classFilter = '';
        if ($allowedClassIds !== null) {
            $allowedClassIds = array_values(array_unique(array_filter(array_map('intval', $allowedClassIds), static fn(int $id): bool => $id > 0)));
            if (!$allowedClassIds) return [];
            $classFilter = ' AND EXISTS (
                SELECT 1 FROM classes allowed_class
                WHERE allowed_class.grade_id=s.grade_id AND allowed_class.stream_id=s.stream_id
                  AND allowed_class.tenant_id=s.tenant_id
                  AND allowed_class.id IN (' . implode(',', array_fill(0, count($allowedClassIds), '?')) . ')
            )';
            array_push($params, ...$allowedClassIds);
        }

        return $this->db->query(
            "SELECT s.id AS student_id, s.admission_number, s.first_name, s.middle_name, s.last_name, s.gender,
                    s.stream_id, st.name AS stream_name
             FROM students s
             JOIN streams st ON st.id=s.stream_id AND st.tenant_id=s.tenant_id AND st.is_active=1
             WHERE s.tenant_id=? AND {$scopeColumn}=? AND s.status='Active' AND s.is_active=1 AND s.deleted_at IS NULL
             {$classFilter}
             ORDER BY s.last_name, s.first_name, s.admission_number",
            $params
        );
    }

    /** Return the students, subject sheets and marks for one grade or stream in an exam event. */
    public function getEventResultsForScope(array $assessment, ?int $streamId, ?int $gradeId, ?array $allowedClassIds = null): array
    {
        if (($streamId === null) === ($gradeId === null)) {
            throw new \InvalidArgumentException('Select exactly one grade or stream for assessment results.');
        }
        $scopeColumn = $streamId !== null ? 'c.stream_id' : 'c.grade_id';
        $classFilter = '';
        $params = [$streamId ?? $gradeId, $this->tenantManager->tenantId(), $assessment['title'], $assessment['academic_year'], $assessment['term'],
            $assessment['assessment_type_id'], $assessment['assessment_date']];
        if ($allowedClassIds !== null) {
            $allowedClassIds = array_values(array_unique(array_filter(array_map('intval', $allowedClassIds), static fn(int $id): bool => $id > 0)));
            if (!$allowedClassIds) return [];
            $classFilter = ' AND c.id IN (' . implode(',', array_fill(0, count($allowedClassIds), '?')) . ')';
            array_push($params, ...$allowedClassIds);
        }
        return $this->db->query(
            "SELECT s.id AS student_id, s.admission_number, s.first_name, s.middle_name, s.last_name, s.gender,
                    s.stream_id, st.name AS stream_name, c.stream_id AS assessment_stream_id,
                    a.id AS assessment_id, a.subject_id, sub.code AS subject_code, sub.name AS subject_name,
                    COALESCE(NULLIF(a.max_score,0), NULLIF(at.max_score,0), 100) AS max_score,
                    gs.scale_type, gr.points AS grade_points, sm.id AS mark_id, sm.score, sm.percentage, sm.grade_code, sm.special_code,
                    sm.is_missing, sm.is_irregular, sm.teacher_comment
             FROM assessments a
             JOIN classes c ON c.id=a.class_id AND c.tenant_id=a.tenant_id AND {$scopeColumn}=?
             JOIN students s ON s.grade_id=c.grade_id AND s.stream_id=c.stream_id AND s.tenant_id=a.tenant_id
                            AND s.status='Active' AND s.is_active=1 AND s.deleted_at IS NULL
             JOIN streams st ON st.id=s.stream_id AND st.tenant_id=a.tenant_id
             JOIN subjects sub ON sub.id=a.subject_id AND sub.tenant_id=a.tenant_id
             JOIN assessment_types at ON at.id=a.assessment_type_id AND at.tenant_id=a.tenant_id
             LEFT JOIN grading_scales gs ON gs.id=a.grading_scale_id AND gs.tenant_id=a.tenant_id
             LEFT JOIN student_marks sm ON sm.assessment_id=a.id AND sm.student_id=s.id AND sm.tenant_id=a.tenant_id AND sm.is_marked=1
             LEFT JOIN grading_scale_ranges gr ON gr.grading_scale_id=gs.id AND gr.tenant_id=a.tenant_id AND gr.grade_code=sm.grade_code
             WHERE a.tenant_id=? AND a.title=? AND a.academic_year=? AND a.term=? AND a.assessment_type_id=?
               AND a.assessment_date=?
             " . $classFilter . "
             ORDER BY s.last_name, s.first_name, sub.name",
            $params
        );
    }

    /**
     * Create new assessment
     */
    public function create(array $data): int
    {
        $tenantId = $this->tenantManager->tenantId();
        $class = $this->db->queryOne(
            'SELECT id FROM classes WHERE id=? AND subject_id=? AND tenant_id=?',
            [$data['class_id'] ?? 0, $data['subject_id'] ?? 0, $tenantId]
        );
        $type = $this->db->queryOne(
            'SELECT id FROM assessment_types WHERE id=? AND tenant_id=? AND is_active=1',
            [$data['assessment_type_id'] ?? 0, $tenantId]
        );
        $scaleId = (int)($data['grading_scale_id'] ?? 0);
        $scale = $scaleId > 0
            ? $this->db->queryOne('SELECT id FROM grading_scales WHERE id=? AND tenant_id=? AND is_active=1', [$scaleId, $tenantId])
            : true;
        $teacherId = (int)($data['created_by'] ?? 0);
        $teacher = $teacherId > 0
            ? $this->db->queryOne('SELECT id FROM teachers WHERE id=? AND tenant_id=?', [$teacherId, $tenantId])
            : true;
        if (!$class || !$type || !$scale || !$teacher) {
            throw new \InvalidArgumentException('Assessment class, subject, or type is not available in this school.');
        }
        $this->db->query(
            'INSERT INTO assessments (tenant_id, class_id, subject_id, assessment_type_id, title, description,
             academic_year, term, assessment_date, due_date, max_score, grading_scale_id, created_by, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $tenantId,
                $data['class_id'] ?? null,
                $data['subject_id'] ?? null,
                $data['assessment_type_id'] ?? null,
                $data['title'] ?? null,
                $data['description'] ?? null,
                $data['academic_year'] ?? null,
                $data['term'] ?? null,
                $data['assessment_date'] ?? null,
                $data['due_date'] ?? null,
                $data['max_score'] ?? 100,
                $data['grading_scale_id'] ?? null,
                $data['created_by'] ?? null,
                $data['status'] ?? 'Scheduled',
            ]
        );

        return (int)$this->db->getConnection()->lastInsertId();
    }

    /**
     * Update assessment
     */
    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = [];

        foreach ($data as $key => $value) {
            if (in_array($key, ['title', 'description', 'assessment_date', 'due_date', 'max_score', 'status'])) {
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
            'UPDATE assessments SET ' . implode(', ', $fields) . ', updated_at = NOW() WHERE id = ? AND tenant_id = ?',
            $params
        ) !== false;
    }

    /** Update every subject mark sheet that belongs to the same assessment event. */
    public function updateEvent(int $id, array $data): bool
    {
        $event = $this->db->queryOne(
            'SELECT title, assessment_type_id, academic_year, term, assessment_date, created_by
             FROM assessments WHERE id = ? AND tenant_id=?',
            [$id, $this->tenantManager->tenantId()]
        );
        if (!$event) return false;

        $fields = [];
        $values = [];
        foreach ($data as $key => $value) {
            if (in_array($key, ['title', 'description', 'assessment_date', 'due_date', 'max_score', 'status'], true)) {
                $fields[] = "{$key} = ?";
                $values[] = $value;
            }
        }
        if (!$fields) return false;

        $creatorCondition = $event['created_by'] === null ? 'created_by IS NULL' : 'created_by = ?';
        $values[] = $event['title'];
        $values[] = $event['assessment_type_id'];
        $values[] = $event['academic_year'];
        $values[] = $event['term'];
        $values[] = $event['assessment_date'];
        if ($event['created_by'] !== null) $values[] = $event['created_by'];
        $values[] = $this->tenantManager->tenantId();

        return $this->db->query(
            'UPDATE assessments SET ' . implode(', ', $fields) . ', updated_at = NOW()
             WHERE title = ? AND assessment_type_id = ? AND academic_year = ?
               AND term = ? AND assessment_date = ? AND ' . $creatorCondition . ' AND tenant_id=?',
            $values
        ) !== false;
    }

    /**
     * Get assessments for a class
     */
    public function getByClass(int $classId, string $academicYear = ''): array
    {
        $query = 'SELECT a.*, s.name as subject_name, at.name as assessment_type_name
                  FROM assessments a
                  INNER JOIN subjects s ON a.subject_id = s.id AND s.tenant_id=a.tenant_id
                  INNER JOIN assessment_types at ON a.assessment_type_id = at.id AND at.tenant_id=a.tenant_id
                  WHERE a.class_id = ? AND a.tenant_id = ? AND at.tenant_id=a.tenant_id';
        
        $params = [$classId, $this->tenantManager->tenantId()];

        if (!empty($academicYear)) {
            $query .= ' AND a.academic_year = ?';
            $params[] = $academicYear;
        }

        $query .= ' ORDER BY a.assessment_date DESC';

        return $this->db->query($query, $params);
    }

    /**
     * Get assessments for a subject in a class
     */
    public function getByClassSubject(int $classId, int $subjectId, string $academicYear = ''): array
    {
        $query = 'SELECT a.*, at.name as assessment_type_name, at.weight_percentage
                  FROM assessments a
                  INNER JOIN assessment_types at ON a.assessment_type_id = at.id AND at.tenant_id=a.tenant_id
                  WHERE a.class_id = ? AND a.subject_id = ? AND a.tenant_id = ?';
        
        $params = [$classId, $subjectId, $this->tenantManager->tenantId()];

        if (!empty($academicYear)) {
            $query .= ' AND a.academic_year = ?';
            $params[] = $academicYear;
        }

        $query .= ' ORDER BY a.assessment_date DESC';

        return $this->db->query($query, $params);
    }

    /**
     * Get number of students marked for an assessment
     */
    public function getMarkedCount(int $assessmentId): int
    {
        $result = $this->db->queryOne(
            'SELECT COUNT(*) as count FROM student_marks WHERE assessment_id = ? AND tenant_id=? AND is_marked = TRUE',
            [$assessmentId, $this->tenantManager->tenantId()]
        );

        return (int)($result['count'] ?? 0);
    }

    /**
     * Get average score for an assessment
     */
    public function getAverageScore(int $assessmentId): ?float
    {
        $result = $this->db->queryOne(
            'SELECT AVG(CASE WHEN sm.score IS NOT NULL AND sm.special_code IS NULL AND a.max_score > 0
                             THEN sm.score / a.max_score * 100 END) as avg_score
             FROM student_marks sm JOIN assessments a ON a.id=sm.assessment_id AND a.tenant_id=sm.tenant_id
             WHERE sm.assessment_id = ? AND sm.tenant_id=? AND a.tenant_id=? AND sm.is_marked = TRUE
               AND sm.score IS NOT NULL AND sm.special_code IS NULL
               AND COALESCE(sm.is_missing,0)=0 AND COALESCE(sm.is_irregular,0)=0',
            [$assessmentId, $this->tenantManager->tenantId(), $this->tenantManager->tenantId()]
        );

        return isset($result['avg_score']) ? (float)$result['avg_score'] : null;
    }

    /**
     * Delete assessment
     */
    public function delete(int $id): bool
    {
        return $this->db->query(
            'DELETE FROM assessments WHERE id = ? AND tenant_id=?',
            [$id, $this->tenantManager->tenantId()]
        ) !== false;
    }

    public function getTypes(): array
    {
        return $this->db->query(
            'SELECT id, name, max_score FROM assessment_types WHERE tenant_id=? AND is_active=1 ORDER BY name',
            [$this->tenantManager->tenantId()]
        );
    }

    public function getGradingScales(): array
    {
        return $this->db->query("SELECT id, name FROM grading_scales WHERE tenant_id=? AND is_active=1
            ORDER BY CASE WHEN name='Junior School - CBC 8 Level' THEN 1 ELSE 0 END, name", [$this->tenantManager->tenantId()]);
    }

    public function getAvailableSections(string $academicYear): array
    {
        return $this->db->query(
            'SELECT DISTINCT st.id AS stream_id, g.name AS grade_name, st.name AS stream_name
             FROM classes c JOIN streams st ON st.id=c.stream_id AND st.tenant_id=c.tenant_id
             JOIN grades g ON g.id=c.grade_id AND g.tenant_id=c.tenant_id
             WHERE c.tenant_id=? AND (c.academic_year=? OR LEFT(c.academic_year, 4)=?) AND st.is_active=1 AND g.is_active=1
             ORDER BY g.level, st.name',
            [$this->tenantManager->tenantId(), $academicYear, substr($academicYear, 0, 4)]
        );
    }

    public function getAvailableSubjects(): array
    {
        return $this->db->query(
            'SELECT id, code, name, department FROM subjects WHERE tenant_id=? AND is_active=1 ORDER BY department, name',
            [$this->tenantManager->tenantId()]
        );
    }

    /** Create one subject mark sheet per selected class-section/subject assignment. */
    public function createBatch(array $data, array $streamIds, array $subjectIds, ?int $createdByTeacherId, int $createdByUserId): array
    {
        $this->assertActor($createdByUserId, $createdByTeacherId);
        $streamIds = array_values(array_unique(array_filter(array_map('intval', $streamIds))));
        $subjectIds = array_values(array_unique(array_filter(array_map('intval', $subjectIds))));
        if (!$streamIds || !$subjectIds) {
            throw new \InvalidArgumentException('Select at least one class/stream and one subject.');
        }

        $tenantId = $this->tenantManager->tenantId();
        $type = $this->db->queryOne(
            'SELECT id FROM assessment_types WHERE id=? AND tenant_id=? AND is_active=1',
            [$data['assessment_type_id'] ?? 0, $tenantId]
        );
        $scaleId = (int)($data['grading_scale_id'] ?? 0);
        $scale = $scaleId > 0
            ? $this->db->queryOne('SELECT id FROM grading_scales WHERE id=? AND tenant_id=? AND is_active=1', [$scaleId, $tenantId])
            : true;
        if (!$type || !$scale) {
            throw new \InvalidArgumentException('Assessment type or grading scale is not available in this school.');
        }

        $streamMarks = implode(',', array_fill(0, count($streamIds), '?'));
        $subjectMarks = implode(',', array_fill(0, count($subjectIds), '?'));
        $targets = $this->db->query(
            "SELECT c.id AS class_id, c.subject_id, c.stream_id, g.name AS grade_name
             FROM classes c JOIN grades g ON g.id=c.grade_id AND g.tenant_id=c.tenant_id
             JOIN streams st ON st.id=c.stream_id AND st.tenant_id=c.tenant_id
             JOIN subjects s ON s.id=c.subject_id AND s.tenant_id=c.tenant_id
             WHERE c.tenant_id=? AND (c.academic_year=? OR LEFT(c.academic_year, 4)=?) AND c.stream_id IN ($streamMarks) AND c.subject_id IN ($subjectMarks)
             ORDER BY g.level, c.stream_id, c.subject_id",
            array_merge([$tenantId, $data['academic_year'], substr((string)$data['academic_year'], 0, 4)], $streamIds, $subjectIds)
        );
        if (!$targets) {
            throw new \InvalidArgumentException('No class assignments match the selected subjects and streams for that academic year.');
        }

        $this->db->beginTransaction();
        try {
            $created = [];
            foreach ($targets as $target) {
                $scaleId = (int)($data['grading_scale_id'] ?? 0) ?: $this->defaultScaleForGrade((string)$target['grade_name']);
                $this->db->execute(
                    'INSERT INTO assessments (tenant_id, class_id, subject_id, assessment_type_id, title, description, academic_year, term, assessment_date, due_date, max_score, grading_scale_id, created_by, created_by_user_id, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, ?)',
                    [
                        $tenantId,
                        $target['class_id'], $target['subject_id'], $data['assessment_type_id'], $data['title'],
                        $data['description'] ?: null, $data['academic_year'], $data['term'], $data['assessment_date'],
                        $data['due_date'] ?: null, $scaleId, $createdByTeacherId,
                        $createdByUserId, 'Scheduled',
                    ]
                );
                $created[] = (int)$this->db->lastInsertId();
            }

            $details = json_encode(['assessment_ids' => $created, 'title' => $data['title']], JSON_UNESCAPED_UNICODE);
            foreach ($created as $assessmentId) {
                $this->db->execute(
                    "INSERT INTO assessment_workflow_audit (tenant_id, assessment_id, actor_user_id, action, details) VALUES (?, ?, ?, 'created', ?)",
                    [$tenantId, $assessmentId, $createdByUserId, $details]
                );
            }
            $this->db->commit();
            return $created;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollback();
            }
            throw $e;
        }
    }

    public function dashboardSummary(string $academicYear, int $term = 0): array
    {
        $where = 'a.tenant_id=? AND a.academic_year=? AND NOT EXISTS (SELECT 1 FROM elearning_online_exams legacy_exam WHERE legacy_exam.assessment_id=a.id)';
        $params = [$this->tenantManager->tenantId(), $academicYear];
        if ($term > 0) {
            $where .= ' AND a.term=?';
            $params[] = $term;
        }
        return $this->db->queryOne(
            "SELECT COUNT(DISTINCT CONCAT(a.title, '|', a.academic_year, '|', a.term, '|', a.assessment_type_id)) AS total_assessments,
                    COUNT(DISTINCT a.class_id) AS classes,
                    COUNT(DISTINCT a.subject_id) AS subjects,
                    COUNT(DISTINCT CASE WHEN sub.status IN ('Submitted','Approved','Locked') THEN CONCAT(sub.assessment_id, ':', sub.class_id) END) AS submitted,
                    COUNT(DISTINCT CONCAT(a.id, ':', a.class_id)) AS mark_sheets
             FROM assessments a LEFT JOIN assessment_submissions sub ON sub.assessment_id=a.id AND sub.class_id=a.class_id AND sub.tenant_id=a.tenant_id
             WHERE $where",
            $params
        ) ?? ['total_assessments'=>0,'classes'=>0,'subjects'=>0,'submitted'=>0,'mark_sheets'=>0];
    }

    public function markEntrySummary(string $academicYear, int $term = 0): array
    {
        $where = 'a.tenant_id=? AND a.academic_year=? AND NOT EXISTS (SELECT 1 FROM elearning_online_exams legacy_exam WHERE legacy_exam.assessment_id=a.id)';
        $params = [$this->tenantManager->tenantId(), $academicYear];
        if ($term > 0) {
            $where .= ' AND a.term=?';
            $params[] = $term;
        }
        return $this->db->queryOne(
            "SELECT COUNT(sm.id) AS marked,
                    SUM(CASE WHEN sm.special_code='X' THEN 1 ELSE 0 END) AS missing,
                    SUM(CASE WHEN sm.special_code='Y' THEN 1 ELSE 0 END) AS irregularities
             FROM assessments a LEFT JOIN student_marks sm ON sm.assessment_id=a.id AND sm.tenant_id=a.tenant_id AND sm.is_marked=1
             WHERE $where",
            $params
        ) ?? ['marked'=>0,'missing'=>0,'irregularities'=>0];
    }

    /** Return assigned teachers with active students whose assessment marks are incomplete. */
    public function teachersWithMissingMarks(string $academicYear = '', int $term = 0, ?int $teacherUserId = null): array
    {
        $conditions = [
            'a.tenant_id=?',
            'NOT EXISTS (SELECT 1 FROM elearning_online_exams legacy_exam WHERE legacy_exam.assessment_id=a.id)',
            'c.teacher_id IS NOT NULL',
            'active_students.total_students > 0',
            'COALESCE(sub.submitted_count, 0) < active_students.total_students',
        ];
        $params = [$this->tenantManager->tenantId()];

        if ($academicYear !== '') {
            $conditions[] = 'a.academic_year = ?';
            $params[] = $academicYear;
        }
        if ($term > 0) {
            $conditions[] = 'a.term = ?';
            $params[] = $term;
        }
        if ($teacherUserId !== null) {
            $conditions[] = 'u.id = ?';
            $params[] = $teacherUserId;
        }

        return $this->db->query(
            'SELECT a.id AS assessment_id, a.title, a.academic_year, a.term, a.assessment_date,
                    c.id AS class_id, g.name AS grade_name, st.name AS stream_name,
                    s.name AS subject_name, s.code AS subject_code,
                    u.id AS teacher_user_id, u.first_name, u.last_name,
                    COALESCE(sub.status, "Not started") AS submission_status,
                    COALESCE(sub.submitted_count, 0) AS submitted_count,
                    active_students.total_students
             FROM assessments a
             JOIN classes c ON c.id=a.class_id AND c.tenant_id=a.tenant_id
             JOIN grades g ON g.id=c.grade_id AND g.tenant_id=a.tenant_id
             JOIN streams st ON st.id=c.stream_id AND st.tenant_id=a.tenant_id
             JOIN subjects s ON s.id=a.subject_id AND s.tenant_id=a.tenant_id
             JOIN teachers t ON t.id=c.teacher_id AND t.tenant_id=a.tenant_id
             JOIN users u ON u.id=t.user_id AND u.tenant_id=a.tenant_id
             JOIN (
                 SELECT grade_id, stream_id, COUNT(*) AS total_students
                 FROM students
                 WHERE tenant_id=? AND status="Active" AND is_active=1 AND deleted_at IS NULL
                 GROUP BY tenant_id, grade_id, stream_id
             ) active_students ON active_students.grade_id=c.grade_id AND active_students.stream_id=c.stream_id
             LEFT JOIN assessment_submissions sub ON sub.assessment_id=a.id AND sub.class_id=a.class_id AND sub.tenant_id=a.tenant_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY a.assessment_date DESC, g.level, st.name, s.name, u.last_name, u.first_name',
            $params
        );
    }

    private function defaultScaleForGrade(string $gradeName): ?int
    {
        $scaleName = null;
        if (preg_match('/^Grade\s+[789]$/i', trim($gradeName))) {
            $scaleName = 'Junior School - CBC 8 Level';
        } elseif (preg_match('/^Grade\s+[1-3]$/i', trim($gradeName))) {
            $scaleName = 'Primary Early - Numeric';
        } elseif (preg_match('/^Grade\s+[4-6]$/i', trim($gradeName))) {
            $scaleName = trim($gradeName) === 'Grade 6' ? 'Grade 6 - CBC' : 'Primary Upper - Letter';
        }
        if (!$scaleName) return null;
        $row = $this->db->queryOne(
            'SELECT id FROM grading_scales WHERE name=? AND tenant_id=? AND is_active=1 ORDER BY id DESC LIMIT 1',
            [$scaleName, $this->tenantManager->tenantId()]
        );
        return $row ? (int)$row['id'] : null;
    }

    /** Attach a configured grade scale to legacy assessment sheets that have none. */
    public function ensureGradingScale(array $assessment): ?int
    {
        $assessmentId = (int)($assessment['id'] ?? 0);
        $scaleId = (int)($assessment['grading_scale_id'] ?? 0);
        if ($scaleId > 0) {
            $hasRanges = $this->db->queryOne(
                'SELECT id FROM grading_scale_ranges WHERE grading_scale_id=? AND tenant_id=? LIMIT 1',
                [$scaleId, $this->tenantManager->tenantId()]
            );
            if ($hasRanges) return $scaleId;
        }

        $scaleId = $this->defaultScaleForGrade((string)($assessment['grade_name'] ?? '')) ?? 0;
        if ($scaleId > 0) {
            $hasRanges = $this->db->queryOne(
                'SELECT id FROM grading_scale_ranges WHERE grading_scale_id=? AND tenant_id=? LIMIT 1',
                [$scaleId, $this->tenantManager->tenantId()]
            );
            if (!$hasRanges) $scaleId = 0;
        }
        if ($scaleId < 1) {
            $fallback = $this->db->queryOne(
                "SELECT gs.id FROM grading_scales gs
                 WHERE gs.tenant_id=? AND gs.is_active=1
                   AND EXISTS (SELECT 1 FROM grading_scale_ranges gr WHERE gr.grading_scale_id=gs.id AND gr.tenant_id=gs.tenant_id)
                 ORDER BY CASE WHEN gs.name='Junior School - CBC 8 Level' THEN 0 ELSE 1 END,
                          (gs.academic_year=? ) DESC, gs.id DESC LIMIT 1",
                [$this->tenantManager->tenantId(), (string)($assessment['academic_year'] ?? '')]
            );
            $scaleId = (int)($fallback['id'] ?? 0);
        }
        if ($scaleId > 0 && $assessmentId > 0) {
            $this->db->execute(
                'UPDATE assessments SET grading_scale_id=? WHERE id=? AND tenant_id=?',
                [$scaleId, $assessmentId, $this->tenantManager->tenantId()]
            );
            return $scaleId;
        }
        return null;
    }

    public function approveMarkSheet(int $assessmentId, int $userId): void
    {
        $this->assertActor($userId);
        $assessment = $this->db->queryOne(
            'SELECT class_id FROM assessments WHERE id=? AND tenant_id=?',
            [$assessmentId, $this->tenantManager->tenantId()]
        );
        if (!$assessment) throw new \InvalidArgumentException('Assessment not found.');
        $submission = $this->db->queryOne(
            'SELECT status FROM assessment_submissions WHERE tenant_id=? AND assessment_id=? AND class_id=?',
            [$this->tenantManager->tenantId(), $assessmentId, $assessment['class_id']]
        );
        if (!$submission || $submission['status'] !== 'Submitted') {
            throw new \InvalidArgumentException('Only submitted mark sheets can be approved.');
        }
        $this->db->beginTransaction();
        try {
            $this->db->execute("UPDATE assessment_submissions SET status='Approved', approved_by_user_id=?, approved_at=NOW() WHERE tenant_id=? AND assessment_id=? AND class_id=?", [$userId,$this->tenantManager->tenantId(),$assessmentId,$assessment['class_id']]);
            $this->db->execute("INSERT INTO assessment_workflow_audit (tenant_id,assessment_id,actor_user_id,action,details) VALUES (?,?,?,'approved',?)", [$this->tenantManager->tenantId(),$assessmentId,$userId,'Results approved']);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollback();
            throw $e;
        }
    }

    public function setMarkSheetLocked(int $assessmentId, int $userId, bool $locked): void
    {
        $this->assertActor($userId);
        $assessment = $this->db->queryOne(
            'SELECT class_id FROM assessments WHERE id=? AND tenant_id=?',
            [$assessmentId, $this->tenantManager->tenantId()]
        );
        if (!$assessment) throw new \InvalidArgumentException('Assessment not found.');
        $status = $locked ? 'Locked' : 'Draft';
        $this->db->beginTransaction();
        try {
            $this->db->execute('UPDATE assessments SET is_locked=?, locked_at=?, locked_by=NULL WHERE id=? AND tenant_id=?', [$locked ? 1 : 0, $locked ? date('Y-m-d H:i:s') : null, $assessmentId, $this->tenantManager->tenantId()]);
            $this->db->execute('UPDATE assessment_submissions SET status=?, approved_by_user_id=IF(?=0,NULL,approved_by_user_id), approved_at=IF(?=0,NULL,approved_at) WHERE tenant_id=? AND assessment_id=? AND class_id=?', [$status,$locked?1:0,$locked?1:0,$this->tenantManager->tenantId(),$assessmentId,$assessment['class_id']]);
            $action = $locked ? 'locked' : 'unlocked';
            $this->db->execute('INSERT INTO assessment_workflow_audit (tenant_id,assessment_id,actor_user_id,action,details) VALUES (?,?,?,?,?)', [$this->tenantManager->tenantId(),$assessmentId,$userId,$action,$locked?'Results locked':'Results reopened for correction']);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollback();
            throw $e;
        }
    }

    public function setMarkSheetsLocked(array $assessmentIds, int $userId, bool $locked): void
    {
        $this->assertActor($userId);
        $assessmentIds = array_values(array_unique(array_filter(
            array_map('intval', $assessmentIds),
            static fn(int $id): bool => $id > 0
        )));
        if (!$assessmentIds) throw new \InvalidArgumentException('No assessments were selected.');

        $sheets = $this->db->query(
            "SELECT a.id, a.class_id, a.is_locked, submission.status
             FROM assessments a
             LEFT JOIN assessment_submissions submission
               ON submission.assessment_id=a.id AND submission.class_id=a.class_id AND submission.tenant_id=a.tenant_id
             WHERE a.tenant_id=? AND a.id IN (" . implode(',', array_fill(0, count($assessmentIds), '?')) . ')',
            array_merge([$this->tenantManager->tenantId()], $assessmentIds)
        );
        if (count($sheets) !== count($assessmentIds)) {
            throw new \InvalidArgumentException('One or more assessments could not be found.');
        }
        foreach ($sheets as $sheet) {
            $status = (string)($sheet['status'] ?? '');
            $isSheetLocked = !empty($sheet['is_locked']) || $status === 'Locked';
            if (!$locked && !$isSheetLocked) {
                throw new \InvalidArgumentException('Only fully locked mark sheets can be reopened.');
            }
        }

        $status = $locked ? 'Locked' : 'Draft';
        $action = $locked ? 'locked' : 'unlocked';
        $details = $locked ? 'Results locked' : 'Results reopened for correction';
        $this->db->beginTransaction();
        try {
            foreach ($sheets as $sheet) {
                $assessmentId = (int)$sheet['id'];
                $classId = (int)$sheet['class_id'];
                $this->db->execute(
                    'UPDATE assessments SET is_locked=?, locked_at=?, locked_by=NULL WHERE id=? AND tenant_id=?',
                    [$locked ? 1 : 0, $locked ? date('Y-m-d H:i:s') : null, $assessmentId, $this->tenantManager->tenantId()]
                );
                $this->db->execute(
                    'UPDATE assessment_submissions
                     SET status=?, approved_by_user_id=IF(?=0,NULL,approved_by_user_id),
                         approved_at=IF(?=0,NULL,approved_at)
                     WHERE tenant_id=? AND assessment_id=? AND class_id=?',
                    [$status, $locked ? 1 : 0, $locked ? 1 : 0, $this->tenantManager->tenantId(), $assessmentId, $classId]
                );
                $this->db->execute(
                    'INSERT INTO assessment_workflow_audit (tenant_id,assessment_id,actor_user_id,action,details) VALUES (?,?,?,?,?)',
                    [$this->tenantManager->tenantId(), $assessmentId, $userId, $action, $details]
                );
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollback();
            throw $e;
        }
    }

    private function assertActor(int $userId, ?int $teacherId = null): void
    {
        $user = $this->db->queryOne(
            'SELECT id FROM users WHERE id=? AND tenant_id=?',
            [$userId, $this->tenantManager->tenantId()]
        );
        $teacher = $teacherId === null
            ? true
            : $this->db->queryOne(
                'SELECT id FROM teachers WHERE id=? AND tenant_id=?',
                [$teacherId, $this->tenantManager->tenantId()]
            );
        if (!$user || !$teacher) {
            throw new \InvalidArgumentException('Assessment actor is not available in this school.');
        }
    }
}
