<?php

declare(strict_types=1);

namespace E2060\Services;

use DateTimeImmutable;
use E2060\Core\Database;
use E2060\Core\TenantManager;
use RuntimeException;
use Throwable;

class FinanceService
{
    public function __construct(private Database $db, private TenantManager $tenantManager)
    {
    }

    public function createFeeStructure(array $data, int $userId): array
    {
        return $this->transaction(function () use ($data, $userId): array {
            $tenantId = $this->tenantManager->tenantId();
            $this->db->execute(
                'INSERT INTO fee_structures (tenant_id, name, grade_id, amount, term, academic_year, fee_type, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 1)',
                [$tenantId, $data['name'], $data['grade_id'], $this->decimal($this->amountCents($data['amount'])), $data['term'], $data['academic_year'], $data['fee_type']]
            );
            $feeId = (int)$this->db->lastInsertId();

            if ($data['stream_id'] !== null || $data['category_id'] !== null || $data['due_date'] !== null) {
                $this->db->execute(
                    'INSERT INTO finance_fee_structure_targets (fee_structure_id, stream_id, category_id, due_date)
                     VALUES (?, ?, ?, ?)',
                    [$feeId, $data['stream_id'], $data['category_id'], $data['due_date']]
                );
            }

            $this->audit($userId, 'FeeStructure', $feeId, 'Created', null, $data);
            $students = $this->db->query(
                "SELECT s.id
                 FROM students s
                 LEFT JOIN finance_student_category_assignments a ON a.student_id=s.id
                 LEFT JOIN finance_fee_structure_targets t ON t.fee_structure_id=?
                 WHERE s.tenant_id=? AND s.status='Active' AND s.is_active=1 AND s.deleted_at IS NULL
                   AND (? IS NULL OR s.grade_id=?)
                   AND (t.stream_id IS NULL OR t.stream_id=s.stream_id)
                   AND (t.category_id IS NULL OR t.category_id=a.category_id)
                 ORDER BY s.id",
                [$feeId, $tenantId, $data['grade_id'], $data['grade_id']]
            );

            $invoiceIds = [];
            foreach ($students as $student) {
                $invoiceId = $this->billStudent((int)$student['id'], [$feeId], $userId);
                if ($invoiceId !== null) {
                    $invoiceIds[] = $invoiceId;
                }
            }

            return ['id' => $feeId, 'invoice_ids' => array_values(array_unique($invoiceIds))];
        });
    }

    public function billTransportCharge(
        int $studentId,
        float $amount,
        string $description,
        string $academicYear,
        int $term,
        int $userId
    ): array {
        $amountCents = $this->amountCents($amount);
        $description = trim($description);
        $academicYear = trim($academicYear);
        if ($amountCents <= 0 || $description === '' || mb_strlen($description) > 255
            || !preg_match('/^\d{4}\/\d{4}$/', $academicYear) || $term < 1 || $term > 3) {
            throw new RuntimeException('Enter a valid transport fee, academic year, and term.');
        }

        return $this->transaction(function () use ($studentId, $amountCents, $description, $academicYear, $term, $userId): array {
            $tenantId = $this->tenantManager->tenantId();
            $student = $this->db->queryOne(
                "SELECT id FROM students
                 WHERE id=? AND tenant_id=? AND status='Active' AND is_active=1 AND deleted_at IS NULL
                 FOR UPDATE",
                [$studentId, $tenantId]
            );
            if (!$student) {
                throw new RuntimeException('Transport fees can only be billed to an active student.');
            }

            $invoice = $this->db->queryOne(
                "SELECT id FROM invoices
                 WHERE student_id=? AND tenant_id=? AND academic_year=? AND term=?
                   AND status IN ('Unpaid','Partial','Partially Paid','Overdue')
                 ORDER BY created_at DESC, id DESC LIMIT 1 FOR UPDATE",
                [$studentId, $tenantId, $academicYear, $term]
            );
            if (!$invoice) {
                $this->db->execute(
                    "INSERT INTO invoices
                        (tenant_id, invoice_number, student_id, academic_year, term, total_amount, paid_amount, status, created_by)
                     VALUES (?, ?, ?, ?, ?, 0, 0, 'Unpaid', ?)",
                    [$tenantId, $this->newInvoiceNumber(), $studentId, $academicYear, $term, $userId]
                );
                $invoiceId = (int)$this->db->lastInsertId();
                $this->audit($userId, 'Invoice', $invoiceId, 'Created', null, [
                    'student_id' => $studentId,
                    'academic_year' => $academicYear,
                    'term' => $term,
                    'source' => 'Transport',
                ]);
            } else {
                $invoiceId = (int)$invoice['id'];
            }

            $amountValue = $this->decimal($amountCents);
            $this->db->execute(
                'INSERT INTO invoice_items (tenant_id, invoice_id, description, amount) VALUES (?, ?, ?, ?)',
                [$tenantId, $invoiceId, $description, $amountValue]
            );
            $itemId = (int)$this->db->lastInsertId();
            $this->postJournal('InvoiceItem', $itemId, 'Original', date('Y-m-d'), $description, $userId, [
                ['code' => '1100', 'debit' => $amountValue, 'credit' => '0.00'],
                ['code' => '4000', 'debit' => '0.00', 'credit' => $amountValue],
            ]);
            $this->db->execute(
                'UPDATE invoices SET total_amount=total_amount+? WHERE id=? AND tenant_id=?',
                [$amountValue, $invoiceId, $tenantId]
            );
            $this->audit($userId, 'InvoiceItem', $itemId, 'Billed', null, [
                'invoice_id' => $invoiceId,
                'description' => $description,
                'amount' => $amountValue,
                'source' => 'Transport',
            ]);
            $this->applyAvailableCredit($studentId, $userId);
            $this->refreshInvoiceStatus($invoiceId);

            return ['invoice_id' => $invoiceId, 'invoice_item_id' => $itemId];
        });
    }

    public function createCategory(string $name, string $description, int $userId): int
    {
        $name = trim($name);
        $description = trim($description);
        if ($name === '' || mb_strlen($name) > 80 || mb_strlen($description) > 255) {
            throw new RuntimeException('Enter a category name of up to 80 characters and a description of up to 255 characters.');
        }
        if ($this->db->queryOne('SELECT id FROM finance_student_categories WHERE LOWER(name)=LOWER(?)', [$name])) {
            throw new RuntimeException('A student fee category with that name already exists.');
        }

        return $this->transaction(function () use ($name, $description, $userId): int {
            $this->db->execute(
                'INSERT INTO finance_student_categories (name, description) VALUES (?, ?)',
                [$name, $description === '' ? null : $description]
            );
            $id = (int)$this->db->lastInsertId();
            $this->audit($userId, 'StudentCategory', $id, 'Created', null, ['name' => $name, 'description' => $description]);
            return $id;
        });
    }

    public function assignStudentCategory(int $studentId, int $categoryId, int $userId): void
    {
        $tenantId = $this->tenantManager->tenantId();
        $student = $this->db->queryOne(
            'SELECT id FROM students WHERE id=? AND tenant_id=? AND deleted_at IS NULL',
            [$studentId, $tenantId]
        );
        $category = $this->db->queryOne(
            'SELECT id, name FROM finance_student_categories WHERE id=? AND is_active=1',
            [$categoryId]
        );
        if (!$student || !$category) {
            throw new RuntimeException('Select an active student and fee category.');
        }

        $this->transaction(function () use ($studentId, $categoryId, $userId, $category): void {
            $before = $this->db->queryOne(
                'SELECT a.category_id, c.name FROM finance_student_category_assignments a
                 JOIN finance_student_categories c ON c.id=a.category_id WHERE a.student_id=?',
                [$studentId]
            );
            $this->db->execute(
                'INSERT INTO finance_student_category_assignments (student_id, category_id, assigned_by)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE category_id=VALUES(category_id), assigned_by=VALUES(assigned_by), assigned_at=CURRENT_TIMESTAMP',
                [$studentId, $categoryId, $userId]
            );
            $this->audit(
                $userId,
                'StudentCategoryAssignment',
                $studentId,
                'Updated',
                $before,
                ['category_id' => $categoryId, 'name' => $category['name']]
            );
        });
    }

    public function getVoteheads(bool $includeInactive = true): array
    {
        return $this->db->query(
            'SELECT id, name, description, is_active, created_at
             FROM finance_voteheads ' . ($includeInactive ? '' : 'WHERE is_active=1 ') . 'ORDER BY name'
        );
    }

    public function createVotehead(string $name, string $description, int $userId): int
    {
        $name = trim($name);
        $description = trim($description);
        if ($name === '' || mb_strlen($name) > 100 || mb_strlen($description) > 255) {
            throw new RuntimeException('Enter a votehead name of up to 100 characters and an optional description of up to 255 characters.');
        }
        if ($this->db->queryOne('SELECT id FROM finance_voteheads WHERE LOWER(name)=LOWER(?)', [$name])) {
            throw new RuntimeException('A votehead with that name already exists.');
        }

        return $this->transaction(function () use ($name, $description, $userId): int {
            $this->db->execute(
                'INSERT INTO finance_voteheads (name, description, created_by) VALUES (?, ?, ?)',
                [$name, $description === '' ? null : $description, $userId]
            );
            $id = (int)$this->db->lastInsertId();
            $this->audit($userId, 'Votehead', $id, 'Created', null, ['name' => $name, 'description' => $description]);
            return $id;
        });
    }

    public function setVoteheadActive(int $voteheadId, bool $isActive, int $userId): void
    {
        $this->transaction(function () use ($voteheadId, $isActive, $userId): void {
            $votehead = $this->db->queryOne(
                'SELECT id, name, description, is_active FROM finance_voteheads WHERE id=? FOR UPDATE',
                [$voteheadId]
            );
            if (!$votehead) {
                throw new RuntimeException('The selected votehead was not found.');
            }
            if ((bool)$votehead['is_active'] === $isActive) {
                return;
            }
            $this->db->execute('UPDATE finance_voteheads SET is_active=? WHERE id=?', [$isActive ? 1 : 0, $voteheadId]);
            $this->audit(
                $userId,
                'Votehead',
                $voteheadId,
                $isActive ? 'Activated' : 'Deactivated',
                ['name' => $votehead['name'], 'is_active' => (bool)$votehead['is_active']],
                ['name' => $votehead['name'], 'is_active' => $isActive]
            );
        });
    }

    public function getBudgets(int $calendarYear): array
    {
        return $this->db->query(
            "SELECT v.id AS votehead_id, v.name AS votehead_name, v.is_active,
                    b.id AS budget_id, b.amount AS budget_amount,
                    COALESCE(SUM(e.amount),0) AS actual_amount
             FROM finance_voteheads v
             LEFT JOIN finance_budgets b ON b.votehead_id=v.id AND b.calendar_year=?
             LEFT JOIN expenses e ON e.votehead_id=v.id AND YEAR(e.expense_date)=?
                    AND e.status='Posted'
             WHERE v.is_active=1 OR b.id IS NOT NULL
             GROUP BY v.id, v.name, v.is_active, b.id, b.amount
             ORDER BY v.name",
            [$calendarYear, $calendarYear]
        );
    }

    public function saveBudget(int $voteheadId, int $calendarYear, string $amount, int $userId): void
    {
        $amountCents = $this->amountCents($amount);
        if ($amountCents <= 0 || $calendarYear < 2000 || $calendarYear > 2100) {
            throw new RuntimeException('Enter a positive budget amount and a calendar year between 2000 and 2100.');
        }

        $this->transaction(function () use ($voteheadId, $calendarYear, $amountCents, $userId): void {
            $votehead = $this->db->queryOne(
                'SELECT id, name FROM finance_voteheads WHERE id=? AND is_active=1 FOR UPDATE',
                [$voteheadId]
            );
            if (!$votehead) {
                throw new RuntimeException('Select an active votehead before setting a budget.');
            }
            $before = $this->db->queryOne(
                'SELECT amount FROM finance_budgets WHERE votehead_id=? AND calendar_year=? FOR UPDATE',
                [$voteheadId, $calendarYear]
            );
            $budgetAmount = $this->decimal($amountCents);
            $this->db->execute(
                'INSERT INTO finance_budgets (votehead_id, calendar_year, amount, created_by, updated_by)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE amount=VALUES(amount), updated_by=VALUES(updated_by)',
                [$voteheadId, $calendarYear, $budgetAmount, $userId, $userId]
            );
            $this->audit(
                $userId,
                'Budget',
                $voteheadId,
                $before ? 'Updated' : 'Created',
                $before,
                ['votehead' => $votehead['name'], 'calendar_year' => $calendarYear, 'amount' => $budgetAmount]
            );
        });
    }

    public function getExpenses(int $calendarYear): array
    {
        return $this->db->query(
            "SELECT e.id, e.title, e.category, e.amount, e.expense_date, e.vendor,e.payroll_run_id,
                    pr.period_month AS payroll_period,
                    e.reference_number, e.payment_method, e.description, e.status,
                    e.reversal_reason, v.name AS votehead_name,
                    CONCAT_WS(' ', u.first_name, u.last_name) AS created_by_name
             FROM expenses e
             LEFT JOIN payroll_runs pr ON pr.id=e.payroll_run_id
             LEFT JOIN finance_voteheads v ON v.id=e.votehead_id
             LEFT JOIN users u ON u.id=e.created_by
             WHERE YEAR(e.expense_date)=?
             ORDER BY e.expense_date DESC, e.id DESC LIMIT 500",
            [$calendarYear]
        );
    }

