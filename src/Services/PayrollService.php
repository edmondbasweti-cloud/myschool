<?php
declare(strict_types=1);

namespace E2060\Services;

use E2060\Core\Database;
use E2060\Core\TenantManager;
use RuntimeException;
use Throwable;

class PayrollService
{
    public function __construct(private Database $db, private FinanceService $finance, private TenantManager $tenantManager) {}

    public function dashboard(string $month): array
    {
        $staff = $this->db->query(
            "SELECT u.id,u.first_name,u.last_name,u.email,r.name AS role_name,
                    pp.id AS profile_id,pp.basic_salary,pp.monthly_allowances,pp.monthly_deductions,
                    pp.effective_from,pp.notes,pp.updated_at AS profile_updated_at
             FROM users u JOIN roles r ON r.id=u.role_id
             LEFT JOIN payroll_staff_profiles pp ON pp.staff_user_id=u.id AND pp.tenant_id=u.tenant_id
             WHERE u.is_active=1 AND u.deleted_at IS NULL AND u.include_in_payroll=1
               AND u.tenant_id=?
               AND LOWER(TRIM(r.name)) NOT IN ('student','parent')
             ORDER BY (pp.id IS NULL),u.first_name,u.last_name",
            [$this->tenantManager->tenantId()]
        );
        $run = $this->db->queryOne(
            "SELECT pr.*,e.id AS finance_expense_id,e.amount AS finance_expense_amount,
                    e.status AS finance_expense_status,e.reference_number,e.payment_method,e.expense_date
             FROM payroll_runs pr LEFT JOIN expenses e ON e.payroll_run_id=pr.id AND e.tenant_id=pr.tenant_id
             WHERE pr.period_month=? AND pr.tenant_id=?", [$month, $this->tenantManager->tenantId()]
        );
        $items = $run ? $this->db->query(
            'SELECT * FROM payroll_run_items WHERE payroll_run_id=? AND tenant_id=? ORDER BY staff_name_snapshot',
            [(int)$run['id'], $this->tenantManager->tenantId()]
        ) : [];
        return ['staff'=>$staff,'run'=>$run,'items'=>$items];
    }

    public function run(int $runId): ?array
    {
        $run = $this->db->queryOne(
            "SELECT pr.*,e.id AS finance_expense_id,e.amount AS finance_expense_amount,
                    e.status AS finance_expense_status,e.reference_number,e.payment_method,e.expense_date
             FROM payroll_runs pr LEFT JOIN expenses e ON e.payroll_run_id=pr.id AND e.tenant_id=pr.tenant_id
             WHERE pr.id=? AND pr.tenant_id=?", [$runId, $this->tenantManager->tenantId()]
        );
        if (!$run) return null;
        $run['items'] = $this->db->query(
            'SELECT * FROM payroll_run_items WHERE payroll_run_id=? AND tenant_id=? ORDER BY staff_name_snapshot',
            [$runId, $this->tenantManager->tenantId()]
        );
        return $run;
    }

