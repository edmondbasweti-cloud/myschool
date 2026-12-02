<?php

declare(strict_types=1);

namespace E2060\Services;

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

class EmailService
{
    /**
     * Send an email using the platform SMTP.
     *
     * @param array|null $fromOverride  ['address' => '...', 'name' => '...']  — school-level branding.
     *                                  Falls back to MAIL_FROM_ADDRESS / MAIL_FROM_NAME when null.
     */
    public function send(string $recipient, string $subject, string $htmlBody, ?array $fromOverride = null): array
    {
        $recipient   = trim($recipient);
        $host        = trim((string)($_ENV['MAIL_HOST'] ?? ''));
        $fromAddress = trim((string)($fromOverride['address'] ?? $_ENV['MAIL_FROM_ADDRESS'] ?? ''));
        $fromName    = trim((string)($fromOverride['name']    ?? $_ENV['MAIL_FROM_NAME']    ?? 'EBAS SOFTWARES'));

        if (strtolower((string)($_ENV['MAIL_ENABLED'] ?? 'false')) !== 'true'
            || $host === ''
            || !filter_var($recipient, FILTER_VALIDATE_EMAIL)
            || !filter_var($fromAddress, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'configured' => false, 'message' => 'SMTP email is not enabled or configured.'];
        }

        $mailer = new PHPMailer(true);
        try {
            $this->configure($mailer, $host);
            $mailer->setFrom($fromAddress, $fromName);
            $mailer->addAddress($recipient);
            $mailer->isHTML(true);
            $mailer->Subject  = $subject;
            $mailer->Body     = $htmlBody;
            $mailer->AltBody  = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody)));
            $mailer->send();
            return ['success' => true, 'configured' => true, 'message' => 'Email sent successfully.'];
        } catch (MailException $e) {
            return ['success' => false, 'configured' => true, 'message' => $mailer->ErrorInfo ?: $e->getMessage()];
        }
    }

    /** Verify SMTP credentials by opening a connection without sending a message. */
    public function testConnection(string $toAddress): array
    {
        $host        = trim((string)($_ENV['MAIL_HOST'] ?? ''));
        $fromAddress = trim((string)($_ENV['MAIL_FROM_ADDRESS'] ?? ''));

        if (strtolower((string)($_ENV['MAIL_ENABLED'] ?? 'false')) !== 'true' || $host === '') {
            return ['success' => false, 'message' => 'SMTP is not enabled. Set MAIL_ENABLED=true and configure MAIL_HOST.'];
        }
        if (!filter_var($fromAddress, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'MAIL_FROM_ADDRESS is missing or invalid.'];
        }
        if (!filter_var($toAddress, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Enter a valid recipient email address for the test.'];
        }

        $mailer = new PHPMailer(true);
        try {
            $this->configure($mailer, $host);
            $mailer->setFrom($fromAddress, (string)($_ENV['MAIL_FROM_NAME'] ?? 'EBAS SOFTWARES'));
            $mailer->addAddress($toAddress);
            $mailer->isHTML(true);
            $mailer->Subject = 'EBAS SOFTWARES — SMTP test';
            $mailer->Body    = '<p>This is a test email from your EBAS SOFTWARES platform. SMTP is working correctly.</p>';
            $mailer->AltBody = 'This is a test email from your EBAS SOFTWARES platform. SMTP is working correctly.';
            $mailer->send();
            return ['success' => true, 'message' => 'Test email sent to ' . $toAddress . '. Check the inbox to confirm delivery.'];
        } catch (MailException $e) {
            return ['success' => false, 'message' => $mailer->ErrorInfo ?: $e->getMessage()];
        }
    }

    private function configure(PHPMailer $mailer, string $host): void
    {
        $mailer->isSMTP();
        $mailer->Host     = $host;
        $mailer->Port     = max(1, (int)($_ENV['MAIL_PORT'] ?? 587));
        $mailer->SMTPAuth = trim((string)($_ENV['MAIL_USERNAME'] ?? '')) !== '';
        $mailer->Username = (string)($_ENV['MAIL_USERNAME'] ?? '');
        $mailer->Password = (string)($_ENV['MAIL_PASSWORD'] ?? '');
        $mailer->CharSet  = PHPMailer::CHARSET_UTF8;

        $encryption = strtolower(trim((string)($_ENV['MAIL_ENCRYPTION'] ?? 'tls')));
        if ($encryption === 'tls') {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } elseif ($encryption === 'ssl') {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        }
    }
}
