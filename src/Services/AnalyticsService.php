<?php

declare(strict_types=1);

namespace E2060\Services;

use E2060\Core\Database;
use E2060\Core\TenantManager;

class AnalyticsService
{
    private const ACHIEVEMENT_LEVELS = ['EE1', 'EE2', 'ME1', 'ME2', 'AE1', 'AE2', 'BE1', 'BE2'];

    public function __construct(private Database $db, private TenantManager $tenantManager)
    {
    }

    public function getFilterOptions(): array
    {
        return [
            'years' => $this->db->query(
                "SELECT academic_year AS value FROM assessments WHERE tenant_id=? AND academic_year IS NOT NULL
                 UNION SELECT academic_year FROM term_grades WHERE tenant_id=? AND academic_year IS NOT NULL
                 UNION SELECT academic_year FROM invoices WHERE tenant_id=? AND academic_year IS NOT NULL
                 ORDER BY value DESC",
                [$this->tenantManager->tenantId(), $this->tenantManager->tenantId(), $this->tenantManager->tenantId()]
            ),
            'grades' => $this->db->query('SELECT id, name FROM grades WHERE tenant_id=? AND is_active=1 ORDER BY level, name', [$this->tenantManager->tenantId()]),
            'streams' => $this->db->query(
                'SELECT st.id, st.grade_id, st.name, g.name AS grade_name
                 FROM streams st JOIN grades g ON g.id=st.grade_id AND g.tenant_id=st.tenant_id
                 WHERE st.tenant_id=? AND st.is_active=1 ORDER BY g.level, st.name',
                [$this->tenantManager->tenantId()]
            ),
            'subjects' => $this->db->query('SELECT id, name, code FROM subjects WHERE tenant_id=? AND is_active=1 ORDER BY name', [$this->tenantManager->tenantId()]),
        ];
    }

    public function getAssessments(array $filters): array
    {
        [$where, $params] = $this->assessmentScope($filters, false);
        return $this->db->query(
            "SELECT a.id,a.title,a.assessment_date,a.term,a.academic_year,
                    sub.name AS subject_name,g.name AS grade_name,st.name AS stream_name
             FROM assessments a JOIN classes c ON c.id=a.class_id
             JOIN subjects sub ON sub.id=a.subject_id JOIN grades g ON g.id=c.grade_id
             JOIN streams st ON st.id=c.stream_id
             WHERE {$where} ORDER BY a.assessment_date DESC,a.id DESC LIMIT 500",
            $params
        );
    }

