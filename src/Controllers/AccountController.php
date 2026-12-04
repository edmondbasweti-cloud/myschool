<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Core\Database;
use E2060\Core\TenantManager;
use E2060\Services\AuthService;
use E2060\Services\SchoolInformationService;
use Throwable;

class AccountController extends Controller
{
    public function __construct(
        private AuthService $auth,
        private Database $db,
        private TenantManager $tenantManager
    )
    {
    }

    public function security(): string
    {
        $user = $this->auth->getCurrentUser();
        if (!$user) {
            http_response_code(401);
            return 'Please sign in to manage your account.';
        }

        $message = $_SESSION['account_message'] ?? null;
        unset($_SESSION['account_message']);

        $role = strtolower((string)($user['role_name'] ?? ''));
        $teacher = $role === 'teacher'
            ? $this->db->queryOne('SELECT id, photo_path FROM teachers WHERE user_id=? AND deleted_at IS NULL', [(int)$user['id']])
            : null;
        $student = $role === 'student'
            ? $this->db->queryOne('SELECT photo_path FROM students WHERE portal_user_id=? AND status=\'Active\' AND is_active=1 AND deleted_at IS NULL', [(int)$user['id']])
            : null;

        // Resolve current profile photo for any role
        $profilePhoto = null;
        if ($teacher && !empty($teacher['photo_path'])) {
            $profilePhoto = app_path($teacher['photo_path']);
        } elseif ($student && !empty($student['photo_path'])) {
            $profilePhoto = app_path($student['photo_path']);
        } else {
            $userRow = $this->db->queryOne('SELECT photo_path FROM users WHERE id=?', [(int)$user['id']]);
            if (!empty($userRow['photo_path'])) {
                $profilePhoto = app_path($userRow['photo_path']);
            }
        }

        return $this->view('account/security', [
            'user'         => $user,
            'teacher'      => $teacher,
            'profilePhoto' => $profilePhoto,
            'title'        => 'Account security',
            'message'      => $message,
        ]);
    }

