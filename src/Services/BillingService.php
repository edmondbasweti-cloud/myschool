<?php
declare(strict_types=1);

namespace E2060\Services;

use E2060\Core\DatabaseConnectionOptions;
use PDO;
use PDOException;
use RuntimeException;

/**
 * BillingService
 *
 * Handles subscription billing and M-Pesa payment processing.
 * Supports manual payment recording with SMS message paste.
 */
class BillingService
{
    private ?PDO $registryPdo = null;

    // ----------------------------------------------------------------
    // Subscriptions
    // ----------------------------------------------------------------

    /**
     * Create a subscription for a tenant.
     */
    public function createSubscription(int $tenantId, int $planId, string $cycle = 'monthly'): int
    {
        $plan = $this->getPlan($planId);
        if (!$plan) {
            throw new RuntimeException("Plan not found: {$planId}");
        }

        $recurringAmount = $cycle === 'annually' ? $plan['price_annually'] : $plan['price_monthly'];
        $amount = (float)$recurringAmount + (float)($plan['setup_fee'] ?? 0);
        $startsAt  = date('Y-m-d');
        $expiresAt = $cycle === 'annually'
            ? date('Y-m-d', strtotime('+1 year'))
            : date('Y-m-d', strtotime('+1 month'));

        $pdo  = $this->registry();
        $stmt = $pdo->prepare("
            INSERT INTO billing_subscriptions
                (tenant_id, plan_id, billing_cycle, amount, starts_at, expires_at, is_active)
            VALUES (?, ?, ?, ?, ?, ?, 1)
        ");
        $stmt->execute([$tenantId, $planId, $cycle, $amount, $startsAt, $expiresAt]);

        return (int)$pdo->lastInsertId();
    }

    /**
     * Get active subscription for a tenant.
     */
    public function getActiveSubscription(int $tenantId): ?array
    {
        $pdo  = $this->registry();
        $stmt = $pdo->prepare("
            SELECT s.*, p.name as plan_name
            FROM billing_subscriptions s
            JOIN billing_plans p ON s.plan_id = p.id
            WHERE s.tenant_id = ? AND s.is_active = 1
            ORDER BY s.expires_at DESC
            LIMIT 1
        ");
        $stmt->execute([$tenantId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getPlanByCode(string $code): ?array
    {
        $code = strtolower(trim($code));
        if ($code === 'trial') {
            $code = 'free_trial';
        }

        foreach ($this->getPlansForAdmin() as $plan) {
            if ($this->planCode((string)$plan['name']) === $code) {
                return $plan;
            }
        }

        return null;
    }

    public function issueInvoiceForTenant(int $tenantId, int $dueDays = 7): array
    {
        if ($tenantId < 1 || $dueDays < 1 || $dueDays > 90) {
            throw new \InvalidArgumentException('Choose a school and an invoice due date between 1 and 90 days.');
        }

        $pdo = $this->registry();
        $pdo->beginTransaction();

        try {
            $tenantStmt = $pdo->prepare('SELECT id, name, plan FROM tenants WHERE id = ? FOR UPDATE');
            $tenantStmt->execute([$tenantId]);
            $tenant = $tenantStmt->fetch(PDO::FETCH_ASSOC);
            if (!$tenant) {
                throw new RuntimeException('The selected school could not be found.');
            }

            $plan = $this->getPlanByCode((string)$tenant['plan']);
            if ($plan === null) {
                throw new RuntimeException('The selected school has an unknown billing plan. Update its plan before issuing an invoice.');
            }

            $unpaidInvoiceStmt = $pdo->prepare("
                SELECT i.id, s.plan_id
                FROM billing_invoices i
                JOIN billing_subscriptions s ON s.id = i.subscription_id
                WHERE i.tenant_id = ? AND i.status IN ('draft', 'sent', 'overdue')
                ORDER BY i.created_at DESC, i.id DESC
                LIMIT 1
                FOR UPDATE
            ");
            $unpaidInvoiceStmt->execute([$tenantId]);
            $unpaidInvoice = $unpaidInvoiceStmt->fetch(PDO::FETCH_ASSOC);
            if ($unpaidInvoice) {
                if ((int)$unpaidInvoice['plan_id'] !== (int)$plan['id']) {
                    throw new RuntimeException('This school has an unpaid invoice for a different plan. Resolve it before issuing an invoice for the newly assigned plan.');
                }

                $invoiceId = (int)$unpaidInvoice['id'];
                $pdo->commit();
                return $this->getInvoiceForTenant($invoiceId, $tenantId)
                    ?? throw new RuntimeException('The existing unpaid invoice could not be loaded.');
            }

            $subscriptionStmt = $pdo->prepare("
                SELECT *
                FROM billing_subscriptions
                WHERE tenant_id = ? AND plan_id = ? AND is_active = 1 AND expires_at >= CURRENT_DATE
                ORDER BY expires_at DESC, id DESC
                LIMIT 1
                FOR UPDATE
            ");
            $subscriptionStmt->execute([$tenantId, (int)$plan['id']]);
            $subscription = $subscriptionStmt->fetch(PDO::FETCH_ASSOC) ?: null;

            if ($subscription === null) {
                $pdo->prepare('UPDATE billing_subscriptions SET is_active = 0 WHERE tenant_id = ? AND is_active = 1')
                    ->execute([$tenantId]);

                $billingAmount = (float)$plan['price_monthly'] + (float)($plan['setup_fee'] ?? 0);
                $startsAt = date('Y-m-d');
                $expiresAt = date('Y-m-d', strtotime('+1 month'));
                $insertSubscription = $pdo->prepare("
                    INSERT INTO billing_subscriptions
                        (tenant_id, plan_id, billing_cycle, amount, starts_at, expires_at, is_active)
                    VALUES (?, ?, 'monthly', ?, ?, ?, 1)
                ");
                $insertSubscription->execute([
                    $tenantId,
                    (int)$plan['id'],
                    number_format($billingAmount, 2, '.', ''),
                    $startsAt,
                    $expiresAt,
                ]);
                $subscriptionId = (int)$pdo->lastInsertId();
            } else {
                $subscriptionId = (int)$subscription['id'];
                $billingAmount = $subscription['billing_cycle'] === 'annually'
                    ? (float)$plan['price_annually']
                    : (float)$plan['price_monthly'];
            }

            if ($billingAmount <= 0) {
                throw new RuntimeException('This school is on a free plan, so there is no amount to invoice.');
            }

            $existingInvoice = $pdo->prepare("
                SELECT id
                FROM billing_invoices
                WHERE tenant_id = ? AND subscription_id = ? AND status IN ('draft', 'sent', 'overdue')
                ORDER BY created_at DESC, id DESC
                LIMIT 1
                FOR UPDATE
            ");
            $existingInvoice->execute([$tenantId, $subscriptionId]);
            $existingInvoiceId = $existingInvoice->fetchColumn();
            if ($existingInvoiceId !== false) {
                $invoiceId = (int)$existingInvoiceId;
                $pdo->commit();
                return $this->getInvoiceForTenant($invoiceId, $tenantId)
                    ?? throw new RuntimeException('The existing invoice could not be loaded.');
            }

            $invoiceNumber = 'EBAS-INV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            $dueDate = date('Y-m-d', strtotime('+' . $dueDays . ' days'));
            $insertInvoice = $pdo->prepare("
                INSERT INTO billing_invoices
                    (tenant_id, subscription_id, invoice_number, amount, currency, due_date, status)
                VALUES (?, ?, ?, ?, 'KES', ?, 'sent')
            ");
            $insertInvoice->execute([
                $tenantId,
                $subscriptionId,
                $invoiceNumber,
                number_format($billingAmount, 2, '.', ''),
                $dueDate,
            ]);
            $invoiceId = (int)$pdo->lastInsertId();
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        return $this->getInvoiceForTenant($invoiceId, $tenantId)
            ?? throw new RuntimeException('The issued invoice could not be loaded.');
    }

    public function issueMissingInvoicesForAssignedPlans(int $dueDays = 7): array
    {
        if ($dueDays < 1 || $dueDays > 90) {
            throw new \InvalidArgumentException('Invoice due date must be between 1 and 90 days.');
        }

        $plansByCode = [];
        foreach ($this->getPlansForAdmin() as $plan) {
            $plansByCode[$this->planCode((string)$plan['name'])] = $plan;
        }

        $tenants = $this->registry()->query(
            'SELECT id, name, plan FROM tenants ORDER BY name ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
        $report = [
            'issued' => [],
            'already_invoiced' => [],
            'free_plans' => [],
            'unknown_plans' => [],
            'failed' => [],
        ];

        foreach ($tenants as $tenant) {
            $planCode = strtolower(trim((string)$tenant['plan']));
            if ($planCode === 'trial') {
                $planCode = 'free_trial';
            }
            $plan = $plansByCode[$planCode] ?? null;
            if ($plan === null) {
                $report['unknown_plans'][] = [
                    'school' => (string)$tenant['name'],
                    'plan' => (string)$tenant['plan'],
                ];
                continue;
            }

            if ((float)$plan['price_monthly'] <= 0 && (float)$plan['price_annually'] <= 0) {
                $report['free_plans'][] = (string)$tenant['name'];
                continue;
            }

            $tenantId = (int)$tenant['id'];
            try {
                $openInvoiceCheck = $this->registry()->prepare("
                    SELECT COUNT(*)
                    FROM billing_invoices
                    WHERE tenant_id = ? AND status IN ('draft', 'sent', 'overdue')
                ");
                $openInvoiceCheck->execute([$tenantId]);
                if ((int)$openInvoiceCheck->fetchColumn() > 0) {
                    $report['already_invoiced'][] = (string)$tenant['name'];
                    continue;
                }

                $subscription = $this->getActiveSubscription($tenantId);
                if (
                    $subscription !== null
                    && (int)$subscription['plan_id'] === (int)$plan['id']
                    && (string)$subscription['expires_at'] >= date('Y-m-d')
                ) {
                    $invoiceCheck = $this->registry()->prepare(
                        'SELECT COUNT(*) FROM billing_invoices WHERE tenant_id = ? AND subscription_id = ?'
                    );
                    $invoiceCheck->execute([$tenantId, (int)$subscription['id']]);
                    if ((int)$invoiceCheck->fetchColumn() > 0) {
                        $report['already_invoiced'][] = (string)$tenant['name'];
                        continue;
                    }
                }

                $invoice = $this->issueInvoiceForTenant($tenantId, $dueDays);
                $report['issued'][] = [
                    'school' => (string)$tenant['name'],
                    'invoice_number' => (string)$invoice['invoice_number'],
                ];
            } catch (\Throwable $exception) {
                $report['failed'][] = [
                    'school' => (string)$tenant['name'],
                    'reason' => $exception->getMessage(),
                ];
            }
        }

        return $report;
    }

    public function getInvoicesForTenant(int $tenantId): array
    {
        $pdo = $this->registry();
        $stmt = $pdo->prepare("
            SELECT i.*, p.name AS plan_name, s.billing_cycle,
                   CASE WHEN i.status = 'sent' AND i.due_date < CURRENT_DATE THEN 'overdue' ELSE i.status END AS display_status
            FROM billing_invoices i
            JOIN billing_subscriptions s ON s.id = i.subscription_id
            JOIN billing_plans p ON p.id = s.plan_id
            WHERE i.tenant_id = ?
            ORDER BY i.created_at DESC, i.id DESC
        ");
        $stmt->execute([$tenantId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getInvoicesForAdmin(): array
    {
        $stmt = $this->registry()->query("
            SELECT i.*, t.name AS school_name, t.slug, p.name AS plan_name, s.billing_cycle,
                   CASE WHEN i.status = 'sent' AND i.due_date < CURRENT_DATE THEN 'overdue' ELSE i.status END AS display_status
            FROM billing_invoices i
            JOIN tenants t ON t.id = i.tenant_id
            JOIN billing_subscriptions s ON s.id = i.subscription_id
            JOIN billing_plans p ON p.id = s.plan_id
            ORDER BY
                CASE WHEN i.status IN ('sent', 'overdue') THEN 0 ELSE 1 END,
                i.due_date ASC, i.created_at DESC, i.id DESC
            LIMIT 100
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markInvoicePaid(int $invoiceId): array
    {
        if ($invoiceId < 1) {
            throw new \InvalidArgumentException('Choose a valid invoice.');
        }

        $pdo = $this->registry();
        $pdo->beginTransaction();

        try {
            $invoiceStmt = $pdo->prepare("
                SELECT id, tenant_id, subscription_id, invoice_number, amount, currency, status
                FROM billing_invoices
                WHERE id = ?
                FOR UPDATE
            ");
            $invoiceStmt->execute([$invoiceId]);
            $invoice = $invoiceStmt->fetch(PDO::FETCH_ASSOC);
            if (!$invoice) {
                throw new \DomainException('The selected invoice could not be found.');
            }
            if (!in_array((string)$invoice['status'], ['sent', 'overdue'], true)) {
                throw new \DomainException(
                    $invoice['status'] === 'paid'
                        ? 'This invoice has already been marked paid.'
                        : 'Only issued, unpaid invoices can be marked paid.'
                );
            }

            $paymentStmt = $pdo->prepare("
                INSERT INTO billing_payments
                    (subscription_id, tenant_id, amount, currency, payment_method, notes, status, paid_at)
                VALUES (?, ?, ?, ?, 'manual', ?, 'completed', NOW())
            ");
            $paymentStmt->execute([
                (int)$invoice['subscription_id'],
                (int)$invoice['tenant_id'],
                $invoice['amount'],
                $invoice['currency'],
                'Manual payment recorded for invoice ' . $invoice['invoice_number'],
            ]);
            $paymentId = (int)$pdo->lastInsertId();

            $updateStmt = $pdo->prepare("
                UPDATE billing_invoices
                SET status = 'paid', paid_at = NOW(), updated_at = NOW()
                WHERE id = ?
            ");
            $updateStmt->execute([$invoiceId]);

            $this->extendSubscription((int)$invoice['subscription_id']);
            $pdo->commit();

            return $invoice + ['payment_id' => $paymentId];
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function hasPaymentDue(int $tenantId): bool
    {
        $stmt = $this->registry()->prepare("
            SELECT 1
            FROM billing_invoices
            WHERE tenant_id = ? AND status IN ('sent', 'pending', 'overdue')
            LIMIT 1
        ");
        $stmt->execute([$tenantId]);

        return $stmt->fetchColumn() !== false;
    }

    public function getInvoiceForTenant(int $invoiceId, int $tenantId): ?array
    {
        if ($invoiceId < 1 || $tenantId < 1) {
            return null;
        }

        $pdo = $this->registry();
        $stmt = $pdo->prepare("
            SELECT i.*, t.name AS school_name, t.slug, p.name AS plan_name, p.description AS plan_description,
                   s.billing_cycle,
                   CASE WHEN i.status = 'sent' AND i.due_date < CURRENT_DATE THEN 'overdue' ELSE i.status END AS display_status
            FROM billing_invoices i
            JOIN tenants t ON t.id = i.tenant_id
            JOIN billing_subscriptions s ON s.id = i.subscription_id
            JOIN billing_plans p ON p.id = s.plan_id
            WHERE i.id = ? AND i.tenant_id = ?
            LIMIT 1
        ");
        $stmt->execute([$invoiceId, $tenantId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // ----------------------------------------------------------------
    // M-Pesa Manual Payment Recording
    // ----------------------------------------------------------------

    /**
     * Record a manual M-Pesa payment from SMS message.
     *
     * Example SMS: "RFG7H8I9J0 Confirmed. Ksh5,000.00 received from JOHN DOE 254712345678 on 14/01/25 at 10:30 AM New M-PESA balance is Ksh15,234.50"
     */
    public function recordMpesaPayment(
        int $tenantId,
        int $subscriptionId,
        float $amount,
        string $mpesaCode,
        string $mpesaPhone,
        string $mpesaMessage,
        string $paymentMethod = 'mpesa_till'
    ): int {
        $pdo  = $this->registry();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                INSERT INTO billing_payments
                    (subscription_id, tenant_id, amount, payment_method, mpesa_code, mpesa_phone, mpesa_message, status, paid_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'completed', NOW())
            ");
            $stmt->execute([$subscriptionId, $tenantId, $amount, $paymentMethod, $mpesaCode, $mpesaPhone, $mpesaMessage]);
            $paymentId = (int)$pdo->lastInsertId();

            $invoiceUpdate = $pdo->prepare("
                UPDATE billing_invoices
                SET status = 'paid', paid_at = NOW(), updated_at = NOW()
                WHERE tenant_id = ?
                  AND subscription_id = ?
                  AND status IN ('draft', 'sent', 'overdue')
                  AND amount = ?
            ");
            $invoiceUpdate->execute([
                $tenantId,
                $subscriptionId,
                number_format($amount, 2, '.', ''),
            ]);

            $this->extendSubscription($subscriptionId);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        return $paymentId;
    }

    /**
     * Parse M-Pesa SMS and extract payment details.
     */
    public function parseMpesaSms(string $sms): ?array
    {
        // Pattern: RFG7H8I9J0 Confirmed. Ksh5,000.00 received from NAME PHONE on DATE at TIME
        if (!preg_match('/^([A-Z0-9]+)\s+Confirmed.*Ksh([\d,]+\.\d{2})/i', $sms, $matches)) {
            return null;
        }

        $code   = $matches[1];
        $amount = (float)str_replace(',', '', $matches[2]);

        // Extract phone (254XXXXXXXXX)
        preg_match('/(254\d{9})/', $sms, $phoneMatches);
        $phone = $phoneMatches[1] ?? null;

        return [
            'code'    => $code,
            'amount'  => $amount,
            'phone'   => $phone,
            'message' => $sms,
        ];
    }

    /**
     * Verify payment by super-admin.
     */
    public function verifyPayment(int $paymentId, int $adminId, string $notes = ''): void
    {
        $pdo  = $this->registry();
        $stmt = $pdo->prepare("
            UPDATE billing_payments
            SET status = 'completed', verified_by = ?, verification_notes = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$adminId, $notes, $paymentId]);
    }

    // ----------------------------------------------------------------
    // Subscription Extension
    // ----------------------------------------------------------------

    private function extendSubscription(int $subscriptionId): void
    {
        $pdo  = $this->registry();
        $stmt = $pdo->prepare("
            SELECT s.*, p.price_monthly, p.price_annually
            FROM billing_subscriptions s
            JOIN billing_plans p ON p.id = s.plan_id
            WHERE s.id = ?
        ");
        $stmt->execute([$subscriptionId]);
        $sub = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$sub) {
            return;
        }

        $newExpiresAt = $sub['billing_cycle'] === 'annually'
            ? date('Y-m-d', strtotime($sub['expires_at'] . ' +1 year'))
            : date('Y-m-d', strtotime($sub['expires_at'] . ' +1 month'));
        $renewalAmount = $sub['billing_cycle'] === 'annually'
            ? $sub['price_annually']
            : $sub['price_monthly'];

        $stmt = $pdo->prepare("
            UPDATE billing_subscriptions SET amount = ?, expires_at = ?, is_active = 1 WHERE id = ?
        ");
        $stmt->execute([$renewalAmount, $newExpiresAt, $subscriptionId]);
    }

    // ----------------------------------------------------------------
    // Plans
    // ----------------------------------------------------------------

    public function getAllPlans(): array
    {
        $pdo  = $this->registry();
        $stmt = $pdo->query("SELECT * FROM billing_plans WHERE is_active = 1 ORDER BY price_monthly ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPlansForAdmin(): array
    {
        $pdo = $this->registry();
        $stmt = $pdo->query("SELECT * FROM billing_plans ORDER BY is_active DESC, price_monthly ASC, id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updatePlan(
        int $planId,
        ?string $description,
        string $monthlyPrice,
        string $annualPrice,
        string $setupFee,
        int $maxStudents,
        int $maxUsers,
        int $maxStorageGb,
        array $features,
        bool $isActive
    ): void {
        $stmt = $this->registry()->prepare("
            UPDATE billing_plans
            SET description = ?, price_monthly = ?, price_annually = ?, setup_fee = ?,
                max_students = ?, max_users = ?, max_storage_gb = ?,
                features = ?, is_active = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $description,
            $monthlyPrice,
            $annualPrice,
            $setupFee,
            $maxStudents,
            $maxUsers,
            $maxStorageGb,
            json_encode(array_values($features), JSON_THROW_ON_ERROR),
            $isActive ? 1 : 0,
            $planId,
        ]);
    }

    public function getPlan(int $planId): ?array
    {
        $pdo  = $this->registry();
        $stmt = $pdo->prepare("SELECT * FROM billing_plans WHERE id = ?");
        $stmt->execute([$planId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function deletePlan(int $planId): void
    {
        $plan = $this->getPlan($planId);
        if ($plan === null) {
            throw new RuntimeException('Plan not found.');
        }

        $planCode = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '_', $plan['name']), '_'));
        $pdo = $this->registry();

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM tenants WHERE plan = ?');
        $stmt->execute([$planCode]);
        if ((int)$stmt->fetchColumn() > 0) {
            throw new RuntimeException('This plan is assigned to one or more schools. Deactivate it instead of deleting it.');
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM billing_subscriptions WHERE plan_id = ?');
        $stmt->execute([$planId]);
        if ((int)$stmt->fetchColumn() > 0) {
            throw new RuntimeException('This plan has subscription history and cannot be deleted. Deactivate it instead.');
        }

        try {
            $stmt = $pdo->prepare('DELETE FROM billing_plans WHERE id = ?');
            $stmt->execute([$planId]);
            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('Plan was not deleted. Refresh the page and try again.');
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('This plan is in use and cannot be deleted. Deactivate it instead.', 0, $e);
            }
            throw $e;
        }
    }

    // ----------------------------------------------------------------
    // Reporting
    // ----------------------------------------------------------------

    public function getBillingSummary(?PDO $pdo = null): array
    {
        $pdo = $pdo ?? $this->registry();
        $payments = $pdo->query("
            SELECT
                COUNT(*) AS total_payments,
                COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) AS completed_payments,
                COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_payments,
                COALESCE(SUM(CASE WHEN status IN ('failed', 'refunded') THEN 1 ELSE 0 END), 0) AS unsuccessful_payments,
                COALESCE(SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END), 0) AS collected_amount
            FROM billing_payments
        ")->fetch(PDO::FETCH_ASSOC) ?: [];
        $subscriptions = $pdo->query("
            SELECT
                COALESCE(SUM(CASE WHEN is_active = 1 AND expires_at >= CURRENT_DATE THEN 1 ELSE 0 END), 0) AS active_subscriptions,
                COALESCE(SUM(CASE WHEN is_active = 1 AND expires_at < CURRENT_DATE THEN 1 ELSE 0 END), 0) AS expired_subscriptions
            FROM billing_subscriptions
        ")->fetch(PDO::FETCH_ASSOC) ?: [];

        return array_merge($payments, $subscriptions);
    }

    public function getRecentPaymentsForAdmin(): array
    {
        $pdo = $this->registry();
        $stmt = $pdo->query("
            SELECT p.*, t.name AS school_name, t.slug, plan.name AS plan_name
            FROM billing_payments p
            JOIN tenants t ON p.tenant_id = t.id
            JOIN billing_subscriptions s ON p.subscription_id = s.id
            JOIN billing_plans plan ON s.plan_id = plan.id
            ORDER BY COALESCE(p.paid_at, p.created_at) DESC, p.id DESC
            LIMIT 100
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSubscriptionsForAdmin(): array
    {
        $pdo = $this->registry();
        $stmt = $pdo->query("
            SELECT s.*, t.name AS school_name, t.slug, plan.name AS plan_name
            FROM billing_subscriptions s
            JOIN tenants t ON s.tenant_id = t.id
            JOIN billing_plans plan ON s.plan_id = plan.id
            ORDER BY s.is_active DESC, s.expires_at ASC, t.name ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPendingPayments(): array
    {
        $pdo  = $this->registry();
        $stmt = $pdo->query("
            SELECT p.*, t.name as school_name, t.slug
            FROM billing_payments p
            JOIN tenants t ON p.tenant_id = t.id
            WHERE p.status = 'pending'
            ORDER BY p.created_at DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPaymentHistory(int $tenantId): array
    {
        $pdo  = $this->registry();
        $stmt = $pdo->prepare("
            SELECT * FROM billing_payments
            WHERE tenant_id = ?
            ORDER BY paid_at DESC, created_at DESC
        ");
        $stmt->execute([$tenantId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSchoolSubscriptionPayments(int $tenantId): array
    {
        $pdo = $this->registry();
        $stmt = $pdo->prepare("
            SELECT id, amount, currency, payment_method, mpesa_code, mpesa_phone, cheque_number, sender_name, notes, status, paid_at, created_at
            FROM billing_payments
            WHERE tenant_id = ?
            ORDER BY COALESCE(paid_at, created_at) DESC, id DESC
        ");
        $stmt->execute([$tenantId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPaymentById(int $paymentId, int $tenantId): ?array
    {
        $stmt = $this->registry()->prepare("
            SELECT p.*, t.name AS school_name, t.slug, pl.name AS plan_name
            FROM billing_payments p
            JOIN tenants t ON t.id = p.tenant_id
            JOIN billing_subscriptions s ON s.id = p.subscription_id
            JOIN billing_plans pl ON pl.id = s.plan_id
            WHERE p.id = ? AND p.tenant_id = ?
            LIMIT 1
        ");
        $stmt->execute([$paymentId, $tenantId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Record a subscription payment (mpesa_manual, cheque, or bank_transfer).
     * Returns the new payment ID.
     */
    public function recordTenantPayment(int $tenantId, array $data): int
    {
        $method = $data['payment_method'] ?? 'mpesa_manual';
        $amount = (float)($data['amount'] ?? 0);
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Enter a valid payment amount greater than zero.');
        }

        $pdo = $this->registry();
        $pdo->beginTransaction();
        try {
            $subscription = $this->getActiveSubscription($tenantId);
            if ($subscription === null) {
                // create a basic subscription so we have a subscription_id
                $plan = $this->getPlanByCode((string)($pdo->prepare('SELECT plan FROM tenants WHERE id=?')
                    ->execute([$tenantId]) ? $pdo->query("SELECT plan FROM tenants WHERE id={$tenantId}")->fetchColumn() : ''));
                $subStmt = $pdo->prepare("
                    INSERT INTO billing_subscriptions (tenant_id, plan_id, billing_cycle, amount, starts_at, expires_at, is_active)
                    SELECT ?, id, 'monthly', price_monthly, CURRENT_DATE, DATE_ADD(CURRENT_DATE, INTERVAL 1 MONTH), 1
                    FROM billing_plans WHERE is_active=1 ORDER BY price_monthly ASC LIMIT 1
                ");
                $subStmt->execute([$tenantId]);
                $subscriptionId = (int)$pdo->lastInsertId();
            } else {
                $subscriptionId = (int)$subscription['id'];
            }

            $stmt = $pdo->prepare("
                INSERT INTO billing_payments
                    (subscription_id, tenant_id, amount, currency, payment_method,
                     mpesa_code, mpesa_phone, mpesa_message, cheque_number, sender_name, notes, status, paid_at)
                VALUES (?, ?, ?, 'KES', ?, ?, ?, ?, ?, ?, ?, 'completed', NOW())
            ");
            $stmt->execute([
                $subscriptionId,
                $tenantId,
                number_format($amount, 2, '.', ''),
                $method,
                $data['mpesa_code'] ?? null,
                $data['mpesa_phone'] ?? null,
                $data['mpesa_message'] ?? null,
                $data['cheque_number'] ?? null,
                $data['sender_name'] ?? null,
                $data['notes'] ?? null,
            ]);
            $paymentId = (int)$pdo->lastInsertId();

            // mark matching open invoice as paid
            $pdo->prepare("
                UPDATE billing_invoices
                SET status='paid', paid_at=NOW(), updated_at=NOW()
                WHERE tenant_id=? AND subscription_id=? AND status IN ('draft','sent','overdue')
                ORDER BY created_at DESC LIMIT 1
            ")->execute([$tenantId, $subscriptionId]);

            $this->extendSubscription($subscriptionId);
            $pdo->commit();
        } catch (\Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $ex;
        }
        return $paymentId;
    }

    // ----------------------------------------------------------------
    // Private
    // ----------------------------------------------------------------

    private function registry(): PDO
    {
        if ($this->registryPdo !== null) {
            return $this->registryPdo;
        }

        $host   = $_ENV['DB_HOST'] ?? 'localhost';
        $port   = (int)($_ENV['DB_PORT'] ?? 3306);
        $dbName = $_ENV['DB_DATABASE'] ?? 'e2060_school';
        $user   = $_ENV['DB_USERNAME'] ?? 'root';
        $pass   = $_ENV['DB_PASSWORD'] ?? '';

        $this->registryPdo = new PDO(
            "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4",
            $user,
            $pass,
            DatabaseConnectionOptions::forHost($host, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ])
        );

        return $this->registryPdo;
    }

    private function planCode(string $name): string
    {
        return trim(strtolower((string)preg_replace('/[^a-z0-9]+/i', '_', $name)), '_');
    }
}
