<?php

declare(strict_types=1);

use E2060\Controllers\{
    AuthController,
    MpesaController,
    DashboardController,
    StudentController,
    SubjectController,
    DepartmentController,
    TeacherController,
    ClassController,
    AssessmentController,
    AttendanceController,
    GradingController,
    TranscriptController,
    DisciplineController,
    CommunicationController,
    ReportsController,
    HRController,
    FinanceController,
    SystemController,
    TimetableController,
    DataExchangeController,
    ModuleController,
    LibraryController,
    TransportController,
    AccountController,
    ElearningController,
    GovernanceController,
    SearchController,
    SetupController,
    TenantBillingController,
    SuperAdminController
};
use E2060\Middleware\AuthMiddleware;
use E2060\Middleware\RateLimitMiddleware;

/**
 * Web Routes
 * 
 * Define all application routes here.
 */

$router = $app->getContainer()->get(E2060\Core\Router::class);

// Public routes (no authentication required)
$router->get('/', [AuthController::class, 'showLogin']);

// M-Pesa Daraja callback — public, IP-restricted inside the controller
$router->post('/mpesa/callback', [MpesaController::class, 'callback']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
$router->post('/forgot-password', [AuthController::class, 'requestPasswordReset'], [RateLimitMiddleware::class]);
$router->get('/reset-password', [AuthController::class, 'showResetPassword']);
$router->post('/reset-password', [AuthController::class, 'resetPassword'], [RateLimitMiddleware::class]);
$router->get('/user-manual.pdf', [AuthController::class, 'downloadUserManual']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register-school', [SuperAdminController::class, 'registrationForm']);
$router->post('/register-school', [SuperAdminController::class, 'submitRegistration'], [RateLimitMiddleware::class]);
$router->get('/setup/registry', [SetupController::class, 'showRegistryInstaller']);
$router->post('/setup/registry', [SetupController::class, 'installRegistry']);

// M-Pesa STK Push — auth required
$router->get('/mpesa/pay/{id}', [MpesaController::class, 'showPayForm'], [AuthMiddleware::class]);
$router->post('/mpesa/initiate', [MpesaController::class, 'initiate'], [AuthMiddleware::class]);
$router->get('/mpesa/status', [MpesaController::class, 'status'], [AuthMiddleware::class]);

// Protected routes (authentication required)
$router->get('/dashboard', [DashboardController::class, 'index'], [AuthMiddleware::class]);
$router->get('/subscription', [TenantBillingController::class, 'index'], [AuthMiddleware::class]);
$router->get('/subscription/invoices/{id}', [TenantBillingController::class, 'invoice'], [AuthMiddleware::class]);
$router->post('/subscription/pay', [TenantBillingController::class, 'pay'], [AuthMiddleware::class]);
$router->get('/subscription/receipt', [TenantBillingController::class, 'receipt'], [AuthMiddleware::class]);
$router->get('/search', [SearchController::class, 'index'], [AuthMiddleware::class]);
$router->get('/search/suggestions', [SearchController::class, 'suggestions'], [AuthMiddleware::class]);
$router->get('/dashboard/report-card.pdf', [DashboardController::class, 'studentReportCardPdf'], [AuthMiddleware::class]);
$router->get('/governance', [GovernanceController::class, 'index'], [AuthMiddleware::class]);
$router->post('/governance/save', [GovernanceController::class, 'save'], [AuthMiddleware::class]);
$router->post('/governance/{id}/delete', [GovernanceController::class, 'delete'], [AuthMiddleware::class]);
$router->get('/governance/print', [GovernanceController::class, 'print'], [AuthMiddleware::class]);
$router->get('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class]);
$router->get('/elearning', [ElearningController::class, 'index'], [AuthMiddleware::class]);
$router->get('/elearning/courses', [ElearningController::class, 'courses'], [AuthMiddleware::class]);
$router->get('/elearning/courses/create', [ElearningController::class, 'createCourse'], [AuthMiddleware::class]);
$router->get('/elearning/courses/{id}/exams/create', [ElearningController::class, 'createOnlineExam'], [AuthMiddleware::class]);
$router->post('/elearning/courses/{id}/exams', [ElearningController::class, 'storeOnlineExam'], [AuthMiddleware::class]);
$router->get('/elearning/exams/{id}', [ElearningController::class, 'showOnlineExam'], [AuthMiddleware::class]);
$router->post('/elearning/exams/{id}/start', [ElearningController::class, 'startOnlineExam'], [AuthMiddleware::class]);
$router->post('/elearning/exams/{id}/submit', [ElearningController::class, 'submitOnlineExam'], [AuthMiddleware::class]);
$router->post('/elearning/courses', [ElearningController::class, 'storeCourse'], [AuthMiddleware::class]);
$router->post('/elearning/courses/{id}', [ElearningController::class, 'updateCourse'], [AuthMiddleware::class]);
$router->get('/elearning/courses/{id}', [ElearningController::class, 'showCourse'], [AuthMiddleware::class]);
$router->post('/elearning/courses/{id}/publish', [ElearningController::class, 'publishCourse'], [AuthMiddleware::class]);
$router->post('/elearning/courses/{id}/sections', [ElearningController::class, 'addSection'], [AuthMiddleware::class]);
$router->post('/elearning/courses/{id}/sample-lessons', [ElearningController::class, 'addSampleLessons'], [AuthMiddleware::class]);
$router->post('/elearning/sections/{id}/lessons', [ElearningController::class, 'addLesson'], [AuthMiddleware::class]);
$router->post('/elearning/lessons/{id}', [ElearningController::class, 'updateLesson'], [AuthMiddleware::class]);
$router->post('/elearning/lessons/{id}/materials', [ElearningController::class, 'uploadMaterial'], [AuthMiddleware::class]);
$router->get('/elearning/materials/{id}', [ElearningController::class, 'material'], [AuthMiddleware::class]);
$router->post('/elearning/materials/{id}/remove', [ElearningController::class, 'removeMaterial'], [AuthMiddleware::class]);
$router->get('/account/security', [AccountController::class, 'security'], [AuthMiddleware::class]);
$router->post('/account/password', [AccountController::class, 'changePassword'], [AuthMiddleware::class]);
$router->post('/account/photo', [AccountController::class, 'updatePhoto'], [AuthMiddleware::class]);
$router->get('/storage/uploads/teachers/{filename}', [AccountController::class, 'teacherPhoto'], [AuthMiddleware::class]);
$router->get('/storage/uploads/users/{filename}', [AccountController::class, 'userPhoto'], [AuthMiddleware::class]);
$router->get('/storage/uploads/students/photos/{filename}', [StudentController::class, 'studentPhoto'], [AuthMiddleware::class]);

// Authorized data exports and student imports
$router->get('/data-exchange', [DataExchangeController::class, 'index'], [AuthMiddleware::class]);
$router->get('/data-exchange/students.pdf', [DataExchangeController::class, 'studentsPdf'], [AuthMiddleware::class]);
$router->get('/data-exchange/students/print', [DataExchangeController::class, 'studentsPrint'], [AuthMiddleware::class]);
$router->get('/data-exchange/students.xlsx', [DataExchangeController::class, 'studentsExcel'], [AuthMiddleware::class]);
$router->get('/data-exchange/finance.pdf', [DataExchangeController::class, 'financePdf'], [AuthMiddleware::class]);
$router->get('/data-exchange/finance.xlsx', [DataExchangeController::class, 'financeExcel'], [AuthMiddleware::class]);
$router->get('/data-exchange/students/import', [DataExchangeController::class, 'studentImportForm'], [AuthMiddleware::class]);
$router->get('/data-exchange/students/template.xlsx', [DataExchangeController::class, 'studentImportTemplate'], [AuthMiddleware::class]);
$router->post('/data-exchange/students/import/preview', [DataExchangeController::class, 'previewStudentImport'], [AuthMiddleware::class]);
$router->post('/data-exchange/students/import/commit', [DataExchangeController::class, 'commitStudentImport'], [AuthMiddleware::class]);
$router->post('/data-exchange/students/import/credentials', [DataExchangeController::class, 'studentImportCredentials'], [AuthMiddleware::class]);

// Student Management Routes
$router->get('/students', [StudentController::class, 'index'], [AuthMiddleware::class]);
$router->get('/students/promotions', [StudentController::class, 'promotions'], [AuthMiddleware::class]);
$router->post('/students/promotions/commit', [StudentController::class, 'processPromotion'], [AuthMiddleware::class]);
$router->get('/students/create', [StudentController::class, 'create'], [AuthMiddleware::class]);
$router->post('/students', [StudentController::class, 'store'], [AuthMiddleware::class]);
$router->get('/students/{id}', [StudentController::class, 'show'], [AuthMiddleware::class]);
$router->get('/students/{id}/edit', [StudentController::class, 'edit'], [AuthMiddleware::class]);
$router->post('/students/{id}', [StudentController::class, 'update'], [AuthMiddleware::class]);
$router->post('/students/{id}/delete', [StudentController::class, 'delete'], [AuthMiddleware::class]);

// Subject Management Routes
$router->get('/departments', [DepartmentController::class, 'index'], [AuthMiddleware::class]);
$router->get('/departments/{id}/pdf', [DepartmentController::class, 'downloadPdf'], [AuthMiddleware::class]);
$router->get('/departments/{id}/download', [DepartmentController::class, 'download'], [AuthMiddleware::class]);
$router->get('/departments/{id}', [DepartmentController::class, 'show'], [AuthMiddleware::class]);
$router->post('/departments', [DepartmentController::class, 'store'], [AuthMiddleware::class]);
$router->post('/departments/{id}', [DepartmentController::class, 'update'], [AuthMiddleware::class]);
$router->post('/departments/{id}/delete', [DepartmentController::class, 'delete'], [AuthMiddleware::class]);
$router->get('/subjects', [SubjectController::class, 'index'], [AuthMiddleware::class]);
$router->get('/subjects/create', [SubjectController::class, 'create'], [AuthMiddleware::class]);
$router->post('/subjects', [SubjectController::class, 'store'], [AuthMiddleware::class]);
$router->post('/subjects/bulk-delete', [SubjectController::class, 'bulkDelete'], [AuthMiddleware::class]);
$router->get('/subjects/{id}', [SubjectController::class, 'show'], [AuthMiddleware::class]);
$router->get('/subjects/{id}/edit', [SubjectController::class, 'edit'], [AuthMiddleware::class]);
$router->post('/subjects/{id}', [SubjectController::class, 'update'], [AuthMiddleware::class]);
$router->post('/subjects/{id}/delete', [SubjectController::class, 'delete'], [AuthMiddleware::class]);
$router->get('/api/subjects/search', [SubjectController::class, 'search'], [AuthMiddleware::class]);

// Teacher Management Routes
$router->get('/teachers', [TeacherController::class, 'index'], [AuthMiddleware::class]);
$router->get('/teachers/duty-roster', [TeacherController::class, 'dutyRoster'], [AuthMiddleware::class]);
$router->get('/teachers/create', [TeacherController::class, 'create'], [AuthMiddleware::class]);
$router->post('/teachers', [TeacherController::class, 'store'], [AuthMiddleware::class]);
$router->post('/teachers/duty-roster', [TeacherController::class, 'saveDutyRoster'], [AuthMiddleware::class]);
$router->get('/teachers/{id}', [TeacherController::class, 'show'], [AuthMiddleware::class]);
$router->post('/teachers/{id}/assign-classes', [TeacherController::class, 'assignClasses'], [AuthMiddleware::class]);
$router->post('/teachers/{id}/transfer-class', [TeacherController::class, 'transferClass'], [AuthMiddleware::class]);
$router->post('/teachers/{id}/assign-class-teacher', [TeacherController::class, 'assignClassTeacher'], [AuthMiddleware::class]);
$router->get('/teachers/{id}/edit', [TeacherController::class, 'edit'], [AuthMiddleware::class]);
$router->post('/teachers/{id}', [TeacherController::class, 'update'], [AuthMiddleware::class]);
$router->post('/teachers/{id}/password', [TeacherController::class, 'changePassword'], [AuthMiddleware::class]);
$router->post('/teachers/{id}/delete', [TeacherController::class, 'delete'], [AuthMiddleware::class]);
$router->get('/api/teachers/{id}/subjects', [TeacherController::class, 'getSubjects'], [AuthMiddleware::class]);
$router->get('/api/teachers/{id}/classes', [TeacherController::class, 'getClasses'], [AuthMiddleware::class]);
$router->get('/api/teachers/search', [TeacherController::class, 'search'], [AuthMiddleware::class]);

// Class Management Routes
$router->get('/classes', [ClassController::class, 'index'], [AuthMiddleware::class]);
$router->get('/classes/create', [ClassController::class, 'create'], [AuthMiddleware::class]);
$router->post('/classes/grades', [ClassController::class, 'storeGrade'], [AuthMiddleware::class]);
$router->post('/classes', [ClassController::class, 'store'], [AuthMiddleware::class]);
$router->get('/classes/streams', [ClassController::class, 'streams'], [AuthMiddleware::class]);
$router->post('/classes/streams', [ClassController::class, 'storeStream'], [AuthMiddleware::class]);
$router->get('/classes/streams/{id}/students', [ClassController::class, 'streamStudents'], [AuthMiddleware::class]);
$router->get('/classes/teachers', [ClassController::class, 'teachersAndClasses'], [AuthMiddleware::class]);
$router->get('/classes/{id}', [ClassController::class, 'show'], [AuthMiddleware::class]);
$router->get('/classes/{id}/edit', [ClassController::class, 'edit'], [AuthMiddleware::class]);
$router->post('/classes/{id}', [ClassController::class, 'update'], [AuthMiddleware::class]);
$router->post('/classes/{id}/delete', [ClassController::class, 'delete'], [AuthMiddleware::class]);
$router->get('/classes/{id}/enroll', [ClassController::class, 'showEnrollForm'], [AuthMiddleware::class]);
$router->post('/api/classes/enroll', [ClassController::class, 'enrollStudents'], [AuthMiddleware::class]);
$router->post('/api/classes/drop', [ClassController::class, 'dropStudent'], [AuthMiddleware::class]);
$router->get('/api/classes/{id}/enrollments', [ClassController::class, 'getEnrollments'], [AuthMiddleware::class]);

// Assessment Management Routes
$router->get('/assessments', [AssessmentController::class, 'index'], [AuthMiddleware::class]);
$router->post('/assessments/send-results', [CommunicationController::class, 'sendAssessmentResults'], [AuthMiddleware::class]);
$router->post('/assessments/send-exam-results', [CommunicationController::class, 'sendExamResultsNotice'], [AuthMiddleware::class]);
$router->get('/assessments/create', [AssessmentController::class, 'create'], [AuthMiddleware::class]);
$router->post('/assessments', [AssessmentController::class, 'store'], [AuthMiddleware::class]);
$router->post('/assessments/lock-group', [AssessmentController::class, 'lockGroup'], [AuthMiddleware::class]);
$router->get('/assessments/{id}', [AssessmentController::class, 'show'], [AuthMiddleware::class]);
$router->get('/assessments/{id}/edit', [AssessmentController::class, 'edit'], [AuthMiddleware::class]);
$router->post('/assessments/{id}', [AssessmentController::class, 'update'], [AuthMiddleware::class]);
$router->post('/assessments/{id}/delete', [AssessmentController::class, 'delete'], [AuthMiddleware::class]);
$router->post('/assessments/{id}/approve', [AssessmentController::class, 'approve'], [AuthMiddleware::class]);
$router->post('/assessments/{id}/lock', [AssessmentController::class, 'lock'], [AuthMiddleware::class]);
$router->post('/assessments/{id}/unlock', [AssessmentController::class, 'unlock'], [AuthMiddleware::class]);
$router->get('/assessments/{id}/marks', [AssessmentController::class, 'enterMarks'], [AuthMiddleware::class]);
$router->get('/assessments/{id}/results', [AssessmentController::class, 'results'], [AuthMiddleware::class]);
$router->post('/api/assessments/marks', [AssessmentController::class, 'saveMarks'], [AuthMiddleware::class]);
$router->get('/api/assessments/{id}/marks', [AssessmentController::class, 'getMarks'], [AuthMiddleware::class]);

// Grading & Performance Routes
$router->get('/grading', [GradingController::class, 'index'], [AuthMiddleware::class]);
$router->get('/grading/grade-class', [GradingController::class, 'gradeClass'], [AuthMiddleware::class]);
$router->post('/api/grading/save-draft', [GradingController::class, 'saveDraft'], [AuthMiddleware::class]);
$router->post('/api/grading/submit', [GradingController::class, 'submitMarks'], [AuthMiddleware::class]);
$router->post('/api/grading/lock', [GradingController::class, 'lockResults'], [AuthMiddleware::class]);
$router->get('/grading/bulk-import', [GradingController::class, 'bulkImportForm'], [AuthMiddleware::class]);
$router->post('/api/grading/bulk-import', [GradingController::class, 'processBulkImport'], [AuthMiddleware::class]);
$router->get('/api/grading/export/{id}', [GradingController::class, 'exportMarks'], [AuthMiddleware::class]);
$router->get('/grading/class-performance', [GradingController::class, 'classPerformance'], [AuthMiddleware::class]);
$router->get('/grading/audit-logs', [GradingController::class, 'auditLogs'], [AuthMiddleware::class]);
$router->get('/grading/term-grades', [GradingController::class, 'classTermGrades'], [AuthMiddleware::class]);
$router->get('/grading/performance', [GradingController::class, 'studentPerformance'], [AuthMiddleware::class]);
$router->get('/grading/scales/{id}', [GradingController::class, 'showScale'], [AuthMiddleware::class]);
$router->get('/grading/scales/{id}/edit', [GradingController::class, 'editScale'], [AuthMiddleware::class]);
$router->post('/grading/scales/{id}', [GradingController::class, 'updateScale'], [AuthMiddleware::class]);
$router->post('/grading/scales/{id}/delete', [GradingController::class, 'deleteScale'], [AuthMiddleware::class]);
$router->get('/api/grading/performance', [GradingController::class, 'getPerformance'], [AuthMiddleware::class]);
$router->get('/api/grading/statistics', [GradingController::class, 'getClassStatistics'], [AuthMiddleware::class]);

// Transcript & Report Card Routes
$router->get('/transcripts', [TranscriptController::class, 'index'], [AuthMiddleware::class]);
$router->get('/transcripts/generate', [TranscriptController::class, 'generate'], [AuthMiddleware::class]);
$router->post('/transcripts/generate', [TranscriptController::class, 'storeGenerated'], [AuthMiddleware::class]);
$router->get('/transcripts/{id}', [TranscriptController::class, 'show'], [AuthMiddleware::class]);
$router->get('/report-cards', [TranscriptController::class, 'reportCard'], [AuthMiddleware::class]);
$router->post('/api/report-cards/update', [TranscriptController::class, 'updateReportCard'], [AuthMiddleware::class]);
$router->post('/api/report-cards/finalize', [TranscriptController::class, 'finalizeReportCard'], [AuthMiddleware::class]);
$router->get('/api/transcripts/activities', [TranscriptController::class, 'getActivities'], [AuthMiddleware::class]);
$router->post('/api/transcripts/activities', [TranscriptController::class, 'addActivity'], [AuthMiddleware::class]);
$router->post('/api/transcripts/behavior', [TranscriptController::class, 'recordBehavior'], [AuthMiddleware::class]);
$router->post('/api/transcripts/achievements', [TranscriptController::class, 'addAchievement'], [AuthMiddleware::class]);

// Reports & Analytics Routes
$router->get('/reports/academic', [ReportsController::class, 'academic'], [AuthMiddleware::class]);
$router->get('/reports/analytics', [ReportsController::class, 'analytics'], [AuthMiddleware::class]);
$router->get('/reports/analytics.pdf', [ReportsController::class, 'analyticsPdf'], [AuthMiddleware::class]);
$router->get('/reports/analytics.xlsx', [ReportsController::class, 'analyticsExcel'], [AuthMiddleware::class]);

// HR & Payroll Routes
$router->get('/hr/staff', [HRController::class, 'staff'], [AuthMiddleware::class]);
$router->get('/hr/payroll', [HRController::class, 'payroll'], [AuthMiddleware::class]);
$router->post('/hr/payroll/staff', [HRController::class, 'savePayrollProfile'], [AuthMiddleware::class]);
$router->post('/hr/payroll/process', [HRController::class, 'processPayroll'], [AuthMiddleware::class]);
$router->post('/hr/payroll/{id}/post', [HRController::class, 'postPayroll'], [AuthMiddleware::class]);
$router->get('/hr/payroll/report.csv', [HRController::class, 'payrollReport'], [AuthMiddleware::class]);
$router->get('/hr/payroll/{id}/payslips', [HRController::class, 'payslips'], [AuthMiddleware::class]);
$router->get('/hr/leave', [HRController::class, 'leave'], [AuthMiddleware::class]);
$router->post('/hr/leave', [HRController::class, 'createLeaveRequest'], [AuthMiddleware::class]);
$router->post('/hr/leave/{id}/decision', [HRController::class, 'decideLeaveRequest'], [AuthMiddleware::class]);
$router->get('/hr/leave/report.csv', [HRController::class, 'leaveReport'], [AuthMiddleware::class]);

// Finance Routes
$router->get('/finance', [FinanceController::class, 'index'], [AuthMiddleware::class]);
$router->get('/finance/payments', [FinanceController::class, 'paymentHistory'], [AuthMiddleware::class]);
$router->get('/finance/fees', [FinanceController::class, 'fees'], [AuthMiddleware::class]);
$router->post('/finance/fees', [FinanceController::class, 'createFeeStructure'], [AuthMiddleware::class]);
$router->post('/finance/categories', [FinanceController::class, 'createCategory'], [AuthMiddleware::class]);
$router->post('/finance/categories/assign', [FinanceController::class, 'assignCategory'], [AuthMiddleware::class]);
$router->get('/finance/invoices', [FinanceController::class, 'invoices'], [AuthMiddleware::class]);
$router->get('/finance/payment-students/search', [FinanceController::class, 'searchPaymentStudents'], [AuthMiddleware::class]);
$router->get('/finance/payments/bulk-cheque', [FinanceController::class, 'bulkCheque'], [AuthMiddleware::class]);
$router->post('/finance/payments/bulk-cheque', [FinanceController::class, 'bulkChequePayments'], [AuthMiddleware::class]);
$router->get('/finance/scholarships/search', [FinanceController::class, 'searchScholarshipInvoices'], [AuthMiddleware::class]);
$router->post('/finance/invoices/generate', [FinanceController::class, 'generateInvoices'], [AuthMiddleware::class]);
$router->get('/finance/invoices/{id}/pdf', [FinanceController::class, 'invoicePdf'], [AuthMiddleware::class]);
$router->post('/finance/invoices/{id}/payments', [FinanceController::class, 'recordPayment'], [AuthMiddleware::class]);
$router->post('/finance/invoices/{id}/adjustments', [FinanceController::class, 'requestAdjustment'], [AuthMiddleware::class]);
$router->post('/finance/invoices/{id}/cancellation', [FinanceController::class, 'requestCancellation'], [AuthMiddleware::class]);
$router->get('/finance/invoices/{id}', [FinanceController::class, 'invoice'], [AuthMiddleware::class]);
$router->get('/finance/payments/{id}/receipt.pdf', [FinanceController::class, 'receiptPdf'], [AuthMiddleware::class]);
$router->post('/finance/payments/{id}/review', [FinanceController::class, 'decidePayment'], [AuthMiddleware::class]);
$router->post('/finance/payments/{id}/reverse', [FinanceController::class, 'reversePayment'], [AuthMiddleware::class]);
$router->post('/finance/payments/{id}/edit', [FinanceController::class, 'editPayment'], [AuthMiddleware::class]);
$router->post('/finance/adjustments/{id}/review', [FinanceController::class, 'decideAdjustment'], [AuthMiddleware::class]);
$router->post('/finance/cancellations/{id}/review', [FinanceController::class, 'decideCancellation'], [AuthMiddleware::class]);
$router->get('/finance/expenses', [FinanceController::class, 'expenses'], [AuthMiddleware::class]);
$router->post('/finance/expenses', [FinanceController::class, 'recordExpense'], [AuthMiddleware::class]);
$router->post('/finance/expenses/{id}/reverse', [FinanceController::class, 'reverseExpense'], [AuthMiddleware::class]);
$router->get('/finance/budgets', [FinanceController::class, 'budgets'], [AuthMiddleware::class]);
$router->post('/finance/budgets', [FinanceController::class, 'saveBudget'], [AuthMiddleware::class]);
$router->get('/finance/voteheads', [FinanceController::class, 'voteheads'], [AuthMiddleware::class]);
$router->post('/finance/voteheads', [FinanceController::class, 'createVotehead'], [AuthMiddleware::class]);
$router->post('/finance/voteheads/{id}/status', [FinanceController::class, 'setVoteheadActive'], [AuthMiddleware::class]);
$router->get('/finance/scholarships', [FinanceController::class, 'scholarships'], [AuthMiddleware::class]);
$router->post('/finance/scholarships', [FinanceController::class, 'createScholarship'], [AuthMiddleware::class]);
$router->post('/finance/scholarships/{id}/edit', [FinanceController::class, 'editScholarship'], [AuthMiddleware::class]);
$router->post('/finance/scholarships/{id}/reverse', [FinanceController::class, 'reverseScholarship'], [AuthMiddleware::class]);
$router->get('/finance/notifications/search', [FinanceController::class, 'searchNotifications'], [AuthMiddleware::class]);
$router->get('/finance/notifications', [FinanceController::class, 'notifications'], [AuthMiddleware::class]);
$router->get('/finance/audit', [FinanceController::class, 'audit'], [AuthMiddleware::class]);
$router->get('/finance/credits', [FinanceController::class, 'studentsWithCredits'], [AuthMiddleware::class]);
$router->get('/finance/accounts', [FinanceController::class, 'accounts'], [AuthMiddleware::class]);
$router->post('/finance/accounts/{id}/opening-balance', [FinanceController::class, 'openingBalance'], [AuthMiddleware::class]);
$router->get('/finance/accounts/{id}/statement.pdf', [FinanceController::class, 'statementPdf'], [AuthMiddleware::class]);
$router->get('/finance/accounts/{id}', [FinanceController::class, 'account'], [AuthMiddleware::class]);
$router->get('/finance/approvals', [FinanceController::class, 'approvals'], [AuthMiddleware::class]);
$router->get('/finance/reports', [FinanceController::class, 'reports'], [AuthMiddleware::class]);
$router->get('/finance/trial-balance', [FinanceController::class, 'trialBalance'], [AuthMiddleware::class]);

// Attendance Routes
$router->get('/attendance', [AttendanceController::class, 'index'], [AuthMiddleware::class]);
$router->post('/attendance/save', [AttendanceController::class, 'save'], [AuthMiddleware::class]);

// Timetable Routes
$router->get('/timetable', [TimetableController::class, 'index'], [AuthMiddleware::class]);
$router->post('/timetable/generate', [TimetableController::class, 'generate'], [AuthMiddleware::class]);
$router->post('/timetable/save', [TimetableController::class, 'save'], [AuthMiddleware::class]);

// School Operations Routes
$router->get('/transport', [TransportController::class, 'index'], [AuthMiddleware::class]);
$router->get('/transport/driver', [TransportController::class, 'driverPortal'], [AuthMiddleware::class]);
$router->get('/transport/reports.xlsx', [TransportController::class, 'exportExcel'], [AuthMiddleware::class]);
$router->get('/transport/reports.pdf', [TransportController::class, 'exportPdf'], [AuthMiddleware::class]);
$router->post('/transport/vehicles', [TransportController::class, 'saveVehicle'], [AuthMiddleware::class]);
$router->post('/transport/vehicles/documents', [TransportController::class, 'uploadVehicleDocument'], [AuthMiddleware::class]);
$router->get('/transport/vehicles/documents/{id}', [TransportController::class, 'downloadVehicleDocument'], [AuthMiddleware::class]);
$router->post('/transport/staff', [TransportController::class, 'saveStaff'], [AuthMiddleware::class]);
$router->post('/transport/routes', [TransportController::class, 'saveRoute'], [AuthMiddleware::class]);
$router->post('/transport/allocations', [TransportController::class, 'createAllocation'], [AuthMiddleware::class]);
$router->post('/transport/allocations/status', [TransportController::class, 'setAllocationStatus'], [AuthMiddleware::class]);
$router->post('/transport/trips', [TransportController::class, 'createTrip'], [AuthMiddleware::class]);
$router->post('/transport/trips/attendance', [TransportController::class, 'updateAttendance'], [AuthMiddleware::class]);
$router->post('/transport/trips/update', [TransportController::class, 'updateTrip'], [AuthMiddleware::class]);
$router->post('/transport/fuel', [TransportController::class, 'recordFuel'], [AuthMiddleware::class]);
$router->post('/transport/maintenance', [TransportController::class, 'recordMaintenance'], [AuthMiddleware::class]);
$router->post('/transport/school-trips', [TransportController::class, 'requestSchoolTrip'], [AuthMiddleware::class]);
$router->post('/transport/school-trips/decision', [TransportController::class, 'decideSchoolTrip'], [AuthMiddleware::class]);
$router->post('/transport/fees/generate', [TransportController::class, 'generateFees'], [AuthMiddleware::class]);
$router->post('/transport/messages/parents', [TransportController::class, 'messageParents'], [AuthMiddleware::class]);
$router->get('/library', [LibraryController::class, 'dashboard'], [AuthMiddleware::class]);
$router->get('/library/books', [LibraryController::class, 'books'], [AuthMiddleware::class]);
$router->post('/library/books', [LibraryController::class, 'createBook'], [AuthMiddleware::class]);
$router->post('/library/books/update', [LibraryController::class, 'updateBook'], [AuthMiddleware::class]);
$router->get('/library/categories', [LibraryController::class, 'categories'], [AuthMiddleware::class]);
$router->post('/library/categories', [LibraryController::class, 'createCategory'], [AuthMiddleware::class]);
$router->post('/library/categories/update', [LibraryController::class, 'updateCategory'], [AuthMiddleware::class]);
$router->get('/library/loans', [LibraryController::class, 'loans'], [AuthMiddleware::class]);
$router->post('/library/loans', [LibraryController::class, 'checkout'], [AuthMiddleware::class]);
$router->post('/library/loans/return', [LibraryController::class, 'returnBook'], [AuthMiddleware::class]);
$router->get('/library/members', [LibraryController::class, 'members'], [AuthMiddleware::class]);
$router->post('/library/members', [LibraryController::class, 'registerMember'], [AuthMiddleware::class]);
$router->post('/library/members/status', [LibraryController::class, 'updateMemberStatus'], [AuthMiddleware::class]);
$router->get('/library/overdue', [LibraryController::class, 'overdue'], [AuthMiddleware::class]);
$router->get('/library/inventory', [LibraryController::class, 'inventory'], [AuthMiddleware::class]);
$router->post('/library/inventory', [LibraryController::class, 'addCopies'], [AuthMiddleware::class]);
$router->post('/library/inventory/update', [LibraryController::class, 'updateCopy'], [AuthMiddleware::class]);
$router->get('/library/reports', [LibraryController::class, 'reports'], [AuthMiddleware::class]);
$router->get('/resources', [ModuleController::class, 'resources']);

// Discipline Routes
$router->get('/discipline', [DisciplineController::class, 'index'], [AuthMiddleware::class]);
$router->get('/discipline/create', [DisciplineController::class, 'create'], [AuthMiddleware::class]);
$router->get('/discipline/students/{id}', [DisciplineController::class, 'studentReport'], [AuthMiddleware::class]);
$router->get('/discipline/{id}/edit', [DisciplineController::class, 'edit'], [AuthMiddleware::class]);
$router->post('/discipline/{id}', [DisciplineController::class, 'update'], [AuthMiddleware::class]);
$router->get('/discipline/{id}', [DisciplineController::class, 'showCase'], [AuthMiddleware::class]);
$router->post('/discipline', [DisciplineController::class, 'store'], [AuthMiddleware::class]);

// Communication Routes
$router->get('/messages', [CommunicationController::class, 'messages'], [AuthMiddleware::class]);
$router->post('/messages/send-exam-results', [CommunicationController::class, 'sendExamResultsNotice'], [AuthMiddleware::class]);
$router->get('/messages/inbox', [CommunicationController::class, 'messagesInbox'], [AuthMiddleware::class]);
$router->post('/messages/send-bulk', [CommunicationController::class, 'sendBulkMessage'], [AuthMiddleware::class]);
$router->get('/api/messages/conversations', [CommunicationController::class, 'getConversation'], [AuthMiddleware::class]);
$router->post('/api/messages/send', [CommunicationController::class, 'sendMessage'], [AuthMiddleware::class]);
$router->post('/api/messages/start-conversation', [CommunicationController::class, 'startConversation'], [AuthMiddleware::class]);
$router->post('/api/messages/delete-conversation', [CommunicationController::class, 'deleteConversation'], [AuthMiddleware::class]);
$router->get('/announcements', [CommunicationController::class, 'announcements'], [AuthMiddleware::class]);
$router->post('/announcements', [CommunicationController::class, 'postAnnouncement'], [AuthMiddleware::class]);
$router->get('/notifications', [CommunicationController::class, 'notifications'], [AuthMiddleware::class]);
$router->post('/notifications/{id}/read', [CommunicationController::class, 'markAnnouncementRead'], [AuthMiddleware::class]);
$router->get('/sms', [CommunicationController::class, 'sms'], [AuthMiddleware::class]);
$router->get('/sms/students/search', [CommunicationController::class, 'searchSmsStudents'], [AuthMiddleware::class]);
$router->post('/sms/send', [CommunicationController::class, 'sendSms'], [AuthMiddleware::class]);

// System & Settings Routes
$router->get('/system/users', [SystemController::class, 'users'], [AuthMiddleware::class]);
$router->get('/system/roles', [SystemController::class, 'roles'], [AuthMiddleware::class]);
$router->post('/system/roles', [SystemController::class, 'createRole'], [AuthMiddleware::class]);
$router->post('/system/roles/{id}/permissions', [SystemController::class, 'saveRolePermissions'], [AuthMiddleware::class]);
$router->post('/system/users', [SystemController::class, 'createUser'], [AuthMiddleware::class]);
$router->post('/system/users/{id}/update', [SystemController::class, 'updateUser'], [AuthMiddleware::class]);
$router->post('/system/users/{id}/password', [SystemController::class, 'changeUserPassword'], [AuthMiddleware::class]);
$router->post('/system/users/{id}/student-default-password', [SystemController::class, 'resetStudentPassword'], [AuthMiddleware::class]);
$router->post('/system/users/{id}/deactivate', [SystemController::class, 'deactivateUser'], [AuthMiddleware::class]);
$router->get('/system/audit-logs', [SystemController::class, 'auditLogs'], [AuthMiddleware::class]);
$router->get('/system/settings', [SystemController::class, 'settings'], [AuthMiddleware::class]);
$router->post('/system/settings/school-information', [SystemController::class, 'saveSchoolInformation'], [AuthMiddleware::class]);
$router->post('/system/settings/term-dates', [SystemController::class, 'saveTermDates'], [AuthMiddleware::class]);
$router->post('/system/settings/school-logo', [SystemController::class, 'uploadSchoolLogo'], [AuthMiddleware::class]);
$router->post('/system/settings/sms', [SystemController::class, 'saveSmsSettings'], [AuthMiddleware::class]);
$router->post('/system/settings/email', [SystemController::class, 'saveEmailSettings'], [AuthMiddleware::class]);
$router->post('/system/settings/mpesa', [SystemController::class, 'saveMpesaSettings'], [AuthMiddleware::class]);
$router->get('/api/users/search', [SystemController::class, 'searchUsers'], [AuthMiddleware::class]);

// ----------------------------------------------------------------
// Super-Admin / Platform routes (no school tenant required)
// ----------------------------------------------------------------
$router->get('/super-admin',          [SuperAdminController::class, 'showLogin']);
$router->get('/super-admin/login',    [SuperAdminController::class, 'showLogin']);
$router->post('/super-admin/login',   [SuperAdminController::class, 'login'], [RateLimitMiddleware::class]);
$router->get('/super-admin/logout',   [SuperAdminController::class, 'logout']);
$router->get('/super-admin/profile', [SuperAdminController::class, 'profile']);
$router->post('/super-admin/profile', [SuperAdminController::class, 'updateProfile']);
$router->get('/super-admin/dashboard', [SuperAdminController::class, 'dashboard']);
$router->get('/super-admin/tenants',         [SuperAdminController::class, 'tenants']);
$router->get('/super-admin/tenants/create',  [SuperAdminController::class, 'createTenantForm']);
$router->get('/super-admin/tenants/edit', [SuperAdminController::class, 'editTenant']);
$router->post('/super-admin/tenants/create', [SuperAdminController::class, 'createTenant']);
$router->post('/super-admin/tenants/edit', [SuperAdminController::class, 'updateTenantDetails']);
$router->post('/super-admin/tenants/reset-admin-password', [SuperAdminController::class, 'resetSchoolAdminPassword']);
$router->post('/super-admin/tenants/delete', [SuperAdminController::class, 'deleteTenant']);
$router->get('/super-admin/registrations', [SuperAdminController::class, 'registrations']);
$router->post('/super-admin/registrations/approve', [SuperAdminController::class, 'approveRegistration']);
$router->post('/super-admin/registrations/reject', [SuperAdminController::class, 'rejectRegistration']);
$router->post('/super-admin/tenants/toggle', [SuperAdminController::class, 'toggleTenant']);
$router->get('/super-admin/billing', [SuperAdminController::class, 'billing']);
$router->get('/super-admin/billing/tenants/{tenantId}', [SuperAdminController::class, 'tenantBilling']);
$router->post('/super-admin/billing/record-payment', [SuperAdminController::class, 'recordPayment']);
$router->post('/super-admin/billing/mark-paid', [SuperAdminController::class, 'markInvoicePaid']);
$router->post('/super-admin/billing/issue-invoice', [SuperAdminController::class, 'issueInvoice']);
$router->post('/super-admin/billing/issue-missing-invoices', [SuperAdminController::class, 'issueInvoicesForAllAssignedPlans']);
$router->get('/super-admin/plans', [SuperAdminController::class, 'plans']);
$router->post('/super-admin/plans/update', [SuperAdminController::class, 'updatePlan']);
$router->post('/super-admin/plans/delete', [SuperAdminController::class, 'deletePlan']);
$router->get('/super-admin/analytics', [SuperAdminController::class, 'analytics']);
$router->get('/super-admin/backups', [SuperAdminController::class, 'backups']);
$router->post('/super-admin/backups/create', [SuperAdminController::class, 'createBackup']);
$router->get('/super-admin/domains', [SuperAdminController::class, 'domains']);
$router->post('/super-admin/domains/update', [SuperAdminController::class, 'updateDomain']);
$router->get('/super-admin/settings', [SuperAdminController::class, 'settings']);
$router->post('/super-admin/settings', [SuperAdminController::class, 'savePlatformSettings']);
$router->get('/super-admin/security', [SuperAdminController::class, 'security']);
$router->post('/super-admin/security/block-ip', [SuperAdminController::class, 'blockSecurityIp']);
$router->post('/super-admin/security/unblock-ip', [SuperAdminController::class, 'unblockSecurityIp']);

// Super-admin billing M-Pesa STK Push
$router->post('/super-admin/billing/mpesa/settings', [SuperAdminController::class, 'saveBillingMpesaSettings']);
$router->post('/super-admin/billing/mpesa/initiate', [SuperAdminController::class, 'billingMpesaInitiate']);
$router->get('/super-admin/billing/mpesa/status', [SuperAdminController::class, 'billingMpesaStatus']);
$router->post('/super-admin/billing/mpesa/callback', [SuperAdminController::class, 'billingMpesaCallback']);

// School admin subscription M-Pesa STK Push (tenant context)
$router->post('/subscription/mpesa/initiate', [TenantBillingController::class, 'mpesaInitiate'], [AuthMiddleware::class]);
$router->get('/subscription/mpesa/status', [TenantBillingController::class, 'mpesaStatus'], [AuthMiddleware::class]);
$router->post('/subscription/mpesa/callback', [TenantBillingController::class, 'mpesaCallback']);
