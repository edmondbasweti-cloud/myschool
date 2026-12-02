<?php

declare(strict_types=1);

namespace E2060\Services;

use E2060\Core\Database;

class FinanceNotificationService
{
    public function __construct(
        private Database $db,
        private SmsService $sms,
        private EmailService $email
    ) {
    }

    public function invoiceIssued(int $invoiceId, int $sentBy): array
    {
        $record = $this->db->queryOne(
            "SELECT i.id, i.invoice_number, i.total_amount, i.balance, i.due_date, s.id AS student_id,
                    s.first_name, s.last_name, s.father_phone, s.mother_phone, s.guardian_phone,
                    s.father_email, s.mother_email, s.guardian_email
             FROM invoices i JOIN students s ON s.id=i.student_id WHERE i.id=?",
            [$invoiceId]
        );
        if (!$record) {
            return ['sent' => 0, 'failed' => 0, 'not_configured' => 0];
        }
        $name = trim($record['first_name'] . ' ' . $record['last_name']);
        $message = sprintf(
            'EBAS SOFTWARES: Invoice %s for %s totals KES %s. Balance: KES %s.%s',
            $record['invoice_number'],
            $name,
            number_format((float)$record['total_amount'], 2),
            number_format((float)$record['balance'], 2),
            empty($record['due_date']) ? '' : ' Due ' . date('d M Y', strtotime($record['due_date'])) . '.'
        );
        return $this->dispatch($record, $message, 'School fee invoice ' . $record['invoice_number'], $sentBy, $invoiceId, null);
    }

    public function paymentApproved(int $paymentId, int $sentBy): array
    {
        $record = $this->db->queryOne(
            "SELECT p.id AS payment_id, p.amount, p.receipt_number, i.id AS invoice_id, i.invoice_number,
                    s.id AS student_id, s.first_name, s.last_name, s.father_phone, s.mother_phone, s.guardian_phone,
                    s.father_email, s.mother_email, s.guardian_email
             FROM payments p
             JOIN invoices i ON i.id=p.invoice_id
             JOIN students s ON s.id=p.student_id
             JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Approved'
             WHERE p.id=?",
            [$paymentId]
        );
        if (!$record) {
            return ['sent' => 0, 'failed' => 0, 'not_configured' => 0];
        }
        $name = trim($record['first_name'] . ' ' . $record['last_name']);
        $message = sprintf(
            'EBAS SOFTWARES: Payment of KES %s for %s received. Receipt %s. Thank you.',
            number_format((float)$record['amount'], 2),
            $name,
            $record['receipt_number']
        );
        return $this->dispatch(
            $record,
            $message,
            'Payment receipt ' . $record['receipt_number'],
            $sentBy,
            (int)$record['invoice_id'],
            $paymentId
        );
    }

    private function dispatch(
        array $record,
        string $message,
        string $emailSubject,
        int $sentBy,
        int $invoiceId,
        ?int $paymentId
    ): array {
        $counts = ['sent' => 0, 'failed' => 0, 'not_configured' => 0];
        $phones = array_values(array_unique(array_filter([
            trim((string)($record['father_phone'] ?? '')),
            trim((string)($record['mother_phone'] ?? '')),
            trim((string)($record['guardian_phone'] ?? '')),
        ])));
        if ($phones === []) {
            $this->log($record, $invoiceId, $paymentId, 'SMS', '(no parent phone)', 'Not Configured', $message, 'No guardian phone is recorded.', $sentBy);
            $counts['not_configured']++;
        } else {
            $result = $this->sms->send($phones, $message, $sentBy);
            $notConfigured = str_contains(strtolower((string)($result['message'] ?? '')), 'not configured')
                || str_contains(strtolower((string)($result['message'] ?? '')), 'partner id must be configured');
            $sentPhones = array_fill_keys(array_map([$this, 'normalizePhone'], $result['sent_phones'] ?? []), true);
            foreach ($phones as $phone) {
                $status = isset($sentPhones[$this->normalizePhone($phone)]) ? 'Sent' : ($notConfigured ? 'Not Configured' : 'Failed');
                $this->log($record, $invoiceId, $paymentId, 'SMS', $phone, $status, $message, (string)($result['message'] ?? ''), $sentBy);
            }
            $counts['sent'] += count($sentPhones);
            $counts[$notConfigured ? 'not_configured' : 'failed'] += count($phones) - count($sentPhones);
        }

        $emails = array_values(array_unique(array_filter([
            trim((string)($record['father_email'] ?? '')),
            trim((string)($record['mother_email'] ?? '')),
            trim((string)($record['guardian_email'] ?? '')),
        ], static fn(string $address): bool => filter_var($address, FILTER_VALIDATE_EMAIL) !== false)));
        if ($emails === []) {
            $this->log($record, $invoiceId, $paymentId, 'Email', '(no parent email)', 'Not Configured', $message, 'No valid guardian email is recorded.', $sentBy);
            $counts['not_configured']++;
        } else {
            foreach ($emails as $address) {
                $result = $this->email->send($address, $emailSubject, '<p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>');
                $status = !empty($result['success'])
                    ? 'Sent'
                    : (empty($result['configured']) ? 'Not Configured' : 'Failed');
                $this->log($record, $invoiceId, $paymentId, 'Email', $address, $status, $message, (string)($result['message'] ?? ''), $sentBy);
                $counts[strtolower(str_replace(' ', '_', $status))]++;
            }
        }
        return $counts;
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone) ?? '';
        if (strlen($phone) === 9) return '254' . $phone;
        if (str_starts_with($phone, '0')) return '254' . substr($phone, 1);
        return $phone;
    }

    private function log(
        array $record,
        int $invoiceId,
        ?int $paymentId,
        string $channel,
        string $recipient,
        string $status,
        string $message,
        string $response,
        int $sentBy
    ): void {
        $this->db->execute(
            'INSERT INTO finance_notifications
                (student_id, invoice_id, payment_id, channel, recipient, status, message, response, sent_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $record['student_id'] ?? null,
                $invoiceId,
                $paymentId,
                $channel,
                $recipient,
                $status,
                $message,
                $response,
                $sentBy,
            ]
        );
    }
}
