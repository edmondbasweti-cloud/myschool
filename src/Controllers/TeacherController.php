<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Repositories\{TeacherRepository, UserRepository, SubjectRepository, ClassRepository, DepartmentRepository};
use E2060\Core\Database;
use E2060\Core\TenantManager;
use E2060\Services\PermissionService;
use E2060\Services\EmailService;
use E2060\Services\UserGuideEmailService;

class TeacherController extends Controller
{
    private UserGuideEmailService $userGuideEmails;

    public function __construct(
        private TeacherRepository $teacherRepo,
        private UserRepository $userRepo,
        private SubjectRepository $subjectRepo,
        private ClassRepository $classRepo,
        private DepartmentRepository $departmentRepo,
        private Database $db,
        private TenantManager $tenantManager,
        private PermissionService $permissions,
        ?UserGuideEmailService $userGuideEmails = null
    ) {
        $this->userGuideEmails = $userGuideEmails ?? new UserGuideEmailService(new EmailService());
    }

    /**
     * Display list of teachers
     */
    public function index(): string
    {
        $teachers = $this->teacherRepo->all(false);
        return $this->view('teachers/index', [
            'teachers' => $teachers,
            'title' => 'Teachers Management',
            'canChangeTeacherPasswords' => $this->permissions->can('teachers.manage'),
        ]);
    }

    public function dutyRoster(): string
    {
        $academicYear = trim((string)($_GET['academic_year'] ?? date('Y')));
        if (!preg_match('/^\d{4}(?:[-\/]\d{4})?$/', $academicYear)) {
            $academicYear = date('Y');
        }
        $term = (int)($_GET['term'] ?? 1);
        if (!in_array($term, [1, 2, 3], true)) {
            $term = 1;
        }
        $selectedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', (string)($_GET['week_start'] ?? ''));
        if (!$selectedDate || $selectedDate->format('Y-m-d') !== (string)($_GET['week_start'] ?? '')) {
            $selectedDate = new \DateTimeImmutable('today');
        }
        $weekStart = $selectedDate->modify('monday this week')->format('Y-m-d');
        $weekEnd = (new \DateTimeImmutable($weekStart))->modify('+4 days')->format('Y-m-d');
        $dutyTeachers = $this->db->query(
            'SELECT t.id,t.employee_number,u.first_name,u.last_name
             FROM teachers t JOIN users u ON u.id=t.user_id
             WHERE t.tenant_id=? AND u.tenant_id=t.tenant_id
               AND t.is_active=1 AND t.deleted_at IS NULL AND u.is_active=1 AND u.deleted_at IS NULL
             ORDER BY u.first_name,u.last_name',
            [$this->tenantManager->tenantId()]
        );
        $dutyRows = $this->db->query(
            'SELECT r.week_start,t.id AS teacher_id,t.employee_number,u.first_name,u.last_name,t.is_active
             FROM teacher_duty_rosters r
             JOIN teachers t ON t.id=r.teacher_id
             JOIN users u ON u.id=t.user_id
             WHERE r.tenant_id=? AND t.tenant_id=r.tenant_id AND u.tenant_id=r.tenant_id
               AND r.academic_year=? AND r.term=?
             ORDER BY r.week_start DESC,u.first_name,u.last_name',
            [$this->tenantManager->tenantId(), $academicYear, $term]
        );
        $dutyWeeks = [];
        $selectedTeacherIds = [];
        foreach ($dutyRows as $row) {
            $key = (string)$row['week_start'];
            if (!isset($dutyWeeks[$key])) {
                $dutyWeeks[$key] = ['week_start' => $key, 'teachers' => []];
            }
            $dutyWeeks[$key]['teachers'][] = $row;
            if ($key === $weekStart) {
                $selectedTeacherIds[] = (int)$row['teacher_id'];
            }
        }

        return $this->view('teachers/duty-roster', [
            'title' => 'Teachers Duty Roster',
            'canManageDutyRoster' => $this->permissions->can('teachers.manage'),
            'dutyTeachers' => $dutyTeachers,
            'dutyWeeks' => array_values($dutyWeeks),
            'dutyAcademicYear' => $academicYear,
            'dutyTerm' => $term,
            'dutyWeekStart' => $weekStart,
            'dutyWeekEnd' => $weekEnd,
            'selectedDutyTeacherIds' => $selectedTeacherIds,
        ]);
    }

