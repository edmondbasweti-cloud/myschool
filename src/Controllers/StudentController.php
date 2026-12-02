<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Core\Database;
use E2060\Services\StudentService;
use E2060\Services\AuthService;
use E2060\Services\FinanceNotificationService;
use E2060\Services\PermissionService;
use E2060\Services\EmailService;
use E2060\Services\UserGuideEmailService;
use E2060\Repositories\StudentRepository;
use Exception;

/**
 * Student Controller
 * 
 * Handles student management operations.
 */
class StudentController extends Controller
{
    private StudentService $studentService;
    private AuthService $authService;
    private Database $db;
    private FinanceNotificationService $financeNotifications;
    private StudentRepository $studentRepository;
    private PermissionService $permissionService;
    private UserGuideEmailService $userGuideEmails;

    public function __construct(
        StudentService $studentService,
        AuthService $authService,
        Database $db,
        FinanceNotificationService $financeNotifications,
        StudentRepository $studentRepository,
        PermissionService $permissionService,
        ?UserGuideEmailService $userGuideEmails = null
    )
    {
        $this->studentService = $studentService;
        $this->authService = $authService;
        $this->db = $db;
        $this->financeNotifications = $financeNotifications;
        $this->studentRepository = $studentRepository;
        $this->permissionService = $permissionService;
        $this->userGuideEmails = $userGuideEmails ?? new UserGuideEmailService(new EmailService());
    }

    /** Year-end promotion and Grade 9 exit screen. */
    public function promotions(): string
    {
        $gradeData = $this->studentService->getGradesAndStreams();
        $gradeId = (int)($_GET['grade_id'] ?? 0);
        $streamId = (int)($_GET['stream_id'] ?? 0);
        $sourceYear = trim((string)($_GET['source_year'] ?? date('Y')));
        $targetYear = trim((string)($_GET['target_year'] ?? ((int)date('Y') + 1)));
        $sourceClass = $gradeId && $streamId ? $this->studentRepository->getPromotionClass($gradeId, $streamId) : null;
        $students = $sourceClass ? $this->studentRepository->getActiveStudentsInStream($gradeId, $streamId) : [];
        $nextGrade = null;
        $targetStreams = [];
        $targetClassCount = 0;

        if ($sourceClass && !preg_match('/^grade\s*9$/i', trim($sourceClass['grade_name']))) {
            $nextGrade = $this->db->queryOne('SELECT id, name, level FROM grades WHERE level=? AND is_active=1', [(int)$sourceClass['grade_level'] + 1]);
            if ($nextGrade) {
                $targetStreams = $this->db->query('SELECT id, name FROM streams WHERE grade_id=? AND is_active=1 ORDER BY name', [$nextGrade['id']]);
            }
        }
        if ($nextGrade && $targetYear !== '') {
            $targetClassCount = (int)($this->db->queryOne(
                'SELECT COUNT(*) AS total FROM classes WHERE grade_id=? AND academic_year=?',
                [$nextGrade['id'], $targetYear]
            )['total'] ?? 0);
        }

        return $this->view('students/promotions', [
            'user' => $this->authService->getCurrentUser(),
            'grades' => $gradeData['grades'],
            'streams_map' => $gradeData['streams'],
            'grade_id' => $gradeId,
            'stream_id' => $streamId,
            'source_year' => $sourceYear,
            'target_year' => $targetYear,
            'source_class' => $sourceClass,
            'students' => $students,
            'next_grade' => $nextGrade,
            'target_streams' => $targetStreams,
            'target_class_count' => $targetClassCount,
            'title' => 'Student Promotion and Exits',
        ]);
    }

    /** Commit promotion or Grade 9 graduation for selected students. */
    public function processPromotion(): void
    {
        $gradeId = (int)$this->input('grade_id');
        $streamId = (int)$this->input('stream_id');
        $sourceYear = trim((string)$this->input('source_year', ''));
        $targetYear = trim((string)$this->input('target_year', ''));
        $isGraduation = $this->input('action') === 'graduate';
        try {
            $result = $this->studentRepository->transitionClassStudents(
                (array)$this->input('student_ids', []),
                $gradeId,
                $streamId,
                $sourceYear,
                $targetYear,
                (int)($this->authService->getCurrentUser()['id'] ?? 0),
                $isGraduation ? null : (int)$this->input('target_grade_id'),
                $isGraduation ? null : (int)$this->input('target_stream_id')
            );
            $_SESSION['success_message'] = $isGraduation
                ? $result['count'] . ' Grade 9 student(s) exited as Graduated. Their records remain in the system.'
                : $result['count'] . ' student(s) promoted. ' . $result['target_classes'] . ' next-year subject class(es) were available for enrollment.';
        } catch (\Throwable $e) {
            $_SESSION['error_message'] = $e->getMessage();
        }
        $query = http_build_query(['grade_id'=>$gradeId,'stream_id'=>$streamId,'source_year'=>$sourceYear,'target_year'=>$targetYear]);
        $this->redirect('/students/promotions?' . $query);
    }

