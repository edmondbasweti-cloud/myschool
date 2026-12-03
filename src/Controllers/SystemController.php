<?php
declare(strict_types=1);
namespace E2060\Controllers;

use E2060\Services\AuthService;
use E2060\Services\EmailService;
use E2060\Services\PermissionService;
use E2060\Services\SchoolInformationService;
use E2060\Services\MpesaConfigurationService;
use E2060\Services\UserGuideEmailService;
use E2060\Core\Database;
use E2060\Core\TenantManager;
use E2060\Repositories\MessageRepository;
use E2060\Security\TemporaryPasswordGenerator;
use E2060\Services\SmsService;
use PDOException;
use DomainException;
use RuntimeException;
use Throwable;

class SystemController extends Controller
{
    private UserGuideEmailService $userGuideEmails;
    private MpesaConfigurationService $mpesaConfiguration;

    public function __construct(
        private AuthService $auth,
        private Database $db,
        private TenantManager $tenantManager,
        private SchoolInformationService $schoolInformation,
        private PermissionService $permissions,
        private MessageRepository $messages,
        private SmsService $sms,
        private EmailService $email,
        ?UserGuideEmailService $userGuideEmails = null,
        ?MpesaConfigurationService $mpesaConfiguration = null
    ) {
        $this->userGuideEmails = $userGuideEmails ?? new UserGuideEmailService($email);
        $this->mpesaConfiguration = $mpesaConfiguration ?? new MpesaConfigurationService($db);
    }

    public function roles(): string
    {
        if (!$this->permissions->can('roles.view')) { http_response_code(403); return 'Access denied'; }
        $tenantId = $this->tenantManager->tenantId();
        $roles = $this->db->query('SELECT id, name, description FROM roles WHERE tenant_id=? ORDER BY name', [$tenantId]);
        $permissions = $this->db->query('SELECT id, permission_key, name, category FROM permissions ORDER BY category, name');
        $assigned = [];
        foreach ($this->db->query(
            'SELECT rp.role_id, rp.permission_id FROM role_permissions rp
             JOIN roles r ON r.id=rp.role_id WHERE r.tenant_id=?',
            [$tenantId]
        ) as $row) {
            $assigned[(int)$row['role_id']][] = (int)$row['permission_id'];
        }
        $user = $this->auth->getCurrentUser();
        $canManageRoles = $this->permissions->can('roles.manage');
        return $this->view('system/roles', compact('roles', 'permissions', 'assigned', 'user', 'canManageRoles'));
    }

    public function createRole(): never
    {
        if (!$this->permissions->can('roles.manage')) { http_response_code(403); exit('Access denied'); }
        $name = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        if ($name === '' || mb_strlen($name) > 50 || mb_strlen($description) > 255
            || in_array(strtolower($name), ['superadmin', 'super admin'], true)) {
            $_SESSION['user_message'] = ['type' => 'error', 'text' => 'Enter a valid role name. Superadmin is reserved.'];
            $this->redirect('/system/roles');
        }
        try {
            $this->db->execute(
                'INSERT INTO roles (tenant_id, name, description) VALUES (?, ?, ?)',
                [$this->tenantManager->tenantId(), $name, $description ?: null]
            );
            $this->recordRoleAudit('role.created', 'Created role ' . $name);
            $_SESSION['user_message'] = ['type' => 'success', 'text' => 'Role created. Assign permissions below.'];
        } catch (Throwable $e) {
            $_SESSION['user_message'] = ['type' => 'error', 'text' => 'That role could not be created; the name may already exist.'];
        }
        $this->redirect('/system/roles');
    }

    public function saveRolePermissions(): never
    {
        if (!$this->permissions->can('roles.manage')) { http_response_code(403); exit('Access denied'); }
        $roleId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $role = $roleId ? $this->db->queryOne(
            'SELECT id, name FROM roles WHERE id=? AND tenant_id=?',
            [$roleId, $this->tenantManager->tenantId()]
        ) : null;
        if (!$role || in_array(strtolower($role['name']), ['superadmin', 'super admin'], true)) {
            http_response_code(403); exit('Superadmin permissions are protected.');
        }
        $ids = $_POST['permission_ids'] ?? [];
        if (!is_array($ids)) $ids = [];
        $validIds = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
        // Role administration remains exclusively controlled by Superadmin; otherwise a
        // role editor could grant its own role the permission needed to escalate again.
        $validIds = array_values(array_filter($validIds, function (int $permissionId): bool {
            $row = $this->db->queryOne('SELECT permission_key FROM permissions WHERE id=?', [$permissionId]);
            return ($row['permission_key'] ?? '') !== 'roles.manage';
        }));
        $pdo = $this->db->getConnection();
        try {
            $pdo->beginTransaction();
            $this->db->execute(
                'DELETE rp FROM role_permissions rp JOIN roles r ON r.id=rp.role_id
                 WHERE rp.role_id=? AND r.tenant_id=?',
                [$roleId, $this->tenantManager->tenantId()]
            );
            foreach ($validIds as $permissionId) {
                $this->db->execute(
                    'INSERT IGNORE INTO role_permissions (role_id, permission_id)
                     SELECT r.id, p.id FROM roles r JOIN permissions p ON p.id=?
                     WHERE r.id=? AND r.tenant_id=?',
                    [$permissionId, $roleId, $this->tenantManager->tenantId()]
                );
            }
            $pdo->commit();
            $this->recordRoleAudit('role.permissions_updated', 'Updated permissions for role ' . $role['name']);
            $this->permissions->clearCache();
            $_SESSION['user_message'] = ['type' => 'success', 'text' => 'Role permissions updated.'];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Role permission update failed: ' . $e->getMessage());
            $_SESSION['user_message'] = ['type' => 'error', 'text' => 'Permissions could not be saved.'];
        }
        $this->redirect('/system/roles');
    }

    private function recordRoleAudit(string $action, string $description): void
    {
        $actor = $this->auth->getCurrentUser();
        $this->db->execute('INSERT INTO audit_logs (tenant_id, user_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?)', [
            $this->tenantManager->tenantId(), (int)$actor['id'], $action, $description, $_SERVER['REMOTE_ADDR'] ?? null,
            substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]);
    }

