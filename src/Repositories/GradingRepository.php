<?php

declare(strict_types=1);

namespace E2060\Repositories;

use E2060\Core\Database;
use E2060\Core\TenantManager;
use PDO;

class GradingRepository
{
    public function __construct(private Database $db, private TenantManager $tenantManager)
    {
    }

    /**
     * Get all grading scales
     */
    public function allScales(): array
    {
        return $this->db->query(
            'SELECT * FROM grading_scales WHERE tenant_id=? AND is_active = TRUE ORDER BY name',
            [$this->tenantManager->tenantId()]
        );
    }

    /**
     * Get grading scale by ID
     */
    public function findScale(int $id): ?array
    {
        $result = $this->db->queryOne(
            'SELECT * FROM grading_scales WHERE id = ? AND tenant_id=? AND is_active = TRUE',
            [$id, $this->tenantManager->tenantId()]
        );
        
        return $result ?: null;
    }

    public function updateScale(int $id, array $data): bool
    {
        return $this->db->execute(
            'UPDATE grading_scales SET name=?,description=?,scale_type=?,grade_level=?,assessment_type=?,academic_year=?,is_active=? WHERE id=? AND tenant_id=?',
            [$data['name'], $data['description'], $data['scale_type'], $data['grade_level'], $data['assessment_type'], $data['academic_year'], $data['is_active'], $id, $this->tenantManager->tenantId()]
        ) > 0;
    }

    /** Retire a scale while retaining its ranges for historical records. */
    public function deactivateScale(int $id): bool
    {
        return $this->db->execute('UPDATE grading_scales SET is_active=0 WHERE id=? AND tenant_id=? AND is_active=1', [$id, $this->tenantManager->tenantId()]) > 0;
    }

    /**
     * Get grading scale ranges
     */
    public function getScaleRanges(int $scaleId): array
    {
        return $this->db->query(
            'SELECT * FROM grading_scale_ranges WHERE grading_scale_id = ? AND tenant_id=? ORDER BY min_score DESC',
            [$scaleId, $this->tenantManager->tenantId()]
        );
    }

    /**
     * Get grade for a score based on scale
     */
    public function getGradeForScore(int $scaleId, float $score): ?array
    {
        $result = $this->db->queryOne(
            'SELECT * FROM grading_scale_ranges 
             WHERE grading_scale_id = ? AND tenant_id=? AND ? BETWEEN min_score AND max_score',
            [$scaleId, $this->tenantManager->tenantId(), $score]
        );
        
        return $result ?: null;
    }

    /**
     * Record student mark
     */
    public function recordMark(int $assessmentId, int $studentId, float $score, int $markedByTeacherId): int
    {
        $this->assertTeacher($markedByTeacherId);
        // Get assessment details
        $assessment = $this->db->queryOne(
            'SELECT a.grading_scale_id, a.max_score
             FROM assessments a
             JOIN classes c ON c.id=a.class_id AND c.tenant_id=a.tenant_id
             JOIN students s ON s.id=? AND s.tenant_id=a.tenant_id
                           AND s.grade_id=c.grade_id AND s.stream_id=c.stream_id
             WHERE a.id = ? AND a.tenant_id=?',
            [$studentId, $assessmentId, $this->tenantManager->tenantId()]
        );
        if (!$assessment) {
            throw new \InvalidArgumentException('Assessment or student is not available in this school.');
        }

        $gradeCode = null;
        
        if ($assessment && $assessment['grading_scale_id']) {
            $gradeInfo = $this->getGradeForScore($assessment['grading_scale_id'], $score);
            if ($gradeInfo) {
                $gradeCode = $gradeInfo['grade_code'];
            }
        }

        $this->db->query(
            'INSERT INTO student_marks (tenant_id, assessment_id, student_id, score, grade_code, is_marked, marked_by, marked_at)
             VALUES (?, ?, ?, ?, ?, TRUE, ?, NOW())
             ON DUPLICATE KEY UPDATE score = ?, grade_code = ?, is_marked = TRUE, marked_by = ?, marked_at = NOW()',
            [$this->tenantManager->tenantId(), $assessmentId, $studentId, $score, $gradeCode, $markedByTeacherId, $score, $gradeCode, $markedByTeacherId]
        );

        return (int)$this->db->getConnection()->lastInsertId();
    }

