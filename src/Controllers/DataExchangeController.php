<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Core\Database;
use E2060\Services\EmailService;
use E2060\Services\ExcelExportService;
use E2060\Services\FinanceNotificationService;
use E2060\Services\PdfExportService;
use E2060\Services\PermissionService;
use E2060\Services\SpreadsheetImportService;
use E2060\Services\StudentService;
use E2060\Services\UserGuideEmailService;
use DateTimeImmutable;
use Throwable;

class DataExchangeController extends Controller
{
    private UserGuideEmailService $userGuideEmails;

    private const STUDENT_EXPORT = 'students.export';
    private const STUDENT_IMPORT = 'students.import';
    private const FINANCE_EXPORT = 'finance.export';
    private const MAX_STUDENT_EXPORT_ROWS = 20000;
    private const MAX_FINANCE_EXPORT_ROWS = 10000;

    public function __construct(
        private PermissionService $permissions,
        private Database $db,
        private PdfExportService $pdf,
        private ExcelExportService $excel,
        private SpreadsheetImportService $imports,
        private StudentService $students,
        private FinanceNotificationService $financeNotifications,
        ?UserGuideEmailService $userGuideEmails = null
    ) {
        $this->userGuideEmails = $userGuideEmails ?? new UserGuideEmailService(new EmailService());
    }

    public function index(): string
    {
        return $this->view('data-exchange/index', [
            'canExportStudents' => $this->permissions->can(self::STUDENT_EXPORT),
            'canImportStudents' => $this->permissions->can(self::STUDENT_IMPORT),
            'canExportFinance' => $this->permissions->can(self::FINANCE_EXPORT),
            'title' => 'Data Exports & Imports',
        ]);
    }

