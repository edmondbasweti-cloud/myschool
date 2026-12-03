<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Services\AuthService;
use E2060\Services\PermissionService;
use E2060\Core\Database;
use E2060\Core\TenantManager;
use E2060\Services\PdfExportService;

class DashboardController extends Controller
{
    private AuthService $authService;
    private PermissionService $permissionService;
    private Database $db;

    public function __construct(
        AuthService $authService,
        PermissionService $permissionService,
        Database $db,
        private PdfExportService $pdf,
        private TenantManager $tenantManager
    )
    {
        $this->authService = $authService;
        $this->permissionService = $permissionService;
        $this->db = $db;
    }

    public function index(): string
    {
        $user = $this->authService->getCurrentUser();
        $role = strtolower(trim((string)($user['role_name'] ?? '')));
        if (($_GET['download'] ?? '') === 'report-card') {
            $this->studentReportCardPdf();
        }
        if ($role === 'admin') {
            return $this->deputyPortal($user);
        }
        if ($role === 'headteacher') {
            return $this->headteacherPortal($user);
        }
        if (in_array($role, ['teacher', 'parent', 'student'], true)) {
            return $this->portal($user, $role);
        }
        if (in_array($role, ['accounts', 'bursar'], true)) {
            return $this->accountsPortal($user);
        }
        if (in_array($role, ['dean of studies', 'dean'], true)) {
            return $this->deanPortal($user);
        }
        if ($role === 'librarian') {
            return $this->librarianPortal($user);
        }

        $tenantId = $this->tenantManager->tenantId();
        // ── Totals ──────────────────────────────────────────────
        $totalStudents  = (int)($this->db->queryOne("SELECT COUNT(*) c FROM students WHERE tenant_id=? AND deleted_at IS NULL", [$tenantId])['c'] ?? 0);
        $activeStudents = (int)($this->db->queryOne("SELECT COUNT(*) c FROM students WHERE tenant_id=? AND status='Active' AND deleted_at IS NULL", [$tenantId])['c'] ?? 0);
        $maleStudents   = (int)($this->db->queryOne("SELECT COUNT(*) c FROM students WHERE tenant_id=? AND gender='Male' AND deleted_at IS NULL", [$tenantId])['c'] ?? 0);
        $femaleStudents = (int)($this->db->queryOne("SELECT COUNT(*) c FROM students WHERE tenant_id=? AND gender='Female' AND deleted_at IS NULL", [$tenantId])['c'] ?? 0);
        $totalGrades    = (int)($this->db->queryOne("SELECT COUNT(*) c FROM grades WHERE tenant_id=? AND is_active=1", [$tenantId])['c'] ?? 0);
        $totalStreams    = (int)($this->db->queryOne("SELECT COUNT(*) c FROM streams WHERE tenant_id=? AND is_active=1", [$tenantId])['c'] ?? 0);
        $activeTeachers = (int)($this->db->queryOne("SELECT COUNT(*) c FROM teachers WHERE tenant_id=? AND deleted_at IS NULL AND is_active=1", [$tenantId])['c'] ?? 0);
        $totalSubjects  = (int)($this->db->queryOne("SELECT COUNT(*) c FROM subjects WHERE tenant_id=? AND is_active=1", [$tenantId])['c'] ?? 0);
        $currentClasses = (int)($this->db->queryOne("SELECT COUNT(*) c FROM classes WHERE tenant_id=? AND BINARY academic_year=BINARY CAST(YEAR(CURDATE()) AS CHAR)", [$tenantId])['c'] ?? 0);
        $parentGuardians = (int)($this->db->queryOne(
            "SELECT COUNT(DISTINCT contact) c
             FROM (
                 SELECT COALESCE(NULLIF(LOWER(TRIM(father_email)),''), NULLIF(TRIM(father_phone),''), NULLIF(LOWER(TRIM(father_name)),'')) AS contact
                 FROM students WHERE tenant_id=? AND deleted_at IS NULL
                 UNION ALL
                 SELECT COALESCE(NULLIF(LOWER(TRIM(mother_email)),''), NULLIF(TRIM(mother_phone),''), NULLIF(LOWER(TRIM(mother_name)),'')) AS contact
                 FROM students WHERE tenant_id=? AND deleted_at IS NULL
                 UNION ALL
                 SELECT COALESCE(NULLIF(LOWER(TRIM(guardian_email)),''), NULLIF(TRIM(guardian_phone),''), NULLIF(LOWER(TRIM(guardian_name)),'')) AS contact
                 FROM students WHERE tenant_id=? AND deleted_at IS NULL
             ) guardian_contacts
             WHERE contact IS NOT NULL",
            [$tenantId, $tenantId, $tenantId]
        )['c'] ?? 0);
        $nonTeachingStaff = (int)($this->db->queryOne(
            "SELECT COUNT(*) c
             FROM users u
             JOIN roles r ON r.id=u.role_id
             WHERE u.tenant_id=? AND u.deleted_at IS NULL AND u.is_active=1
               AND LOWER(TRIM(r.name)) NOT IN ('student','parent')
               AND LOWER(TRIM(r.name)) NOT LIKE '%teacher%'",
            [$tenantId]
        )['c'] ?? 0);
        $totalUsers     = (int)($this->db->queryOne("SELECT COUNT(*) c FROM users WHERE tenant_id=? AND deleted_at IS NULL AND is_active=1", [$tenantId])['c'] ?? 0);

        // ── Students by grade ────────────────────────────────────
        $byGrade = $this->db->query(
            "SELECT g.name, COUNT(s.id) AS total
             FROM grades g
             LEFT JOIN students s ON s.grade_id = g.id AND s.tenant_id=g.tenant_id AND s.deleted_at IS NULL
             WHERE g.tenant_id=? AND g.is_active = 1
             GROUP BY g.id, g.name
             ORDER BY g.level ASC",
            [$tenantId]
        );

        // ── Active students by fee payment status ─────────────────
        $feePaymentStatus = $this->db->query(
            "SELECT payment_status, COUNT(*) AS total
             FROM (
                 SELECT s.id,
                        CASE
                            WHEN COUNT(i.id)=0 THEN 'Not paid'
                            WHEN SUM(i.balance)<=0 THEN 'Paid in full'
                            WHEN SUM(i.paid_amount)>0 THEN 'Partial'
                            ELSE 'Not paid'
                        END AS payment_status
                 FROM students s
                 LEFT JOIN invoices i
                   ON i.student_id=s.id
                  AND i.tenant_id=s.tenant_id
                  AND i.status NOT IN ('Cancelled','Waived')
                  AND i.total_amount>0
                 WHERE s.tenant_id=? AND s.status='Active' AND s.deleted_at IS NULL
                 GROUP BY s.id
             ) student_fee_status
             GROUP BY payment_status",
            [$tenantId]
        );

        // ── Monthly admissions (last 6 months) ───────────────────
        $monthly = $this->db->query(
            "SELECT DATE_FORMAT(admission_date,'%b %Y') AS month,
                    DATE_FORMAT(admission_date,'%Y-%m') AS sort_key,
                    COUNT(*) AS total
             FROM students
             WHERE tenant_id=? AND deleted_at IS NULL
               AND admission_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
             GROUP BY sort_key, month
             ORDER BY sort_key ASC",
            [$tenantId]
        );

        // ── Finance stats ────────────────────────────────────────
        $totalBilled   = (float)($this->db->queryOne("SELECT COALESCE(SUM(total_amount),0) s FROM invoices WHERE tenant_id=? AND status<>'Cancelled'", [$tenantId])['s'] ?? 0);
        $totalCollected= (float)($this->db->queryOne(
            "SELECT COALESCE(SUM(p.amount),0) s FROM payments p
             JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Approved'
             WHERE p.tenant_id=?",
            [$tenantId]
        )['s'] ?? 0);
        $totalBalance  = (float)($this->db->queryOne("SELECT COALESCE(SUM(total_amount - paid_amount),0) s FROM invoices WHERE tenant_id=? AND status NOT IN ('Paid','Waived','Cancelled')", [$tenantId])['s'] ?? 0);
        $totalExpenses = (float)($this->db->queryOne("SELECT COALESCE(SUM(amount),0) s FROM expenses WHERE tenant_id=? AND status='Posted'", [$tenantId])['s'] ?? 0);
        $scholarshipTotals = $this->db->queryOne(
            "SELECT COALESCE(SUM(CASE WHEN scholarship_type='Paid' THEN amount ELSE 0 END),0) AS paid_total,
                    COALESCE(SUM(CASE WHEN scholarship_type='Free' THEN amount ELSE 0 END),0) AS free_total
             FROM finance_scholarship_awards award
             JOIN students student ON student.id=award.student_id
             WHERE student.tenant_id=? AND award.status='Approved'",
            [$tenantId]
        ) ?? [];
        $paidScholarships = (float)($scholarshipTotals['paid_total'] ?? 0);
        $freeScholarships = (float)($scholarshipTotals['free_total'] ?? 0);
        $overdueCount  = (int)($this->db->queryOne("SELECT COUNT(*) c FROM invoices WHERE tenant_id=? AND status='Overdue'", [$tenantId])['c'] ?? 0);
        $paidCount     = (int)($this->db->queryOne("SELECT COUNT(*) c FROM invoices WHERE tenant_id=? AND status='Paid'", [$tenantId])['c'] ?? 0);
        $unpaidCount   = (int)($this->db->queryOne("SELECT COUNT(*) c FROM invoices WHERE tenant_id=? AND status IN ('Unpaid','Partial','Partially Paid','Overdue')", [$tenantId])['c'] ?? 0);

        // ── Payment method breakdown ─────────────────────────────
        $paymentMethods = $this->db->query(
            "SELECT p.payment_method, COALESCE(SUM(p.amount),0) AS total
             FROM payments p JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Approved'
             WHERE p.tenant_id=? GROUP BY p.payment_method ORDER BY total DESC",
            [$tenantId]
        );

        // ── Monthly collections (last 6 months) ──────────────────
        $monthlyCollections = $this->db->query(
            "SELECT DATE_FORMAT(payment_date,'%b %Y') AS month,
                    DATE_FORMAT(payment_date,'%Y-%m') AS sort_key,
                    COALESCE(SUM(amount),0) AS total
             FROM payments p
             JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Approved'
             WHERE p.payment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
               AND p.tenant_id=?
             GROUP BY sort_key, month
             ORDER BY sort_key ASC",
            [$tenantId]
        );

        // ── Recent payments ──────────────────────────────────────
        $recentPayments = $this->db->query(
            "SELECT p.receipt_number, p.amount, p.payment_method, p.payment_date,
                    s.first_name, s.last_name, s.admission_number
             FROM payments p
             JOIN students s ON s.id = p.student_id AND s.tenant_id=p.tenant_id
             JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Approved'
             WHERE p.tenant_id=?
             ORDER BY p.created_at DESC
             LIMIT 5",
            [$tenantId]
        );

        // ── Recent admissions ────────────────────────────────────
        $recentStudents = $this->db->query(
            "SELECT s.first_name, s.last_name, s.admission_number, s.admission_date,
                    s.photo_path, s.gender, g.name AS grade_name, st.name AS stream_name
             FROM students s
             LEFT JOIN grades g ON g.id = s.grade_id AND g.tenant_id=s.tenant_id
             LEFT JOIN streams st ON st.id = s.stream_id AND st.tenant_id=s.tenant_id
             WHERE s.tenant_id=? AND s.deleted_at IS NULL
             ORDER BY s.created_at DESC
             LIMIT 6",
            [$tenantId]
        );

        return $this->view('dashboard/index', [
            'title'          => 'Dashboard - EBAS SOFTWARES',
            'user'           => $user,
            'totalStudents'  => $totalStudents,
            'activeStudents' => $activeStudents,
            'maleStudents'   => $maleStudents,
            'femaleStudents' => $femaleStudents,
            'totalGrades'    => $totalGrades,
            'totalStreams'    => $totalStreams,
            'activeTeachers' => $activeTeachers,
            'totalSubjects'  => $totalSubjects,
            'currentClasses' => $currentClasses,
            'parentGuardians' => $parentGuardians,
            'nonTeachingStaff' => $nonTeachingStaff,
            'totalUsers'     => $totalUsers,
            'byGrade'        => $byGrade,
            'feePaymentStatus' => $feePaymentStatus,
            'monthly'        => $monthly,
            'recentStudents'      => $recentStudents,
            'totalBilled'         => $totalBilled,
            'totalCollected'      => $totalCollected,
            'totalBalance'        => $totalBalance,
            'totalExpenses'       => $totalExpenses,
            'paidScholarships'    => $paidScholarships,
            'freeScholarships'    => $freeScholarships,
            'overdueCount'        => $overdueCount,
            'paidCount'           => $paidCount,
            'unpaidCount'         => $unpaidCount,
            'paymentMethods'      => $paymentMethods,
            'monthlyCollections'  => $monthlyCollections,
            'recentPayments'      => $recentPayments,
        ]);
    }

