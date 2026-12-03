<?php

declare(strict_types=1);

namespace E2060\Repositories;

use E2060\Core\Database;
use E2060\Core\TenantManager;
use PDO;
use RuntimeException;

class TranscriptRepository
{
    public function __construct(private Database $db, private TenantManager $tenantManager)
    {
    }

    public function getAssessmentReportTypes(): array
    {
        return $this->db->query('SELECT id, name FROM assessment_types WHERE tenant_id=? AND is_active=1 ORDER BY name', [$this->tenantManager->tenantId()]);
    }

    public function getAssessmentReportGrades(): array
    {
        return $this->db->query('SELECT id, name, level FROM grades WHERE tenant_id=? AND is_active=1 ORDER BY level, name', [$this->tenantManager->tenantId()]);
    }

    public function getAssessmentReportStreams(int $gradeId): array
    {
        if ($gradeId < 1) return [];
        return $this->db->query(
            'SELECT id, name FROM streams WHERE grade_id=? AND tenant_id=? AND is_active=1 ORDER BY name',
            [$gradeId, $this->tenantManager->tenantId()]
        );
    }

    public function getAssessmentReportEvents(int $typeId, string $year, int $term, int $gradeId, int $streamId): array
    {
        if ($typeId < 1 || $gradeId < 1 || !in_array($term, [1, 2, 3], true)) return [];
        $streamFilter = $streamId > 0 ? ' AND c.stream_id=?' : '';
        $params = [$typeId, $year, $term, $gradeId, $this->tenantManager->tenantId()];
        if ($streamId > 0) $params[] = $streamId;
        return $this->db->query(
            'SELECT MIN(a.id) AS event_id, a.title, a.assessment_date,
                    COUNT(DISTINCT c.subject_id) AS subject_count
             FROM assessments a
             JOIN classes c ON c.id=a.class_id
             JOIN streams st ON st.id=c.stream_id
             WHERE a.assessment_type_id=? AND a.academic_year=? AND a.term=?
               AND c.grade_id=? AND a.tenant_id=? AND c.tenant_id=a.tenant_id
               AND st.tenant_id=a.tenant_id AND st.is_active=1' . $streamFilter . '
             GROUP BY a.title, a.assessment_date
             ORDER BY a.assessment_date DESC, a.title',
            $params
        );
    }

    public function getAssessmentReportStudents(int $gradeId, int $streamId): array
    {
        if ($gradeId < 1) return [];
        $streamFilter = $streamId > 0 ? ' AND stream_id=?' : '';
        $params = [$gradeId, $this->tenantManager->tenantId()];
        if ($streamId > 0) $params[] = $streamId;
        return $this->db->query(
            "SELECT id, admission_number, first_name, middle_name, last_name, grade_id, stream_id
             FROM students
             WHERE grade_id=? AND tenant_id=?$streamFilter AND status='Active' AND is_active=1 AND deleted_at IS NULL
             ORDER BY last_name, first_name, middle_name",
            $params
        );
    }

    public function getAssessmentReportRows(
        int $typeId,
        string $year,
        int $term,
        int $gradeId,
        int $streamId,
        string $title,
        string $assessmentDate
    ): array {
        $streamFilter = $streamId > 0 ? ' AND c.stream_id=?' : '';
        $params = [$typeId, $year, $term, $gradeId, $title, $assessmentDate, $this->tenantManager->tenantId()];
        if ($streamId > 0) $params[] = $streamId;
        return $this->db->query(
            'SELECT a.id AS assessment_id, c.subject_id, sub.code AS subject_code, sub.name AS subject_name,
                    a.max_score, sm.student_id, sm.score, sm.percentage, sm.grade_code, sm.performance_level,
                    sm.special_code, sm.teacher_comment
             FROM assessments a
             JOIN classes c ON c.id=a.class_id AND c.tenant_id=a.tenant_id
             JOIN subjects sub ON sub.id=c.subject_id AND sub.tenant_id=a.tenant_id
             LEFT JOIN student_marks sm ON sm.assessment_id=a.id AND sm.tenant_id=a.tenant_id AND sm.is_marked=1
             WHERE a.assessment_type_id=? AND a.academic_year=? AND a.term=?
               AND c.grade_id=? AND a.title=? AND a.assessment_date=? AND a.tenant_id=?' . $streamFilter . '
             ORDER BY sub.name, a.id, sm.student_id',
            $params
        );
    }