    public function users(): string
    {
        $user   = $this->auth->getCurrentUser();
        $search = trim($_GET['search'] ?? '');
        $roleId = (int)($_GET['role'] ?? 0);
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $limit  = 20; $offset = ($page - 1) * $limit;
        $where  = ['u.tenant_id=?', 'u.deleted_at IS NULL'];
        $params = [$this->tenantManager->tenantId()];
        if ($search) {
            $where[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?
                         OR EXISTS (SELECT 1 FROM students ss WHERE ss.portal_user_id=u.id AND ss.tenant_id=u.tenant_id AND ss.admission_number LIKE ?))";
            $params = array_merge($params, ["%$search%","%$search%","%$search%","%$search%"]);
        }
        if ($roleId) { $where[] = "u.role_id=?"; $params[] = $roleId; }
        $w = implode(' AND ', $where);
        $total = (int)($this->db->queryOne("SELECT COUNT(*) c FROM users u WHERE $w", $params)['c'] ?? 0);
        $users = $this->db->query(
            "SELECT u.*, r.name AS role_name, s.id AS linked_student_id, s.admission_number AS linked_student_admission
             FROM users u JOIN roles r ON r.id=u.role_id AND r.tenant_id=u.tenant_id
             LEFT JOIN students s ON s.portal_user_id=u.id AND s.tenant_id=u.tenant_id
             WHERE $w ORDER BY u.first_name LIMIT $limit OFFSET $offset", $params
        );
        $tenantId = $this->tenantManager->tenantId();
        $roles = $this->db->query('SELECT * FROM roles WHERE tenant_id=? ORDER BY name', [$tenantId]);
        $students = $this->db->query(
            'SELECT id,admission_number,first_name,last_name FROM students
             WHERE tenant_id=? AND deleted_at IS NULL ORDER BY first_name,last_name',
            [$tenantId]
        );
        $availableStudents = $this->db->query(
            "SELECT id,admission_number,first_name,last_name FROM students
             WHERE tenant_id=? AND portal_user_id IS NULL AND status='Active' AND is_active=1 AND deleted_at IS NULL
             ORDER BY first_name,last_name",
            [$tenantId]
        );
        $canCreate = $this->permissions->can('users.create');
        $canEditUsers = $this->permissions->can('users.edit');
        $canDeactivateUsers = $this->permissions->can('users.delete');
        $canAssignSuperAdmin = $this->permissions->can('roles.manage');
        $assignableRoles = array_values(array_filter(
            $roles,
            static fn(array $role): bool => $canAssignSuperAdmin || !in_array(strtolower($role['name']), ['super admin', 'superadmin'], true)
        ));
        $userMessage = $_SESSION['user_message'] ?? null;
        unset($_SESSION['user_message']);
        $totalPages = (int)ceil($total / $limit);
        return $this->view('system/users', compact(
            'user',
            'users',
            'roles',
            'students',
            'availableStudents',
            'assignableRoles',
            'canCreate',
            'canEditUsers',
            'canDeactivateUsers',
            'canAssignSuperAdmin',
            'search',
            'roleId',
            'page',
            'total',
            'totalPages',
            'userMessage'
        ));
    }

