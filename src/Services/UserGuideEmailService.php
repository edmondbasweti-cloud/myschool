<?php

declare(strict_types=1);

namespace E2060\Services;

use Throwable;

final class UserGuideEmailService
{
    private const ALL_GUIDES = [
        [
            'title' => 'Getting started',
            'steps' => [
                'Sign in using the account details supplied by your school. Change any temporary password immediately.',
                'Use the dashboard and navigation menu to open features available to your role.',
                'Check the academic year, grade, stream, and term before saving school records.',
                'Keep your password private and sign out when using a shared device.',
            ],
            'links' => [['Dashboard', '/dashboard'], ['Account security', '/account/security']],
        ],
        [
            'title' => 'School administration',
            'steps' => [
                'Complete school information and term dates in Settings before entering the new term.',
                'Set up grades, streams, subjects, teachers, and class assignments before student enrolment.',
                'Review attendance, assessments, approved results, reports, and school notices.',
                'Create user accounts with the least access needed; permissions control which actions each role can use.',
            ],
            'links' => [['School settings', '/system/settings'], ['Users', '/system/users'], ['Teachers', '/teachers'], ['Classes', '/classes']],
        ],
        [
            'title' => 'Teacher guide',
            'steps' => [
                'Check My Classes and confirm the assigned grade, stream, and subject.',
                'Mark attendance for the correct class and date, review the entries, then save.',
                'Enter assessment marks, save the mark sheet, and submit it for review.',
                'Use eLearning for published courses and materials; class teachers can also review their class information.',
            ],
            'links' => [['Teachers', '/teachers'], ['Attendance', '/attendance'], ['Assessments', '/assessments'], ['eLearning', '/elearning']],
        ],
        [
            'title' => 'Academic leadership guide',
            'steps' => [
                'Review assessment schedules and mark sheets submitted by teachers.',
                'Approve or return results using the assessment review workflow.',
                'Check grading, transcripts, attendance, and academic reports for the selected term.',
            ],
            'links' => [['Assessments', '/assessments'], ['Grading', '/grading'], ['Reports', '/reports']],
        ],
        [
            'title' => 'Accounts and bursar guide',
            'steps' => [
                'Set up fee structures for the correct academic year and term.',
                'Review invoices, student balances, payment records, and receipts.',
                'Follow the payment approval workflow and keep supporting references accurate.',
                'Use finance reports to review billed, collected, and outstanding amounts.',
            ],
            'links' => [['Finance', '/finance'], ['Invoices', '/finance/invoices'], ['Fee structures', '/finance/fees']],
        ],
        [
            'title' => 'Librarian guide',
            'steps' => [
                'Maintain book categories, catalogue records, and copy inventory.',
                'Issue an available copy to the correct member and confirm its due date.',
                'Record returns against the correct loan and review overdue items.',
            ],
            'links' => [['Library', '/library'], ['Books', '/library/books'], ['Loans', '/library/loans']],
        ],
        [
            'title' => 'Parent guide',
            'steps' => [
                'Check that your children are linked to the email address registered with the school.',
                'Review attendance, published results, fee statements, and receipts for each child.',
                'Read school notices and use the messaging feature when available.',
            ],
            'links' => [['Dashboard', '/dashboard'], ['Attendance', '/attendance'], ['Finance', '/finance']],
        ],
        [
            'title' => 'Student guide',
            'steps' => [
                'Sign in with the admission number provided by the school and change the temporary password.',
                'Open My Learning for published courses, lessons, and learning resources.',
                'Check attendance and published results; ask a teacher about incorrect entries.',
                'Keep login details private and contact the school if you cannot access your account.',
            ],
            'links' => [['Dashboard', '/dashboard'], ['eLearning', '/elearning'], ['Account security', '/account/security']],
        ],
    ];

    public function __construct(
        private EmailService $email,
        private ?SchoolInformationService $schoolInformation = null
    )
    {
    }