    public function getDashboardData(array $filters, bool $includeStudentDetails, bool $includeFinance): array
    {
        [$assessmentWhere, $assessmentParams] = $this->assessmentScope($filters);
        $numericCondition = "sm.tenant_id=a.tenant_id AND sm.is_marked=1
            AND sm.special_code IS NULL
            AND COALESCE(sm.is_missing,0)=0
            AND COALESCE(sm.is_irregular,0)=0
            AND (sm.grade_code IS NULL OR sm.grade_code NOT IN ('X','Y'))
            AND (sm.percentage IS NOT NULL OR (sm.score IS NOT NULL AND COALESCE(a.max_score,0)>0))
            AND (gs.scale_type IS NULL OR UPPER(gs.scale_type)<>'CBC')";
        $numericExpression = 'CASE WHEN sm.score IS NOT NULL AND a.max_score>0 THEN sm.score/a.max_score*100
                                   WHEN sm.percentage IS NOT NULL THEN sm.percentage END';
        $numericFrom = "FROM student_marks sm
                        JOIN assessments a ON a.id=sm.assessment_id AND a.tenant_id=sm.tenant_id
                        JOIN classes c ON c.id=a.class_id AND c.tenant_id=a.tenant_id
                        LEFT JOIN grading_scales gs ON gs.id=a.grading_scale_id AND gs.tenant_id=a.tenant_id
                        WHERE {$assessmentWhere} AND {$numericCondition}";

        $studentScope = ['s.tenant_id=?', "s.status='Active'", 's.is_active=1', 's.deleted_at IS NULL'];
        $studentParams = [$this->tenantManager->tenantId()];
        if ($filters['grade_id'] > 0) {
            $studentScope[] = 's.grade_id=?';
            $studentParams[] = $filters['grade_id'];
        }
        if ($filters['stream_id'] > 0) {
            $studentScope[] = 's.stream_id=?';
            $studentParams[] = $filters['stream_id'];
        }
        $studentWhere = implode(' AND ', $studentScope);

        $population = $this->db->queryOne(
            "SELECT COUNT(*) AS students,
                    SUM(s.gender='Male') AS male,
                    SUM(s.gender='Female') AS female,
                    SUM(s.gender NOT IN ('Male','Female') OR s.gender IS NULL) AS other_gender
             FROM students s WHERE {$studentWhere}",
            $studentParams
        ) ?? [];
        $genderDistribution = $this->db->query(
            "SELECT COALESCE(NULLIF(s.gender,''),'Unspecified') AS gender, COUNT(*) AS total
             FROM students s WHERE {$studentWhere} GROUP BY gender ORDER BY total DESC",
            $studentParams
        );
        $byGrade = $this->db->query(
            "SELECT g.id, g.name, COUNT(s.id) AS total
             FROM grades g LEFT JOIN students s ON s.grade_id=g.id AND s.tenant_id=g.tenant_id
                AND s.status='Active' AND s.is_active=1 AND s.deleted_at IS NULL
                " . ($filters['stream_id'] > 0 ? 'AND s.stream_id=?' : '') . "
             WHERE g.tenant_id=? AND g.is_active=1 " . ($filters['grade_id'] > 0 ? 'AND g.id=?' : '') . "
             GROUP BY g.id,g.name,g.level ORDER BY g.level",
            array_values(array_filter(
                [$filters['stream_id'] > 0 ? $filters['stream_id'] : null, $this->tenantManager->tenantId(), $filters['grade_id'] > 0 ? $filters['grade_id'] : null],
                static fn(mixed $value): bool => $value !== null
            ))
        );
        $classCounts = $this->db->queryOne(
            "SELECT COUNT(DISTINCT g.id) AS classes, COUNT(DISTINCT st.id) AS streams
             FROM grades g JOIN streams st ON st.grade_id=g.id AND st.tenant_id=g.tenant_id AND st.is_active=1
             WHERE g.tenant_id=? AND g.is_active=1 " . ($filters['grade_id'] > 0 ? 'AND g.id=?' : '') .
                ($filters['stream_id'] > 0 ? ' AND st.id=?' : ''),
            array_values(array_filter(
                [$this->tenantManager->tenantId(), $filters['grade_id'] > 0 ? $filters['grade_id'] : null, $filters['stream_id'] > 0 ? $filters['stream_id'] : null],
                static fn(mixed $value): bool => $value !== null
            ))
        ) ?? ['classes' => 0, 'streams' => 0];

        $teacherScope = ['t.tenant_id=?', 't.is_active=1', 't.deleted_at IS NULL'];
        $teacherParams = [$this->tenantManager->tenantId()];
        if ($filters['grade_id'] > 0 || $filters['stream_id'] > 0 || $filters['subject_id'] > 0) {
            $teacherScope[] = 'LEFT(c.academic_year,4)=?';
            $teacherParams[] = $filters['year_prefix'];
            if ($filters['grade_id'] > 0) {
                $teacherScope[] = 'c.grade_id=?';
                $teacherParams[] = $filters['grade_id'];
            }
            if ($filters['stream_id'] > 0) {
                $teacherScope[] = 'c.stream_id=?';
                $teacherParams[] = $filters['stream_id'];
            }
            if ($filters['subject_id'] > 0) {
                $teacherScope[] = 'c.subject_id=?';
                $teacherParams[] = $filters['subject_id'];
            }
            $teacherQuery = "SELECT COUNT(DISTINCT t.id) AS total
                             FROM teachers t JOIN classes c ON c.teacher_id=t.id AND c.tenant_id=t.tenant_id
                             WHERE " . implode(' AND ', $teacherScope);
        } else {
            $teacherQuery = "SELECT COUNT(*) AS total FROM teachers t WHERE " . implode(' AND ', $teacherScope);
        }
        $teacherCount = (int)($this->db->queryOne($teacherQuery, $teacherParams)['total'] ?? 0);

        $admissionRange = $this->admissionRange($filters);
        $enrollmentWhere = ['s.tenant_id=?', 's.deleted_at IS NULL'];
        $enrollmentParams = [$this->tenantManager->tenantId()];
        if ($filters['grade_id'] > 0) {
            $enrollmentWhere[] = 's.grade_id=?';
            $enrollmentParams[] = $filters['grade_id'];
        }
        if ($filters['stream_id'] > 0) {
            $enrollmentWhere[] = 's.stream_id=?';
            $enrollmentParams[] = $filters['stream_id'];
        }
        $enrollmentWhere[] = 's.admission_date BETWEEN ? AND ?';
        $enrollmentParams[] = $admissionRange['from'];
        $enrollmentParams[] = $admissionRange['to'];
        $enrollmentTrend = $this->db->query(
            "SELECT DATE_FORMAT(s.admission_date,'%Y-%m') AS period,
                    DATE_FORMAT(s.admission_date,'%b %Y') AS label, COUNT(*) AS total
             FROM students s WHERE " . implode(' AND ', $enrollmentWhere) . "
             GROUP BY period,label ORDER BY period",
            $enrollmentParams
        );
        $newAdmissions = array_sum(array_map(static fn(array $row): int => (int)$row['total'], $enrollmentTrend));
        $transferCount = (int)($this->db->queryOne(
            "SELECT COUNT(*) AS total FROM students s WHERE s.tenant_id=? AND s.status='Transferred' AND s.deleted_at IS NULL
             " . ($filters['grade_id'] > 0 ? 'AND s.grade_id=?' : '') .
                ($filters['stream_id'] > 0 ? ' AND s.stream_id=?' : ''),
            array_values(array_filter(
                [$this->tenantManager->tenantId(), $filters['grade_id'] > 0 ? $filters['grade_id'] : null, $filters['stream_id'] > 0 ? $filters['stream_id'] : null],
                static fn(mixed $value): bool => $value !== null
            ))
        )['total'] ?? 0);
        $withdrawalCount = (int)($this->db->queryOne(
            "SELECT COUNT(*) AS total
             FROM student_records sr JOIN students s ON s.id=sr.student_id
             WHERE s.tenant_id=? AND LOWER(sr.record_type) LIKE '%withdraw%'
               AND YEAR(sr.created_at)=? " .
                ($filters['grade_id'] > 0 ? 'AND s.grade_id=? ' : '') .
                ($filters['stream_id'] > 0 ? 'AND s.stream_id=? ' : ''),
            array_merge(
                [$this->tenantManager->tenantId(), (int)$filters['year_prefix']],
                array_values(array_filter(
                    [$filters['grade_id'] > 0 ? $filters['grade_id'] : null, $filters['stream_id'] > 0 ? $filters['stream_id'] : null],
                    static fn(mixed $value): bool => $value !== null
                ))
            )
        )['total'] ?? 0);

        $numericSummary = $this->db->queryOne(
            "SELECT ROUND(AVG(subject_average),1) AS average_percent
             FROM (
                 SELECT subject_id, AVG(student_average) AS subject_average
                 FROM (
                     SELECT sm.student_id, a.subject_id, AVG({$numericExpression}) AS student_average
                     {$numericFrom}
                     GROUP BY sm.student_id,a.subject_id
                 ) student_subject
                 GROUP BY subject_id
             ) subject_means",
            $assessmentParams
        ) ?? [];
        $numericTrend = $this->db->query(
            "SELECT academic_year, term, ROUND(AVG(subject_average),1) AS average_percent
             FROM (
                 SELECT academic_year,term,subject_id,AVG(student_average) AS subject_average
                 FROM (
                     SELECT a.academic_year,a.term,a.subject_id,sm.student_id,
                            AVG({$numericExpression}) AS student_average
                     {$numericFrom}
                     GROUP BY a.academic_year,a.term,a.subject_id,sm.student_id
                 ) student_subject
                 GROUP BY academic_year,term,subject_id
             ) subject_means
             GROUP BY academic_year,term ORDER BY academic_year,term",
            $assessmentParams
        );
        $subjectPerformance = $this->db->query(
            "SELECT sub.id,sub.name,sub.code,ROUND(AVG(student_average),1) AS average_percent,
                    COUNT(*) AS student_count
             FROM (
                 SELECT a.subject_id,sm.student_id,AVG({$numericExpression}) AS student_average
                 {$numericFrom}
                 GROUP BY a.subject_id,sm.student_id
             ) subject_students
             JOIN subjects sub ON sub.id=subject_students.subject_id
             GROUP BY sub.id,sub.name,sub.code ORDER BY average_percent DESC,sub.name",
            $assessmentParams
        );
        $classPerformance = $this->db->query(
            "SELECT g.id AS grade_id,g.name AS grade_name,st.id AS stream_id,st.name AS stream_name,
                    ROUND(AVG(student_average),1) AS average_percent,COUNT(*) AS student_count
             FROM (
                 SELECT a.class_id,sm.student_id,AVG({$numericExpression}) AS student_average
                 {$numericFrom}
                 GROUP BY a.class_id,sm.student_id
             ) class_students
             JOIN classes c ON c.id=class_students.class_id
             JOIN grades g ON g.id=c.grade_id
             JOIN streams st ON st.id=c.stream_id
             GROUP BY g.id,g.name,st.id,st.name ORDER BY g.level,st.name",
            $assessmentParams
        );
        $assessmentRows = $this->getAssessmentRows($assessmentWhere, $assessmentParams, $numericCondition, $numericExpression, $filters);
        $assessmentExpected = 0;
        $assessmentEntered = 0;
        foreach ($assessmentRows as &$row) {
            $row['expected_count'] = (int)$row['enrolled_count'] > 0
                ? (int)$row['enrolled_count']
                : (int)$row['current_count'];
            $row['entered_count'] = (int)$row['entered_count'];
            $row['completion_percent'] = $row['expected_count'] > 0
                ? round($row['entered_count'] / $row['expected_count'] * 100, 1)
                : null;
            $assessmentExpected += $row['expected_count'];
            $assessmentEntered += min($row['entered_count'], $row['expected_count']);
        }
        unset($row);
        $assessmentCompletion = $assessmentExpected > 0
            ? round($assessmentEntered / $assessmentExpected * 100, 1)
            : null;

        $cbeParams = $assessmentParams;
        $cbeRows = $this->db->query(
            "SELECT sm.grade_code AS code,COUNT(*) AS total
             FROM student_marks sm
            JOIN assessments a ON a.id=sm.assessment_id AND a.tenant_id=sm.tenant_id
            JOIN classes c ON c.id=a.class_id AND c.tenant_id=a.tenant_id
             WHERE {$assessmentWhere}
               AND sm.is_marked=1 AND sm.special_code IS NULL
               AND COALESCE(sm.is_missing,0)=0 AND COALESCE(sm.is_irregular,0)=0
               AND sm.grade_code IN ('EE1','EE2','ME1','ME2','AE1','AE2','BE1','BE2')
             GROUP BY sm.grade_code",
            $cbeParams
        );
        $cbeDistribution = array_fill_keys(self::ACHIEVEMENT_LEVELS, 0);
        foreach ($cbeRows as $row) {
            $cbeDistribution[$row['code']] = (int)$row['total'];
        }
        $numericGradeDistribution = $this->db->query(
            "SELECT sm.grade_code AS code,COUNT(*) AS total
             FROM student_marks sm
            JOIN assessments a ON a.id=sm.assessment_id AND a.tenant_id=sm.tenant_id
            JOIN classes c ON c.id=a.class_id AND c.tenant_id=a.tenant_id
            LEFT JOIN grading_scales gs ON gs.id=a.grading_scale_id AND gs.tenant_id=a.tenant_id
             WHERE {$assessmentWhere}
               AND sm.is_marked=1 AND sm.special_code IS NULL
               AND COALESCE(sm.is_missing,0)=0 AND COALESCE(sm.is_irregular,0)=0
               AND sm.grade_code IS NOT NULL AND sm.grade_code NOT IN ('X','Y','EE1','EE2','ME1','ME2','AE1','AE2','BE1','BE2')
               AND (gs.scale_type IS NULL OR UPPER(gs.scale_type)<>'CBC')
             GROUP BY sm.grade_code ORDER BY total DESC",
            $assessmentParams
        );
        $exceptionalMarks = $this->db->queryOne(
            "SELECT SUM(sm.special_code='X' OR sm.is_missing=1) AS missing_count,
                    SUM(sm.special_code='Y' OR sm.is_irregular=1) AS irregular_count
             FROM student_marks sm
             JOIN assessments a ON a.id=sm.assessment_id AND a.tenant_id=sm.tenant_id
             JOIN classes c ON c.id=a.class_id AND c.tenant_id=a.tenant_id
             WHERE {$assessmentWhere}",
            $assessmentParams
        ) ?? ['missing_count' => 0, 'irregular_count' => 0];

        $topStudents = [];
        $interventions = [];
        $studentTrends = [];
        if ($includeStudentDetails) {
            $topStudents = $this->db->query(
                "SELECT s.id,s.first_name,s.last_name,s.admission_number,g.name AS grade_name,st.name AS stream_name,
                        ROUND(AVG(student_average),1) AS average_percent,COUNT(*) AS subjects_count
                 FROM (
                     SELECT sm.student_id,a.subject_id,AVG({$numericExpression}) AS student_average
                     {$numericFrom}
                     GROUP BY sm.student_id,a.subject_id
                 ) student_subject
                 JOIN students s ON s.id=student_subject.student_id
                 LEFT JOIN grades g ON g.id=s.grade_id AND g.tenant_id=s.tenant_id
                 LEFT JOIN streams st ON st.id=s.stream_id AND st.tenant_id=s.tenant_id
                 GROUP BY s.id,s.first_name,s.last_name,s.admission_number,g.name,st.name
                 ORDER BY average_percent DESC,s.last_name,s.first_name LIMIT 10",
                $assessmentParams
            );
            $interventionWhere = ['sp.tenant_id=?', 's.tenant_id=sp.tenant_id', "sp.needs_intervention=1", 'sp.academic_year LIKE ?'];
            $interventionParams = [$this->tenantManager->tenantId(), $filters['year_prefix'] . '%'];
            if ($filters['term'] > 0) {
                $interventionWhere[] = 'sp.term=?';
                $interventionParams[] = $filters['term'];
            }
            if ($filters['subject_id'] > 0) {
                $interventionWhere[] = 'sp.subject_id=?';
                $interventionParams[] = $filters['subject_id'];
            }
            if ($filters['grade_id'] > 0) {
                $interventionWhere[] = 's.grade_id=?';
                $interventionParams[] = $filters['grade_id'];
            }
            if ($filters['stream_id'] > 0) {
                $interventionWhere[] = 's.stream_id=?';
                $interventionParams[] = $filters['stream_id'];
            }
            $interventions = $this->db->query(
                "SELECT s.id,s.first_name,s.last_name,s.admission_number,g.name AS grade_name,st.name AS stream_name,
                        sub.name AS subject_name,sp.average_score,sp.progress_status,sp.trend,sp.intervention_type
                 FROM student_performance sp JOIN students s ON s.id=sp.student_id AND s.tenant_id=sp.tenant_id
                 LEFT JOIN grades g ON g.id=s.grade_id AND g.tenant_id=s.tenant_id
                 LEFT JOIN streams st ON st.id=s.stream_id AND st.tenant_id=s.tenant_id
                 JOIN subjects sub ON sub.id=sp.subject_id AND sub.tenant_id=sp.tenant_id
                 WHERE " . implode(' AND ', $interventionWhere) . "
                 ORDER BY s.last_name,s.first_name LIMIT 100",
                $interventionParams
            );
            $studentTrends = $this->db->query(
                "SELECT trend,COUNT(*) AS total FROM student_performance sp
                 JOIN students s ON s.id=sp.student_id AND s.tenant_id=sp.tenant_id
                 WHERE sp.tenant_id=? AND s.tenant_id=sp.tenant_id AND sp.academic_year LIKE ? " .
                    ($filters['term'] > 0 ? 'AND sp.term=? ' : '') .
                    ($filters['subject_id'] > 0 ? 'AND sp.subject_id=? ' : '') .
                    ($filters['grade_id'] > 0 ? 'AND s.grade_id=? ' : '') .
                    ($filters['stream_id'] > 0 ? 'AND s.stream_id=? ' : '') .
                    "GROUP BY trend ORDER BY total DESC",
                array_values(array_merge(
                    [$this->tenantManager->tenantId(), $filters['year_prefix'] . '%'],
                    $filters['term'] > 0 ? [$filters['term']] : [],
                    $filters['subject_id'] > 0 ? [$filters['subject_id']] : [],
                    $filters['grade_id'] > 0 ? [$filters['grade_id']] : [],
                    $filters['stream_id'] > 0 ? [$filters['stream_id']] : []
                ))
            );
        }

        $attendanceRange = $this->attendanceRange($filters);
        $attendanceWhere = [
            'c.tenant_id=?',
            'a.attendance_date BETWEEN ? AND ?',
            "a.id=(SELECT MAX(a2.id) FROM attendance a2 JOIN classes c2 ON c2.id=a2.class_id
                  WHERE a2.student_id=a.student_id AND a2.attendance_date=a.attendance_date
                    AND c2.tenant_id=c.tenant_id AND c2.grade_id=c.grade_id AND c2.stream_id=c.stream_id)",
        ];
        $attendanceParams = [$this->tenantManager->tenantId(), $attendanceRange['from'], $attendanceRange['to']];
        if ($filters['grade_id'] > 0) {
            $attendanceWhere[] = 'c.grade_id=?';
            $attendanceParams[] = $filters['grade_id'];
        }
        if ($filters['stream_id'] > 0) {
            $attendanceWhere[] = 'c.stream_id=?';
            $attendanceParams[] = $filters['stream_id'];
        }
        $attendanceWhereSql = implode(' AND ', $attendanceWhere);
        $attendanceSummary = $this->db->queryOne(
            "SELECT COUNT(*) AS records,
                    SUM(a.status IN ('Present','Late')) AS attended,
                    SUM(a.status='Absent') AS absent,
                    SUM(a.status='Late') AS late
             FROM attendance a JOIN classes c ON c.id=a.class_id
             WHERE {$attendanceWhereSql}",
            $attendanceParams
        ) ?? [];
        $attendanceRate = (int)($attendanceSummary['records'] ?? 0) > 0
            ? round((int)$attendanceSummary['attended'] / (int)$attendanceSummary['records'] * 100, 1)
            : null;
        $periodExpression = match ($filters['attendance_interval']) {
            'weekly' => "DATE_FORMAT(a.attendance_date,'%x-W%v')",
            'monthly' => "DATE_FORMAT(a.attendance_date,'%Y-%m')",
            default => "DATE_FORMAT(a.attendance_date,'%Y-%m-%d')",
        };
        $attendanceTrend = $this->db->query(
            "SELECT {$periodExpression} AS period,COUNT(*) AS records,
                    SUM(a.status IN ('Present','Late')) AS attended,
                    SUM(a.status='Absent') AS absent,
                    ROUND(SUM(a.status IN ('Present','Late'))/COUNT(*)*100,1) AS attendance_percent
             FROM attendance a JOIN classes c ON c.id=a.class_id
             WHERE {$attendanceWhereSql}
             GROUP BY period ORDER BY period",
            $attendanceParams
        );
        $attendanceByClass = $this->db->query(
            "SELECT g.id AS grade_id,g.name AS grade_name,st.id AS stream_id,st.name AS stream_name,
                    COUNT(*) AS records,SUM(a.status IN ('Present','Late')) AS attended,
                    ROUND(SUM(a.status IN ('Present','Late'))/COUNT(*)*100,1) AS attendance_percent,
                    SUM(a.status='Late') AS late_count
             FROM attendance a JOIN classes c ON c.id=a.class_id
             JOIN grades g ON g.id=c.grade_id JOIN streams st ON st.id=c.stream_id
             WHERE {$attendanceWhereSql}
             GROUP BY g.id,g.name,st.id,st.name ORDER BY g.level,st.name",
            $attendanceParams
        );
        $attendanceByGender = $this->db->query(
            "SELECT COALESCE(NULLIF(s.gender,''),'Unspecified') AS gender,COUNT(*) AS records,
                    ROUND(SUM(a.status IN ('Present','Late'))/COUNT(*)*100,1) AS attendance_percent
             FROM attendance a JOIN classes c ON c.id=a.class_id JOIN students s ON s.id=a.student_id
             WHERE {$attendanceWhereSql}
             GROUP BY gender ORDER BY gender",
            $attendanceParams
        );
        $frequentAbsentees = $includeStudentDetails ? $this->db->query(
            "SELECT s.id,s.first_name,s.last_name,s.admission_number,COUNT(*) AS absence_count,
                    g.name AS grade_name,st.name AS stream_name
             FROM attendance a JOIN classes c ON c.id=a.class_id
             JOIN students s ON s.id=a.student_id
             LEFT JOIN grades g ON g.id=s.grade_id LEFT JOIN streams st ON st.id=s.stream_id
             WHERE {$attendanceWhereSql} AND a.status='Absent'
             GROUP BY s.id,s.first_name,s.last_name,s.admission_number,g.name,st.name
             HAVING COUNT(*)>=3 ORDER BY absence_count DESC LIMIT 25",
            $attendanceParams
        ) : [];