    private function accountsPortal(array $user): string
    {
        $tenantId = $this->tenantManager->tenantId();
        $summary = $this->db->queryOne(
            "SELECT COUNT(*) AS invoices,
                    COALESCE(SUM(total_amount),0) AS billed,
                    COALESCE(SUM(paid_amount),0) AS invoiced_paid,
                    COALESCE(SUM(balance),0) AS outstanding,
                    SUM(CASE WHEN balance>0 THEN 1 ELSE 0 END) AS open_invoices
             FROM invoices WHERE tenant_id=? AND status NOT IN ('Cancelled','Waived') AND total_amount>0",
            [$tenantId]
        ) ?? [];
        $collection = $this->db->queryOne(
            "SELECT COALESCE(SUM(CASE WHEN p.payment_date=CURRENT_DATE THEN p.amount ELSE 0 END),0) AS today,
                    COALESCE(SUM(p.amount),0) AS approved_total
             FROM payments p JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Approved'
             WHERE p.tenant_id=?",
            [$tenantId]
        ) ?? [];
        $pending = $this->db->queryOne(
            "SELECT COUNT(*) AS count,COALESCE(SUM(p.amount),0) AS amount
             FROM finance_payment_reviews r JOIN payments p ON p.id=r.payment_id WHERE r.status='Pending' AND p.tenant_id=?",
            [$tenantId]
        ) ?? [];
        $recent = $this->db->query(
            "SELECT p.id,p.receipt_number,p.amount,p.payment_date,p.payment_method,r.status,
                    CONCAT(s.first_name,' ',s.last_name) AS student_name,s.admission_number
             FROM payments p JOIN students s ON s.id=p.student_id AND s.tenant_id=p.tenant_id
             LEFT JOIN finance_payment_reviews r ON r.payment_id=p.id
             WHERE p.tenant_id=?
             ORDER BY p.payment_date DESC,p.id DESC LIMIT 7"
            , [$tenantId]
        );

        return $this->view('dashboard/role-portal', [
            'title' => 'Bursar Portal - EBAS SOFTWARES', 'user' => $user,
            'portalTitle' => 'Bursar & Accounts',
            'portalDescription' => 'Fee collections, payment review, and financial follow-up.',
            'portalStats' => [
                ['Invoices issued', number_format((int)($summary['invoices'] ?? 0)), 'All current invoice records'],
                ['Fees billed', 'KES ' . number_format((float)($summary['billed'] ?? 0), 2), 'Across school invoices'],
                ['Outstanding', 'KES ' . number_format((float)($summary['outstanding'] ?? 0), 2), number_format((int)($summary['open_invoices'] ?? 0)) . ' open invoices'],
                ['Collected today', 'KES ' . number_format((float)($collection['today'] ?? 0), 2), 'Approved payments'],
            ],
            'portalActions' => [
                ['Review payments', '/finance/approvals'], ['Invoices', '/finance/invoices'],
                ['Student accounts', '/finance/accounts'], ['Fee structures', '/finance/fees'],
                ['Expenses', '/finance/expenses'], ['Financial reports', '/finance/reports'],
            ],
            'portalSections' => [[
                'title' => 'Payment review queue',
                'summary' => number_format((int)($pending['count'] ?? 0)) . ' awaiting review · KES ' . number_format((float)($pending['amount'] ?? 0), 2),
                'rows' => array_map(static fn(array $row): array => [
                    'title' => $row['student_name'] . ' · ' . $row['receipt_number'],
                    'detail' => $row['admission_number'] . ' · ' . $row['payment_method'] . ' · ' . date('j M Y', strtotime($row['payment_date'])),
                    'badge' => $row['status'] ?: 'Unreviewed', 'href' => '/finance/approvals',
                ], $recent),
                'empty' => 'No recent payments have been recorded.',
            ]],
        ]);
    }

