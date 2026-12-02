<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Security\RoutePermissionPolicy;
use PHPUnit\Framework\TestCase;

final class RoutePermissionPolicyTest extends TestCase
{
    private RoutePermissionPolicy $policy;

    protected function setUp(): void { $this->policy = new RoutePermissionPolicy(); }

    public function testDeputyAdminFinanceRoutesRequireFinancialPermission(): void
    {
        self::assertSame('finance.student_records.view', $this->policy->permissionFor('GET', '/finance/invoices'));
        self::assertSame('finance.view', $this->policy->permissionFor('GET', '/finance/reports'));
        self::assertSame('finance.manage', $this->policy->permissionFor('GET', '/finance/payments/bulk-cheque'));
        self::assertSame('finance.manage', $this->policy->permissionFor('POST', '/finance/payments/bulk-cheque'));
        self::assertSame('finance.manage', $this->policy->permissionFor('GET', '/finance/scholarships/search'));
        self::assertSame('finance.manage', $this->policy->permissionFor('POST', '/finance/scholarships/12/edit'));
        self::assertSame('finance.manage', $this->policy->permissionFor('POST', '/finance/scholarships/12/reverse'));
        self::assertSame('finance.manage', $this->policy->permissionFor('POST', '/finance/invoices/12/payments'));
        self::assertSame('hr.payroll', $this->policy->permissionFor('GET', '/hr/payroll'));
    }

    public function testMpesaFeePaymentRoutesRequireLinkedStudentFinanceAccess(): void
    {
        self::assertSame('finance.student_records.view', $this->policy->permissionFor('GET', '/mpesa/pay/42'));
        self::assertSame('finance.student_records.view', $this->policy->permissionFor('POST', '/mpesa/initiate'));
        self::assertSame('finance.student_records.view', $this->policy->permissionFor('GET', '/mpesa/status'));
        self::assertNull($this->policy->permissionFor('POST', '/mpesa/status'));
    }

    public function testLeaveManagementRoutesUseHRPermissions(): void
    {
        self::assertSame('hr.view', $this->policy->permissionFor('GET', '/hr/leave'));
        self::assertSame('hr.view', $this->policy->permissionFor('GET', '/hr/leave/report.csv'));
        self::assertSame('hr.manage', $this->policy->permissionFor('POST', '/hr/leave'));
        self::assertSame('hr.manage', $this->policy->permissionFor('POST', '/hr/leave/42/decision'));
    }

    public function testAccountsAndAdministrativeRouteFamiliesHaveExplicitPermissions(): void
    {
        self::assertSame('system.manage_settings', $this->policy->permissionFor('POST', '/system/settings/term-dates'));
        self::assertSame('finance.export', $this->policy->permissionFor('GET', '/data-exchange/finance.xlsx'));
        self::assertSame('users.edit', $this->policy->permissionFor('POST', '/system/users/42/password'));
        self::assertSame('users.edit', $this->policy->permissionFor('POST', '/system/users/42/student-default-password'));
        self::assertSame('users.create', $this->policy->permissionFor('POST', '/system/users'));
        self::assertSame('students.view', $this->policy->permissionFor('GET', '/students/12'));
        self::assertSame('library.books.manage', $this->policy->permissionFor('POST', '/library/books'));
        self::assertSame('results.approve', $this->policy->permissionFor('POST', '/assessments/5/approve'));
        self::assertSame('', $this->policy->permissionFor('POST', '/assessments/5/lock'));
        self::assertSame('', $this->policy->permissionFor('POST', '/assessments/5/unlock'));
        self::assertSame('', $this->policy->permissionFor('POST', '/assessments/lock-group'));
        self::assertSame('transcripts.manage', $this->policy->permissionFor('POST', '/api/report-cards/finalize'));
        self::assertSame('marks.enter', $this->policy->permissionFor('POST', '/api/assessments/marks'));
        self::assertSame('marks.enter', $this->policy->permissionFor('POST', '/api/grading/save-draft'));
        self::assertSame('elearning.manage', $this->policy->permissionFor('POST', '/elearning/courses/9/exams'));
        self::assertSame('elearning.view', $this->policy->permissionFor('POST', '/elearning/exams/12/start'));
        self::assertSame('elearning.view', $this->policy->permissionFor('POST', '/elearning/exams/12/submit'));
    }