    public function send(
        string $recipient,
        string $recipientName,
        string $role,
        string $schoolName = '',
        ?string $tenantSlug = null,
        string $accountName = ''
    ): array {
        $recipient = trim($recipient);
        if (filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
            error_log('User guide email skipped because no valid recipient address is available for role ' . trim($role) . '.');
            return ['success' => false, 'configured' => false, 'message' => 'No valid recipient email address is available.'];
        }

        $schoolName = trim($schoolName);
        if ($schoolName === '') {
            try {
                $schoolName = trim((string)(($this->schoolInformation ?? new SchoolInformationService())->get()['name'] ?? ''));
            } catch (Throwable $exception) {
                error_log('Unable to load school name for user guide email: ' . $exception->getMessage());
            }
        }
        $schoolName = $schoolName ?: trim((string)($_ENV['SCHOOL_NAME'] ?? '')) ?: 'Your school';
        $role = trim($role) ?: 'User';
        $message = $this->compose($recipientName, $role, $schoolName, $tenantSlug, $accountName);

        try {
            $result = $this->email->send($recipient, $message['subject'], $message['body']);
        } catch (Throwable $exception) {
            error_log('User guide email delivery threw an exception for role ' . $role . ': ' . $exception->getMessage());
            return ['success' => false, 'configured' => true, 'message' => 'The guide email could not be sent.'];
        }

        if (empty($result['success'])) {
            $status = empty($result['configured']) ? 'SMTP is not configured.' : 'The mail provider rejected the message.';
            error_log('User guide email delivery failed for role ' . $role . ': ' . $status);
            $result['message'] = $status;
        }

        return $result;
    }

    public function compose(
        string $recipientName,
        string $role,
        string $schoolName,
        ?string $tenantSlug = null,
        string $accountName = ''
    ): array {
        $recipientName = trim($recipientName) ?: 'there';
        $schoolName = trim($schoolName) ?: 'Your school';
        $role = trim($role) ?: 'User';
        $sections = $this->guidesForRole($role);
        $baseUrl = $this->baseUrl($tenantSlug);
        $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $guideHtml = '';
        foreach ($sections as $section) {
            $guideHtml .= '<h2 style="color:#176b43;font-size:17px;margin:26px 0 10px;">' . $escape($section['title']) . '</h2><ul style="padding-left:22px;margin:0;">';
            foreach ($section['steps'] as $step) {
                $guideHtml .= '<li style="color:#3f5147;line-height:1.55;margin:0 0 8px;">' . $escape($step) . '</li>';
            }
            $guideHtml .= '</ul>';
            if ($baseUrl !== '' && $section['links'] !== []) {
                $links = [];
                foreach ($section['links'] as [$label, $path]) {
                    $links[] = '<a href="' . $escape($baseUrl . $path) . '" style="color:#087a48;text-decoration:none;">' . $escape($label) . '</a>';
                }
                $guideHtml .= '<p style="font-size:13px;line-height:1.8;margin:10px 0 0;">' . implode(' &nbsp;&middot;&nbsp; ', $links) . '</p>';
            }
        }

        $logoUrl = $baseUrl !== '' ? $baseUrl . '/assets/images/ebas-softwares-logo.png' : '';
        $logo = $logoUrl !== ''
            ? '<img src="' . $escape($logoUrl) . '" width="170" alt="EBAS SOFTWARES" style="border:0;display:block;height:auto;max-width:100%;">'
            : '<strong style="color:#fff;font-size:18px;">EBAS SOFTWARES</strong>';
        $loginButton = $baseUrl !== ''
            ? '<p style="margin:22px 0;"><a href="' . $escape($baseUrl . '/login') . '" style="background:#087a48;border-radius:7px;color:#fff;display:inline-block;font-weight:700;padding:12px 20px;text-decoration:none;">Open your school system</a></p>'
            : '';
        $accountNote = trim($accountName) !== ''
            ? '<p style="color:#53645a;font-size:14px;">This guide is for the account belonging to <strong>' . $escape(trim($accountName)) . '</strong>.</p>'
            : '';

        $body = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
            . '<body style="background:#f2f6f3;color:#20342a;font-family:Arial,Helvetica,sans-serif;margin:0;padding:24px 12px;">'
            . '<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;"><tr><td align="center">'
            . '<table role="presentation" cellpadding="0" cellspacing="0" width="620" style="background:#fff;border:1px solid #e1eae3;border-collapse:separate;border-radius:12px;max-width:620px;width:100%;overflow:hidden;">'
            . '<tr><td style="background:#087a48;padding:22px 28px;">' . $logo . '</td></tr>'
            . '<tr><td style="padding:28px;">'
            . '<p style="color:#087a48;font-size:12px;font-weight:700;letter-spacing:1px;margin:0 0 8px;text-transform:uppercase;">Your EBAS system guide</p>'
            . '<h1 style="color:#20342a;font-size:25px;line-height:1.25;margin:0 0 14px;">Welcome to ' . $escape($schoolName) . '</h1>'
            . '<p style="font-size:15px;line-height:1.6;margin:0 0 14px;">Hello ' . $escape($recipientName) . ',</p>'
            . '<p style="color:#3f5147;font-size:15px;line-height:1.6;margin:0 0 10px;">Here is your getting-started guide for the <strong>' . $escape($role) . '</strong> account.</p>'
            . $accountNote
            . '<p style="color:#53645a;font-size:14px;line-height:1.6;margin:0;">Your menus and actions depend on your assigned permissions. If an item is unavailable, contact your school administrator.</p>'
            . $loginButton
            . $guideHtml
            . '<p style="background:#f0f7f2;border-left:3px solid #087a48;color:#3f5147;font-size:13px;line-height:1.6;margin:24px 0 0;padding:12px 14px;">Keep your password private. EBAS support will never ask you to send it by email.</p>'
            . '</td></tr>'
            . '<tr><td style="background:#0a1f14;color:#d6e3da;padding:22px 28px;">'
            . $logo
            . '<p style="color:#d6e3da;font-size:13px;line-height:1.6;margin:12px 0 4px;"><strong>EBAS SOFTWARES</strong> &middot; School management, CBC/CBE academics, finance, staff management, communication, and reporting.</p>'
            . '<p style="color:#aabbb0;font-size:11px;line-height:1.5;margin:0;">This guide was sent for ' . $escape($schoolName) . '. Please contact your school administrator for account support.</p>'
            . '</td></tr></table></td></tr></table></body></html>';

        $subjectRole = trim((string)preg_replace('/[\x00-\x1F\x7F]+/', ' ', $role));
        $subjectSchool = trim((string)preg_replace('/[\x00-\x1F\x7F]+/', ' ', $schoolName));
        return [
            'subject' => 'Your ' . $subjectRole . ' guide for ' . $subjectSchool . ' - EBAS SOFTWARES',
            'body' => $body,
            'guide_count' => count($sections),
        ];
    }