    public function updatePhoto(): never
    {
        $user = $this->auth->getCurrentUser();
        if (!$user) {
            http_response_code(401);
            exit('Please sign in.');
        }

        $role = strtolower((string)($user['role_name'] ?? ''));

        try {
            $photoPath = $this->uploadPhoto($_FILES['photo'] ?? null);
            if ($photoPath === null) throw new \RuntimeException('Choose a JPG, PNG, or WebP photo to upload.');

            $pdo = $this->db->getConnection();
            $pdo->beginTransaction();

            if ($role === 'teacher') {
                $teacher = $this->db->queryOne(
                    'SELECT id FROM teachers WHERE user_id=? AND tenant_id=? AND deleted_at IS NULL',
                    [(int)$user['id'], $this->tenantManager->tenantId()]
                );
                if (!$teacher) throw new \RuntimeException('Your teacher profile is not linked. Ask an administrator to connect it first.');
                $this->db->execute('UPDATE teachers SET photo_path=? WHERE id=?', [$photoPath, (int)$teacher['id']]);
            } else {
                // Store photo on the users table for all other roles
                $this->db->execute(
                    'UPDATE users SET photo_path=?, updated_at=NOW() WHERE id=? AND tenant_id=?',
                    [$photoPath, (int)$user['id'], $this->tenantManager->tenantId()]
                );
            }

            $this->db->execute(
                'INSERT INTO audit_logs (tenant_id, user_id, action, description, metadata, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$this->tenantManager->tenantId(), (int)$user['id'], 'account.photo_updated', 'User updated their profile photo.',
                 json_encode(['role' => $role]), $_SERVER['REMOTE_ADDR'] ?? null,
                 substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255)]
            );
            $pdo->commit();
            $_SESSION['account_message'] = ['type' => 'success', 'text' => 'Your profile photo has been updated.'];
        } catch (\Throwable $exception) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            error_log('Photo update failed: ' . $exception->getMessage());
            $_SESSION['account_message'] = ['type' => 'error', 'text' => $exception instanceof \RuntimeException ? $exception->getMessage() : 'Your photo could not be updated. Please try again.'];
        }
        $this->redirect('/account/security');
    }

    public function userPhoto(): never
    {
        $fileName = (string)$this->input('filename', '');
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $fileName)) {
            http_response_code(404); exit;
        }
        $user = $this->auth->getCurrentUser();
        if (!$user) {
            http_response_code(401);
            exit;
        }
        $photoUrl = '/storage/uploads/users/' . $fileName;
        $referenced = $this->db->queryOne(
            'SELECT 1 FROM users WHERE id=? AND photo_path=? AND is_active=1 AND deleted_at IS NULL LIMIT 1',
            [(int)$user['id'], $photoUrl]
        );
        $filePath = dirname(__DIR__, 2) . '/storage/private/uploads/users/' . $fileName;
        if (!$referenced || !is_file($filePath)) {
            http_response_code(404); exit;
        }
        $mime = match (pathinfo($fileName, PATHINFO_EXTENSION)) {
            'jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', default => null,
        };
        if ($mime === null) { http_response_code(404); exit; }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string)filesize($filePath));
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        readfile($filePath);
        exit;
    }

    public function teacherPhoto(): never
    {
        $fileName = (string)$this->input('filename', '');
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $fileName)) {
            http_response_code(404);
            exit;
        }
        $photoUrl = '/storage/uploads/teachers/' . $fileName;
        $referenced = $this->db->queryOne('SELECT id FROM teachers WHERE photo_path=? LIMIT 1', [$photoUrl]);
        $privatePath = dirname(__DIR__, 2) . '/storage/private/uploads/teachers/' . $fileName;
        $legacyPaths = [
            dirname(__DIR__, 2) . '/public/storage/uploads/teachers/' . $fileName,
            PUBLIC_PATH . '/storage/uploads/teachers/' . $fileName,
        ];
        $filePath = $privatePath;
        if (!is_file($filePath)) {
            foreach ($legacyPaths as $legacyPath) {
                if (is_file($legacyPath)) {
                    $filePath = $legacyPath;
                    break;
                }
            }
        }
        if (!$referenced || !is_file($filePath)) {
            http_response_code(404);
            exit;
        }
        $mime = match (pathinfo($fileName, PATHINFO_EXTENSION)) {
            'jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', default => null,
        };
        if ($mime === null) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string)filesize($filePath));
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        readfile($filePath);
        exit;
    }

    public function changePassword(): never
    {
        $user = $this->auth->getCurrentUser();
        if (!$user) {
            http_response_code(401);
            exit('Please sign in to manage your account.');
        }

        $wasRequiredPasswordChange = !empty($_SESSION['must_change_password'])
            || !empty($user['must_change_password']);
        $current = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $confirmation = (string)($_POST['new_password_confirmation'] ?? '');
        $tenantId = $this->tenantManager->tenantId();
        $message = null;

        $stored = $this->db->queryOne(
            'SELECT password_hash FROM users WHERE id=? AND tenant_id=? AND deleted_at IS NULL AND is_active=1',
            [(int)$user['id'], $tenantId]
        );
        if (!$stored || !password_verify($current, (string)$stored['password_hash'])) {
            $message = ['type' => 'error', 'text' => 'Your current password is incorrect.'];
        } elseif (mb_strlen($new) < 8 || mb_strlen($new) > 128) {
            $message = ['type' => 'error', 'text' => 'Use a new password between 8 and 128 characters.'];
        } elseif ($new !== $confirmation) {
            $message = ['type' => 'error', 'text' => 'The new password confirmation does not match.'];
        } elseif (hash_equals($current, $new)) {
            $message = ['type' => 'error', 'text' => 'Choose a password different from your current password.'];
        }

        if ($message !== null) {
            $_SESSION['account_message'] = $message;
            $this->redirect('/account/security');
        }

        $passwordChanged = false;
        $pdo = $this->db->getConnection();
        try {
            $pdo->beginTransaction();
            $updatedUsers = $this->db->execute(
                'UPDATE users SET password_hash=?, must_change_password=0, updated_at=NOW() WHERE id=? AND tenant_id=? AND deleted_at IS NULL AND is_active=1',
                [password_hash($new, PASSWORD_ARGON2ID), (int)$user['id'], $tenantId]
            );
            if ($updatedUsers !== 1) {
                throw new \RuntimeException('The password update did not affect the active account.');
            }
            $this->db->execute(
                'INSERT INTO audit_logs (tenant_id, user_id, action, description, metadata, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$tenantId, (int)$user['id'], 'account.password_changed', 'User changed their own password.', json_encode(['method' => 'self_service']), $_SERVER['REMOTE_ADDR'] ?? null, substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255)]
            );
            $pdo->commit();
            $this->auth->completeRequiredPasswordChange();
            $_SESSION['account_message'] = ['type' => 'success', 'text' => 'Your password has been changed.'];
            $passwordChanged = true;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Self-service password update failed: ' . $exception->getMessage());
            $_SESSION['account_message'] = ['type' => 'error', 'text' => 'Your password could not be changed. Please try again.'];
        }

        if ($passwordChanged
            && $this->tenantManager->hasTenant()
            && $this->isSchoolAdministrator($user)
            && !$wasRequiredPasswordChange
            && $this->needsSchoolSetup($user)) {
            unset($_SESSION['account_message']);
            $_SESSION['school_info_message'] = 'Your password was changed successfully. Complete the school details to finish setup.';
            $this->redirect('/system/settings?tab=school');
        }

        if ($passwordChanged && $wasRequiredPasswordChange) {
            $this->redirect('/dashboard');
        }

        $this->redirect('/account/security');
    }

    private function needsSchoolSetup(array $user): bool
    {
        if (!$this->tenantManager->hasTenant() || !$this->isSchoolAdministrator($user)) {
            return false;
        }

        $slug = $this->tenantManager->slug();
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/i', $slug)) {
            throw new \RuntimeException('Unable to check school setup because the tenant slug is invalid.');
        }

        $path = BASE_PATH . '/storage/tenants/' . $slug . '/config/school.json';
        return !(new SchoolInformationService($path))->isSetupComplete();
    }

    private function isSchoolAdministrator(array $user): bool
    {
        $role = strtolower(trim((string)($user['role_name'] ?? '')));
        return in_array($role, ['admin', 'superadmin', 'super admin'], true);
    }

    private function uploadPhoto(?array $file): ?string
    {
        if (!$file || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        if ((int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('The photo upload did not complete. Please try again.');
        }
        if ((int)($file['size'] ?? 0) > 3 * 1024 * 1024) {
            throw new \RuntimeException('Profile photos must be 3 MB or smaller.');
        }
        $temporaryPath = (string)($file['tmp_name'] ?? '');
        $imageInfo = $temporaryPath !== '' ? @getimagesize($temporaryPath) : false;
        $extension = match (is_array($imageInfo) ? (string)($imageInfo['mime'] ?? '') : '') {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => null,
        };
        if ($extension === null) throw new \RuntimeException('Choose a valid JPG, PNG, or WebP image.');

        $uploadDirectory = dirname(__DIR__, 2) . '/storage/private/uploads/users';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
            throw new \RuntimeException('The profile photo folder is unavailable.');
        }
        $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file($temporaryPath, $uploadDirectory . '/' . $fileName)) {
            throw new \RuntimeException('Unable to save the profile photo.');
        }
        return '/storage/uploads/users/' . $fileName;
    }
}