    /**
     * Get all transcripts for a student
     */
    public function getStudentTranscripts(int $studentId): array
    {
        return $this->db->query(
            'SELECT * FROM academic_transcripts
             WHERE student_id = ? AND tenant_id=?
             ORDER BY academic_year DESC, term DESC',
            [$studentId, $this->tenantManager->tenantId()]
        );
    }

    /**
     * Get specific transcript
     */
    public function find(int $id): ?array
    {
        $result = $this->db->queryOne(
            'SELECT * FROM academic_transcripts WHERE id = ? AND tenant_id=?',
            [$id, $this->tenantManager->tenantId()]
        );
        
        return $result ?: null;
    }

    /**
     * Create transcript
     */
    public function create(array $data): int
    {
        $tenantId = $this->tenantManager->tenantId();
        $studentId = (int)($data['student_id'] ?? 0);
        $student = $this->db->queryOne('SELECT id FROM students WHERE id=? AND tenant_id=?', [$studentId, $tenantId]);
        if (!$student) {
            throw new RuntimeException('Student does not belong to the current tenant.');
        }
        $this->db->query(
            'INSERT INTO academic_transcripts (tenant_id, student_id, transcript_type, academic_year, term,
             overall_grade, overall_score, gpa, rank_in_class, rank_in_grade, total_subjects,
             passed_subjects, failed_subjects, status, comments, generated_by, generated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
            [
                $tenantId,
                $studentId,
                $data['transcript_type'] ?? 'TERM',
                $data['academic_year'] ?? null,
                $data['term'] ?? null,
                $data['overall_grade'] ?? null,
                $data['overall_score'] ?? 0,
                $data['gpa'] ?? 0,
                $data['rank_in_class'] ?? null,
                $data['rank_in_grade'] ?? null,
                $data['total_subjects'] ?? 0,
                $data['passed_subjects'] ?? 0,
                $data['failed_subjects'] ?? 0,
                $data['status'] ?? 'DRAFT',
                $data['comments'] ?? null,
                $data['generated_by'] ?? null,
            ]
        );

        return (int)$this->db->getConnection()->lastInsertId();
    }