    /**
     * Get student mark for assessment
     */
    public function getStudentMark(int $assessmentId, int $studentId): ?array
    {
        $result = $this->db->queryOne(
            'SELECT * FROM student_marks WHERE assessment_id = ? AND student_id = ? AND tenant_id=?',
            [$assessmentId, $studentId, $this->tenantManager->tenantId()]
        );
        
        return $result ?: null;
    }

    /**
     * Get all marks for an assessment
     */
    public function getAssessmentMarks(int $assessmentId): array
    {
        return $this->db->query(
            'SELECT sm.*, s.admission_number, s.first_name, s.last_name
             FROM student_marks sm
             INNER JOIN students s ON sm.student_id = s.id AND s.tenant_id=sm.tenant_id
             INNER JOIN assessments a ON a.id=sm.assessment_id AND a.tenant_id=sm.tenant_id
             WHERE sm.assessment_id = ? AND sm.tenant_id=?
             ORDER BY s.first_name, s.last_name',
            [$assessmentId, $this->tenantManager->tenantId()]
        );
    }

    /**
     * Calculate term grade
     */
    public function calculateTermGrade(int $studentId, int $subjectId, int $classId, string $academicYear, int $term): array
    {
        // Get all assessments for this subject/class in this term
        $assessments = $this->db->query(
            'SELECT a.id, a.max_score, at.weight_percentage
             FROM assessments a
             INNER JOIN assessment_types at ON a.assessment_type_id = at.id AND at.tenant_id=a.tenant_id
             JOIN classes c ON c.id=a.class_id AND c.tenant_id=a.tenant_id
             JOIN students s ON s.id=? AND s.tenant_id=a.tenant_id
                           AND s.grade_id=c.grade_id AND s.stream_id=c.stream_id
             WHERE a.tenant_id=? AND a.class_id = ? AND a.subject_id = ? AND a.academic_year = ? AND a.term = ?',
            [$studentId, $this->tenantManager->tenantId(), $classId, $subjectId, $academicYear, $term]
        );

        $totalScore = 0;
        $totalWeight = 0;
        $allMarked = true;

        foreach ($assessments as $assessment) {
            $mark = $this->getStudentMark($assessment['id'], $studentId);
            
            if ($mark && $mark['is_marked'] && empty($mark['special_code']) && $assessment['max_score'] && $mark['score'] !== null) {
                // Percentages are saved at entry time, so term calculations remain
                // correct if a mark sheet is later adjusted or uses a non-100 maximum.
                $percentage = $mark['percentage'] !== null
                    ? (float)$mark['percentage']
                    : ((float)$mark['score'] / (float)$assessment['max_score']) * 100;
                $weightedScore = $percentage * ((float)$assessment['weight_percentage'] / 100);
                $totalScore += $weightedScore;
                $totalWeight += $assessment['weight_percentage'];
            } else {
                // X/Y entries are recorded but do not represent numeric achievement.
                $allMarked = false;
            }
        }

        $finalScore = $totalWeight > 0 ? $totalScore / ($totalWeight / 100) : 0;

        return [
            'total_score' => $finalScore,
            'weighted_score' => $finalScore,
            'all_marked' => $allMarked,
            'assessments_count' => count($assessments),
        ];
    }

    /**
     * Save term grade
     */
    public function saveTermGrade(array $data): int
    {
        $tenantId = $this->tenantManager->tenantId();
        $scope = $this->db->queryOne(
            'SELECT c.id FROM classes c
             JOIN students s ON s.id=? AND s.tenant_id=c.tenant_id
             JOIN subjects sub ON sub.id=? AND sub.tenant_id=c.tenant_id
             WHERE c.id=? AND c.subject_id=? AND c.tenant_id=?
               AND s.grade_id=c.grade_id AND s.stream_id=c.stream_id',
            [
                (int)($data['student_id'] ?? 0),
                (int)($data['subject_id'] ?? 0),
                (int)($data['class_id'] ?? 0),
                (int)($data['subject_id'] ?? 0),
                $tenantId,
            ]
        );
        if (!$scope) {
            throw new \InvalidArgumentException('Term grade student, subject, or class is outside this school.');
        }
        $this->db->query(
            'INSERT INTO term_grades (tenant_id, student_id, subject_id, class_id, academic_year, term,
             total_score, weighted_score, grade_code, grade_name, position_in_class, 
             position_in_grade, remarks, grading_scale_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE total_score = ?, weighted_score = ?, grade_code = ?, 
             grade_name = ?, updated_at = NOW()',
            [
                $tenantId,
                $data['student_id'] ?? null,
                $data['subject_id'] ?? null,
                $data['class_id'] ?? null,
                $data['academic_year'] ?? null,
                $data['term'] ?? null,
                $data['total_score'] ?? 0,
                $data['weighted_score'] ?? 0,
                $data['grade_code'] ?? null,
                $data['grade_name'] ?? null,
                $data['position_in_class'] ?? null,
                $data['position_in_grade'] ?? null,
                $data['remarks'] ?? null,
                $data['grading_scale_id'] ?? null,
                $data['total_score'] ?? 0,
                $data['weighted_score'] ?? 0,
                $data['grade_code'] ?? null,
                $data['grade_name'] ?? null,
            ]
        );

        return (int)$this->db->getConnection()->lastInsertId();
    }

