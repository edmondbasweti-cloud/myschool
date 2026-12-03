<?php
declare(strict_types=1);
namespace E2060\Controllers;

use E2060\Services\AuthService;
use E2060\Core\Database;
use E2060\Core\TenantManager;
use E2060\Services\AnalyticsService;
use E2060\Services\ExcelExportService;
use E2060\Services\PdfExportService;
use E2060\Services\PermissionService;
use DateTimeImmutable;

class ReportsController extends Controller
{
    public function __construct(
        private AuthService $auth,
        private Database $db,
        private AnalyticsService $analyticsService,
        private PermissionService $permissions,
        private PdfExportService $pdf,
        private ExcelExportService $excel,
        private TenantManager $tenantManager
    ) {
    }

    public function academic(): string
    {
        $user    = $this->auth->getCurrentUser();
        $term    = $_GET['term'] ?? '';
        $year    = (int)($_GET['year'] ?? date('Y'));
        $classId = (int)($_GET['class_id'] ?? 0);
        $classes = $this->db->query(
            "SELECT s.id, CONCAT(g.name,' ',s.name) AS label
             FROM streams s JOIN grades g ON g.id=s.grade_id AND g.tenant_id=s.tenant_id
             WHERE s.tenant_id=? ORDER BY g.level,s.name",
            [$this->tenantManager->tenantId()]
        );
        $results = $classId ? $this->db->query(
            "SELECT s.first_name, s.last_name, s.admission_number,
                    ROUND(AVG(sm.score/a.max_score*100),1) avg_pct,
                    COUNT(DISTINCT sm.assessment_id) assessments
             FROM students s
             JOIN student_marks sm ON sm.student_id=s.id AND sm.tenant_id=s.tenant_id
             JOIN assessments a ON a.id=sm.assessment_id AND a.class_id=? AND a.tenant_id=s.tenant_id
             WHERE s.stream_id=? AND s.tenant_id=? AND s.deleted_at IS NULL
             GROUP BY s.id ORDER BY avg_pct DESC", [$classId, $classId, $this->tenantManager->tenantId()]
        ) : [];
        return $this->view('reports/academic', compact('user','classes','classId','term','year','results'));
    }

    public function analytics(): string
    {
        $user = $this->auth->getCurrentUser();
        if (!$user || !$this->permissions->can('reports.view')) {
            http_response_code(403);
            return 'You are not authorized to view school analytics.';
        }
        [$filters, $filterWarning] = $this->analyticsFilters();
        $options = $this->analyticsService->getFilterOptions();
        $assessmentOptions = $this->analyticsService->getAssessments($filters);
        $canManageReports = $this->permissions->can('reports.manage');
        $canViewAcademic = $this->permissions->canAny(['academics.view', 'reports.manage']);
        $canViewRoster = $this->permissions->canAny(['students.view', 'reports.manage']);
        $canViewFinance = $this->permissions->can('finance.manage');
        $data = $this->analyticsService->getDashboardData($filters, $canManageReports, $canViewFinance);
        return $this->view('reports/analytics', array_merge($data, [
            'user' => $user,
            'filters' => $filters,
            'options' => $options,
            'assessmentOptions' => $assessmentOptions,
            'filterWarning' => $filterWarning,
            'canManageReports' => $canManageReports,
            'canViewAcademic' => $canViewAcademic,
            'canViewRoster' => $canViewRoster,
            'canViewFinance' => $canViewFinance,
        ]));
    }

    public function analyticsPdf(): never
    {
        if (!$this->permissions->can('reports.manage')) {
            http_response_code(403);
            echo 'You are not authorized to export school analytics.';
            exit;
        }
        [$filters] = $this->analyticsFilters();
        $data = $this->analyticsService->getDashboardData(
            $filters,
            true,
            $this->permissions->can('finance.manage')
        );
        $html = $this->analyticsPdfHtml($data, $filters);
        $content = $this->pdf->render('School Management Analytics', $html, 'reports.manage', 'L');
        $this->download($content, 'school-analytics.pdf', 'application/pdf');
    }

