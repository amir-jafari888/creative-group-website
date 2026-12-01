<?php
declare(strict_types=1);

final class RoleManagementService
{
    private RoleRepository $roles;
    private AuthorizationService $authorization;

    public function __construct(private readonly PDO $pdo)
    {
        $this->roles = new RoleRepository($pdo);
        $this->authorization = new AuthorizationService($pdo);
    }

    public function listRoles(int $actorUserId): array
    {
        $this->authorize($actorUserId);
        return $this->roles->allRoles();
    }

    public function listPermissions(int $actorUserId): array
    {
        $this->authorize($actorUserId);
        return $this->roles->allPermissions();
    }

    public function permissionsForRole(int $actorUserId, int $roleId): array
    {
        $this->authorize($actorUserId);
        if ($this->roles->findRoleById($roleId) === null) {
            throw new InvalidArgumentException('Role was not found.');
        }
        return $this->roles->permissionIdsForRole($roleId);
    }

    public function rolesForUser(int $actorUserId, int $targetUserId): array
    {
        $this->authorize($actorUserId);
        if ($targetUserId < 1) throw new InvalidArgumentException('User identifier is invalid.');
        return $this->roles->rolesForUser($targetUserId);
    }

    public function createRole(int $actorUserId, string $name, string $displayName, ?string $description = null): int
    {
        $this->authorize($actorUserId);
        $name = trim($name);
        $displayName = trim($displayName);
        $description = $description === null ? null : trim($description);
        if (!preg_match('/^[a-z][a-z0-9_]{1,49}$/D', $name)
            || $displayName === '' || self::length($displayName) > 150
            || ($description !== null && self::length($description) > 255)) {
            throw new InvalidArgumentException('Role data is invalid.');
        }

        try {
            $id = $this->roles->createRole($name, $displayName, $description);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                throw new InvalidArgumentException('A role with this name already exists.');
            }
            throw $exception;
        }
        ActivityLogService::record($actorUserId, 'rbac.role_created', 'Role created', [], 'role', $id);
        return $id;
    }

    public function createPermission(int $actorUserId, string $name, string $displayName, ?string $description = null): int
    {
        $this->authorize($actorUserId);
        $name = trim($name);
        $displayName = trim($displayName);
        $description = $description === null ? null : trim($description);
        if (!PermissionPolicy::isValidName($name)
            || $displayName === '' || self::length($displayName) > 150
            || ($description !== null && self::length($description) > 255)) {
            throw new InvalidArgumentException('Permission data is invalid.');
        }

        try {
            $id = $this->roles->createPermission($name, $displayName, $description);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                throw new InvalidArgumentException('A permission with this name already exists.');
            }
            throw $exception;
        }
        ActivityLogService::record($actorUserId, 'rbac.permission_created', 'Permission created', [], 'permission', $id);
        return $id;
    }

    public function assignRoleToUser(int $actorUserId, int $targetUserId, int $roleId): void
    {
        $this->authorize($actorUserId);
        if ($targetUserId < 1 || $this->roles->findRoleById($roleId) === null) {
            throw new InvalidArgumentException('User or role was not found.');
        }
        $role = $this->roles->findRoleById($roleId);
        $user = (new UserRepository($this->pdo))->findById($targetUserId);
        if ($user === null || $role === null) throw new InvalidArgumentException('User or role was not found.');
        $rolePermissions = $this->roles->permissionNamesForIds($this->roles->permissionIdsForRole($roleId));
        if (($role['name'] === 'super_admin' || in_array('roles.manage', $rolePermissions, true)) && !$this->isSuperAdmin($actorUserId)) {
            throw new AuthorizationException('Only a super administrator can grant a role with role-management privileges.');
        }

        $this->roles->assignRole($targetUserId, $roleId);
        ActivityLogService::record($actorUserId, 'rbac.role_assigned', 'Role assigned to user', [], 'user', $targetUserId);
    }

    public function revokeRoleFromUser(int $actorUserId, int $targetUserId, int $roleId): void
    {
        $this->authorize($actorUserId);
        $role = $this->roles->findRoleById($roleId);
        if ($targetUserId < 1 || $role === null) {
            throw new InvalidArgumentException('User or role was not found.');
        }

        if ((new UserRepository($this->pdo))->findById($targetUserId) === null) {
            throw new InvalidArgumentException('User or role was not found.');
        }
        $rolePermissions = $this->roles->permissionNamesForIds($this->roles->permissionIdsForRole($roleId));
        if (($role['name'] === 'super_admin' || in_array('roles.manage', $rolePermissions, true)) && !$this->isSuperAdmin($actorUserId)) {
            throw new AuthorizationException('Only a super administrator can revoke a role with role-management privileges.');
        }

        $this->transaction(function (PDO $pdo) use ($actorUserId, $targetUserId, $roleId, $role): void {
            $repository = new RoleRepository($pdo);
            $lockedRole = $repository->lockRole($roleId);
            if ($lockedRole === null) throw new InvalidArgumentException('Role was not found.');
            if ($role['name'] === 'super_admin' && $repository->userHasRole($targetUserId, $roleId)
                && $repository->countActiveUsersWithRole($roleId) <= 1) {
                throw new InvalidArgumentException('The last super administrator role assignment cannot be revoked.');
            }

            $repository->revokeRole($targetUserId, $roleId);
            if (!$this->authorization->hasPermission($actorUserId, 'roles.manage')) {
                throw new AuthorizationException('You cannot remove your own final role-management access.');
            }
        });

        ActivityLogService::record($actorUserId, 'rbac.role_revoked', 'Role revoked from user', [], 'user', $targetUserId);
    }

    public function syncRolePermissions(int $actorUserId, int $roleId, array $permissionIds): void
    {
        $this->authorize($actorUserId);
        if ($roleId < 1 || $this->roles->findRoleById($roleId) === null) {
            throw new InvalidArgumentException('Role was not found.');
        }

        $ids = [];
        foreach ($permissionIds as $id) {
            if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
                throw new InvalidArgumentException('Permission identifiers are invalid.');
            }
            $value = (int) $id;
            if ($value < 1) throw new InvalidArgumentException('Permission identifiers are invalid.');
            $ids[$value] = $value;
        }
        $ids = array_values($ids);
        $names = $this->roles->permissionNamesForIds($ids);
        if (count($names) !== count($ids)) {
            throw new InvalidArgumentException('One or more permissions were not found.');
        }

        $role = $this->roles->findRoleById($roleId);
        if ($role['name'] === 'super_admin' && !in_array('roles.manage', $names, true)) {
            throw new InvalidArgumentException('The super administrator role must retain roles.manage.');
        }

        DatabaseManager::transaction(function (PDO $pdo) use ($actorUserId, $roleId, $ids, $names): void {
            $repository = new RoleRepository($pdo);
            $lockedRole = $repository->lockRole($roleId);
            if ($lockedRole === null) throw new InvalidArgumentException('Role was not found.');
            $currentNames = $repository->permissionNamesForIds($repository->permissionIdsForRole($roleId));
            $touchesProtectedAccess = $lockedRole['name'] === 'super_admin'
                || in_array('roles.manage', $currentNames, true)
                || in_array('roles.manage', $names, true);
            if ($touchesProtectedAccess && !$this->isSuperAdmin($actorUserId)) {
                throw new AuthorizationException('Only a super administrator can change super-admin or role-management permissions.');
            }
            if ($lockedRole['name'] === 'super_admin' && !in_array('roles.manage', $names, true)) {
                throw new InvalidArgumentException('The super administrator role must retain roles.manage.');
            }
            $repository->replaceRolePermissions($roleId, $ids);
            if (!$this->authorization->hasPermission($actorUserId, 'roles.manage')) {
                throw new AuthorizationException('You cannot remove your own final role-management access.');
            }
        });

        ActivityLogService::record($actorUserId, 'rbac.permissions_synced', 'Role permissions updated', [], 'role', $roleId);
    }

    private function transaction(callable $callback): mixed
    {
        $nested = $this->pdo->inTransaction();
        $savepoint = 'ctg_rbac_' . bin2hex(random_bytes(4));
        if ($nested) $this->pdo->exec('SAVEPOINT ' . $savepoint);
        else $this->pdo->beginTransaction();

        try {
            $result = $callback($this->pdo);
            if ($nested) $this->pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
            else $this->pdo->commit();
            return $result;
        } catch (Throwable $exception) {
            if ($nested) $this->pdo->exec('ROLLBACK TO SAVEPOINT ' . $savepoint);
            elseif ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $exception;
        }
    }

    private function authorize(int $actorUserId): void
    {
        $this->authorization->assertPermission($actorUserId, 'roles.manage');
    }

    private function isSuperAdmin(int $actorUserId): bool
    {
        foreach ($this->roles->rolesForUser($actorUserId) as $role) {
            if (($role['name'] ?? null) === 'super_admin') return true;
        }
        return false;
    }

    private static function length(string $value): int
    {
        $length = preg_match_all('/./us', $value);
        return $length === false ? PHP_INT_MAX : $length;
    }
}