    /**
     * Get term grade
     */
    public function getTermGrade(int $studentId, int $subjectId, int $classId, string $academicYear, int $term): ?array
    {
        $result = $this->db->queryOne(
            'SELECT tg.* FROM term_grades tg
             JOIN students s ON s.id=tg.student_id
             JOIN classes c ON c.id=tg.class_id AND c.tenant_id=s.tenant_id
             JOIN subjects sub ON sub.id=tg.subject_id AND sub.tenant_id=s.tenant_id
             WHERE s.tenant_id=? AND tg.tenant_id=? AND tg.student_id = ? AND tg.subject_id = ? AND tg.class_id = ?
               AND tg.academic_year = ? AND tg.term = ?',
            [$this->tenantManager->tenantId(), $this->tenantManager->tenantId(), $studentId, $subjectId, $classId, $academicYear, $term]
        );
        
        return $result ?: null;
    }

    public function getClassTermGrades(int $classId, string $academicYear, int $term): array
    {
        return $this->db->query(
            'SELECT tg.student_id, tg.total_score, tg.grade_code, tg.grade_name
             FROM term_grades tg
             JOIN classes c ON c.id=tg.class_id
             JOIN students s ON s.id=tg.student_id AND s.tenant_id=c.tenant_id
             WHERE c.tenant_id=? AND tg.tenant_id=? AND tg.class_id = ? AND tg.academic_year = ? AND tg.term = ?',
            [$this->tenantManager->tenantId(), $this->tenantManager->tenantId(), $classId, $academicYear, $term]
        );
    }

    /**
     * Get student performance
     */
    public function getStudentPerformance(int $studentId, int $subjectId, string $academicYear, int $term): ?array
    {
        $result = $this->db->queryOne(
            'SELECT sp.* FROM student_performance sp
             JOIN students s ON s.id=sp.student_id
             JOIN subjects sub ON sub.id=sp.subject_id AND sub.tenant_id=s.tenant_id
             WHERE s.tenant_id=? AND sp.tenant_id=? AND sp.student_id = ? AND sp.subject_id = ? AND sp.academic_year = ? AND sp.term = ?',
            [$this->tenantManager->tenantId(), $this->tenantManager->tenantId(), $studentId, $subjectId, $academicYear, $term]
        );
        
        return $result ?: null;
    }

