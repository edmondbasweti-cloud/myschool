<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Core\Database;
use E2060\Core\TenantManager;
use E2060\Services\AuthService;
use E2060\Services\FinanceNotificationService;
use E2060\Services\FinanceService;
use E2060\Services\MpesaConfigurationService;
use E2060\Services\PdfExportService;
use E2060\Services\PermissionService;
use RuntimeException;

class FinanceController extends Controller
{
    private MpesaConfigurationService $mpesaConfiguration;

    public function __construct(
        private AuthService $auth,
        private Database $db,
        private TenantManager $tenantManager,
        private FinanceService $finance,
        private FinanceNotificationService $notifications,
        private PermissionService $permissions,
        private PdfExportService $pdf,
        ?MpesaConfigurationService $mpesaConfiguration = null
    ) {
        $this->mpesaConfiguration = $mpesaConfiguration ?? new MpesaConfigurationService($db);
    }

    public function index(): string
    {
        $user = $this->requireView();
        $tenantId = $this->tenantManager->tenantId();
        $summary = $this->db->queryOne(
            "SELECT COALESCE(SUM(i.total_amount),0) AS billed,
                    COALESCE(SUM(i.balance),0) AS outstanding
             FROM invoices i WHERE i.tenant_id=? AND i.status<>'Cancelled'",
            [$tenantId]
        ) ?? ['billed' => 0, 'outstanding' => 0];
        $summary['collected'] = $this->db->queryOne(
            "SELECT COALESCE(SUM(p.amount),0) AS total FROM payments p
             JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Approved'
             WHERE p.tenant_id=?",
            [$tenantId]
        )['total'] ?? 0;
        $summary['expenses'] = $this->canManage() ? ($this->db->queryOne(
            "SELECT COALESCE(SUM(amount),0) AS total FROM expenses WHERE tenant_id=? AND status='Posted'",
            [$tenantId]
        )['total'] ?? 0) : 0;
        $summary['students_with_balance'] = $this->db->queryOne(
            "SELECT COUNT(DISTINCT student_id) AS total FROM invoices WHERE tenant_id=? AND status<>'Cancelled' AND balance>0",
            [$tenantId]
        )['total'] ?? 0;
        $summary['pending'] = $this->permissions->can('finance.approve') ? ($this->db->queryOne(
            "SELECT
                (SELECT COUNT(*) FROM finance_payment_reviews r
                 JOIN payments p ON p.id=r.payment_id
                 WHERE r.status='Pending' AND p.tenant_id=?) +
                (SELECT COUNT(*) FROM finance_adjustments a
                 JOIN invoices i ON i.id=a.invoice_id
                 WHERE a.status='Pending' AND i.tenant_id=?) +
                (SELECT COUNT(*) FROM finance_invoice_cancellations c
                 JOIN invoices i ON i.id=c.invoice_id
                 WHERE c.status='Pending' AND i.tenant_id=?) AS total",
            [$tenantId, $tenantId, $tenantId]
        )['total'] ?? 0) : 0;
        $collections = $this->db->query(
            "SELECT DATE_FORMAT(p.payment_date,'%Y-%m') AS month_key,
                    DATE_FORMAT(p.payment_date,'%b') AS month_label, SUM(p.amount) AS total
             FROM payments p JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Approved'
             WHERE p.tenant_id=? AND p.payment_date>=DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
             GROUP BY DATE_FORMAT(p.payment_date,'%Y-%m'), DATE_FORMAT(p.payment_date,'%b')
             ORDER BY month_key",
            [$tenantId]
        );
        $recentPayments = $this->db->query(
            "SELECT p.id,p.invoice_id,p.receipt_number,p.amount,p.payment_method,p.payment_date,
                    COALESCE(r.status,'Approved') AS approval_status,s.first_name,s.last_name,s.admission_number,s.photo_path,s.gender
             FROM payments p LEFT JOIN finance_payment_reviews r ON r.payment_id=p.id
             JOIN students s ON s.id=p.student_id AND s.tenant_id=p.tenant_id
             WHERE p.tenant_id=?
             ORDER BY p.payment_date DESC, p.id DESC LIMIT 6",
            [$tenantId]
        );
        return $this->view('finance/index', [
            'user' => $user, 'summary' => $summary, 'collections' => $collections,
            'recentPayments' => $recentPayments, 'canApprove' => $this->permissions->can('finance.approve'),
            'canManageFinance' => $this->canManage(),
        ]);
    }