    public function recordExpense(array $data, int $userId, ?int $payrollRunId = null): int
    {
        $title = trim((string)($data['title'] ?? ''));
        $category = (string)($data['category'] ?? '');
        $vendor = trim((string)($data['vendor'] ?? ''));
        $reference = strtoupper(trim((string)($data['reference_number'] ?? '')));
        $paymentMethod = (string)($data['payment_method'] ?? '');
        $description = trim((string)($data['description'] ?? ''));
        $amountCents = $this->amountCents($data['amount'] ?? '');
        $expenseDate = $this->validDate((string)($data['expense_date'] ?? ''));
        $voteheadId = filter_var($data['votehead_id'] ?? null, FILTER_VALIDATE_INT);
        $categories = ['Salaries', 'Utilities', 'Supplies', 'Maintenance', 'Transport', 'Events', 'Other'];
        $methods = ['Cash', 'M-Pesa', 'Bank Transfer', 'Cheque', 'Card', 'Other'];
        if ($title === '' || mb_strlen($title) > 255 || !in_array($category, $categories, true)
            || ($payrollRunId !== null && ($payrollRunId < 1 || $category !== 'Salaries'))
            || $amountCents <= 0 || $voteheadId === false || $voteheadId <= 0
            || mb_strlen($vendor) > 150 || mb_strlen($reference) > 100 || mb_strlen($description) > 5000
            || !in_array($paymentMethod, $methods, true)) {
            throw new RuntimeException('Enter a valid expense title, category, votehead, amount, date and payment method.');
        }

        return $this->transaction(function () use (
            $title,
            $category,
            $vendor,
            $reference,
            $paymentMethod,
            $description,
            $amountCents,
            $expenseDate,
            $voteheadId,
            $userId,
            $payrollRunId
        ): int {
            $votehead = $this->db->queryOne(
                'SELECT id, name FROM finance_voteheads WHERE id=? AND is_active=1 FOR UPDATE',
                [$voteheadId]
            );
            if (!$votehead) {
                throw new RuntimeException('Select an active votehead for the expense.');
            }
            if ($reference !== '' && $this->db->queryOne(
                'SELECT id FROM expenses WHERE reference_number=? AND tenant_id=?',
                [$reference, $this->tenantManager->tenantId()]
            )) {
                throw new RuntimeException('That expense reference has already been recorded.');
            }
            $this->db->execute(
                "INSERT INTO expenses
                    (tenant_id, title, category, amount, expense_date, description, votehead_id, vendor,
                     reference_number, payment_method, status, created_by, payroll_run_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Posted', ?, ?)",
                [
                    $this->tenantManager->tenantId(),
                    $title,
                    $category,
                    $this->decimal($amountCents),
                    $expenseDate,
                    $description === '' ? null : $description,
                    $voteheadId,
                    $vendor === '' ? null : $vendor,
                    $reference === '' ? null : $reference,
                    $paymentMethod,
                    $userId,
                    $payrollRunId,
                ]
            );
            $expenseId = (int)$this->db->lastInsertId();
            $this->audit($userId, 'Expense', $expenseId, 'Posted', null, [
                'title' => $title,
                'votehead_id' => $voteheadId,
                'votehead' => $votehead['name'],
                'category' => $category,
                'amount' => $this->decimal($amountCents),
                'expense_date' => $expenseDate,
                'payment_method' => $paymentMethod,
                'reference_number' => $reference,
            ]);
            $this->postJournal('Expense', $expenseId, 'Original', $expenseDate, 'Expense: ' . $title, $userId, [
                ['code' => '5000', 'debit' => $this->decimal($amountCents), 'credit' => '0.00'],
                ['code' => '1000', 'debit' => '0.00', 'credit' => $this->decimal($amountCents)],
            ]);
            return $expenseId;
        });
    }

    public function reverseExpense(int $expenseId, string $reason, int $userId): void
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 500) {
            throw new RuntimeException('Enter a reversal reason of up to 500 characters.');
        }
        $this->transaction(function () use ($expenseId, $reason, $userId): void {
            $expense = $this->db->queryOne(
                'SELECT id, title, amount, status FROM expenses WHERE id=? AND tenant_id=? FOR UPDATE',
                [$expenseId, $this->tenantManager->tenantId()]
            );
            if (!$expense || $expense['status'] !== 'Posted') {
                throw new RuntimeException('Only a posted expense can be reversed.');
            }
            $this->db->execute(
                "UPDATE expenses SET status='Reversed', reversed_by=?, reversed_at=NOW(), reversal_reason=? WHERE id=? AND tenant_id=?",
                [$userId, $reason, $expenseId, $this->tenantManager->tenantId()]
            );
            $this->reverseJournal('Expense', $expenseId, $userId, 'Reversal of expense: ' . $expense['title']);
            $this->audit(
                $userId,
                'Expense',
                $expenseId,
                'Reversed',
                ['status' => 'Posted', 'amount' => $expense['amount']],
                ['status' => 'Reversed', 'reason' => $reason]
            );
        });
    }

    public function generateInvoices(array $filters, int $userId): array
    {
        $studentsSql = "SELECT s.id FROM students s
                        LEFT JOIN finance_student_category_assignments a ON a.student_id=s.id
                        WHERE s.tenant_id=? AND s.status='Active' AND s.is_active=1 AND s.deleted_at IS NULL";
        $params = [$this->tenantManager->tenantId()];
        if (!empty($filters['student_id'])) {
            $studentsSql .= ' AND s.id=?';
            $params[] = (int)$filters['student_id'];
        }
        if (!empty($filters['grade_id'])) {
            $studentsSql .= ' AND s.grade_id=?';
            $params[] = (int)$filters['grade_id'];
        }
        if (!empty($filters['stream_id'])) {
            $studentsSql .= ' AND s.stream_id=?';
            $params[] = (int)$filters['stream_id'];
        }
        if (!empty($filters['category_id'])) {
            $studentsSql .= ' AND a.category_id=?';
            $params[] = (int)$filters['category_id'];
        }
        $studentsSql .= ' ORDER BY s.id';
        $students = $this->db->query($studentsSql, $params);

        $feeStructures = $this->db->query(
            'SELECT id FROM fee_structures WHERE tenant_id=? AND is_active=1 AND academic_year=? AND term=? ORDER BY id',
            [$this->tenantManager->tenantId(), $filters['academic_year'], $filters['term']]
        );
        if (!$feeStructures || !$students) {
            return ['invoice_ids' => [], 'student_count' => count($students)];
        }

        return $this->transaction(function () use ($students, $feeStructures, $userId): array {
            $invoiceIds = [];
            foreach ($students as $student) {
                $invoiceId = $this->billStudent(
                    (int)$student['id'],
                    array_map(static fn(array $fee): int => (int)$fee['id'], $feeStructures),
                    $userId
                );
                if ($invoiceId !== null) {
                    $invoiceIds[] = $invoiceId;
                }
            }
            return ['invoice_ids' => array_values(array_unique($invoiceIds)), 'student_count' => count($students)];
        });
    }

    public function applyCurrentFeesToNewStudent(int $studentId, int $userId): void
    {
        $now = new DateTimeImmutable();
        $academicYear = $now->format('Y') . '/' . ((int)$now->format('Y') + 1);
        $month = (int)$now->format('n');
        $term = $month <= 4 ? 1 : ($month <= 8 ? 2 : 3);
        $feeStructures = $this->db->query(
            'SELECT id FROM fee_structures WHERE tenant_id=? AND is_active=1 AND academic_year=? AND term=? ORDER BY id',
            [$this->tenantManager->tenantId(), $academicYear, $term]
        );
        if ($feeStructures) {
            $this->billStudent(
                $studentId,
                array_map(static fn(array $fee): int => (int)$fee['id'], $feeStructures),
                $userId
            );
        }
    }

    public function createOpeningBalance(int $studentId, string $academicYear, string $amount, int $userId): int
    {
        $cents = $this->amountCents($amount);
        if ($cents <= 0 || !preg_match('/^\d{4}\/\d{4}$/', $academicYear)) {
            throw new RuntimeException('Enter a valid academic year and a positive opening balance.');
        }

        return $this->transaction(function () use ($studentId, $academicYear, $cents, $userId): int {
            $tenantId = $this->tenantManager->tenantId();
            $student = $this->db->queryOne(
                "SELECT id FROM students WHERE id=? AND tenant_id=? AND deleted_at IS NULL",
                [$studentId, $tenantId]
            );
            if (!$student) {
                throw new RuntimeException('The selected student was not found.');
            }
            if ($this->db->queryOne(
                'SELECT id FROM finance_opening_balances WHERE student_id=? AND academic_year=?',
                [$studentId, $academicYear]
            )) {
                throw new RuntimeException('An opening balance has already been recorded for this student and academic year.');
            }

            $invoiceNumber = $this->newInvoiceNumber();
            $amountValue = $this->decimal($cents);
            $this->db->execute(
                "INSERT INTO invoices (tenant_id, invoice_number, student_id, academic_year, term, total_amount, paid_amount, status, notes, created_by)
                 VALUES (?, ?, ?, ?, 1, ?, 0, 'Unpaid', 'Opening balance carried forward', ?)",
                [$tenantId, $invoiceNumber, $studentId, $academicYear, $amountValue, $userId]
            );
            $invoiceId = (int)$this->db->lastInsertId();
            $this->db->execute(
                'INSERT INTO invoice_items (tenant_id, invoice_id, description, amount) VALUES (?, ?, ?, ?)',
                [$tenantId, $invoiceId, 'Opening balance carried forward', $amountValue]
            );
            $openingItemId = (int)$this->db->lastInsertId();
            $this->postJournal('OpeningBalance', $openingItemId, 'Original', date('Y-m-d'), 'Opening student balance', $userId, [
                ['code' => '1100', 'debit' => $amountValue, 'credit' => '0.00'],
                ['code' => '3000', 'debit' => '0.00', 'credit' => $amountValue],
            ]);
            $this->db->execute(
                'INSERT INTO finance_opening_balances (student_id, academic_year, amount, invoice_id, created_by)
                 VALUES (?, ?, ?, ?, ?)',
                [$studentId, $academicYear, $amountValue, $invoiceId, $userId]
            );
            $this->audit($userId, 'OpeningBalance', $invoiceId, 'Created', null, [
                'student_id' => $studentId,
                'academic_year' => $academicYear,
                'amount' => $amountValue,
            ]);
            $this->applyAvailableCredit($studentId, $userId);
            $this->refreshInvoiceStatus($invoiceId);
            return $invoiceId;
        });
    }

    public function createPayment(
        int $invoiceId,
        array $data,
        int $userId,
        bool $isScholarship = false,
        bool $approveImmediately = true,
        bool $applyAvailableCredit = true,
        bool $sharedReference = false
    ): int
    {
        $amountCents = $this->amountCents($data['amount'] ?? '');
        $paymentDate = $this->validDate($data['payment_date'] ?? '');
        $method = (string)($data['payment_method'] ?? '');
        $allowedMethods = ['Cash', 'M-Pesa', 'Bank Transfer', 'Cheque', 'Card', 'Other'];
        if ($isScholarship) {
            $allowedMethods[] = 'Scholarship';
        }
        $reference = trim((string)($data['reference_number'] ?? ''));
        $notes = trim((string)($data['notes'] ?? ''));
        if ($amountCents <= 0 || !in_array($method, $allowedMethods, true) || mb_strlen($reference) > 100 || mb_strlen($notes) > 1000) {
            throw new RuntimeException('Enter a valid payment amount, method, reference and notes.');
        }
        if (in_array($method, ['M-Pesa', 'Bank Transfer', 'Cheque'], true) && $reference === '' && !$sharedReference) {
            throw new RuntimeException('A transaction reference is required for M-Pesa, bank transfer and cheque payments.');
        }
        $normalizedReference = $reference === '' ? null : mb_strtoupper($reference);

        return $this->transaction(function () use ($invoiceId, $data, $userId, $amountCents, $paymentDate, $method, $reference, $normalizedReference, $notes, $approveImmediately, $applyAvailableCredit, $sharedReference): int {
            $invoice = $this->db->queryOne(
                'SELECT id, tenant_id, student_id, balance, status FROM invoices WHERE id=? AND tenant_id=? FOR UPDATE',
                [$invoiceId, $this->tenantManager->tenantId()]
            );
            if (!$invoice || $invoice['status'] === 'Cancelled') {
                throw new RuntimeException('Payments cannot be recorded for a missing or cancelled invoice.');
            }
            if (!$sharedReference && $normalizedReference !== null && $this->db->queryOne(
                'SELECT payment_id FROM finance_payment_references WHERE normalized_reference=?',
                [$normalizedReference]
            )) {
                throw new RuntimeException('That payment reference has already been recorded.');
            }
            if (!$sharedReference && $normalizedReference !== null && $this->db->queryOne(
                'SELECT id FROM finance_payment_batches WHERE normalized_reference=? AND tenant_id=?',
                [$normalizedReference, $this->tenantManager->tenantId()]
            )) throw new RuntimeException('That payment reference has already been recorded.');

            $allocations = $data['allocations'] ?? [];
            if (!is_array($allocations)) {
                throw new RuntimeException('Payment allocations are invalid.');
            }
            $allocationTotal = 0;
            $validatedAllocations = [];
            foreach ($allocations as $itemId => $rawAmount) {
                if (trim((string)$rawAmount) === '') {
                    continue;
                }
                $itemId = filter_var((string)$itemId, FILTER_VALIDATE_INT);
                $itemCents = $this->amountCents($rawAmount);
                if ($itemCents === 0) {
                    continue;
                }
                if ($itemId === false || $itemId <= 0) {
                    throw new RuntimeException('An allocation references an invalid fee item.');
                }
                $item = $this->db->queryOne(
                    'SELECT id, amount FROM invoice_items WHERE id=? AND invoice_id=? AND tenant_id=?',
                    [$itemId, $invoiceId, $this->tenantManager->tenantId()]
                );
                if (!$item || $this->availableItemCents((int)$itemId, $item['amount']) < $itemCents) {
                    throw new RuntimeException('An allocation references a fee item outside this invoice.');
                }
                $validatedAllocations[] = [$itemId, $itemCents];
                $allocationTotal += $itemCents;
            }
            if ($allocationTotal > $amountCents || $allocationTotal > $this->amountCents($invoice['balance'])) {
                throw new RuntimeException('Allocated amounts cannot exceed the payment amount or the invoice balance.');
            }

            $this->db->execute(
                "INSERT INTO payments (tenant_id, receipt_number, invoice_id, student_id, amount, payment_method, reference_number, payment_date, notes, received_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $this->tenantManager->tenantId(),
                    'PENDING-' . strtoupper(bin2hex(random_bytes(6))),
                    $invoiceId,
                    $invoice['student_id'],
                    $this->decimal($amountCents),
                    $method,
                    $reference === '' ? null : $reference,
                    $paymentDate,
                    $notes === '' ? null : $notes,
                    $userId,
                ]
            );
            $paymentId = (int)$this->db->lastInsertId();
            $this->db->execute(
                "INSERT INTO finance_payment_reviews (payment_id, status, requested_by) VALUES (?, 'Pending', ?)",
                [$paymentId, $userId]
            );
            if ($normalizedReference !== null && !$sharedReference) {
                $this->db->execute(
                    'INSERT INTO finance_payment_references (normalized_reference, payment_id) VALUES (?, ?)',
                    [$normalizedReference, $paymentId]
                );
            }
            foreach ($validatedAllocations as [$itemId, $itemCents]) {
                $this->db->execute(
                    'INSERT INTO finance_payment_allocation_requests (payment_id, invoice_item_id, amount) VALUES (?, ?, ?)',
                    [$paymentId, $itemId, $this->decimal($itemCents)]
                );
            }
            $this->audit($userId, 'Payment', $paymentId, $approveImmediately ? 'Recorded' : 'Submitted', null, [
                'invoice_id' => $invoiceId,
                'student_id' => (int)$invoice['student_id'],
                'amount' => $this->decimal($amountCents),
                'payment_method' => $method,
                'reference_number' => $reference,
                'allocations' => $validatedAllocations,
            ]);
            if ($approveImmediately) {
                // Finalize inside the same transaction so the payment, allocations,
                // invoice balance, credit and receipt are committed together.
                $this->decidePayment($paymentId, $userId, 'approve', 'Approved when recorded.', true, $applyAvailableCredit);
            }
            return $paymentId;
        });
    }

    /** Record one cheque across multiple students, allocating each student's share oldest-invoice-first. */
    public function createBulkChequePayments(array $studentAllocations, string $reference, string $paymentDate, string $chequeAmount, string $notes, int $userId): array
    {
        $reference = trim($reference);
        $normalizedReference = mb_strtoupper($reference);
        $paymentDate = $this->validDate($paymentDate);
        $chequeCents = $this->amountCents($chequeAmount);
        $notes = trim($notes);
        if ($reference === '' || mb_strlen($reference) > 100 || $chequeCents <= 0 || mb_strlen($notes) > 1000) {
            throw new RuntimeException('Enter a cheque number, date, total amount, and notes of up to 1,000 characters.');
        }
        if (count($studentAllocations) < 1 || count($studentAllocations) > 100) {
            throw new RuntimeException('Select between 1 and 100 students for a bulk cheque.');
        }

        $validated = [];
        $allocationTotal = 0;
        foreach ($studentAllocations as $studentId => $amount) {
            $studentId = filter_var((string)$studentId, FILTER_VALIDATE_INT);
            $amountCents = $this->amountCents($amount);
            if ($studentId === false || $studentId <= 0 || $amountCents <= 0 || isset($validated[$studentId])) {
                throw new RuntimeException('Each selected student must have one valid positive payment amount.');
            }
            $validated[(int)$studentId] = $amountCents;
            $allocationTotal += $amountCents;
        }
        if ($allocationTotal !== $chequeCents) {
            throw new RuntimeException('The cheque total must exactly match the sum of student allocations.');
        }

        return $this->transaction(function () use ($validated, $reference, $normalizedReference, $paymentDate, $chequeCents, $notes, $userId): array {
            $tenantId = $this->tenantManager->tenantId();
            if ($this->db->queryOne('SELECT payment_id FROM finance_payment_references WHERE normalized_reference=? FOR UPDATE', [$normalizedReference])
                || $this->db->queryOne('SELECT id FROM finance_payment_batches WHERE normalized_reference=? AND tenant_id=? FOR UPDATE', [$normalizedReference, $tenantId])) {
                throw new RuntimeException('That cheque number has already been recorded. Check payment history before trying again.');
            }
            $this->db->execute(
                "INSERT INTO finance_payment_batches (tenant_id, reference_number, normalized_reference, payment_date, total_amount, notes, recorded_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?)",
                [$tenantId, $reference, $normalizedReference, $paymentDate, $this->decimal($chequeCents), $notes === '' ? null : $notes, $userId]
            );
            $batchId = (int)$this->db->lastInsertId();
            $paymentIds = [];
            $firstPaymentId = null;
            $createdTotal = 0;

            foreach ($validated as $studentId => $studentAmountCents) {
                $student = $this->db->queryOne(
                    "SELECT id FROM students WHERE id=? AND tenant_id=? AND status='Active' AND is_active=1 AND deleted_at IS NULL FOR UPDATE",
                    [$studentId, $tenantId]
                );
                if (!$student) throw new RuntimeException('One selected student is no longer active. Refresh the student list and try again.');

                $invoices = $this->db->query(
                    "SELECT id, balance FROM invoices
                     WHERE student_id=? AND tenant_id=? AND balance>0 AND status NOT IN ('Cancelled','Waived')
                     ORDER BY (due_date IS NULL), due_date, created_at, id FOR UPDATE",
                    [$studentId, $tenantId]
                );
                $outstandingCents = array_sum(array_map(fn(array $invoice): int => $this->amountCents($invoice['balance']), $invoices));
                if ($studentAmountCents > $outstandingCents) {
                    throw new RuntimeException('A selected allocation is greater than that student’s outstanding balance. Refresh the list and adjust the amount.');
                }

                $remaining = $studentAmountCents;
                foreach ($invoices as $invoice) {
                    if ($remaining <= 0) break;
                    $portion = min($remaining, $this->amountCents($invoice['balance']));
                    if ($portion <= 0) continue;
                    $paymentId = $this->createPayment((int)$invoice['id'], [
                        'amount' => $this->decimal($portion),
                        'payment_method' => 'Cheque',
                        'reference_number' => $reference,
                        'payment_date' => $paymentDate,
                        'notes' => trim(($notes === '' ? '' : $notes . ' · ') . 'Bulk cheque batch ' . $reference),
                    ], $userId, false, true, false, true);
                    $this->db->execute(
                        'INSERT INTO finance_payment_batch_items (batch_id, payment_id, student_id, invoice_id, amount) VALUES (?, ?, ?, ?, ?)',
                        [$batchId, $paymentId, $studentId, (int)$invoice['id'], $this->decimal($portion)]
                    );
                    $paymentIds[] = $paymentId;
                    $firstPaymentId ??= $paymentId;
                    $remaining -= $portion;
                    $createdTotal += $portion;
                }
                if ($remaining > 0) throw new RuntimeException('A student’s invoice balance changed while the cheque was being recorded. No changes were saved.');
            }

            if (!$firstPaymentId || $createdTotal !== $chequeCents) {
                throw new RuntimeException('The cheque allocations could not be fully applied. No changes were saved.');
            }
            $this->db->execute(
                'INSERT INTO finance_payment_references (normalized_reference, payment_id) VALUES (?, ?)',
                [$normalizedReference, $firstPaymentId]
            );
            $this->audit($userId, 'PaymentBatch', $batchId, 'Recorded', null, [
                'reference_number' => $reference,
                'payment_date' => $paymentDate,
                'student_count' => count($validated),
                'payment_count' => count($paymentIds),
                'total_amount' => $this->decimal($chequeCents),
            ]);
            return ['batch_id' => $batchId, 'reference_number' => $reference, 'payment_ids' => $paymentIds, 'student_count' => count($validated), 'amount' => $this->decimal($chequeCents)];
        });
    }

    public function decidePayment(
        int $paymentId,
        int $reviewerId,
        string $decision,
        string $notes = '',
        bool $allowSelfApproval = false,
        bool $applyAvailableCredit = true
    ): array
    {
        if (!in_array($decision, ['approve', 'reject'], true) || mb_strlen($notes) > 500) {
            throw new RuntimeException('Choose a valid decision and enter no more than 500 characters of notes.');
        }

        return $this->transaction(function () use ($paymentId, $reviewerId, $decision, $notes, $allowSelfApproval, $applyAvailableCredit): array {
            $payment = $this->db->queryOne(
                'SELECT p.*, r.status AS review_status, r.requested_by
                 FROM payments p JOIN finance_payment_reviews r ON r.payment_id=p.id
                 WHERE p.id=? AND p.tenant_id=? FOR UPDATE',
                [$paymentId, $this->tenantManager->tenantId()]
            );
            if (!$payment || $payment['review_status'] !== 'Pending') {
                throw new RuntimeException('This payment is no longer awaiting approval.');
            }
            if (!$allowSelfApproval && (int)$payment['requested_by'] === $reviewerId) {
                throw new RuntimeException('A user cannot approve their own payment entry.');
            }
            if ($decision === 'reject') {
                $this->db->execute(
                    "UPDATE finance_payment_reviews SET status='Rejected', decision_by=?, decision_at=NOW(), decision_notes=? WHERE payment_id=?",
                    [$reviewerId, $notes === '' ? null : $notes, $paymentId]
                );
                $this->db->execute(
                    "UPDATE finance_scholarship_awards SET status='Rejected', decided_by=?, decided_at=NOW()
                     WHERE payment_id=? AND status='Pending'",
                    [$reviewerId, $paymentId]
                );
                $this->audit($reviewerId, 'Payment', $paymentId, 'Rejected', ['status' => 'Pending'], ['status' => 'Rejected', 'notes' => $notes]);
                return ['status' => 'Rejected', 'invoice_id' => (int)$payment['invoice_id'], 'student_id' => (int)$payment['student_id']];
            }

            $invoice = $this->db->queryOne(
                'SELECT id, student_id, balance, paid_amount, total_amount, status FROM invoices WHERE id=? AND tenant_id=? FOR UPDATE',
                [$payment['invoice_id'], $this->tenantManager->tenantId()]
            );
            if (!$invoice || $invoice['status'] === 'Cancelled') {
                throw new RuntimeException('The payment invoice is no longer available for approval.');
            }

            $requests = $this->db->query(
                'SELECT invoice_item_id, amount FROM finance_payment_allocation_requests WHERE payment_id=? ORDER BY id',
                [$paymentId]
            );
            $allocations = [];
            if ($requests) {
                foreach ($requests as $request) {
                    if ($request['invoice_item_id'] === null) {
                        $allocations[] = [null, $this->amountCents($request['amount'])];
                        continue;
                    }
                    $item = $this->db->queryOne(
                        'SELECT id, amount FROM invoice_items WHERE id=? AND invoice_id=? AND tenant_id=?',
                        [$request['invoice_item_id'], $invoice['id'], $this->tenantManager->tenantId()]
                    );
                    if (!$item || $this->availableItemCents((int)$request['invoice_item_id'], $item['amount']) < $this->amountCents($request['amount'])) {
                        throw new RuntimeException('A requested allocation no longer belongs to this invoice.');
                    }
                    $allocations[] = [(int)$request['invoice_item_id'], $this->amountCents($request['amount'])];
                }
            } else {
                $remaining = min($this->amountCents($payment['amount']), $this->amountCents($invoice['balance']));
                $items = $this->db->query(
                    'SELECT id, amount FROM invoice_items WHERE invoice_id=? AND tenant_id=? AND amount>0 ORDER BY id FOR UPDATE',
                    [$invoice['id'], $this->tenantManager->tenantId()]
                );
                foreach ($items as $item) {
                    if ($remaining <= 0) {
                        break;
                    }
                    $portion = min($remaining, $this->availableItemCents((int)$item['id'], $item['amount']));
                    if ($portion > 0) {
                        $allocations[] = [(int)$item['id'], $portion];
                        $remaining -= $portion;
                    }
                }
                if ($remaining > 0) {
                    $allocations[] = [null, $remaining];
                }
            }

            $allocatedCents = array_sum(array_column($allocations, 1));
            if ($allocatedCents > $this->amountCents($payment['amount']) || $allocatedCents > $this->amountCents($invoice['balance'])) {
                throw new RuntimeException('The invoice balance changed after payment entry. Reject and re-enter this payment with updated allocations.');
            }
            foreach ($allocations as [$itemId, $amountCents]) {
                $this->db->execute(
                    'INSERT INTO finance_payment_allocations (payment_id, invoice_item_id, amount) VALUES (?, ?, ?)',
                    [$paymentId, $itemId, $this->decimal($amountCents)]
                );
            }

            $creditCents = $this->amountCents($payment['amount']) - $allocatedCents;
            if ($allocatedCents > 0) {
                $this->db->execute(
                    'UPDATE invoices SET paid_amount=paid_amount+? WHERE id=? AND tenant_id=?',
                    [$this->decimal($allocatedCents), $invoice['id'], $this->tenantManager->tenantId()]
                );
            }
            $receiptNumber = 'RCP-' . date('Ymd') . '-' . str_pad((string)$paymentId, 6, '0', STR_PAD_LEFT);
            $this->db->execute('UPDATE payments SET receipt_number=? WHERE id=? AND tenant_id=?', [$receiptNumber, $paymentId, $this->tenantManager->tenantId()]);
            $this->db->execute(
                "UPDATE finance_payment_reviews
                 SET status='Approved', decision_by=?, decision_at=NOW(), decision_notes=?
                 WHERE payment_id=?",
                [$reviewerId, $notes === '' ? null : $notes, $paymentId]
            );
            $unappliedCents = $this->amountCents($payment['amount']) - $allocatedCents;
            $journalLines = [
                ['code' => '1000', 'debit' => $this->decimal($this->amountCents($payment['amount'])), 'credit' => '0.00'],
                ['code' => '1100', 'debit' => '0.00', 'credit' => $this->decimal($allocatedCents)],
            ];
            if ($unappliedCents > 0) {
                $journalLines[] = ['code' => '2100', 'debit' => '0.00', 'credit' => $this->decimal($unappliedCents)];
            }
            $this->postJournal('Payment', $paymentId, 'Original', $payment['payment_date'], 'Receipt ' . $receiptNumber, $reviewerId, $journalLines);
            $this->db->execute(
                "UPDATE finance_scholarship_awards SET status='Approved', decided_by=?, decided_at=NOW()
                 WHERE payment_id=? AND status='Pending'",
                [$reviewerId, $paymentId]
            );
            $this->refreshInvoiceStatus((int)$invoice['id']);

            if ($creditCents > 0) {
                $this->db->execute(
                    "INSERT INTO finance_student_credits (student_id, source_payment_id, amount)
                     VALUES (?, ?, ?)",
                    [$payment['student_id'], $paymentId, $this->decimal($creditCents)]
                );
                if ($applyAvailableCredit) {
                    $this->applyAvailableCredit((int)$payment['student_id'], $reviewerId);
                }
            }

            $this->audit($reviewerId, 'Payment', $paymentId, 'Approved', ['status' => 'Pending'], [
                'status' => 'Approved',
                'receipt_number' => $receiptNumber,
                'allocated_amount' => $this->decimal($allocatedCents),
                'credit_amount' => $this->decimal($creditCents),
                'notes' => $notes,
            ]);
            return [
                'status' => 'Approved',
                'invoice_id' => (int)$payment['invoice_id'],
                'student_id' => (int)$payment['student_id'],
                'receipt_number' => $receiptNumber,
            ];
        });
    }

    public function reversePayment(int $paymentId, int $reviewerId, string $reason, bool $allowSelfReversal = false): array
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 500) {
            throw new RuntimeException('Enter a reason for reversing this payment.');
        }

        return $this->transaction(function () use ($paymentId, $reviewerId, $reason, $allowSelfReversal): array {
            $payment = $this->db->queryOne(
                'SELECT p.*, r.status AS review_status, r.requested_by
                 FROM payments p JOIN finance_payment_reviews r ON r.payment_id=p.id
                 WHERE p.id=? AND p.tenant_id=? FOR UPDATE',
                [$paymentId, $this->tenantManager->tenantId()]
            );
            if (!$payment || $payment['review_status'] !== 'Approved') {
                throw new RuntimeException('Only approved payments can be reversed.');
            }
            if (!$allowSelfReversal && (int)$payment['requested_by'] === $reviewerId) {
                throw new RuntimeException('A user cannot reverse their own payment entry.');
            }

            $credit = $this->db->queryOne(
                'SELECT id, applied_amount FROM finance_student_credits WHERE source_payment_id=? FOR UPDATE',
                [$paymentId]
            );
            if ($credit && $this->amountCents($credit['applied_amount']) > 0) {
                throw new RuntimeException('This payment credit has already been applied to an invoice and cannot be reversed until those credit applications are reversed.');
            }

            $invoice = $this->db->queryOne(
                'SELECT id, paid_amount FROM invoices WHERE id=? AND tenant_id=? FOR UPDATE',
                [$payment['invoice_id'], $this->tenantManager->tenantId()]
            );
            $allocations = $this->db->query(
                'SELECT COALESCE(SUM(amount),0) AS total FROM finance_payment_allocations WHERE payment_id=?',
                [$paymentId]
            );
            $allocatedCents = $this->amountCents($allocations[0]['total'] ?? 0);
            if ($allocatedCents > $this->amountCents($invoice['paid_amount'] ?? 0)) {
                throw new RuntimeException('The invoice ledger no longer reconciles with this payment; reversal was stopped.');
            }
            if ($allocatedCents > 0) {
                $this->db->execute(
                    'UPDATE invoices SET paid_amount=paid_amount-? WHERE id=? AND tenant_id=?',
                    [$this->decimal($allocatedCents), $invoice['id'], $this->tenantManager->tenantId()]
                );
            }
            $this->reverseActivePaymentJournal(
                $paymentId,
                $reviewerId,
                'Reversal of receipt ' . $payment['receipt_number']
            );
            if ($credit) {
                $this->db->execute("UPDATE finance_student_credits SET status='Reversed' WHERE id=?", [$credit['id']]);
            }
            $this->db->execute(
                "UPDATE finance_payment_reviews
                 SET status='Reversed', decision_by=?, decision_at=NOW(), decision_notes=?
                 WHERE payment_id=?",
                [$reviewerId, $reason, $paymentId]
            );
            $this->db->execute(
                "UPDATE finance_scholarship_awards SET status='Reversed', decided_by=?, decided_at=NOW()
                 WHERE payment_id=? AND status='Approved'",
                [$reviewerId, $paymentId]
            );
            $this->refreshInvoiceStatus((int)$payment['invoice_id']);
            $this->audit($reviewerId, 'Payment', $paymentId, 'Reversed', ['status' => 'Approved'], [
                'status' => 'Reversed',
                'reason' => $reason,
                'amount' => $payment['amount'],
            ]);
            return [
                'status' => 'Reversed',
                'invoice_id' => (int)$payment['invoice_id'],
                'student_id' => (int)$payment['student_id'],
            ];
        });
    }

    private function reverseCreditApplications(int $creditId, int $userId, string $reason): void
    {
        $credit = $this->db->queryOne(
            'SELECT c.id, c.student_id, c.applied_amount
             FROM finance_student_credits c
             JOIN students s ON s.id=c.student_id AND s.tenant_id=?
             WHERE c.id=? FOR UPDATE',
            [$this->tenantManager->tenantId(), $creditId]
        );
        if (!$credit) {
            return;
        }
        $appliedCents = $this->amountCents($credit['applied_amount']);
        if ($appliedCents === 0) {
            return;
        }

        $applications = $this->db->query(
            'SELECT ca.id, ca.invoice_id, ca.amount, ca.applied_by, i.paid_amount
             FROM finance_credit_applications ca
             JOIN invoices i ON i.id=ca.invoice_id AND i.student_id=?
             WHERE ca.credit_id=?
               AND i.tenant_id=?
             ORDER BY ca.id FOR UPDATE',
            [$credit['student_id'], $creditId, $this->tenantManager->tenantId()]
        );
        $applicationTotal = array_sum(array_map(
            fn(array $application): int => $this->amountCents($application['amount']),
            $applications
        ));
        if ($applicationTotal !== $appliedCents) {
            throw new RuntimeException('The scholarship credit applications do not reconcile; reversal was stopped.');
        }

        foreach ($applications as $application) {
            $amountCents = $this->amountCents($application['amount']);
            if ($amountCents > $this->amountCents($application['paid_amount'])) {
                throw new RuntimeException('An invoice no longer reconciles with an applied scholarship credit; reversal was stopped.');
            }
            $this->db->execute(
                'INSERT INTO finance_credit_application_reversals
                    (credit_application_id, credit_id, invoice_id, amount, applied_by, reversed_by, reason)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $application['id'],
                    $creditId,
                    $application['invoice_id'],
                    $application['amount'],
                    $application['applied_by'],
                    $userId,
                    $reason,
                ]
            );
            $this->db->execute(
                'DELETE FROM finance_credit_applications WHERE id=? AND credit_id=?',
                [$application['id'], $creditId]
            );
            $this->db->execute(
                'UPDATE invoices SET paid_amount=paid_amount-? WHERE id=? AND tenant_id=?',
                [$this->decimal($amountCents), $application['invoice_id'], $this->tenantManager->tenantId()]
            );
            $this->refreshInvoiceStatus((int)$application['invoice_id']);
            $this->audit($userId, 'CreditApplication', (int)$application['id'], 'Reversed', [
                'status' => 'Applied',
                'credit_id' => $creditId,
                'invoice_id' => (int)$application['invoice_id'],
                'amount' => $application['amount'],
            ], ['status' => 'Reversed', 'reason' => $reason]);
        }
        $this->db->execute(
            "UPDATE finance_student_credits SET applied_amount='0.00', status='Available' WHERE id=? AND student_id=?",
            [$creditId, $credit['student_id']]
        );
    }

    public function editPayment(int $paymentId, array $data, int $userId): array
    {
        $amountCents = $this->amountCents($data['amount'] ?? '');
        $paymentDate = $this->validDate((string)($data['payment_date'] ?? ''));
        $method = trim((string)($data['payment_method'] ?? ''));
        $reference = trim((string)($data['reference_number'] ?? ''));
        $notes = trim((string)($data['notes'] ?? ''));
        $allowedMethods = ['Cash', 'M-Pesa', 'Bank Transfer', 'Cheque', 'Card', 'Other', 'Scholarship'];
        if ($amountCents <= 0 || !in_array($method, $allowedMethods, true)
            || mb_strlen($reference) > 100 || mb_strlen($notes) > 1000) {
            throw new RuntimeException('Enter a valid amount, payment method, reference and notes.');
        }
        if (in_array($method, ['M-Pesa', 'Bank Transfer', 'Cheque'], true) && $reference === '') {
            throw new RuntimeException('A transaction reference is required for M-Pesa, bank transfer and cheque payments.');
        }
        $normalizedReference = $reference === '' ? null : mb_strtoupper($reference);

        return $this->transaction(function () use ($paymentId, $userId, $amountCents, $paymentDate, $method, $reference, $notes, $normalizedReference): array {
            $payment = $this->db->queryOne(
                'SELECT p.*, r.status AS approval_status FROM payments p
                 JOIN finance_payment_reviews r ON r.payment_id=p.id
                 WHERE p.id=? AND p.tenant_id=? FOR UPDATE',
                [$paymentId, $this->tenantManager->tenantId()]
            );
            if (!$payment || !in_array($payment['approval_status'], ['Pending', 'Approved'], true)) {
                throw new RuntimeException('Only pending or approved payments can be edited. Reversed and rejected payments are locked.');
            }
            $invoice = $this->db->queryOne(
                'SELECT id, status, paid_amount FROM invoices WHERE id=? AND tenant_id=? FOR UPDATE',
                [$payment['invoice_id'], $this->tenantManager->tenantId()]
            );
            if (!$invoice || $invoice['status'] === 'Cancelled') {
                throw new RuntimeException('Payments on a cancelled or missing invoice cannot be edited.');
            }

            $allocationTable = $payment['approval_status'] === 'Approved' ? 'finance_payment_allocations' : 'finance_payment_allocation_requests';
            $allocationRows = $this->db->query(
                "SELECT id, invoice_item_id, amount FROM {$allocationTable} WHERE payment_id=? ORDER BY id FOR UPDATE",
                [$paymentId]
            );
            $oldAllocatedCents = array_sum(array_map(fn(array $row): int => $this->amountCents($row['amount']), $allocationRows));
            $allocatedCents = $oldAllocatedCents;
            $allocationBefore = array_map(static fn(array $row): array => [
                'invoice_item_id' => $row['invoice_item_id'] === null ? null : (int)$row['invoice_item_id'],
                'amount' => $row['amount'],
            ], $allocationRows);
            if ($allocatedCents > $amountCents) {
                $remainingCents = $amountCents;
                $allocatedCents = 0;
                $rebalancedRows = [];
                foreach ($allocationRows as $row) {
                    $rowCents = $this->amountCents($row['amount']);
                    $rebalancedCents = min($rowCents, $remainingCents);
                    $this->db->execute(
                        "UPDATE {$allocationTable} SET amount=? WHERE id=?",
                        [$this->decimal($rebalancedCents), $row['id']]
                    );
                    $remainingCents -= $rebalancedCents;
                    $allocatedCents += $rebalancedCents;
                    $row['amount'] = $this->decimal($rebalancedCents);
                    $rebalancedRows[] = $row;
                }
                $allocationRows = $rebalancedRows;
            }

            if ($normalizedReference !== null && $this->db->queryOne(
                'SELECT payment_id FROM finance_payment_references WHERE normalized_reference=? AND payment_id<>?',
                [$normalizedReference, $paymentId]
            )) {
                throw new RuntimeException('That payment reference is already assigned to another payment.');
            }

            $newUnappliedCents = $amountCents - $allocatedCents;
            $credit = null;
            if ($payment['approval_status'] === 'Approved') {
                $credit = $this->db->queryOne(
                    'SELECT id, amount, applied_amount, status FROM finance_student_credits WHERE source_payment_id=? FOR UPDATE',
                    [$paymentId]
                );
                if ($credit && $this->amountCents($credit['applied_amount']) > $newUnappliedCents) {
                    throw new RuntimeException('This payment has credit already applied to another invoice. Reverse those credit applications before reducing the payment amount.');
                }
            }

            $before = [
                'amount' => $payment['amount'], 'payment_method' => $payment['payment_method'],
                'reference_number' => $payment['reference_number'], 'payment_date' => $payment['payment_date'], 'notes' => $payment['notes'],
                'allocations' => $allocationBefore,
            ];
            $this->db->execute(
                'UPDATE payments SET amount=?, payment_method=?, reference_number=?, payment_date=?, notes=? WHERE id=? AND tenant_id=?',
                [$this->decimal($amountCents), $method, $reference === '' ? null : $reference, $paymentDate, $notes === '' ? null : $notes, $paymentId, $this->tenantManager->tenantId()]
            );

            if ($normalizedReference === null) {
                $this->db->execute('DELETE FROM finance_payment_references WHERE payment_id=?', [$paymentId]);
            } else {
                $referenceRow = $this->db->queryOne('SELECT payment_id FROM finance_payment_references WHERE payment_id=? FOR UPDATE', [$paymentId]);
                if ($referenceRow) {
                    $this->db->execute('UPDATE finance_payment_references SET normalized_reference=? WHERE payment_id=?', [$normalizedReference, $paymentId]);
                } else {
                    $this->db->execute('INSERT INTO finance_payment_references (normalized_reference, payment_id) VALUES (?, ?)', [$normalizedReference, $paymentId]);
                }
            }

            if ($payment['approval_status'] === 'Approved') {
                if ($oldAllocatedCents > $this->amountCents($invoice['paid_amount'])) {
                    throw new RuntimeException('The invoice ledger does not reconcile with this payment. No changes were saved.');
                }
                if ($allocatedCents !== $oldAllocatedCents) {
                    $this->db->execute(
                        'UPDATE invoices SET paid_amount=paid_amount-?+? WHERE id=?',
                        [$this->decimal($oldAllocatedCents), $this->decimal($allocatedCents), $invoice['id']]
                    );
                    $this->refreshInvoiceStatus((int)$invoice['id']);
                }
                if ($newUnappliedCents === 0) {
                    if ($credit) {
                        $this->db->execute("UPDATE finance_student_credits SET amount='0.00', status='Reversed' WHERE id=?", [$credit['id']]);
                    }
                } elseif ($credit) {
                    $appliedCents = $this->amountCents($credit['applied_amount']);
                    $creditStatus = $appliedCents === 0 ? 'Available' : ($appliedCents === $newUnappliedCents ? 'Applied' : 'Partially Applied');
                    $this->db->execute(
                        'UPDATE finance_student_credits SET amount=?, status=? WHERE id=?',
                        [$this->decimal($newUnappliedCents), $creditStatus, $credit['id']]
                    );
                } elseif ($newUnappliedCents > 0) {
                    $this->db->execute(
                        "INSERT INTO finance_student_credits (student_id, source_payment_id, amount) VALUES (?, ?, ?)",
                        [$payment['student_id'], $paymentId, $this->decimal($newUnappliedCents)]
                    );
                }
            }

            $after = [
                'amount' => $this->decimal($amountCents), 'payment_method' => $method,
                'reference_number' => $reference === '' ? null : $reference, 'payment_date' => $paymentDate,
                'notes' => $notes === '' ? null : $notes,
                'allocations' => array_map(static fn(array $row): array => [
                    'invoice_item_id' => $row['invoice_item_id'] === null ? null : (int)$row['invoice_item_id'],
                    'amount' => $row['amount'],
                ], $allocationRows),
            ];
            $this->db->execute(
                'INSERT INTO finance_payment_edits (payment_id, edited_by, before_data, after_data) VALUES (?, ?, ?, ?)',
                [$paymentId, $userId, json_encode($before, JSON_THROW_ON_ERROR), json_encode($after, JSON_THROW_ON_ERROR)]
            );
            $editId = (int)$this->db->lastInsertId();

            if ($payment['approval_status'] === 'Approved') {
                $activeJournal = $this->db->queryOne(
                    "SELECT j.id FROM finance_journal_entries j
                     JOIN finance_payment_edits e ON e.id=j.source_id
                     WHERE j.source_type='PaymentEditReplacement' AND e.payment_id=? AND j.tenant_id=?
                     ORDER BY j.id DESC LIMIT 1 FOR UPDATE",
                    [$paymentId, $this->tenantManager->tenantId()]
                );
                if (!$activeJournal) {
                    $activeJournal = $this->db->queryOne(
                        "SELECT id FROM finance_journal_entries WHERE source_type='Payment' AND source_id=? AND entry_kind='Original' AND tenant_id=? FOR UPDATE",
                        [$paymentId, $this->tenantManager->tenantId()]
                    );
                }
                if ($activeJournal) {
                    $currentLines = $this->db->query(
                        'SELECT a.account_code, l.debit, l.credit FROM finance_journal_lines l JOIN finance_accounts a ON a.id=l.account_id WHERE l.journal_entry_id=? ORDER BY l.id',
                        [$activeJournal['id']]
                    );
                    $voidLines = array_map(static fn(array $line): array => [
                        'code' => $line['account_code'], 'debit' => $line['credit'], 'credit' => $line['debit'],
                    ], $currentLines);
                    $this->postJournal('PaymentEditVoid', $editId, 'Original', date('Y-m-d'), 'Void prior posting for edited receipt ' . $payment['receipt_number'], $userId, $voidLines, (int)$activeJournal['id']);
                }
                $replacementLines = [
                    ['code' => '1000', 'debit' => $this->decimal($amountCents), 'credit' => '0.00'],
                    ['code' => '1100', 'debit' => '0.00', 'credit' => $this->decimal($allocatedCents)],
                ];
                if ($newUnappliedCents > 0) {
                    $replacementLines[] = ['code' => '2100', 'debit' => '0.00', 'credit' => $this->decimal($newUnappliedCents)];
                }
                $this->postJournal('PaymentEditReplacement', $editId, 'Original', date('Y-m-d'), 'Updated posting for receipt ' . $payment['receipt_number'], $userId, $replacementLines);
            }

            $this->audit($userId, 'Payment', $paymentId, 'Edited', $before, $after);
            return ['status' => $payment['approval_status'], 'invoice_id' => (int)$payment['invoice_id'], 'student_id' => (int)$payment['student_id']];
        });
    }

    public function requestAdjustment(int $invoiceId, array $data, int $userId, bool $isScholarship = false): int
    {
        $amountCents = $this->amountCents($data['amount'] ?? '');
        $type = (string)($data['adjustment_type'] ?? '');
        $description = trim((string)($data['description'] ?? ''));
        $allowedTypes = ['Discount', 'Bursary', 'Waiver'];
        if ($isScholarship) {
            $allowedTypes[] = 'Scholarship';
        }
        if (!in_array($type, $allowedTypes, true)
            || $amountCents <= 0 || $description === '' || mb_strlen($description) > 255) {
            throw new RuntimeException('Enter a valid discount or bursary type, description and amount.');
        }

        return $this->transaction(function () use ($invoiceId, $type, $description, $amountCents, $userId): int {
            $invoice = $this->db->queryOne(
                'SELECT id, total_amount, paid_amount, status FROM invoices WHERE id=? AND tenant_id=? FOR UPDATE',
                [$invoiceId, $this->tenantManager->tenantId()]
            );
            if (!$invoice || $invoice['status'] === 'Cancelled') {
                throw new RuntimeException('Adjustments cannot be requested for a missing or cancelled invoice.');
            }
            if ($amountCents > $this->amountCents($invoice['total_amount']) - $this->amountCents($invoice['paid_amount'])) {
                throw new RuntimeException('The adjustment cannot exceed the unpaid invoice balance.');
            }
            $amount = $this->decimal($amountCents);
            $this->db->execute(
                "INSERT INTO finance_adjustments (invoice_id, adjustment_type, description, amount, status, requested_by)
                 VALUES (?, ?, ?, ?, 'Pending', ?)",
                [$invoiceId, $type, $description, $amount, $userId]
            );
            $id = (int)$this->db->lastInsertId();
            $this->audit($userId, 'Adjustment', $id, 'Submitted', null, [
                'invoice_id' => $invoiceId,
                'type' => $type,
                'description' => $description,
                'amount' => $amount,
            ]);
            return $id;
        });
    }

    private function scholarshipAllocations(int $invoiceId, int $amountCents, int $invoiceBalanceCents): array
    {
        $remaining = min($amountCents, $invoiceBalanceCents);
        $allocations = [];
        $items = $this->db->query(
            'SELECT id, amount FROM invoice_items WHERE invoice_id=? ORDER BY id',
            [$invoiceId]
        );
        foreach ($items as $item) {
            if ($remaining <= 0 || (float)$item['amount'] <= 0) {
                continue;
            }
            $available = $this->availableItemCents((int)$item['id'], $item['amount']);
            $allocated = min($remaining, $available);
            if ($allocated > 0) {
                $allocations[(int)$item['id']] = $this->decimal($allocated);
                $remaining -= $allocated;
            }
        }
        return $allocations;
    }

    public function requestScholarship(array $data, int $userId): int
    {
        $invoiceId = filter_var($data['invoice_id'] ?? null, FILTER_VALIDATE_INT);
        $amountCents = $this->amountCents($data['amount'] ?? '');
        $type = (string)($data['scholarship_type'] ?? '');
        $payerName = trim((string)($data['payer_name'] ?? ''));
        $description = trim((string)($data['description'] ?? ''));
        $awardDate = $this->validDate((string)($data['award_date'] ?? ''));
        if ($invoiceId === false || $invoiceId <= 0 || $amountCents <= 0
            || !in_array($type, ['Free', 'Paid'], true)
            || $description === '' || mb_strlen($description) > 255
            || mb_strlen($payerName) > 150 || ($type === 'Paid' && $payerName === '')) {
            throw new RuntimeException('Enter a valid student invoice, scholarship type, description, amount and award date; paid scholarships require the payer name.');
        }

        return $this->transaction(function () use (
            $invoiceId,
            $amountCents,
            $type,
            $payerName,
            $description,
            $awardDate,
            $data,
            $userId
        ): int {
            $invoice = $this->db->queryOne(
                "SELECT id, student_id, balance FROM invoices WHERE id=? AND tenant_id=? AND status<>'Cancelled' FOR UPDATE",
                [$invoiceId, $this->tenantManager->tenantId()]
            );
            if (!$invoice) {
                throw new RuntimeException('Select an active invoice for this scholarship.');
            }

            $adjustmentId = null;
            $paymentId = null;
            if ($type === 'Free') {
                $adjustmentId = $this->requestAdjustment($invoiceId, [
                    'adjustment_type' => 'Scholarship',
                    'description' => $description,
                    'amount' => $this->decimal($amountCents),
                ], $userId, true);
                $this->decideAdjustment($adjustmentId, $userId, 'approve', 'Posted directly when the scholarship was recorded.', true);
            } else {
                $paymentData = [
                    'amount' => $this->decimal($amountCents),
                    'payment_date' => $awardDate,
                    'payment_method' => 'Scholarship',
                    'reference_number' => trim((string)($data['reference_number'] ?? '')),
                    'notes' => 'Paid scholarship from ' . $payerName . ': ' . $description,
                    'allocations' => $this->scholarshipAllocations(
                        $invoiceId,
                        $amountCents,
                        $this->amountCents($invoice['balance'])
                    ),
                ];
                $paymentId = $this->createPayment($invoiceId, $paymentData, $userId, true, true, false);
            }

            $this->db->execute(
                'INSERT INTO finance_scholarship_awards
                    (student_id, invoice_id, scholarship_type, payer_name, description, amount,
                     award_date, adjustment_id, payment_id, requested_by, status, decided_by, decided_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'Approved\', ?, NOW())',
                [
                    $invoice['student_id'],
                    $invoiceId,
                    $type,
                    $type === 'Paid' ? $payerName : null,
                    $description,
                    $this->decimal($amountCents),
                    $awardDate,
                    $adjustmentId,
                    $paymentId,
                    $userId,
                    $userId,
                ]
            );
            $awardId = (int)$this->db->lastInsertId();
            $this->audit($userId, 'Scholarship', $awardId, 'Posted', null, [
                'status' => 'Approved',
                'type' => $type,
                'invoice_id' => $invoiceId,
                'student_id' => (int)$invoice['student_id'],
                'payer_name' => $payerName,
                'description' => $description,
                'amount' => $this->decimal($amountCents),
                'adjustment_id' => $adjustmentId,
                'payment_id' => $paymentId,
            ]);
            return $awardId;
        });
    }

    public function getScholarships(int $calendarYear): array
    {
        return $this->db->query(
            "SELECT a.id, a.student_id, a.invoice_id, a.scholarship_type, a.payer_name,
                    a.description, a.amount, a.award_date, a.status, a.payment_id,
                    i.invoice_number, s.first_name, s.last_name, s.admission_number,
                    p.receipt_number, p.reference_number
             FROM finance_scholarship_awards a
             JOIN invoices i ON i.id=a.invoice_id
             JOIN students s ON s.id=a.student_id
             LEFT JOIN payments p ON p.id=a.payment_id
             WHERE YEAR(a.award_date)=?
             ORDER BY a.award_date DESC, a.id DESC LIMIT 500",
            [$calendarYear]
        );
    }

    public function editScholarship(int $awardId, array $data, int $userId): void
    {
        $amountCents = $this->amountCents($data['amount'] ?? '');
        $description = trim((string)($data['description'] ?? ''));
        $awardDate = $this->validDate((string)($data['award_date'] ?? ''));
        $payerName = trim((string)($data['payer_name'] ?? ''));
        $reference = trim((string)($data['reference_number'] ?? ''));
        if ($amountCents <= 0 || $description === '' || mb_strlen($description) > 255
            || mb_strlen($payerName) > 150 || mb_strlen($reference) > 100) {
            throw new RuntimeException('Enter a valid amount, date, payer, reference and description.');
        }

        $this->transaction(function () use ($awardId, $amountCents, $description, $awardDate, $payerName, $reference, $userId): void {
            $award = $this->db->queryOne(
                'SELECT a.* FROM finance_scholarship_awards a
                 JOIN invoices i ON i.id=a.invoice_id
                 WHERE a.id=? AND i.tenant_id=? FOR UPDATE',
                [$awardId, $this->tenantManager->tenantId()]
            );
            if (!$award || $award['status'] !== 'Approved') {
                throw new RuntimeException('Only posted scholarships can be edited.');
            }
            $invoice = $this->db->queryOne(
                'SELECT id, total_amount, paid_amount, status FROM invoices WHERE id=? AND tenant_id=? FOR UPDATE',
                [$award['invoice_id'], $this->tenantManager->tenantId()]
            );
            if (!$invoice || $invoice['status'] === 'Cancelled') {
                throw new RuntimeException('Scholarships on cancelled or missing invoices cannot be edited.');
            }

            $before = [
                'amount' => $award['amount'],
                'award_date' => $award['award_date'],
                'payer_name' => $award['payer_name'],
                'description' => $award['description'],
                'adjustment_id' => $award['adjustment_id'],
            ];
            if ($award['scholarship_type'] === 'Paid') {
                if ($payerName === '' || !$award['payment_id']) {
                    throw new RuntimeException('A posted paid scholarship must have a payer and payment record.');
                }
                $payment = $this->db->queryOne(
                    'SELECT p.reference_number, r.status
                     FROM payments p JOIN finance_payment_reviews r ON r.payment_id=p.id
                     WHERE p.id=? FOR UPDATE',
                    [$award['payment_id']]
                );
                if (!$payment || $payment['status'] !== 'Approved') {
                    throw new RuntimeException('The scholarship payment is not in a posted state.');
                }
                $before['reference_number'] = $payment['reference_number'];
                $allocated = $this->db->queryOne(
                    'SELECT COALESCE(SUM(amount),0) AS total FROM finance_payment_allocations WHERE payment_id=?',
                    [$award['payment_id']]
                );
                $credit = $this->db->queryOne(
                    'SELECT id, applied_amount FROM finance_student_credits WHERE source_payment_id=? FOR UPDATE',
                    [$award['payment_id']]
                );
                $newUnappliedCents = $amountCents - $this->amountCents($allocated['total'] ?? 0);
                if ($credit && $this->amountCents($credit['applied_amount']) > $newUnappliedCents) {
                    $this->reverseCreditApplications(
                        (int)$credit['id'],
                        $userId,
                        'Credit applications reversed to edit scholarship.'
                    );
                }
                $this->editPayment((int)$award['payment_id'], [
                    'amount' => $this->decimal($amountCents),
                    'payment_date' => $awardDate,
                    'payment_method' => 'Scholarship',
                    'reference_number' => $reference,
                    'notes' => 'Paid scholarship from ' . $payerName . ': ' . $description,
                ], $userId);
                $this->db->execute(
                    'UPDATE finance_scholarship_awards
                     SET payer_name=?, description=?, amount=?, award_date=? WHERE id=? AND status=\'Approved\'',
                    [$payerName, $description, $this->decimal($amountCents), $awardDate, $awardId]
                );
                $after = [
                    'amount' => $this->decimal($amountCents),
                    'award_date' => $awardDate,
                    'payer_name' => $payerName,
                    'reference_number' => $reference === '' ? null : $reference,
                    'description' => $description,
                ];
            } elseif ($award['scholarship_type'] === 'Free') {
                if ($payerName !== '' || $reference !== '' || !$award['adjustment_id']) {
                    throw new RuntimeException('Free scholarship records do not support payer or payment-reference details.');
                }
                $adjustment = $this->db->queryOne(
                    'SELECT * FROM finance_adjustments WHERE id=? FOR UPDATE',
                    [$award['adjustment_id']]
                );
                if (!$adjustment || $adjustment['status'] !== 'Approved') {
                    throw new RuntimeException('The scholarship fee adjustment is not in a posted state.');
                }
                $oldAmountCents = $this->amountCents($adjustment['amount']);
                $newTotalCents = $this->amountCents($invoice['total_amount']) + $oldAmountCents - $amountCents;
                if ($newTotalCents < $this->amountCents($invoice['paid_amount'])) {
                    throw new RuntimeException('The edited scholarship cannot reduce the invoice below payments already applied.');
                }

                $this->reverseJournal('Adjustment', (int)$adjustment['id'], $userId, 'Reversal of edited scholarship adjustment');
                $this->db->execute(
                    "UPDATE finance_adjustments
                     SET status='Reversed', decided_by=?, decided_at=NOW(), decision_notes=?
                     WHERE id=? AND status='Approved'",
                    [$userId, 'Replaced by an edited scholarship award.', $adjustment['id']]
                );
                $this->db->execute(
                    'INSERT INTO invoice_items (tenant_id, invoice_id, description, amount) VALUES (?, ?, ?, ?)',
                    [
                        $this->tenantManager->tenantId(),
                        $award['invoice_id'],
                        'Reversal of Scholarship: ' . $adjustment['description'],
                        $this->decimal($oldAmountCents),
                    ]
                );
                $this->audit($userId, 'Adjustment', (int)$adjustment['id'], 'Reversed', [
                    'status' => 'Approved',
                    'amount' => $adjustment['amount'],
                ], ['status' => 'Reversed', 'reason' => 'Replaced by an edited scholarship award.']);

                $negativeAmount = $this->decimal(-$amountCents);
                $this->db->execute(
                    'INSERT INTO invoice_items (tenant_id, invoice_id, description, amount) VALUES (?, ?, ?, ?)',
                    [$this->tenantManager->tenantId(), $award['invoice_id'], 'Scholarship: ' . $description, $negativeAmount]
                );
                $invoiceItemId = (int)$this->db->lastInsertId();
                $this->db->execute(
                    "INSERT INTO finance_adjustments
                        (invoice_id, adjustment_type, description, amount, status, invoice_item_id,
                         requested_by, decided_by, decided_at, decision_notes)
                     VALUES (?, 'Scholarship', ?, ?, 'Approved', ?, ?, ?, NOW(), ?)",
                    [
                        $award['invoice_id'],
                        $description,
                        $this->decimal($amountCents),
                        $invoiceItemId,
                        $userId,
                        $userId,
                        'Posted directly as an edited scholarship award.',
                    ]
                );
                $newAdjustmentId = (int)$this->db->lastInsertId();
                $this->postJournal('Adjustment', $newAdjustmentId, 'Original', date('Y-m-d'), 'Scholarship adjustment: ' . $description, $userId, [
                    ['code' => '4000', 'debit' => $this->decimal($amountCents), 'credit' => '0.00'],
                    ['code' => '1100', 'debit' => '0.00', 'credit' => $this->decimal($amountCents)],
                ]);
                $this->db->execute(
                    'UPDATE invoices SET total_amount=? WHERE id=? AND tenant_id=?',
                    [$this->decimal($newTotalCents), $invoice['id'], $this->tenantManager->tenantId()]
                );
                $this->db->execute(
                    'UPDATE finance_scholarship_awards
                     SET adjustment_id=?, description=?, amount=?, award_date=? WHERE id=? AND status=\'Approved\'',
                    [$newAdjustmentId, $description, $this->decimal($amountCents), $awardDate, $awardId]
                );
                $this->audit($userId, 'Adjustment', $newAdjustmentId, 'Posted', null, [
                    'invoice_id' => (int)$invoice['id'],
                    'type' => 'Scholarship',
                    'amount' => $this->decimal($amountCents),
                ]);
                $this->refreshInvoiceStatus((int)$invoice['id']);
                $after = [
                    'amount' => $this->decimal($amountCents),
                    'award_date' => $awardDate,
                    'payer_name' => null,
                    'description' => $description,
                    'adjustment_id' => $newAdjustmentId,
                ];
            } else {
                throw new RuntimeException('This scholarship type cannot be edited.');
            }
            $this->audit($userId, 'Scholarship', $awardId, 'Edited', $before, $after);
        });
    }

    public function reverseScholarship(int $awardId, int $userId, string $reason): void
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 500) {
            throw new RuntimeException('Enter a reason of up to 500 characters to reverse this scholarship.');
        }

        $this->transaction(function () use ($awardId, $userId, $reason): void {
            $award = $this->db->queryOne(
                'SELECT a.* FROM finance_scholarship_awards a
                 JOIN invoices i ON i.id=a.invoice_id
                 WHERE a.id=? AND i.tenant_id=? FOR UPDATE',
                [$awardId, $this->tenantManager->tenantId()]
            );
            if (!$award || $award['status'] !== 'Approved') {
                throw new RuntimeException('Only posted scholarships can be reversed.');
            }
            $before = [
                'status' => 'Approved',
                'type' => $award['scholarship_type'],
                'amount' => $award['amount'],
                'invoice_id' => (int)$award['invoice_id'],
            ];

            if ($award['scholarship_type'] === 'Paid') {
                if (!$award['payment_id']) {
                    throw new RuntimeException('The scholarship payment record is missing.');
                }
                $credit = $this->db->queryOne(
                    'SELECT id, applied_amount FROM finance_student_credits WHERE source_payment_id=? FOR UPDATE',
                    [$award['payment_id']]
                );
                if ($credit && $this->amountCents($credit['applied_amount']) > 0) {
                    $this->reverseCreditApplications(
                        (int)$credit['id'],
                        $userId,
                        $reason
                    );
                }
                $this->reversePayment((int)$award['payment_id'], $userId, $reason, true);
            } elseif ($award['scholarship_type'] === 'Free') {
                if (!$award['adjustment_id']) {
                    throw new RuntimeException('The scholarship fee adjustment record is missing.');
                }
                $adjustment = $this->db->queryOne(
                    'SELECT * FROM finance_adjustments WHERE id=? FOR UPDATE',
                    [$award['adjustment_id']]
                );
                $invoice = $this->db->queryOne(
                    'SELECT id, total_amount, status FROM invoices WHERE id=? AND tenant_id=? FOR UPDATE',
                    [$award['invoice_id'], $this->tenantManager->tenantId()]
                );
                if (!$adjustment || $adjustment['status'] !== 'Approved' || !$invoice || $invoice['status'] === 'Cancelled') {
                    throw new RuntimeException('The scholarship adjustment or invoice is no longer in a reversible state.');
                }
                $this->reverseJournal('Adjustment', (int)$adjustment['id'], $userId, 'Reversal of scholarship adjustment');
                $this->db->execute(
                    "UPDATE finance_adjustments
                     SET status='Reversed', decided_by=?, decided_at=NOW(), decision_notes=?
                     WHERE id=? AND status='Approved'",
                    [$userId, $reason, $adjustment['id']]
                );
                $this->db->execute(
                    'INSERT INTO invoice_items (tenant_id, invoice_id, description, amount) VALUES (?, ?, ?, ?)',
                    [
                        $this->tenantManager->tenantId(),
                        $invoice['id'],
                        'Reversal of Scholarship: ' . $adjustment['description'],
                        $adjustment['amount'],
                    ]
                );
                $this->db->execute(
                    'UPDATE invoices SET total_amount=total_amount+? WHERE id=? AND tenant_id=?',
                    [$adjustment['amount'], $invoice['id'], $this->tenantManager->tenantId()]
                );
                $this->db->execute(
                    "UPDATE finance_scholarship_awards
                     SET status='Reversed', decided_by=?, decided_at=NOW() WHERE id=? AND status='Approved'",
                    [$userId, $awardId]
                );
                $this->refreshInvoiceStatus((int)$invoice['id']);
                $this->audit($userId, 'Adjustment', (int)$adjustment['id'], 'Reversed', [
                    'status' => 'Approved',
                    'amount' => $adjustment['amount'],
                ], ['status' => 'Reversed', 'reason' => $reason]);
            } else {
                throw new RuntimeException('This scholarship type cannot be reversed.');
            }

            $this->audit($userId, 'Scholarship', $awardId, 'Reversed', $before, [
                'status' => 'Reversed',
                'reason' => $reason,
            ]);
        });
    }

    public function decideAdjustment(int $adjustmentId, int $reviewerId, string $decision, string $notes = '', bool $allowSelfApproval = false): array
    {
        if (!in_array($decision, ['approve', 'reject'], true) || mb_strlen($notes) > 500) {
            throw new RuntimeException('Choose a valid decision and enter no more than 500 characters of notes.');
        }

        return $this->transaction(function () use ($adjustmentId, $reviewerId, $decision, $notes, $allowSelfApproval): array {
            $adjustment = $this->db->queryOne(
                'SELECT a.*, i.total_amount, i.paid_amount, i.status AS invoice_status
                 FROM finance_adjustments a JOIN invoices i ON i.id=a.invoice_id
             WHERE a.id=? AND i.tenant_id=? FOR UPDATE',
            [$adjustmentId, $this->tenantManager->tenantId()]
            );
            if (!$adjustment || $adjustment['status'] !== 'Pending') {
                throw new RuntimeException('This adjustment is no longer awaiting approval.');
            }
            if (!$allowSelfApproval && (int)$adjustment['requested_by'] === $reviewerId) {
                throw new RuntimeException('A user cannot approve their own adjustment request.');
            }

            if ($decision === 'approve') {
                $remaining = $this->amountCents($adjustment['total_amount']) - $this->amountCents($adjustment['amount']);
                if ($adjustment['invoice_status'] === 'Cancelled' || $remaining < $this->amountCents($adjustment['paid_amount'])) {
                    throw new RuntimeException('This adjustment would make the invoice total lower than payments already applied.');
                }
                $negativeAmount = $this->decimal(-$this->amountCents($adjustment['amount']));
                $this->db->execute(
                    'INSERT INTO invoice_items (tenant_id, invoice_id, description, amount) VALUES (?, ?, ?, ?)',
                    [$this->tenantManager->tenantId(), $adjustment['invoice_id'], $adjustment['adjustment_type'] . ': ' . $adjustment['description'], $negativeAmount]
                );
                $itemId = (int)$this->db->lastInsertId();
                $adjustmentAmount = $this->decimal($this->amountCents($adjustment['amount']));
                $this->postJournal('Adjustment', $adjustmentId, 'Original', date('Y-m-d'), 'Invoice adjustment: ' . $adjustment['description'], $reviewerId, [
                    ['code' => '4000', 'debit' => $adjustmentAmount, 'credit' => '0.00'],
                    ['code' => '1100', 'debit' => '0.00', 'credit' => $adjustmentAmount],
                ]);
                $this->db->execute(
                    "UPDATE finance_adjustments
                     SET status='Approved', invoice_item_id=?, decided_by=?, decided_at=NOW(), decision_notes=?
                     WHERE id=?",
                    [$itemId, $reviewerId, $notes === '' ? null : $notes, $adjustmentId]
                );
                $this->db->execute(
                    "UPDATE finance_scholarship_awards SET status='Approved', decided_by=?, decided_at=NOW()
                     WHERE adjustment_id=? AND status='Pending'",
                    [$reviewerId, $adjustmentId]
                );
                $this->db->execute(
                    'UPDATE invoices SET total_amount=total_amount-? WHERE id=? AND tenant_id=?',
                    [$this->decimal($this->amountCents($adjustment['amount'])), $adjustment['invoice_id'], $this->tenantManager->tenantId()]
                );
                $this->refreshInvoiceStatus((int)$adjustment['invoice_id']);
            } else {
                $this->db->execute(
                    "UPDATE finance_adjustments
                     SET status='Rejected', decided_by=?, decided_at=NOW(), decision_notes=?
                     WHERE id=?",
                    [$reviewerId, $notes === '' ? null : $notes, $adjustmentId]
                );
                $this->db->execute(
                    "UPDATE finance_scholarship_awards SET status='Rejected', decided_by=?, decided_at=NOW()
                     WHERE adjustment_id=? AND status='Pending'",
                    [$reviewerId, $adjustmentId]
                );
            }

            $this->audit($reviewerId, 'Adjustment', $adjustmentId, $decision === 'approve' ? 'Approved' : 'Rejected', [
                'status' => 'Pending',
            ], ['status' => $decision === 'approve' ? 'Approved' : 'Rejected', 'notes' => $notes]);
            return [
                'status' => $decision === 'approve' ? 'Approved' : 'Rejected',
                'invoice_id' => (int)$adjustment['invoice_id'],
            ];
        });
    }

    public function requestInvoiceCancellation(int $invoiceId, string $reason, int $userId): int
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 500) {
            throw new RuntimeException('Enter a cancellation reason of up to 500 characters.');
        }

        return $this->transaction(function () use ($invoiceId, $reason, $userId): int {
            $invoice = $this->db->queryOne(
                'SELECT id, status, paid_amount FROM invoices WHERE id=? AND tenant_id=? FOR UPDATE',
                [$invoiceId, $this->tenantManager->tenantId()]
            );
            if (!$invoice || $invoice['status'] === 'Cancelled' || $this->amountCents($invoice['paid_amount']) > 0) {
                throw new RuntimeException('Only invoices with no applied payments can be cancelled.');
            }
            if ($this->db->queryOne(
                "SELECT id FROM finance_invoice_cancellations WHERE invoice_id=? AND status='Pending'",
                [$invoiceId]
            )) {
                throw new RuntimeException('A cancellation request is already awaiting approval.');
            }
            $this->db->execute(
                "INSERT INTO finance_invoice_cancellations (invoice_id, reason, status, requested_by)
                 VALUES (?, ?, 'Pending', ?)",
                [$invoiceId, $reason, $userId]
            );
            $id = (int)$this->db->lastInsertId();
            $this->audit($userId, 'InvoiceCancellation', $id, 'Submitted', null, ['invoice_id' => $invoiceId, 'reason' => $reason]);
            return $id;
        });
    }

    public function decideInvoiceCancellation(int $requestId, int $reviewerId, string $decision, string $notes = ''): array
    {
        if (!in_array($decision, ['approve', 'reject'], true) || mb_strlen($notes) > 500) {
            throw new RuntimeException('Choose a valid decision and enter no more than 500 characters of notes.');
        }

        return $this->transaction(function () use ($requestId, $reviewerId, $decision, $notes): array {
            $request = $this->db->queryOne(
                'SELECT c.*, i.status AS invoice_status, i.paid_amount
                 FROM finance_invoice_cancellations c JOIN invoices i ON i.id=c.invoice_id
                 WHERE c.id=? AND i.tenant_id=? FOR UPDATE',
                [$requestId, $this->tenantManager->tenantId()]
            );
            if (!$request || $request['status'] !== 'Pending') {
                throw new RuntimeException('This cancellation request is no longer awaiting approval.');
            }
            if ((int)$request['requested_by'] === $reviewerId) {
                throw new RuntimeException('A user cannot approve their own cancellation request.');
            }

            if ($decision === 'approve') {
                if ($request['invoice_status'] === 'Cancelled' || $this->amountCents($request['paid_amount']) > 0) {
                    throw new RuntimeException('The invoice has changed and can no longer be cancelled.');
                }
                $this->db->execute(
                    "UPDATE invoices SET status='Cancelled' WHERE id=? AND tenant_id=?",
                    [$request['invoice_id'], $this->tenantManager->tenantId()]
                );
                $invoiceItems = $this->db->query(
                    'SELECT id FROM invoice_items WHERE invoice_id=? AND tenant_id=?',
                    [$request['invoice_id'], $this->tenantManager->tenantId()]
                );
                foreach ($invoiceItems as $invoiceItem) {
                    $posted = $this->db->queryOne(
                        "SELECT id FROM finance_journal_entries WHERE source_type='InvoiceItem' AND source_id=? AND entry_kind='Original' AND tenant_id=?",
                        [$invoiceItem['id'], $this->tenantManager->tenantId()]
                    );
                    if ($posted) {
                        $this->reverseJournal('InvoiceItem', (int)$invoiceItem['id'], $reviewerId, 'Reversal of cancelled invoice item');
                    }
                }
                $this->db->execute(
                    "UPDATE finance_invoice_fee_structures SET status='Cancelled' WHERE invoice_id=?",
                    [$request['invoice_id']]
                );
            }
            $this->db->execute(
                'UPDATE finance_invoice_cancellations
                 SET status=?, decided_by=?, decided_at=NOW(), decision_notes=? WHERE id=?',
                [$decision === 'approve' ? 'Approved' : 'Rejected', $reviewerId, $notes === '' ? null : $notes, $requestId]
            );
            $this->audit($reviewerId, 'InvoiceCancellation', $requestId, $decision === 'approve' ? 'Approved' : 'Rejected', [
                'status' => 'Pending',
            ], ['status' => $decision === 'approve' ? 'Approved' : 'Rejected', 'notes' => $notes]);
            return ['status' => $decision === 'approve' ? 'Approved' : 'Rejected', 'invoice_id' => (int)$request['invoice_id']];
        });
    }

    public function getInvoices(string $search, string $status, int $page, ?string $parentEmail = null): array
    {
        $this->refreshOverdueInvoices();
        $where = ['i.tenant_id=?'];
        $params = [$this->tenantManager->tenantId()];
        if ($search !== '') {
            $where[] = "(s.first_name LIKE ? OR s.last_name LIKE ? OR s.admission_number LIKE ? OR i.invoice_number LIKE ?)";
            array_push($params, "%{$search}%", "%{$search}%", "%{$search}%", "%{$search}%");
        }
        if ($status !== '' && in_array($status, ['Unpaid', 'Partial', 'Partially Paid', 'Paid', 'Overdue', 'Waived', 'Cancelled'], true)) {
            $where[] = 'i.status=?';
            $params[] = $status;
        }
        if ($parentEmail !== null) {
            $where[] = '(LOWER(s.father_email)=LOWER(?) OR LOWER(s.mother_email)=LOWER(?) OR LOWER(s.guardian_email)=LOWER(?))';
            array_push($params, $parentEmail, $parentEmail, $parentEmail);
        }
        $condition = implode(' AND ', $where);
        $limit = 20;
        $offset = (max(1, $page) - 1) * $limit;
        $total = (int)($this->db->queryOne(
            "SELECT COUNT(*) AS c FROM invoices i JOIN students s ON s.id=i.student_id AND s.tenant_id=i.tenant_id WHERE {$condition}",
            $params
        )['c'] ?? 0);
        $invoices = $this->db->query(
            "SELECT i.*, s.first_name, s.last_name, s.admission_number,
                    CONCAT_WS(' ', g.name, st.name) AS class_name
             FROM invoices i
             JOIN students s ON s.id=i.student_id AND s.tenant_id=i.tenant_id
             LEFT JOIN streams st ON st.id=s.stream_id AND st.tenant_id=s.tenant_id
             LEFT JOIN grades g ON g.id=s.grade_id AND g.tenant_id=s.tenant_id
             WHERE {$condition}
             ORDER BY i.created_at DESC, i.id DESC LIMIT {$limit} OFFSET {$offset}",
            $params
        );
        $summaryCondition = $parentEmail === null
            ? ' WHERE i.tenant_id=?'
            : ' WHERE i.tenant_id=? AND (s.father_email=? OR s.mother_email=? OR s.guardian_email=?)';
        $summaryParams = $parentEmail === null
            ? [$this->tenantManager->tenantId()]
            : [$this->tenantManager->tenantId(), $parentEmail, $parentEmail, $parentEmail];
        $summary = $this->db->queryOne(
            'SELECT COALESCE(SUM(i.total_amount),0) billed,
                    COALESCE(SUM(i.paid_amount),0) paid,
                    COALESCE(SUM(i.balance),0) balance
             FROM invoices i JOIN students s ON s.id=i.student_id AND s.tenant_id=i.tenant_id' . $summaryCondition
                . " AND i.status<>'Cancelled'",
            $summaryParams
        );
        return [
            'invoices' => $invoices,
            'summary' => $summary ?? ['billed' => 0, 'paid' => 0, 'balance' => 0],
            'total' => $total,
            'total_pages' => (int)ceil($total / $limit),
        ];
    }

    public function getInvoice(int $invoiceId, ?string $parentEmail = null): ?array
    {
        $this->refreshOverdueInvoices();
        $scopeSql = ' AND i.tenant_id=?';
        $params = [$invoiceId, $this->tenantManager->tenantId()];
        if ($parentEmail !== null) {
            $scopeSql .= ' AND (LOWER(s.father_email)=LOWER(?) OR LOWER(s.mother_email)=LOWER(?) OR LOWER(s.guardian_email)=LOWER(?))';
            array_push($params, $parentEmail, $parentEmail, $parentEmail);
        }
        $invoice = $this->db->queryOne(
            "SELECT i.*, s.first_name, s.last_name, s.admission_number, s.father_phone, s.mother_phone, s.guardian_phone,
                    s.father_email, s.mother_email, s.guardian_email, CONCAT_WS(' ', g.name, st.name) AS class_name
             FROM invoices i
             JOIN students s ON s.id=i.student_id AND s.tenant_id=i.tenant_id
             LEFT JOIN grades g ON g.id=s.grade_id AND g.tenant_id=s.tenant_id
             LEFT JOIN streams st ON st.id=s.stream_id AND st.tenant_id=s.tenant_id
             WHERE i.id=?{$scopeSql}",
            $params
        );
        if (!$invoice) {
            return null;
        }
        $invoice['items'] = $this->db->query(
            'SELECT id, description, amount FROM invoice_items WHERE invoice_id=? ORDER BY id',
            [$invoiceId]
        );
        $invoice['payments'] = $this->db->query(
            'SELECT p.*, r.status AS approval_status, r.requested_by
             FROM payments p
             LEFT JOIN finance_payment_reviews r ON r.payment_id=p.id
             WHERE p.invoice_id=? ORDER BY p.created_at DESC',
            [$invoiceId]
        );
        $invoice['adjustments'] = $this->db->query(
            'SELECT adjustment_type, description, amount, status, requested_at FROM finance_adjustments
             WHERE invoice_id=? ORDER BY requested_at DESC',
            [$invoiceId]
        );
        $invoice['has_pending_cancellation'] = (bool)$this->db->queryOne(
            "SELECT id FROM finance_invoice_cancellations WHERE invoice_id=? AND status='Pending'",
            [$invoiceId]
        );
        return $invoice;
    }

    public function getStudents(string $search = '', ?string $parentEmail = null, ?int $gradeId = null, ?int $streamId = null, string $balanceFilter = '', array $allowedStreamIds = [], ?int $categoryId = null): array
    {
        $where = ['s.tenant_id=?', 's.deleted_at IS NULL'];
        $params = [$this->tenantManager->tenantId()];
        if ($search !== '') {
            $where[] = '(s.first_name LIKE ? OR s.middle_name LIKE ? OR s.last_name LIKE ? OR s.admission_number LIKE ? OR CONCAT_WS(" ",s.first_name,s.middle_name,s.last_name) LIKE ?)';
            array_push($params, "%{$search}%", "%{$search}%", "%{$search}%", "%{$search}%", "%{$search}%");
        }
        if ($gradeId !== null && $gradeId > 0) {
            $where[] = 's.grade_id=?';
            $params[] = $gradeId;
        }
        if ($streamId !== null && $streamId > 0) {
            $where[] = 's.stream_id=?';
            $params[] = $streamId;
        }
        if ($categoryId !== null && $categoryId > 0) {
            $where[] = 'a.category_id=?';
            $params[] = $categoryId;
        }
        if ($allowedStreamIds) {
            $allowedStreamIds = array_values(array_unique(array_filter(array_map('intval', $allowedStreamIds), static fn(int $id): bool => $id > 0)));
            if (!$allowedStreamIds) return [];
            $where[] = 's.stream_id IN (' . implode(',', array_fill(0, count($allowedStreamIds), '?')) . ')';
            array_push($params, ...$allowedStreamIds);
        }
        if ($parentEmail !== null) {
            $where[] = '(LOWER(s.father_email)=LOWER(?) OR LOWER(s.mother_email)=LOWER(?) OR LOWER(s.guardian_email)=LOWER(?))';
            array_push($params, $parentEmail, $parentEmail, $parentEmail);
        }
        return $this->db->query(
            'SELECT s.id, s.grade_id, s.stream_id, s.first_name, s.middle_name, s.last_name, s.admission_number, g.name AS grade_name, st.name AS stream_name,
                    a.category_id,
                    c.name AS category_name, COALESCE(SUM(i.paid_amount),0) AS paid_amount,
                    COALESCE(SUM(i.balance),0) AS outstanding,
                    MIN(CASE WHEN i.balance>0 THEN i.id END) AS open_invoice_id
             FROM students s
             LEFT JOIN grades g ON g.id=s.grade_id AND g.tenant_id=s.tenant_id
             LEFT JOIN streams st ON st.id=s.stream_id AND st.tenant_id=s.tenant_id
             LEFT JOIN finance_student_category_assignments a ON a.student_id=s.id
             LEFT JOIN finance_student_categories c ON c.id=a.category_id
             LEFT JOIN invoices i ON i.student_id=s.id AND i.tenant_id=s.tenant_id AND i.status<>\'Cancelled\'
             WHERE ' . implode(' AND ', $where) . '
             GROUP BY s.id, s.grade_id, s.stream_id, s.first_name, s.middle_name, s.last_name, s.admission_number, g.name, st.name, a.category_id, c.name
             HAVING (?=\'\' OR (?=\'balance\' AND outstanding>0) OR (?=\'clear\' AND outstanding<=0))
             ORDER BY g.level, st.name, s.last_name, s.first_name LIMIT 500',
            array_merge($params, [$balanceFilter, $balanceFilter, $balanceFilter])
        );
    }

    public function getStudentAccount(int $studentId, ?string $parentEmail = null): ?array
    {
        $scopeSql = ' AND s.tenant_id=?';
        $params = [$studentId, $this->tenantManager->tenantId()];
        if ($parentEmail !== null) {
            $scopeSql .= ' AND (LOWER(s.father_email)=LOWER(?) OR LOWER(s.mother_email)=LOWER(?) OR LOWER(s.guardian_email)=LOWER(?))';
            array_push($params, $parentEmail, $parentEmail, $parentEmail);
        }
        $student = $this->db->queryOne(
            "SELECT s.id, s.stream_id, s.first_name, s.last_name, s.admission_number, s.father_email, s.mother_email, s.guardian_email,
                    CONCAT_WS(' ', g.name, st.name) AS class_name, c.name AS category_name
             FROM students s
             LEFT JOIN grades g ON g.id=s.grade_id AND g.tenant_id=s.tenant_id
             LEFT JOIN streams st ON st.id=s.stream_id AND st.tenant_id=s.tenant_id
             LEFT JOIN finance_student_category_assignments a ON a.student_id=s.id
             LEFT JOIN finance_student_categories c ON c.id=a.category_id
             WHERE s.id=? AND s.deleted_at IS NULL{$scopeSql}",
            $params
        );
        if (!$student) {
            return null;
        }
        $invoices = $this->db->query(
            "SELECT id, invoice_number, academic_year, term, total_amount, paid_amount, balance, status, due_date, created_at
             FROM invoices WHERE student_id=? AND tenant_id=? ORDER BY created_at DESC, id DESC",
            [$studentId, $this->tenantManager->tenantId()]
        );
        $payments = $this->db->query(
            "SELECT p.id, p.receipt_number, p.invoice_id, i.invoice_number, p.amount, p.payment_method,
                    p.reference_number, p.payment_date, r.status AS approval_status
             FROM payments p
             JOIN invoices i ON i.id=p.invoice_id AND i.tenant_id=p.tenant_id
             LEFT JOIN finance_payment_reviews r ON r.payment_id=p.id
             WHERE p.student_id=? AND p.tenant_id=? ORDER BY p.payment_date DESC, p.id DESC",
            [$studentId, $this->tenantManager->tenantId()]
        );
        $credits = $this->db->query(
            "SELECT id, amount, applied_amount, status, created_at
             FROM finance_student_credits WHERE student_id=? ORDER BY created_at DESC, id DESC",
            [$studentId]
        );
        $creditBalance = (float)($this->db->queryOne(
            "SELECT COALESCE(SUM(amount-applied_amount),0) AS balance
             FROM finance_student_credits WHERE student_id=? AND status<>'Reversed'",
            [$studentId]
        )['balance'] ?? 0);
        return compact('student', 'invoices', 'payments', 'credits', 'creditBalance');
    }

    public function getApprovalQueue(): array
    {
        $tenantId = $this->tenantManager->tenantId();
        return [
            'payments' => $this->db->query(
                "SELECT p.id, p.amount, p.payment_method, p.reference_number, p.payment_date, p.receipt_number,
                        r.requested_by, i.id AS invoice_id, i.invoice_number,
                        s.first_name, s.last_name, s.admission_number, r.requested_at,
                        CONCAT_WS(' ', u.first_name, u.last_name) AS requested_by_name
                 FROM payments p
                 JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Pending'
                 JOIN invoices i ON i.id=p.invoice_id AND i.tenant_id=p.tenant_id
                 JOIN students s ON s.id=p.student_id AND s.tenant_id=p.tenant_id
                 LEFT JOIN users u ON u.id=r.requested_by AND u.tenant_id=p.tenant_id
                 WHERE p.tenant_id=?
                 ORDER BY r.requested_at"
                , [$tenantId]
            ),
            'adjustments' => $this->db->query(
                "SELECT a.id, a.adjustment_type, a.description, a.amount, a.requested_at, a.requested_by,
                        i.id AS invoice_id, i.invoice_number, s.first_name, s.last_name, s.admission_number,
                        CONCAT_WS(' ', u.first_name, u.last_name) AS requested_by_name
                 FROM finance_adjustments a
                 JOIN invoices i ON i.id=a.invoice_id
                 JOIN students s ON s.id=i.student_id AND s.tenant_id=i.tenant_id
                 LEFT JOIN users u ON u.id=a.requested_by AND u.tenant_id=i.tenant_id
                 WHERE a.status='Pending' AND i.tenant_id=? ORDER BY a.requested_at",
                [$tenantId]
            ),
            'cancellations' => $this->db->query(
                "SELECT c.id, c.reason, c.requested_at, c.requested_by, i.id AS invoice_id, i.invoice_number,
                        s.first_name, s.last_name, s.admission_number,
                        CONCAT_WS(' ', u.first_name, u.last_name) AS requested_by_name
                 FROM finance_invoice_cancellations c
                 JOIN invoices i ON i.id=c.invoice_id
                 JOIN students s ON s.id=i.student_id AND s.tenant_id=i.tenant_id
                 LEFT JOIN users u ON u.id=c.requested_by AND u.tenant_id=i.tenant_id
                 WHERE c.status='Pending' AND i.tenant_id=? ORDER BY c.requested_at",
                [$tenantId]
            ),
            'reversiblePayments' => $this->db->query(
                "SELECT p.id, p.amount, p.payment_method, p.reference_number, p.payment_date,
                        p.receipt_number, p.received_by, r.requested_by, i.id AS invoice_id, i.invoice_number,
                        s.first_name, s.last_name, s.admission_number
                 FROM payments p
                 JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Approved'
                 JOIN invoices i ON i.id=p.invoice_id AND i.tenant_id=p.tenant_id
                 JOIN students s ON s.id=p.student_id AND s.tenant_id=p.tenant_id
                 WHERE p.tenant_id=?
                 ORDER BY p.created_at DESC LIMIT 50",
                [$tenantId]
            ),
        ];
    }

    public function getReportData(int $year): array
    {
        $this->refreshOverdueInvoices();
        $year = max(2000, min(2100, $year));
        $tenantId = $this->tenantManager->tenantId();
        $paymentsScope = "FROM payments p
                          JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Approved'";
        $monthly = $this->db->query(
            "SELECT DATE_FORMAT(p.payment_date,'%b') AS month, DATE_FORMAT(p.payment_date,'%Y-%m') AS sort_key,
                    COALESCE(SUM(p.amount),0) AS collected
             {$paymentsScope}
             WHERE p.tenant_id=? AND YEAR(p.payment_date)=? GROUP BY sort_key, month ORDER BY sort_key",
            [$tenantId, $year]
        );
        $expenses = $this->db->query(
            "SELECT DATE_FORMAT(expense_date,'%b') AS month, DATE_FORMAT(expense_date,'%Y-%m') AS sort_key,
                    COALESCE(SUM(amount),0) AS amount
             FROM expenses WHERE tenant_id=? AND YEAR(expense_date)=? AND status='Posted' GROUP BY sort_key, month ORDER BY sort_key",
            [$tenantId, $year]
        );
        $totals = $this->db->queryOne(
            "SELECT COALESCE(SUM(total_amount),0) AS billed, COALESCE(SUM(paid_amount),0) AS settled
             FROM invoices WHERE tenant_id=? AND status<>'Cancelled'",
            [$tenantId]
        );
        $collectedTotal = $this->db->queryOne(
            "SELECT COALESCE(SUM(p.amount),0) AS total {$paymentsScope} WHERE p.tenant_id=? AND YEAR(p.payment_date)=?",
            [$tenantId, $year]
        );
        $currentMonthCollected = (float)($this->db->queryOne(
            "SELECT COALESCE(SUM(p.amount),0) AS total {$paymentsScope}
             WHERE p.tenant_id=? AND p.payment_date=CURDATE()",
            [$tenantId]
        )['total'] ?? 0);
        $byMethod = $this->db->query(
            "SELECT p.payment_method, COALESCE(SUM(p.amount),0) AS total {$paymentsScope}
             WHERE p.tenant_id=? AND YEAR(p.payment_date)=? GROUP BY p.payment_method ORDER BY total DESC",
            [$tenantId, $year]
        );
        $classAnalysis = $this->db->query(
            "SELECT g.level AS grade_level, g.name AS grade_name, st.name AS stream_name,
                    COALESCE(SUM(i.total_amount),0) AS billed,
                    COALESCE(SUM(i.paid_amount),0) AS settled,
                    COALESCE(SUM(i.balance),0) AS outstanding
             FROM invoices i
             JOIN students s ON s.id=i.student_id AND s.tenant_id=i.tenant_id
             LEFT JOIN grades g ON g.id=s.grade_id AND g.tenant_id=s.tenant_id
             LEFT JOIN streams st ON st.id=s.stream_id AND st.tenant_id=s.tenant_id
             WHERE i.tenant_id=? AND i.status<>'Cancelled' AND LEFT(i.academic_year,4)=?
             GROUP BY g.id, g.level, g.name, st.id, st.name ORDER BY grade_level, st.name",
            [$tenantId, (string)$year]
        );
        $cashiers = $this->db->query(
            "SELECT CONCAT_WS(' ', u.first_name, u.last_name) AS cashier,
                    COUNT(p.id) AS payment_count, COALESCE(SUM(p.amount),0) AS total
             {$paymentsScope}
             LEFT JOIN users u ON u.id=p.received_by AND u.tenant_id=p.tenant_id
             WHERE p.tenant_id=? AND YEAR(p.payment_date)=? GROUP BY u.id, u.first_name, u.last_name
             ORDER BY total DESC",
            [$tenantId, $year]
        );
        $adjustments = $this->db->query(
            "SELECT a.adjustment_type, a.status, COUNT(*) AS record_count, COALESCE(SUM(a.amount),0) AS total
             FROM finance_adjustments a JOIN invoices i ON i.id=a.invoice_id
             WHERE i.tenant_id=? AND YEAR(a.requested_at)=?
               AND a.adjustment_type<>'Scholarship'
               AND NOT EXISTS (
                    SELECT 1 FROM finance_scholarship_awards sa WHERE sa.adjustment_id=a.id
               )
             GROUP BY a.adjustment_type, a.status ORDER BY a.adjustment_type, a.status",
            [$tenantId, $year]
        );
        $scholarships = $this->db->query(
            "SELECT a.scholarship_type, a.status, COUNT(*) AS record_count,
                    COALESCE(SUM(a.amount),0) AS total
             FROM finance_scholarship_awards a JOIN invoices i ON i.id=a.invoice_id
             WHERE i.tenant_id=? AND YEAR(a.award_date)=?
             GROUP BY a.scholarship_type, a.status ORDER BY a.scholarship_type, a.status",
            [$tenantId, $year]
        );
        $scholarshipPayers = $this->db->query(
            "SELECT a.payer_name, COUNT(*) AS award_count, COALESCE(SUM(a.amount),0) AS total
             FROM finance_scholarship_awards a JOIN invoices i ON i.id=a.invoice_id
             WHERE i.tenant_id=? AND YEAR(a.award_date)=? AND a.scholarship_type='Paid'
             GROUP BY a.payer_name ORDER BY total DESC",
            [$tenantId, $year]
        );
        $budgets = $this->getBudgets($year);
        $daily = $this->db->queryOne(
            "SELECT COUNT(p.id) AS count, COALESCE(SUM(p.amount),0) AS amount
             {$paymentsScope} WHERE p.tenant_id=? AND p.payment_date=CURDATE()",
            [$tenantId]
        );
        $billedByYear = $this->db->queryOne(
            "SELECT COALESCE(SUM(total_amount),0) AS amount,
                    COALESCE(SUM(paid_amount),0) AS settled
             FROM invoices
             WHERE tenant_id=? AND status<>'Cancelled' AND LEFT(academic_year,4)=?",
            [$tenantId, (string)$year]
        );
        $billedAmount = (float)($billedByYear['amount'] ?? 0);
        $yearCollected = (float)($collectedTotal['total'] ?? 0);
        $expenseTotal = (float)($this->db->queryOne(
            "SELECT COALESCE(SUM(amount),0) AS total FROM expenses WHERE tenant_id=? AND YEAR(expense_date)=? AND status='Posted'",
            [$tenantId, $year]
        )['total'] ?? 0);
        $creditTotals = $this->db->queryOne(
            "SELECT COALESCE(SUM(amount),0) AS issued,
                    COALESCE(SUM(applied_amount),0) AS applied,
                    COALESCE(SUM(amount-applied_amount),0) AS available
             FROM finance_student_credits c JOIN students s ON s.id=c.student_id
             WHERE s.tenant_id=? AND c.status<>'Reversed'",
            [$tenantId]
        );
        $reconciliation = $this->db->queryOne(
            "SELECT COALESCE(SUM(p.amount),0) AS approved_payments,
                    COALESCE(SUM(
                        CASE WHEN EXISTS (SELECT 1 FROM finance_payment_allocations a WHERE a.payment_id=p.id)
                             THEN (SELECT COALESCE(SUM(a.amount),0) FROM finance_payment_allocations a WHERE a.payment_id=p.id)
                                + COALESCE((SELECT c.amount FROM finance_student_credits c WHERE c.source_payment_id=p.id AND c.status<>'Reversed'),0)
                             ELSE p.amount END
                    ),0) AS accounted
             FROM payments p JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Approved'
             WHERE p.tenant_id=?",
            [$tenantId]
        );
        $summary = [
            'billed' => $billedAmount,
            'collected' => $yearCollected,
            'outstanding' => max(0, $billedAmount - (float)($billedByYear['settled'] ?? 0)),
            'expenses' => $expenseTotal,
            'collection_percent' => $billedAmount > 0 ? round($yearCollected / $billedAmount * 100, 1) : 0,
            'net' => $yearCollected - $expenseTotal,
        ];
        return compact(
            'year',
            'monthly',
            'expenses',
            'totals',
            'currentMonthCollected',
            'byMethod',
            'classAnalysis',
            'cashiers',
            'adjustments',
            'scholarships',
            'scholarshipPayers',
            'budgets',
            'daily',
            'summary',
            'creditTotals',
            'reconciliation'
        );
    }

    private function billStudent(int $studentId, array $feeIds, int $userId): ?int
    {
        if ($feeIds === []) {
            return null;
        }
        $tenantId = $this->tenantManager->tenantId();
        $student = $this->db->queryOne(
            'SELECT s.id, s.grade_id, s.stream_id, a.category_id
             FROM students s
             LEFT JOIN finance_student_category_assignments a ON a.student_id=s.id
             WHERE s.id=? AND s.tenant_id=? AND s.status=\'Active\' AND s.is_active=1 AND s.deleted_at IS NULL
             FOR UPDATE',
            [$studentId, $tenantId]
        );
        if (!$student) {
            return null;
        }
        if ($student['category_id'] === null) {
            $this->db->execute(
                "INSERT INTO finance_student_category_assignments (student_id, category_id)
                 SELECT ?, id FROM finance_student_categories WHERE name='General'
                 ON DUPLICATE KEY UPDATE category_id=VALUES(category_id)",
                [$studentId]
            );
            $student['category_id'] = $this->db->queryOne(
                "SELECT id FROM finance_student_categories WHERE name='General'"
            )['id'] ?? null;
        }

        $feeParams = array_values(array_unique(array_map('intval', $feeIds)));
        $feePlaceholders = implode(',', array_fill(0, count($feeParams), '?'));
        $fees = $this->db->query(
            "SELECT fs.*, t.stream_id AS target_stream_id, t.category_id AS target_category_id, t.due_date
             FROM fee_structures fs
             LEFT JOIN finance_fee_structure_targets t ON t.fee_structure_id=fs.id
             WHERE fs.id IN ({$feePlaceholders}) AND fs.tenant_id=? AND fs.is_active=1
               AND (fs.grade_id IS NULL OR fs.grade_id=?)
               AND (t.fee_structure_id IS NULL OR t.stream_id IS NULL OR t.stream_id=?)
               AND (t.fee_structure_id IS NULL OR t.category_id IS NULL OR t.category_id=?)
             ORDER BY fs.id",
            array_merge($feeParams, [$tenantId, (int)$student['grade_id'], (int)$student['stream_id'], (int)$student['category_id']])
        );
        $newFees = [];
        foreach ($fees as $fee) {
            $existing = $this->db->queryOne(
                "SELECT b.id FROM finance_invoice_fee_structures b
                 JOIN invoices i ON i.id=b.invoice_id
                 WHERE b.student_id=? AND b.fee_structure_id=? AND b.status='Billed'
                   AND i.tenant_id=? AND i.status<>'Cancelled'
                 LIMIT 1",
                [$studentId, $fee['id'], $tenantId]
            );
            if (!$existing) {
                $newFees[] = $fee;
            }
        }
        if ($newFees === []) {
            return null;
        }

        $year = $newFees[0]['academic_year'];
        $term = (int)$newFees[0]['term'];
        $invoice = $this->db->queryOne(
            "SELECT id, total_amount FROM invoices
             WHERE student_id=? AND tenant_id=? AND academic_year=? AND term=?
               AND status IN ('Unpaid','Partial','Partially Paid','Overdue')
             ORDER BY created_at DESC, id DESC LIMIT 1 FOR UPDATE",
            [$studentId, $tenantId, $year, $term]
        );
        if (!$invoice) {
            $dueDates = array_values(array_filter(array_column($newFees, 'due_date')));
            sort($dueDates);
            $dueDate = $dueDates[0] ?? null;
            $this->db->execute(
                "INSERT INTO invoices (tenant_id, invoice_number, student_id, academic_year, term, total_amount, paid_amount, status, due_date, created_by)
                 VALUES (?, ?, ?, ?, ?, 0, 0, 'Unpaid', ?, ?)",
                [$tenantId, $this->newInvoiceNumber(), $studentId, $year, $term, $dueDate, $userId]
            );
            $invoiceId = (int)$this->db->lastInsertId();
            $this->audit($userId, 'Invoice', $invoiceId, 'Created', null, [
                'student_id' => $studentId,
                'academic_year' => $year,
                'term' => $term,
            ]);
        } else {
            $invoiceId = (int)$invoice['id'];
            $dueDates = array_values(array_filter(array_column($newFees, 'due_date')));
            sort($dueDates);
            $dueDate = $dueDates[0] ?? null;
        }

        $addedCents = 0;
        foreach ($newFees as $fee) {
            $amountCents = $this->amountCents($fee['amount']);
            $description = $fee['name'] . ' (' . $fee['fee_type'] . ')';
            $this->db->execute(
                'INSERT INTO invoice_items (tenant_id, invoice_id, description, amount) VALUES (?, ?, ?, ?)',
                [$tenantId, $invoiceId, $description, $this->decimal($amountCents)]
            );
            $itemId = (int)$this->db->lastInsertId();
            $itemAmount = $this->decimal($amountCents);
            $this->postJournal('InvoiceItem', $itemId, 'Original', date('Y-m-d'), 'Fee billing: ' . $fee['name'], $userId, [
                ['code' => '1100', 'debit' => $itemAmount, 'credit' => '0.00'],
                ['code' => '4000', 'debit' => '0.00', 'credit' => $itemAmount],
            ]);
            $this->db->execute(
                "INSERT INTO finance_invoice_fee_structures (student_id, fee_structure_id, invoice_id, invoice_item_id, status)
                 VALUES (?, ?, ?, ?, 'Billed')",
                [$studentId, $fee['id'], $invoiceId, $itemId]
            );
            $addedCents += $amountCents;
            $this->audit($userId, 'InvoiceItem', $itemId, 'Billed', null, [
                'invoice_id' => $invoiceId,
                'fee_structure_id' => (int)$fee['id'],
                'description' => $description,
                'amount' => $this->decimal($amountCents),
            ]);
        }
        $this->db->execute(
            'UPDATE invoices SET total_amount=total_amount+?, due_date=COALESCE(due_date, ?) WHERE id=? AND tenant_id=?',
            [$this->decimal($addedCents), $dueDate, $invoiceId, $tenantId]
        );
        $this->applyAvailableCredit($studentId, $userId);
        $this->refreshInvoiceStatus($invoiceId);
        return $invoiceId;
    }

    private function applyAvailableCredit(int $studentId, int $userId): void
    {
        $credits = $this->db->query(
            "SELECT c.id, c.amount, c.applied_amount
             FROM finance_student_credits c
             JOIN students s ON s.id=c.student_id
             WHERE c.student_id=? AND s.tenant_id=? AND c.status IN ('Available','Partially Applied') AND c.amount>c.applied_amount
             ORDER BY c.id FOR UPDATE",
            [$studentId, $this->tenantManager->tenantId()]
        );
        if (!$credits) {
            return;
        }
        $invoices = $this->db->query(
            "SELECT id, balance FROM invoices
             WHERE student_id=? AND tenant_id=? AND status IN ('Unpaid','Partial','Partially Paid','Overdue') AND balance>0
             ORDER BY due_date IS NULL, due_date, created_at, id FOR UPDATE",
            [$studentId, $this->tenantManager->tenantId()]
        );
        foreach ($credits as $credit) {
            $creditRemaining = $this->amountCents($credit['amount']) - $this->amountCents($credit['applied_amount']);
            foreach ($invoices as &$invoice) {
                if ($creditRemaining <= 0) {
                    break;
                }
                $balance = $this->amountCents($invoice['balance']);
                if ($balance <= 0) {
                    continue;
                }
                $applied = min($creditRemaining, $balance);
                $this->db->execute(
                    'INSERT INTO finance_credit_applications (credit_id, invoice_id, amount, applied_by) VALUES (?, ?, ?, ?)',
                    [$credit['id'], $invoice['id'], $this->decimal($applied), $userId]
                );
                $this->db->execute(
                    'UPDATE invoices SET paid_amount=paid_amount+? WHERE id=? AND tenant_id=?',
                    [$this->decimal($applied), $invoice['id'], $this->tenantManager->tenantId()]
                );
                $this->db->execute(
                    "UPDATE finance_student_credits
                     SET applied_amount=applied_amount+?,
                         status=CASE WHEN amount<=applied_amount+? THEN 'Applied' ELSE 'Partially Applied' END
                     WHERE id=? AND student_id=?",
                    [$this->decimal($applied), $this->decimal($applied), $credit['id'], $studentId]
                );
                $this->audit($userId, 'CreditApplication', (int)$credit['id'], 'Applied', null, [
                    'invoice_id' => (int)$invoice['id'],
                    'amount' => $this->decimal($applied),
                ]);
                $this->refreshInvoiceStatus((int)$invoice['id']);
                $creditRemaining -= $applied;
                $invoice['balance'] = $this->decimal($balance - $applied);
            }
            unset($invoice);
        }
    }

    private function refreshInvoiceStatus(int $invoiceId): void
    {
        $invoice = $this->db->queryOne(
            'SELECT total_amount, paid_amount, due_date, status FROM invoices WHERE id=? AND tenant_id=?',
            [$invoiceId, $this->tenantManager->tenantId()]
        );
        if (!$invoice || $invoice['status'] === 'Cancelled') {
            return;
        }
        $total = $this->amountCents($invoice['total_amount']);
        $paid = $this->amountCents($invoice['paid_amount']);
        if ($total === 0) {
            $status = 'Waived';
        } elseif ($paid >= $total) {
            $status = 'Paid';
        } elseif ($paid > 0) {
            $status = 'Partially Paid';
        } elseif (!empty($invoice['due_date']) && $invoice['due_date'] < date('Y-m-d')) {
            $status = 'Overdue';
        } else {
            $status = 'Unpaid';
        }
        $this->db->execute('UPDATE invoices SET status=? WHERE id=? AND tenant_id=?', [$status, $invoiceId, $this->tenantManager->tenantId()]);
    }

    public function refreshOverdueInvoices(): void
    {
        $this->db->execute(
            "UPDATE invoices
             SET status=CASE
                 WHEN paid_amount>=total_amount THEN 'Paid'
                 WHEN paid_amount>0 THEN 'Partially Paid'
                 ELSE 'Unpaid'
             END
             WHERE tenant_id=? AND status='Overdue' AND (balance<=0 OR due_date IS NULL OR due_date>=CURDATE())",
            [$this->tenantManager->tenantId()]
        );
        $this->db->execute(
            "UPDATE invoices SET status='Overdue'
             WHERE status IN ('Unpaid','Partial','Partially Paid')
               AND tenant_id=? AND due_date IS NOT NULL AND due_date<CURDATE() AND balance>0",
            [$this->tenantManager->tenantId()]
        );
    }

    private function availableItemCents(int $itemId, mixed $amount): int
    {
        $allocated = $this->db->queryOne(
            "SELECT COALESCE(SUM(a.amount),0) AS total
             FROM finance_payment_allocations a
             JOIN finance_payment_reviews r ON r.payment_id=a.payment_id AND r.status='Approved'
             WHERE a.invoice_item_id=?",
            [$itemId]
        );
        return max(0, $this->amountCents($amount) - $this->amountCents($allocated['total'] ?? 0));
    }

    private function newInvoiceNumber(): string
    {
        return 'INV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
    }

    private function amountCents(mixed $value): int
    {
        $amount = trim((string)$value);
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $amount)) {
            throw new RuntimeException('Amounts must be positive numbers with no more than two decimal places.');
        }
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        return ((int)$whole * 100) + (int)str_pad($fraction, 2, '0');
    }

    private function decimal(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    private function validDate(string $value): string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if (!$date || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value || $value > date('Y-m-d')) {
            throw new RuntimeException('Enter a valid payment date that is not in the future.');
        }
        return $value;
    }

    private function audit(int $actorId, string $entityType, int $entityId, string $action, ?array $before, ?array $after): void
    {
        $this->db->execute(
            'INSERT INTO finance_audit_logs (tenant_id, actor_id, entity_type, entity_id, action, before_data, after_data)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $this->tenantManager->tenantId(),
                $actorId,
                $entityType,
                $entityId,
                $action,
                $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR),
                $after === null ? null : json_encode($after, JSON_THROW_ON_ERROR),
            ]
        );
    }

    public function getTrialBalance(string $throughDate): array
    {
        $throughDate = $this->validDate($throughDate);
        return $this->db->query(
            "SELECT a.id, a.account_code, a.account_name, a.account_type,
                    COALESCE(SUM(l.debit),0) AS debit_total,
                    COALESCE(SUM(l.credit),0) AS credit_total
             FROM finance_accounts a
             LEFT JOIN finance_journal_entries j ON j.entry_date<=? AND j.tenant_id=?
             LEFT JOIN finance_journal_lines l ON l.account_id=a.id AND l.journal_entry_id=j.id
             WHERE a.is_active=1
             GROUP BY a.id, a.account_code, a.account_name, a.account_type
             ORDER BY a.account_code",
            [$throughDate, $this->tenantManager->tenantId()]
        );
    }

    private function postJournal(string $sourceType, int $sourceId, string $kind, string $date, string $description, int $userId, array $lines, ?int $reversesId = null): int
    {
        $date = $this->validDate($date);
        $debits = 0;
        $credits = 0;
        foreach ($lines as $line) {
            $debits += $this->amountCents($line['debit']);
            $credits += $this->amountCents($line['credit']);
        }
        if ($debits <= 0 || $debits !== $credits) {
            throw new RuntimeException('Journal entry must have equal, positive debit and credit totals.');
        }
        $existing = $this->db->queryOne(
            'SELECT id FROM finance_journal_entries WHERE source_type=? AND source_id=? AND entry_kind=? AND tenant_id=?',
            [$sourceType, $sourceId, $kind, $this->tenantManager->tenantId()]
        );
        if ($existing) {
            return (int)$existing['id'];
        }
        $entryNumber = 'JRN-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $this->db->execute(
            'INSERT INTO finance_journal_entries (tenant_id, entry_number, entry_date, description, source_type, source_id, entry_kind, reverses_entry_id, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$this->tenantManager->tenantId(), $entryNumber, $date, mb_substr($description, 0, 255), $sourceType, $sourceId, $kind, $reversesId, $userId]
        );
        $entryId = (int)$this->db->lastInsertId();
        foreach ($lines as $line) {
            $account = $this->db->queryOne('SELECT id FROM finance_accounts WHERE account_code=? AND is_active=1', [$line['code']]);
            if (!$account) {
                throw new RuntimeException('A required general ledger account is missing or inactive: ' . $line['code']);
            }
            $this->db->execute(
                'INSERT INTO finance_journal_lines (journal_entry_id, account_id, description, debit, credit) VALUES (?, ?, ?, ?, ?)',
                [$entryId, (int)$account['id'], $description, $line['debit'], $line['credit']]
            );
        }
        return $entryId;
    }

    private function reverseJournal(string $sourceType, int $sourceId, int $userId, string $description): void
    {
        $original = $this->db->queryOne(
            "SELECT id, entry_date FROM finance_journal_entries WHERE source_type=? AND source_id=? AND entry_kind='Original' AND tenant_id=? FOR UPDATE",
            [$sourceType, $sourceId, $this->tenantManager->tenantId()]
        );
        if (!$original) {
            throw new RuntimeException('The original general ledger posting is missing; reversal was stopped.');
        }
        $lines = $this->db->query(
            'SELECT a.account_code, l.debit, l.credit FROM finance_journal_lines l JOIN finance_accounts a ON a.id=l.account_id WHERE l.journal_entry_id=? ORDER BY l.id',
            [$original['id']]
        );
        $reversalLines = array_map(static fn(array $line): array => [
            'code' => $line['account_code'], 'debit' => $line['credit'], 'credit' => $line['debit'],
        ], $lines);
        $this->postJournal($sourceType, $sourceId, 'Reversal', date('Y-m-d'), $description, $userId, $reversalLines, (int)$original['id']);
    }

    private function reverseActivePaymentJournal(int $paymentId, int $userId, string $description): void
    {
        $active = $this->db->queryOne(
            "SELECT j.id FROM finance_journal_entries j
             JOIN finance_payment_edits e ON e.id=j.source_id
             WHERE j.source_type='PaymentEditReplacement' AND e.payment_id=? AND j.tenant_id=?
             ORDER BY j.id DESC LIMIT 1 FOR UPDATE",
            [$paymentId, $this->tenantManager->tenantId()]
        );
        if (!$active) {
            $active = $this->db->queryOne(
                "SELECT id FROM finance_journal_entries
                 WHERE source_type='Payment' AND source_id=? AND entry_kind='Original' AND tenant_id=? FOR UPDATE",
                [$paymentId, $this->tenantManager->tenantId()]
            );
        }
        if (!$active) {
            throw new RuntimeException('The original general ledger posting is missing; reversal was stopped.');
        }
        $lines = $this->db->query(
            'SELECT a.account_code, l.debit, l.credit
             FROM finance_journal_lines l JOIN finance_accounts a ON a.id=l.account_id
             WHERE l.journal_entry_id=? ORDER BY l.id',
            [$active['id']]
        );
        $reversalLines = array_map(static fn(array $line): array => [
            'code' => $line['account_code'],
            'debit' => $line['credit'],
            'credit' => $line['debit'],
        ], $lines);
        $this->postJournal(
            'Payment',
            $paymentId,
            'Reversal',
            date('Y-m-d'),
            $description,
            $userId,
            $reversalLines,
            (int)$active['id']
        );
    }

    private function transaction(callable $callback): mixed
    {
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }
        try {
            $result = $callback();
            if ($ownsTransaction) {
                $this->db->commit();
            }
            return $result;
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollback();
            }
            throw $e;
        }
    }
}
