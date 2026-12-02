<?php

declare(strict_types=1);

namespace E2060\Repositories;

use E2060\Core\Database;
use PDO;

class TranscriptRepository
{
    public function __construct(private Database $db)
    {
    }

    public function getAssessmentReportTypes(): array
    {
        return $this->db->query('SELECT id, name FROM assessment_types WHERE is_active=1 ORDER BY name');
    }

    public function getAssessmentReportGrades(): array
    {
        return $this->db->query('SELECT id, name, level FROM grades WHERE is_active=1 ORDER BY level, name');
    }

    public function getAssessmentReportStreams(int $gradeId): array
    {
        if ($gradeId < 1) return [];
        return $this->db->query(
            'SELECT id, name FROM streams WHERE grade_id=? AND is_active=1 ORDER BY name',
            [$gradeId]
        );
    }

    public function getAssessmentReportEvents(int $typeId, string $year, int $term, int $gradeId, int $streamId): array
    {
        if ($typeId < 1 || $gradeId < 1 || !in_array($term, [1, 2, 3], true)) return [];
        $streamFilter = $streamId > 0 ? ' AND c.stream_id=?' : '';
        $params = [$typeId, $year, $term, $gradeId];
        if ($streamId > 0) $params[] = $streamId;
        return $this->db->query(
            'SELECT MIN(a.id) AS event_id, a.title, a.assessment_date,
                    COUNT(DISTINCT c.subject_id) AS subject_count
             FROM assessments a
             JOIN classes c ON c.id=a.class_id
             JOIN streams st ON st.id=c.stream_id
             WHERE a.assessment_type_id=? AND a.academic_year=? AND a.term=?
               AND c.grade_id=? AND st.is_active=1' . $streamFilter . '
             GROUP BY a.title, a.assessment_date
             ORDER BY a.assessment_date DESC, a.title',
            $params
        );
    }