    public function testUnknownRoutesFailClosedAndLogoutIsAllowed(): void
    {
        self::assertNull($this->policy->permissionFor('GET', '/unexpected/private'));
        self::assertSame('', $this->policy->permissionFor('GET', '/logout'));
    }

    public function testTenantSubscriptionPageIsAuthenticatedAndControllerAuthorized(): void
    {
        self::assertSame('', $this->policy->permissionFor('GET', '/subscription'));
        self::assertSame('', $this->policy->permissionFor('POST', '/subscription/pay'));
        self::assertNull($this->policy->permissionFor('GET', '/subscription/pay'));
        self::assertSame('', $this->policy->permissionFor('GET', '/subscription/invoices/42'));
        self::assertSame('', $this->policy->permissionFor('GET', '/subscription/receipt'));
        self::assertNull($this->policy->permissionFor('POST', '/subscription/receipt'));
        self::assertNull($this->policy->permissionFor('POST', '/subscription/invoices/42'));
    }

    public function testTeacherPortalActionsHaveExplicitPermissions(): void
    {
        self::assertSame('teachers.view', $this->policy->permissionFor('GET', '/teachers/duty-roster'));
        self::assertSame('teachers.manage', $this->policy->permissionFor('POST', '/teachers/duty-roster'));
        self::assertSame('teachers.manage', $this->policy->permissionFor('POST', '/teachers/19/transfer-class'));
        self::assertSame('assessments.view', $this->policy->permissionFor('GET', '/assessments'));
        self::assertSame('attendance.view', $this->policy->permissionFor('GET', '/attendance'));
        self::assertSame('attendance.manage', $this->policy->permissionFor('POST', '/attendance/save'));
        self::assertSame('timetable.view', $this->policy->permissionFor('GET', '/timetable'));
        self::assertSame('discipline.manage', $this->policy->permissionFor('POST', '/discipline'));
        self::assertSame('library.books.view', $this->policy->permissionFor('GET', '/library/books'));
        self::assertSame('library.books.manage', $this->policy->permissionFor('POST', '/library/books'));
        self::assertSame('finance.class_view', $this->policy->permissionFor('GET', '/finance/accounts'));
        self::assertSame('students.promote', $this->policy->permissionFor('POST', '/students/promotions/commit'));
    }

    public function testStudentCreditLedgerRequiresFinanceViewPermission(): void
    {
        self::assertSame('finance.view', $this->policy->permissionFor('GET', '/finance/credits'));
    }

    public function testStudentPhotoRouteDelegatesOwnershipCheckToController(): void
    {
        self::assertSame('', $this->policy->permissionFor('GET', '/storage/uploads/students/photos/file_abc123.jpg'));
    }

    public function testUserPhotoRouteDelegatesOwnershipCheckToController(): void
    {
        self::assertSame('', $this->policy->permissionFor('GET', '/storage/uploads/users/0123456789abcdef0123456789abcdef.png'));
        self::assertNull($this->policy->permissionFor('POST', '/storage/uploads/users/0123456789abcdef0123456789abcdef.png'));
    }

    public function testParentMessagingRoutesDelegateAccessChecksToControllers(): void
    {
        self::assertSame('', $this->policy->permissionFor('GET', '/messages/inbox'));
        self::assertSame('', $this->policy->permissionFor('GET', '/api/messages/conversations'));
        self::assertSame('', $this->policy->permissionFor('GET', '/api/users/search'));
        self::assertSame('', $this->policy->permissionFor('POST', '/api/messages/send'));
        self::assertSame('', $this->policy->permissionFor('POST', '/api/messages/start-conversation'));
        self::assertSame('', $this->policy->permissionFor('POST', '/api/messages/delete-conversation'));
        self::assertSame('communication.view', $this->policy->permissionFor('GET', '/messages'));
        self::assertSame('communication.manage', $this->policy->permissionFor('POST', '/messages/send-bulk'));
        self::assertSame('users.view', $this->policy->permissionFor('GET', '/api/users'));
    }
}
