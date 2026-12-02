<?php
declare(strict_types=1);
namespace E2060\Controllers;

use E2060\Services\AuthService;
use E2060\Core\Database;
use E2060\Services\FinanceService;
use E2060\Services\PayrollService;
use RuntimeException;

class HRController extends Controller
{
    public function __construct(private AuthService $auth, private Database $db, private PayrollService $payrollService, private FinanceService $finance) {}

    public function staff(): string
    {
        $user   = $this->auth->getCurrentUser();
        $search = trim($_GET['search'] ?? '');
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $limit  = 20; $offset = ($page - 1) * $limit;
        $where = ['u.deleted_at IS NULL',"LOWER(TRIM(r.name)) NOT IN ('student','parent')"];
        $params = [];
        if($search!==''){$where[]='(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)';array_push($params,"%$search%","%$search%","%$search%");}
        $whereSql='WHERE '.implode(' AND ',$where);
        $total  = (int)($this->db->queryOne("SELECT COUNT(*) c FROM users u JOIN roles r ON r.id=u.role_id $whereSql", $params)['c'] ?? 0);
        $activeTotal=(int)($this->db->queryOne("SELECT COUNT(*) c FROM users u JOIN roles r ON r.id=u.role_id $whereSql AND u.is_active=1",$params)['c']??0);
        $staff  = $this->db->query(
            "SELECT u.id, u.first_name, u.last_name, u.email, u.is_active, u.created_at,
                    r.name AS role_name
             FROM users u JOIN roles r ON r.id=u.role_id
             $whereSql ORDER BY u.first_name LIMIT $limit OFFSET $offset", $params
        );
        $totalPages = (int)ceil($total / $limit);
        return $this->view('hr/staff', compact('user','staff','search','page','total','activeTotal','totalPages'));
    }