    private function deanPortal(array $user): string
    {
        $tenantId = $this->tenantManager->tenantId();
        $overview = $this->db->queryOne(
            "SELECT COUNT(DISTINCT a.id) AS assessments,
                    COUNT(DISTINCT CASE WHEN a.assessment_date>=CURRENT_DATE AND a.status IN ('Scheduled','Active') THEN a.id END) AS upcoming
             FROM assessments a WHERE a.tenant_id=?",
            [$tenantId]
        ) ?? [];
        $learners = $this->db->queryOne(
            "SELECT COUNT(*) AS total,SUM(status='Active' AND is_active=1) AS active
             FROM students WHERE tenant_id=? AND deleted_at IS NULL",
            [$tenantId]
        ) ?? [];
        $submissions = $this->db->queryOne(
            "SELECT COUNT(*) AS pending FROM assessment_submissions WHERE tenant_id=? AND status='Submitted'",
            [$tenantId]
        ) ?? [];
        $pendingRows = $this->db->query(
            "SELECT a.id,a.title,a.assessment_date,asub.status,g.name AS grade_name,st.name AS stream_name,c.stream_id,
                    sub.name AS subject_name,asub.submitted_count,asub.total_students
             FROM assessment_submissions asub
             JOIN assessments a ON a.id=asub.assessment_id AND a.tenant_id=asub.tenant_id
             JOIN classes c ON c.id=asub.class_id AND c.tenant_id=asub.tenant_id
             JOIN grades g ON g.id=c.grade_id AND g.tenant_id=c.tenant_id
             JOIN streams st ON st.id=c.stream_id AND st.tenant_id=c.tenant_id
             JOIN subjects sub ON sub.id=a.subject_id AND sub.tenant_id=a.tenant_id
             WHERE asub.tenant_id=? AND asub.status='Submitted'
             ORDER BY asub.submitted_at ASC,a.assessment_date DESC LIMIT 8"
            , [$tenantId]
        );
        $upcoming = $this->db->query(
            "SELECT a.id,a.title,a.assessment_date,g.name AS grade_name,st.name AS stream_name,sub.name AS subject_name
             FROM assessments a JOIN classes c ON c.id=a.class_id AND c.tenant_id=a.tenant_id
             JOIN grades g ON g.id=c.grade_id AND g.tenant_id=c.tenant_id
             JOIN streams st ON st.id=c.stream_id AND st.tenant_id=c.tenant_id
             JOIN subjects sub ON sub.id=a.subject_id AND sub.tenant_id=a.tenant_id
             WHERE a.tenant_id=? AND a.assessment_date>=CURRENT_DATE AND a.status IN ('Scheduled','Active')
             ORDER BY a.assessment_date,a.id LIMIT 6"
            , [$tenantId]
        );

        return $this->view('dashboard/role-portal', [
            'title' => 'Dean of Studies Portal - EBAS SOFTWARES', 'user' => $user,
            'portalTitle' => 'Dean of Studies',
            'portalDescription' => 'Academic oversight, assessment progress, and result approvals.',
            'portalStats' => [
                ['Students', number_format((int)($learners['active'] ?? 0)), number_format((int)($learners['total'] ?? 0)) . ' total records'],
                ['Assessments', number_format((int)($overview['assessments'] ?? 0)), 'Assessment sheets across classes'],
                ['Upcoming', number_format((int)($overview['upcoming'] ?? 0)), 'Scheduled or active'],
                ['Awaiting approval', number_format((int)($submissions['pending'] ?? 0)), 'Submitted mark sheets'],
            ],
            'portalActions' => [
                ['Assessments', '/assessments'], ['Review results', '/grading'],
                ['Transcripts', '/transcripts'], ['Academic reports', '/reports/academic'],
                ['Classes & subjects', '/classes'], ['Attendance', '/attendance'],
                ['Students', '/students'],
            ],
            'portalSections' => [
                [
                    'title' => 'Mark sheets awaiting approval', 'summary' => 'Review submitted class results',
                    'rows' => array_map(static fn(array $row): array => [
                        'title' => $row['title'] . ' · ' . $row['subject_name'],
                        'detail' => $row['grade_name'] . ' ' . $row['stream_name'] . ' · ' . (int)$row['submitted_count'] . ' / ' . (int)$row['total_students'] . ' marked',
                        'badge' => $row['status'], 'href' => '/assessments/' . (int)$row['id'] . '/results?scope=stream:' . (int)$row['stream_id'],
                    ], $pendingRows),
                    'empty' => 'No mark sheets are waiting for approval.',
                ],
                [
                    'title' => 'Upcoming assessments', 'summary' => 'Next scheduled school assessments',
                    'rows' => array_map(static fn(array $row): array => [
                        'title' => $row['title'] . ' · ' . $row['subject_name'],
                        'detail' => $row['grade_name'] . ' ' . $row['stream_name'],
                        'badge' => date('j M', strtotime($row['assessment_date'])), 'href' => '/assessments/' . (int)$row['id'],
                    ], $upcoming),
                    'empty' => 'No upcoming assessments are scheduled.',
                ],
            ],
        ]);
    }

    private function librarianPortal(array $user): string
    {
        $tenantId = $this->tenantManager->tenantId();
        $summary = $this->db->queryOne(
            "SELECT (SELECT COUNT(*) FROM library_books b
                     WHERE b.is_active=1 AND b.tenant_id=?) AS books,
                    (SELECT COUNT(*) FROM library_copies cp JOIN library_books b ON b.id=cp.book_id AND b.tenant_id=cp.tenant_id
                     WHERE cp.tenant_id=? AND cp.status='Available') AS available,
                    (SELECT COUNT(*) FROM library_loans l JOIN library_copies cp ON cp.id=l.copy_id AND cp.tenant_id=l.tenant_id
                     JOIN library_books b ON b.id=cp.book_id AND b.tenant_id=l.tenant_id
                     WHERE l.tenant_id=? AND l.returned_at IS NULL AND l.status='Borrowed') AS borrowed,
                    (SELECT COUNT(*) FROM library_loans l JOIN library_copies cp ON cp.id=l.copy_id AND cp.tenant_id=l.tenant_id
                     JOIN library_books b ON b.id=cp.book_id AND b.tenant_id=l.tenant_id
                     WHERE l.tenant_id=? AND l.returned_at IS NULL AND l.status='Borrowed' AND l.due_date<CURRENT_DATE) AS overdue,
                    (SELECT COUNT(*) FROM library_members m
                     WHERE m.tenant_id=? AND m.is_active=1) AS members",
            array_fill(0, 5, $tenantId)
        ) ?? [];
        $loans = $this->db->query(
            "SELECT b.title,b.author,l.due_date,l.status,
                    CASE m.member_type
                      WHEN 'Student' THEN CONCAT(s.first_name,' ',s.last_name)
                      WHEN 'Teacher' THEN CONCAT(tu.first_name,' ',tu.last_name)
                      ELSE CONCAT(su.first_name,' ',su.last_name)
                    END AS borrower
             FROM library_loans l
             JOIN library_copies c ON c.id=l.copy_id AND c.tenant_id=l.tenant_id
             JOIN library_books b ON b.id=c.book_id AND b.tenant_id=l.tenant_id
             JOIN library_members m ON m.id=l.member_id AND m.tenant_id=l.tenant_id
             LEFT JOIN students s ON s.id=m.student_id AND s.tenant_id=?
             LEFT JOIN teachers t ON t.id=m.teacher_id AND t.tenant_id=?
             LEFT JOIN users tu ON tu.id=t.user_id AND tu.tenant_id=?
             LEFT JOIN users su ON su.id=m.staff_user_id AND su.tenant_id=?
             WHERE l.tenant_id=? AND l.returned_at IS NULL AND l.status='Borrowed'
             ORDER BY l.due_date,l.id LIMIT 8"
            , [$tenantId,$tenantId,$tenantId,$tenantId,$tenantId]
        );
        $recentBooks = $this->db->query(
            "SELECT b.title,b.author,b.created_at,c.name AS category_name
             FROM library_books b
            LEFT JOIN library_categories c ON c.id=b.category_id AND c.tenant_id=b.tenant_id
            WHERE b.tenant_id=? AND b.is_active=1
             ORDER BY b.created_at DESC,b.id DESC LIMIT 6"
            , [$tenantId]
        );