    public function studentsPdf(): void
    {
        // Printing the roster follows the same access level as viewing the student list.
        // Excel and other data exports remain restricted to students.export.
        $pdfPermission = $this->permissions->can(self::STUDENT_EXPORT)
            ? self::STUDENT_EXPORT
            : 'students.view';
        if (!$this->permissions->canAny([self::STUDENT_EXPORT, 'students.view'])) {
            $this->sendForbidden();
        }

        $rows = $this->studentRoster(2000);
        $tableRows = [];
        foreach ($rows as $row) {
            $tableRows[] = [
                trim($row['first_name'] . ' ' . ($row['middle_name'] ?? '') . ' ' . $row['last_name']),
                'KES ' . number_format((float)$row['fee_balance'], 2),
                $row['admission_number'],
                trim(($row['grade_name'] ?? '') . ' / ' . ($row['stream_name'] ?? '')),
                $row['gender'] ?? '-',
                $row['status'],
                '-',
            ];
        }
        $html = '<h2>Student List</h2><table class="report" style="width:100%;border-collapse:collapse;font-size:8pt;"><thead><tr>';
        foreach (['Name', 'Fee Balance (KES)', 'Admission No.', 'Class/Stream', 'Gender', 'Status', 'Actions'] as $heading) {
            $html .= '<th style="border:1px solid #087A48;padding:6px 5px;">' . htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($tableRows as $row) {
            $html .= '<tr>';
            foreach ($row as $value) {
                $html .= '<td style="border:1px solid #b8cfc1;padding:5px;">' . htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';
        $content = $this->pdf->render('Student List', $html, $pdfPermission, 'L', ['Prepared by', 'Approved by']);
        $this->download($content, 'student-list.pdf', 'application/pdf', true);
    }

    public function studentsPrint(): string
    {
        if (!$this->permissions->canAny([self::STUDENT_EXPORT, 'students.view'])) {
            return $this->forbidden();
        }

        $logoPath = str_replace('\\', '/', trim((string)($_ENV['SCHOOL_LOGO_PATH'] ?? '')));
        $logoUrl = str_starts_with($logoPath, 'public/') ? '/' . substr($logoPath, 7) : ($logoPath !== '' ? '/' . ltrim($logoPath, '/') : '');

        return $this->view('data-exchange/student-print', [
            'rows' => $this->studentRoster(2000),
            'school' => (new \E2060\Services\SchoolInformationService())->get(),
            'logoUrl' => $logoUrl,
            'title' => 'Print Student List',
        ]);
    }

    public function studentsExcel(): void
    {
        if (!$this->permissions->can(self::STUDENT_EXPORT)) {
            $this->sendForbidden();
        }

        $rows = [];
        foreach ($this->studentRoster(self::MAX_STUDENT_EXPORT_ROWS) as $student) {
            $rows[] = [
                $student['admission_number'],
                $student['first_name'],
                $student['middle_name'] ?? '',
                $student['last_name'],
                $student['grade_name'],
                $student['stream_name'],
                $student['status'],
            ];
        }

        $content = $this->excel->generate([[
            'title' => 'Students',
            'headers' => ['Admission No.', 'First Name', 'Middle Name', 'Last Name', 'Grade', 'Stream', 'Status'],
            'rows' => $rows,
            'widths' => [1 => 20, 2 => 22, 3 => 22, 4 => 22, 5 => 16, 6 => 16, 7 => 16],
        ]], self::STUDENT_EXPORT);
        $this->download($content, 'student-roster.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function financePdf(): void
    {
        if (!$this->permissions->can(self::FINANCE_EXPORT)) {
            $this->sendForbidden();
        }

        $invoices = $this->db->queryOne(
            'SELECT COUNT(*) AS record_count, COALESCE(SUM(total_amount), 0) AS billed,
                    COALESCE(SUM(paid_amount), 0) AS collected,
                    COALESCE(SUM(balance), 0) AS outstanding
             FROM invoices WHERE status<>\'Cancelled\''
        );
        $payments = $this->db->queryOne(
            "SELECT COUNT(p.id) AS record_count, COALESCE(SUM(p.amount), 0) AS total
             FROM payments p
             JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Approved'"
        );
        $expenses = $this->db->queryOne("SELECT COUNT(*) AS record_count, COALESCE(SUM(amount), 0) AS total FROM expenses WHERE status='Posted'");
        $scholarships = $this->db->queryOne(
            "SELECT COALESCE(SUM(CASE WHEN scholarship_type='Free' AND status='Approved' THEN amount ELSE 0 END),0) AS free_total,
                    COALESCE(SUM(CASE WHEN scholarship_type='Paid' AND status='Approved' THEN amount ELSE 0 END),0) AS paid_total
             FROM finance_scholarship_awards"
        );
        $budgets = $this->db->query(
            "SELECT v.name AS votehead, b.amount AS budget_amount, COALESCE(SUM(e.amount),0) AS actual_amount
             FROM finance_budgets b
             JOIN finance_voteheads v ON v.id=b.votehead_id
             LEFT JOIN expenses e ON e.votehead_id=v.id AND YEAR(e.expense_date)=b.calendar_year
                    AND e.status='Posted'
             WHERE b.calendar_year=YEAR(CURDATE())
             GROUP BY b.id, v.name, b.amount ORDER BY v.name"
        );
        $budgetRows = '';
        foreach ($budgets as $budget) {
            $variance = (float)$budget['budget_amount'] - (float)$budget['actual_amount'];
            $budgetRows .= '<tr><td>' . htmlspecialchars((string)$budget['votehead'], ENT_QUOTES, 'UTF-8') . '</td><td align="right">KES '
                . number_format((float)$budget['budget_amount'], 2) . '</td><td align="right">KES '
                . number_format((float)$budget['actual_amount'], 2) . '</td><td align="right">KES '
                . number_format($variance, 2) . '</td></tr>';
        }
        if ($budgetRows === '') {
            $budgetRows = '<tr><td colspan="4">No budgets are set for ' . date('Y') . '.</td></tr>';
        }
        $html = '<h2>Financial Summary</h2><table class="report">'
            . '<thead><tr><th>Measure</th><th>Records</th><th>Amount (KES)</th></tr></thead><tbody>'
            . $this->summaryRow('Invoices billed', $invoices['record_count'] ?? 0, $invoices['billed'] ?? 0)
            . $this->summaryRow('Payments received', $payments['record_count'] ?? 0, $payments['total'] ?? 0)
            . $this->summaryRow('Outstanding balance', '', $invoices['outstanding'] ?? 0)
            . $this->summaryRow('Expenses', $expenses['record_count'] ?? 0, $expenses['total'] ?? 0)
            . $this->summaryRow('Approved free scholarships (not collected)', '', $scholarships['free_total'] ?? 0)
            . $this->summaryRow('Approved paid scholarships (collections)', '', $scholarships['paid_total'] ?? 0)
            . '</tbody></table><p style="margin-top:16px;">Collected on invoices: KES '
            . number_format((float)($invoices['collected'] ?? 0), 2) . '</p>'
            . '<h2>Budget vs Actual Â· ' . date('Y') . '</h2><table class="report"><thead><tr><th>Votehead</th><th align="right">Budget (KES)</th><th align="right">Posted actual (KES)</th><th align="right">Remaining / (over)</th></tr></thead><tbody>'
            . $budgetRows . '</tbody></table>';
        $content = $this->pdf->render('Financial Summary', $html, self::FINANCE_EXPORT, 'P', ['Prepared by', 'Approved by']);
        $this->download($content, 'financial-summary.pdf', 'application/pdf');
    }

    public function financeExcel(): void
    {
        if (!$this->permissions->can(self::FINANCE_EXPORT)) {
            $this->sendForbidden();
        }

        $invoices = $this->limitedFinanceQuery(
            'SELECT i.invoice_number, s.admission_number,
                    CONCAT(s.first_name, " ", s.last_name) AS student_name,
                    i.academic_year, i.term, i.total_amount, i.paid_amount, i.balance, i.status, i.due_date
             FROM invoices i JOIN students s ON s.id = i.student_id
             WHERE i.status<>\'Cancelled\'
             ORDER BY i.created_at DESC',
            self::MAX_FINANCE_EXPORT_ROWS
        );
        $payments = $this->limitedFinanceQuery(
            "SELECT p.receipt_number, i.invoice_number, s.admission_number,
                    CONCAT(s.first_name, ' ', s.last_name) AS student_name,
                    p.amount, p.payment_method, p.payment_date
             FROM payments p
             JOIN students s ON s.id = p.student_id
             JOIN invoices i ON i.id = p.invoice_id
             JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Approved'
             ORDER BY p.payment_date DESC",
            self::MAX_FINANCE_EXPORT_ROWS
        );
        $expenses = $this->limitedFinanceQuery(
            "SELECT e.title, e.category, v.name AS votehead, pr.period_month AS payroll_period, e.vendor, e.reference_number,
                    e.payment_method, e.amount, e.expense_date, e.status
             FROM expenses e LEFT JOIN finance_voteheads v ON v.id=e.votehead_id
             LEFT JOIN payroll_runs pr ON pr.id=e.payroll_run_id
             ORDER BY e.expense_date DESC",
            self::MAX_FINANCE_EXPORT_ROWS
        );
        $scholarships = $this->limitedFinanceQuery(
            "SELECT s.admission_number, CONCAT(s.first_name, ' ', s.last_name) AS student_name,
                    a.scholarship_type, a.payer_name, a.description, a.amount, a.award_date, a.status
             FROM finance_scholarship_awards a JOIN students s ON s.id=a.student_id
             ORDER BY a.award_date DESC",
            self::MAX_FINANCE_EXPORT_ROWS
        );
        $budgets = $this->limitedFinanceQuery(
            "SELECT b.calendar_year, v.name AS votehead, b.amount AS budget_amount,
                    COALESCE(SUM(e.amount),0) AS actual_amount,
                    (b.amount-COALESCE(SUM(e.amount),0)) AS remaining_amount
             FROM finance_budgets b
             JOIN finance_voteheads v ON v.id=b.votehead_id
             LEFT JOIN expenses e ON e.votehead_id=v.id AND YEAR(e.expense_date)=b.calendar_year
                    AND e.status='Posted'
             GROUP BY b.id, b.calendar_year, v.name, b.amount
             ORDER BY b.calendar_year DESC, v.name",
            self::MAX_FINANCE_EXPORT_ROWS
        );
        $credits = $this->limitedFinanceQuery(
            "SELECT s.admission_number, CONCAT(s.first_name, ' ', s.last_name) AS student_name,
                    c.amount, c.applied_amount, (c.amount-c.applied_amount) AS available, c.status, c.created_at
             FROM finance_student_credits c
             JOIN students s ON s.id=c.student_id
             WHERE c.status<>'Reversed' ORDER BY c.created_at DESC",
            self::MAX_FINANCE_EXPORT_ROWS
        );
        $adjustments = $this->limitedFinanceQuery(
            'SELECT i.invoice_number, a.adjustment_type, a.description, a.amount, a.status, a.requested_at
             FROM finance_adjustments a JOIN invoices i ON i.id=a.invoice_id
             WHERE NOT EXISTS (SELECT 1 FROM finance_scholarship_awards s WHERE s.adjustment_id=a.id)
             ORDER BY a.requested_at DESC',
            self::MAX_FINANCE_EXPORT_ROWS
        );

        $content = $this->excel->generate([
            [
                'title' => 'Invoices',
                'headers' => ['Invoice No.', 'Admission No.', 'Student', 'Academic Year', 'Term', 'Billed (KES)', 'Paid (KES)', 'Balance (KES)', 'Status', 'Due Date'],
                'rows' => $this->rowsFor($invoices),
                'widths' => [1 => 20, 2 => 20, 3 => 26, 4 => 16, 5 => 10, 6 => 18, 7 => 18, 8 => 18, 9 => 16, 10 => 16],
                'formats' => [6 => '#,##0.00', 7 => '#,##0.00', 8 => '#,##0.00'],
            ],
            [
                'title' => 'Payments',
                'headers' => ['Receipt No.', 'Invoice No.', 'Admission No.', 'Student', 'Amount (KES)', 'Method', 'Date'],
                'rows' => $this->rowsFor($payments),
                'widths' => [1 => 20, 2 => 20, 3 => 20, 4 => 26, 5 => 18, 6 => 18, 7 => 16],
                'formats' => [5 => '#,##0.00'],
            ],
            [
                'title' => 'Expenses',
                'headers' => ['Expense', 'Category', 'Votehead', 'Vendor', 'Reference', 'Payment Method', 'Amount (KES)', 'Date', 'Status'],
                'rows' => $this->rowsFor($expenses),
                'widths' => [1 => 34, 2 => 20, 3 => 24, 4 => 24, 5 => 20, 6 => 18, 7 => 18, 8 => 16, 9 => 16],
                'formats' => [7 => '#,##0.00'],
            ],
            [
                'title' => 'Scholarships',
                'headers' => ['Admission No.', 'Student', 'Type', 'Payer', 'Description', 'Amount (KES)', 'Award Date', 'Status'],
                'rows' => $this->rowsFor($scholarships),
                'widths' => [1 => 20, 2 => 26, 3 => 14, 4 => 24, 5 => 34, 6 => 18, 7 => 16, 8 => 16],
                'formats' => [6 => '#,##0.00'],
            ],
            [
                'title' => 'Budgets',
                'headers' => ['Calendar Year', 'Votehead', 'Budget (KES)', 'Posted Actual (KES)', 'Remaining / (Over) (KES)'],
                'rows' => $this->rowsFor($budgets),
                'widths' => [1 => 16, 2 => 26, 3 => 20, 4 => 22, 5 => 26],
                'formats' => [3 => '#,##0.00', 4 => '#,##0.00', 5 => '#,##0.00'],
            ],
            [
                'title' => 'Student Credits',
                'headers' => ['Admission No.', 'Student', 'Credit (KES)', 'Applied (KES)', 'Available (KES)', 'Status', 'Date'],
                'rows' => $this->rowsFor($credits),
                'widths' => [1 => 20, 2 => 26, 3 => 18, 4 => 18, 5 => 18, 6 => 16, 7 => 20],
                'formats' => [3 => '#,##0.00', 4 => '#,##0.00', 5 => '#,##0.00'],
            ],
            [
                'title' => 'Adjustments',
                'headers' => ['Invoice No.', 'Type', 'Description', 'Amount (KES)', 'Status', 'Requested'],
                'rows' => $this->rowsFor($adjustments),
                'widths' => [1 => 20, 2 => 18, 3 => 34, 4 => 18, 5 => 16, 6 => 20],
                'formats' => [4 => '#,##0.00'],
            ],
        ], self::FINANCE_EXPORT);
        $this->download($content, 'financial-records.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function studentImportForm(): string
    {
        if (!$this->permissions->can(self::STUDENT_IMPORT)) {
            return $this->forbidden();
        }

        $preview = $_SESSION['student_import_preview'] ?? null;
        if (is_array($preview) && (int)($preview['user_id'] ?? 0) !== (int)($_SESSION['user_id'] ?? 0)) {
            unset($_SESSION['student_import_preview']);
            $preview = null;
        }

        return $this->view('data-exchange/student-import', [
            'preview' => $preview,
            'title' => 'Import Students',
        ]);
    }

    public function studentImportTemplate(): void
    {
        if (!$this->permissions->can(self::STUDENT_IMPORT)) {
            $this->sendForbidden();
        }

        $content = $this->excel->generate([
            [
                'title' => 'Students',
                'headers' => ['admission_number', 'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth', 'grade_id', 'stream_id', 'admission_date', 'guardian_name', 'guardian_email'],
                'rows' => [],
                'widths' => [1 => 22, 2 => 20, 3 => 20, 4 => 20, 5 => 14, 6 => 18, 7 => 12, 8 => 12, 9 => 18, 10 => 24, 11 => 32],
            ],
            [
                'title' => 'Instructions',
                'headers' => ['Field', 'Requirement'],
                'rows' => [
                    ['Required columns', 'admission_number, first_name, last_name, grade_id, stream_id, admission_date'],
                    ['Optional contact columns', 'guardian_name and guardian_email; a valid guardian_email receives the student system guide'],
                    ['Date format', 'Use YYYY-MM-DD. Grade and stream IDs must match an active grade/stream.'],
                    ['Allowed gender', 'Male, Female, Other, or blank'],
                    ['Duplicates', 'Admission numbers must be unique and not already exist.'],
                ],
                'widths' => [1 => 24, 2 => 90],
            ],
        ], self::STUDENT_IMPORT);
        $this->download($content, 'student-import-template.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function previewStudentImport(): string
    {
        if (!$this->permissions->can(self::STUDENT_IMPORT)) {
            return $this->forbidden();
        }
        unset($_SESSION['student_import_preview']);

        $file = $_FILES['workbook'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return $this->importFormWithError('Select a valid XLSX workbook to preview.');
        }
        if (strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION)) !== 'xlsx'
            || !is_uploaded_file((string)($file['tmp_name'] ?? ''))) {
            return $this->importFormWithError('Only uploaded .xlsx workbooks are accepted.');
        }

        try {
            $gradeStreams = [];
            foreach ($this->db->query(
                'SELECT g.id AS grade_id, s.id AS stream_id
                 FROM grades g JOIN streams s ON s.grade_id = g.id
                 WHERE g.is_active = 1 AND s.is_active = 1'
            ) as $pair) {
                $gradeStreams[(int)$pair['grade_id']][(int)$pair['stream_id']] = true;
            }

            $seenAdmissions = [];
            $existingAdmissions = [];
            $preview = $this->imports->previewXlsx(
                (string)$file['tmp_name'],
                self::STUDENT_IMPORT,
                ['admission_number', 'first_name', 'last_name', 'grade_id', 'stream_id', 'admission_date'],
                ['middle_name', 'gender', 'date_of_birth', 'guardian_name', 'guardian_email'],
                function (array $row) use (&$seenAdmissions, &$existingAdmissions, $gradeStreams): array {
                    $errors = [];
                    $admission = trim((string)($row['admission_number'] ?? ''));
                    $firstName = trim((string)($row['first_name'] ?? ''));
                    $lastName = trim((string)($row['last_name'] ?? ''));

                    if ($admission === '' || mb_strlen($admission) > 50) {
                        $errors[] = 'Admission number is required and must be 50 characters or fewer.';
                    } else {
                        $admissionKey = mb_strtolower($admission);
                        if (isset($seenAdmissions[$admissionKey])) {
                            $errors[] = 'Admission number is duplicated in this workbook.';
                        } else {
                            $seenAdmissions[$admissionKey] = true;
                        }
                        if (!array_key_exists($admissionKey, $existingAdmissions)) {
                            $existingAdmissions[$admissionKey] = $this->db->queryOne(
                                'SELECT id FROM students WHERE admission_number = ?',
                                [$admission]
                            ) !== null;
                        }
                        if ($existingAdmissions[$admissionKey]) {
                            $errors[] = 'Admission number already exists.';
                        }
                    }

                    if ($firstName === '' || mb_strlen($firstName) > 100) {
                        $errors[] = 'First name is required and must be 100 characters or fewer.';
                    }
                    if ($lastName === '' || mb_strlen($lastName) > 100) {
                        $errors[] = 'Last name is required and must be 100 characters or fewer.';
                    }
                    if (mb_strlen(trim((string)($row['middle_name'] ?? ''))) > 100) {
                        $errors[] = 'Middle name must be 100 characters or fewer.';
                    }
                    if (mb_strlen(trim((string)($row['guardian_name'] ?? ''))) > 100) {
                        $errors[] = 'Guardian name must be 100 characters or fewer.';
                    }
                    $guardianEmail = trim((string)($row['guardian_email'] ?? ''));
                    if ($guardianEmail !== ''
                        && (mb_strlen($guardianEmail) > 255 || filter_var($guardianEmail, FILTER_VALIDATE_EMAIL) === false)) {
                        $errors[] = 'Guardian email must be a valid email address or blank.';
                    }

                    $gender = trim((string)($row['gender'] ?? ''));
                    if ($gender !== '' && !in_array($gender, ['Male', 'Female', 'Other'], true)) {
                        $errors[] = 'Gender must be Male, Female, Other, or blank.';
                    }

                    $gradeId = $this->positiveImportInteger($row['grade_id'] ?? null);
                    $streamId = $this->positiveImportInteger($row['stream_id'] ?? null);
                    if (!$gradeId || !$streamId || empty($gradeStreams[(int)$gradeId][(int)$streamId])) {
                        $errors[] = 'Grade and stream IDs must identify an active grade/stream pair.';
                    }
                    if (!$this->isValidImportDate($row['admission_date'] ?? null)) {
                        $errors[] = 'Admission date must be a valid YYYY-MM-DD date.';
                    }
                    $dateOfBirth = trim((string)($row['date_of_birth'] ?? ''));
                    if ($dateOfBirth !== '' && !$this->isValidImportDate($dateOfBirth)) {
                        $errors[] = 'Date of birth must be a valid YYYY-MM-DD date or blank.';
                    }

                    return $errors;
                }
            );

            $preview['user_id'] = (int)($_SESSION['user_id'] ?? 0);
            $preview['expires_at'] = time() + 1800;
            $_SESSION['student_import_preview'] = $preview;
            return $this->view('data-exchange/student-import', [
                'preview' => $preview,
                'title' => 'Import Students',
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->importFormWithError($e->getMessage());
        }
    }

    public function commitStudentImport(): void
    {
        if (!$this->permissions->can(self::STUDENT_IMPORT)) {
            $this->sendForbidden();
        }
        if (!empty($_SESSION['student_import_credentials_pending'])) {
            $_SESSION['error_message'] = 'View the previous import’s one-time credentials before importing another batch.';
            $this->redirect('/data-exchange/students/import');
        }

        $preview = $_SESSION['student_import_preview'] ?? null;
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if (!is_array($preview)
            || (int)($preview['user_id'] ?? 0) !== $userId
            || (int)($preview['expires_at'] ?? 0) < time()) {
            unset($_SESSION['student_import_preview']);
            $_SESSION['error_message'] = 'The import preview expired. Upload the workbook again.';
            $this->redirect('/data-exchange/students/import');
        }
        if ((int)($preview['error_count'] ?? 0) > 0) {
            $_SESSION['error_message'] = 'Correct all reported row errors before importing.';
            $this->redirect('/data-exchange/students/import');
        }

        $pdo = $this->db->getConnection();
        $pdo->beginTransaction();
        $studentIds = [];
        $credentials = [];
        try {
            foreach ($preview['rows'] as $row) {
                $data = $row['data'];
                $creation = $this->students->createStudent([
                    'admission_number' => trim((string)$data['admission_number']),
                    'first_name' => trim((string)$data['first_name']),
                    'middle_name' => trim((string)($data['middle_name'] ?? '')) ?: null,
                    'last_name' => trim((string)$data['last_name']),
                    'gender' => trim((string)($data['gender'] ?? '')) ?: null,
                    'date_of_birth' => trim((string)($data['date_of_birth'] ?? '')) ?: null,
                    'nationality' => 'Kenyan',
                    'grade_id' => (int)$data['grade_id'],
                    'stream_id' => (int)$data['stream_id'],
                    'admission_date' => (string)$data['admission_date'],
                    'status' => 'Active',
                    'guardian_name' => trim((string)($data['guardian_name'] ?? '')) ?: null,
                    'guardian_email' => trim((string)($data['guardian_email'] ?? '')) ?: null,
                ], $userId);
                $studentIds[] = (int)$creation['student_id'];
                $credentials[] = [
                    'admission_number' => trim((string)$data['admission_number']),
                    'temporary_password' => (string)$creation['temporary_password'],
                ];
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Student workbook import rolled back: ' . $e->getMessage());
            unset($_SESSION['student_import_preview']);
            $_SESSION['error_message'] = 'Import failed and no rows were saved. Review the workbook and try again.';
            $this->redirect('/data-exchange/students/import');
        }

        $importedCount = count($preview['rows']);
        unset($_SESSION['student_import_preview']);
        $_SESSION['student_import_credentials'] = $credentials;
        $_SESSION['student_import_credentials_pending'] = true;
        $_SESSION['success_message'] = "{$importedCount} student records imported. View and distribute the one-time credentials securely; they will be removed from this session after viewing.";
        $guideSent = 0;
        $guideFailed = 0;
        $guideSkipped = 0;
        foreach ($preview['rows'] as $row) {
            $data = $row['data'];
            $recipient = trim((string)($data['guardian_email'] ?? ''));
            if (filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
                $guideSkipped++;
                continue;
            }

            $studentName = trim((string)$data['first_name'] . ' ' . (string)$data['last_name']);
            $delivery = $this->userGuideEmails->send(
                $recipient,
                trim((string)($data['guardian_name'] ?? '')) ?: 'Parent/Guardian',
                'Student',
                '',
                null,
                $studentName
            );
            if (!empty($delivery['success'])) {
                $guideSent++;
            } else {
                $guideFailed++;
            }
        }
        if ($guideSent > 0) {
            $_SESSION['success_message'] .= " Student guides were emailed to guardians for {$guideSent} imported account(s).";
        }
        if ($guideFailed > 0) {
            $_SESSION['success_message'] .= " Student guide email delivery failed for {$guideFailed} guardian(s); check SMTP settings and the application log.";
        }
        if ($guideSkipped > 0) {
            $_SESSION['success_message'] .= " No valid guardian email was provided for {$guideSkipped} imported account(s), so no guide was sent for those students.";
        }
        $notificationIssues = 0;
        foreach ($studentIds as $studentId) {
            try {
                $invoice = $this->db->queryOne(
                    'SELECT id FROM invoices WHERE student_id=? ORDER BY id DESC LIMIT 1',
                    [$studentId]
                );
                if ($invoice) {
                    $delivery = $this->financeNotifications->invoiceIssued((int)$invoice['id'], $userId);
                    $notificationIssues += (int)($delivery['failed'] ?? 0) + (int)($delivery['not_configured'] ?? 0);
                }
            } catch (Throwable $e) {
                error_log('Student import succeeded but invoice notification failed: ' . $e->getMessage());
                $notificationIssues++;
            }
        }
        if ($notificationIssues > 0) {
            $_SESSION['success_message'] .= " Parent invoice delivery needs attention for {$notificationIssues} attempt(s); see the Finance notification log or application error log.";
        }
        $this->redirect('/data-exchange/students/import');
    }

    public function studentImportCredentials(): string
    {
        if (!$this->permissions->can(self::STUDENT_IMPORT)) {
            return $this->forbidden();
        }

        header('Cache-Control: no-store');
        $credentials = $_SESSION['student_import_credentials'] ?? [];
        unset($_SESSION['student_import_credentials'], $_SESSION['student_import_credentials_pending']);

        return $this->view('data-exchange/student-import-credentials', [
            'credentials' => is_array($credentials) ? $credentials : [],
            'title' => 'One-time Student Credentials',
        ]);
    }

    private function studentRoster(int $limit): array
    {
        $rows = $this->db->query(
            'SELECT s.admission_number, s.first_name, s.middle_name, s.last_name, s.gender,
                    s.date_of_birth, s.place_of_birth, s.nationality, s.national_id_number,
                    s.admission_date, s.status, s.home_address, s.postal_code, s.city, s.county,
                    s.father_name, s.father_phone, s.father_email,
                    s.mother_name, s.mother_phone, s.mother_email,
                    s.guardian_name, s.guardian_phone, s.guardian_email, s.guardian_relationship, s.guardian_address,
                    s.blood_group, s.allergies, s.medical_conditions,
                    s.emergency_contact_name, s.emergency_contact_phone, s.emergency_contact_relationship,
                    COALESCE((SELECT SUM(i.balance) FROM invoices i WHERE i.student_id=s.id AND i.status<>\'Cancelled\'), 0) AS fee_balance,
                    g.name AS grade_name, st.name AS stream_name
             FROM students s
             LEFT JOIN grades g ON g.id = s.grade_id
             LEFT JOIN streams st ON st.id = s.stream_id
             WHERE s.deleted_at IS NULL
             ORDER BY g.level, st.name, s.last_name, s.first_name
             LIMIT ' . ($limit + 1)
        );
        if (count($rows) > $limit) {
            throw new \RuntimeException('The student export exceeds the supported row limit. Apply filters or split the export.');
        }
        return $rows;
    }

    private function limitedFinanceQuery(string $sql, int $limit): array
    {
        $rows = $this->db->query($sql . ' LIMIT ' . ($limit + 1));
        if (count($rows) > $limit) {
            throw new \RuntimeException('The finance export exceeds the supported row limit. Apply filters or split the export.');
        }
        return $rows;
    }

    private function rowsFor(array $rows): array
    {
        return array_map('array_values', $rows);
    }

    private function pdfTable(array $headers, array $rows): string
    {
        $html = '<table class="report"><thead><tr>';
        foreach ($headers as $header) {
            $html .= '<th>' . htmlspecialchars((string)$header, ENT_QUOTES, 'UTF-8') . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($row as $value) {
                $html .= '<td>' . htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') . '</td>';
            }
            $html .= '</tr>';
        }
        return $html . '</tbody></table>';
    }

    private function summaryRow(string $label, mixed $count, mixed $amount): string
    {
        return '<tr><td>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</td><td>'
            . htmlspecialchars((string)$count, ENT_QUOTES, 'UTF-8') . '</td><td>'
            . number_format((float)$amount, 2) . '</td></tr>';
    }

    private function isValidImportDate(mixed $value): bool
    {
        if (!is_string($value) || $value === '') {
            return false;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        return $date !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d') === $value;
    }

    private function positiveImportInteger(mixed $value): ?int
    {
        if (is_int($value) && $value > 0) {
            return $value;
        }
        if (is_float($value) && $value > 0 && floor($value) === $value) {
            return (int)$value;
        }
        if (is_string($value) && preg_match('/^[1-9][0-9]*$/', trim($value))) {
            return (int)$value;
        }
        return null;
    }

    private function importFormWithError(string $message): string
    {
        return $this->view('data-exchange/student-import', [
            'preview' => null,
            'errorMessage' => $message,
            'title' => 'Import Students',
        ]);
    }

    private function forbidden(): string
    {
        http_response_code(403);
        return $this->view('errors/403', ['title' => 'Access Denied']);
    }

    private function sendForbidden(): never
    {
        echo $this->forbidden();
        exit;
    }

    private function download(string $contents, string $filename, string $contentType, bool $inline = false): never
    {
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($contents));
        header('Cache-Control: private, no-store, max-age=0');
        header('X-Content-Type-Options: nosniff');
        echo $contents;
        exit;
    }
}