    /**
     * Save or update performance record
     */
    public function savePerformance(array $data): int
    {
        $scope = $this->db->queryOne(
            'SELECT s.id FROM students s JOIN subjects sub ON sub.id=? AND sub.tenant_id=s.tenant_id
             WHERE s.id=? AND s.tenant_id=? AND s.deleted_at IS NULL',
            [
                (int)($data['subject_id'] ?? 0),
                (int)($data['student_id'] ?? 0),
                $this->tenantManager->tenantId(),
            ]
        );
        if (!$scope) {
            throw new \InvalidArgumentException('Performance student or subject is outside this school.');
        }
        $this->db->query(
            'INSERT INTO student_performance (tenant_id, student_id, subject_id, academic_year, term,
             average_score, progress_status, trend, strength, weakness, teacher_comments,
             needs_intervention, intervention_type, updated_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE average_score = ?, progress_status = ?, trend = ?,
             strength = ?, weakness = ?, teacher_comments = ?, needs_intervention = ?,
             intervention_type = ?, updated_by = ?, updated_at = NOW()',
            [
                $this->tenantManager->tenantId(),
                $data['student_id'] ?? null,
                $data['subject_id'] ?? null,
                $data['academic_year'] ?? null,
                $data['term'] ?? null,
                $data['average_score'] ?? 0,
                $data['progress_status'] ?? null,
                $data['trend'] ?? null,
                $data['strength'] ?? null,
                $data['weakness'] ?? null,
                $data['teacher_comments'] ?? null,
                $data['needs_intervention'] ?? false,
                $data['intervention_type'] ?? null,
                $data['updated_by'] ?? null,
                $data['average_score'] ?? 0,
                $data['progress_status'] ?? null,
                $data['trend'] ?? null,
                $data['strength'] ?? null,
                $data['weakness'] ?? null,
                $data['teacher_comments'] ?? null,
                $data['needs_intervention'] ?? false,
                $data['intervention_type'] ?? null,
                $data['updated_by'] ?? null,
            ]
        );

        return (int)$this->db->getConnection()->lastInsertId();
    }

    /**
     * Get grading scales filtered by grade level and assessment type
     */
    public function getScalesByLevelAndType(int $gradeLevel, string $assessmentType, string $academicYear): array
    {
        return $this->db->query(
            'SELECT * FROM grading_scales 
             WHERE tenant_id=? AND grade_level = ? AND assessment_type = ? AND academic_year = ? AND is_active = TRUE
             ORDER BY name',
            [$this->tenantManager->tenantId(), $gradeLevel, $assessmentType, $academicYear]
        );
    }

    /**
     * Record mark with audit logging
     */
    public function recordMarkWithAudit(int $assessmentId, int $studentId, float $score, int $markedByTeacherId, array $auditData = []): int
    {
        $this->assertTeacher($markedByTeacherId);
        $assessment = $this->db->queryOne(
            'SELECT a.grading_scale_id, a.max_score
             FROM assessments a
             JOIN classes c ON c.id=a.class_id AND c.tenant_id=a.tenant_id
             JOIN students s ON s.id=? AND s.tenant_id=a.tenant_id
                           AND s.grade_id=c.grade_id AND s.stream_id=c.stream_id
             WHERE a.id = ? AND a.tenant_id=?',
            [$studentId, $assessmentId, $this->tenantManager->tenantId()]
        );
        if (!$assessment) {
            throw new \InvalidArgumentException('Assessment or student is not available in this school.');
        }

        $gradeCode = null;
        $performanceLevel = null;
        $percentage = 0;

        if ($assessment && $assessment['grading_scale_id'] && (float)($assessment['max_score'] ?? 0) > 0) {
            $percentage = ($score / (float)$assessment['max_score']) * 100;
            $gradeInfo = $this->getGradeForScore($assessment['grading_scale_id'], $percentage);
            if ($gradeInfo) {
                $gradeCode = $gradeInfo['grade_code'];
                $performanceLevel = $gradeInfo['grade_name'];
            }
        }

        // Get old value for audit
        $oldMark = $this->getStudentMark($assessmentId, $studentId);
        $oldValue = $oldMark ? json_encode(['score' => $oldMark['score'], 'grade' => $oldMark['grade_code']]) : null;

        $this->db->query(
            'INSERT INTO student_marks (tenant_id, assessment_id, student_id, score, percentage, grade_code,
             performance_level, teacher_comment, is_marked, marked_by, marked_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, TRUE, ?, NOW())
             ON DUPLICATE KEY UPDATE score = ?, percentage = ?, grade_code = ?, performance_level = ?, 
             is_marked = TRUE, marked_by = ?, marked_at = NOW()',
            [
                $this->tenantManager->tenantId(), $assessmentId, $studentId, $score, $percentage, $gradeCode, $performanceLevel,
                $auditData['comment'] ?? null, $markedByTeacherId,
                $score, $percentage, $gradeCode, $performanceLevel, $markedByTeacherId
            ]
        );