    public function paymentHistory(): string
    {
        $user = $this->requireView();
        $tenantId = $this->tenantManager->tenantId();
        $search = trim((string)$this->input('search', ''));
        $status = trim((string)$this->input('status', ''));
        if (!in_array($status, ['', 'Pending', 'Approved', 'Rejected', 'Reversed'], true)) $status = '';
        $from = trim((string)$this->input('from', ''));
        $to = trim((string)$this->input('to', ''));
        if ($from !== '' && !$this->isValidDate($from)) $from = '';
        if ($to !== '' && !$this->isValidDate($to)) $to = '';
        $page = max(1, (int)$this->input('page', 1));
        $perPage = 40;
        $where = ['p.tenant_id=?'];
        $params = [$tenantId];
        if ($search !== '') {
            $where[] = '(p.receipt_number LIKE ? OR p.reference_number LIKE ? OR i.invoice_number LIKE ? OR s.admission_number LIKE ? OR CONCAT_WS(" ",s.first_name,s.middle_name,s.last_name) LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }
        if ($status !== '') {
            $where[] = "COALESCE(r.status,'Approved')=?";
            $params[] = $status;
        }
        if ($from !== '') { $where[] = 'p.payment_date>=?'; $params[] = $from; }
        if ($to !== '') { $where[] = 'p.payment_date<=?'; $params[] = $to; }
        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $fromSql = ' FROM payments p JOIN students s ON s.id=p.student_id AND s.tenant_id=p.tenant_id
                     JOIN invoices i ON i.id=p.invoice_id AND i.tenant_id=p.tenant_id
                     LEFT JOIN finance_payment_reviews r ON r.payment_id=p.id ' . $whereSql;
        $total = (int)($this->db->queryOne('SELECT COUNT(*) AS total' . $fromSql, $params)['total'] ?? 0);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;
        $payments = $this->db->query(
            "SELECT p.id,p.invoice_id,p.receipt_number,p.amount,p.payment_method,p.payment_date,p.reference_number,
                    COALESCE(r.status,'Approved') AS approval_status,
                    CONCAT_WS(' ',s.first_name,s.middle_name,s.last_name) AS student_name,s.admission_number,i.invoice_number
             {$fromSql} ORDER BY p.payment_date DESC,p.id DESC LIMIT {$offset},{$perPage}",
            $params
        );

        return $this->view('finance/payments', [
            'user' => $user, 'payments' => $payments, 'search' => $search, 'status' => $status,
            'from' => $from, 'to' => $to, 'page' => $page, 'total' => $total, 'totalPages' => $totalPages,
            'title' => 'Fee Payment History',
        ]);
    }

    public function fees(): string
    {
        $user = $this->requireFeeStructureAccess();
        $tenantId = $this->tenantManager->tenantId();
        $tenantId = $this->tenantManager->tenantId();
        $structures = $this->db->query(
            'SELECT fs.*, g.name AS grade_name, st.name AS stream_name, c.name AS category_name, t.due_date
             FROM fee_structures fs
             LEFT JOIN grades g ON g.id=fs.grade_id AND g.tenant_id=fs.tenant_id
             LEFT JOIN finance_fee_structure_targets t ON t.fee_structure_id=fs.id
             LEFT JOIN streams st ON st.id=t.stream_id AND st.tenant_id=fs.tenant_id
             LEFT JOIN finance_student_categories c ON c.id=t.category_id
             WHERE fs.tenant_id=?
             ORDER BY fs.academic_year DESC, fs.term, g.level, fs.id DESC',
            [$tenantId]
        );
        $totals = $this->db->queryOne(
            'SELECT COUNT(*) AS cnt, COALESCE(SUM(amount),0) AS total FROM fee_structures WHERE tenant_id=?',
            [$tenantId]
        );
        $grades = $this->db->query('SELECT id, name FROM grades WHERE tenant_id=? AND is_active=1 ORDER BY level, name', [$tenantId]);
        $streams = $this->db->query(
            'SELECT st.id, st.name, st.grade_id, g.name AS grade_name
             FROM streams st JOIN grades g ON g.id=st.grade_id
             WHERE st.tenant_id=? AND g.tenant_id=st.tenant_id AND st.is_active=1 ORDER BY g.level, st.name',
            [$tenantId]
        );
        $selectedGradeId = max(0, (int)$this->input('grade_id', 0));
        $selectedStreamId = max(0, (int)$this->input('stream_id', 0));
        $categories = $this->db->query(
            'SELECT id, name, description FROM finance_student_categories WHERE is_active=1 ORDER BY name'
        );
        return $this->view('finance/fees', [
            'user' => $user,
            'structures' => $structures,
            'totals' => $totals,
            'grades' => $grades,
            'streams' => $streams,
            'selectedGradeId' => $selectedGradeId,
            'selectedStreamId' => $selectedStreamId,
            'categories' => $categories,
            'canApprove' => $this->permissions->can('finance.approve'),
            'canViewFinance' => $this->permissions->canAny(['finance.view', 'finance.manage']),
            'flash' => $this->pullFlash(),
        ]);
    }

    public function createFeeStructure(): void
    {
        $user = $this->requireFeeStructureAccess();
        $name = trim((string)$this->input('name', ''));
        $amount = trim((string)$this->input('amount', ''));
        $term = filter_var($this->input('term'), FILTER_VALIDATE_INT);
        $academicYear = trim((string)$this->input('academic_year', ''));
        $feeType = (string)$this->input('fee_type', '');
        try {
            $gradeId = $this->optionalId($this->input('grade_id'));
            $streamId = $this->optionalId($this->input('stream_id'));
            $categoryId = $this->optionalId($this->input('category_id'));
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
            $this->redirect('/finance/fees#add-fee-structure');
        }
        $dueDate = trim((string)$this->input('due_date', ''));
        $allowedTypes = ['Tuition', 'Boarding', 'Lunch', 'Transport', 'Activity', 'Exam', 'Other'];

        if ($name === '' || mb_strlen($name) > 100 || !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $amount)
            || (float)$amount <= 0 || !in_array($term, [1, 2, 3], true)
            || !preg_match('/^\d{4}\/\d{4}$/', $academicYear) || !in_array($feeType, $allowedTypes, true)
            || ($dueDate !== '' && !$this->isValidDate($dueDate))) {
            $this->flash('error', 'Complete the fee fields with a valid amount, academic year, term and due date.');
            $this->redirect('/finance/fees#add-fee-structure');
        }
        if ($gradeId !== null && !$this->db->queryOne('SELECT id FROM grades WHERE id=? AND tenant_id=? AND is_active=1', [$gradeId, $tenantId])) {
            $this->flash('error', 'Select a valid active grade.');
            $this->redirect('/finance/fees#add-fee-structure');
        }
        if ($streamId !== null) {
            $stream = $this->db->queryOne('SELECT id, grade_id FROM streams WHERE id=? AND tenant_id=? AND is_active=1', [$streamId, $tenantId]);
            if (!$stream || ($gradeId !== null && (int)$stream['grade_id'] !== $gradeId)) {
                $this->flash('error', 'Select a stream that belongs to the chosen grade.');
                $this->redirect('/finance/fees#add-fee-structure');
            }
            $gradeId = $gradeId ?? (int)$stream['grade_id'];
        }
        if ($categoryId !== null && !$this->db->queryOne(
            'SELECT id FROM finance_student_categories WHERE id=? AND is_active=1',
            [$categoryId]
        )) {
            $this->flash('error', 'Select a valid active student fee category.');
            $this->redirect('/finance/fees#add-fee-structure');
        }

        try {
            $result = $this->finance->createFeeStructure([
                'name' => $name,
                'amount' => $amount,
                'grade_id' => $gradeId,
                'stream_id' => $streamId,
                'category_id' => $categoryId,
                'due_date' => $dueDate === '' ? null : $dueDate,
                'term' => $term,
                'academic_year' => $academicYear,
                'fee_type' => $feeType,
            ], (int)$user['id']);
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
            $this->redirect('/finance/fees#add-fee-structure');
        }
        $notice = $this->notifyInvoices($result['invoice_ids'], (int)$user['id']);
        $this->flash('success', 'Fee structure saved. ' . count($result['invoice_ids']) . ' invoice(s) were created or updated.' . $notice);
        $this->redirect('/finance/fees#fee-structures');
    }

