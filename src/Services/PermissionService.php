<?php

declare(strict_types=1);

namespace E2060\Services;

use E2060\Repositories\PermissionRepository;
use E2060\Core\Session;
use E2060\Core\CacheStore;

/**
 * Permission Service
 *
 * Handles role-based access control and permission checking.
 * Permissions are cached for 10 minutes per role
 * to avoid repeated DB queries on every request.
 */
class PermissionService
{
    private PermissionRepository $permissionRepository;
    private Session $session;
    private CacheStore $cache;
    /** @var array<int,string[]> In-memory cache for the current request */
    private array $permissionCache = [];

    public function __construct(
        PermissionRepository $permissionRepository,
        Session $session,
        CacheStore $cache
    ) {
        $this->permissionRepository = $permissionRepository;
        $this->session              = $session;
        $this->cache                = $cache;
    }

    /**
     * Check if current user has a specific permission
     */
    public function can(string $permission): bool
    {
        $roleId = $this->session->get('role_id');
        
        if (!$roleId) {
            return false;
        }

        $roleName = strtolower(trim((string)$this->permissionRepository->getRoleName((int)$roleId)));
        if (in_array($roleName, ['superadmin', 'super admin'], true)) {
            return true;
        }
        if ($permission === 'finance.fees.manage' && $roleName !== 'admin') {
            return $this->can('finance.manage');
        }
        if ($roleName === 'teacher' && in_array($permission, [
            'students.view','students.create','students.edit','students.delete','students.manage',
            'students.class_view','students.class_create','students.class_edit','students.class_delete',
            'finance.class_view',
        ], true)) {
            return $this->permissionRepository->isClassTeacher((int)$this->session->get('user_id'));
        }
        if ($roleName === 'librarian' && $permission === 'library.books.view') return $this->can('library.view');
        if ($roleName === 'librarian' && $permission === 'library.books.manage') return $this->can('library.manage');
        if ($permission === 'finance.class_view') {
            return $roleName === 'teacher' && $this->permissionRepository->isClassTeacher((int)$this->session->get('user_id'));
        }
        // Deputy Headteacher can manage fee structures only; other finance surfaces
        // and payroll stay restricted even if stale role permissions exist.
        if ($roleName === 'admin' && str_starts_with($permission, 'finance.') && $permission !== 'finance.fees.manage') {
            return false;
        }
        if ($roleName === 'admin' && $permission === 'hr.payroll') {
            return false;
        }
        if ($roleName === 'teacher' && str_starts_with($permission, 'finance.')) {
            return $permission === 'finance.class_view'
                && $this->permissionRepository->isClassTeacher((int)$this->session->get('user_id'));
        }
        if ($roleName === 'teacher' && in_array($permission, ['library.view','library.manage'], true)) {
            return false;
        }

        // Check in-memory cache first (same request)
        if (isset($this->permissionCache[$roleId])) {
            return in_array($permission, $this->permissionCache[$roleId]);
        }

        // Check file cache (across requests, TTL 10 minutes)
        $cacheKey = "permissions_role_{$roleId}";
        $cached   = $this->cache->get($cacheKey);
        if (is_array($cached)) {
            $this->permissionCache[$roleId] = $cached;
            return in_array($permission, $cached);
        }

        // Load from DB and cache
        $permissions = $this->permissionRepository->getPermissionsForRole($roleId);
        $keys        = array_column($permissions, 'permission_key');
        $this->permissionCache[$roleId] = $keys;
        $this->cache->set($cacheKey, $keys, 600); // 10 minutes

        return in_array($permission, $keys);
    }

    /**
     * Check if current user has any of the given permissions
     */
    public function canAny(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->can($permission)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check if current user has all of the given permissions
     */
    public function canAll(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (!$this->can($permission)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Get all permissions for current user's role
     */
    public function getUserPermissions(): array
    {
        $roleId = $this->session->get('role_id');
        
        if (!$roleId) {
            return [];
        }

        $roleName = strtolower(trim((string)$this->permissionRepository->getRoleName((int)$roleId)));
        if (in_array($roleName, ['superadmin', 'super admin'], true)) {
            return array_column($this->permissionRepository->getAllPermissions(), 'permission_key');
        }

        if (isset($this->permissionCache[$roleId])) {
            return $this->permissionCache[$roleId];
        }

        $cacheKey = "permissions_role_{$roleId}";
        $cached   = $this->cache->get($cacheKey);
        if (is_array($cached)) {
            $this->permissionCache[$roleId] = $cached;
            return $cached;
        }

        $permissions = $this->permissionRepository->getPermissionsForRole($roleId);
        $keys        = array_column($permissions, 'permission_key');
        $this->permissionCache[$roleId] = $keys;
        $this->cache->set($cacheKey, $keys, 600);

        return $keys;
    }

    /**
     * Clear permission cache (in-memory and file cache)
     */
    public function clearCache(): void
    {
        $this->permissionCache = [];
        $this->cache->flush();
    }
}