    /**
     * List all students
     */
    public function index(): string
    {
        $page = (int)($_GET['page'] ?? 1);
        $search = $_GET['search'] ?? '';
        $gradeFilter = $_GET['grade'] ?? '';
        $streamFilter = $_GET['stream'] ?? '';
        $statusFilter = $_GET['status'] ?? '';
        $genderFilter = $_GET['gender'] ?? '';

        $user = $this->authService->getCurrentUser();
        $gradesAndStreams = $this->studentService->getGradesAndStreams();
        $classTeacherStream = $this->classTeacherStreamId($user);
        if ($this->isTeacher($user)) {
            if (!$classTeacherStream) { http_response_code(403); exit('A class-teacher stream is required to access student records.'); }
            $streamFilter = (string)$classTeacherStream['id'];
            $gradeFilter = (string)$classTeacherStream['grade_id'];
            $gradesAndStreams = $this->restrictGradeStreams($gradesAndStreams, (int)$classTeacherStream['id']);
            $statsRow = $this->db->queryOne(
                "SELECT COUNT(*) AS total, SUM(status='Active') AS active FROM students WHERE stream_id=? AND deleted_at IS NULL",
                [(int)$classTeacherStream['id']]
            ) ?? ['total'=>0,'active'=>0];
            $stats = ['total'=>(int)$statsRow['total'],'active'=>(int)$statsRow['active'],'inactive'=>(int)$statsRow['total']-(int)$statsRow['active']];
        } else {
            $stats = $this->studentService->getStudentStats();
        }

        // Apply directory filters together so search, class, status and gender can be combined.
        if ($this->isTeacher($user)) {
            $streamFilter = (string)$classTeacherStream['id'];
            $gradeFilter = (string)$classTeacherStream['grade_id'];
        }
        if (!in_array($statusFilter, ['','Active','Inactive','Suspended','Transferred','Graduated'], true)) $statusFilter = '';
        if (!in_array($genderFilter, ['','Male','Female'], true)) $genderFilter = '';
        $result = $this->studentService->filterStudentDirectory([
            'search' => $search,
            'grade' => $gradeFilter,
            'stream' => $streamFilter,
            'status' => $statusFilter,
            'gender' => $genderFilter,
        ], $page);

        return $this->view('students/index', [
            'title' => 'Students - EBAS SOFTWARES',
            'user' => $user,
            'students' => $result['data'],
            'total' => $result['total'],
            'page' => $result['page'],
            'perPage' => $result['perPage'],
            'totalPages' => $result['totalPages'],
            'hasNextPage' => $result['hasNextPage'] ?? false,
            'hasPreviousPage' => $result['hasPreviousPage'] ?? false,
            'search' => $search,
            'gradeFilter' => $gradeFilter,
            'streamFilter' => $streamFilter,
            'statusFilter' => $statusFilter,
            'genderFilter' => $genderFilter,
            'grades' => $gradesAndStreams['grades'],
            'streamsMap' => $gradesAndStreams['streams'],
            'stats' => $stats,
        ]);
    }

    /**
     * Show create student form
     */
    public function create(): string
    {
        $user = $this->authService->getCurrentUser();
        $gradesAndStreams = $this->studentService->getGradesAndStreams();
        $classTeacherStream = $this->classTeacherStreamId($user);
        if ($this->isTeacher($user)) {
            if (!$classTeacherStream) { http_response_code(403); exit('A class-teacher stream is required to add students.'); }
            $gradesAndStreams = $this->restrictGradeStreams($gradesAndStreams, (int)$classTeacherStream['id']);
        }
        $nextAdmissionNumber = $this->studentService->generateAdmissionNumber();

        return $this->view('students/create', [
            'title' => 'Add Student - EBAS SOFTWARES',
            'user' => $user,
            'grades' => $gradesAndStreams['grades'],
            'streamsMap' => $gradesAndStreams['streams'],
            'nextAdmissionNumber' => $nextAdmissionNumber,
        ]);
    }