    public function saveProfile(array $data, int $actorId): void
    {
        $staffId = filter_var($data['staff_user_id'] ?? null, FILTER_VALIDATE_INT);
        $basic = $this->cents($data['basic_salary'] ?? null);
        $allowances = $this->cents($data['monthly_allowances'] ?? '0');
        $deductions = $this->cents($data['monthly_deductions'] ?? '0');
        $effectiveFrom = trim((string)($data['effective_from'] ?? ''));
        $notes = trim((string)($data['notes'] ?? ''));
        if (!$staffId || $basic === null || $basic <= 0 || $allowances === null || $deductions === null
            || $allowances + $basic < $deductions || !$this->validDate($effectiveFrom) || mb_strlen($notes) > 1000) {
            throw new RuntimeException('Enter a valid staff member, positive basic salary, valid allowances and deductions, effective date, and notes up to 1,000 characters.');
        }
        $staff = $this->db->queryOne(
            "SELECT u.id FROM users u JOIN roles r ON r.id=u.role_id
             WHERE u.id=? AND u.is_active=1 AND u.deleted_at IS NULL AND u.include_in_payroll=1
               AND u.tenant_id=?
               AND LOWER(TRIM(r.name)) NOT IN ('student','parent')",
            [(int)$staffId, $this->tenantManager->tenantId()]
        );
        if (!$staff) throw new RuntimeException('Choose an active staff account included in payroll.');
        $this->db->execute(
            "INSERT INTO payroll_staff_profiles
                (tenant_id,staff_user_id,basic_salary,monthly_allowances,monthly_deductions,effective_from,notes,updated_by)
             VALUES (?,?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE tenant_id=VALUES(tenant_id),basic_salary=VALUES(basic_salary),monthly_allowances=VALUES(monthly_allowances),
                monthly_deductions=VALUES(monthly_deductions),effective_from=VALUES(effective_from),notes=VALUES(notes),updated_by=VALUES(updated_by)",
            [$this->tenantManager->tenantId(),(int)$staffId,$this->decimal($basic),$this->decimal($allowances),$this->decimal($deductions),$effectiveFrom,$notes !== '' ? $notes : null,$actorId]
        );
    }

    public function processMonth(string $month, int $actorId): int
    {
        if (!$this->validMonth($month)) throw new RuntimeException('Select a valid payroll month.');
        return $this->transaction(function () use ($month,$actorId): int {
            $tenantId = $this->tenantManager->tenantId();
            $existingRun=$this->db->queryOne('SELECT id,status FROM payroll_runs WHERE period_month=? AND tenant_id=? FOR UPDATE',[$month,$tenantId]);
            if($existingRun&&$existingRun['status']!=='Draft')throw new RuntimeException('This payroll run has already been posted to Finance and cannot be recalculated.');
            $monthEnd = (new \DateTimeImmutable($month . '-01'))->modify('last day of this month')->format('Y-m-d');
            $staff = $this->db->query(
                "SELECT u.id,u.first_name,u.last_name,r.name AS role_name,
                        pp.basic_salary,pp.monthly_allowances,pp.monthly_deductions,pp.effective_from,pp.notes
                 FROM users u JOIN roles r ON r.id=u.role_id
                 JOIN payroll_staff_profiles pp ON pp.staff_user_id=u.id AND pp.tenant_id=u.tenant_id
                 WHERE u.is_active=1 AND u.deleted_at IS NULL AND u.include_in_payroll=1 AND pp.effective_from<=?
                   AND u.tenant_id=?
                   AND LOWER(TRIM(r.name)) NOT IN ('student','parent')
                 ORDER BY u.first_name,u.last_name FOR UPDATE", [$monthEnd,$tenantId]
            );
            if (!$staff) throw new RuntimeException('Configure at least one active staff salary profile effective for this month before processing payroll.');

            $prepared = [];
            $grossTotal = $deductionTotal = $netTotal = 0;
            foreach ($staff as $member) {
                $basic = $this->cents($member['basic_salary']);
                $allowances = $this->cents($member['monthly_allowances']);
                $deductions = $this->cents($member['monthly_deductions']);
                if ($basic === null || $allowances === null || $deductions === null || $basic + $allowances < $deductions) {
                    throw new RuntimeException('A salary profile has invalid amounts. Review staff salary settings and try again.');
                }
                $gross = $basic + $allowances;
                $net = $gross - $deductions;
                if ($net <= 0) throw new RuntimeException('Every included staff member must have positive net pay.');
                $prepared[] = [$member,$basic,$allowances,$deductions,$gross,$net];
                $grossTotal += $gross;
                $deductionTotal += $deductions;
                $netTotal += $net;
            }
            if($existingRun){
                $runId=(int)$existingRun['id'];
                $this->db->execute('DELETE FROM payroll_run_items WHERE payroll_run_id=? AND tenant_id=?',[$runId,$tenantId]);
                $this->db->execute(
                    "UPDATE payroll_runs SET staff_count=?,gross_total=?,deductions_total=?,net_total=? WHERE id=? AND tenant_id=? AND status='Draft'",
                    [count($prepared),$this->decimal($grossTotal),$this->decimal($deductionTotal),$this->decimal($netTotal),$runId,$tenantId]
                );
            }else{
                $this->db->execute(
                    "INSERT INTO payroll_runs (tenant_id,period_month,status,staff_count,gross_total,deductions_total,net_total,created_by)
                     VALUES (?,?,'Draft',?,?,?,?,?)",
                    [$tenantId,$month,count($prepared),$this->decimal($grossTotal),$this->decimal($deductionTotal),$this->decimal($netTotal),$actorId]
                );
                $runId = (int)$this->db->lastInsertId();
            }
            foreach ($prepared as [$member,$basic,$allowances,$deductions,$gross,$net]) {
                $this->db->execute(
                    'INSERT INTO payroll_run_items
                        (tenant_id,payroll_run_id,staff_user_id,staff_name_snapshot,role_snapshot,basic_salary,allowances,gross_pay,deductions,net_pay,effective_from,notes_snapshot)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                    [$tenantId,$runId,(int)$member['id'],trim($member['first_name'].' '.$member['last_name']),$member['role_name'],
                     $this->decimal($basic),$this->decimal($allowances),$this->decimal($gross),$this->decimal($deductions),
                     $this->decimal($net),$member['effective_from'],$member['notes']]
                );
            }
            return $runId;
        });
    }

    public function postToFinance(int $runId, array $data, int $actorId): int
    {
        $voteheadId = filter_var($data['votehead_id'] ?? null, FILTER_VALIDATE_INT);
        $paymentMethod = (string)($data['payment_method'] ?? '');
        $expenseDate = trim((string)($data['expense_date'] ?? ''));
        if (!$voteheadId || !in_array($paymentMethod,['Cash','M-Pesa','Bank Transfer','Cheque','Card','Other'],true)
            || !$this->validDate($expenseDate)) {
            throw new RuntimeException('Choose an active salary votehead, valid payment method, and expense date.');
        }
        return $this->transaction(function () use ($runId,$voteheadId,$paymentMethod,$expenseDate,$actorId): int {
            $tenantId = $this->tenantManager->tenantId();
            $run = $this->db->queryOne('SELECT * FROM payroll_runs WHERE id=? AND tenant_id=? FOR UPDATE',[$runId,$tenantId]);
            if (!$run) throw new RuntimeException('Payroll run not found.');
            if ($run['status'] !== 'Draft') throw new RuntimeException('Only a draft payroll run can be posted to Finance.');
            $items = $this->db->query('SELECT COUNT(*) AS item_count FROM payroll_run_items WHERE payroll_run_id=? AND tenant_id=?',[$runId,$tenantId]);
            if ((int)($items[0]['item_count'] ?? 0) !== (int)$run['staff_count']) throw new RuntimeException('Payroll run details are incomplete; Finance posting was stopped.');
            $amount = (string)$run['net_total'];
            $expenseId = $this->finance->recordExpense([
                'title'=>'Staff payroll - ' . $run['period_month'],
                'category'=>'Salaries',
                'amount'=>number_format($amount,2,'.',''),
                'expense_date'=>$expenseDate,
                'description'=>'Net payroll paid for ' . $run['period_month'] . '. Gross: KES ' . number_format((float)$run['gross_total'],2) . '; deductions: KES ' . number_format((float)$run['deductions_total'],2) . '; staff: ' . (int)$run['staff_count'] . '.',
                'votehead_id'=>$voteheadId,
                'vendor'=>'Staff Payroll',
                'reference_number'=>'PAY-' . str_replace('-','',$run['period_month']),
                'payment_method'=>$paymentMethod,
            ],$actorId,$runId);
            $this->db->execute("UPDATE payroll_runs SET status='Posted',posted_by=?,posted_at=NOW() WHERE id=? AND tenant_id=?",[$actorId,$runId,$tenantId]);
            return $expenseId;
        });
    }

    private function transaction(callable $callback): mixed
    {
        $pdo=$this->db->getConnection();
        $owns=!$pdo->inTransaction();
        if($owns)$pdo->beginTransaction();
        try{$result=$callback();if($owns)$pdo->commit();return $result;}
        catch(Throwable $error){if($owns&&$pdo->inTransaction())$pdo->rollBack();throw $error;}
    }

    private function validMonth(string $month): bool
    {
        return (bool)preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$month);
    }

    private function validDate(string $date): bool
    {
        $parsed=\DateTimeImmutable::createFromFormat('!Y-m-d',$date);
        return $parsed!==false&&$parsed->format('Y-m-d')===$date;
    }

    private function cents(mixed $value): ?int
    {
        if(!is_scalar($value))return null;
        $text=trim((string)$value);
        if(!preg_match('/^(\d{1,10})(?:\.(\d{1,2}))?$/',$text,$match))return null;
        return ((int)$match[1]*100)+(int)str_pad($match[2]??'',2,'0');
    }

    private function decimal(int $cents): string
    {
        return intdiv($cents,100).'.'.str_pad((string)($cents%100),2,'0',STR_PAD_LEFT);
    }
}
