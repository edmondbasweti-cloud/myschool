<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Core\Database;
use E2060\Core\TenantManager;
use E2060\Services\AuthService;
use E2060\Services\PermissionService;

final class GovernanceController extends Controller
{
    public function __construct(
        private Database $db,
        private TenantManager $tenantManager,
        private AuthService $auth,
        private PermissionService $permissions
    ) {
    }

    public function index(): string
    {
        $user = $this->requireSuperAdmin();
        $committee = $this->committee($_GET['group'] ?? 'bom');
        $members = $this->db->query(
            'SELECT * FROM school_governance_members
             WHERE tenant_id=? AND committee=? AND deleted_at IS NULL
             ORDER BY is_active DESC,position_title,full_name',
            [$this->tenantManager->tenantId(), $committee]
        );
        $editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT);
        $editing = $editId ? $this->db->queryOne(
            'SELECT * FROM school_governance_members
             WHERE id=? AND tenant_id=? AND committee=? AND deleted_at IS NULL',
            [(int)$editId, $this->tenantManager->tenantId(), $committee]
        ) : null;
        $notice = $_SESSION['governance_notice'] ?? null;
        $error = $_SESSION['governance_error'] ?? null;
        unset($_SESSION['governance_notice'], $_SESSION['governance_error']);
        return $this->view('governance/index', compact('user', 'committee', 'members', 'editing', 'notice', 'error'));
    }

    public function save(): void
    {
        $user = $this->requireSuperAdmin();
        $committee = $this->committee($_POST['committee'] ?? '');
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $name = trim((string)($_POST['full_name'] ?? ''));
        $position = trim((string)($_POST['position_title'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));
        $active = (int)($_POST['is_active'] ?? 1) === 1 ? 1 : 0;
        $return = '/governance?group=' . strtolower($committee);

        if ($name === '' || strlen($name) > 160 || $position === '' || strlen($position) > 120
            || $phone === '' || strlen($phone) > 40 || strlen($email) > 190
            || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))
            || strlen($address) > 255 || strlen($notes) > 10000) {
            $this->flashRedirect($return, 'Check the required details, contact information, and membership dates.', true);
        }

        $values = [$committee, $name, $position, $phone, $email ?: null, $address ?: null, $notes ?: null, $active];
        if ($id > 0) {
            $existing = $this->db->queryOne(
                'SELECT id FROM school_governance_members
                 WHERE id=? AND tenant_id=? AND committee=? AND deleted_at IS NULL',
                [$id, $this->tenantManager->tenantId(), $committee]
            );
            if (!$existing) $this->flashRedirect($return, 'The member could not be found in this committee.', true);
            $this->db->execute(
                'UPDATE school_governance_members
                 SET committee=?,full_name=?,position_title=?,phone=?,email=?,address=?,notes=?,is_active=?
                 WHERE id=? AND tenant_id=?',
                [...$values, $id, $this->tenantManager->tenantId()]
            );
            $message = 'Committee member details updated.';
        } else {
            $this->db->execute(
                'INSERT INTO school_governance_members
                    (tenant_id,committee,full_name,position_title,phone,email,address,notes,is_active,created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?)',
                [$this->tenantManager->tenantId(), ...$values, (int)$user['id']]
            );
            $message = 'Committee member added.';
        }
        $this->flashRedirect($return, $message);
    }

    public function delete(): void
    {
        $this->requireSuperAdmin();
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $committee = $this->committee($_POST['committee'] ?? 'bom');
        if ($id < 1) $this->flashRedirect('/governance?group=' . strtolower($committee), 'Select a valid committee member to remove.', true);
        $this->db->execute(
            'UPDATE school_governance_members SET deleted_at=NOW()
             WHERE id=? AND tenant_id=? AND committee=? AND deleted_at IS NULL',
            [$id, $this->tenantManager->tenantId(), $committee]
        );
        $this->flashRedirect('/governance?group=' . strtolower($committee), 'Committee member removed from the register.');
    }

    public function print(): string
    {
        $this->requireSuperAdmin();
        $committee = $this->committee($_GET['group'] ?? 'bom');
        $members = $this->db->query(
            'SELECT * FROM school_governance_members
             WHERE tenant_id=? AND committee=? AND deleted_at IS NULL
             ORDER BY is_active DESC,position_title,full_name',
            [$this->tenantManager->tenantId(), $committee]
        );
        return $this->view('governance/print', compact('committee', 'members'));
    }

    private function requireSuperAdmin(): array
    {
        $user = $this->auth->getCurrentUser();
        $role = strtolower(trim((string)($user['role_name'] ?? '')));
        if (!$user || !in_array($role, ['superadmin', 'super admin'], true)
            || !$this->permissions->canAny(['system.manage_settings', 'system.view_settings'])) {
            http_response_code(403);
            echo \E2060\Core\ErrorPage::respond(403);
            exit;
        }
        return $user;
    }

    private function committee(mixed $value): string
    {
        return strtolower(trim((string)$value)) === 'pta' ? 'PTA' : 'BOM';
    }

    private function flashRedirect(string $path, string $message, bool $error = false): never
    {
        $_SESSION[$error ? 'governance_error' : 'governance_notice'] = $message;
        $this->redirect($path);
    }
}