        // Log to audit
        $newValue = json_encode(['score' => $score, 'grade' => $gradeCode, 'percentage' => $percentage]);
        $this->db->query(
            'INSERT INTO grading_audit_logs (tenant_id, assessment_id, student_id, action, old_value, new_value,
             changed_by, ip_address, user_agent) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $this->tenantManager->tenantId(),
                $assessmentId, $studentId, 'mark_entered', $oldValue, $newValue, $markedByTeacherId,
                $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]
        );

        return (int)$this->db->getConnection()->lastInsertId();
    }

    /**
     * Create or update assessment submission status
     */
    public function saveSubmission(int $assessmentId, int $classId, ?int $teacherId, int $userId, string $status, array $stats): int
    {
        $this->assertAssessmentClass($assessmentId, $classId, $teacherId, $userId);
        $this->db->query(
            "INSERT INTO assessment_submissions (tenant_id, assessment_id, class_id, submitted_by, status,
             submitted_by_user_id, submitted_count, total_marks_entered, total_students)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE status = ?, submitted_count = ?, total_marks_entered = ?, 
             total_students = ?, submitted_by = ?, submitted_by_user_id = ?, submitted_at = IF(?='Submitted', NOW(), submitted_at)",
            [
                $this->tenantManager->tenantId(), $assessmentId, $classId, $teacherId, $status, $userId,
                $stats['marked'] ?? 0, $stats['marked'] ?? 0, $stats['total'] ?? 0,
                $status, $stats['marked'] ?? 0, $stats['marked'] ?? 0, $stats['total'] ?? 0,
                $teacherId, $userId, $status
            ]
        );

        return (int)$this->db->getConnection()->lastInsertId();
    }

    /** Persist mark entry as immediately approved, without an approval queue. */
    public function saveApprovedSubmission(int $assessmentId, int $classId, ?int $teacherId, int $userId, array $stats): int
    {
        $this->assertAssessmentClass($assessmentId, $classId, $teacherId, $userId);
        $marked = (int)($stats['marked'] ?? 0);
        $total = (int)($stats['total'] ?? 0);
        $this->db->execute(
            "INSERT INTO assessment_submissions
                (tenant_id, assessment_id, class_id, submitted_by, submitted_at, status, submitted_by_user_id,
                 submitted_count, total_marks_entered, total_students, approved_by_user_id, approved_at)
             VALUES (?, ?, ?, ?, NOW(), 'Approved', ?, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE submitted_by=VALUES(submitted_by), submitted_at=NOW(), status='Approved',
                 submitted_by_user_id=VALUES(submitted_by_user_id), submitted_count=VALUES(submitted_count),
                 total_marks_entered=VALUES(total_marks_entered), total_students=VALUES(total_students),
                 approved_by_user_id=VALUES(approved_by_user_id), approved_at=NOW(), rejection_reason=NULL",
            [$this->tenantManager->tenantId(), $assessmentId, $classId, $teacherId, $userId, $marked, $marked, $total, $userId]
        );
        return (int)$this->db->getConnection()->lastInsertId();
    }

    /** Save one assessment's maximum marks and its spreadsheet-entered marks atomically. */
    public function saveAssessmentMarks(
        int $assessmentId,
        int $maxScore,
        array $marks,
        array $comments,
        array $allowedStudentIds,
        int $actorUserId,
        ?int $teacherId
    ): array {
        if ($maxScore < 1 || $maxScore > 10000) {
            throw new \InvalidArgumentException('Maximum marks must be between 1 and 10,000.');
        }
        $assessment = $this->db->queryOne(
            'SELECT a.grading_scale_id, a.is_locked, a.class_id, c.grade_id, c.stream_id
             FROM assessments a
             JOIN classes c ON c.id=a.class_id AND c.tenant_id=a.tenant_id
             WHERE a.id=? AND a.tenant_id=?',
            [$assessmentId, $this->tenantManager->tenantId()]
        );
        if (!$assessment) throw new \InvalidArgumentException('Assessment not found.');
        if (!empty($assessment['is_locked'])) throw new \RuntimeException('This result set is locked.');
        $this->assertUser($actorUserId);
        if ($teacherId !== null) {
            $this->assertTeacher($teacherId);
        }

        $allowedStudentIds = array_values(array_unique(array_filter(array_map('intval', $allowedStudentIds), static fn(int $id): bool => $id > 0)));
        if ($allowedStudentIds) {
            $marks = implode(',', array_fill(0, count($allowedStudentIds), '?'));
            $validStudents = $this->db->query(
                "SELECT id FROM students
                 WHERE tenant_id=? AND grade_id=? AND stream_id=? AND deleted_at IS NULL AND id IN ($marks)",
                array_merge(
                    [$this->tenantManager->tenantId(), (int)$assessment['grade_id'], (int)$assessment['stream_id']],
                    $allowedStudentIds
                )
            );
            if (count($validStudents) !== count($allowedStudentIds)) {
                throw new \InvalidArgumentException('One or more selected students are outside this assessment class.');
            }
        }
        $allowed = array_fill_keys($allowedStudentIds, true);
        $counts = ['marked'=>0,'numeric'=>0,'missing'=>0,'irregularities'=>0,'total'=>count($allowedStudentIds)];
        $this->db->beginTransaction();
        try {
            $this->db->execute('UPDATE assessments SET max_score=? WHERE id=? AND tenant_id=?', [$maxScore, $assessmentId, $this->tenantManager->tenantId()]);
            foreach ($marks as $studentId => $rawValue) {
                $studentId = (int)$studentId;
                if (!isset($allowed[$studentId])) {
                    throw new \InvalidArgumentException('A mark was submitted for a student outside this class.');
                }
                $value = strtoupper(trim((string)$rawValue));
                if ($value === '') continue;

                $specialCode = null;
                $score = null;
                $percentage = null;
                $gradeCode = null;
                $performanceLevel = null;
                if (in_array($value, ['X','Y'], true)) {
                    $specialCode = $value;
                    $counts[$value === 'X' ? 'missing' : 'irregularities']++;
                } else {
                    if (!is_numeric($value)) throw new \InvalidArgumentException('Marks must be numeric or the special code X or Y.');
                    $score = (float)$value;
                    if ($score < 0) throw new \InvalidArgumentException('Marks cannot be negative.');
                    if ($score > $maxScore) throw new \InvalidArgumentException("No. A mark cannot exceed the maximum of {$maxScore}.");
                    $percentage = round(($score / $maxScore) * 100, 2);
                    $counts['numeric']++;
                    if (!empty($assessment['grading_scale_id'])) {
                        $gradeInfo = $this->getGradeForScore((int)$assessment['grading_scale_id'], $percentage);
                        if ($gradeInfo) {
                            $gradeCode = $gradeInfo['grade_code'];
                            $performanceLevel = $gradeInfo['grade_name'];
                        }
                    }
                }

                $comment = trim((string)($comments[$studentId] ?? ''));
                $old = $this->getStudentMark($assessmentId, $studentId);
                $oldValue = $old ? json_encode([
                    'score'=>$old['score'] ?? null,'special_code'=>$old['special_code'] ?? null,
                    'comment'=>$old['teacher_comment'] ?? null,'grade_code'=>$old['grade_code'] ?? null,
                ], JSON_UNESCAPED_UNICODE) : null;
                $newValue = json_encode([
                    'score'=>$score,'special_code'=>$specialCode,'comment'=>$comment ?: null,
                    'percentage'=>$percentage,'grade_code'=>$gradeCode,
                ], JSON_UNESCAPED_UNICODE);

                $this->db->execute(
                    'INSERT INTO student_marks (tenant_id, assessment_id, student_id, score, percentage, grade_code, performance_level, teacher_comment, special_code, is_missing, is_irregular, is_marked, marked_by, marked_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, NOW())
                     ON DUPLICATE KEY UPDATE score=VALUES(score), percentage=VALUES(percentage), grade_code=VALUES(grade_code), performance_level=VALUES(performance_level), teacher_comment=VALUES(teacher_comment), special_code=VALUES(special_code), is_missing=VALUES(is_missing), is_irregular=VALUES(is_irregular), is_marked=1, marked_by=VALUES(marked_by), marked_at=NOW()',
                    [$this->tenantManager->tenantId(),$assessmentId,$studentId,$score,$percentage,$gradeCode,$performanceLevel,$comment ?: null,$specialCode,$specialCode==='X'?1:0,$specialCode==='Y'?1:0,$teacherId]
                );
                $this->db->execute(
                    'INSERT INTO assessment_mark_history (tenant_id, assessment_id, student_id, actor_user_id, action, old_value, new_value, reason) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$this->tenantManager->tenantId(),$assessmentId,$studentId,$actorUserId,$old?'corrected':'entered',$oldValue,$newValue,$specialCode==='Y' ? ($comment ?: null) : null]
                );
                $counts['marked']++;
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollback();
            throw $e;
        }
        return $counts;
    }

    /**
     * Get submission status for assessment
     */
    public function getSubmissionStatus(int $assessmentId, int $classId): ?array
    {
        return $this->db->queryOne(
            'SELECT submission.* FROM assessment_submissions submission
             JOIN assessments a ON a.id=submission.assessment_id AND a.tenant_id=?
             WHERE submission.tenant_id=? AND submission.assessment_id = ? AND submission.class_id = ?',
            [$this->tenantManager->tenantId(), $assessmentId, $classId]
        );
    }

    /**
     * Lock assessment (prevent further editing)
     */
    public function lockAssessment(int $assessmentId, int $lockedByTeacherId): void
    {
        $this->assertTeacher($lockedByTeacherId);
        $this->db->query(
            'UPDATE assessments SET is_locked = TRUE, locked_at = NOW(), locked_by = ? WHERE id = ? AND tenant_id=?',
            [$lockedByTeacherId, $assessmentId, $this->tenantManager->tenantId()]
        );
    }

    /**
     * Unlock assessment
     */
    public function unlockAssessment(int $assessmentId): void
    {
        $this->db->query(
            'UPDATE assessments SET is_locked = FALSE, locked_at = NULL, locked_by = NULL WHERE id = ? AND tenant_id=?',
            [$assessmentId, $this->tenantManager->tenantId()]
        );
    }

    /**
     * Get assessment marks with performance analysis
     */
    public function getAssessmentMarksWithAnalysis(int $assessmentId): array
    {
        $marks = $this->db->query(
            'SELECT sm.*, s.admission_number, s.first_name, s.last_name, 
             s.second_name, a.max_score
             FROM student_marks sm
             INNER JOIN students s ON sm.student_id = s.id AND s.tenant_id=sm.tenant_id
             INNER JOIN assessments a ON sm.assessment_id = a.id AND a.tenant_id=sm.tenant_id
             WHERE sm.assessment_id = ? AND sm.tenant_id=?
             ORDER BY s.first_name, s.last_name',
            [$assessmentId, $this->tenantManager->tenantId()]
        );

        $stats = [
            'marked' => 0,
            'unmarked' => 0,
            'total' => count($marks),
            'average' => 0,
            'highest' => 0,
            'lowest' => 100,
            'grade_distribution' => []
        ];

        $totalScore = 0;
        foreach ($marks as $mark) {
            if ($mark['is_marked'] && empty($mark['special_code']) && $mark['percentage'] !== null) {
                $stats['marked']++;
                $totalScore += (float)$mark['percentage'];
                $stats['highest'] = max($stats['highest'], (float)$mark['percentage']);
                $stats['lowest'] = min($stats['lowest'], (float)$mark['percentage']);
                
                $grade = $mark['grade_code'] ?? 'N/A';
                $stats['grade_distribution'][$grade] = ($stats['grade_distribution'][$grade] ?? 0) + 1;
            } elseif (empty($mark['is_marked'])) {
                $stats['unmarked']++;
            }
        }

        if ($stats['marked'] > 0) {
            $stats['average'] = round($totalScore / $stats['marked'], 2);
        }

        return ['marks' => $marks, 'stats' => $stats];
    }

    /**
     * Get audit logs for grading changes
     */
    public function getAuditLogs(int $assessmentId, int $limit = 100, int $offset = 0): array
    {
        return $this->db->query(
            'SELECT gal.*, t.user_id, u.name as changed_by_name, s.admission_number, s.first_name, s.last_name
             FROM grading_audit_logs gal
             JOIN assessments a ON a.id=gal.assessment_id AND a.tenant_id=?
             LEFT JOIN teachers t ON gal.changed_by = t.id AND t.tenant_id=a.tenant_id
             LEFT JOIN users u ON t.user_id = u.id AND u.tenant_id=a.tenant_id
             LEFT JOIN students s ON gal.student_id = s.id AND s.tenant_id=a.tenant_id
             WHERE gal.tenant_id=? AND gal.assessment_id = ?
             ORDER BY gal.created_at DESC
             LIMIT ? OFFSET ?',
            [$this->tenantManager->tenantId(), $this->tenantManager->tenantId(), $assessmentId, $limit, $offset]
        );
    }

    /**
     * Get class performance summary
     */
    public function getClassPerformanceSummary(int $classId, string $academicYear, int $term): array
    {
        return $this->db->query(
            'SELECT s.id, s.admission_number, s.first_name, s.last_name, s.second_name,
             AVG(tg.total_score) as average_score, GROUP_CONCAT(DISTINCT tg.grade_code) as grades
             FROM students s
             JOIN classes c ON c.id=? AND c.tenant_id=s.tenant_id
             LEFT JOIN term_grades tg ON s.id = tg.student_id AND tg.class_id=c.id
             WHERE s.tenant_id=? AND tg.academic_year = ? AND tg.term = ?
             GROUP BY s.id
             ORDER BY average_score DESC',
            [$classId, $this->tenantManager->tenantId(), $academicYear, $term]
        );
    }

    /**
     * Export marks to array (for Excel)
     */
    public function exportMarksForExcel(int $assessmentId): array
    {
        $marks = $this->getAssessmentMarks($assessmentId);
        $export = [];

        foreach ($marks as $mark) {
            $export[] = [
                'admission_number' => $mark['admission_number'],
                'learner_name' => trim($mark['first_name'] . ' ' . ($mark['last_name'] ?? '')),
                'marks' => $mark['score'] ?? '',
                'percentage' => $mark['percentage'] ?? '',
                'grade' => $mark['grade_code'] ?? '',
                'performance_level' => $mark['performance_level'] ?? '',
                'comment' => $mark['teacher_comment'] ?? '',
            ];
        }

        return $export;
    }

    /**
     * Bulk import marks from array
     */
    public function bulkImportMarks(int $assessmentId, array $marksData, int $importedByTeacherId): array
    {
        $results = ['success' => 0, 'failed' => 0, 'errors' => []];

        foreach ($marksData as $idx => $row) {
            try {
                $studentId = $this->db->queryOne(
                    'SELECT s.id FROM students s
                     JOIN assessments a ON a.id=? AND a.tenant_id=s.tenant_id
                     JOIN classes c ON c.id=a.class_id AND c.tenant_id=a.tenant_id
                     WHERE s.admission_number=? AND s.tenant_id=a.tenant_id
                       AND s.grade_id=c.grade_id AND s.stream_id=c.stream_id',
                    [$assessmentId, $row['admission_number']]
                );

                if (!$studentId) {
                    $results['failed']++;
                    $results['errors'][] = "Row " . ($idx + 1) . ": Student not found";
                    continue;
                }

                $this->recordMarkWithAudit(
                    $assessmentId,
                    $studentId['id'],
                    (float)$row['marks'],
                    $importedByTeacherId,
                    ['comment' => $row['comment'] ?? null]
                );
                $results['success']++;
            } catch (\Exception $e) {
                $results['failed']++;
                $results['errors'][] = "Row " . ($idx + 1) . ": " . $e->getMessage();
            }
        }

        return $results;
    }

    private function assertAssessmentClass(int $assessmentId, int $classId, ?int $teacherId, int $userId): void
    {
        $scope = $this->db->queryOne(
            'SELECT a.id FROM assessments a
             JOIN classes c ON c.id=a.class_id AND c.tenant_id=a.tenant_id
             WHERE a.id=? AND c.id=? AND a.tenant_id=?',
            [$assessmentId, $classId, $this->tenantManager->tenantId()]
        );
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
        if (!$scope || !$user || !$teacher) {
            throw new \InvalidArgumentException('Assessment, class, or actor is not available in this school.');
        }
    }

    private function assertTeacher(int $teacherId): void
    {
        $teacher = $this->db->queryOne(
            'SELECT id FROM teachers WHERE id=? AND tenant_id=?',
            [$teacherId, $this->tenantManager->tenantId()]
        );
        if (!$teacher) {
            throw new \InvalidArgumentException('Teacher is not available in this school.');
        }
    }

    private function assertUser(int $userId): void
    {
        $user = $this->db->queryOne(
            'SELECT id FROM users WHERE id=? AND tenant_id=?',
            [$userId, $this->tenantManager->tenantId()]
        );
        if (!$user) {
            throw new \InvalidArgumentException('User is not available in this school.');
        }
    }
}