    /**
     * Store new student
     */
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . app_path('/students'));
            exit;
        }

        $user = $this->authService->getCurrentUser();

        try {
            if ($this->isTeacher($user)) {
                $classTeacherStream = $this->classTeacherStreamId($user);
                if (!$classTeacherStream || (int)($_POST['stream_id'] ?? 0) !== (int)$classTeacherStream['id']
                    || (int)($_POST['grade_id'] ?? 0) !== (int)$classTeacherStream['grade_id']) {
                    throw new Exception('You can only add students to your class-teacher stream.');
                }
            }
            $data = [
                'admission_number' => $_POST['admission_number'] ?? '',
                'first_name' => $_POST['first_name'] ?? '',
                'middle_name' => $_POST['middle_name'] ?? '',
                'last_name' => $_POST['last_name'] ?? '',
                'gender' => $_POST['gender'] ?? null,
                'date_of_birth' => $_POST['date_of_birth'] ?? null,
                'place_of_birth' => $_POST['place_of_birth'] ?? null,
                'nationality' => $_POST['nationality'] ?? 'Kenyan',
                'national_id_number' => $_POST['national_id_number'] ?? null,
                'grade_id' => (int)($_POST['grade_id'] ?? 0),
                'stream_id' => (int)($_POST['stream_id'] ?? 0),
                'admission_date' => $_POST['admission_date'] ?? date('Y-m-d'),
                'status' => $_POST['status'] ?? 'Active',
                'home_address' => $_POST['home_address'] ?? null,
                'postal_code' => $_POST['postal_code'] ?? null,
                'city' => $_POST['city'] ?? null,
                'county' => $_POST['county'] ?? null,
                'father_name' => $_POST['father_name'] ?? null,
                'father_phone' => $_POST['father_phone'] ?? null,
                'father_email' => $_POST['father_email'] ?? null,
                'mother_name' => $_POST['mother_name'] ?? null,
                'mother_phone' => $_POST['mother_phone'] ?? null,
                'mother_email' => $_POST['mother_email'] ?? null,
                'guardian_name' => $_POST['guardian_name'] ?? null,
                'guardian_phone' => $_POST['guardian_phone'] ?? null,
                'guardian_email' => $_POST['guardian_email'] ?? null,
                'guardian_relationship' => $_POST['guardian_relationship'] ?? null,
                'guardian_address' => $_POST['guardian_address'] ?? null,
                'blood_group' => $_POST['blood_group'] ?? null,
                'allergies' => $_POST['allergies'] ?? null,
                'medical_conditions' => $_POST['medical_conditions'] ?? null,
                'emergency_contact_name' => $_POST['emergency_contact_name'] ?? null,
                'emergency_contact_phone' => $_POST['emergency_contact_phone'] ?? null,
                'emergency_contact_relationship' => $_POST['emergency_contact_relationship'] ?? null,
            ];

            // Handle file uploads
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $data['photo_path'] = $this->handleFileUpload($_FILES['photo'], 'students/photos');
            }

            if (isset($_FILES['birth_certificate']) && $_FILES['birth_certificate']['error'] === UPLOAD_ERR_OK) {
                $data['birth_certificate_path'] = $this->handleFileUpload($_FILES['birth_certificate'], 'students/documents');
            }

            $creation = $this->studentService->createStudent($data, $user['id']);
            $studentId = (int)$creation['student_id'];
            $temporaryPassword = (string)$creation['temporary_password'];
        } catch (Exception $e) {
            $_SESSION['error_message'] = $e->getMessage();
            header('Location: ' . app_path('/students/create'));
            exit;
        }

        $notificationMessage = '';
        try {
            $invoice = $this->db->queryOne(
                'SELECT id FROM invoices WHERE student_id=? ORDER BY id DESC LIMIT 1',
                [$studentId]
            );
            if ($invoice) {
                $delivery = $this->financeNotifications->invoiceIssued((int)$invoice['id'], (int)$user['id']);
                $notSent = (int)($delivery['failed'] ?? 0) + (int)($delivery['not_configured'] ?? 0);
                $notificationMessage = $notSent > 0
                    ? " Parent invoice delivery needs attention for {$notSent} attempt(s); see the Finance notification log."
                    : ((int)($delivery['sent'] ?? 0) > 0 ? ' Parent invoice notifications were sent.' : '');
            }
        } catch (Exception $e) {
            error_log('Student admission succeeded but invoice notification failed: ' . $e->getMessage());
            $notificationMessage = ' The student was added, but the parent invoice notification could not be logged; see the application error log.';
        }

        $guideRecipient = '';
        $guideRecipientName = 'Parent/Guardian';
        foreach ([
            ['guardian_email', 'guardian_name'],
            ['mother_email', 'mother_name'],
            ['father_email', 'father_name'],
        ] as [$emailField, $nameField]) {
            $candidateEmail = trim((string)($data[$emailField] ?? ''));
            if (filter_var($candidateEmail, FILTER_VALIDATE_EMAIL) !== false) {
                $guideRecipient = $candidateEmail;
                $guideRecipientName = trim((string)($data[$nameField] ?? '')) ?: 'Parent/Guardian';
                break;
            }
        }
        $studentName = trim((string)$data['first_name'] . ' ' . (string)$data['last_name']);
        $guideDelivery = $this->userGuideEmails->send(
            $guideRecipient,
            $guideRecipientName,
            'Student',
            '',
            null,
            $studentName
        );
        $notificationMessage .= !empty($guideDelivery['success'])
            ? ' The student guide was emailed to the recorded parent/guardian.'
            : ' The student guide email was not sent: ' . (string)($guideDelivery['message'] ?? 'Email delivery failed.');

        $_SESSION['success_message'] = "Student '{$data['first_name']} {$data['last_name']}' added successfully. Portal login created: use admission number {$data['admission_number']} and temporary password {$temporaryPassword}. The student must change it at first sign-in. Applicable current-term fee structures were added to the student's invoice." . $notificationMessage;
        header("Location: " . app_path("/students/{$studentId}"));
        exit;
    }

    /**
     * Show student details
     */
    public function show(): string
    {
        $id = (int)$this->input('id');
        $student = $this->studentService->getStudent($id);
        if (!$student) {
            return $this->view('errors/404', ['title' => 'Student Not Found']);
        }

        $this->assertClassTeacherOwnsStudent($student);

        $user = $this->authService->getCurrentUser();
        $assessmentScores = $this->studentRepository->getAssessmentScores($id);
        $onlineExamScores = $this->studentRepository->getOnlineExamScores($id);
        $reportCardPeriod = $this->studentRepository->getLatestReportPeriod($id);

        return $this->view('students/show', [
            'title' => "{$student['first_name']} {$student['last_name']} - EBAS SOFTWARES",
            'user' => $user,
            'student' => $student,
            'assessmentScores' => $assessmentScores,
            'onlineExamScores' => $onlineExamScores,
            'reportCardPeriod' => $reportCardPeriod,
            'canResetStudentPassword' => $this->permissionService->can('users.edit'),
        ]);
    }

    /** Serve student photos from private storage to authenticated users. */
    public function studentPhoto(): string
    {
        $fileName = (string)$this->input('filename');
        if (!preg_match('/^file_[a-f0-9]+\.(?:jpg|jpeg|png)$/i', $fileName)) {
            http_response_code(404);
            return '';
        }

        $user = $this->authService->getCurrentUser();
        if (!$user) {
            http_response_code(401);
            return '';
        }

        $photoUrl = '/storage/uploads/students/photos/' . $fileName;
        $student = $this->db->queryOne(
            'SELECT portal_user_id FROM students WHERE photo_path=? AND deleted_at IS NULL LIMIT 1',
            [$photoUrl]
        );
        if (!$student) {
            http_response_code(404);
            return '';
        }
        $isOwnPhoto = (int)($student['portal_user_id'] ?? 0) === (int)$user['id'];
        if (!$isOwnPhoto && !$this->permissionService->can('students.view')) {
            http_response_code(403);
            return '';
        }

        $photoDirectory = realpath(__DIR__ . '/../../storage/uploads/students/photos');
        $photoPath = $photoDirectory === false ? false : realpath($photoDirectory . DIRECTORY_SEPARATOR . $fileName);
        if ($photoPath === false || !is_file($photoPath)
            || strncasecmp($photoPath, $photoDirectory . DIRECTORY_SEPARATOR, strlen($photoDirectory . DIRECTORY_SEPARATOR)) !== 0) {
            http_response_code(404);
            return '';
        }

        $imageInfo = @getimagesize($photoPath);
        $mimeType = $imageInfo['mime'] ?? '';
        if (!in_array($mimeType, ['image/jpeg', 'image/png'], true)) {
            http_response_code(404);
            return '';
        }

        header('Content-Type: ' . $mimeType);
        header('Content-Length: ' . filesize($photoPath));
        header('Cache-Control: private, max-age=3600');
        header('X-Content-Type-Options: nosniff');
        return (string)file_get_contents($photoPath);
    }

    /**
     * Show edit student form
     */
    public function edit(): string
    {
        $id = (int)$this->input('id');
        $student = $this->studentService->getStudent($id);
        if (!$student) {
            return $this->view('errors/404', ['title' => 'Student Not Found']);
        }

        $this->assertClassTeacherOwnsStudent($student);

        $user = $this->authService->getCurrentUser();
        $gradesAndStreams = $this->studentService->getGradesAndStreams();
        if ($this->isTeacher($user)) {
            $classTeacherStream = $this->classTeacherStreamId($user);
            if (!$classTeacherStream) { http_response_code(403); exit('A class-teacher stream is required to edit students.'); }
            $gradesAndStreams = $this->restrictGradeStreams($gradesAndStreams, (int)$classTeacherStream['id']);
        }

        return $this->view('students/edit', [
            'title' => "Edit {$student['first_name']} {$student['last_name']} - EBAS SOFTWARES",
            'user' => $user,
            'student' => $student,
            'grades' => $gradesAndStreams['grades'],
            'streamsMap' => $gradesAndStreams['streams'],
            'canResetStudentPassword' => $this->permissionService->can('users.edit'),
        ]);
    }

    /**
     * Update student
     */
    public function update(): void
    {
        $id = (int)$this->input('id');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . app_path("/students/{$id}"));
            exit;
        }

        $user = $this->authService->getCurrentUser();

        try {
            $student = $this->studentService->getStudent($id);
            if (!$student) {
                throw new Exception('Student not found');
            }
            $this->assertClassTeacherOwnsStudent($student);
            if ($this->isTeacher($user) && (int)($_POST['stream_id'] ?? $student['stream_id']) !== (int)$student['stream_id']) {
                throw new Exception('You cannot move a student outside your class-teacher stream.');
            }
            if ($this->isTeacher($user) && (int)($_POST['grade_id'] ?? $student['grade_id']) !== (int)$student['grade_id']) {
                throw new Exception('You cannot move a student to another grade.');
            }

            $data = [
                'first_name' => $_POST['first_name'] ?? $student['first_name'],
                'middle_name' => $_POST['middle_name'] ?? $student['middle_name'],
                'last_name' => $_POST['last_name'] ?? $student['last_name'],
                'gender' => $_POST['gender'] ?? $student['gender'],
                'date_of_birth' => $_POST['date_of_birth'] ?? $student['date_of_birth'],
                'place_of_birth' => $_POST['place_of_birth'] ?? $student['place_of_birth'],
                'nationality' => $_POST['nationality'] ?? $student['nationality'],
                'national_id_number' => $_POST['national_id_number'] ?? $student['national_id_number'],
                'grade_id' => (int)($_POST['grade_id'] ?? $student['grade_id']),
                'stream_id' => (int)($_POST['stream_id'] ?? $student['stream_id']),
                'status' => $_POST['status'] ?? $student['status'],
                'home_address' => $_POST['home_address'] ?? $student['home_address'],
                'postal_code' => $_POST['postal_code'] ?? $student['postal_code'],
                'city' => $_POST['city'] ?? $student['city'],
                'county' => $_POST['county'] ?? $student['county'],
                'father_name' => $_POST['father_name'] ?? $student['father_name'],
                'father_phone' => $_POST['father_phone'] ?? $student['father_phone'],
                'father_email' => $_POST['father_email'] ?? $student['father_email'],
                'mother_name' => $_POST['mother_name'] ?? $student['mother_name'],
                'mother_phone' => $_POST['mother_phone'] ?? $student['mother_phone'],
                'mother_email' => $_POST['mother_email'] ?? $student['mother_email'],
                'guardian_name' => $_POST['guardian_name'] ?? $student['guardian_name'],
                'guardian_phone' => $_POST['guardian_phone'] ?? $student['guardian_phone'],
                'guardian_email' => $_POST['guardian_email'] ?? $student['guardian_email'],
                'guardian_relationship' => $_POST['guardian_relationship'] ?? $student['guardian_relationship'],
                'guardian_address' => $_POST['guardian_address'] ?? $student['guardian_address'],
                'blood_group' => $_POST['blood_group'] ?? $student['blood_group'],
                'allergies' => $_POST['allergies'] ?? $student['allergies'],
                'medical_conditions' => $_POST['medical_conditions'] ?? $student['medical_conditions'],
                'emergency_contact_name' => $_POST['emergency_contact_name'] ?? $student['emergency_contact_name'],
                'emergency_contact_phone' => $_POST['emergency_contact_phone'] ?? $student['emergency_contact_phone'],
                'emergency_contact_relationship' => $_POST['emergency_contact_relationship'] ?? $student['emergency_contact_relationship'],
            ];

            // Handle file uploads
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $data['photo_path'] = $this->handleFileUpload($_FILES['photo'], 'students/photos');
            }

            if (isset($_FILES['birth_certificate']) && $_FILES['birth_certificate']['error'] === UPLOAD_ERR_OK) {
                $data['birth_certificate_path'] = $this->handleFileUpload($_FILES['birth_certificate'], 'students/documents');
            }

            $this->studentService->updateStudent($id, $data, $user['id']);

            $_SESSION['success_message'] = "Student updated successfully";
            header("Location: " . app_path("/students/{$id}"));
            exit;
        } catch (Exception $e) {
            $_SESSION['error_message'] = $e->getMessage();
            header("Location: " . app_path("/students/{$id}/edit"));
            exit;
        }
    }

    /**
     * Delete student
     */
    public function delete(): void
    {
        $id = (int)$this->input('id');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . app_path("/students/{$id}"));
            exit;
        }

        try {
            $student = $this->studentService->getStudent($id);
            if (!$student) {
                throw new Exception('Student not found');
            }
            $this->assertClassTeacherOwnsStudent($student);

            $this->studentService->deleteStudent($id);

            $_SESSION['success_message'] = "Student '{$student['first_name']}' deleted successfully";
            header('Location: ' . app_path('/students'));
            exit;
        } catch (Exception $e) {
            $_SESSION['error_message'] = $e->getMessage();
            header("Location: " . app_path("/students/{$id}"));
            exit;
        }
    }

    /**
     * Handle file uploads
     */
    private function isTeacher(?array $user): bool
    {
        return strtolower((string)($user['role_name'] ?? '')) === 'teacher';
    }

    private function classTeacherStreamId(?array $user): ?array
    {
        if (!$this->isTeacher($user)) return null;
        return $this->db->queryOne(
            'SELECT id,grade_id FROM streams WHERE form_teacher_id=? AND is_active=1 ORDER BY id LIMIT 1',
            [(int)$user['id']]
        );
    }

    private function assertClassTeacherOwnsStudent(array $student): void
    {
        $user = $this->authService->getCurrentUser();
        if (!$this->isTeacher($user)) return;
        $stream = $this->classTeacherStreamId($user);
        if (!$stream || (int)$student['stream_id'] !== (int)$stream['id']) {
            http_response_code(403);
            throw new Exception('You can only manage students in your class-teacher stream.');
        }
    }

    private function restrictGradeStreams(array $data, int $streamId): array
    {
        foreach ($data['streams'] as $gradeId => $streams) {
            $data['streams'][$gradeId] = array_values(array_filter(
                $streams,
                static fn(array $stream): bool => (int)$stream['id'] === $streamId
            ));
            if (!$data['streams'][$gradeId]) unset($data['streams'][$gradeId]);
        }
        $allowedGradeIds = array_map('intval', array_keys($data['streams']));
        $data['grades'] = array_values(array_filter(
            $data['grades'],
            static fn(array $grade): bool => in_array((int)$grade['id'], $allowedGradeIds, true)
        ));
        return $data;
    }

    private function handleFileUpload(array $file, string $folder): ?string
    {
        $uploadDir = __DIR__ . '/../../storage/uploads/' . $folder . '/';
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($fileExtension, $allowedExtensions)) {
            throw new Exception("File type not allowed");
        }

        if ($file['size'] > 5 * 1024 * 1024) { // 5MB limit
            throw new Exception("File size exceeds 5MB limit");
        }

        $fileName = uniqid('file_') . '.' . $fileExtension;
        $uploadPath = $uploadDir . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            throw new Exception("Failed to upload file");
        }

        return "/storage/uploads/{$folder}/{$fileName}";
    }
}