    /**
     * Add transcript detail
     */
    public function addDetail(array $data): int
    {
        $tenantId = $this->tenantManager->tenantId();
        $transcriptId = (int)($data['transcript_id'] ?? 0);
        $transcript = $this->db->queryOne(
            'SELECT id FROM academic_transcripts WHERE id=? AND tenant_id=?',
            [$transcriptId, $tenantId]
        );
        if (!$transcript) {
            throw new RuntimeException('Transcript does not belong to the current tenant.');
        }
        $this->db->query(
            'INSERT INTO transcript_details (tenant_id, transcript_id, subject_id, subject_code, subject_name,
             total_score, grade_code, grade_name, position, credit_hours, teacher_name, remarks)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $tenantId,
                $transcriptId,
                $data['subject_id'] ?? null,
                $data['subject_code'] ?? null,
                $data['subject_name'] ?? null,
                $data['total_score'] ?? 0,
                $data['grade_code'] ?? null,
                $data['grade_name'] ?? null,
                $data['position'] ?? null,
                $data['credit_hours'] ?? 1,
                $data['teacher_name'] ?? null,
                $data['remarks'] ?? null,
            ]
        );

        return (int)$this->db->getConnection()->lastInsertId();
    }

    /**
     * Get transcript details
     */
    public function getDetails(int $transcriptId): array
    {
        return $this->db->query(
            'SELECT * FROM transcript_details WHERE transcript_id = ? AND tenant_id=? ORDER BY subject_name',
            [$transcriptId, $this->tenantManager->tenantId()]
        );
    }

    /**
     * Get or create report card
     */
    public function findOrCreateReportCard(int $studentId, string $academicYear, int $term): int
    {
        $existing = $this->db->queryOne(
            'SELECT id FROM report_cards WHERE student_id = ? AND academic_year = ? AND term = ? AND tenant_id=?',
            [$studentId, $academicYear, $term, $this->tenantManager->tenantId()]
        );

        if ($existing) {
            return (int)$existing['id'];
        }

        // Create new report card
        $student = $this->db->queryOne(
            'SELECT stream_id FROM students WHERE id = ? AND tenant_id=?',
            [$studentId, $this->tenantManager->tenantId()]
        );
        if (!$student) {
            throw new RuntimeException('Student does not belong to the current tenant.');
        }

        $this->db->query(
            'INSERT INTO report_cards (tenant_id, student_id, academic_year, term, stream_id, is_finalized)
             VALUES (?, ?, ?, ?, ?, FALSE)',
            [$this->tenantManager->tenantId(), $studentId, $academicYear, $term, $student['stream_id'] ?? null]
        );

        return (int)$this->db->getConnection()->lastInsertId();
    }

    /**
     * Get report card
     */
    public function getReportCard(int $reportCardId): ?array
    {
        $result = $this->db->queryOne(
            'SELECT rc.*, s.admission_number, s.first_name, s.middle_name, s.last_name,
             g.name as grade_name, st.name as stream_name
             FROM report_cards rc
             INNER JOIN students s ON rc.student_id = s.id
             INNER JOIN streams st ON rc.stream_id = st.id AND st.tenant_id=rc.tenant_id
             INNER JOIN grades g ON st.grade_id = g.id AND g.tenant_id=rc.tenant_id
             WHERE rc.id = ? AND rc.tenant_id=? AND s.tenant_id=rc.tenant_id',
            [$reportCardId, $this->tenantManager->tenantId()]
        );
        
        return $result ?: null;
    }

    /**
     * Add subject to report card
     */
    public function addReportCardSubject(array $data): int
    {
        $tenantId = $this->tenantManager->tenantId();
        $reportCardId = (int)($data['report_card_id'] ?? 0);
        $reportCard = $this->db->queryOne(
            'SELECT id FROM report_cards WHERE id=? AND tenant_id=?',
            [$reportCardId, $tenantId]
        );
        if (!$reportCard) {
            throw new RuntimeException('Report card does not belong to the current tenant.');
        }
        $subjectId = (int)($data['subject_id'] ?? 0);
        if ($subjectId > 0 && !$this->db->queryOne('SELECT id FROM subjects WHERE id=? AND tenant_id=?', [$subjectId, $tenantId])) {
            throw new RuntimeException('Subject does not belong to the current tenant.');
        }
        $this->db->query(
            'INSERT INTO report_card_subjects (tenant_id, report_card_id, subject_id, subject_code, subject_name,
             score, grade, grade_name, position, remarks, teacher_remarks)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE tenant_id=VALUES(tenant_id),score = ?, grade = ?, grade_name = ?, position = ?,
             remarks = ?, teacher_remarks = ?',
            [
                $tenantId,
                $reportCardId,
                $subjectId ?: null,
                $data['subject_code'] ?? null,
                $data['subject_name'] ?? null,
                $data['score'] ?? 0,
                $data['grade'] ?? null,
                $data['grade_name'] ?? null,
                $data['position'] ?? null,
                $data['remarks'] ?? null,
                $data['teacher_remarks'] ?? null,
                $data['score'] ?? 0,
                $data['grade'] ?? null,
                $data['grade_name'] ?? null,
                $data['position'] ?? null,
                $data['remarks'] ?? null,
                $data['teacher_remarks'] ?? null,
            ]
        );

        return (int)$this->db->getConnection()->lastInsertId();
    }

    /**
     * Get report card subjects
     */
    public function getReportCardSubjects(int $reportCardId): array
    {
        return $this->db->query(
            'SELECT * FROM report_card_subjects WHERE report_card_id = ? AND tenant_id=? ORDER BY subject_name',
            [$reportCardId, $this->tenantManager->tenantId()]
        );
    }

    public function getExistingReportCardSubjects(int $studentId, string $academicYear, int $term): array
    {
        return $this->db->query(
            'SELECT rcs.*
             FROM report_card_subjects rcs
             JOIN report_cards rc ON rc.id = rcs.report_card_id
             WHERE rc.student_id = ? AND rc.academic_year = ? AND rc.term = ? AND rc.tenant_id=?
             ORDER BY rcs.subject_name',
            [$studentId, $academicYear, $term, $this->tenantManager->tenantId()]
        );
    }

    public function getExistingReportCardSubjectsForStudents(array $studentIds, string $academicYear, int $term): array
    {
        $studentIds = array_values(array_unique(array_filter(array_map('intval', $studentIds), static fn(int $id): bool => $id > 0)));
        if ($studentIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($studentIds), '?'));
        $rows = $this->db->query(
            "SELECT rc.student_id, rcs.*
             FROM report_cards rc
             JOIN report_card_subjects rcs ON rcs.report_card_id = rc.id
             WHERE rc.student_id IN ({$placeholders}) AND rc.academic_year = ? AND rc.term = ? AND rc.tenant_id=?
             ORDER BY rc.student_id, rcs.subject_name",
            [...$studentIds, $academicYear, $term, $this->tenantManager->tenantId()]
        );

        $subjectsByStudent = [];
        foreach ($rows as $row) {
            $studentId = (int)$row['student_id'];
            unset($row['student_id']);
            $subjectsByStudent[$studentId][] = $row;
        }

        return $subjectsByStudent;
    }

    /** Build live subject results from the assessment marks for a student's term. */
    public function getAssessmentReportCardSubjects(int $studentId, string $academicYear, int $term): array
    {
        $subjectsByStudent = $this->getAssessmentReportCardSubjectsForStudents([$studentId], $academicYear, $term);
        return $subjectsByStudent[$studentId] ?? [];
    }

    public function getAssessmentReportCardSubjectsForStudents(array $studentIds, string $academicYear, int $term): array
    {
        $studentIds = array_values(array_unique(array_filter(array_map('intval', $studentIds), static fn(int $id): bool => $id > 0)));
        if ($studentIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($studentIds), '?'));
        $rows = $this->db->query(
            "SELECT sub.id AS subject_id, sub.code AS subject_code, sub.name AS subject_name,
                    s.id AS student_id,
                    ROUND(
                        SUM(CASE WHEN sm.is_marked=1 AND sm.score IS NOT NULL AND sm.special_code IS NULL AND a.max_score>0
                                 THEN COALESCE(sm.score / a.max_score * 100, sm.percentage) * COALESCE(at.weight_percentage, 100)
                                 ELSE 0 END)
                        / NULLIF(SUM(CASE WHEN sm.is_marked=1 AND sm.score IS NOT NULL AND sm.special_code IS NULL AND a.max_score>0
                                          THEN COALESCE(at.weight_percentage, 100) ELSE 0 END), 0), 2) AS score,
                    SUBSTRING_INDEX(GROUP_CONCAT(CASE WHEN sm.is_marked=1 AND sm.grade_code IS NOT NULL
                                                      THEN sm.grade_code END ORDER BY a.assessment_date DESC, a.id DESC), ',', 1) AS grade,
                    GROUP_CONCAT(DISTINCT NULLIF(sm.teacher_comment, '') ORDER BY a.assessment_date SEPARATOR '; ') AS teacher_remarks,
                    NULL AS grade_name, NULL AS position, NULL AS remarks
             FROM students s
             JOIN classes c ON c.grade_id=s.grade_id AND c.stream_id=s.stream_id AND c.tenant_id=s.tenant_id
             JOIN assessments a ON a.class_id=c.id AND a.tenant_id=s.tenant_id AND a.academic_year=? AND a.term=?
             JOIN assessment_types at ON at.id=a.assessment_type_id AND at.tenant_id=s.tenant_id
             JOIN subjects sub ON sub.id=c.subject_id AND sub.tenant_id=s.tenant_id
             LEFT JOIN assessment_submissions submission ON submission.assessment_id=a.id AND submission.class_id=c.id AND submission.tenant_id=s.tenant_id
             LEFT JOIN student_marks sm ON sm.assessment_id=a.id AND sm.student_id=s.id AND sm.tenant_id=s.tenant_id
             WHERE s.id IN ({$placeholders}) AND s.tenant_id=? AND s.deleted_at IS NULL
               AND (submission.status IN ('Approved','Locked') OR a.is_locked=1)
             GROUP BY s.id, sub.id, sub.code, sub.name
             ORDER BY s.id, sub.name",
            [$academicYear, $term, ...$studentIds, $this->tenantManager->tenantId()]
        );

        $subjectsByStudent = [];
        foreach ($rows as $row) {
            $studentId = (int)$row['student_id'];
            unset($row['student_id']);
            $subjectsByStudent[$studentId][] = $row;
        }

        return $subjectsByStudent;
    }

    public function getAssessmentReportCardPerformanceTrend(int $studentId, int $limit = 8): array
    {
        $limit = max(2, min($limit, 12));

        return $this->db->query(
            "SELECT at.name AS assessment_type, a.title, a.academic_year, a.term, a.assessment_date,
                    ROUND(AVG(COALESCE(sm.score / a.max_score * 100, sm.percentage)), 2) AS score
             FROM students s
             JOIN student_marks sm ON sm.student_id = s.id AND sm.tenant_id=s.tenant_id
             JOIN assessments a ON a.id = sm.assessment_id AND a.tenant_id=s.tenant_id
             JOIN assessment_types at ON at.id = a.assessment_type_id AND at.tenant_id=s.tenant_id
             WHERE s.id = ? AND s.tenant_id=? AND s.deleted_at IS NULL
               AND sm.is_marked = 1 AND sm.score IS NOT NULL AND sm.special_code IS NULL
               AND a.max_score > 0 AND a.status <> 'Cancelled'
             GROUP BY at.id, at.name, a.title, a.academic_year, a.term, a.assessment_date
             ORDER BY a.assessment_date DESC, MAX(a.id) DESC
             LIMIT {$limit}",
            [$studentId, $this->tenantManager->tenantId()]
        );
    }

    public function getAssessmentReportGradingScaleId(int $gradeId, int $streamId, string $academicYear, int $term): ?int
    {
        $result = $this->db->queryOne(
            'SELECT a.grading_scale_id
             FROM assessments a
             JOIN classes c ON c.id = a.class_id AND c.tenant_id=a.tenant_id
             JOIN grading_scales gs ON gs.id = a.grading_scale_id AND gs.tenant_id=a.tenant_id AND gs.is_active = 1
             JOIN grading_scale_ranges gr ON gr.grading_scale_id = gs.id AND gr.tenant_id=a.tenant_id
             WHERE c.grade_id = ? AND c.stream_id = ? AND a.academic_year = ? AND a.term = ? AND a.tenant_id=?
             GROUP BY a.grading_scale_id
             ORDER BY COUNT(DISTINCT c.subject_id) DESC, MAX(a.assessment_date) DESC, a.grading_scale_id DESC
             LIMIT 1',
            [$gradeId, $streamId, $academicYear, $term, $this->tenantManager->tenantId()]
        );

        return $result ? (int)$result['grading_scale_id'] : null;
    }

    public function getAssessmentReportCardPayments(int $studentId, string $academicYear, int $term): array
    {
        return $this->db->query(
            "SELECT p.receipt_number, p.payment_date, p.amount, p.payment_method, p.reference_number,
                    i.invoice_number
             FROM payments p
             JOIN invoices i ON i.id = p.invoice_id AND i.tenant_id=p.tenant_id
             JOIN finance_payment_reviews r ON r.payment_id = p.id AND r.status = 'Approved'
             WHERE p.student_id = ? AND p.tenant_id=? AND LEFT(i.academic_year, 4) = ? AND i.term = ?
             ORDER BY p.payment_date, p.id",
            [$studentId, $this->tenantManager->tenantId(), $academicYear, $term]
        );
    }

    public function getAssessmentReportCardFeeBalance(int $studentId, string $academicYear, int $term): float
    {
        $result = $this->db->queryOne(
            "SELECT COALESCE(SUM(i.balance), 0) AS balance
             FROM invoices i
             WHERE i.student_id = ? AND i.tenant_id=? AND LEFT(i.academic_year, 4) = ? AND i.term = ?
               AND i.status <> 'Cancelled'",
            [$studentId, $this->tenantManager->tenantId(), $academicYear, $term]
        );

        return (float)($result['balance'] ?? 0);
    }

    /**
     * Update report card
     */
    public function updateReportCard(int $id, array $data): bool
    {
        $fields = [];
        $params = [];

        foreach ($data as $key => $value) {
            if (in_array($key, ['overall_grade', 'overall_score', 'gpa', 'position', 'next_term_comment', 
                               'principal_comment', 'form_teacher_comment', 'is_finalized'])) {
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
            'UPDATE report_cards SET ' . implode(', ', $fields) . ', updated_at = NOW() WHERE id = ? AND tenant_id=?',
            $params
        ) !== false;
    }

    /**
     * Finalize report card
     */
    public function finalizeReportCard(int $id, int $finalizedBy): bool
    {
        return $this->db->query(
            'UPDATE report_cards SET is_finalized = TRUE, finalized_by = ?, finalized_at = NOW() WHERE id = ? AND tenant_id=?',
            [$finalizedBy, $id, $this->tenantManager->tenantId()]
        ) !== false;
    }

    /**
     * Get student report cards
     */
    public function getStudentReportCards(int $studentId): array
    {
        return $this->db->query(
            'SELECT * FROM report_cards
             WHERE student_id = ? AND tenant_id=?
             ORDER BY academic_year DESC, term DESC',
            [$studentId, $this->tenantManager->tenantId()]
        );
    }

    /**
     * Add student activity
     */
    public function addActivity(array $data): int
    {
        $tenantId = $this->tenantManager->tenantId();
        $studentId = (int)($data['student_id'] ?? 0);
        if (!$this->db->queryOne('SELECT id FROM students WHERE id=? AND tenant_id=?', [$studentId, $tenantId])) {
            throw new RuntimeException('Student does not belong to the current tenant.');
        }
        $this->db->query(
            'INSERT INTO student_activities (tenant_id, student_id, activity_name, activity_type, academic_year, term,
             description, performance_rating, certificate_earned, achievement_level, teacher_comments, recorded_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $tenantId,
                $studentId,
                $data['activity_name'] ?? null,
                $data['activity_type'] ?? null,
                $data['academic_year'] ?? null,
                $data['term'] ?? null,
                $data['description'] ?? null,
                $data['performance_rating'] ?? null,
                $data['certificate_earned'] ?? false,
                $data['achievement_level'] ?? null,
                $data['teacher_comments'] ?? null,
                $data['recorded_by'] ?? null,
            ]
        );

        return (int)$this->db->getConnection()->lastInsertId();
    }

    /**
     * Get student activities
     */
    public function getStudentActivities(int $studentId, string $academicYear = '', int $term = 0): array
    {
        $query = 'SELECT * FROM student_activities WHERE student_id = ? AND tenant_id=?';
        $params = [$studentId, $this->tenantManager->tenantId()];

        if (!empty($academicYear)) {
            $query .= ' AND academic_year = ?';
            $params[] = $academicYear;
        }

        if ($term > 0) {
            $query .= ' AND term = ?';
            $params[] = $term;
        }

        $query .= ' ORDER BY activity_type, activity_name';

        return $this->db->query($query, $params);
    }

    /**
     * Record behavior
     */
    public function recordBehavior(array $data): int
    {
        $tenantId = $this->tenantManager->tenantId();
        $studentId = (int)($data['student_id'] ?? 0);
        if (!$this->db->queryOne('SELECT id FROM students WHERE id=? AND tenant_id=?', [$studentId, $tenantId])) {
            throw new RuntimeException('Student does not belong to the current tenant.');
        }
        $this->db->query(
            'INSERT INTO behavioral_records (tenant_id, student_id, academic_year, term, conduct_grade,
             discipline_case, warning_count, suspension_count, punctuality, cooperation, neatness,
             honesty, general_comments, form_teacher_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE tenant_id=VALUES(tenant_id),conduct_grade = ?, discipline_case = ?, warning_count = ?,
             suspension_count = ?, punctuality = ?, cooperation = ?, neatness = ?, honesty = ?,
             general_comments = ?',
            [
                $tenantId,
                $studentId,
                $data['academic_year'] ?? null,
                $data['term'] ?? null,
                $data['conduct_grade'] ?? null,
                $data['discipline_case'] ?? 0,
                $data['warning_count'] ?? 0,
                $data['suspension_count'] ?? 0,
                $data['punctuality'] ?? null,
                $data['cooperation'] ?? null,
                $data['neatness'] ?? null,
                $data['honesty'] ?? null,
                $data['general_comments'] ?? null,
                $data['form_teacher_id'] ?? null,
                $data['conduct_grade'] ?? null,
                $data['discipline_case'] ?? 0,
                $data['warning_count'] ?? 0,
                $data['suspension_count'] ?? 0,
                $data['punctuality'] ?? null,
                $data['cooperation'] ?? null,
                $data['neatness'] ?? null,
                $data['honesty'] ?? null,
                $data['general_comments'] ?? null,
            ]
        );

        return (int)$this->db->getConnection()->lastInsertId();
    }

    /**
     * Get behavioral record
     */
    public function getBehavioralRecord(int $studentId, string $academicYear, int $term): ?array
    {
        $result = $this->db->queryOne(
            'SELECT * FROM behavioral_records WHERE student_id = ? AND academic_year = ? AND term = ? AND tenant_id=?',
            [$studentId, $academicYear, $term, $this->tenantManager->tenantId()]
        );
        
        return $result ?: null;
    }

    /**
     * Add achievement
     */
    public function addAchievement(array $data): int
    {
        $tenantId = $this->tenantManager->tenantId();
        $studentId = (int)($data['student_id'] ?? 0);
        if (!$this->db->queryOne('SELECT id FROM students WHERE id=? AND tenant_id=?', [$studentId, $tenantId])) {
            throw new RuntimeException('Student does not belong to the current tenant.');
        }
        $this->db->query(
            'INSERT INTO academic_achievements (tenant_id, student_id, achievement_type, achievement_title,
             description, academic_year, term, award_date, criteria_met, certificate_issued)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $tenantId,
                $studentId,
                $data['achievement_type'] ?? null,
                $data['achievement_title'] ?? null,
                $data['description'] ?? null,
                $data['academic_year'] ?? null,
                $data['term'] ?? null,
                $data['award_date'] ?? date('Y-m-d'),
                $data['criteria_met'] ?? null,
                $data['certificate_issued'] ?? false,
            ]
        );

        return (int)$this->db->getConnection()->lastInsertId();
    }

    /**
     * Get student achievements
     */
    public function getStudentAchievements(int $studentId): array
    {
        return $this->db->query(
            'SELECT * FROM academic_achievements WHERE student_id = ? AND tenant_id=? ORDER BY award_date DESC',
            [$studentId, $this->tenantManager->tenantId()]
        );
    }
}