    public function saveDutyRoster(): void
    {
        $academicYear = trim((string)$this->input('academic_year', ''));
        $term = filter_var($this->input('term'), FILTER_VALIDATE_INT);
        $weekStart = (string)$this->input('week_start', '');
        $teacherIdsInput = $this->input('teacher_ids', []);

        try {
            if (!preg_match('/^\d{4}(?:[-\/]\d{4})?$/', $academicYear)) {
                throw new \InvalidArgumentException('Enter a valid academic year, such as 2026.');
            }
            if (!in_array($term, [1, 2, 3], true)) {
                throw new \InvalidArgumentException('Choose Term 1, 2, or 3.');
            }
            $parsedWeekStart = \DateTimeImmutable::createFromFormat('!Y-m-d', $weekStart);
            if (
                !$parsedWeekStart
                || $parsedWeekStart->format('Y-m-d') !== $weekStart
                || $parsedWeekStart->format('N') !== '1'
            ) {
                throw new \InvalidArgumentException('Choose a Monday as the start of the duty week.');
            }
            if (!is_array($teacherIdsInput) || $teacherIdsInput === []) {
                throw new \InvalidArgumentException('Select at least one active teacher for this week.');
            }
            $teacherIds = [];
            foreach ($teacherIdsInput as $teacherIdInput) {
                $teacherId = filter_var($teacherIdInput, FILTER_VALIDATE_INT);
                if ($teacherId === false || $teacherId < 1) {
                    throw new \InvalidArgumentException('The selected teacher list is invalid.');
                }
                $teacherIds[] = (int)$teacherId;
            }
            $teacherIds = array_values(array_unique($teacherIds));
            $placeholders = implode(',', array_fill(0, count($teacherIds), '?'));
            $activeTeachers = $this->db->query(
                "SELECT t.id FROM teachers t JOIN users u ON u.id=t.user_id
                 WHERE t.id IN ({$placeholders}) AND t.tenant_id=? AND u.tenant_id=t.tenant_id
                   AND t.is_active=1 AND t.deleted_at IS NULL
                   AND u.is_active=1 AND u.deleted_at IS NULL",
                [...$teacherIds, $this->tenantManager->tenantId()]
            );
            $activeTeacherIds = array_map(static fn(array $teacher): int => (int)$teacher['id'], $activeTeachers);
            sort($teacherIds);
            sort($activeTeacherIds);
            if ($teacherIds !== $activeTeacherIds) {
                throw new \InvalidArgumentException('Only active teachers can be assigned to duty.');
            }

            $pdo = $this->db->getConnection();
            $pdo->beginTransaction();
            try {
                $this->db->execute(
                    'DELETE FROM teacher_duty_rosters
                     WHERE tenant_id=? AND academic_year=? AND term=? AND week_start=?',
                    [$this->tenantManager->tenantId(), $academicYear, $term, $weekStart]
                );
                foreach ($teacherIds as $teacherId) {
                    $this->db->execute(
                        'INSERT INTO teacher_duty_rosters (tenant_id,academic_year,term,week_start,teacher_id)
                         VALUES (?,?,?,?,?)',
                        [$this->tenantManager->tenantId(), $academicYear, $term, $weekStart, $teacherId]
                    );
                }
                $pdo->commit();
            } catch (\Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            $_SESSION['success_message'] = 'Weekly duty roster saved.';
        } catch (\InvalidArgumentException $exception) {
            $_SESSION['error_message'] = $exception->getMessage();
        } catch (\Throwable $exception) {
            error_log('Teacher duty roster save failed: ' . $exception->getMessage());
            $_SESSION['error_message'] = 'The weekly duty roster could not be saved. Please try again.';
        }

        $this->redirect(
            '/teachers/duty-roster?academic_year=' . rawurlencode($academicYear)
            . '&term=' . (int)$term
            . '&week_start=' . rawurlencode($weekStart)
            . '#duty-roster'
        );
    }

    /**
     * Show create teacher form
     */
    public function create(): string
    {
        return $this->view('teachers/create', [
            'departments' => $this->departmentRepo->all(true),
            'title' => 'Add Teacher',
        ]);
    }

    /**
     * Store new teacher
     */
    public function store(): void
    {
        try {
            $password = $this->input('password');
            if (!is_string($password) || mb_strlen($password) < 8 || mb_strlen($password) > 128) {
                throw new \RuntimeException('Use a teacher password between 8 and 128 characters.');
            }
            $includeInPayroll = $this->input('include_in_payroll', '1');
            if (!in_array($includeInPayroll, ['0', '1'], true)) {
                throw new \RuntimeException('Choose whether this teacher should be included in payroll.');
            }
            $photoPath = $this->uploadTeacherPhoto($_FILES['photo'] ?? null);
            $departmentId = (int)$this->input('department_id', 0);
            $department = $departmentId > 0 ? $this->departmentRepo->find($departmentId) : null;
            if ($departmentId > 0 && (!$department || empty($department['is_active']))) throw new \RuntimeException('Choose an active department.');
            $teacherRole = $this->db->queryOne("SELECT id FROM roles WHERE LOWER(TRIM(name))='teacher' LIMIT 1");
            if (!$teacherRole) throw new \RuntimeException('The Teacher role is missing.');
            // A teacher login account is created with the teacher profile.
            $userId = $this->userRepo->create([
                'email'         => $this->input('email'),
                'first_name'    => $this->input('first_name'),
                'last_name'     => $this->input('last_name'),
                'password_hash' => password_hash($password, PASSWORD_ARGON2ID),
                'role_id'       => (int)$teacherRole['id'],
                'is_active'     => true,
                'include_in_payroll' => (int)$includeInPayroll,
            ]);

            // Create teacher record
            $id = $this->teacherRepo->create([
                'user_id' => $userId,
                'employee_number' => $this->input('employee_number'),
                'qualification' => $this->input('qualification'),
                'specialization' => $this->input('specialization'),
                'date_of_joining' => $this->input('date_of_joining'),
                'department_id' => $departmentId > 0 ? $departmentId : null,
                'department' => $department['name'] ?? null,
                'photo_path' => $photoPath,
                'phone_number' => $this->input('phone_number'),
                'experience_years' => (int)($this->input('experience_years') ?? 0),
            ]);
            $recipient = trim((string)$this->input('email'));
            $teacherName = trim((string)$this->input('first_name') . ' ' . (string)$this->input('last_name'));
            $delivery = $this->userGuideEmails->send($recipient, $teacherName, 'Teacher');
            if (!empty($delivery['success'])) {
                $_SESSION['success'] = "Teacher account created. The teacher guide was emailed to {$recipient}.";
            } else {
                $_SESSION['error'] = 'Teacher account created, but the teacher guide email was not sent: '
                    . (string)($delivery['message'] ?? 'Email delivery failed.');
            }
            $this->redirect("/teachers/{$id}");
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Show teacher details
     */
    public function show(): string
    {
        $id = (int)$this->input('id');
        $teacher = $this->teacherRepo->find($id);
        
        if (!$teacher) {
            return $this->view('errors/404', ['title' => 'Teacher Not Found']);
        }

        $subjectsTaught = $this->teacherRepo->getSubjectsTaught($id, date('Y'));
        $classes = $this->teacherRepo->getClasses($id, date('Y'));
        $grades = $this->classRepo->getGrades();
        $streams = $this->classRepo->getStreams();
        $classTeacherStreams = $this->classRepo->getActiveStreams();
        $classTeacherStream = $this->teacherRepo->getFormTeacherStream($id);
        $subjects = $this->subjectRepo->all();
        $canManageTeacherAssignments = $this->permissions->can('teachers.manage');
        $otherTeachers = $canManageTeacherAssignments
            ? array_values(array_filter(
                $this->teacherRepo->all(),
                static fn(array $candidate): bool => (int)$candidate['id'] !== $id
            ))
            : [];

        return $this->view('teachers/show', [
            'teacher' => $teacher,
            'subjects_taught' => $subjectsTaught,
            'classes' => $classes,
            'grades' => $grades,
            'streams' => $streams,
            'class_teacher_streams' => $classTeacherStreams,
            'class_teacher_stream' => $classTeacherStream,
            'subjects' => $subjects,
            'other_teachers' => $otherTeachers,
            'can_manage_teacher_assignments' => $canManageTeacherAssignments,
            'title' => "{$teacher['first_name']} {$teacher['last_name']}",
        ]);
    }

    /** Transfer one subject class to another teacher while retaining its class and student records. */
    public function transferClass(): void
    {
        $teacherId = (int)$this->input('id');
        $classId = (int)$this->input('class_id', 0);
        $targetTeacherId = (int)$this->input('target_teacher_id', 0);

        try {
            $this->classRepo->transferTeacherAssignment($classId, $teacherId, $targetTeacherId);
            $_SESSION['success'] = 'Class assignment transferred successfully.';
        } catch (\Throwable $e) {
            $_SESSION['error'] = $e->getMessage();
        }

        $this->redirect('/teachers/' . $teacherId);
    }

    /** Assign one or more subject classes from the teacher profile. */
    public function assignClasses(): void
    {
        $teacherId = (int)$this->input('id');
        $teacher = $this->teacherRepo->find($teacherId);
        if (!$teacher) {
            $_SESSION['error'] = 'Teacher not found.';
            $this->redirect('/teachers');
        }
        if (empty($teacher['is_active'])) {
            $_SESSION['error'] = 'This teacher is inactive. Reactivate the profile before assigning classes.';
            $this->redirect('/teachers/' . $teacherId);
        }

        try {
            $result = $this->classRepo->assignSubjectsToTeacher(
                $teacherId,
                (int)$this->input('grade_id'),
                (int)$this->input('stream_id'),
                trim((string)$this->input('academic_year', date('Y'))),
                (array)$this->input('subject_ids', []),
                $this->input('allow_reassign') === '1'
            );
            $_SESSION['success'] = sprintf(
                'Class assignments updated: %d added, %d transferred, %d already assigned.',
                $result['assigned'], $result['reassigned'], $result['already_assigned']
            );
        } catch (\Throwable $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        $this->redirect('/teachers/' . $teacherId);
    }

    /** Assign the teacher as homeroom/class teacher for a stream. */
    public function assignClassTeacher(): void
    {
        $teacherId = (int)$this->input('id');
        try {
            $streamId = (int)$this->input('stream_id', 0);
            $this->teacherRepo->assignAsClassTeacher(
                $teacherId,
                $streamId > 0 ? $streamId : null,
                $this->input('allow_reassign') === '1'
            );
            $_SESSION['success'] = $streamId > 0
                ? 'Class teacher assignment saved.'
                : 'Class teacher assignment removed.';
        } catch (\Throwable $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        $this->redirect('/teachers/' . $teacherId);
    }

    /**
     * Show edit teacher form
     */
    public function edit(): string
    {
        $id = (int)$this->input('id');
        $teacher = $this->teacherRepo->find($id);
        
        if (!$teacher) {
            return $this->view('errors/404', ['title' => 'Teacher Not Found']);
        }

        return $this->view('teachers/edit', [
            'teacher' => $teacher,
            'departments' => $this->departmentRepo->all(true),
            'title' => 'Edit Teacher',
        ]);
    }

    /**
     * Update teacher
     */
    public function update(): void
    {
        try {
            $id = (int)$this->input('id');
            $teacher = $this->teacherRepo->find($id);
            
            if (!$teacher) {
                $this->json(['error' => 'Teacher not found'], 404);
                return;
            }

            $departmentId = (int)$this->input('department_id', 0);
            $department = $departmentId > 0 ? $this->departmentRepo->find($departmentId) : null;
            if ($departmentId > 0 && (!$department || empty($department['is_active']))) throw new \RuntimeException('Choose an active department.');
            $data = [
                'qualification' => $this->input('qualification'),
                'specialization' => $this->input('specialization'),
                'department_id' => $departmentId > 0 ? $departmentId : null,
                'department' => $department['name'] ?? null,
                'phone_number' => $this->input('phone_number'),
                'experience_years' => (int)($this->input('experience_years') ?? 0),
            ];
            $photoPath = $this->uploadTeacherPhoto($_FILES['photo'] ?? null);
            if ($photoPath !== null) $data['photo_path'] = $photoPath;

            $this->teacherRepo->update($id, $data);
            
            $this->redirect("/teachers/{$id}");
        } catch (\Exception $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /** Change a teacher login password from the teacher directory. */
    public function changePassword(): never
    {
        if (!$this->permissions->can('teachers.manage')) {
            http_response_code(403);
            exit('Access denied');
        }

        $teacherId = filter_var($this->input('id'), FILTER_VALIDATE_INT);
        $password = $this->input('password');
        $confirmation = $this->input('password_confirmation');
        if (!$teacherId || !is_string($password) || !is_string($confirmation)
            || mb_strlen($password) < 8 || mb_strlen($password) > 128
            || !hash_equals($password, $confirmation)) {
            $_SESSION['error_message'] = 'Enter matching passwords from 8 to 128 characters.';
            $this->redirect('/teachers');
        }

        $pdo = $this->db->getConnection();
        try {
            $pdo->beginTransaction();
            $target = $this->db->queryOne(
                "SELECT u.id,u.password_hash,t.employee_number
                 FROM teachers t JOIN users u ON u.id=t.user_id JOIN roles r ON r.id=u.role_id
                 WHERE t.id=? AND t.deleted_at IS NULL AND u.deleted_at IS NULL
                   AND LOWER(TRIM(r.name))='teacher' FOR UPDATE",
                [(int)$teacherId]
            );
            if (!$target) {
                throw new \DomainException('Teacher account not found.');
            }
            if (password_verify($password, (string)$target['password_hash'])) {
                throw new \DomainException('Choose a password different from the current password.');
            }

            $this->db->execute(
                'UPDATE users SET password_hash=?,must_change_password=1,updated_at=NOW() WHERE id=? AND deleted_at IS NULL',
                [password_hash($password, PASSWORD_ARGON2ID), (int)$target['id']]
            );
            $this->db->execute(
                'INSERT INTO audit_logs (user_id,action,description,metadata,ip_address,user_agent)
                 VALUES (?,?,?,?,?,?)',
                [
                    (int)($_SESSION['user_id'] ?? 0),
                    'teacher.password_changed',
                    'Changed a teacher login password.',
                    json_encode(['target_user_id'=>(int)$target['id'],'employee_number'=>$target['employee_number']], JSON_THROW_ON_ERROR),
                    $_SERVER['REMOTE_ADDR'] ?? null,
                    substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                ]
            );
            $pdo->commit();
        } catch (\DomainException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['error_message'] = $exception->getMessage();
            $this->redirect('/teachers');
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Unable to change teacher password: ' . $exception->getMessage());
            $_SESSION['error_message'] = 'The teacher password could not be changed.';
            $this->redirect('/teachers');
        }

        $_SESSION['success_message'] = 'Teacher password changed successfully.';
        $this->redirect('/teachers');
    }

    /**
     * Delete teacher (soft delete)
     */
    public function delete(): void
    {
        try {
            $id = (int)$this->input('id');
            if (!$this->teacherRepo->delete($id)) {
                $_SESSION['error_message'] = 'Teacher not found or already deleted.';
                $this->redirect('/teachers');
                return;
            }
            $_SESSION['success_message'] = 'Teacher account deactivated successfully.';
            $this->redirect('/teachers');
        } catch (\Exception $e) {
            $_SESSION['error_message'] = 'Unable to delete this teacher. ' . $e->getMessage();
            $this->redirect('/teachers');
        }
    }

    /**
     * Get teacher's subjects taught
     */
    public function getSubjects(): void
    {
        $teacherId = (int)$this->input('id');
        $academicYear = $this->input('academic_year') ?? date('Y');
        
        $subjects = $this->teacherRepo->getSubjectsTaught($teacherId, $academicYear);
        
        $this->json(['subjects' => $subjects]);
    }

    /**
     * Get teacher's classes
     */
    public function getClasses(): void
    {
        $teacherId = (int)$this->input('id');
        $academicYear = $this->input('academic_year') ?? date('Y');
        
        $classes = $this->teacherRepo->getClasses($teacherId, $academicYear);
        
        $this->json(['classes' => $classes]);
    }

    /**
     * Search teachers API
     */
    public function search(): void
    {
        $query = $this->input('q');
        
        if (empty($query)) {
            $this->json(['teachers' => []]);
            return;
        }

        $teachers = $this->teacherRepo->search($query);
        
        $this->json(['teachers' => $teachers]);
    }

    private function uploadTeacherPhoto(?array $file): ?string
    {
        if (!$file || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        if ((int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('The teacher photo upload did not complete. Please try again.');
        }
        if ((int)($file['size'] ?? 0) > 3 * 1024 * 1024) {
            throw new \RuntimeException('Teacher photos must be 3 MB or smaller.');
        }
        $temporaryPath = (string)($file['tmp_name'] ?? '');
        $imageInfo = $temporaryPath !== '' ? @getimagesize($temporaryPath) : false;
        $mime = is_array($imageInfo) ? (string)($imageInfo['mime'] ?? '') : '';
        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => null,
        };
        if ($extension === null) {
            throw new \RuntimeException('Choose a valid JPG, PNG, or WebP image for the teacher photo.');
        }
        $uploadDirectory = dirname(__DIR__, 2) . '/storage/private/uploads/teachers';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
            throw new \RuntimeException('The teacher photo folder is unavailable.');
        }
        $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file($temporaryPath, $uploadDirectory . '/' . $fileName)) {
            throw new \RuntimeException('Unable to save the teacher photo.');
        }
        return '/storage/uploads/teachers/' . $fileName;
    }
}