    public function createCategory(): void
    {
        $user = $this->requireManage();
        try {
            $this->finance->createCategory(
                (string)$this->input('name', ''),
                (string)$this->input('description', ''),
                (int)$user['id']
            );
            $this->flash('success', 'Student fee category created.');
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/finance/fees#student-categories');
    }

    public function assignCategory(): void
    {
        $user = $this->requireManage();
        $studentId = filter_var($this->input('student_id'), FILTER_VALIDATE_INT);
        $categoryId = filter_var($this->input('category_id'), FILTER_VALIDATE_INT);
        if (!$studentId || !$categoryId) {
            $this->flash('error', 'Select a student and fee category.');
            $this->redirect('/finance/accounts');
        }
        try {
            $this->finance->assignStudentCategory($studentId, $categoryId, (int)$user['id']);
            $this->flash('success', 'Student fee category updated.');
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/finance/accounts/' . $studentId);
    }

    public function invoices(): string
    {
        $user = $this->requireView();
        if ($this->canManage()) $this->finance->refreshOverdueInvoices();
        $tenantId = $this->tenantManager->tenantId();
        $search = trim((string)$this->input('search', ''));
        $status = trim((string)$this->input('status', ''));
        $gradeFilter = (int)$this->input('grade', 0);
        $streamFilter = (int)$this->input('stream', 0);
        $balanceFilter = trim((string)$this->input('balance', ''));
        $page = max(1, (int)$this->input('page', 1));
        $parentEmail = $this->parentScope();
        $result = $this->finance->getInvoices($search, $status, $page, $parentEmail);
        $students = $this->finance->getStudents($search, $parentEmail, $gradeFilter ?: null, $streamFilter ?: null, $balanceFilter);
        $grades = $this->canViewAllFinance()
            ? $this->db->query('SELECT id, name FROM grades WHERE tenant_id=? AND is_active=1 ORDER BY level, name', [$tenantId])
            : [];
        $streams = $this->canViewAllFinance()
            ? $this->db->query('SELECT id, name, grade_id FROM streams WHERE tenant_id=? AND is_active=1 ORDER BY name', [$tenantId])
            : [];
        $categories = $this->canViewAllFinance()
            ? $this->db->query('SELECT id, name FROM finance_student_categories WHERE is_active=1 ORDER BY name')
            : [];
        return $this->view('finance/invoices', [
            'user' => $user,
            'invoices' => $result['invoices'],
            'students' => $students,
            'summary' => $result['summary'],
            'search' => $search,
            'status' => $status,
            'gradeFilter' => $gradeFilter,
            'streamFilter' => $streamFilter,
            'balanceFilter' => $balanceFilter,
            'page' => $page,
            'total' => $result['total'],
            'totalPages' => $result['total_pages'],
            'grades' => $grades,
            'streams' => $streams,
            'categories' => $categories,
            'canManage' => $this->canManage(),
            'canManageFees' => $this->permissions->can('finance.fees.manage'),
            'canViewPaymentHistory' => $this->canViewAllFinance(),
            'flash' => $this->pullFlash(),
        ]);
    }

    /** Live student picker for starting fee payment entry. */
    public function searchPaymentStudents(): void
    {
        $this->requireManage();
        $search = trim((string)$this->input('q', ''));
        if (strlen($search) < 2) {
            $this->json(['students' => []]);
        }
        $gradeId = max(0, (int)$this->input('grade', 0));
        $streamId = max(0, (int)$this->input('stream', 0));
        $balanceFilter = trim((string)$this->input('balance', ''));
        if (!in_array($balanceFilter, ['', 'balance', 'clear'], true)) {
            $balanceFilter = '';
        }
        $students = $this->finance->getStudents($search, null, $gradeId ?: null, $streamId ?: null, $balanceFilter);
        foreach ($students as &$student) {
            $student['invoice_id'] = $student['open_invoice_id'];
        }
        unset($student);
        $this->json(['students' => $students]);
    }

    public function bulkCheque(): string
    {
        $user = $this->requireManage();
        return $this->view('finance/bulk-cheque', [
            'user' => $user,
            'flash' => $this->pullFlash(),
        ]);
    }

    public function bulkChequePayments(): void
    {
        $user = $this->requireManage();
        try {
            $result = $this->finance->createBulkChequePayments(
                is_array($_POST['allocations'] ?? null) ? $_POST['allocations'] : [],
                (string)$this->input('reference_number', ''),
                (string)$this->input('payment_date', ''),
                (string)$this->input('cheque_amount', ''),
                (string)$this->input('notes', ''),
                (int)$user['id']
            );
            $notificationFailures = 0;
            foreach ($result['payment_ids'] as $paymentId) {
                try { $this->notifications->paymentApproved((int)$paymentId, (int)$user['id']); }
                catch (\Throwable $e) { $notificationFailures++; error_log('Bulk cheque saved, but payment notification failed: ' . $e->getMessage()); }
            }
            $_SESSION['finance_flash'] = [
                'type' => 'success',
                'context' => 'payment',
                'message' => 'Cheque ' . $result['reference_number'] . ' recorded: KES ' . number_format((float)$result['amount'], 2)
                    . ' allocated to ' . $result['student_count'] . ' students across ' . count($result['payment_ids']) . ' invoice(s).'
                    . ($notificationFailures ? ' Some parent notifications could not be sent.' : ''),
            ];
        } catch (RuntimeException $e) {
            $_SESSION['finance_flash'] = ['type'=>'error','context'=>'payment','message'=>$e->getMessage()];
        }
        $this->redirect('/finance/payments/bulk-cheque');
    }

    /** Live invoice search for recording scholarship awards. */
    public function searchScholarshipInvoices(): void
    {
        $this->requireManage();
        $tenantId = $this->tenantManager->tenantId();
        $search = substr(trim((string)$this->input('q', '')), 0, 100);
        if (strlen($search) < 2) {
            $this->json(['invoices' => []]);
        }

        $like = '%' . $search . '%';
        $invoices = $this->db->query(
            "SELECT i.id, i.invoice_number, i.balance,
                    s.first_name, s.middle_name, s.last_name, s.admission_number
             FROM invoices i
             JOIN students s ON s.id=i.student_id AND s.tenant_id=i.tenant_id
             WHERE i.tenant_id=? AND i.status<>'Cancelled' AND s.deleted_at IS NULL
               AND (s.first_name LIKE ? OR s.middle_name LIKE ? OR s.last_name LIKE ?
                    OR CONCAT_WS(' ', s.first_name, s.middle_name, s.last_name) LIKE ?
                    OR s.admission_number LIKE ? OR i.invoice_number LIKE ?)
             ORDER BY i.created_at DESC
             LIMIT 50",
            [$tenantId, $like, $like, $like, $like, $like, $like]
        );
        $this->json(['invoices' => $invoices]);
    }

    public function generateInvoices(): void
    {
        $user = $this->requireManage();
        $tenantId = $this->tenantManager->tenantId();
        $year = trim((string)$this->input('academic_year', ''));
        $term = filter_var($this->input('term'), FILTER_VALIDATE_INT);
        try {
            $studentId = $this->optionalId($this->input('student_id'));
            $gradeId = $this->optionalId($this->input('grade_id'));
            $streamId = $this->optionalId($this->input('stream_id'));
            $categoryId = $this->optionalId($this->input('category_id'));
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
            $this->redirect('/finance/invoices');
        }
        if (!preg_match('/^\d{4}\/\d{4}$/', $year) || !in_array($term, [1, 2, 3], true)
            || ($studentId === null && $gradeId === null && $streamId === null && $categoryId === null)) {
            $this->flash('error', 'Select a student, grade, stream or category and a valid academic year and term.');
            $this->redirect('/finance/invoices');
        }
        if ($streamId !== null) {
            $stream = $this->db->queryOne('SELECT id, grade_id FROM streams WHERE id=? AND tenant_id=? AND is_active=1', [$streamId, $tenantId]);
            if (!$stream || ($gradeId !== null && (int)$stream['grade_id'] !== $gradeId)) {
                $this->flash('error', 'Select a stream that belongs to the chosen grade.');
                $this->redirect('/finance/invoices');
            }
            $gradeId = $gradeId ?? (int)$stream['grade_id'];
        }

        try {
            $result = $this->finance->generateInvoices([
                'academic_year' => $year,
                'term' => $term,
                'student_id' => $studentId,
                'grade_id' => $gradeId,
                'stream_id' => $streamId,
                'category_id' => $categoryId,
            ], (int)$user['id']);
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
            $this->redirect('/finance/invoices');
        }
        $notice = $this->notifyInvoices($result['invoice_ids'], (int)$user['id']);
        $this->flash(
            'success',
            count($result['invoice_ids']) . ' invoice(s) generated or updated from matching fee structures.' . $notice
        );
        $this->redirect('/finance/invoices');
    }

    public function invoice(): string
    {
        $user = $this->requireView();
        $parentEmail = $this->parentScope();
        $invoice = $this->finance->getInvoice((int)$this->input('id', 0), $parentEmail);
        if (!$invoice) {
            return $this->notFound();
        }
        return $this->view('finance/invoice-detail', [
            'user' => $user,
            'invoice' => $invoice,
            'mpesaPaybill' => $this->mpesaConfiguration->publicSettings()['business_shortcode'],
            'canManage' => $this->canManage(),
            'canApprove' => $this->permissions->can('finance.approve'),
            'flash' => $this->pullFlash(),
        ]);
    }

    public function recordPayment(): void
    {
        $user = $this->requireManage();
        $invoiceId = (int)$this->input('id', 0);
        try {
            $paymentId = $this->finance->createPayment($invoiceId, $_POST, (int)$user['id']);
            $notice = '';
            try {
                $delivery = $this->notifications->paymentApproved($paymentId, (int)$user['id']);
                $notice = $this->notificationNotice($delivery);
            } catch (\Throwable $notificationError) {
                error_log('Payment was recorded and approved, but parent notification failed: ' . $notificationError->getMessage());
                $notice = ' Parent notification could not be sent.';
            }
            $_SESSION['finance_flash'] = [
                'type' => 'success',
                'context' => 'payment',
                'message' => 'Payment recorded and approved. The invoice balance is updated and the receipt is ready.' . $notice,
            ];
        } catch (RuntimeException $e) {
            $_SESSION['finance_flash'] = [
                'type' => 'error',
                'context' => 'payment',
                'message' => $e->getMessage(),
            ];
        }
        $this->redirect('/finance/invoices/' . $invoiceId);
    }

    public function requestAdjustment(): void
    {
        $user = $this->requireManage();
        $invoiceId = (int)$this->input('id', 0);
        try {
            $this->finance->requestAdjustment($invoiceId, $_POST, (int)$user['id']);
            $this->flash('success', 'Discount or bursary submitted for independent approval.');
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/finance/invoices/' . $invoiceId);
    }

    public function requestCancellation(): void
    {
        $user = $this->requireManage();
        $invoiceId = (int)$this->input('id', 0);
        try {
            $this->finance->requestInvoiceCancellation(
                $invoiceId,
                (string)$this->input('reason', ''),
                (int)$user['id']
            );
            $this->flash('success', 'Invoice cancellation submitted for independent approval.');
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/finance/invoices/' . $invoiceId);
    }

    public function accounts(): string
    {
        $user = $this->requireView();
        $tenantId = $this->tenantManager->tenantId();
        if ($this->canManage()) $this->finance->refreshOverdueInvoices();
        $search = trim((string)$this->input('search', ''));
        $gradeId = max(0, (int)$this->input('grade_id', 0));
        $streamId = max(0, (int)$this->input('stream_id', 0));
        $categoryId = max(0, (int)$this->input('category_id', 0));
        $balanceFilter = (string)$this->input('balance', '');
        if (!in_array($balanceFilter, ['', 'balance', 'clear'], true)) $balanceFilter = '';
        $classTeacher = $this->permissions->can('finance.class_view') && !$this->canViewAllFinance();
        $parentEmail = ($classTeacher || $this->canViewAllFinance()) ? null : $this->parentScope();
        if ($classTeacher) {
            $streamIds = $this->classTeacherStreamIds();
            if ($streamId > 0 && !in_array($streamId, $streamIds, true)) $streamId = 0;
            $students = $streamIds ? $this->finance->getStudents($search, null, $gradeId ?: null, $streamId ?: null, $balanceFilter, $streamIds, $categoryId ?: null) : [];
        } else {
            $students = $this->finance->getStudents($search, $parentEmail, $gradeId ?: null, $streamId ?: null, $balanceFilter, [], $categoryId ?: null);
        }
        $grades = $this->db->query('SELECT id,name FROM grades WHERE tenant_id=? AND is_active=1 ORDER BY level,name', [$tenantId]);
        $streams = $this->db->query('SELECT id,grade_id,name FROM streams WHERE tenant_id=? AND is_active=1 ORDER BY grade_id,name', [$tenantId]);
        $categories = $this->db->query('SELECT id,name FROM finance_student_categories WHERE is_active=1 ORDER BY name');
        return $this->view('finance/accounts', [
            'user' => $user,
            'students' => $students,
            'search' => $search,
            'gradeId' => $gradeId,
            'streamId' => $streamId,
            'categoryId' => $categoryId,
            'balanceFilter' => $balanceFilter,
            'grades' => $grades,
            'streams' => $streams,
            'filterCategories' => $categories,
            'canManage' => $this->canManage(),
            'canViewPaymentHistory' => $this->canViewAllFinance(),
            'categories' => $this->canManage() ? $categories : [],
            'flash' => $this->pullFlash(),
        ]);
    }

    public function studentsWithCredits(): string
    {
        $user = $this->requireView();
        if (!$this->canViewAllFinance()) {
            $this->forbidden();
        }

        $search = trim((string)$this->input('search', ''));
        $tenantId = $this->tenantManager->tenantId();
        $where = ["c.status<>'Reversed'", 'c.amount>c.applied_amount', 's.deleted_at IS NULL', 's.tenant_id=?'];
        $params = [$tenantId];
        if ($search !== '') {
            $where[] = "(CONCAT_WS(' ',s.first_name,s.middle_name,s.last_name) LIKE ? OR s.admission_number LIKE ?)";
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $students = $this->db->query(
            'SELECT s.id, s.first_name, s.middle_name, s.last_name, s.admission_number,
                    g.name AS grade_name, st.name AS stream_name,
                    COUNT(c.id) AS credit_entries,
                    SUM(c.applied_amount) AS applied_credit,
                    SUM(c.amount-c.applied_amount) AS available_credit,
                    MAX(c.created_at) AS latest_credit
             FROM finance_student_credits c
             JOIN students s ON s.id=c.student_id
             LEFT JOIN grades g ON g.id=s.grade_id AND g.tenant_id=s.tenant_id
             LEFT JOIN streams st ON st.id=s.stream_id AND st.tenant_id=s.tenant_id
             WHERE ' . implode(' AND ', $where) . '
             GROUP BY s.id,s.first_name,s.middle_name,s.last_name,s.admission_number,g.name,st.name
             HAVING SUM(c.amount-c.applied_amount)>0
             ORDER BY available_credit DESC,s.last_name,s.first_name',
            $params
        );
        $summary = $this->db->queryOne(
            "SELECT COUNT(*) AS student_count, COALESCE(SUM(available_credit),0) AS available_total
             FROM (
                SELECT c.student_id, SUM(c.amount-c.applied_amount) AS available_credit
                FROM finance_student_credits c
                JOIN students s ON s.id=c.student_id
                WHERE c.status<>'Reversed' AND s.deleted_at IS NULL AND s.tenant_id=?
                GROUP BY c.student_id
                HAVING SUM(c.amount-c.applied_amount)>0
             ) student_credits",
            [$tenantId]
        ) ?? ['student_count' => 0, 'available_total' => 0];

        return $this->view('finance/credits', [
            'user' => $user,
            'students' => $students,
            'search' => $search,
            'summary' => $summary,
        ]);
    }

    public function account(): string
    {
        $user = $this->requireView();
        if ($this->canManage()) $this->finance->refreshOverdueInvoices();
        $studentId = (int)$this->input('id', 0);
        $account = $this->getScopedStudentAccount($studentId);
        if (!$account) {
            return $this->notFound();
        }
        return $this->view('finance/account', [
            'user' => $user,
            'account' => $account,
            'canManage' => $this->canManage(),
            'canViewPaymentHistory' => $this->canViewAllFinance(),
            'categories' => $this->canManage()
                ? $this->db->query('SELECT id, name FROM finance_student_categories WHERE is_active=1 ORDER BY name')
                : [],
            'flash' => $this->pullFlash(),
        ]);
    }

    public function openingBalance(): void
    {
        $user = $this->requireManage();
        $studentId = (int)$this->input('id', 0);
        try {
            $invoiceId = $this->finance->createOpeningBalance(
                $studentId,
                trim((string)$this->input('academic_year', '')),
                trim((string)$this->input('amount', '')),
                (int)$user['id']
            );
            $notification = $this->notifications->invoiceIssued($invoiceId, (int)$user['id']);
            $this->flash('success', 'Opening balance recorded as a traceable invoice.' . $this->notificationNotice($notification));
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/finance/accounts/' . $studentId);
    }

    public function approvals(): string
    {
        $user = $this->requireManage();
        return $this->view('finance/approvals', [
            'user' => $user,
            'queue' => $this->finance->getApprovalQueue(),
            'canApprove' => $this->permissions->can('finance.approve'),
            'flash' => $this->pullFlash(),
        ]);
    }

    public function decidePayment(): void
    {
        $user = $this->requireApprove();
        $paymentId = (int)$this->input('id', 0);
        try {
            $result = $this->finance->decidePayment(
                $paymentId,
                (int)$user['id'],
                (string)$this->input('decision', ''),
                trim((string)$this->input('notes', ''))
            );
            $notice = '';
            if ($result['status'] === 'Approved') {
                $notification = $this->notifications->paymentApproved($paymentId, (int)$user['id']);
                $notice = $this->notificationNotice($notification);
            }
            $this->flash('success', 'Payment ' . strtolower($result['status']) . '.' . $notice);
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/finance/approvals');
    }

    public function reversePayment(): void
    {
        $user = $this->requireApprove();
        $paymentId = (int)$this->input('id', 0);
        try {
            $this->finance->reversePayment(
                $paymentId,
                (int)$user['id'],
                (string)$this->input('reason', '')
            );
            $this->flash('success', 'Payment reversed. The original transaction and audit record remain in the ledger.');
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/finance/approvals');
    }

    public function editPayment(): void
    {
        $user = $this->requireManage();
        $tenantId = $this->tenantManager->tenantId();
        $paymentId = (int)$this->input('id', 0);
        $payment = $this->db->queryOne('SELECT invoice_id FROM payments WHERE id=? AND tenant_id=?', [$paymentId, $tenantId]);
        if (!$payment) {
            $this->flash('error', 'Payment not found.');
            $this->redirect('/finance/invoices');
        }
        $invoiceId = (int)$payment['invoice_id'];
        try {
            $this->finance->editPayment($paymentId, $_POST, (int)$user['id']);
            $this->flash('success', 'Payment updated and audit recorded. No approval is required.');
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/finance/invoices/' . $invoiceId . '#payment-' . $paymentId);
    }

    public function decideAdjustment(): void
    {
        $user = $this->requireApprove();
        try {
            $result = $this->finance->decideAdjustment(
                (int)$this->input('id', 0),
                (int)$user['id'],
                (string)$this->input('decision', ''),
                trim((string)$this->input('notes', ''))
            );
            $this->flash('success', 'Adjustment ' . strtolower($result['status']) . '.');
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/finance/approvals');
    }

    public function decideCancellation(): void
    {
        $user = $this->requireApprove();
        try {
            $result = $this->finance->decideInvoiceCancellation(
                (int)$this->input('id', 0),
                (int)$user['id'],
                (string)$this->input('decision', ''),
                trim((string)$this->input('notes', ''))
            );
            $this->flash('success', 'Invoice cancellation ' . strtolower($result['status']) . '.');
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/finance/approvals');
    }

    public function expenses(): string
    {
        $user = $this->requireManage();
        $year = $this->operationsYear();
        return $this->operationsView('expenses', $user, [
            'year' => $year,
            'expenses' => $this->finance->getExpenses($year),
            'voteheads' => $this->finance->getVoteheads(false),
            'categories' => ['Salaries', 'Utilities', 'Supplies', 'Maintenance', 'Transport', 'Events', 'Other'],
            'paymentMethods' => ['Cash', 'M-Pesa', 'Bank Transfer', 'Cheque', 'Card', 'Other'],
        ]);
    }

    public function recordExpense(): void
    {
        $user = $this->requireManage();
        try {
            $this->finance->recordExpense($_POST, (int)$user['id']);
            $this->flash('success', 'Expense posted and recorded in the finance audit trail.');
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/finance/expenses');
    }

    public function reverseExpense(): void
    {
        $user = $this->requireManage();
        try {
            $this->finance->reverseExpense(
                (int)$this->input('id', 0),
                (string)$this->input('reason', ''),
                (int)$user['id']
            );
            $this->flash('success', 'Expense reversed; the original transaction remains in the ledger.');
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/finance/expenses');
    }

    public function budgets(): string
    {
        $user = $this->requireManage();
        $year = $this->operationsYear();
        return $this->operationsView('budgets', $user, [
            'year' => $year,
            'budgets' => $this->finance->getBudgets($year),
            'voteheads' => $this->finance->getVoteheads(false),
        ]);
    }

    public function saveBudget(): void
    {
        $user = $this->requireManage();
        $year = filter_var($this->input('calendar_year'), FILTER_VALIDATE_INT);
        try {
            if ($year === false) {
                throw new RuntimeException('Choose a valid calendar year.');
            }
            $this->finance->saveBudget(
                (int)$this->input('votehead_id', 0),
                $year,
                (string)$this->input('amount', ''),
                (int)$user['id']
            );
            $this->flash('success', 'Calendar-year budget saved. Actual expenses will continue to post if spending exceeds this amount.');
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $redirectYear = $year === false ? (int)date('Y') : $year;
        $this->redirect('/finance/budgets?year=' . $redirectYear);
    }

    public function voteheads(): string
    {
        $user = $this->requireManage();
        return $this->operationsView('voteheads', $user, [
            'voteheads' => $this->finance->getVoteheads(),
        ]);
    }

    public function createVotehead(): void
    {
        $user = $this->requireManage();
        try {
            $this->finance->createVotehead(
                (string)$this->input('name', ''),
                (string)$this->input('description', ''),
                (int)$user['id']
            );
            $this->flash('success', 'Votehead created.');
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/finance/voteheads');
    }

    public function setVoteheadActive(): void
    {
        $user = $this->requireManage();
        $voteheadId = filter_var($this->input('id', 0), FILTER_VALIDATE_INT);
        try {
            if ($voteheadId === false || $voteheadId <= 0) {
                throw new RuntimeException('Select a valid votehead.');
            }
            $this->finance->setVoteheadActive(
                $voteheadId,
                $this->input('is_active') === '1',
                (int)$user['id']
            );
            $this->flash('success', 'Votehead status updated.');
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/finance/voteheads');
    }

    public function scholarships(): string
    {
        $user = $this->requireManage();
        $year = $this->operationsYear();
        return $this->operationsView('scholarships', $user, [
            'year' => $year,
            'scholarships' => $this->finance->getScholarships($year),
        ]);
    }

    public function createScholarship(): void
    {
        $user = $this->requireManage();
        try {
            $this->finance->requestScholarship($_POST, (int)$user['id']);
            $this->flash('success', 'Scholarship posted directly to the student account. Paid scholarships are recorded as collections immediately.');
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/finance/scholarships');
    }

    public function editScholarship(): void
    {
        $user = $this->requireManage();
        try {
            $this->finance->editScholarship((int)$this->input('id', 0), $_POST, (int)$user['id']);
            $this->flash('success', 'Scholarship updated and finance records reconciled.');
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/finance/scholarships');
    }

    public function reverseScholarship(): void
    {
        $user = $this->requireManage();
        try {
            $this->finance->reverseScholarship(
                (int)$this->input('id', 0),
                (int)$user['id'],
                (string)$this->input('reason', '')
            );
            $this->flash('success', 'Scholarship reversed. The original award and audit history have been retained.');
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/finance/scholarships');
    }

    public function reports(): string
    {
        $user = $this->requireManage();
        $this->finance->refreshOverdueInvoices();
        $year = filter_var($this->input('year', date('Y')), FILTER_VALIDATE_INT);
        $data = $this->finance->getReportData($year === false ? (int)date('Y') : $year);
        return $this->view('finance/reports', array_merge($data, [
            'user' => $user,
            'flash' => $this->pullFlash(),
            'canExport' => $this->permissions->can('finance.export'),
        ]));
    }

    public function trialBalance(): string
    {
        $user = $this->requireManage();
        $throughDate = (string)$this->input('through', date('Y-m-d'));
        $rows = $this->finance->getTrialBalance($throughDate);
        $debits = array_sum(array_map(static fn(array $row): float => (float)$row['debit_total'], $rows));
        $credits = array_sum(array_map(static fn(array $row): float => (float)$row['credit_total'], $rows));
        return $this->view('finance/trial-balance', [
            'user' => $user, 'rows' => $rows, 'throughDate' => $throughDate,
            'debits' => $debits, 'credits' => $credits, 'balanced' => abs($debits - $credits) < 0.005,
        ]);
    }

    public function notifications(): string
    {
        $user = $this->requireManage();
        $search = trim((string)$this->input('search', ''));
        $logs = $this->notificationLogs($search);
        return $this->view('finance/notifications', [
            'user' => $user,
            'logs' => $logs,
            'search' => $search,
            'summary' => $this->notificationSummary($logs),
            'flash' => $this->pullFlash(),
        ]);
    }

    public function searchNotifications(): void
    {
        $this->requireManage();
        $search = trim((string)$this->input('search', ''));
        $logs = $this->notificationLogs($search);
        $this->json([
            'logs' => $logs,
            'summary' => $this->notificationSummary($logs),
        ]);
    }

    private function notificationLogs(string $search): array
    {
        $tenantId = $this->tenantManager->tenantId();
        $where = 'WHERE (s.id IS NOT NULL OR i.id IS NOT NULL OR p.id IS NOT NULL OR u.id IS NOT NULL)';
        $params = array_fill(0, 4, $tenantId);
        if ($search !== '') {
            $where .= " AND (
                CONCAT_WS(' ', s.first_name, s.middle_name, s.last_name) LIKE ?
                OR COALESCE(s.admission_number, '') LIKE ?
                OR COALESCE(s.father_name, '') LIKE ?
                OR COALESCE(s.mother_name, '') LIKE ?
                OR COALESCE(s.guardian_name, '') LIKE ?
            )";
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }
        return $this->db->query(
            "SELECT n.id, n.channel, n.recipient, n.status, n.response, n.created_at,
                    i.invoice_number, p.receipt_number, s.first_name, s.middle_name, s.last_name,
                    CONCAT_WS(' · ', NULLIF(s.father_name, ''), NULLIF(s.mother_name, ''), NULLIF(s.guardian_name, '')) AS parent_names,
                    CONCAT_WS(' ', u.first_name, u.last_name) AS sent_by_name
             FROM finance_notifications n
             LEFT JOIN students s ON s.id=n.student_id AND s.tenant_id=?
             LEFT JOIN invoices i ON i.id=n.invoice_id AND i.tenant_id=?
             LEFT JOIN payments p ON p.id=n.payment_id AND p.tenant_id=?
             LEFT JOIN users u ON u.id=n.sent_by AND u.tenant_id=?
             $where
             ORDER BY n.id DESC LIMIT 200",
            $params
        );
    }

    private function notificationSummary(array $logs): array
    {
        $summary = ['total' => count($logs), 'sent' => 0, 'failed' => 0, 'not_configured' => 0];
        foreach ($logs as $log) {
            if ($log['status'] === 'Sent') {
                $summary['sent']++;
            } elseif ($log['status'] === 'Failed') {
                $summary['failed']++;
            } elseif ($log['status'] === 'Not Configured') {
                $summary['not_configured']++;
            }
        }
        return $summary;
    }

    public function audit(): string
    {
        $user = $this->requireApprove();
        $logs = $this->db->query(
            "SELECT l.id, l.entity_type, l.entity_id, l.action, l.before_data, l.after_data, l.created_at,
                    CONCAT_WS(' ', u.first_name, u.last_name) AS actor_name, u.email AS actor_email
             FROM finance_audit_logs l JOIN users u ON u.id=l.actor_id AND u.tenant_id=?
             WHERE l.tenant_id=?
             ORDER BY l.id DESC LIMIT 300",
            [$this->tenantManager->tenantId(), $this->tenantManager->tenantId()]
        );
        return $this->view('finance/audit', ['user' => $user, 'logs' => $logs]);
    }

    public function invoicePdf(): never
    {
        $this->requireView();
        $parentEmail = $this->parentScope();
        $invoice = $this->finance->getInvoice((int)$this->input('id', 0), $parentEmail);
        if (!$invoice) {
            $this->forbidden();
        }
        $rows = '';
        foreach ($invoice['items'] as $item) {
            $rows .= '<tr><td>' . $this->escape($item['description']) . '</td><td align="right">KES '
                . number_format((float)$item['amount'], 2) . '</td></tr>';
        }
        $html = '<h2>Invoice ' . $this->escape($invoice['invoice_number']) . '</h2>'
            . '<p>Student: ' . $this->escape($invoice['first_name'] . ' ' . $invoice['last_name'])
            . ' (' . $this->escape($invoice['admission_number']) . ')<br>Class: '
            . $this->escape($invoice['class_name'] ?? '—') . '<br>Academic year: '
            . $this->escape($invoice['academic_year']) . ' · Term ' . (int)$invoice['term']
            . '<br>Due date: ' . $this->escape($invoice['due_date'] ?? '—') . '</p>'
            . '<table class="report"><thead><tr><th>Fee item</th><th align="right">Amount (KES)</th></tr></thead><tbody>'
            . $rows . '</tbody></table><h3>Total: KES ' . number_format((float)$invoice['total_amount'], 2)
            . ' · Paid: KES ' . number_format((float)$invoice['paid_amount'], 2)
            . ' · Balance: KES ' . number_format((float)$invoice['balance'], 2) . '</h3>';
        $content = $this->pdf->render('Fee Invoice', $html, $this->financePdfPermission());
        $this->download($content, 'invoice-' . $invoice['invoice_number'] . '.pdf', 'application/pdf');
    }

    public function receiptPdf(): never
    {
        $this->requireView();
        $paymentId = (int)$this->input('id', 0);
        $parentEmail = $this->parentScope();
        $invoice = $this->finance->getInvoice((int)$this->input('invoice_id', 0), $parentEmail);
        $payment = null;
        foreach ($invoice['payments'] ?? [] as $candidate) {
            if ((int)$candidate['id'] === $paymentId && $candidate['approval_status'] === 'Approved') {
                $payment = $candidate;
                break;
            }
        }
        if (!$invoice || !$payment) {
            $this->forbidden();
        }
        $html = '<h2>Official Receipt</h2><table class="report"><tbody>'
            . '<tr><th>Receipt number</th><td>' . $this->escape($payment['receipt_number']) . '</td></tr>'
            . '<tr><th>Student</th><td>' . $this->escape($invoice['first_name'] . ' ' . $invoice['last_name'])
            . ' (' . $this->escape($invoice['admission_number']) . ')</td></tr>'
            . '<tr><th>Invoice</th><td>' . $this->escape($invoice['invoice_number']) . '</td></tr>'
            . '<tr><th>Amount</th><td>KES ' . number_format((float)$payment['amount'], 2) . '</td></tr>'
            . '<tr><th>Method</th><td>' . $this->escape($payment['payment_method']) . '</td></tr>'
            . '<tr><th>Reference</th><td>' . $this->escape($payment['reference_number'] ?? '—') . '</td></tr>'
            . '<tr><th>Date</th><td>' . $this->escape($payment['payment_date']) . '</td></tr>'
            . '</tbody></table>';
        $content = $this->pdf->render('Payment Receipt', $html, $this->financePdfPermission());
        $this->download($content, 'receipt-' . $payment['receipt_number'] . '.pdf', 'application/pdf', true);
    }

    public function statementPdf(): never
    {
        $this->requireView();
        $studentId = (int)$this->input('id', 0);
        $account = $this->getScopedStudentAccount($studentId);
        if (!$account) {
            $this->forbidden();
        }
        $rows = '';
        foreach ($account['invoices'] as $invoice) {
            $rows .= '<tr><td>' . $this->escape($invoice['invoice_number']) . '</td><td>'
                . $this->escape($invoice['academic_year']) . ' / T' . (int)$invoice['term'] . '</td><td>'
                . $this->escape($invoice['status']) . '</td><td align="right">KES '
                . number_format((float)$invoice['total_amount'], 2) . '</td><td align="right">KES '
                . number_format((float)$invoice['paid_amount'], 2) . '</td><td align="right">KES '
                . number_format((float)$invoice['balance'], 2) . '</td></tr>';
        }
        $html = '<h2>Student Fee Statement</h2><p>'
            . $this->escape($account['student']['first_name'] . ' ' . $account['student']['last_name'])
            . ' (' . $this->escape($account['student']['admission_number']) . ') · '
            . $this->escape($account['student']['class_name'] ?? '—') . '</p>'
            . '<table class="report"><thead><tr><th>Invoice</th><th>Year / Term</th><th>Status</th><th>Billed</th><th>Settled</th><th>Balance</th></tr></thead><tbody>'
            . $rows . '</tbody></table><p>Available student credit: KES '
            . number_format((float)$account['creditBalance'], 2) . '</p>';
        $pdfPermission = $this->permissions->can('finance.view') ? 'finance.view'
            : ($this->permissions->can('finance.class_view') ? 'finance.class_view' : 'finance.parent_view');
        $content = $this->pdf->render('Student Fee Statement', $html, $pdfPermission, 'L');
        $this->download($content, 'statement-' . $account['student']['admission_number'] . '.pdf', 'application/pdf');
    }

    private function notifyInvoices(array $invoiceIds, int $userId): string
    {
        $counts = ['sent' => 0, 'failed' => 0, 'not_configured' => 0];
        foreach ($invoiceIds as $invoiceId) {
            $result = $this->notifications->invoiceIssued((int)$invoiceId, $userId);
            foreach ($counts as $key => $value) {
                $counts[$key] += (int)($result[$key] ?? 0);
            }
        }
        return $this->notificationNotice($counts);
    }

    private function operationsYear(): int
    {
        $year = filter_var($this->input('year', date('Y')), FILTER_VALIDATE_INT);
        return $year === false ? (int)date('Y') : max(2000, min(2100, $year));
    }

    private function operationsView(string $section, array $user, array $data): string
    {
        return $this->view('finance/operations', array_merge($data, [
            'section' => $section,
            'user' => $user,
            'flash' => $this->pullFlash(),
        ]));
    }

    private function notificationNotice(array $counts): string
    {
        if (($counts['failed'] ?? 0) > 0) {
            return ' Parent notification delivery failed for ' . (int)$counts['failed'] . ' recipient(s); see Finance notification logs.';
        }
        if (($counts['not_configured'] ?? 0) > 0) {
            return ' ' . (int)$counts['not_configured'] . ' parent notification(s) were not sent because contact details or provider configuration are missing.';
        }
        if (($counts['sent'] ?? 0) > 0) {
            return ' Parent notifications sent.';
        }
        return '';
    }

    private function requireView(): array
    {
        $user = $this->auth->getCurrentUser();
        if (!$user || !$this->permissions->canAny(['finance.view', 'finance.manage', 'finance.payments.view', 'finance.parent_view', 'finance.class_view'])) {
            $this->forbidden();
        }
        return $user;
    }

    private function financePdfPermission(): string
    {
        foreach (['finance.view', 'finance.manage', 'finance.payments.view', 'finance.parent_view'] as $permission) {
            if ($this->permissions->can($permission)) return $permission;
        }
        $this->forbidden();
    }

    private function requireManage(): array
    {
        $user = $this->auth->getCurrentUser();
        if (!$user || !$this->permissions->can('finance.manage')) {
            $this->forbidden();
        }
        return $user;
    }

    private function requireFeeStructureAccess(): array
    {
        $user = $this->auth->getCurrentUser();
        if (!$user || !$this->permissions->can('finance.fees.manage')) {
            $this->forbidden();
        }
        return $user;
    }

    private function requireApprove(): array
    {
        $user = $this->auth->getCurrentUser();
        if (!$user || !$this->permissions->can('finance.approve')) {
            $this->forbidden();
        }
        return $user;
    }

    private function canManage(): bool
    {
        return $this->permissions->can('finance.manage');
    }

    private function canViewAllFinance(): bool
    {
        return $this->permissions->canAny(['finance.view', 'finance.manage', 'finance.payments.view']);
    }

    private function parentScope(): ?string
    {
        if ($this->canViewAllFinance()) {
            return null;
        }
        $email = trim((string)($_SESSION['user_email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->forbidden();
        }
        return $email;
    }

    private function classTeacherStreamIds(): array
    {
        $user = $this->auth->getCurrentUser();
        if (!$user || strtolower((string)($user['role_name'] ?? '')) !== 'teacher') return [];
        return array_map('intval', array_column(
            $this->db->query(
                'SELECT id FROM streams WHERE form_teacher_id=? AND tenant_id=? AND is_active=1',
                [(int)$user['id'], $this->tenantManager->tenantId()]
            ),
            'id'
        ));
    }

    private function getScopedStudentAccount(int $studentId): ?array
    {
        if ($this->canViewAllFinance()) return $this->finance->getStudentAccount($studentId);
        if ($this->permissions->can('finance.class_view')) {
            $account = $this->finance->getStudentAccount($studentId);
            if (!$account || !in_array((int)$account['student']['stream_id'], $this->classTeacherStreamIds(), true)) return null;
            return $account;
        }
        return $this->finance->getStudentAccount($studentId, $this->parentScope());
    }

    private function optionalId(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            throw new RuntimeException('An invalid grade, stream, category or student was selected.');
        }
        return $id;
    }

    private function isValidDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();
        return $date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d') === $value;
    }

    private function flash(string $type, string $message): void
    {
        $_SESSION['finance_flash'] = ['type' => $type, 'message' => $message];
    }

    private function pullFlash(): ?array
    {
        $flash = $_SESSION['finance_flash'] ?? null;
        unset($_SESSION['finance_flash']);
        return is_array($flash) ? $flash : null;
    }

    private function forbidden(): never
    {
        http_response_code(403);
        echo $this->view('errors/403', ['title' => 'Access Denied']);
        exit;
    }

    private function notFound(): string
    {
        http_response_code(404);
        return $this->view('errors/404', ['title' => 'Not Found']);
    }

    private function escape(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    private function download(string $contents, string $filename, string $contentType, bool $inline = false): never
    {
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . str_replace('"', '', $filename) . '"');
        header('Content-Length: ' . strlen($contents));
        header('Cache-Control: private, no-store, max-age=0');
        header('X-Content-Type-Options: nosniff');
        echo $contents;
        exit;
    }
}