    public function getAssessmentReportStudents(int $gradeId, int $streamId): array
    {
        if ($gradeId < 1) return [];
        $streamFilter = $streamId > 0 ? ' AND stream_id=?' : '';
        $params = [$gradeId];
        if ($streamId > 0) $params[] = $streamId;
        return $this->db->query(
            "SELECT id, admission_number, first_name, middle_name, last_name, grade_id, stream_id
             FROM students
             WHERE grade_id=?$streamFilter AND status='Active' AND is_active=1 AND deleted_at IS NULL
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
        $params = [$typeId, $year, $term, $gradeId, $title, $assessmentDate];
        if ($streamId > 0) $params[] = $streamId;
        return $this->db->query(
            'SELECT a.id AS assessment_id, c.subject_id, sub.code AS subject_code, sub.name AS subject_name,
                    a.max_score, sm.student_id, sm.score, sm.percentage, sm.grade_code, sm.performance_level,
                    sm.special_code, sm.teacher_comment
             FROM assessments a
             JOIN classes c ON c.id=a.class_id
             JOIN subjects sub ON sub.id=c.subject_id
             LEFT JOIN student_marks sm ON sm.assessment_id=a.id AND sm.is_marked=1
             WHERE a.assessment_type_id=? AND a.academic_year=? AND a.term=?
               AND c.grade_id=? AND a.title=? AND a.assessment_date=?' . $streamFilter . '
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
             WHERE student_id = ? 
             ORDER BY academic_year DESC, term DESC',
            [$studentId]
        );
    }

    /**
     * Get specific transcript
     */
    public function find(int $id): ?array
    {
        $result = $this->db->queryOne(
            'SELECT * FROM academic_transcripts WHERE id = ?',
            [$id]
        );
        
        return $result ?: null;
    }

    /**
     * Create transcript
     */
    public function create(array $data): int
    {
        $this->db->query(
            'INSERT INTO academic_transcripts (student_id, transcript_type, academic_year, term,
             overall_grade, overall_score, gpa, rank_in_class, rank_in_grade, total_subjects,
             passed_subjects, failed_subjects, status, comments, generated_by, generated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
            [
                $data['student_id'] ?? null,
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
        $this->db->query(
            'INSERT INTO transcript_details (transcript_id, subject_id, subject_code, subject_name,
             total_score, grade_code, grade_name, position, credit_hours, teacher_name, remarks)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['transcript_id'] ?? null,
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
            'SELECT * FROM transcript_details WHERE transcript_id = ? ORDER BY subject_name',
            [$transcriptId]
        );
    }

    /**
     * Get or create report card
     */
    public function findOrCreateReportCard(int $studentId, string $academicYear, int $term): int
    {
        $existing = $this->db->queryOne(
            'SELECT id FROM report_cards WHERE student_id = ? AND academic_year = ? AND term = ?',
            [$studentId, $academicYear, $term]
        );

        if ($existing) {
            return (int)$existing['id'];
        }

        // Create new report card
        $student = $this->db->queryOne(
            'SELECT stream_id FROM students WHERE id = ?',
            [$studentId]
        );

        $this->db->query(
            'INSERT INTO report_cards (student_id, academic_year, term, stream_id, is_finalized)
             VALUES (?, ?, ?, ?, FALSE)',
            [$studentId, $academicYear, $term, $student['stream_id'] ?? null]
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
             INNER JOIN streams st ON rc.stream_id = st.id
             INNER JOIN grades g ON st.grade_id = g.id
             WHERE rc.id = ?',
            [$reportCardId]
        );
        
        return $result ?: null;
    }

    /**
     * Add subject to report card
     */
    public function addReportCardSubject(array $data): int
    {
        $this->db->query(
            'INSERT INTO report_card_subjects (report_card_id, subject_id, subject_code, subject_name,
             score, grade, grade_name, position, remarks, teacher_remarks)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE score = ?, grade = ?, grade_name = ?, position = ?,
             remarks = ?, teacher_remarks = ?',
            [
                $data['report_card_id'] ?? null,
                $data['subject_id'] ?? null,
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
            'SELECT * FROM report_card_subjects WHERE report_card_id = ? ORDER BY subject_name',
            [$reportCardId]
        );
    }

    public function getExistingReportCardSubjects(int $studentId, string $academicYear, int $term): array
    {
        return $this->db->query(
            'SELECT rcs.*
             FROM report_card_subjects rcs
             JOIN report_cards rc ON rc.id = rcs.report_card_id
             WHERE rc.student_id = ? AND rc.academic_year = ? AND rc.term = ?
             ORDER BY rcs.subject_name',
            [$studentId, $academicYear, $term]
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
             WHERE rc.student_id IN ({$placeholders}) AND rc.academic_year = ? AND rc.term = ?
             ORDER BY rc.student_id, rcs.subject_name",
            [...$studentIds, $academicYear, $term]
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
             JOIN classes c ON c.grade_id=s.grade_id AND c.stream_id=s.stream_id
             JOIN assessments a ON a.class_id=c.id AND a.academic_year=? AND a.term=?
             JOIN assessment_types at ON at.id=a.assessment_type_id
             JOIN subjects sub ON sub.id=c.subject_id
             LEFT JOIN assessment_submissions submission ON submission.assessment_id=a.id AND submission.class_id=c.id
             LEFT JOIN student_marks sm ON sm.assessment_id=a.id AND sm.student_id=s.id
             WHERE s.id IN ({$placeholders}) AND s.deleted_at IS NULL
               AND (submission.status IN ('Approved','Locked') OR a.is_locked=1)
             GROUP BY s.id, sub.id, sub.code, sub.name
             ORDER BY s.id, sub.name",
            [$academicYear, $term, ...$studentIds]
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
             JOIN student_marks sm ON sm.student_id = s.id
             JOIN assessments a ON a.id = sm.assessment_id
             JOIN assessment_types at ON at.id = a.assessment_type_id
             WHERE s.id = ? AND s.deleted_at IS NULL
               AND sm.is_marked = 1 AND sm.score IS NOT NULL AND sm.special_code IS NULL
               AND a.max_score > 0 AND a.status <> 'Cancelled'
             GROUP BY at.id, at.name, a.title, a.academic_year, a.term, a.assessment_date
             ORDER BY a.assessment_date DESC, MAX(a.id) DESC
             LIMIT {$limit}",
            [$studentId]
        );
    }

    public function getAssessmentReportGradingScaleId(int $gradeId, int $streamId, string $academicYear, int $term): ?int
    {
        $result = $this->db->queryOne(
            'SELECT a.grading_scale_id
             FROM assessments a
             JOIN classes c ON c.id = a.class_id
             JOIN grading_scales gs ON gs.id = a.grading_scale_id AND gs.is_active = 1
             JOIN grading_scale_ranges gr ON gr.grading_scale_id = gs.id
             WHERE c.grade_id = ? AND c.stream_id = ? AND a.academic_year = ? AND a.term = ?
             GROUP BY a.grading_scale_id
             ORDER BY COUNT(DISTINCT c.subject_id) DESC, MAX(a.assessment_date) DESC, a.grading_scale_id DESC
             LIMIT 1',
            [$gradeId, $streamId, $academicYear, $term]
        );

        return $result ? (int)$result['grading_scale_id'] : null;
    }

    public function getAssessmentReportCardPayments(int $studentId, string $academicYear, int $term): array
    {
        return $this->db->query(
            "SELECT p.receipt_number, p.payment_date, p.amount, p.payment_method, p.reference_number,
                    i.invoice_number
             FROM payments p
             JOIN invoices i ON i.id = p.invoice_id
             JOIN finance_payment_reviews r ON r.payment_id = p.id AND r.status = 'Approved'
             WHERE p.student_id = ? AND LEFT(i.academic_year, 4) = ? AND i.term = ?
             ORDER BY p.payment_date, p.id",
            [$studentId, $academicYear, $term]
        );
    }

    public function getAssessmentReportCardFeeBalance(int $studentId, string $academicYear, int $term): float
    {
        $result = $this->db->queryOne(
            "SELECT COALESCE(SUM(i.balance), 0) AS balance
             FROM invoices i
             WHERE i.student_id = ? AND LEFT(i.academic_year, 4) = ? AND i.term = ?
               AND i.status <> 'Cancelled'",
            [$studentId, $academicYear, $term]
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

        if (empty($fields)) {
            return false;
        }

        return $this->db->query(
            'UPDATE report_cards SET ' . implode(', ', $fields) . ', updated_at = NOW() WHERE id = ?',
            $params
        ) !== false;
    }

    /**
     * Finalize report card
     */
    public function finalizeReportCard(int $id, int $finalizedBy): bool
    {
        return $this->db->query(
            'UPDATE report_cards SET is_finalized = TRUE, finalized_by = ?, finalized_at = NOW() WHERE id = ?',
            [$finalizedBy, $id]
        ) !== false;
    }

    /**
     * Get student report cards
     */
    public function getStudentReportCards(int $studentId): array
    {
        return $this->db->query(
            'SELECT * FROM report_cards 
             WHERE student_id = ? 
             ORDER BY academic_year DESC, term DESC',
            [$studentId]
        );
    }

    /**
     * Add student activity
     */
    public function addActivity(array $data): int
    {
        $this->db->query(
            'INSERT INTO student_activities (student_id, activity_name, activity_type, academic_year, term,
             description, performance_rating, certificate_earned, achievement_level, teacher_comments, recorded_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['student_id'] ?? null,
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
        $query = 'SELECT * FROM student_activities WHERE student_id = ?';
        $params = [$studentId];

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
        $this->db->query(
            'INSERT INTO behavioral_records (student_id, academic_year, term, conduct_grade,
             discipline_case, warning_count, suspension_count, punctuality, cooperation, neatness,
             honesty, general_comments, form_teacher_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE conduct_grade = ?, discipline_case = ?, warning_count = ?,
             suspension_count = ?, punctuality = ?, cooperation = ?, neatness = ?, honesty = ?,
             general_comments = ?',
            [
                $data['student_id'] ?? null,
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
            'SELECT * FROM behavioral_records WHERE student_id = ? AND academic_year = ? AND term = ?',
            [$studentId, $academicYear, $term]
        );
        
        return $result ?: null;
    }

    /**
     * Add achievement
     */
    public function addAchievement(array $data): int
    {
        $this->db->query(
            'INSERT INTO academic_achievements (student_id, achievement_type, achievement_title,
             description, academic_year, term, award_date, criteria_met, certificate_issued)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['student_id'] ?? null,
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
            'SELECT * FROM academic_achievements WHERE student_id = ? ORDER BY award_date DESC',
            [$studentId]
        );
    }
}