    public function createUser(): never
    {
        if (!$this->permissions->can('users.create')) {
            http_response_code(403);
            $_SESSION['user_message'] = ['type' => 'error', 'text' => 'You are not authorized to create user accounts.'];
            $this->redirect('/system/users');
        }

        $roleValue = $_POST['role_id'] ?? null;
        $roleId = is_string($roleValue) || is_int($roleValue)
            ? filter_var($roleValue, FILTER_VALIDATE_INT)
            : false;
        if ($roleId === false || $roleId <= 0) {
            $_SESSION['user_message'] = [
                'type' => 'error',
                'text' => 'Select a valid user role.',
            ];
            $this->redirect('/system/users');
        }

        $tenantId = $this->tenantManager->tenantId();
        $role = $this->db->queryOne(
            'SELECT id, name FROM roles WHERE id=? AND tenant_id=?',
            [$roleId, $tenantId]
        );
        if (!$role || (in_array(strtolower($role['name']), ['super admin', 'superadmin'], true) && !$this->permissions->can('roles.manage'))) {
            $_SESSION['user_message'] = ['type' => 'error', 'text' => 'Select a role you are authorized to assign.'];
            $this->redirect('/system/users');
        }

        $studentRole = strtolower(trim($role['name'])) === 'student';
        $includeInPayrollValue = $_POST['include_in_payroll'] ?? '1';
        if (!in_array($includeInPayrollValue, ['0', '1'], true)) {
            $_SESSION['user_message'] = ['type' => 'error', 'text' => 'Choose whether this user should be included in payroll.'];
            $this->redirect('/system/users');
        }
        $includeInPayroll = $studentRole ? 0 : (int)$includeInPayrollValue;
        $student = null;
        $temporaryPassword = null;
        if ($studentRole) {
            $studentIdValue = $_POST['student_id'] ?? null;
            $studentId = is_string($studentIdValue) || is_int($studentIdValue)
                ? filter_var($studentIdValue, FILTER_VALIDATE_INT)
                : false;
            $student = $studentId && $studentId > 0
                ? $this->db->queryOne(
                    "SELECT id,admission_number,first_name,last_name,guardian_name,guardian_email,mother_name,mother_email,father_name,father_email
                     FROM students WHERE id=? AND tenant_id=? AND portal_user_id IS NULL
                       AND status='Active' AND is_active=1 AND deleted_at IS NULL",
                    [$studentId, $tenantId]
                )
                : null;
            if (!$student) {
                $_SESSION['user_message'] = ['type' => 'error', 'text' => 'Choose an active student who does not already have a portal account.'];
                $this->redirect('/system/users');
            }
            $firstName = trim((string)$student['first_name']);
            $lastName = trim((string)$student['last_name']);
            $email = sprintf('student-%d@students.e2060.local', (int)$student['id']);
            $temporaryPassword = TemporaryPasswordGenerator::generate();
            $password = $temporaryPassword;
        } else {
            $firstNameValue = $_POST['first_name'] ?? null;
            $lastNameValue = $_POST['last_name'] ?? null;
            $emailValue = $_POST['email'] ?? null;
            $passwordValue = $_POST['password'] ?? null;
            $confirmationValue = $_POST['password_confirmation'] ?? null;
            $validStrings = is_string($firstNameValue) && is_string($lastNameValue) && is_string($emailValue)
                && is_string($passwordValue) && is_string($confirmationValue);
            $firstName = $validStrings ? trim($firstNameValue) : '';
            $lastName = $validStrings ? trim($lastNameValue) : '';
            $email = $validStrings ? strtolower(trim($emailValue)) : '';
            $password = $validStrings ? $passwordValue : '';
            $passwordConfirmation = $validStrings ? $confirmationValue : '';
            if (!$validStrings || $firstName === '' || mb_strlen($firstName) > 100
                || $lastName === '' || mb_strlen($lastName) > 100
                || filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 255
                || mb_strlen($password) < 8 || mb_strlen($password) > 128
                || $password !== $passwordConfirmation) {
                $_SESSION['user_message'] = [
                    'type' => 'error',
                    'text' => 'Enter valid names and email, and use matching passwords of 8 to 128 characters.',
                ];
                $this->redirect('/system/users');
            }
        }

        if ($this->db->queryOne('SELECT id FROM users WHERE email=? AND tenant_id=?', [$email, $tenantId])) {
            $_SESSION['user_message'] = ['type' => 'error', 'text' => 'An account already uses that email address.'];
            $this->redirect('/system/users');
        }

        $actor = $this->auth->getCurrentUser();
        $pdo = $this->db->getConnection();
        try {
            $pdo->beginTransaction();
            $this->db->execute(
                'INSERT INTO users (tenant_id, email, password_hash, first_name, last_name, role_id, is_active, include_in_payroll, must_change_password)
                 VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?)',
                [$tenantId, $email, password_hash($password, PASSWORD_ARGON2ID), $firstName, $lastName, $roleId, $includeInPayroll, $studentRole ? 1 : 0]
            );
            $createdUserId = (int)$this->db->lastInsertId();
            if ($studentRole) {
                $linked = $this->db->execute(
                    "UPDATE students SET portal_user_id=?
                     WHERE id=? AND tenant_id=? AND portal_user_id IS NULL AND status='Active' AND is_active=1 AND deleted_at IS NULL",
                    [$createdUserId, (int)$student['id'], $tenantId]
                );
                if ($linked !== 1) {
                    throw new DomainException('The student record has already been linked to another account.');
                }
            }
            if (strtolower($role['name']) === 'teacher') {
                $this->db->execute(
                    'INSERT INTO teachers (tenant_id, user_id, employee_number, is_active) VALUES (?, ?, ?, 1)',
                    [$tenantId, $createdUserId, sprintf('TCH-%06d', $createdUserId)]
                );
            }
            $metadata = json_encode([
                'created_user_id' => $createdUserId,
                'email' => $email,
                'role' => $role['name'],
                'student_id' => $student ? (int)$student['id'] : null,
            ], JSON_THROW_ON_ERROR);
            $this->db->execute(
                'INSERT INTO audit_logs (tenant_id, user_id, action, description, metadata, ip_address, user_agent)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $tenantId,
                    (int)$actor['id'],
                    'user.created',
                    "Created {$role['name']} account {$email}",
                    $metadata,
                    $_SERVER['REMOTE_ADDR'] ?? null,
                    substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                ]
            );
            $pdo->commit();
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['user_message'] = ['type' => 'error', 'text' => $exception->getMessage()];
            $this->redirect('/system/users');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($exception instanceof PDOException
                && (($exception->errorInfo[0] ?? (string)$exception->getCode()) === '23000')) {
                $_SESSION['user_message'] = ['type' => 'error', 'text' => 'An account already uses that email address.'];
            } else {
                error_log('Unable to create user account: ' . $exception->getMessage());
                $_SESSION['user_message'] = ['type' => 'error', 'text' => 'The user account could not be created. Check the application error log.'];
            }
            $this->redirect('/system/users');
        }

        $guideRecipient = $email;
        $guideRecipientName = $firstName;
        $accountName = '';
        if ($student) {
            $accountName = trim($firstName . ' ' . $lastName);
            $guideRecipient = '';
            foreach ([
                ['guardian_email', 'guardian_name'],
                ['mother_email', 'mother_name'],
                ['father_email', 'father_name'],
            ] as [$emailField, $nameField]) {
                $candidateEmail = trim((string)($student[$emailField] ?? ''));
                if (filter_var($candidateEmail, FILTER_VALIDATE_EMAIL) !== false) {
                    $guideRecipient = $candidateEmail;
                    $guideRecipientName = trim((string)($student[$nameField] ?? '')) ?: $firstName;
                    break;
                }
            }
        }
        $guideDelivery = $this->userGuideEmails->send(
            $guideRecipient,
            $guideRecipientName,
            (string)$role['name'],
            '',
            null,
            $accountName
        );
        $message = $student
            ? "Student account created. Login with admission number {$student['admission_number']} and temporary password {$temporaryPassword}. The student must change it at first sign-in."
            : 'User account created successfully.';
        if (!empty($guideDelivery['success'])) {
            $message .= ' The role guide was emailed.';
        } else {
            $message .= ' The user guide email was not sent: ' . (string)($guideDelivery['message'] ?? 'Email delivery failed.');
        }
        $_SESSION['user_message'] = ['type' => 'success', 'text' => $message];
        $this->redirect('/system/users');
    }

    public function updateUser(): never
    {
        if (!$this->permissions->can('users.edit')) { http_response_code(403); exit('Access denied'); }
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $target = $id ? $this->db->queryOne(
            'SELECT u.id,u.email,u.role_id,r.name AS role_name,s.id AS linked_student_id
             FROM users u JOIN roles r ON r.id=u.role_id AND r.tenant_id=u.tenant_id
             LEFT JOIN students s ON s.portal_user_id=u.id AND s.tenant_id=u.tenant_id
             WHERE u.id=? AND u.tenant_id=? AND u.deleted_at IS NULL',
            [$id, $this->tenantManager->tenantId()]
        ) : null;
        $first = trim((string)($_POST['first_name'] ?? ''));
        $last = trim((string)($_POST['last_name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $roleId = filter_var($_POST['role_id'] ?? null, FILTER_VALIDATE_INT);
        $role = $roleId ? $this->db->queryOne(
            'SELECT id,name FROM roles WHERE id=? AND tenant_id=?',
            [$roleId, $this->tenantManager->tenantId()]
        ) : null;
        $studentId = ($_POST['student_id'] ?? '') !== '' ? filter_var($_POST['student_id'], FILTER_VALIDATE_INT) : null;
        $includeInPayrollValue = $_POST['include_in_payroll'] ?? null;
        if (!$target || $first === '' || $last === '' || mb_strlen($first) > 100 || mb_strlen($last) > 100
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 255 || !$role
            || !in_array($includeInPayrollValue, ['0', '1'], true)
            || $this->db->queryOne(
                'SELECT id FROM users WHERE email=? AND id<>? AND tenant_id=?',
                [$email, $id, $this->tenantManager->tenantId()]
            )) {
            $_SESSION['user_message'] = ['type' => 'error', 'text' => 'User details are invalid or the email is already in use.'];
            $this->redirect('/system/users');
        }
        $targetSuper = in_array(strtolower($target['role_name']), ['superadmin','super admin'], true);
        $roleSuper = in_array(strtolower($role['name']), ['superadmin','super admin'], true);
        $studentRole = strtolower($role['name']) === 'student';
        $includeInPayroll = $studentRole ? 0 : (int)$includeInPayrollValue;
        if (!$studentRole) $studentId = null;
        if (($studentRole && (!$studentId || !$this->db->queryOne(
            "SELECT id FROM students WHERE id=? AND tenant_id=? AND (portal_user_id IS NULL OR portal_user_id=?)
             AND status='Active' AND is_active=1 AND deleted_at IS NULL",
            [$studentId,$this->tenantManager->tenantId(),$id]
        )))
        ) {
            $_SESSION['user_message'] = ['type'=>'error','text'=>'Student accounts must be linked to one unassigned student record, and other roles cannot hold a student link.'];
            $this->redirect('/system/users');
        }
        $targetWasStudent = strtolower((string)$target['role_name']) === 'student';
        $studentLinkChanged = (int)($target['linked_student_id'] ?? 0) !== (int)$studentId;
        $resetToTemporary = ($studentRole || $targetWasStudent)
            && ($studentRole !== $targetWasStudent || $studentLinkChanged);
        if ((int)$target['role_id'] !== (int)$roleId && !$this->permissions->can('roles.manage')) {
            http_response_code(403); exit('Only Superadmin can change user role assignments.');
        }
        if (($targetSuper || $roleSuper) && !$this->permissions->can('roles.manage')) {
            http_response_code(403); exit('Only Superadmin can change Superadmin accounts.');
        }
        if ($targetSuper && !$roleSuper && (int)($this->db->queryOne(
            "SELECT COUNT(*) AS total FROM users u JOIN roles r ON r.id=u.role_id AND r.tenant_id=u.tenant_id
             WHERE u.tenant_id=? AND u.is_active=1 AND u.deleted_at IS NULL
               AND r.name IN ('Superadmin','Super Admin')",
            [$this->tenantManager->tenantId()]
        )['total'] ?? 0) <= 1) {
            $_SESSION['user_message'] = ['type'=>'error','text'=>'The last active Superadmin account cannot be downgraded.']; $this->redirect('/system/users');
        }
        $pdo = $this->db->getConnection();
        try {
            $pdo->beginTransaction();
            $temporaryPassword = null;
            if ($resetToTemporary) {
                $temporaryPassword = TemporaryPasswordGenerator::generate();
                $this->db->execute(
                    'UPDATE users SET first_name=?,last_name=?,email=?,role_id=?,password_hash=?,must_change_password=1,include_in_payroll=? WHERE id=? AND tenant_id=?',
                    [$first,$last,$email,$roleId,password_hash($temporaryPassword, PASSWORD_ARGON2ID),$includeInPayroll,$id,$this->tenantManager->tenantId()]
                );
            } else {
                $this->db->execute(
                    'UPDATE users SET first_name=?,last_name=?,email=?,role_id=?,include_in_payroll=? WHERE id=? AND tenant_id=?',
                    [$first,$last,$email,$roleId,$includeInPayroll,$id,$this->tenantManager->tenantId()]
                );
            }
            $this->db->execute(
                'UPDATE students SET portal_user_id=NULL WHERE portal_user_id=? AND tenant_id=?',
                [$id, $this->tenantManager->tenantId()]
            );
            if ($studentRole) {
                $this->db->execute(
                    'UPDATE students SET portal_user_id=? WHERE id=? AND tenant_id=?',
                    [$id, $studentId, $this->tenantManager->tenantId()]
                );
            }
            $this->recordRoleAudit('user.updated', 'Updated user account ' . $email);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Unable to update user account: ' . $exception->getMessage());
            $_SESSION['user_message'] = ['type'=>'error','text'=>'The user changes could not be saved.'];
            $this->redirect('/system/users');
        }
        $_SESSION['user_message'] = [
            'type' => 'success',
            'text' => $temporaryPassword !== null
                ? "User account updated. The one-time temporary password is {$temporaryPassword}; the user must change it at first sign-in."
                : 'User account updated.',
        ];
        $this->redirect('/system/users');
    }

    public function resetStudentPassword(): never
    {
        if (!$this->permissions->can('users.edit')) {
            http_response_code(403);
            exit('Access denied');
        }

        $actor = $this->auth->getCurrentUser();
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || !$actor || (int)$id === (int)$actor['id']) {
            $_SESSION['user_message'] = ['type' => 'error', 'text' => 'Choose another linked student account to reset.'];
            $this->redirect('/system/users');
        }

        $target = $this->db->queryOne(
            "SELECT u.id,r.name AS role_name,s.id AS student_id,s.admission_number
             FROM users u JOIN roles r ON r.id=u.role_id
             JOIN students s ON s.portal_user_id=u.id
             WHERE u.id=? AND u.tenant_id=? AND r.tenant_id=u.tenant_id
               AND s.tenant_id=u.tenant_id AND u.deleted_at IS NULL AND LOWER(r.name)='student'
             LIMIT 1",
            [$id, $this->tenantManager->tenantId()]
        );
        if (!$target) {
            $_SESSION['user_message'] = ['type' => 'error', 'text' => 'That account is not linked to a student record.'];
            $this->redirect('/system/users');
        }

        $pdo = $this->db->getConnection();
        $temporaryPassword = TemporaryPasswordGenerator::generate();
        try {
            $pdo->beginTransaction();
            $updated = $this->db->execute(
                'UPDATE users SET password_hash=?,must_change_password=1,updated_at=NOW()
                 WHERE id=? AND tenant_id=? AND deleted_at IS NULL',
                [password_hash($temporaryPassword, PASSWORD_ARGON2ID), (int)$target['id'], $this->tenantManager->tenantId()]
            );
            if ($updated !== 1) {
                throw new RuntimeException('The student password was not updated.');
            }
            $this->db->execute(
                'INSERT INTO audit_logs (tenant_id,user_id,action,description,metadata,ip_address,user_agent)
                 VALUES (?,?,?,?,?,?,?)',
                [
                    $this->tenantManager->tenantId(),
                    (int)$actor['id'],
                    'user.student_password_reset',
                    'Reset a student portal password to a one-time temporary password.',
                    json_encode(['target_user_id' => (int)$target['id'], 'admission_number' => $target['admission_number']], JSON_THROW_ON_ERROR),
                    $_SERVER['REMOTE_ADDR'] ?? null,
                    substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                ]
            );
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Unable to reset student portal password: ' . $exception->getMessage());
            $_SESSION['user_message'] = ['type' => 'error', 'text' => 'The student password could not be reset.'];
            $this->redirect('/system/users');
        }

        $successText = "Password reset for student {$target['admission_number']}. Their one-time temporary password is {$temporaryPassword}; they must change it at first sign-in.";
        $returnStudentId = filter_var($_POST['return_to_student_id'] ?? null, FILTER_VALIDATE_INT);
        if ($returnStudentId && (int)$returnStudentId === (int)$target['student_id']) {
            $_SESSION['success_message'] = $successText;
            $this->redirect('/students/' . (int)$target['student_id']);
        }
        $_SESSION['user_message'] = ['type' => 'success', 'text' => $successText];
        $this->redirect('/system/users');
    }

    public function changeUserPassword(): never
    {
        if (!$this->permissions->can('users.edit')) {
            http_response_code(403);
            exit('Access denied');
        }

        $actor = $this->auth->getCurrentUser();
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $password = $_POST['password'] ?? null;
        $confirmation = $_POST['password_confirmation'] ?? null;

        if (!$id || !$actor) {
            $_SESSION['user_message'] = ['type' => 'error', 'text' => 'User account not found.'];
            $this->redirect('/system/users');
        }
        if ((int)$id === (int)$actor['id']) {
            $_SESSION['user_message'] = ['type' => 'error', 'text' => 'Use Account Security to change your own password.'];
            $this->redirect('/system/users');
        }
        if (!is_string($password) || !is_string($confirmation)
            || mb_strlen($password) < 8 || mb_strlen($password) > 128
            || !hash_equals($password, $confirmation)) {
            $_SESSION['user_message'] = [
                'type' => 'error',
                'text' => 'Use a matching password between 8 and 128 characters.',
            ];
            $this->redirect('/system/users');
        }

        $pdo = $this->db->getConnection();
        try {
            $pdo->beginTransaction();
            $target = $this->db->queryOne(
                'SELECT u.id,u.email,u.password_hash,r.name AS role_name
                 FROM users u JOIN roles r ON r.id=u.role_id
                 WHERE u.id=? AND u.tenant_id=? AND r.tenant_id=u.tenant_id
                   AND u.deleted_at IS NULL FOR UPDATE',
                [(int)$id, $this->tenantManager->tenantId()]
            );
            if (!$target) {
                throw new DomainException('User account not found.');
            }
            if (in_array(strtolower($target['role_name']), ['superadmin', 'super admin'], true)
                && !$this->permissions->can('roles.manage')) {
                throw new DomainException('Only Superadmin can change a Superadmin password.');
            }
            if (password_verify($password, (string)$target['password_hash'])) {
                throw new DomainException('Choose a password different from the current password.');
            }
            $this->db->execute(
                'UPDATE users SET password_hash=?,must_change_password=1,updated_at=NOW()
                 WHERE id=? AND tenant_id=? AND deleted_at IS NULL',
                [password_hash($password, PASSWORD_ARGON2ID), (int)$target['id'], $this->tenantManager->tenantId()]
            );
            $this->db->execute(
                'INSERT INTO audit_logs (tenant_id,user_id,action,description,metadata,ip_address,user_agent)
                 VALUES (?,?,?,?,?,?,?)',
                [
                    $this->tenantManager->tenantId(),
                    (int)$actor['id'],
                    'user.password_reset',
                    'Reset password for user account ' . $target['email'],
                    json_encode(['target_user_id' => (int)$target['id'], 'method' => 'admin_reset'], JSON_THROW_ON_ERROR),
                    $_SERVER['REMOTE_ADDR'] ?? null,
                    substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                ]
            );
            $pdo->commit();
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (str_starts_with($exception->getMessage(), 'Only Superadmin')) {
                http_response_code(403);
                exit($exception->getMessage());
            }
            $_SESSION['user_message'] = ['type' => 'error', 'text' => $exception->getMessage()];
            $this->redirect('/system/users');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Unable to reset user password: ' . $exception->getMessage());
            $_SESSION['user_message'] = ['type' => 'error', 'text' => 'The password could not be changed. Check the application error log.'];
            $this->redirect('/system/users');
        }

        $_SESSION['user_message'] = ['type' => 'success', 'text' => 'User password changed successfully.'];
        $this->redirect('/system/users');
    }

    public function deactivateUser(): never
    {
        if (!$this->permissions->can('users.delete')) { http_response_code(403); exit('Access denied'); }
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $target = $id ? $this->db->queryOne(
            'SELECT u.id,u.is_active,r.name AS role_name FROM users u
             JOIN roles r ON r.id=u.role_id AND r.tenant_id=u.tenant_id
             WHERE u.id=? AND u.tenant_id=? AND u.deleted_at IS NULL',
            [$id, $this->tenantManager->tenantId()]
        ) : null;
        if (!$target) { $_SESSION['user_message'] = ['type'=>'error','text'=>'User not found.']; $this->redirect('/system/users'); }
        if ((int)$id === (int)($_SESSION['user_id'] ?? 0)) { $_SESSION['user_message'] = ['type'=>'error','text'=>'You cannot deactivate your own account.']; $this->redirect('/system/users'); }
        $super = in_array(strtolower($target['role_name']), ['superadmin','super admin'], true);
        if ($super && !$this->permissions->can('roles.manage')) { http_response_code(403); exit('Only Superadmin can deactivate Superadmin accounts.'); }
        if ($super && (int)($this->db->queryOne(
            "SELECT COUNT(*) AS total FROM users u JOIN roles r ON r.id=u.role_id AND r.tenant_id=u.tenant_id
             WHERE u.tenant_id=? AND u.is_active=1 AND u.deleted_at IS NULL
               AND r.name IN ('Superadmin','Super Admin')",
            [$this->tenantManager->tenantId()]
        )['total'] ?? 0) <= 1) {
            $_SESSION['user_message'] = ['type'=>'error','text'=>'The last active Superadmin account cannot be deactivated.']; $this->redirect('/system/users');
        }
        $this->db->execute(
            'UPDATE users SET is_active=0 WHERE id=? AND tenant_id=?',
            [$id, $this->tenantManager->tenantId()]
        );
        $this->recordRoleAudit('user.deactivated', 'Deactivated user id ' . $id);
        $_SESSION['user_message'] = ['type'=>'success','text'=>'User deactivated. Their records were retained.'];
        $this->redirect('/system/users');
    }

    public function auditLogs(): string
    {
        $user   = $this->auth->getCurrentUser();
        $searchInput = $_GET['search'] ?? '';
        $actionInput = $_GET['action'] ?? '';
        $search = is_string($searchInput) ? trim($searchInput) : '';
        $action = is_string($actionInput) ? strtoupper(trim($actionInput)) : '';
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $limit  = 30; $offset = ($page - 1) * $limit;
        $where  = ['al.tenant_id=?']; $params = [$this->tenantManager->tenantId()];
        if ($search) {
            $where[] = "(al.action LIKE ? OR al.description LIKE ? OR CONCAT_WS(' ', u.first_name, u.last_name) LIKE ? OR u.email LIKE ?)";
            $params = array_merge($params, ["%$search%","%$search%","%$search%","%$search%"]);
        }
        $actionPatterns = [
            'CREATE' => '%CREAT%',
            'UPDATE' => '%UPDAT%',
            'DELETE' => '%DELET%',
            'LOGIN' => '%LOGIN%',
            'LOGOUT' => '%LOGOUT%',
        ];
        if (isset($actionPatterns[$action])) {
            $where[] = 'UPPER(al.action) LIKE ?';
            $params[] = $actionPatterns[$action];
        } else {
            $action = '';
        }
        $w = implode(' AND ', $where);
        $total = (int)($this->db->queryOne(
            "SELECT COUNT(*) c FROM audit_logs al
             LEFT JOIN users u ON u.id=al.user_id AND u.tenant_id=al.tenant_id WHERE $w",
            $params
        )['c'] ?? 0);
        $logs  = $this->db->query(
            "SELECT al.*, CONCAT(u.first_name,' ',u.last_name) AS user_name
             FROM audit_logs al LEFT JOIN users u ON u.id=al.user_id AND u.tenant_id=al.tenant_id
             WHERE $w ORDER BY al.created_at DESC LIMIT $limit OFFSET $offset", $params
        );
        $totalPages = (int)ceil($total / $limit);
        return $this->view('system/audit-logs', compact('user','logs','search','action','page','total','totalPages'));
    }

    public function settings(): string
    {
        $user = $this->auth->getCurrentUser();
        $academicYearInput = $_GET['academic_year'] ?? date('Y');
        $academicYear = is_string($academicYearInput) ? trim($academicYearInput) : date('Y');
        if (!preg_match('/^\d{4}(?:[-\/]\d{4})?$/', $academicYear)) {
            $academicYear = date('Y');
        }
        $termDates = [];
        foreach ($this->db->query(
            'SELECT term,start_date,end_date FROM academic_term_dates
             WHERE tenant_id=? AND academic_year=? ORDER BY term',
            [$this->tenantManager->tenantId(), $academicYear]
        ) as $termDate) {
            $termDates[(int)$termDate['term']] = $termDate;
        }
        $termDatesMessage = $_SESSION['term_dates_message'] ?? null;
        unset($_SESSION['term_dates_message']);
        $schoolInfo = $this->tenantSchoolInformation()->get();
        $schoolInfo += [
            'name' => $_ENV['SCHOOL_NAME'] ?? $_ENV['APP_NAME'] ?? 'EBAS SOFTWARES',
            'code' => '',
            'motto' => '',
            'principal' => '',
            'email' => '',
            'phone' => '',
            'address' => '',
        ];
        $schoolLogoUrl = $this->schoolLogoUrl((string)($_ENV['SCHOOL_LOGO_PATH'] ?? ''));
        $schoolLogoMessage = $_SESSION['school_logo_message'] ?? null;
        $schoolInfoMessage = $_SESSION['school_info_message'] ?? null;
        $mpesaSettingsMessage = $_SESSION['mpesa_settings_message'] ?? null;
        $mpesaSettingsError = $_SESSION['mpesa_settings_error'] ?? null;
        unset($_SESSION['school_logo_message']);
        unset($_SESSION['school_info_message']);
        unset($_SESSION['mpesa_settings_message'], $_SESSION['mpesa_settings_error']);
        $mpesaSettings = $this->mpesaConfiguration->publicSettings();

        return $this->view('system/settings', compact(
            'user',
            'schoolInfo',
            'schoolLogoUrl',
            'schoolLogoMessage',
            'schoolInfoMessage',
            'academicYear',
            'termDates',
            'termDatesMessage',
            'mpesaSettings',
            'mpesaSettingsMessage',
            'mpesaSettingsError'
        ));
    }

    public function saveMpesaSettings(): never
    {
        if (!$this->permissions->can('system.manage_settings')) {
            http_response_code(403);
            exit('Access denied');
        }

        $user = $this->auth->getCurrentUser();
        if (!$user) {
            http_response_code(403);
            exit('Access denied');
        }

        try {
            $this->mpesaConfiguration->save(
                $_POST,
                (int)($user['id'] ?? 0),
                (string)($_SERVER['REMOTE_ADDR'] ?? ''),
                substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255)
            );
            $_SESSION['mpesa_settings_message'] = 'M-Pesa settings saved successfully.';
        } catch (\InvalidArgumentException $exception) {
            $_SESSION['mpesa_settings_error'] = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log('Unable to save school M-Pesa settings: ' . $exception->getMessage());
            $_SESSION['mpesa_settings_error'] = 'M-Pesa settings could not be saved. Check the server configuration and try again.';
        }

        $this->redirect('/system/settings?tab=mpesa');
    }

    public function saveTermDates(): void
    {
        $academicYearInput = $_POST['academic_year'] ?? '';
        $academicYear = is_string($academicYearInput) ? trim($academicYearInput) : '';
        $redirect = '/system/settings?tab=academic&academic_year=' . rawurlencode($academicYear);

        try {
            if (!preg_match('/^(\d{4})(?:[-\/](\d{4}))?$/', $academicYear, $yearParts)) {
                throw new \InvalidArgumentException('Enter an academic year such as 2026 or 2026-2027.');
            }
            $firstYear = (int)$yearParts[1];
            $lastYear = isset($yearParts[2]) && $yearParts[2] !== '' ? (int)$yearParts[2] : $firstYear;
            if ($firstYear < 1000 || $lastYear < $firstYear || $lastYear > $firstYear + 1 || $lastYear > 9999) {
                throw new \InvalidArgumentException('An academic year can cover one calendar year or two consecutive years.');
            }

            $termStarts = $_POST['term_start'] ?? [];
            $termEnds = $_POST['term_end'] ?? [];
            if (!is_array($termStarts) || !is_array($termEnds)) {
                throw new \InvalidArgumentException('Term dates must be submitted as date fields.');
            }

            $minimumDate = sprintf('%04d-01-01', $firstYear);
            $maximumDate = sprintf('%04d-12-31', $lastYear);
            $configuredTerms = [];
            foreach ([1, 2, 3] as $term) {
                $startInput = $termStarts[$term] ?? '';
                $endInput = $termEnds[$term] ?? '';
                if (!is_string($startInput) || !is_string($endInput)) {
                    throw new \InvalidArgumentException("Term {$term} has invalid date values.");
                }

                $startDate = $this->parseTermDate(trim($startInput), $term);
                $endDate = $this->parseTermDate(trim($endInput), $term);
                if ($startDate === null && $endDate === null) {
                    continue;
                }
                if ($startDate === null || $endDate === null) {
                    throw new \InvalidArgumentException("Enter both dates for Term {$term}, or leave both blank.");
                }
                if ($startDate > $endDate) {
                    throw new \InvalidArgumentException("Term {$term} must end on or after its start date.");
                }
                if ($startDate < $minimumDate || $endDate > $maximumDate) {
                    throw new \InvalidArgumentException("Term {$term} dates must fall within academic year {$academicYear}.");
                }

                $configuredTerms[$term] = ['start_date' => $startDate, 'end_date' => $endDate];
            }

            $previousEnd = null;
            foreach ($configuredTerms as $term => $dates) {
                if ($previousEnd !== null && $dates['start_date'] <= $previousEnd) {
                    throw new \InvalidArgumentException('Terms must be in order and their date ranges must not overlap.');
                }
                $previousEnd = $dates['end_date'];
            }

            $pdo = $this->db->getConnection();
            $pdo->beginTransaction();
            try {
                foreach ([1, 2, 3] as $term) {
                    if (!isset($configuredTerms[$term])) {
                        $this->db->execute(
                            'DELETE FROM academic_term_dates WHERE tenant_id=? AND academic_year=? AND term=?',
                            [$this->tenantManager->tenantId(), $academicYear, $term]
                        );
                        continue;
                    }

                    $this->db->execute(
                        'INSERT INTO academic_term_dates (tenant_id,academic_year,term,start_date,end_date)
                         VALUES (?,?,?,?,?)
                         ON DUPLICATE KEY UPDATE start_date=VALUES(start_date),end_date=VALUES(end_date)',
                        [$this->tenantManager->tenantId(), $academicYear, $term, $configuredTerms[$term]['start_date'], $configuredTerms[$term]['end_date']]
                    );
                }
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }

            $_SESSION['term_dates_message'] = [
                'type' => 'success',
                'text' => 'Term dates saved successfully.',
            ];
        } catch (\InvalidArgumentException $exception) {
            $_SESSION['term_dates_message'] = ['type' => 'error', 'text' => $exception->getMessage()];
        } catch (Throwable $exception) {
            error_log('Unable to save academic term dates: ' . $exception->getMessage());
            $_SESSION['term_dates_message'] = [
                'type' => 'error',
                'text' => 'Term dates could not be saved. Please try again.',
            ];
        }

        $this->redirect($redirect);
    }

    private function parseTermDate(string $value, int $term): ?string
    {
        if ($value === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();
        if (
            !$date
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value
        ) {
            throw new \InvalidArgumentException("Enter valid start and end dates for Term {$term}.");
        }

        return $value;
    }

    public function saveSchoolInformation(): void
    {
        $fields = [
            'name' => ['school_name', 150],
            'code' => ['school_code', 50],
            'motto' => ['school_motto', 255],
            'principal' => ['principal_name', 150],
            'email' => ['contact_email', 254],
            'phone' => ['phone_number', 40],
            'address' => ['school_address', 500],
        ];
        $information = [];
        foreach ($fields as $key => [$postField, $maximumLength]) {
            $value = $_POST[$postField] ?? '';
            if (!is_string($value)) {
                $this->redirectWithSchoolInfoMessage('School information contains an invalid field value.');
            }
            $value = trim($value);
            if (mb_strlen($value) > $maximumLength) {
                $this->redirectWithSchoolInfoMessage("The {$postField} field is too long.");
            }
            $information[$key] = $value;
        }

        if ($information['name'] === '') {
            $this->redirectWithSchoolInfoMessage('School name is required.');
        }
        if ($information['email'] !== '' && filter_var($information['email'], FILTER_VALIDATE_EMAIL) === false) {
            $this->redirectWithSchoolInfoMessage('Enter a valid contact email address.');
        }

        try {
            $this->tenantSchoolInformation()->save($information, true);
        } catch (\RuntimeException $exception) {
            error_log('Unable to save school information: ' . $exception->getMessage());
            $this->redirectWithSchoolInfoMessage('School information could not be saved. Check application storage permissions and try again.');
        }

        $_SESSION['school_info_message'] = 'School information saved successfully.';
        $this->redirect('/system/settings?tab=school');
    }

    private function tenantSchoolInformation(): SchoolInformationService
    {
        $slug = $this->tenantManager->slug();
        if ($slug === '') {
            return $this->schoolInformation;
        }
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/i', $slug)) {
            throw new RuntimeException('Unable to access school information because the tenant slug is invalid.');
        }

        return new SchoolInformationService(
            BASE_PATH . '/storage/tenants/' . $slug . '/config/school.json'
        );
    }

    private function redirectWithSchoolInfoMessage(string $message): never
    {
        $_SESSION['school_info_message'] = $message;
        $this->redirect('/system/settings?tab=school');
    }

    public function uploadSchoolLogo(): void
    {
        $file = $_FILES['school_logo'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $error = is_array($file) ? (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
            $message = match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The logo file exceeds the 2 MB upload limit.',
                UPLOAD_ERR_PARTIAL => 'The logo upload was incomplete. Please try again.',
                UPLOAD_ERR_NO_FILE => 'Choose a PNG or JPEG logo to upload.',
                default => 'The logo could not be uploaded. Please try again.',
            };
            $this->redirectWithSchoolLogoMessage($message);
        }

        $temporaryPath = (string)($file['tmp_name'] ?? '');
        if (!is_uploaded_file($temporaryPath) || !is_readable($temporaryPath)) {
            $this->redirectWithSchoolLogoMessage('The uploaded logo could not be read.');
        }

        $fileSize = filesize($temporaryPath);
        if ($fileSize === false || $fileSize < 1 || $fileSize > 2 * 1024 * 1024) {
            $this->redirectWithSchoolLogoMessage('The logo must be a non-empty image no larger than 2 MB.');
        }

        $imageInfo = getimagesize($temporaryPath);
        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
        if ($imageInfo === false
            || !in_array($mimeType, ['image/png', 'image/jpeg'], true)
            || ($imageInfo['mime'] ?? '') !== $mimeType
            || (int)$imageInfo[0] < 1
            || (int)$imageInfo[1] < 1
            || (int)$imageInfo[0] * (int)$imageInfo[1] > 20000000) {
            $this->redirectWithSchoolLogoMessage('Upload a valid PNG or JPEG logo with dimensions up to 20 megapixels.');
        }

        $extension = $mimeType === 'image/png' ? 'png' : 'jpg';
        $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
        $uploadDirectory = PUBLIC_PATH . '/uploads/school';
        if (!is_dir($uploadDirectory)
            && !mkdir($uploadDirectory, 0755, true)
            && !is_dir($uploadDirectory)) {
            $this->redirectWithSchoolLogoMessage('The school logo upload directory could not be created.');
        }

        $destination = $uploadDirectory . '/' . $fileName;
        if (!move_uploaded_file($temporaryPath, $destination)) {
            $this->redirectWithSchoolLogoMessage('The school logo could not be saved.');
        }

        $relativePath = 'public/uploads/school/' . $fileName;
        $environmentPath = BASE_PATH . '/.env';
        $environment = is_file($environmentPath) ? file_get_contents($environmentPath) : false;
        if ($environment === false || !is_writable($environmentPath)) {
            unlink($destination);
            $this->redirectWithSchoolLogoMessage('The application configuration file is unavailable or not writable.');
        }

        $updatedEnvironment = preg_match('/^SCHOOL_LOGO_PATH=.*$/m', $environment)
            ? preg_replace('/^SCHOOL_LOGO_PATH=.*$/m', 'SCHOOL_LOGO_PATH=' . $relativePath, $environment)
            : rtrim($environment, "\r\n") . "\nSCHOOL_LOGO_PATH=" . $relativePath . "\n";
        if (!is_string($updatedEnvironment)
            || file_put_contents($environmentPath, $updatedEnvironment, LOCK_EX) === false) {
            unlink($destination);
            $this->redirectWithSchoolLogoMessage('The school logo setting could not be saved.');
        }

        $previousPath = (string)($_ENV['SCHOOL_LOGO_PATH'] ?? '');
        $_ENV['SCHOOL_LOGO_PATH'] = $relativePath;
        $this->deletePreviousSchoolLogo($previousPath, $destination);

        $_SESSION['school_logo_message'] = 'School logo uploaded successfully.';
        $this->redirect('/system/settings?tab=school');
    }

    private function redirectWithSchoolLogoMessage(string $message): never
    {
        $_SESSION['school_logo_message'] = $message;
        $this->redirect('/system/settings?tab=school');
    }

    private function schoolLogoUrl(string $configuredPath): ?string
    {
        if ($configuredPath === '') {
            return null;
        }

        $publicRoot = realpath(PUBLIC_PATH);
        $relativePath = ltrim($configuredPath, '/\\');
        if (!str_starts_with($relativePath, 'public/')) {
            return null;
        }
        $candidate = realpath(PUBLIC_PATH . DIRECTORY_SEPARATOR . str_replace(
            ['/', '\\'],
            DIRECTORY_SEPARATOR,
            substr($relativePath, strlen('public/'))
        ));
        if ($publicRoot === false || $candidate === false || !is_file($candidate)) {
            return null;
        }

        $prefix = $publicRoot . DIRECTORY_SEPARATOR;
        if (strncasecmp($candidate, $prefix, strlen($prefix)) !== 0) {
            return null;
        }

        $relative = substr($candidate, strlen($prefix));
        return '/' . implode('/', array_map('rawurlencode', explode(DIRECTORY_SEPARATOR, $relative)));
    }

    private function deletePreviousSchoolLogo(string $previousPath, string $newPath): void
    {
        if (!preg_match('#^public/uploads/school/[a-f0-9]{32}\.(?:png|jpg)$#', $previousPath)) {
            return;
        }

        $previousFile = realpath(PUBLIC_PATH . DIRECTORY_SEPARATOR . str_replace(
            '/',
            DIRECTORY_SEPARATOR,
            substr($previousPath, strlen('public/'))
        ));
        $uploadDirectory = realpath(PUBLIC_PATH . '/uploads/school');
        if ($previousFile !== false
            && $uploadDirectory !== false
            && $previousFile !== $newPath
            && strncasecmp(dirname($previousFile), $uploadDirectory, strlen($uploadDirectory)) === 0
            && is_file($previousFile)) {
            unlink($previousFile);
        }
    }

    public function saveEmailSettings(): void
    {
        $envPath = BASE_PATH . '/.env';
        if (!is_file($envPath) || !is_writable($envPath)) {
            $_SESSION['email_settings_error'] = 'The .env file is not writable by the web server.';
            $this->redirect('/system/settings?tab=email');
        }

        $map = [
            'MAIL_ENABLED'      => in_array(trim($_POST['mail_enabled'] ?? ''), ['true','1'], true) ? 'true' : 'false',
            'MAIL_HOST'         => trim($_POST['mail_host']         ?? ''),
            'MAIL_PORT'         => trim($_POST['mail_port']         ?? '587'),
            'MAIL_USERNAME'     => trim($_POST['mail_username']     ?? ''),
            'MAIL_ENCRYPTION'   => trim($_POST['mail_encryption']   ?? 'tls'),
            'MAIL_FROM_ADDRESS' => trim($_POST['mail_from_address'] ?? ''),
            'MAIL_FROM_NAME'    => trim($_POST['mail_from_name']    ?? 'EBAS SOFTWARES'),
        ];

        // Keep existing password if field left blank
        $newPassword = trim($_POST['mail_password'] ?? '');
        if ($newPassword !== '') {
            $map['MAIL_PASSWORD'] = $newPassword;
        }

        if (!in_array($map['MAIL_ENCRYPTION'], ['tls', 'ssl', 'none', ''], true)) {
            $_SESSION['email_settings_error'] = 'Encryption must be tls, ssl, or none.';
            $this->redirect('/system/settings?tab=email');
        }
        if (!ctype_digit($map['MAIL_PORT']) || (int)$map['MAIL_PORT'] < 1 || (int)$map['MAIL_PORT'] > 65535) {
            $_SESSION['email_settings_error'] = 'Enter a valid SMTP port number (1–65535).';
            $this->redirect('/system/settings?tab=email');
        }
        if ($map['MAIL_FROM_ADDRESS'] !== '' && !filter_var($map['MAIL_FROM_ADDRESS'], FILTER_VALIDATE_EMAIL)) {
            $_SESSION['email_settings_error'] = 'Enter a valid From email address.';
            $this->redirect('/system/settings?tab=email');
        }
        foreach ($map as $val) {
            if (str_contains((string)$val, "\n")) {
                $_SESSION['email_settings_error'] = 'Email settings contain invalid characters.';
                $this->redirect('/system/settings?tab=email');
            }
        }

        $env = file_get_contents($envPath);
        if ($env === false) {
            $_SESSION['email_settings_error'] = 'Could not read the application settings file.';
            $this->redirect('/system/settings?tab=email');
        }

        foreach ($map as $key => $val) {
            $encoded = '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $val) . '"';
            if (preg_match("/^{$key}=.*$/m", $env)) {
                $env = preg_replace_callback("/^{$key}=.*$/m", static fn(): string => "{$key}={$encoded}", $env);
            } else {
                $env .= "\n{$key}={$encoded}";
            }
            $_ENV[$key] = $val;
        }

        if (file_put_contents($envPath, $env, LOCK_EX) === false) {
            $_SESSION['email_settings_error'] = 'Could not save email settings.';
            $this->redirect('/system/settings?tab=email');
        }

        if (($_POST['email_action'] ?? '') === 'test') {
            $testTo = trim($_POST['test_recipient'] ?? '');
            $result = $this->email->testConnection($testTo);
            $_SESSION['email_test_result'] = $result;
            $this->redirect('/system/settings?tab=email');
        }

        $_SESSION['email_settings_saved'] = true;
        $this->redirect('/system/settings?tab=email');
    }

    public function saveSmsSettings(): void
    {
        $envPath = BASE_PATH . '/.env';
        $map = [
            'SMS_API_KEY'   => trim($_POST['sms_api_key']   ?? ''),
            'SMS_PARTNER_ID' => trim($_POST['sms_partner_id'] ?? ''),
            'SMS_SENDER_ID' => trim($_POST['sms_sender_id'] ?? 'SCHOOL'),
            'SMS_API_URL'   => trim($_POST['sms_api_url'] ?? 'https://quicksms.advantasms.com/api/services/sendsms/'),
        ];
        foreach ($map as $key => $value) {
            if ($value === '' && !empty($_ENV[$key])) {
                $map[$key] = (string)$_ENV[$key];
            }
        }
        if (!preg_match('/^https:\/\/quicksms\.advantasms\.com\/api\/services\/sendsms\/?$/i', $map['SMS_API_URL'])) {
            $_SESSION['sms_settings_error'] = 'Use the official HTTPS AdvantaSMS sendsms endpoint.';
            $this->redirect('/system/settings?tab=sms');
        }
        if (str_contains($map['SMS_API_KEY'], "\n") || str_contains($map['SMS_PARTNER_ID'], "\n")
            || str_contains($map['SMS_SENDER_ID'], "\n") || strlen($map['SMS_SENDER_ID']) > 11) {
            $_SESSION['sms_settings_error'] = 'Check the SMS credentials and sender ID (maximum 11 characters).';
            $this->redirect('/system/settings?tab=sms');
        }
        if (!is_file($envPath) || !is_writable($envPath)) {
            $_SESSION['sms_settings_error'] = 'The .env settings file is not writable by the web server.';
            $this->redirect('/system/settings?tab=sms');
        }
        $env = file_get_contents($envPath);
        if ($env === false) {
            $_SESSION['sms_settings_error'] = 'Could not read the application settings file.';
            $this->redirect('/system/settings?tab=sms');
        }
        foreach ($map as $key => $val) {
            $encoded = '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $val) . '"';
            if (preg_match("/^{$key}=.*$/m", $env)) {
                $env = preg_replace_callback("/^{$key}=.*$/m", static fn(): string => "{$key}={$encoded}", $env);
            } else {
                $env .= "\n{$key}={$encoded}";
            }
            $_ENV[$key] = $val;
        }
        if (file_put_contents($envPath, $env, LOCK_EX) === false) {
            $_SESSION['sms_settings_error'] = 'Could not save SMS settings.';
            $this->redirect('/system/settings?tab=sms');
        }
        if (($_POST['sms_action'] ?? '') === 'test') {
            $result = $this->sms->checkBalance();
            $_SESSION['sms_test_result'] = $result;
            $this->redirect('/system/settings?tab=sms');
        }
        $_SESSION['sms_settings_saved'] = true;
        $this->redirect('/system/settings?tab=sms');
    }

    public function searchUsers(): void
    {
        $currentUser = $this->auth->getCurrentUser();
        $query = trim($_GET['q'] ?? '');
        if (!$query || strlen($query) < 2) {
            $this->json(['users' => []]);
            return;
        }
        if (!$currentUser) $this->json(['users'=>[]], 401);
        $users = $this->messages->searchMessageContacts((int)$currentUser['id'], $query);
        $this->json(['users' => $users]);
    }
}