    private function guidesForRole(string $role): array
    {
        $normalized = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', ' ', $role)));
        $leadershipRoles = [
            'superadmin',
            'super admin',
            'admin',
            'headteacher',
            'head teacher',
            'deputy headteacher',
            'deputy head teacher',
            'school administrator',
        ];
        if (in_array($normalized, $leadershipRoles, true)) {
            return self::ALL_GUIDES;
        }

        $guideIndex = match (true) {
            str_contains($normalized, 'teacher') && !str_contains($normalized, 'dean') => 2,
            str_contains($normalized, 'dean'), str_contains($normalized, 'academic') => 3,
            str_contains($normalized, 'account'), str_contains($normalized, 'bursar'), str_contains($normalized, 'finance') => 4,
            str_contains($normalized, 'librar') => 5,
            str_contains($normalized, 'parent'), str_contains($normalized, 'guardian') => 6,
            str_contains($normalized, 'student') => 7,
            default => null,
        };

        if ($guideIndex === null) {
            return [self::ALL_GUIDES[0]];
        }

        return [self::ALL_GUIDES[0], self::ALL_GUIDES[$guideIndex]];
    }

    private function baseUrl(?string $tenantSlug): string
    {
        $appUrl = trim((string)($_ENV['APP_URL'] ?? ''));
        $parts = $appUrl !== '' ? parse_url($appUrl) : false;
        if (!is_array($parts)
            || !in_array(strtolower((string)($parts['scheme'] ?? '')), ['http', 'https'], true)
            || empty($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])) {
            return '';
        }

        $scheme = strtolower((string)$parts['scheme']);
        $host = strtolower((string)$parts['host']);
        $path = rtrim((string)($parts['path'] ?? ''), '/');
        $port = isset($parts['port']) ? ':' . (int)$parts['port'] : '';
        $baseDomain = strtolower(trim((string)($_ENV['SAAS_BASE_DOMAIN'] ?? ''), " \t\n\r\0\x0B."));
        $tenantSlug = $tenantSlug ?? trim((string)($_ENV['TENANT_SLUG'] ?? ''));

        if ($tenantSlug !== ''
            && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $tenantSlug)
            && $baseDomain !== ''
            && preg_match('/^[a-z0-9.-]+$/D', $baseDomain)) {
            $host = $tenantSlug . '.' . $baseDomain;
        }

        if (!preg_match('/^[a-z0-9.-]+$/D', $host)) {
            return '';
        }

        return $scheme . '://' . $host . $port . $path;
    }
}