        $finance = null;
        if ($includeFinance) {
            [$invoiceWhere, $invoiceParams] = $this->invoiceScope($filters);
            $invoiceTotals = $this->db->queryOne(
                "SELECT COUNT(*) AS invoice_count,COALESCE(SUM(i.total_amount),0) AS billed,
                        COALESCE(SUM(i.balance),0) AS outstanding
                 FROM invoices i JOIN students s ON s.id=i.student_id
                 WHERE {$invoiceWhere}",
                $invoiceParams
            ) ?? [];
            $paymentWhere = $invoiceWhere;
            $paymentParams = $invoiceParams;
            if ($filters['date_from'] !== '') {
                $paymentWhere .= ' AND p.payment_date>=?';
                $paymentParams[] = $filters['date_from'];
            }
            if ($filters['date_to'] !== '') {
                $paymentWhere .= ' AND p.payment_date<=?';
                $paymentParams[] = $filters['date_to'];
            }
            $paymentScope = "payments p JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Approved'
                             JOIN invoices i ON i.id=p.invoice_id AND i.tenant_id=p.tenant_id
                             JOIN students s ON s.id=p.student_id AND s.tenant_id=p.tenant_id";
            $collected = $this->db->queryOne(
                "SELECT COUNT(p.id) AS payment_count,COALESCE(SUM(p.amount),0) AS total
                 FROM {$paymentScope} WHERE {$paymentWhere}",
                $paymentParams
            ) ?? [];
            $paymentsByMethod = $this->db->query(
                "SELECT p.payment_method,COALESCE(SUM(p.amount),0) AS total
                 FROM {$paymentScope} WHERE {$paymentWhere}
                 GROUP BY p.payment_method ORDER BY total DESC",
                $paymentParams
            );
            $feeInvoicesByClass = $this->db->query(
                "SELECT g.id AS grade_id,g.name AS grade_name,st.id AS stream_id,st.name AS stream_name,
                        COUNT(i.id) AS invoice_count,COALESCE(SUM(i.total_amount),0) AS billed,
                        COALESCE(SUM(i.balance),0) AS outstanding
                 FROM invoices i JOIN students s ON s.id=i.student_id
                 LEFT JOIN grades g ON g.id=s.grade_id LEFT JOIN streams st ON st.id=s.stream_id
                 WHERE {$invoiceWhere}
                 GROUP BY g.id,g.name,st.id,st.name ORDER BY g.level,st.name",
                $invoiceParams
            );
            $collectionsByClass = $this->db->query(
                "SELECT g.id AS grade_id,g.name AS grade_name,st.id AS stream_id,st.name AS stream_name,
                        COALESCE(SUM(p.amount),0) AS collected
                 FROM {$paymentScope}
                 LEFT JOIN grades g ON g.id=s.grade_id LEFT JOIN streams st ON st.id=s.stream_id
                 WHERE {$paymentWhere}
                 GROUP BY g.id,g.name,st.id,st.name",
                $paymentParams
            );
            $collectionIndex = [];
            foreach ($collectionsByClass as $row) {
                $collectionIndex[$row['grade_id'] . ':' . $row['stream_id']] = (float)$row['collected'];
            }
            foreach ($feeInvoicesByClass as &$row) {
                $row['collected'] = $collectionIndex[$row['grade_id'] . ':' . $row['stream_id']] ?? 0.0;
            }
            unset($row);
            $feesByTerm = $this->db->query(
                "SELECT i.term,COALESCE(SUM(i.total_amount),0) AS billed,
                        COALESCE(SUM(i.balance),0) AS outstanding
                 FROM invoices i JOIN students s ON s.id=i.student_id
                 WHERE {$invoiceWhere} GROUP BY i.term ORDER BY i.term",
                $invoiceParams
            );
            $collectionsByTerm = $this->db->query(
                "SELECT i.term,COALESCE(SUM(p.amount),0) AS collected
                 FROM {$paymentScope} WHERE {$paymentWhere}
                 GROUP BY i.term",
                $paymentParams
            );
            $termCollections = [];
            foreach ($collectionsByTerm as $row) {
                $termCollections[(int)$row['term']] = (float)$row['collected'];
            }
            foreach ($feesByTerm as &$row) {
                $row['collected'] = $termCollections[(int)$row['term']] ?? 0.0;
            }
            unset($row);
            $outstandingStudents = $includeStudentDetails ? $this->db->query(
                "SELECT s.id,s.first_name,s.last_name,s.admission_number,g.name AS grade_name,
                        st.name AS stream_name,i.invoice_number,i.academic_year,i.term,i.balance
                 FROM invoices i JOIN students s ON s.id=i.student_id
                 LEFT JOIN grades g ON g.id=s.grade_id LEFT JOIN streams st ON st.id=s.stream_id
                 WHERE {$invoiceWhere} AND i.balance>0
                 ORDER BY i.balance DESC,s.last_name,s.first_name LIMIT 100",
                $invoiceParams
            ) : [];
            $billed = (float)($invoiceTotals['billed'] ?? 0);
            $collectedAmount = (float)($collected['total'] ?? 0);
            $finance = [
                'invoice_count' => (int)($invoiceTotals['invoice_count'] ?? 0),
                'billed' => $billed,
                'collected' => $collectedAmount,
                'outstanding' => (float)($invoiceTotals['outstanding'] ?? 0),
                'collection_percent' => $billed > 0 ? round($collectedAmount / $billed * 100, 1) : null,
                'payments_by_method' => $paymentsByMethod,
                'fees_by_class' => $feeInvoicesByClass,
                'fees_by_term' => $feesByTerm,
                'outstanding_students' => $outstandingStudents,
            ];
        }

