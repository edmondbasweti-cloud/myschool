<?php

declare(strict_types=1);

namespace E2060\Services;

use DateTimeImmutable;
use E2060\Core\Database;
use Throwable;

class TeacherDutyRosterReminderService
{
    public function __construct(
        private Database $db,
        private EmailService $email,
        private int $tenantId
    ) {
    }

    public function sendDue(DateTimeImmutable $today, bool $dryRun = false): array
    {
        $today = $today->format('Y-m-d');
        $counts = ['due' => 0, 'sent' => 0, 'failed' => 0, 'not_configured' => 0];

        $this->sendType('reminder', $today, $dryRun, $counts);
        $this->sendType('good_duty', $today, $dryRun, $counts);

        return $counts;
    }

    private function sendType(string $type, string $today, bool $dryRun, array &$counts): void
    {
        if ($type === 'reminder') {
            $dateCondition = 'DATEDIFF(r.week_start, ?) BETWEEN 1 AND 2';
            $dateParams = [$today];
        } else {
            $dateCondition = 'r.week_start=?';
            $dateParams = [$today];
        }

        $rows = $this->db->query(
            "SELECT r.academic_year,r.term,r.week_start,r.teacher_id,u.email,
                    u.first_name,u.last_name,? AS notification_type
             FROM teacher_duty_rosters r
             JOIN teachers t ON t.id=r.teacher_id AND t.tenant_id=r.tenant_id
             JOIN users u ON u.id=t.user_id AND u.tenant_id=t.tenant_id
             WHERE r.tenant_id=? AND {$dateCondition} AND t.is_active=1 AND t.deleted_at IS NULL
               AND u.is_active=1 AND u.deleted_at IS NULL
               AND NOT EXISTS (
                   SELECT 1 FROM teacher_duty_roster_notifications n
                   WHERE n.tenant_id=r.tenant_id AND n.academic_year=r.academic_year AND n.term=r.term
                     AND n.week_start=r.week_start AND n.teacher_id=r.teacher_id
                     AND n.notification_type=? AND n.sent_at IS NOT NULL
               )
             ORDER BY r.week_start,u.first_name,u.last_name",
            [$type, $this->tenantId, ...$dateParams, $type]
        );
        if (!$rows) {
            return;
        }

        $teams = [];
        foreach ($rows as $row) {
            $key = $row['academic_year'] . ':' . $row['term'] . ':' . $row['week_start'];
            $teams[$key][(int)$row['teacher_id']] = trim($row['first_name'] . ' ' . $row['last_name']);
        }

        foreach ($rows as $row) {
            $counts['due']++;
            if ($dryRun) {
                continue;
            }

            $weekStart = new DateTimeImmutable((string)$row['week_start']);
            $weekEnd = $weekStart->modify('+4 days');
            $weekLabel = $weekStart->format('j M Y') . '–' . $weekEnd->format('j M Y');
            $teamKey = $row['academic_year'] . ':' . $row['term'] . ':' . $row['week_start'];
            $team = $teams[$teamKey];
            unset($team[(int)$row['teacher_id']]);
            $colleagues = array_values($team);
            $colleagueText = $colleagues ? implode(', ', $colleagues) : 'You are the only teacher assigned.';
            $name = trim($row['first_name'] . ' ' . $row['last_name']);
            $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
            $safeWeek = htmlspecialchars($weekLabel, ENT_QUOTES, 'UTF-8');
            $safeColleagues = htmlspecialchars($colleagueText, ENT_QUOTES, 'UTF-8');

            if ($type === 'reminder') {
                $subject = 'Duty roster reminder: week of ' . $weekStart->format('j M Y');
                $body = "<p>Dear {$safeName},</p><p>This is a reminder that you are scheduled for duty for the week of <strong>{$safeWeek}</strong> (Term "
                    . (int)$row['term'] . ', ' . htmlspecialchars((string)$row['academic_year'], ENT_QUOTES, 'UTF-8')
                    . ").</p><p>Your duty team: {$safeColleagues}</p><p>Please prepare for your assigned duty week.</p>";
            } else {
                $subject = 'Have a great duty week';
                $body = "<p>Good morning {$safeName},</p><p>Wishing you a successful duty week, <strong>{$safeWeek}</strong> (Term "
                    . (int)$row['term'] . ', ' . htmlspecialchars((string)$row['academic_year'], ENT_QUOTES, 'UTF-8')
                    . ").</p><p>Your duty team: {$safeColleagues}</p><p>Thank you for supporting the school community.</p>";
            }

            try {
                $result = $this->email->send((string)($row['email'] ?? ''), $subject, $body);
            } catch (Throwable $exception) {
                $result = [
                    'success' => false,
                    'configured' => true,
                    'message' => $exception->getMessage(),
                ];
            }

            $sent = !empty($result['success']);
            $status = $sent ? 'sent' : (empty($result['configured']) ? 'not_configured' : 'failed');
            $sentAt = $sent ? date('Y-m-d H:i:s') : null;
            $error = $sent ? null : mb_substr((string)($result['message'] ?? 'Email delivery failed.'), 0, 1000);
            $this->db->execute(
                'INSERT INTO teacher_duty_roster_notifications
                    (tenant_id,academic_year,term,week_start,teacher_id,notification_type,recipient_email,status,attempt_count,last_attempt_at,sent_at,last_error)
                 VALUES (?,?,?,?,?,?,?,?,1,NOW(),?,?)
                 ON DUPLICATE KEY UPDATE
                    recipient_email=VALUES(recipient_email),status=VALUES(status),
                    attempt_count=attempt_count+1,last_attempt_at=NOW(),
                    sent_at=COALESCE(VALUES(sent_at),sent_at),last_error=VALUES(last_error)',
                [
                    $this->tenantId,
                    $row['academic_year'],
                    (int)$row['term'],
                    $row['week_start'],
                    (int)$row['teacher_id'],
                    $type,
                    trim((string)($row['email'] ?? '')),
                    $status,
                    $sentAt,
                    $error,
                ]
            );
            $counts[$status]++;
            if (!$sent) {
                error_log(sprintf(
                    'Teacher duty email %s for teacher ID %d on %s: %s',
                    $type,
                    (int)$row['teacher_id'],
                    $weekStart->format('Y-m-d'),
                    (string)($result['message'] ?? 'Email delivery failed.')
                ));
            }
        }
    }
}