    public function payroll(): string
    {
        $user  = $this->auth->getCurrentUser();
        $month = (string)($_GET['month'] ?? date('Y-m'));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$month)) $month=date('Y-m');
        $data = $this->payrollService->dashboard($month);
        $voteheads = $this->finance->getVoteheads(false);
        $paymentMethods = ['Bank Transfer','M-Pesa','Cheque','Cash','Card','Other'];
        $flash = $_SESSION['payroll_flash'] ?? null;
        unset($_SESSION['payroll_flash']);
        return $this->view('hr/payroll', compact('user','month','data','voteheads','paymentMethods','flash'));
    }

    public function savePayrollProfile(): never
    {
        $user=$this->auth->getCurrentUser();
        try {
            $this->payrollService->saveProfile($_POST,(int)$user['id']);
            $this->payrollFlash('success','Staff salary profile saved.');
        } catch (RuntimeException $error) {
            $this->payrollFlash('error',$error->getMessage());
        }
        $this->redirect('/hr/payroll?month=' . urlencode((string)($_POST['month'] ?? date('Y-m'))));
    }

    public function processPayroll(): never
    {
        $user=$this->auth->getCurrentUser();
        $month=(string)($_POST['month']??'');
        try {
            $this->payrollService->processMonth($month,(int)$user['id']);
            $this->payrollFlash('success','Payroll was calculated and saved as a draft. Review the staff totals before posting it to Finance.');
        } catch (RuntimeException $error) {
            $this->payrollFlash('error',$error->getMessage());
        }
        $this->redirect('/hr/payroll?month=' . urlencode($month));
    }

    public function postPayroll(): never
    {
        $user=$this->auth->getCurrentUser();
        $runId=max(0,(int)$this->input('id',0));
        $month=(string)($_POST['month']??date('Y-m'));
        try {
            $expenseId=$this->payrollService->postToFinance($runId,$_POST,(int)$user['id']);
            $this->payrollFlash('success','Payroll posted to Finance as expense #' . $expenseId . '.');
        } catch (RuntimeException $error) {
            $this->payrollFlash('error',$error->getMessage());
        }
        $this->redirect('/hr/payroll?month=' . urlencode($month));
    }

    public function payslips(): string
    {
        $user=$this->auth->getCurrentUser();
        $run=$this->payrollService->run(max(0,(int)$this->input('id',0)));
        if (!$run) { http_response_code(404); return $this->view('errors/404',['title'=>'Payroll Run Not Found']); }
        return $this->view('hr/payslips',compact('user','run'));
    }

    public function payrollReport(): never
    {
        $this->auth->getCurrentUser();
        $run=$this->payrollService->run(max(0,(int)($_GET['run_id']??0)));
        if (!$run) { http_response_code(404); exit('Payroll run not found.'); }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="payroll-' . preg_replace('/[^0-9-]/','',$run['period_month']) . '.csv"');
        $output=fopen('php://output','wb');
        if($output===false)throw new RuntimeException('Unable to create payroll report.');
        fwrite($output,"\xEF\xBB\xBF");
        fputcsv($output,['Payroll period','Staff member','Role','Basic salary (KES)','Allowances (KES)','Gross pay (KES)','Deductions (KES)','Net pay (KES)']);
        foreach($run['items'] as $item)fputcsv($output,array_map([$this,'safeCsvCell'],[$run['period_month'],$item['staff_name_snapshot'],$item['role_snapshot'],$item['basic_salary'],$item['allowances'],$item['gross_pay'],$item['deductions'],$item['net_pay']]));
        fputcsv($output,['TOTAL','','','','',$run['gross_total'],$run['deductions_total'],$run['net_total']]);
        fclose($output);
        exit;
    }

    private function payrollFlash(string $type,string $message): void
    {
        $_SESSION['payroll_flash']=['type'=>$type,'message'=>$message];
    }

    public function leave(): string
    {
        $user   = $this->auth->getCurrentUser();
        $this->requireLeaveManager($user);

        $status = (string)($_GET['status'] ?? 'all');
        if (!in_array($status, ['all', 'pending', 'approved', 'rejected'], true)) {
            $status = 'all';
        }
        $month = (string)($_GET['month'] ?? date('Y-m'));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = date('Y-m');
        }
        $viewMode = ($_GET['view'] ?? '') === 'calendar' ? 'calendar' : 'list';
        $staff = $this->db->query(
            "SELECT u.id, u.first_name, u.last_name, r.name AS role_name
             FROM users u JOIN roles r ON r.id = u.role_id
             WHERE u.is_active = 1 AND u.deleted_at IS NULL
               AND LOWER(TRIM(r.name)) NOT IN ('student', 'parent')
             ORDER BY u.first_name, u.last_name"
        );
        $requests = $this->leaveRequests($status);
        $calendarRequests = $this->leaveRequests('all');
        $stats = $this->db->queryOne(
            "SELECT
                SUM(status = 'pending') AS pending_count,
                SUM(status = 'approved') AS approved_count,
                COUNT(DISTINCT CASE
                    WHEN status = 'approved' AND start_date <= CURRENT_DATE AND end_date >= CURRENT_DATE
                    THEN staff_user_id
                END) AS on_leave_today,
                COALESCE(SUM(days_count), 0) AS requested_days
             FROM hr_leave_requests"
        ) ?? [];
        $flash = $_SESSION['leave_flash'] ?? null;
        unset($_SESSION['leave_flash']);
        return $this->view('hr/leave', compact('user', 'status', 'month', 'viewMode', 'staff', 'requests', 'calendarRequests', 'stats', 'flash'));
    }

    public function createLeaveRequest(): never
    {
        $user = $this->auth->getCurrentUser();
        $this->requireLeaveManager($user);
        $staffId = filter_var($_POST['staff_user_id'] ?? null, FILTER_VALIDATE_INT);
        $type = trim((string)($_POST['leave_type'] ?? ''));
        $startDate = trim((string)($_POST['start_date'] ?? ''));
        $endDate = trim((string)($_POST['end_date'] ?? ''));
        $reason = trim((string)($_POST['reason'] ?? ''));
        $allowedTypes = ['Annual', 'Sick', 'Maternity/Paternity', 'Compassionate', 'Unpaid', 'Other'];

        if (!$staffId || !in_array($type, $allowedTypes, true)
            || !$this->isValidLeaveDate($startDate) || !$this->isValidLeaveDate($endDate)
            || $endDate < $startDate || $reason === '' || mb_strlen($reason) > 2000) {
            $this->leaveFlash('error', 'Enter a staff member, valid leave type and date range, and a reason of up to 2,000 characters.');
            $this->redirect('/hr/leave');
        }

        $staffMember = $this->db->queryOne(
            "SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id
             WHERE u.id = ? AND u.is_active = 1 AND u.deleted_at IS NULL
               AND LOWER(TRIM(r.name)) NOT IN ('student', 'parent')",
            [$staffId]
        );
        if (!$staffMember) {
            $this->leaveFlash('error', 'Choose an active staff member.');
            $this->redirect('/hr/leave');
        }

        $days = (int)(new \DateTimeImmutable($startDate))->diff(new \DateTimeImmutable($endDate))->days + 1;
        if ($days > 366) {
            $this->leaveFlash('error', 'A single leave request cannot exceed 366 calendar days.');
            $this->redirect('/hr/leave');
        }

        $this->db->execute(
            "INSERT INTO hr_leave_requests
                (staff_user_id, leave_type, start_date, end_date, days_count, reason, status, created_by)
             VALUES (?, ?, ?, ?, ?, ?, 'pending', ?)",
            [$staffId, $type, $startDate, $endDate, $days, $reason, (int)$user['id']]
        );
        $this->leaveFlash('success', 'Leave request created.');
        $this->redirect('/hr/leave');
    }

    public function decideLeaveRequest(): never
    {
        $user = $this->auth->getCurrentUser();
        $this->requireLeaveManager($user);
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $decision = (string)($_POST['decision'] ?? '');
        if (!$id || !in_array($decision, ['approved', 'rejected'], true)) {
            $this->leaveFlash('error', 'Choose a valid leave request and decision.');
            $this->redirect('/hr/leave');
        }

        $updated = $this->db->execute(
            "UPDATE hr_leave_requests
             SET status = ?, reviewed_by = ?, reviewed_at = CURRENT_TIMESTAMP
             WHERE id = ? AND status = 'pending'",
            [$decision, (int)$user['id'], $id]
        );
        $this->leaveFlash(
            $updated ? 'success' : 'error',
            $updated ? 'Leave request ' . $decision . '.' : 'That request is no longer pending.'
        );
        $this->redirect('/hr/leave');
    }

    public function leaveReport(): never
    {
        $user = $this->auth->getCurrentUser();
        $this->requireLeaveManager($user);
        $requests = $this->leaveRequests('all');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="leave-requests-' . date('Y-m-d') . '.csv"');
        $output = fopen('php://output', 'wb');
        if ($output === false) {
            throw new \RuntimeException('Unable to create the leave report.');
        }
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['Staff member', 'Role', 'Leave type', 'From date', 'To date', 'Days', 'Status', 'Reason', 'Reviewed by']);
        foreach ($requests as $request) {
            fputcsv($output, array_map([$this, 'safeCsvCell'], [
                $request['staff_name'], $request['role_name'], $request['leave_type'],
                $request['start_date'], $request['end_date'], $request['days_count'],
                $request['status'], $request['reason'], $request['reviewer_name'] ?? '',
            ]));
        }
        fclose($output);
        exit;
    }

    private function leaveRequests(string $status): array
    {
        $where = $status === 'all' ? '' : 'WHERE lr.status = ?';
        $params = $status === 'all' ? [] : [$status];
        return $this->db->query(
            "SELECT lr.*, CONCAT(u.first_name, ' ', u.last_name) AS staff_name,
                    r.name AS role_name,
                    CONCAT(reviewer.first_name, ' ', reviewer.last_name) AS reviewer_name
             FROM hr_leave_requests lr
             JOIN users u ON u.id = lr.staff_user_id
             JOIN roles r ON r.id = u.role_id
             LEFT JOIN users reviewer ON reviewer.id = lr.reviewed_by
             $where
             ORDER BY (lr.status = 'pending') DESC, lr.start_date DESC, lr.id DESC",
            $params
        );
    }

    private function requireLeaveManager(?array $user): void
    {
        $role = strtolower(trim((string)($user['role_name'] ?? '')));
        if (!$user || !in_array($role, ['admin', 'superadmin', 'super admin'], true)) {
            http_response_code(403);
            exit('Access denied');
        }
    }

    private function isValidLeaveDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function leaveFlash(string $type, string $message): void
    {
        $_SESSION['leave_flash'] = ['type' => $type, 'message' => $message];
    }

    private function safeCsvCell(mixed $value): string|int
    {
        $cell = (string)$value;
        return preg_match('/^[\s]*[=+\-@]/', $cell) ? "'" . $cell : $cell;
    }
}
