<?php
declare(strict_types=1);

final class AuthorizationService
{
    private RoleRepository $roles;

    public function __construct(PDO $pdo)
    {
        $this->roles = new RoleRepository($pdo);
    }

    public function rolesForUser(int $userId): array
    {
        self::assertUserId($userId);
        return $this->roles->rolesForUser($userId);
    }

    public function permissionsForUser(int $userId): array
    {
        self::assertUserId($userId);
        return PermissionPolicy::normalize($this->roles->permissionNamesForUser($userId));
    }

    public function hasPermission(int $userId, string $permission): bool
    {
        self::assertUserId($userId);
        if (!PermissionPolicy::isValidName($permission)) return false;
        return PermissionPolicy::allows($this->permissionsForUser($userId), $permission);
    }

    public function hasAnyPermission(int $userId, array $permissions): bool
    {
        self::assertUserId($userId);
        return PermissionPolicy::allowsAny($this->permissionsForUser($userId), $permissions);
    }

    public function hasAllPermissions(int $userId, array $permissions): bool
    {
        self::assertUserId($userId);
        return PermissionPolicy::allowsAll($this->permissionsForUser($userId), $permissions);
    }

    public function assertPermission(int $userId, string $permission): void
    {
        if (!$this->hasPermission($userId, $permission)) {
            throw new AuthorizationException('The requested action is not permitted.');
        }
    }

    private static function assertUserId(int $userId): void
    {
        if ($userId < 1) throw new InvalidArgumentException('User identifier is invalid.');
    }
}