        return $this->view('dashboard/role-portal', [
            'title' => 'Librarian Portal - EBAS SOFTWARES', 'user' => $user,
            'portalTitle' => 'Library',
            'portalDescription' => 'Manage the catalogue, circulation, members, and overdue returns.',
            'portalStats' => [
                ['Catalogue titles', number_format((int)($summary['books'] ?? 0)), 'Active books'],
                ['Available copies', number_format((int)($summary['available'] ?? 0)), 'Ready to issue'],
                ['Books on loan', number_format((int)($summary['borrowed'] ?? 0)), 'Currently borrowed'],
                ['Overdue', number_format((int)($summary['overdue'] ?? 0)), 'Require follow-up'],
                ['Active members', number_format((int)($summary['members'] ?? 0)), 'Registered library users'],
            ],
            'portalActions' => [
                ['Add book', '/library/books#add-book-title'],
                ['Add copies', '/library/inventory#add-copies-title'],
                ['Issue book', '/library/loans#checkout-title'],
                ['Record return', '/library/loans#active-loans-title'],
                ['Manage categories', '/library/categories#add-category-title'],
                ['Add borrower', '/library/members'],
                ['Overdue books', '/library/overdue'],
                ['Library reports', '/library/reports'],
            ],
            'portalSections' => [[
                'title' => 'Current loans and due dates',
                'summary' => number_format((int)($summary['borrowed'] ?? 0)) . ' active · ' . number_format((int)($summary['overdue'] ?? 0)) . ' overdue',
                'rows' => array_map(static fn(array $row): array => [
                    'title' => $row['title'], 'detail' => ($row['borrower'] ?: 'Library member') . ' · ' . $row['author'],
                    'badge' => (strtotime($row['due_date']) < strtotime('today') ? 'Overdue · ' : 'Due · ') . date('j M', strtotime($row['due_date'])),
                    'href' => '/library/loans',
                ], $loans),
                'empty' => 'There are no books currently on loan.',
            ], [
                'title' => 'Recently added titles',
                'summary' => 'Latest catalogue additions',
                'rows' => array_map(static fn(array $book): array => [
                    'title' => $book['title'],
                    'detail' => $book['author'] . ' · ' . ($book['category_name'] ?: 'Uncategorised') . ' · Added ' . date('j M Y', strtotime($book['created_at'])),
                    'badge' => 'New',
                    'href' => '/library/books',
                ], $recentBooks),
                'empty' => 'No titles have been added to the catalogue yet.',
            ]],
        ]);
    }

    /** Headteacher portal — full school overview like Superadmin, minus system/user management. */
    private function headteacherPortal(array $user): string
    {
        $tenantId = $this->tenantManager->tenantId();
        // Reuse all the same data queries as the Superadmin dashboard
        $totalStudents   = (int)($this->db->queryOne("SELECT COUNT(*) c FROM students WHERE tenant_id=? AND deleted_at IS NULL", [$tenantId])['c'] ?? 0);
        $activeStudents  = (int)($this->db->queryOne("SELECT COUNT(*) c FROM students WHERE tenant_id=? AND status='Active' AND deleted_at IS NULL", [$tenantId])['c'] ?? 0);
        $maleStudents    = (int)($this->db->queryOne("SELECT COUNT(*) c FROM students WHERE tenant_id=? AND gender='Male' AND deleted_at IS NULL", [$tenantId])['c'] ?? 0);
        $femaleStudents  = (int)($this->db->queryOne("SELECT COUNT(*) c FROM students WHERE tenant_id=? AND gender='Female' AND deleted_at IS NULL", [$tenantId])['c'] ?? 0);
        $totalGrades     = (int)($this->db->queryOne("SELECT COUNT(*) c FROM grades WHERE tenant_id=? AND is_active=1", [$tenantId])['c'] ?? 0);
        $totalStreams     = (int)($this->db->queryOne("SELECT COUNT(*) c FROM streams WHERE tenant_id=? AND is_active=1", [$tenantId])['c'] ?? 0);
        $activeTeachers  = (int)($this->db->queryOne("SELECT COUNT(*) c FROM teachers WHERE tenant_id=? AND deleted_at IS NULL AND is_active=1", [$tenantId])['c'] ?? 0);
        $totalSubjects   = (int)($this->db->queryOne("SELECT COUNT(*) c FROM subjects WHERE tenant_id=? AND is_active=1", [$tenantId])['c'] ?? 0);
        $currentClasses  = (int)($this->db->queryOne("SELECT COUNT(*) c FROM classes WHERE tenant_id=? AND BINARY academic_year=BINARY CAST(YEAR(CURDATE()) AS CHAR)", [$tenantId])['c'] ?? 0);
        $parentGuardians = (int)($this->db->queryOne(
            "SELECT COUNT(DISTINCT contact) c
             FROM (
                 SELECT COALESCE(NULLIF(LOWER(TRIM(father_email)),''), NULLIF(TRIM(father_phone),''), NULLIF(LOWER(TRIM(father_name)),'')) AS contact
                 FROM students WHERE tenant_id=? AND deleted_at IS NULL
                 UNION ALL
                 SELECT COALESCE(NULLIF(LOWER(TRIM(mother_email)),''), NULLIF(TRIM(mother_phone),''), NULLIF(LOWER(TRIM(mother_name)),'')) AS contact
                 FROM students WHERE tenant_id=? AND deleted_at IS NULL
                 UNION ALL
                 SELECT COALESCE(NULLIF(LOWER(TRIM(guardian_email)),''), NULLIF(TRIM(guardian_phone),''), NULLIF(LOWER(TRIM(guardian_name)),'')) AS contact
                 FROM students WHERE tenant_id=? AND deleted_at IS NULL
             ) guardian_contacts
             WHERE contact IS NOT NULL",
            [$tenantId, $tenantId, $tenantId]
        )['c'] ?? 0);

        $byGrade = $this->db->query(
            "SELECT g.name, COUNT(s.id) AS total FROM grades g
             LEFT JOIN students s ON s.grade_id=g.id AND s.tenant_id=g.tenant_id AND s.deleted_at IS NULL
             WHERE g.tenant_id=? AND g.is_active=1 GROUP BY g.id,g.name ORDER BY g.level ASC",
            [$tenantId]
        );
        $monthly = $this->db->query(
            "SELECT DATE_FORMAT(admission_date,'%b %Y') AS month,
                    DATE_FORMAT(admission_date,'%Y-%m') AS sort_key, COUNT(*) AS total
             FROM students WHERE tenant_id=? AND deleted_at IS NULL
               AND admission_date>=DATE_SUB(CURDATE(),INTERVAL 6 MONTH)
             GROUP BY sort_key,month ORDER BY sort_key ASC",
            [$tenantId]
        );

        // Finance
        $totalBilled      = (float)($this->db->queryOne("SELECT COALESCE(SUM(total_amount),0) s FROM invoices WHERE tenant_id=? AND status<>'Cancelled'", [$tenantId])['s'] ?? 0);
        $totalCollected   = (float)($this->db->queryOne("SELECT COALESCE(SUM(p.amount),0) s FROM payments p JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Approved' WHERE p.tenant_id=?", [$tenantId])['s'] ?? 0);
        $totalBalance     = (float)($this->db->queryOne("SELECT COALESCE(SUM(total_amount-paid_amount),0) s FROM invoices WHERE tenant_id=? AND status NOT IN ('Paid','Waived','Cancelled')", [$tenantId])['s'] ?? 0);
        $totalExpenses    = (float)($this->db->queryOne("SELECT COALESCE(SUM(amount),0) s FROM expenses WHERE tenant_id=? AND status='Posted'", [$tenantId])['s'] ?? 0);
        $scholarshipTotals = $this->db->queryOne(
            "SELECT COALESCE(SUM(CASE WHEN scholarship_type='Paid' THEN amount ELSE 0 END),0) AS paid_total,
                    COALESCE(SUM(CASE WHEN scholarship_type='Free' THEN amount ELSE 0 END),0) AS free_total
             FROM finance_scholarship_awards award JOIN students student ON student.id=award.student_id
             WHERE student.tenant_id=? AND award.status='Approved'",
            [$tenantId]
        ) ?? [];
        $paidScholarships = (float)($scholarshipTotals['paid_total'] ?? 0);
        $freeScholarships = (float)($scholarshipTotals['free_total'] ?? 0);
        $overdueCount     = (int)($this->db->queryOne("SELECT COUNT(*) c FROM invoices WHERE tenant_id=? AND status='Overdue'", [$tenantId])['c'] ?? 0);
        $monthlyCollections = $this->db->query(
            "SELECT DATE_FORMAT(payment_date,'%b %Y') AS month,
                    DATE_FORMAT(payment_date,'%Y-%m') AS sort_key,
                    COALESCE(SUM(amount),0) AS total
             FROM payments p JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Approved'
             WHERE p.tenant_id=? AND p.payment_date>=DATE_SUB(CURDATE(),INTERVAL 6 MONTH)
             GROUP BY sort_key,month ORDER BY sort_key ASC",
            [$tenantId]
        );
        $paymentMethods = $this->db->query(
            "SELECT p.payment_method, COALESCE(SUM(p.amount),0) AS total
             FROM payments p JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Approved'
             WHERE p.tenant_id=? GROUP BY p.payment_method ORDER BY total DESC",
            [$tenantId]
        );
        $feePaymentStatus = $this->db->query(
            "SELECT payment_status, COUNT(*) AS total FROM (
                SELECT s.id, CASE WHEN COUNT(i.id)=0 THEN 'Not paid'
                    WHEN SUM(i.balance)<=0 THEN 'Paid in full'
                    WHEN SUM(i.paid_amount)>0 THEN 'Partial' ELSE 'Not paid' END AS payment_status
                FROM students s LEFT JOIN invoices i ON i.student_id=s.id AND i.tenant_id=s.tenant_id
                  AND i.status NOT IN ('Cancelled','Waived') AND i.total_amount>0
                WHERE s.tenant_id=? AND s.status='Active' AND s.deleted_at IS NULL GROUP BY s.id
             ) t GROUP BY payment_status",
            [$tenantId]
        );
        $recentPayments = $this->db->query(
            "SELECT p.receipt_number,p.amount,p.payment_method,p.payment_date,
                    s.first_name,s.last_name,s.admission_number
             FROM payments p JOIN students s ON s.id=p.student_id AND s.tenant_id=p.tenant_id
             JOIN finance_payment_reviews r ON r.payment_id=p.id AND r.status='Approved'
             WHERE p.tenant_id=? ORDER BY p.created_at DESC LIMIT 5",
            [$tenantId]
        );

        // Attendance today
        $attendanceToday = $this->db->queryOne(
            'SELECT COUNT(DISTINCT student_id) AS marked,
                    COUNT(DISTINCT CASE WHEN status="Present" THEN student_id END) AS present,
                    COUNT(DISTINCT CASE WHEN status="Absent" THEN student_id END) AS absent,
                    COUNT(DISTINCT CASE WHEN status="Late" THEN student_id END) AS late
             FROM attendance a JOIN classes c ON c.id=a.class_id
             WHERE c.tenant_id=? AND attendance_date=CURRENT_DATE',
            [$tenantId]
        ) ?? ['marked'=>0,'present'=>0,'absent'=>0,'late'=>0];

        // Upcoming assessments
        $upcomingAssessments = $this->db->query(
            'SELECT a.id,a.title,a.assessment_date,sub.name AS subject_name,
                    g.name AS grade_name,st.name AS stream_name
             FROM assessments a JOIN classes c ON c.id=a.class_id
             JOIN subjects sub ON sub.id=a.subject_id JOIN grades g ON g.id=c.grade_id
             JOIN streams st ON st.id=c.stream_id AND st.tenant_id=c.tenant_id
             WHERE a.tenant_id=? AND c.tenant_id=a.tenant_id
               AND a.assessment_date>=CURRENT_DATE AND a.status IN ("Scheduled","Active")
             ORDER BY a.assessment_date,a.id LIMIT 8',
            [$tenantId]
        );

        $recentStudents = $this->db->query(
            "SELECT s.first_name,s.last_name,s.admission_number,s.admission_date,
                    s.photo_path,s.gender,g.name AS grade_name,st.name AS stream_name
             FROM students s LEFT JOIN grades g ON g.id=s.grade_id AND g.tenant_id=s.tenant_id
             LEFT JOIN streams st ON st.id=s.stream_id AND st.tenant_id=s.tenant_id
             WHERE s.tenant_id=? AND s.deleted_at IS NULL ORDER BY s.created_at DESC LIMIT 6",
            [$tenantId]
        );

        $announcements = $this->db->query(
            "SELECT a.id,a.title,a.body,a.priority,a.published_at,
                    (r.announcement_id IS NOT NULL) AS is_read
             FROM school_announcements a
             LEFT JOIN school_announcement_reads r ON r.announcement_id=a.id AND r.tenant_id=a.tenant_id AND r.user_id=?
             WHERE a.tenant_id=? AND a.is_active=1 AND a.audience IN ('all','teacher') AND a.published_at<=NOW()
               AND (a.expires_at IS NULL OR a.expires_at>NOW())
             ORDER BY CASE a.priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 ELSE 2 END,
                      a.published_at DESC,a.id DESC LIMIT 5",
            [(int)$user['id'], $tenantId]
        );

        return $this->view('dashboard/headteacher', [
            'title'               => 'Headteacher Portal - EBAS SOFTWARES',
            'user'                => $user,
            'totalStudents'       => $totalStudents,
            'activeStudents'      => $activeStudents,
            'maleStudents'        => $maleStudents,
            'femaleStudents'      => $femaleStudents,
            'totalGrades'         => $totalGrades,
            'totalStreams'        => $totalStreams,
            'activeTeachers'      => $activeTeachers,
            'totalSubjects'       => $totalSubjects,
            'currentClasses'      => $currentClasses,
            'parentGuardians'     => $parentGuardians,
            'byGrade'             => $byGrade,
            'monthly'             => $monthly,
            'totalBilled'         => $totalBilled,
            'totalCollected'      => $totalCollected,
            'totalBalance'        => $totalBalance,
            'totalExpenses'       => $totalExpenses,
            'paidScholarships'    => $paidScholarships,
            'freeScholarships'    => $freeScholarships,
            'overdueCount'        => $overdueCount,
            'monthlyCollections'  => $monthlyCollections,
            'paymentMethods'      => $paymentMethods,
            'feePaymentStatus'    => $feePaymentStatus,
            'recentPayments'      => $recentPayments,
            'attendanceToday'     => $attendanceToday,
            'upcomingAssessments' => $upcomingAssessments,
            'recentStudents'      => $recentStudents,
            'announcements'       => $announcements,
        ]);
    }

    /** Deputy Headteacher overview. This intentionally excludes Finance and Payroll data. */
    private function deputyPortal(array $user): string
    {
        $tenantId = $this->tenantManager->tenantId();
        $overview = $this->db->queryOne(
            "SELECT
                (SELECT COUNT(*) FROM students WHERE tenant_id=? AND deleted_at IS NULL) AS students_total,
                (SELECT COUNT(*) FROM students WHERE tenant_id=? AND deleted_at IS NULL AND status='Active' AND is_active=1) AS students_active,
                (SELECT COUNT(*) FROM teachers WHERE tenant_id=? AND deleted_at IS NULL AND is_active=1) AS teachers_active,
                (SELECT COUNT(*) FROM classes WHERE tenant_id=? AND BINARY academic_year=BINARY CAST(YEAR(CURDATE()) AS CHAR)) AS classes_current_year",
            [$tenantId, $tenantId, $tenantId, $tenantId]
        ) ?? ['students_total'=>0,'students_active'=>0,'teachers_active'=>0,'classes_current_year'=>0];
        $attendanceToday = $this->db->queryOne(
            'SELECT COUNT(DISTINCT student_id) AS marked,
                    COUNT(DISTINCT CASE WHEN status="Present" THEN student_id END) AS present,
                    COUNT(DISTINCT CASE WHEN status="Absent" THEN student_id END) AS absent,
                    COUNT(DISTINCT CASE WHEN status="Late" THEN student_id END) AS late,
                    COUNT(DISTINCT CASE WHEN status="Excused" THEN student_id END) AS excused
             FROM attendance a JOIN classes c ON c.id=a.class_id
             WHERE c.tenant_id=? AND a.attendance_date=CURRENT_DATE',
            [$tenantId]
        ) ?? ['marked'=>0,'present'=>0,'absent'=>0,'late'=>0,'excused'=>0];
        $upcomingAssessments = $this->db->query(
            'SELECT a.id,a.title,a.assessment_date,a.status,sub.name AS subject_name,
                    g.name AS grade_name,st.name AS stream_name
             FROM assessments a JOIN classes c ON c.id=a.class_id
             JOIN subjects sub ON sub.id=a.subject_id JOIN grades g ON g.id=c.grade_id
             JOIN streams st ON st.id=c.stream_id AND st.tenant_id=c.tenant_id
             WHERE a.tenant_id=? AND c.tenant_id=a.tenant_id
               AND a.assessment_date>=CURRENT_DATE AND a.status IN ("Scheduled","Active")
             ORDER BY a.assessment_date,a.id LIMIT 8',
            [$tenantId]
        );
        $gradeSummary = $this->db->query(
            "SELECT g.name,COUNT(s.id) AS total,
                    SUM(CASE WHEN s.status='Active' AND s.is_active=1 THEN 1 ELSE 0 END) AS active
             FROM grades g LEFT JOIN students s ON s.grade_id=g.id AND s.tenant_id=g.tenant_id AND s.deleted_at IS NULL
             WHERE g.tenant_id=? AND g.is_active=1 GROUP BY g.id,g.name,g.level ORDER BY g.level LIMIT 8",
            [$tenantId]
        );
        $recentAdmissions = $this->db->query(
            'SELECT s.id,s.first_name,s.last_name,s.admission_number,s.admission_date,
                    g.name AS grade_name,st.name AS stream_name
             FROM students s LEFT JOIN grades g ON g.id=s.grade_id AND g.tenant_id=s.tenant_id
             LEFT JOIN streams st ON st.id=s.stream_id AND st.tenant_id=s.tenant_id
             WHERE s.tenant_id=? AND s.deleted_at IS NULL ORDER BY s.created_at DESC,s.id DESC LIMIT 6',
            [$tenantId]
        );
        $announcements = $this->db->query(
            "SELECT a.id,a.title,a.body,a.priority,a.published_at,
                    (r.announcement_id IS NOT NULL) AS is_read
             FROM school_announcements a
             LEFT JOIN school_announcement_reads r ON r.announcement_id=a.id AND r.tenant_id=a.tenant_id AND r.user_id=?
             WHERE a.tenant_id=? AND a.is_active=1 AND a.audience IN ('all','teacher') AND a.published_at<=NOW()
               AND (a.expires_at IS NULL OR a.expires_at>NOW())
             ORDER BY CASE a.priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 ELSE 2 END,
                      a.published_at DESC,a.id DESC LIMIT 5",
            [(int)$user['id'], $tenantId]
        );
        $unreadNotices = (int)($this->db->queryOne(
            "SELECT COUNT(*) AS total FROM school_announcements a
             LEFT JOIN school_announcement_reads r ON r.announcement_id=a.id AND r.tenant_id=a.tenant_id AND r.user_id=?
             WHERE a.tenant_id=? AND a.is_active=1 AND a.audience IN ('all','teacher') AND a.published_at<=NOW()
               AND (a.expires_at IS NULL OR a.expires_at>NOW()) AND r.announcement_id IS NULL",
            [(int)$user['id'], $tenantId]
        )['total'] ?? 0);
        $_SESSION['portal_notification_counts'][(int)$user['id']] = $unreadNotices;

        return $this->view('dashboard/deputy', [
            'title' => 'Deputy Headteacher Portal - EBAS SOFTWARES',
            'user' => $user,
            'overview' => $overview,
            'attendanceToday' => $attendanceToday,
            'upcomingAssessments' => $upcomingAssessments,
            'gradeSummary' => $gradeSummary,
            'recentAdmissions' => $recentAdmissions,
            'announcements' => $announcements,
            'unreadNotices' => $unreadNotices,
        ]);
    }

    public function studentReportCardPdf(): never
    {
        $user = $this->authService->getCurrentUser();
        $tenantId = $this->tenantManager->tenantId();
        if (!$user || strtolower(trim((string)($user['role_name'] ?? ''))) !== 'student'
            || !$this->permissionService->can('system.view_dashboard')) {
            http_response_code(403);
            echo \E2060\Core\ErrorPage::respond(403);
            exit;
        }

        $student = $this->db->queryOne(
            'SELECT s.id,s.first_name,s.middle_name,s.last_name,s.admission_number,g.name AS grade_name,st.name AS stream_name
             FROM students s LEFT JOIN grades g ON g.id=s.grade_id AND g.tenant_id=s.tenant_id
             LEFT JOIN streams st ON st.id=s.stream_id AND st.tenant_id=s.tenant_id
             WHERE s.portal_user_id=? AND s.tenant_id=? AND s.deleted_at IS NULL LIMIT 1',
            [(int)$user['id'], $tenantId]
        );
        if (!$student) {
            http_response_code(404);
            echo \E2060\Core\ErrorPage::respond(404, 'No student profile is linked to this account.');
            exit;
        }

        // Read each source separately. academic_year columns can have different
        // collations in older school databases, which makes a UNION fail in MySQL.
        $termGradePeriod = $this->db->queryOne(
            'SELECT academic_year,term,updated_at AS recent_at FROM term_grades
             WHERE student_id=? AND tenant_id=? ORDER BY academic_year DESC,term DESC,updated_at DESC LIMIT 1',
            [(int)$student['id'], $tenantId]
        );
        $assessmentPeriod = $this->db->queryOne(
            'SELECT a.academic_year,a.term,MAX(a.assessment_date) AS recent_at
             FROM student_marks sm JOIN assessments a ON a.id=sm.assessment_id AND a.tenant_id=sm.tenant_id
             JOIN classes c ON c.id=a.class_id AND c.tenant_id=a.tenant_id
             LEFT JOIN assessment_submissions submission ON submission.assessment_id=a.id AND submission.class_id=c.id AND submission.tenant_id=a.tenant_id
             WHERE sm.student_id=? AND sm.tenant_id=? AND sm.is_marked=1
               AND (submission.status IN ("Approved","Locked") OR a.is_locked=1)
             GROUP BY a.academic_year,a.term ORDER BY a.academic_year DESC,a.term DESC,recent_at DESC LIMIT 1',
            [(int)$student['id'], $tenantId]
        );
        $periodCandidates = array_values(array_filter([$termGradePeriod, $assessmentPeriod]));
        usort($periodCandidates, static function (array $left, array $right): int {
            return ((int)$right['academic_year'] <=> (int)$left['academic_year'])
                ?: ((int)$right['term'] <=> (int)$left['term'])
                ?: strcmp((string)$right['recent_at'], (string)$left['recent_at']);
        });
        $period = $periodCandidates[0] ?? null;
        if (!$period) {
            http_response_code(404);
            echo \E2060\Core\ErrorPage::respond(404, 'There are no published results to include in a report card yet.');
            exit;
        }

        $subjects = $this->db->query(
            'SELECT sub.code AS subject_code,COALESCE(tg.weighted_score,tg.total_score) AS score,
                    tg.grade_code,tg.grade_name,tg.position_in_class AS position,tg.remarks AS teacher_remarks
             FROM term_grades tg JOIN subjects sub ON sub.id=tg.subject_id AND sub.tenant_id=tg.tenant_id
             WHERE tg.student_id=? AND tg.tenant_id=? AND tg.academic_year=? AND tg.term=? ORDER BY sub.name',
            [(int)$student['id'], $tenantId, (string)$period['academic_year'], (int)$period['term']]
        );
        if (!$subjects) {
            $subjects = $this->db->query(
                'SELECT sub.code AS subject_code,
                        ROUND(SUM(CASE WHEN sm.score IS NOT NULL AND sm.special_code IS NULL AND a.max_score>0
                          THEN COALESCE(sm.score/a.max_score*100,sm.percentage)*COALESCE(at.weight_percentage,100) ELSE 0 END)
                          / NULLIF(SUM(CASE WHEN sm.score IS NOT NULL AND sm.special_code IS NULL AND a.max_score>0
                          THEN COALESCE(at.weight_percentage,100) ELSE 0 END),0),2) AS score,
                        SUBSTRING_INDEX(GROUP_CONCAT(CASE WHEN sm.grade_code IS NOT NULL THEN sm.grade_code END
                          ORDER BY a.assessment_date DESC,a.id DESC),",",1) AS grade_code,
                        GROUP_CONCAT(DISTINCT NULLIF(sm.teacher_comment,"") SEPARATOR "; ") AS teacher_remarks
                 FROM student_marks sm JOIN assessments a ON a.id=sm.assessment_id AND a.tenant_id=sm.tenant_id
                 JOIN classes c ON c.id=a.class_id AND c.tenant_id=a.tenant_id
                 JOIN assessment_types at ON at.id=a.assessment_type_id AND at.tenant_id=a.tenant_id
                 JOIN subjects sub ON sub.id=a.subject_id AND sub.tenant_id=a.tenant_id
                 LEFT JOIN assessment_submissions submission ON submission.assessment_id=a.id AND submission.class_id=c.id AND submission.tenant_id=a.tenant_id
                 WHERE sm.student_id=? AND sm.tenant_id=? AND sm.is_marked=1 AND a.academic_year=? AND a.term=?
                   AND (submission.status IN ("Approved","Locked") OR a.is_locked=1)
                 GROUP BY sub.id,sub.code,sub.name ORDER BY sub.name',
                [(int)$student['id'], $tenantId, (string)$period['academic_year'], (int)$period['term']]
            );
        }
        if (!$subjects) {
            http_response_code(404);
            echo \E2060\Core\ErrorPage::respond(404, 'There are no published subject results for the latest report period.');
            exit;
        }

        $escape = static fn($value): string => htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
        $fullName = trim(implode(' ', array_filter([$student['first_name'], $student['middle_name'], $student['last_name']])));
        $rows = '';
        $scores = [];
        foreach ($subjects as $subject) {
            $score = $subject['score'];
            if ($score !== null && $score !== '') $scores[] = (float)$score;
            $rows .= '<tr><td>'.$escape($subject['subject_code'] ?? '—').'</td><td>'.($score === null || $score === '' ? '—' : number_format((float)$score, 1).'%').'</td>'
                . '<td>'.$escape($subject['grade_code'] ?: $subject['grade_name'] ?: '—').'</td><td>'.($subject['position'] ? $escape($subject['position']) : '—').'</td><td>'.$escape($subject['teacher_remarks'] ?: '—').'</td></tr>';
        }
        $average = $scores ? number_format(array_sum($scores) / count($scores), 1).'%' : '—';
        $html = '<h2 style="text-align:center;color:#176b43;margin-bottom:4px">Student Report Card</h2>'
            . '<p style="text-align:center;margin-top:0">Academic Year '.$escape($period['academic_year']).' · Term '.$escape($period['term']).'</p>'
            . '<table width="100%" cellpadding="6" style="border-collapse:collapse;margin:14px 0"><tr><td><b>Student</b><br>'.$escape($fullName).'</td><td><b>Admission No.</b><br>'.$escape($student['admission_number']).'</td><td><b>Class</b><br>'.$escape(trim(($student['grade_name'] ?? '').' '.($student['stream_name'] ?? ''))).'</td></tr></table>'
            . '<table width="100%" cellpadding="6" style="border-collapse:collapse;font-size:10pt"><thead><tr style="background:#eaf3ed"><th align="left">Subject code</th><th align="left">Score</th><th align="left">Grade</th><th align="left">Position</th><th align="left">Teacher remarks</th></tr></thead><tbody>'.$rows.'</tbody></table>'
            . '<p style="text-align:right;margin-top:12px"><b>Average score: '.$average.'</b></p>';
        $pdf = $this->pdf->render('Student Report Card', $html, 'system.view_dashboard');
        $filename = 'report-card-'.$period['academic_year'].'-term-'.$period['term'].'.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="'.$filename.'"');
        header('Content-Length: '.strlen($pdf));
        header('Cache-Control: private, no-store, max-age=0');
        echo $pdf;
        exit;
    }

    private function portal(array $user, string $role): string
    {
        $tenantId = $this->tenantManager->tenantId();
        $portalData = ['classes' => [], 'children' => [], 'marks' => [], 'student' => null, 'online_exams' => [], 'upcoming_assessments' => [], 'attendance_today' => []];
        $portalData['unread_notification_count'] = (int)($this->db->queryOne(
            "SELECT COUNT(*) AS total FROM school_announcements a
            LEFT JOIN school_announcement_reads r ON r.announcement_id=a.id AND r.tenant_id=a.tenant_id AND r.user_id=?
             WHERE a.is_active=1 AND a.audience IN ('all', ?) AND a.published_at<=NOW()
              AND a.tenant_id=? AND (a.expires_at IS NULL OR a.expires_at>NOW()) AND r.announcement_id IS NULL",
            [(int)$user['id'], $role, $tenantId]
        )['total'] ?? 0);
        $_SESSION['portal_notification_counts'][(int)$user['id']] = $portalData['unread_notification_count'];
        if ($role === 'teacher') {
            $teacher = $this->db->queryOne(
                'SELECT id, employee_number, department, specialization, photo_path FROM teachers WHERE user_id=? AND tenant_id=? AND is_active=1 AND deleted_at IS NULL LIMIT 1',
                [(int)$user['id'], $tenantId]
            );
            if ($teacher) {
                $portalData['classes'] = $this->db->query(
                    'SELECT c.id,c.academic_year,c.grade_id,c.stream_id,g.name AS grade_name,st.name AS stream_name,s.name AS subject_name,
                     (SELECT COUNT(*) FROM students learner WHERE learner.tenant_id=c.tenant_id AND learner.grade_id=c.grade_id AND learner.stream_id=c.stream_id
                       AND learner.status="Active" AND learner.is_active=1 AND learner.deleted_at IS NULL) AS student_count,
                     (SELECT COUNT(*) FROM assessments a WHERE a.class_id=c.id AND a.tenant_id=c.tenant_id AND a.status IN ("Scheduled","Active") AND a.is_locked=0) AS pending_assessments,
                     (SELECT a.id FROM assessments a WHERE a.class_id=c.id AND a.tenant_id=c.tenant_id ORDER BY a.assessment_date DESC,a.id DESC LIMIT 1) AS latest_assessment_id
                     FROM classes c JOIN grades g ON g.id=c.grade_id AND g.tenant_id=c.tenant_id
                     JOIN streams st ON st.id=c.stream_id AND st.tenant_id=c.tenant_id
                     JOIN subjects s ON s.id=c.subject_id AND s.tenant_id=c.tenant_id
                     WHERE c.teacher_id=? AND c.tenant_id=? ORDER BY g.level,st.name,s.name LIMIT 30',
                    [(int)$teacher['id'], $tenantId]
                );
                $portalData['upcoming_assessments'] = $this->db->query(
                    'SELECT a.id,a.title,a.assessment_date,a.status,s.name AS subject_name,g.name AS grade_name,st.name AS stream_name
                     FROM assessments a JOIN classes c ON c.id=a.class_id AND c.tenant_id=a.tenant_id
                     JOIN subjects s ON s.id=a.subject_id AND s.tenant_id=a.tenant_id
                     JOIN grades g ON g.id=c.grade_id AND g.tenant_id=c.tenant_id
                     JOIN streams st ON st.id=c.stream_id AND st.tenant_id=c.tenant_id
                     WHERE c.teacher_id=? AND a.tenant_id=? AND a.assessment_date>=CURRENT_DATE AND a.status IN ("Scheduled","Active")
                     ORDER BY a.assessment_date,a.id LIMIT 6',
                    [(int)$teacher['id'], $tenantId]
                );
                $portalData['attendance_today'] = $this->db->queryOne(
                    'SELECT COUNT(*) AS marked,SUM(a.status="Present") AS present,SUM(a.status="Absent") AS absent,
                            SUM(a.status="Late") AS late
                     FROM attendance a JOIN classes c ON c.id=a.class_id
                     WHERE c.teacher_id=? AND c.tenant_id=? AND a.attendance_date=CURRENT_DATE',
                    [(int)$teacher['id'], $tenantId]
                ) ?? ['marked'=>0,'present'=>0,'absent'=>0,'late'=>0];
            }
            $portalData['teacher'] = $teacher;
        } elseif ($role === 'parent') {
            $email = strtolower(trim((string)$user['email']));
            $parentLink = '(s.tenant_id=? AND (LOWER(TRIM(s.father_email))=? OR LOWER(TRIM(s.mother_email))=? OR LOWER(TRIM(s.guardian_email))=?))';
            $parentParams = [$tenantId, $email, $email, $email];
            $portalData['children'] = $this->db->query(
                'SELECT s.id,s.first_name,s.middle_name,s.last_name,s.admission_number,s.status,s.photo_path,s.gender,g.name AS grade_name,st.name AS stream_name,
                 COALESCE((SELECT SUM(i.balance) FROM invoices i WHERE i.student_id=s.id AND i.tenant_id=s.tenant_id AND i.status NOT IN ("Cancelled","Waived")),0) AS fee_balance,
                 (SELECT COUNT(*) FROM attendance a JOIN classes ac ON ac.id=a.class_id AND ac.tenant_id=s.tenant_id
                    WHERE a.student_id=s.id AND a.status="Absent" AND a.attendance_date>=DATE_SUB(CURDATE(),INTERVAL 30 DAY)) AS recent_absences,
                 (SELECT ROUND(100*SUM(a.status="Present")/NULLIF(COUNT(*),0),1) FROM attendance a JOIN classes ac ON ac.id=a.class_id AND ac.tenant_id=s.tenant_id
                    WHERE a.student_id=s.id AND a.attendance_date>=DATE_SUB(CURDATE(),INTERVAL 30 DAY)) AS present_rate
                 FROM students s LEFT JOIN grades g ON g.id=s.grade_id AND g.tenant_id=s.tenant_id
                 LEFT JOIN streams st ON st.id=s.stream_id AND st.tenant_id=s.tenant_id
                 WHERE s.deleted_at IS NULL AND ' . $parentLink . '
                 ORDER BY s.first_name,s.last_name', $parentParams
            );
            $portalData['marks'] = $this->db->query(
                'SELECT tg.student_id,s.first_name,s.last_name,sub.name AS subject_name,tg.grade_code,tg.grade_name,tg.academic_year,tg.term
                 FROM term_grades tg JOIN students s ON s.id=tg.student_id AND s.tenant_id=tg.tenant_id
                 JOIN subjects sub ON sub.id=tg.subject_id AND sub.tenant_id=tg.tenant_id
                 WHERE s.deleted_at IS NULL AND ' . $parentLink . '
                 ORDER BY tg.academic_year DESC,tg.term DESC,tg.updated_at DESC LIMIT 30', $parentParams
            );
            $portalData['attendance_history'] = $this->db->query(
                'SELECT a.attendance_date,a.status,a.remarks,s.id AS student_id,s.first_name,s.last_name
                 FROM attendance a JOIN students s ON s.id=a.student_id
                 JOIN classes c ON c.id=a.class_id AND c.tenant_id=s.tenant_id
                 WHERE s.deleted_at IS NULL AND ' . $parentLink . '
                 ORDER BY a.attendance_date DESC,a.id DESC LIMIT 16', $parentParams
            );
            $portalData['attendance_summary'] = $this->db->queryOne(
                'SELECT COUNT(*) AS total,SUM(a.status="Present") AS present,SUM(a.status="Absent") AS absent,
                        SUM(a.status="Late") AS late,SUM(a.status="Excused") AS excused,
                        ROUND(100*SUM(a.status="Present")/NULLIF(COUNT(*),0),1) AS present_rate
                 FROM attendance a JOIN students s ON s.id=a.student_id
                 JOIN classes c ON c.id=a.class_id AND c.tenant_id=s.tenant_id
                 WHERE s.deleted_at IS NULL AND a.attendance_date>=DATE_SUB(CURDATE(),INTERVAL 30 DAY) AND ' . $parentLink,
                $parentParams
            ) ?? ['total'=>0,'present'=>0,'absent'=>0,'late'=>0,'excused'=>0,'present_rate'=>0];
            $portalData['fee_invoices'] = $this->db->query(
                'SELECT i.id,i.invoice_number,i.academic_year,i.term,i.total_amount,i.paid_amount,i.balance,i.status,i.due_date,
                        s.first_name,s.last_name
                 FROM invoices i JOIN students s ON s.id=i.student_id AND s.tenant_id=i.tenant_id
                 WHERE s.deleted_at IS NULL AND i.status<>"Cancelled" AND ' . $parentLink . '
                 ORDER BY CASE WHEN i.balance>0 THEN 0 ELSE 1 END,i.due_date DESC,i.id DESC LIMIT 12', $parentParams
            );
            $portalData['fee_payments'] = $this->db->query(
                'SELECT p.id,p.invoice_id,p.receipt_number,p.amount,p.payment_method,p.payment_date,s.first_name,s.last_name
                 FROM payments p JOIN students s ON s.id=p.student_id AND s.tenant_id=p.tenant_id
                 JOIN finance_payment_reviews review ON review.payment_id=p.id AND review.status="Approved"
                 WHERE s.deleted_at IS NULL AND ' . $parentLink . '
                 ORDER BY p.payment_date DESC,p.id DESC LIMIT 10', $parentParams
            );
            $portalData['elearning_courses'] = $this->db->query(
                'SELECT ec.id,ec.title,GROUP_CONCAT(DISTINCT CONCAT(s.first_name," ",s.last_name) ORDER BY s.first_name SEPARATOR ", ") AS child_names,
                        sub.name AS subject_name,g.name AS grade_name,st.name AS stream_name,
                        CONCAT(u.first_name," ",u.last_name) AS teacher_name,
                        COUNT(DISTINCT el.id) AS lesson_count,COUNT(DISTINCT m.id) AS material_count
                 FROM students s JOIN class_enrollments ce ON ce.student_id=s.id AND ce.status="Enrolled"
                 JOIN classes c ON c.id=ce.class_id AND c.tenant_id=s.tenant_id JOIN elearning_courses ec ON ec.class_id=c.id AND ec.is_published=1
                 JOIN subjects sub ON sub.id=c.subject_id AND sub.tenant_id=c.tenant_id
                 JOIN grades g ON g.id=c.grade_id AND g.tenant_id=c.tenant_id
                 JOIN streams st ON st.id=c.stream_id AND st.tenant_id=c.tenant_id
                 JOIN teachers t ON t.id=ec.teacher_id AND t.tenant_id=c.tenant_id
                 JOIN users u ON u.id=t.user_id AND u.tenant_id=t.tenant_id
                 LEFT JOIN elearning_sections es ON es.course_id=ec.id
                 LEFT JOIN elearning_lessons el ON el.section_id=es.id AND el.is_published=1
                 LEFT JOIN elearning_materials m ON m.lesson_id=el.id AND m.is_active=1 AND m.removed_at IS NULL
                 WHERE s.deleted_at IS NULL AND ' . $parentLink . '
                 GROUP BY ec.id,ec.title,sub.name,g.name,st.name,u.first_name,u.last_name
                 ORDER BY ec.title LIMIT 12', $parentParams
            );
            $portalData['online_exam_results'] = $this->db->query(
                'SELECT e.id AS exam_id,e.title,e.status AS exam_status,a.status AS attempt_status,a.score_points,a.max_points,a.percentage,a.submitted_at,
                        s.first_name,s.last_name,sub.name AS subject_name,g.name AS grade_name,st.name AS stream_name
                 FROM elearning_online_attempts a JOIN elearning_online_exams e ON e.id=a.exam_id
                 JOIN elearning_courses ec ON ec.id=e.course_id JOIN classes c ON c.id=ec.class_id
                 JOIN subjects sub ON sub.id=c.subject_id AND sub.tenant_id=c.tenant_id
                 JOIN grades g ON g.id=c.grade_id AND g.tenant_id=c.tenant_id
                 JOIN streams st ON st.id=c.stream_id AND st.tenant_id=c.tenant_id
                 JOIN students s ON s.id=a.student_id AND s.tenant_id=c.tenant_id
                 WHERE s.deleted_at IS NULL AND ' . $parentLink . '
                 ORDER BY COALESCE(a.submitted_at,a.started_at) DESC LIMIT 12', $parentParams
            );
            $portalData['parent_announcements'] = $this->db->query(
                "SELECT a.id,a.title,a.body,a.priority,a.published_at,(r.announcement_id IS NOT NULL) AS is_read
                 FROM school_announcements a                  LEFT JOIN school_announcement_reads r ON r.announcement_id=a.id AND r.tenant_id=a.tenant_id AND r.user_id=?
                 WHERE a.tenant_id=? AND a.is_active=1 AND a.audience IN ('all','parent') AND a.published_at<=NOW()
                   AND (a.expires_at IS NULL OR a.expires_at>NOW())
                 ORDER BY CASE a.priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 ELSE 2 END,a.published_at DESC,a.id DESC LIMIT 8",
                [(int)$user['id'], $tenantId]
            );
        } else {
            $student = $this->db->queryOne(
                'SELECT s.id,s.first_name,s.middle_name,s.last_name,s.admission_number,s.status,s.photo_path,s.gender,g.name AS grade_name,st.name AS stream_name
                 FROM students s LEFT JOIN grades g ON g.id=s.grade_id AND g.tenant_id=s.tenant_id
                 LEFT JOIN streams st ON st.id=s.stream_id AND st.tenant_id=s.tenant_id
                 WHERE s.portal_user_id=? AND s.tenant_id=? AND s.deleted_at IS NULL LIMIT 1',
                [(int)$user['id'], $tenantId]
            );
            if ($student && empty($student['photo_path']) && !empty($user['photo_path'])) {
                $student['photo_path'] = $user['photo_path'];
            }
            $portalData['student'] = $student;
            if ($student) {
                $feeBalance = $this->db->queryOne(
                    'SELECT COALESCE(SUM(balance),0) AS balance
                     FROM invoices
                     WHERE student_id=? AND tenant_id=? AND status NOT IN ("Cancelled","Waived")',
                    [(int)$student['id'], $tenantId]
                );
                $portalData['fee_balance'] = (float)($feeBalance['balance'] ?? 0);
                $portalData['online_exams'] = $this->db->query(
                    "SELECT e.id,e.title,e.opens_at,e.closes_at,ec.title AS course_title,sub.name AS subject_name,
                            (SELECT COUNT(*) FROM elearning_online_questions q WHERE q.exam_id=e.id) AS question_count,
                            a.status AS attempt_status,a.score_points,a.max_points,a.percentage,
                            (e.opens_at IS NULL OR e.opens_at<=NOW()) AND (e.closes_at IS NULL OR e.closes_at>=NOW()) AS is_open
                     FROM students learner
                     JOIN class_enrollments ce ON ce.student_id=learner.id AND ce.status='Enrolled'
                     JOIN classes c ON c.id=ce.class_id AND c.tenant_id=learner.tenant_id
                     JOIN elearning_courses ec ON ec.class_id=c.id AND ec.is_published=1
                     JOIN elearning_online_exams e ON e.course_id=ec.id AND e.status='Published'
                     JOIN subjects sub ON sub.id=c.subject_id AND sub.tenant_id=c.tenant_id
                     LEFT JOIN elearning_online_attempts a ON a.exam_id=e.id AND a.student_id=learner.id
                     WHERE learner.id=? AND learner.portal_user_id=? AND learner.tenant_id=? AND learner.status='Active'
                       AND learner.is_active=1 AND learner.deleted_at IS NULL
                       AND (a.id IS NOT NULL OR e.closes_at IS NULL OR e.closes_at>=NOW())
                     ORDER BY CASE
                                WHEN a.id IS NULL AND (e.opens_at IS NULL OR e.opens_at<=NOW())
                                     AND (e.closes_at IS NULL OR e.closes_at>=NOW()) THEN 0
                                WHEN a.status='InProgress' THEN 1
                                WHEN a.status='Submitted' THEN 2
                                ELSE 3
                              END,
                              COALESCE(e.opens_at,e.created_at),e.id DESC
                     LIMIT 20",
                    [(int)$student['id'], (int)$user['id'], $tenantId]
                );
                $portalData['attendance'] = $this->db->queryOne(
                    'SELECT COUNT(*) AS total, SUM(status="Present") AS present, SUM(status="Absent") AS absent,
                            SUM(status="Late") AS late, SUM(status="Excused") AS excused,
                            ROUND(100*SUM(status="Present")/NULLIF(COUNT(*),0),1) AS present_rate
                     FROM attendance a JOIN classes c ON c.id=a.class_id
                     WHERE a.student_id=? AND c.tenant_id=? AND a.attendance_date>=DATE_SUB(CURDATE(),INTERVAL 30 DAY)',
                    [(int)$student['id'], $tenantId]
                ) ?? ['total'=>0,'present'=>0,'absent'=>0,'late'=>0,'excused'=>0,'present_rate'=>0];
                $portalData['recent_attendance'] = $this->db->query(
                    'SELECT a.attendance_date,a.status,a.remarks FROM attendance a JOIN classes c ON c.id=a.class_id
                     WHERE a.student_id=? AND c.tenant_id=? ORDER BY a.attendance_date DESC,a.id DESC LIMIT 8',
                    [(int)$student['id'], $tenantId]
                );
                $portalData['marks'] = $this->db->query(
                    'SELECT sub.name AS subject_name,tg.grade_code,tg.grade_name,tg.academic_year,tg.term,tg.updated_at
                     FROM term_grades tg JOIN subjects sub ON sub.id=tg.subject_id AND sub.tenant_id=tg.tenant_id
                     WHERE tg.student_id=? AND tg.tenant_id=?
                     ORDER BY tg.academic_year DESC,tg.term DESC,tg.updated_at DESC LIMIT 10',
                    [(int)$student['id'], $tenantId]
                );
                $portalData['assessment_marks'] = $this->db->query(
                    'SELECT a.id AS assessment_id,a.title,a.academic_year,a.term,a.assessment_date,
                            sub.name AS subject_name,a.max_score,sm.score,sm.percentage,sm.grade_code,sm.special_code,
                            sm.is_missing,sm.is_irregular
                     FROM student_marks sm
                     JOIN assessments a ON a.id=sm.assessment_id AND a.tenant_id=sm.tenant_id
                     JOIN classes c ON c.id=a.class_id AND c.tenant_id=a.tenant_id
                     JOIN subjects sub ON sub.id=a.subject_id AND sub.tenant_id=a.tenant_id
                     LEFT JOIN assessment_submissions submission ON submission.assessment_id=a.id AND submission.class_id=c.id AND submission.tenant_id=a.tenant_id
                     WHERE sm.student_id=? AND sm.tenant_id=? AND sm.is_marked=1
                       AND (submission.status IN ("Approved","Locked") OR a.is_locked=1)
                     ORDER BY a.academic_year DESC,a.term DESC,a.assessment_date DESC,a.id DESC LIMIT 20',
                    [(int)$student['id'], $tenantId]
                );
                $portalData['courses'] = $this->db->query(
                    'SELECT ec.id,ec.title,ec.description,sub.name AS subject_name,
                            CONCAT(u.first_name," ",u.last_name) AS teacher_name,
                            COUNT(DISTINCT el.id) AS lesson_count,COUNT(DISTINCT m.id) AS material_count,
                            MAX(el.updated_at) AS latest_lesson_update
                     FROM class_enrollments ce
                     JOIN classes c ON c.id=ce.class_id AND c.tenant_id=?
                     JOIN elearning_courses ec ON ec.class_id=c.id AND ec.is_published=1
                     JOIN subjects sub ON sub.id=c.subject_id AND sub.tenant_id=c.tenant_id
                     JOIN teachers t ON t.id=ec.teacher_id AND t.tenant_id=c.tenant_id
                     JOIN users u ON u.id=t.user_id AND u.tenant_id=t.tenant_id
                     LEFT JOIN elearning_sections es ON es.course_id=ec.id
                     LEFT JOIN elearning_lessons el ON el.section_id=es.id AND el.is_published=1
                     LEFT JOIN elearning_materials m ON m.lesson_id=el.id AND m.is_active=1 AND m.removed_at IS NULL
                     WHERE ce.student_id=? AND ce.status="Enrolled"
                     GROUP BY ec.id,ec.title,ec.description,sub.name,u.first_name,u.last_name
                     ORDER BY COALESCE(MAX(el.updated_at),ec.updated_at) DESC,ec.id DESC LIMIT 6',
                    [$tenantId, (int)$student['id']]
                );
                $portalData['announcements'] = $this->db->query(
                    "SELECT a.id,a.title,a.body,a.priority,a.published_at,
                            (r.announcement_id IS NOT NULL) AS is_read
                     FROM school_announcements a
                     LEFT JOIN school_announcement_reads r ON r.announcement_id=a.id AND r.tenant_id=a.tenant_id AND r.user_id=?
                     WHERE a.tenant_id=? AND a.is_active=1 AND a.audience IN ('all','student') AND a.published_at<=NOW()
                       AND (a.expires_at IS NULL OR a.expires_at>NOW())
                     ORDER BY CASE a.priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 ELSE 2 END,
                              a.published_at DESC,a.id DESC LIMIT 5",
                    [(int)$user['id'], $tenantId]
                );
            }
        }
        return $this->view('dashboard/portal', [
            'title' => ucfirst($role) . ' Portal - EBAS SOFTWARES', 'user' => $user,
            'portalRole' => $role, 'portalData' => $portalData,
        ]);
    }
}
