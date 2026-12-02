<?php

declare(strict_types=1);

namespace E2060\Security;

/** Central allow-list mapping for authenticated HTTP routes. Unmapped routes fail closed. */
final class RoutePermissionPolicy
{
    public function permissionFor(string $method, string $path): ?string
    {
        $method = strtoupper($method);
        $path = '/' . trim(parse_url($path, PHP_URL_PATH) ?: '/', '/');
        if ($path === '//') $path = '/';
        if ($path === '/logout') return '';
        if ($path === '/subscription' && $method === 'GET') return '';
        if ($path === '/subscription/pay' && $method === 'POST') return '';
        if ($path === '/subscription/receipt' && $method === 'GET') return '';
        if (preg_match('#^/subscription/invoices/\d+$#', $path) && $method === 'GET') return '';
        if (in_array($path, ['/search', '/search/suggestions'], true) && $method === 'GET') return '';
        if (in_array($path, ['/account/security', '/account/password', '/account/photo'], true)
            || preg_match('#^/storage/uploads/teachers/[a-f0-9]{32}\.(jpg|png|webp)$#', $path)) return '';
        if (preg_match('#^/storage/uploads/students/photos/file_[a-f0-9]+\.(jpg|jpeg|png)$#', $path)) return '';
        if ($method === 'GET' && preg_match('#^/storage/uploads/users/[a-f0-9]{32}\.(jpg|png|webp)$#', $path)) return '';
        // These messaging routes enforce linked-parent and conversation-member checks in their handlers.
        if (($method === 'GET' && in_array($path, ['/messages/inbox', '/api/messages/conversations', '/api/users/search'], true))
            || ($method === 'POST' && in_array($path, ['/api/messages/send', '/api/messages/start-conversation', '/api/messages/delete-conversation'], true))) {
            return '';
        }
        if ($path === '/notifications' || preg_match('#^/notifications/\d+/read$#', $path)) return '';
        if ($path === '/finance/fees') return 'finance.fees.manage';
        if ($path === '/finance' && $method === 'GET') return 'finance.payments.view';
        if ($path === '/mpesa/initiate' && $method === 'POST') return 'finance.student_records.view';
        if ($path === '/mpesa/status' && $method === 'GET') return 'finance.student_records.view';
        if (preg_match('#^/mpesa/pay/\d+$#', $path) && $method === 'GET') return 'finance.student_records.view';
        if ($path === '/finance/payments' && $method === 'GET') return 'finance.payments.view';
        if ($path === '/finance/payments/bulk-cheque' && $method === 'GET') return 'finance.manage';
        if ($method === 'GET' && preg_match('#^/finance/(invoices(?:/[^/]+)?(?:/pdf)?|payments/[^/]+/receipt\.pdf)$#', $path)) return 'finance.student_records.view';
        if ($path === '/finance/scholarships/search' && $method === 'GET') return 'finance.manage';
        if ($path === '/data-exchange/students.pdf' && $method === 'GET') return 'students.view';
        if ($path === '/data-exchange/students/print' && $method === 'GET') return 'students.view';
        if (preg_match('#^/elearning/exams/\d+/(start|submit)$#', $path) && $method === 'POST') return 'elearning.view';
        if (preg_match('#^/elearning(?:/|$)#', $path)) return $method === 'GET' ? 'elearning.view' : 'elearning.manage';
        if ($path === '/dashboard') return 'system.view_dashboard';
        if ($path === '/dashboard/report-card.pdf') return 'system.view_dashboard';
        if (preg_match('#^/governance(?:/print)?$#', $path) && $method === 'GET') return 'system.view_settings';
        if (preg_match('#^/governance(?:/save|/\d+/delete)?$#', $path)) return 'system.manage_settings';
        if (str_starts_with($path, '/students/promotions')) return 'students.promote';

        $rules = [
            ['/^\/system\/(users|roles|settings|audit|audit-logs)(\/.*)?$/', 'system'],
            ['/^\/api\/users(\/.*)?$/', 'users.view'],
            ['/^\/finance(\/.*)?$/', 'finance'],
            ['/^\/data-exchange\/finance\.(pdf|xlsx)$/', 'finance.export'],
            ['/^\/data-exchange\/students\.xlsx$/', 'students.export'],
            ['/^\/data-exchange\/students\/(import|template\.xlsx)(\/.*)?$/', 'students.import'],
            ['/^\/data-exchange(\/.*)?$/', 'students.export'],
            ['/^\/students(\/.*)?$/', 'students'],
            ['/^\/teachers(\/.*)?$/', 'teachers'], ['/^\/api\/teachers(\/.*)?$/', 'teachers.view'],
            ['/^\/api\/classes(\/.*)?$/', 'academics'],
            ['/^\/(classes|subjects|departments)(\/.*)?$/', 'academics'], ['/^\/api\/subjects(\/.*)?$/', 'academics.view'],
            ['/^\/api\/assessments(\/.*)?$/', 'assessments'], ['/^\/api\/grading(\/.*)?$/', 'grading'],
            ['/^\/api\/(report-cards|transcripts)(\/.*)?$/', 'transcripts'],
            ['/^\/assessments(\/.*)?$/', 'assessments'], ['/^\/grading(\/.*)?$/', 'grading'],
            ['/^\/(transcripts|report-cards)(\/.*)?$/', 'transcripts'],
            ['/^\/reports(\/.*)?$/', 'reports.academic'],
            ['/^\/hr\/payroll(\/.*)?$/', 'hr.payroll'], ['/^\/hr(\/.*)?$/', 'hr'],
            ['/^\/attendance(\/.*)?$/', 'attendance'], ['/^\/timetable(\/.*)?$/', 'timetable'],
            ['/^\/transport(\/.*)?$/', 'transport'], ['/^\/library(\/.*)?$/', 'library'],
            ['/^\/discipline(\/.*)?$/', 'discipline'], ['/^\/resources(\/.*)?$/', 'resources'],
            ['/^\/(messages|announcements|sms)(\/.*)?$/', 'communication'],
        ];
        foreach ($rules as [$pattern, $key]) {
            if (!preg_match($pattern, $path)) continue;
            if ($key === 'system') {
                if (str_starts_with($path, '/system/users')) {
                    if ($method === 'GET') return 'users.view';
                    if (str_ends_with($path, '/deactivate')) return 'users.delete';
                    if (str_ends_with($path, '/update') || str_ends_with($path, '/password')
                        || str_ends_with($path, '/student-default-password')) return 'users.edit';
                    return 'users.create';
                }
                if (str_starts_with($path, '/system/roles')) return $method === 'GET' ? 'roles.view' : 'roles.manage';
                if (str_starts_with($path, '/system/audit')) return 'audit.view';
                return $method === 'GET' ? 'system.view_settings' : 'system.manage_settings';
            }
            if (in_array($key, ['finance', 'students', 'teachers', 'academics', 'assessments', 'grading', 'transcripts', 'hr', 'attendance', 'timetable', 'transport', 'library', 'discipline', 'resources', 'communication'], true)) {
                if ($key === 'finance') {
                    if ($method === 'GET' && preg_match('#^/finance/accounts(?:/\d+(?:/statement\.pdf)?)?$#', $path)) return 'finance.class_view';
                    if (preg_match('/\/(review|approve)(\/|$)/', $path)) return 'finance.approve';
                    if (preg_match('/\/audit(\/|$)/', $path)) return 'audit.view';
                    return $method === 'GET' ? 'finance.view' : 'finance.manage';
                }
                if ($key === 'assessments' && $method === 'POST' && (
                    $path === '/assessments/lock-group'
                    || preg_match('#^/assessments/\d+/(lock|unlock)$#', $path)
                )) return '';
                if ($key === 'assessments' && preg_match('/\/approve(\/|$)/', $path)) return 'results.approve';
                if ($key === 'assessments' && str_contains($path, '/marks')) return 'marks.enter';
                if ($key === 'transcripts') {
                    if ($method === 'GET') return 'transcripts.view';
                    if (str_contains($path, '/generate')) return 'transcripts.generate';
                    return 'transcripts.manage';
                }
                if ($key === 'grading' && preg_match('/\/(lock|approve)(\/|$)/', $path)) return 'results.approve';
                if ($key === 'grading' && preg_match('/\/submit(\/|$)/', $path)) return 'marks.enter';
                if ($key === 'grading' && preg_match('/\/(save-draft|bulk-import)(\/|$)/', $path)) return 'marks.enter';
                if ($key === 'grading' && preg_match('/\/(marks|enter)(\/|$)/', $path)) return 'marks.enter';
                if ($key === 'hr' && str_starts_with($path, '/hr/payroll')) return 'hr.payroll';
                if ($key === 'library' && str_starts_with($path, '/library/books')) {
                    if ($method === 'GET') return 'library.books.view';
                    if ($path === '/library/books') return 'library.books.manage';
                    return 'library.manage';
                }
                if (in_array($key, ['students', 'teachers'], true) && $method !== 'GET') return $key . '.manage';
                return $this->crud($method, $key);
            }
            return $key;
        }
        return null;
    }

    private function crud(string $method, string $resource): string
    {
        if ($method === 'GET') return $resource . '.view';
        return $resource . '.manage';
    }
}