        $attendancePeriod = $attendanceRange['from'] . ' – ' . $attendanceRange['to'];
        $operational = $this->getOperationalData($filters);
        return [
            'overview' => [
                'students' => (int)($population['students'] ?? 0),
                'male' => (int)($population['male'] ?? 0),
                'female' => (int)($population['female'] ?? 0),
                'other_gender' => (int)($population['other_gender'] ?? 0),
                'teachers' => $teacherCount,
                'classes' => (int)($classCounts['classes'] ?? 0),
                'streams' => (int)($classCounts['streams'] ?? 0),
                'attendance_percent' => $attendanceRate,
                'assessment_completion' => $assessmentCompletion,
                'academic_average' => $numericSummary['average_percent'] ?? null,
                'new_admissions' => $newAdmissions,
                'transferred' => $transferCount,
                'withdrawals' => $withdrawalCount,
                'student_teacher_ratio' => $teacherCount > 0 ? round((int)($population['students'] ?? 0) / $teacherCount, 1) : null,
            ],
            'gender_distribution' => $genderDistribution,
            'by_grade' => $byGrade,
            'enrollment_trend' => $enrollmentTrend,
            'numeric_trend' => $numericTrend,
            'subject_performance' => $subjectPerformance,
            'class_performance' => $classPerformance,
            'assessments' => $assessmentRows,
            'assessment_completion_count' => ['entered' => $assessmentEntered, 'expected' => $assessmentExpected],
            'cbe_distribution' => $cbeDistribution,
            'numeric_grade_distribution' => $numericGradeDistribution,
            'exceptional_marks' => [
                'missing' => (int)($exceptionalMarks['missing_count'] ?? 0),
                'irregular' => (int)($exceptionalMarks['irregular_count'] ?? 0),
            ],
            'top_students' => $topStudents,
            'interventions' => $interventions,
            'student_trends' => $studentTrends,
            'attendance_summary' => [
                'records' => (int)($attendanceSummary['records'] ?? 0),
                'attended' => (int)($attendanceSummary['attended'] ?? 0),
                'absent' => (int)($attendanceSummary['absent'] ?? 0),
                'late' => (int)($attendanceSummary['late'] ?? 0),
                'percent' => $attendanceRate,
                'period' => $attendancePeriod,
            ],
            'attendance_trend' => $attendanceTrend,
            'attendance_by_class' => $attendanceByClass,
            'attendance_by_gender' => $attendanceByGender,
            'frequent_absentees' => $frequentAbsentees,
            'operational' => $operational,
            'finance' => $finance,
        ];
    }

    private function getOperationalData(array $filters): array
    {
        $from = $filters['date_from'] !== '' ? $filters['date_from'] : $filters['year_prefix'] . '-01-01';
        $to = $filters['date_to'] !== '' ? $filters['date_to'] : $filters['year_prefix'] . '-12-31';
        $studentScope = ['s.tenant_id=?', 's.deleted_at IS NULL'];
        $studentParams = [$this->tenantManager->tenantId()];
        if ($filters['grade_id'] > 0) { $studentScope[] = 's.grade_id=?'; $studentParams[] = $filters['grade_id']; }
        if ($filters['stream_id'] > 0) { $studentScope[] = 's.stream_id=?'; $studentParams[] = $filters['stream_id']; }
        $studentWhere = implode(' AND ', $studentScope);

        $discipline = $this->db->queryOne(
            "SELECT COUNT(*) AS total,SUM(dc.status IN ('Reported','Under Review')) AS open_cases,
                    SUM(dc.severity IN ('High','Critical')) AS serious_cases
             FROM discipline_cases dc JOIN students s ON s.id=dc.student_id
             WHERE dc.case_date BETWEEN ? AND ? AND {$studentWhere}", array_merge([$from,$to],$studentParams)
        ) ?? [];
        $leave = $this->db->queryOne(
            "SELECT COUNT(*) AS requests,SUM(status='pending') AS pending,SUM(status='approved') AS approved,
                    SUM(CASE WHEN status='approved' THEN days_count ELSE 0 END) AS approved_days
             FROM hr_leave_requests l JOIN users u ON u.id=l.staff_user_id
             WHERE u.tenant_id=? AND l.start_date<=? AND l.end_date>=?",
            [$this->tenantManager->tenantId(),$to,$from]
        ) ?? [];
        $library = $this->db->queryOne(
            "SELECT (SELECT COUNT(*) FROM library_books b
                     WHERE b.tenant_id=? AND b.is_active=1) AS titles,
                    (SELECT COUNT(*) FROM library_copies cp JOIN library_books b ON b.id=cp.book_id AND b.tenant_id=cp.tenant_id
                     WHERE cp.tenant_id=? AND cp.status='Available') AS available_copies,
                    (SELECT COUNT(*) FROM library_loans l JOIN library_copies cp ON cp.id=l.copy_id AND cp.tenant_id=l.tenant_id
                     JOIN library_books b ON b.id=cp.book_id AND b.tenant_id=l.tenant_id
                     WHERE l.tenant_id=? AND l.status='Borrowed' AND l.returned_at IS NULL) AS open_loans,
                    (SELECT COUNT(*) FROM library_loans l JOIN library_copies cp ON cp.id=l.copy_id AND cp.tenant_id=l.tenant_id
                     JOIN library_books b ON b.id=cp.book_id AND b.tenant_id=l.tenant_id
                     WHERE l.tenant_id=? AND l.status='Borrowed' AND l.returned_at IS NULL AND l.due_date<CURDATE()) AS overdue_loans,
                    (SELECT COUNT(*) FROM library_loans l JOIN library_copies cp ON cp.id=l.copy_id AND cp.tenant_id=l.tenant_id
                     JOIN library_books b ON b.id=cp.book_id AND b.tenant_id=l.tenant_id
                     WHERE l.tenant_id=? AND l.checkout_date BETWEEN ? AND ?) AS period_loans",
            [
                $this->tenantManager->tenantId(), $this->tenantManager->tenantId(),
                $this->tenantManager->tenantId(), $this->tenantManager->tenantId(),
                $this->tenantManager->tenantId(), $from, $to,
            ]
        ) ?? [];
        $elearning = $this->db->queryOne(
            "SELECT COUNT(DISTINCT ec.id) AS courses,SUM(ec.is_published=1) AS published_courses,
                    (SELECT COUNT(*) FROM elearning_lessons el JOIN elearning_sections es ON es.id=el.section_id
                     JOIN elearning_courses ec2 ON ec2.id=es.course_id JOIN classes c2 ON c2.id=ec2.class_id
                     WHERE c2.tenant_id=? AND ec2.is_published=1 AND el.is_published=1) AS published_lessons,
                    (SELECT COUNT(*) FROM elearning_online_exams ex JOIN elearning_courses ec2 ON ec2.id=ex.course_id
                     JOIN classes c2 ON c2.id=ec2.class_id WHERE c2.tenant_id=?) AS online_exams,
                    (SELECT COUNT(*) FROM elearning_online_attempts ea
                     JOIN elearning_online_exams ex ON ex.id=ea.exam_id
                     JOIN elearning_courses ec2 ON ec2.id=ex.course_id JOIN classes c2 ON c2.id=ec2.class_id
                     WHERE c2.tenant_id=? AND ea.status='Submitted' AND ea.submitted_at BETWEEN ? AND ?) AS submitted_attempts,
                    (SELECT ROUND(AVG(ea.percentage),1) FROM elearning_online_attempts ea
                     JOIN elearning_online_exams ex ON ex.id=ea.exam_id
                     JOIN elearning_courses ec2 ON ec2.id=ex.course_id JOIN classes c2 ON c2.id=ec2.class_id
                     WHERE c2.tenant_id=? AND ea.status='Submitted' AND ea.submitted_at BETWEEN ? AND ?) AS average_exam_score
             FROM elearning_courses ec JOIN classes c ON c.id=ec.class_id
             WHERE c.tenant_id=?",
            [
                $this->tenantManager->tenantId(), $this->tenantManager->tenantId(), $this->tenantManager->tenantId(),
                $from.' 00:00:00', $to.' 23:59:59', $this->tenantManager->tenantId(),
                $from.' 00:00:00', $to.' 23:59:59', $this->tenantManager->tenantId(),
            ]
        ) ?? [];
        $tripWhere = ['tt.tenant_id=?', 'tt.trip_date BETWEEN ? AND ?'];
        $tripParams = [$this->tenantManager->tenantId(),$from,$to];
        if ($filters['grade_id'] > 0 || $filters['stream_id'] > 0) {
            $tripWhere[] = 'EXISTS (SELECT 1 FROM transport_trip_attendance tta
                JOIN students ts ON ts.id=tta.student_id AND ts.tenant_id=tta.tenant_id
                WHERE tta.trip_id=tt.id AND tta.tenant_id=tt.tenant_id'
                . ($filters['grade_id'] > 0 ? ' AND ts.grade_id=?' : '')
                . ($filters['stream_id'] > 0 ? ' AND ts.stream_id=?' : '') . ')';
            if ($filters['grade_id'] > 0) $tripParams[] = $filters['grade_id'];
            if ($filters['stream_id'] > 0) $tripParams[] = $filters['stream_id'];
        }
        $transport = $this->db->queryOne(
            "SELECT COUNT(*) AS trips,SUM(tt.status='Completed') AS completed,
                    SUM(tt.incident_notes IS NOT NULL AND tt.incident_notes<>'') AS incidents
             FROM transport_trips tt
             JOIN transport_vehicles tv ON tv.id=tt.vehicle_id AND tv.tenant_id=tt.tenant_id
             WHERE " . implode(' AND ',$tripWhere), $tripParams
        ) ?? [];
        $transport['active_allocations'] = $this->db->queryOne(
            "SELECT COUNT(*) AS total FROM transport_student_allocations ta
             JOIN students s ON s.id=ta.student_id AND s.tenant_id=ta.tenant_id
             JOIN transport_vehicles tv ON tv.id=ta.vehicle_id AND tv.tenant_id=ta.tenant_id
             WHERE ta.tenant_id=? AND ta.status='Active' AND {$studentWhere}",
            array_merge([$this->tenantManager->tenantId()],$studentParams)
        )['total'] ?? 0;
        $transport['boarded'] = $this->db->queryOne(
            "SELECT COUNT(*) AS total FROM transport_trip_attendance tta
             JOIN transport_trips tt ON tt.id=tta.trip_id AND tt.tenant_id=tta.tenant_id
             JOIN transport_vehicles tv ON tv.id=tt.vehicle_id AND tv.tenant_id=tt.tenant_id
             JOIN students s ON s.id=tta.student_id AND s.tenant_id=tta.tenant_id
             WHERE tt.tenant_id=? AND tt.trip_date BETWEEN ? AND ? AND tta.status IN ('Boarded','Dropped Off') AND {$studentWhere}",
            array_merge([$this->tenantManager->tenantId(),$from,$to],$studentParams)
        )['total'] ?? 0;
        $transport['passengers_recorded'] = $this->db->queryOne(
            "SELECT COUNT(*) AS total FROM transport_trip_attendance tta
             JOIN transport_trips tt ON tt.id=tta.trip_id AND tt.tenant_id=tta.tenant_id
             JOIN transport_vehicles tv ON tv.id=tt.vehicle_id AND tv.tenant_id=tt.tenant_id
             JOIN students s ON s.id=tta.student_id AND s.tenant_id=tta.tenant_id
             WHERE tt.tenant_id=? AND tt.trip_date BETWEEN ? AND ? AND tta.status<>'Not Boarded' AND {$studentWhere}",
            array_merge([$this->tenantManager->tenantId(),$from,$to],$studentParams)
        )['total'] ?? 0;
        $governance = $this->db->queryOne(
            "SELECT COUNT(*) AS active_members,SUM(committee='BOM') AS bom_members,SUM(committee='PTA') AS pta_members
             FROM school_governance_members WHERE tenant_id=? AND is_active=1 AND deleted_at IS NULL AND (end_date IS NULL OR end_date>=CURDATE())",
            [$this->tenantManager->tenantId()]
        ) ?? [];

        return [
            'period'=>$from.' to '.$to,
            'discipline'=>array_map('intval',$discipline),
            'leave'=>array_map('intval',$leave),
            'library'=>array_map('intval',$library),
            'elearning'=>[
                'courses'=>(int)($elearning['courses']??0),'published_courses'=>(int)($elearning['published_courses']??0),
                'published_lessons'=>(int)($elearning['published_lessons']??0),'online_exams'=>(int)($elearning['online_exams']??0),
                'submitted_attempts'=>(int)($elearning['submitted_attempts']??0),'average_exam_score'=>$elearning['average_exam_score']??null,
            ],
            'transport'=>array_map('intval',$transport),
            'governance'=>array_map('intval',$governance),
        ];
    }

    private function getAssessmentRows(
        string $assessmentWhere,
        array $assessmentParams,
        string $numericCondition,
        string $numericExpression,
        array $filters
    ): array {
        $rows = $this->db->query(
            "SELECT a.id,a.title,a.assessment_date,a.academic_year,a.term,a.max_score,
                    sub.name AS subject_name,g.name AS grade_name,st.name AS stream_name,
                    (SELECT COUNT(DISTINCT ce.student_id) FROM class_enrollments ce
                     WHERE ce.class_id=a.class_id AND ce.status='Enrolled') AS enrolled_count,
                    (SELECT COUNT(DISTINCT cur.id) FROM students cur
                     WHERE cur.grade_id=c.grade_id AND cur.stream_id=c.stream_id
                       AND cur.tenant_id=a.tenant_id
                       AND cur.status='Active' AND cur.is_active=1 AND cur.deleted_at IS NULL) AS current_count,
                    (SELECT COUNT(DISTINCT entered.student_id) FROM student_marks entered
                     WHERE entered.assessment_id=a.id AND entered.tenant_id=a.tenant_id AND entered.is_marked=1) AS entered_count,
                    ROUND(AVG(CASE WHEN {$numericCondition} THEN {$numericExpression} END),1) AS average_percent
             FROM assessments a JOIN classes c ON c.id=a.class_id
             JOIN subjects sub ON sub.id=a.subject_id JOIN grades g ON g.id=c.grade_id
             JOIN streams st ON st.id=c.stream_id
             LEFT JOIN student_marks sm ON sm.assessment_id=a.id AND sm.tenant_id=a.tenant_id
             LEFT JOIN grading_scales gs ON gs.id=a.grading_scale_id AND gs.tenant_id=a.tenant_id
             WHERE {$assessmentWhere}
             GROUP BY a.id,a.title,a.assessment_date,a.academic_year,a.term,a.max_score,
                      sub.name,g.name,st.name,c.grade_id,c.stream_id
             ORDER BY a.assessment_date DESC,a.id DESC LIMIT 500",
            $assessmentParams
        );
        return $rows;
    }

    private function assessmentScope(array $filters, bool $includeAssessment = true): array
    {
        $where = ['a.tenant_id=?', 'c.tenant_id=a.tenant_id', "a.status<>'Cancelled'", 'LEFT(a.academic_year,4)=?'];
        $params = [$this->tenantManager->tenantId(), $filters['year_prefix']];
        if ($filters['term'] > 0) {
            $where[] = 'a.term=?';
            $params[] = $filters['term'];
        }
        if ($includeAssessment && $filters['assessment_id'] > 0) {
            $where[] = 'a.id=?';
            $params[] = $filters['assessment_id'];
        }
        if ($filters['grade_id'] > 0) {
            $where[] = 'c.grade_id=?';
            $params[] = $filters['grade_id'];
        }
        if ($filters['stream_id'] > 0) {
            $where[] = 'c.stream_id=?';
            $params[] = $filters['stream_id'];
        }
        if ($filters['subject_id'] > 0) {
            $where[] = 'a.subject_id=?';
            $params[] = $filters['subject_id'];
        }
        if ($filters['date_from'] !== '') {
            $where[] = 'a.assessment_date>=?';
            $params[] = $filters['date_from'];
        }
        if ($filters['date_to'] !== '') {
            $where[] = 'a.assessment_date<=?';
            $params[] = $filters['date_to'];
        }
        return [implode(' AND ', $where), $params];
    }

    private function invoiceScope(array $filters): array
    {
        $where = ["i.status<>'Cancelled'", 'i.tenant_id=?', 's.tenant_id=i.tenant_id', 'LEFT(i.academic_year,4)=?'];
        $params = [$this->tenantManager->tenantId(), $filters['year_prefix']];
        if ($filters['term'] > 0) {
            $where[] = 'i.term=?';
            $params[] = $filters['term'];
        }
        if ($filters['grade_id'] > 0) {
            $where[] = 's.grade_id=?';
            $params[] = $filters['grade_id'];
        }
        if ($filters['stream_id'] > 0) {
            $where[] = 's.stream_id=?';
            $params[] = $filters['stream_id'];
        }
        return [implode(' AND ', $where), $params];
    }

    private function admissionRange(array $filters): array
    {
        $year = (int)$filters['year_prefix'];
        return [
            'from' => $filters['date_from'] !== '' ? $filters['date_from'] : sprintf('%04d-01-01', $year),
            'to' => $filters['date_to'] !== '' ? $filters['date_to'] : sprintf('%04d-12-31', $year),
        ];
    }

    private function attendanceRange(array $filters): array
    {
        $end = $filters['date_to'] !== '' ? $filters['date_to'] : date('Y-m-d');
        $start = $filters['date_from'] !== ''
            ? $filters['date_from']
            : date('Y-m-d', strtotime($end . ' -29 days'));
        return ['from' => $start, 'to' => $end];
    }
}