    public function analyticsExcel(): never
    {
        if (!$this->permissions->can('reports.manage')) {
            http_response_code(403);
            echo 'You are not authorized to export school analytics.';
            exit;
        }
        [$filters] = $this->analyticsFilters();
        $data = $this->analyticsService->getDashboardData(
            $filters,
            true,
            $this->permissions->can('finance.manage')
        );
        $sheets = $this->analyticsExcelSheets($data, $filters);
        $content = $this->excel->generate($sheets, 'reports.manage');
        $this->download(
            $content,
            'school-analytics.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );
    }

    private function analyticsFilters(): array
    {
        $options = $this->analyticsService->getFilterOptions();
        $years = array_values(array_filter(array_map(
            static fn(array $row): string => (string)$row['value'],
            $options['years']
        )));
        $requestedYear = trim((string)($_GET['year'] ?? date('Y')));
        $year = in_array($requestedYear, $years, true)
            ? $requestedYear
            : ($years[0] ?? (string)date('Y'));
        if (!in_array($year, $years, true) && $years !== []) {
            foreach ($years as $availableYear) {
                if (substr($availableYear, 0, 4) === date('Y')) {
                    $year = $availableYear;
                    break;
                }
            }
        }
        $yearPrefix = substr($year, 0, 4);
        if (!preg_match('/^\d{4}$/', $yearPrefix)) {
            $yearPrefix = date('Y');
            $year = $yearPrefix;
        }
        $term = filter_var($_GET['term'] ?? 0, FILTER_VALIDATE_INT);
        $term = in_array($term, [1, 2, 3], true) ? $term : 0;
        $gradeId = $this->validOptionId($_GET['grade_id'] ?? 0, $options['grades']);
        $streamId = $this->validOptionId($_GET['stream_id'] ?? 0, $options['streams']);
        $subjectId = $this->validOptionId($_GET['subject_id'] ?? 0, $options['subjects']);
        $assessmentId = filter_var($_GET['assessment_id'] ?? 0, FILTER_VALIDATE_INT);
        $assessmentId = $assessmentId === false ? 0 : max(0, $assessmentId);
        $dateFrom = $this->validAnalyticsDate((string)($_GET['date_from'] ?? ''));
        $dateTo = $this->validAnalyticsDate((string)($_GET['date_to'] ?? ''));
        $warning = '';
        if (($dateFrom === null && trim((string)($_GET['date_from'] ?? '')) !== '')
            || ($dateTo === null && trim((string)($_GET['date_to'] ?? '')) !== '')) {
            $warning = 'One or more dates were invalid and have been omitted.';
        }
        if ($dateFrom !== null && $dateTo !== null && $dateFrom > $dateTo) {
            $dateFrom = null;
            $dateTo = null;
            $warning = 'The date range was reversed; the date filter has been cleared.';
        }
        $interval = (string)($_GET['attendance_interval'] ?? 'daily');
        if (!in_array($interval, ['daily', 'weekly', 'monthly'], true)) {
            $interval = 'daily';
        }
        return [[
            'year' => $year,
            'year_prefix' => $yearPrefix,
            'term' => $term,
            'assessment_id' => $assessmentId,
            'grade_id' => $gradeId,
            'stream_id' => $streamId,
            'subject_id' => $subjectId,
            'date_from' => $dateFrom ?? '',
            'date_to' => $dateTo ?? '',
            'attendance_interval' => $interval,
        ], $warning];
    }

    private function validOptionId(mixed $value, array $options): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            return 0;
        }
        foreach ($options as $option) {
            if ((int)$option['id'] === $id) {
                return $id;
            }
        }
        return 0;
    }

    private function validAnalyticsDate(string $value): ?string
    {
        if ($value === '') {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        return $date && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d') === $value
                ? $value
                : null;
    }

    private function analyticsPdfHtml(array $data, array $filters): string
    {
        $overview = $data['overview'];
        $rows = [
            ['Academic year / term', $filters['year'] . ($filters['term'] > 0 ? ' / Term ' . $filters['term'] : ' / All terms')],
            ['Active students', number_format($overview['students'])],
            ['Male / female learners', number_format($overview['male']) . ' / ' . number_format($overview['female'])],
            ['Active teachers', number_format($overview['teachers'])],
            ['Classes / streams', number_format($overview['classes']) . ' / ' . number_format($overview['streams'])],
            ['Admissions / transferred / documented withdrawals', number_format($overview['new_admissions']) . ' / ' . number_format($overview['transferred']) . ' / ' . number_format($overview['withdrawals'])],
            ['Student-to-teacher ratio', $overview['student_teacher_ratio'] === null ? 'No data' : '1 : ' . number_format((float)$overview['student_teacher_ratio'], 1)],
            ['Mean of per-student, per-subject numeric averages', $overview['academic_average'] === null ? 'No data' : number_format((float)$overview['academic_average'], 1) . '%'],
            ['Attendance (Present + Late / recorded entries)', $overview['attendance_percent'] === null ? 'No data' : number_format((float)$overview['attendance_percent'], 1) . '%'],
            ['Attendance entries / absent / late', number_format($data['attendance_summary']['records']) . ' / ' . number_format($data['attendance_summary']['absent']) . ' / ' . number_format($data['attendance_summary']['late'])],
            ['Assessment completion', $overview['assessment_completion'] === null ? 'No data' : number_format((float)$overview['assessment_completion'], 1) . '%'],
        ];
        if ($data['finance'] !== null) {
            $rows[] = ['Fees billed', 'KES ' . number_format((float)$data['finance']['billed'], 2)];
            $rows[] = ['Approved payments collected', 'KES ' . number_format((float)$data['finance']['collected'], 2)];
            $rows[] = ['Outstanding fees', 'KES ' . number_format((float)$data['finance']['outstanding'], 2)];
            $rows[] = ['Collection percentage', $data['finance']['collection_percent'] === null ? 'No data' : number_format((float)$data['finance']['collection_percent'], 1) . '%'];
        }
        $html = '<h2>Management summary</h2><table class="report"><thead><tr><th>Measure</th><th>Result</th></tr></thead><tbody>';
        foreach ($rows as [$label, $value]) {
            $html .= '<tr><td>' . $this->escape((string)$label) . '</td><td>' . $this->escape((string)$value) . '</td></tr>';
        }
        $html .= '</tbody></table><h2>Subject performance</h2>' . $this->pdfTable(
            ['Subject', 'Mean numeric score', 'Students'],
            array_map(static fn(array $row): array => [
                $row['name'],
                $row['average_percent'] === null ? '—' : number_format((float)$row['average_percent'], 1) . '%',
                (int)$row['student_count'],
            ], $data['subject_performance'])
        );
        $ops = $data['operational'];
        $html .= '<h2>Whole-school operations (' . $this->escape($ops['period']) . ')</h2>' . $this->pdfTable(
            ['Module', 'Measure', 'Value'],
            [
                ['Discipline', 'Cases / open / high-critical', (int)($ops['discipline']['total']??0) . ' / ' . (int)($ops['discipline']['open_cases']??0) . ' / ' . (int)($ops['discipline']['serious_cases']??0)],
                ['Staff leave', 'Requests / pending / approved days', (int)($ops['leave']['requests']??0) . ' / ' . (int)($ops['leave']['pending']??0) . ' / ' . (int)($ops['leave']['approved_days']??0)],
                ['Library', 'Titles / active loans / overdue', (int)($ops['library']['titles']??0) . ' / ' . (int)($ops['library']['open_loans']??0) . ' / ' . (int)($ops['library']['overdue_loans']??0)],
                ['eLearning', 'Published courses / lessons / submitted attempts', (int)($ops['elearning']['published_courses']??0) . ' / ' . (int)($ops['elearning']['published_lessons']??0) . ' / ' . (int)($ops['elearning']['submitted_attempts']??0)],
                ['Transport', 'Active allocations / completed trips / incidents', (int)($ops['transport']['active_allocations']??0) . ' / ' . (int)($ops['transport']['completed']??0) . ' / ' . (int)($ops['transport']['incidents']??0)],
                ['Governance', 'Active members / BOM / PTA', (int)($ops['governance']['active_members']??0) . ' / ' . (int)($ops['governance']['bom_members']??0) . ' / ' . (int)($ops['governance']['pta_members']??0)],
            ]
        );
        $html .= '<h2>Assessment completion and performance</h2>' . $this->pdfTable(
            ['Assessment', 'Subject', 'Class / stream', 'Entered / expected', 'Completion', 'Numeric mean'],
            array_map(static fn(array $row): array => [
                $row['title'],
                $row['subject_name'],
                $row['grade_name'] . ' / ' . $row['stream_name'],
                $row['entered_count'] . ' / ' . $row['expected_count'],
                $row['completion_percent'] === null ? '—' : number_format((float)$row['completion_percent'], 1) . '%',
                $row['average_percent'] === null ? '—' : number_format((float)$row['average_percent'], 1) . '%',
            ], $data['assessments'])
        );
        $gradeRows = [];
        foreach ($data['cbe_distribution'] as $level => $count) {
            $gradeRows[] = ['CBE achievement', $level, (int)$count];
        }
        foreach ($data['numeric_grade_distribution'] as $row) {
            $gradeRows[] = ['Numeric / letter grade', $row['code'], (int)$row['total']];
        }
        $gradeRows[] = ['Missing marks', 'X', $data['exceptional_marks']['missing']];
        $gradeRows[] = ['Irregularities', 'Y', $data['exceptional_marks']['irregular']];
        $html .= '<h2>Grade distribution and assessment exceptions</h2>' . $this->pdfTable(
            ['Assessment type', 'Grade / code', 'Records'],
            $gradeRows
        );
        $html .= '<h2>Enrolment trend</h2>' . $this->pdfTable(
            ['Period', 'New admissions'],
            array_map(static fn(array $row): array => [$row['label'], (int)$row['total']], $data['enrollment_trend'])
        );
        $learnerRows = [];
        foreach ($data['top_students'] as $row) {
            $learnerRows[] = [
                'Top learner',
                $row['first_name'] . ' ' . $row['last_name'],
                $row['admission_number'],
                $row['grade_name'] . ' / ' . $row['stream_name'],
                number_format((float)$row['average_percent'], 1) . '%',
            ];
        }
        foreach ($data['interventions'] as $row) {
            $learnerRows[] = [
                'Intervention',
                $row['first_name'] . ' ' . $row['last_name'],
                $row['admission_number'],
                $row['grade_name'] . ' / ' . $row['stream_name'],
                $row['intervention_type'] ?? $row['progress_status'] ?? 'Review',
            ];
        }
        $html .= '<h2>Learner performance and intervention</h2>' . $this->pdfTable(
            ['Analysis', 'Learner', 'Admission No.', 'Class / stream', 'Result / follow-up'],
            $learnerRows
        );
        $html .= '<h2>Attendance (' . $this->escape($data['attendance_summary']['period']) . ')</h2>' . $this->pdfTable(
            ['Class / stream', 'Attendance rate', 'Late entries', 'Recorded entries'],
            array_map(static fn(array $row): array => [
                $row['grade_name'] . ' / ' . $row['stream_name'],
                number_format((float)$row['attendance_percent'], 1) . '%',
                (int)$row['late_count'],
                (int)$row['records'],
            ], $data['attendance_by_class'])
        );
        $html .= '<h2>Attendance trend</h2>' . $this->pdfTable(
            ['Period','Attendance rate','Recorded entries','Absent'],
            array_map(static fn(array $row): array => [
                $row['period'],number_format((float)$row['attendance_percent'],1) . '%',(int)$row['records'],(int)$row['absent'],
            ],$data['attendance_trend'])
        );
        if ($data['finance'] !== null) {
            $html .= '<h2>Fees by class and stream</h2>' . $this->pdfTable(
                ['Class / stream', 'Billed (KES)', 'Collected (KES)', 'Outstanding (KES)'],
                array_map(static fn(array $row): array => [
                    $row['grade_name'] . ' / ' . $row['stream_name'],
                    number_format((float)$row['billed'], 2),
                    number_format((float)$row['collected'], 2),
                    number_format((float)$row['outstanding'], 2),
                ], $data['finance']['fees_by_class'])
            );
            $html .= '<h2>Collections by payment method</h2>' . $this->pdfTable(
                ['Payment method', 'Collected (KES)'],
                array_map(static fn(array $row): array => [
                    $row['payment_method'],
                    number_format((float)$row['total'], 2),
                ], $data['finance']['payments_by_method'])
            );
            $html .= '<h2>Fees by term</h2>' . $this->pdfTable(
                ['Term', 'Billed (KES)', 'Collected (KES)', 'Outstanding (KES)'],
                array_map(static fn(array $row): array => [
                    'Term ' . $row['term'],
                    number_format((float)$row['billed'], 2),
                    number_format((float)$row['collected'], 2),
                    number_format((float)$row['outstanding'], 2),
                ], $data['finance']['fees_by_term'])
            );
        }
        return $html;
    }

    private function analyticsExcelSheets(array $data, array $filters): array
    {
        $overview = $data['overview'];
        $sheets = [[
            'title' => 'Overview',
            'headers' => ['Measure', 'Value', 'Definition'],
            'rows' => [
                ['Academic year / term', $filters['year'] . ($filters['term'] > 0 ? ' / Term ' . $filters['term'] : ' / All terms'), 'Selected dashboard filters'],
                ['Active students', $overview['students'], 'Active, not deleted, filtered by grade and stream'],
                ['Male / female learners', $overview['male'] . ' / ' . $overview['female'], 'Current active roster'],
                ['Active teachers', $overview['teachers'], 'Active teachers; grade/stream/subject filter uses assignments'],
                ['Classes / streams', $overview['classes'] . ' / ' . $overview['streams'], 'Active grades and streams'],
                ['Admissions / transferred / withdrawals', $overview['new_admissions'] . ' / ' . $overview['transferred'] . ' / ' . $overview['withdrawals'], 'Period admissions and current student status / withdrawal records'],
                ['Student-to-teacher ratio', $overview['student_teacher_ratio'] ?? '', 'Selected active roster divided by active teachers'],
                ['Numeric academic mean (%)', $overview['academic_average'] ?? '', 'Equal-weight mean of student-subject means; excludes CBC, X and Y'],
                ['Attendance rate (%)', $overview['attendance_percent'] ?? '', 'Present + Late divided by all recorded attendance entries'],
                ['Assessment completion (%)', $overview['assessment_completion'] ?? '', 'Marked student records divided by expected students across assessments'],
                ['New admissions', $overview['new_admissions'], 'Admission dates in selected year or date range'],
                ['Currently transferred', $overview['transferred'], 'Current student status; not a transfer event count'],
                ['Documented withdrawals', $overview['withdrawals'], 'Student records explicitly tagged as withdrawal'],
                ['Student-to-teacher ratio', $overview['student_teacher_ratio'] ?? '', 'Active students divided by selected active teachers'],
            ],
        ]];
        $academicRows = [];
        foreach ($data['subject_performance'] as $row) {
            $academicRows[] = ['Subject', $row['name'], $row['average_percent'], $row['student_count'], $row['code']];
        }
        foreach ($data['class_performance'] as $row) {
            $academicRows[] = ['Class / stream', $row['grade_name'] . ' / ' . $row['stream_name'], $row['average_percent'], $row['student_count'], 'Numeric'];
        }
        foreach ($data['numeric_trend'] as $row) {
            $academicRows[] = ['Performance trend', $row['academic_year'] . ' Term ' . ($row['term'] ?? '—'), $row['average_percent'], '', 'Numeric'];
        }
        $sheets[] = [
            'title' => 'Academic',
            'headers' => ['Analysis', 'Item', 'Mean percent', 'Student records', 'Context'],
            'rows' => $academicRows,
        ];
        $sheets[] = [
            'title' => 'Assessment Completion',
            'headers' => ['Assessment', 'Subject', 'Class', 'Stream', 'Year', 'Term', 'Entered', 'Expected', 'Completion percent', 'Numeric mean percent'],
            'rows' => array_map(static fn(array $row): array => [
                $row['title'], $row['subject_name'], $row['grade_name'], $row['stream_name'],
                $row['academic_year'], $row['term'], $row['entered_count'], $row['expected_count'],
                $row['completion_percent'] ?? '', $row['average_percent'] ?? '',
            ], $data['assessments']),
        ];
        $gradeRows = [];
        foreach ($data['cbe_distribution'] as $level => $count) {
            $gradeRows[] = ['CBE achievement level', $level, $count];
        }
        foreach ($data['numeric_grade_distribution'] as $row) {
            $gradeRows[] = ['Numeric/letter grade', $row['code'], (int)$row['total']];
        }
        $gradeRows[] = ['Missing marks (X)', 'X', $data['exceptional_marks']['missing']];
        $gradeRows[] = ['Irregularities (Y)', 'Y', $data['exceptional_marks']['irregular']];
        $sheets[] = ['title' => 'Grade Distribution', 'headers' => ['Assessment type', 'Grade / code', 'Records'], 'rows' => $gradeRows];
        $attendanceRows = [];
        foreach ($data['attendance_trend'] as $row) {
            $attendanceRows[] = ['Trend', $row['period'], $row['attendance_percent'], $row['records'], $row['absent']];
        }
        foreach ($data['attendance_by_class'] as $row) {
            $attendanceRows[] = ['Class / stream', $row['grade_name'] . ' / ' . $row['stream_name'], $row['attendance_percent'], $row['records'], $row['late_count']];
        }
        foreach ($data['attendance_by_gender'] as $row) {
            $attendanceRows[] = ['Gender', $row['gender'], $row['attendance_percent'], $row['records'], ''];
        }
        $sheets[] = ['title' => 'Attendance', 'headers' => ['Breakdown', 'Period / group', 'Attendance percent', 'Recorded entries', 'Absent / late'], 'rows' => $attendanceRows];
        $sheets[] = [
            'title' => 'Enrolment',
            'headers' => ['Period', 'Admissions'],
            'rows' => array_map(static fn(array $row): array => [$row['label'], (int)$row['total']], $data['enrollment_trend']),
        ];
        $ops=$data['operational'];
        $sheets[] = [
            'title' => 'Whole-school Operations',
            'headers' => ['Module','Measure','Value','Reporting period'],
            'rows' => [
                ['Discipline','Cases',(int)($ops['discipline']['total']??0),$ops['period']],
                ['Discipline','Open cases',(int)($ops['discipline']['open_cases']??0),$ops['period']],
                ['Discipline','High / critical cases',(int)($ops['discipline']['serious_cases']??0),$ops['period']],
                ['Staff leave','Requests',(int)($ops['leave']['requests']??0),$ops['period']],
                ['Staff leave','Pending requests',(int)($ops['leave']['pending']??0),$ops['period']],
                ['Staff leave','Approved days',(int)($ops['leave']['approved_days']??0),$ops['period']],
                ['Library','Active titles',(int)($ops['library']['titles']??0),$ops['period']],
                ['Library','Available copies',(int)($ops['library']['available_copies']??0),$ops['period']],
                ['Library','Active / overdue loans',(int)($ops['library']['open_loans']??0).' / '.(int)($ops['library']['overdue_loans']??0),$ops['period']],
                ['eLearning','Published courses / lessons',(int)($ops['elearning']['published_courses']??0).' / '.(int)($ops['elearning']['published_lessons']??0),$ops['period']],
                ['eLearning','Online exams / submissions',(int)($ops['elearning']['online_exams']??0).' / '.(int)($ops['elearning']['submitted_attempts']??0),$ops['period']],
                ['Transport','Active allocations',(int)($ops['transport']['active_allocations']??0),$ops['period']],
                ['Transport','Trips / completed / incidents',(int)($ops['transport']['trips']??0).' / '.(int)($ops['transport']['completed']??0).' / '.(int)($ops['transport']['incidents']??0),$ops['period']],
                ['Governance','Active BOM / PTA members',(int)($ops['governance']['bom_members']??0).' / '.(int)($ops['governance']['pta_members']??0),$ops['period']],
            ],
        ];
        $supportRows = [];
        foreach ($data['top_students'] as $row) {
            $supportRows[] = ['Top learner', $row['first_name'] . ' ' . $row['last_name'], $row['admission_number'], $row['grade_name'] . ' / ' . $row['stream_name'], $row['average_percent'], $row['subjects_count']];
        }
        foreach ($data['interventions'] as $row) {
            $supportRows[] = ['Intervention', $row['first_name'] . ' ' . $row['last_name'], $row['admission_number'], $row['grade_name'] . ' / ' . $row['stream_name'], $row['average_score'] ?? '', $row['intervention_type'] ?? $row['progress_status']];
        }
        foreach ($data['frequent_absentees'] as $row) {
            $supportRows[] = ['Frequent absentee', $row['first_name'] . ' ' . $row['last_name'], $row['admission_number'], $row['grade_name'] . ' / ' . $row['stream_name'], '', $row['absence_count'] . ' absences'];
        }
        $sheets[] = ['title' => 'Student Analysis', 'headers' => ['Record type', 'Student', 'Admission No.', 'Class / stream', 'Numeric mean', 'Detail'], 'rows' => $supportRows];
        if ($data['finance'] !== null) {
            $financeRows = [
                ['Overview', 'Fees billed', $data['finance']['billed'], 'KES'],
                ['Overview', 'Approved payments collected', $data['finance']['collected'], 'KES'],
                ['Overview', 'Outstanding fees', $data['finance']['outstanding'], 'KES'],
                ['Overview', 'Collection percentage', $data['finance']['collection_percent'] ?? '', '%'],
            ];
            foreach ($data['finance']['payments_by_method'] as $row) {
                $financeRows[] = ['Payment method', $row['payment_method'], $row['total'], 'KES'];
            }
            $sheets[] = ['title' => 'Finance Summary', 'headers' => ['Analysis', 'Item', 'Amount / value', 'Unit'], 'rows' => $financeRows];
            $feeRows = [];
            foreach ($data['finance']['fees_by_class'] as $row) {
                $feeRows[] = ['Class / stream', $row['grade_name'] . ' / ' . $row['stream_name'], $row['billed'], $row['collected'], $row['outstanding']];
            }
            foreach ($data['finance']['fees_by_term'] as $row) {
                $feeRows[] = ['Term ' . $row['term'], 'Academic year ' . $filters['year'], $row['billed'], $row['collected'], $row['outstanding']];
            }
            $sheets[] = ['title' => 'Fees by Class and Term', 'headers' => ['Group type', 'Class / term', 'Billed (KES)', 'Collected (KES)', 'Outstanding (KES)'], 'rows' => $feeRows];
            $sheets[] = [
                'title' => 'Outstanding Accounts',
                'headers' => ['Admission No.', 'Student', 'Class', 'Stream', 'Invoice', 'Academic Year', 'Term', 'Balance (KES)'],
                'rows' => array_map(static fn(array $row): array => [
                    $row['admission_number'], $row['first_name'] . ' ' . $row['last_name'],
                    $row['grade_name'] ?? '', $row['stream_name'] ?? '', $row['invoice_number'],
                    $row['academic_year'], $row['term'], $row['balance'],
                ], $data['finance']['outstanding_students']),
            ];
        }
        return $sheets;
    }

    private function pdfTable(array $headers, array $rows): string
    {
        $html = '<table class="report"><thead><tr>';
        foreach ($headers as $header) {
            $html .= '<th>' . $this->escape((string)$header) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($row as $value) {
                $html .= '<td>' . $this->escape((string)$value) . '</td>';
            }
            $html .= '</tr>';
        }
        if ($rows === []) {
            $html .= '<tr><td colspan="' . count($headers) . '">No records available for the selected filters.</td></tr>';
        }
        return $html . '</tbody></table>';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    private function download(string $content, string $filename, string $contentType): never
    {
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($content));
        echo $content;
        exit;
    }
}
