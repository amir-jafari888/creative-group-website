<?php
declare(strict_types=1);

final class RoleRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function rolesForUser(int $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT r.id, r.name, r.display_name, r.description
             FROM roles r
             INNER JOIN user_roles ur ON ur.role_id = r.id
             WHERE ur.user_id = :user_id
             ORDER BY r.id'
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll();
    }

    public function permissionsForUser(int $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT DISTINCT p.id, p.name, p.display_name, p.description
             FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             INNER JOIN user_roles ur ON ur.role_id = rp.role_id
             WHERE ur.user_id = :user_id
             ORDER BY p.name'
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll();
    }

    public function permissionNamesForUser(int $userId): array
    {
        return array_values(array_map(
            static fn (array $permission): string => (string) $permission['name'],
            $this->permissionsForUser($userId)
        ));
    }

    public function allRoles(): array
    {
        return $this->pdo->query(
            'SELECT id, name, display_name, description FROM roles ORDER BY id'
        )->fetchAll();
    }

    public function allPermissions(): array
    {
        return $this->pdo->query(
            'SELECT id, name, display_name, description FROM permissions ORDER BY name'
        )->fetchAll();
    }

    public function findRoleById(int $roleId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, name, display_name, description FROM roles WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $roleId]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    public function findRoleByName(string $name): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, name, display_name, description FROM roles WHERE name = :name LIMIT 1'
        );
        $statement->execute(['name' => $name]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    public function findPermissionById(int $permissionId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, name FROM permissions WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $permissionId]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    public function permissionNamesForIds(array $permissionIds): array
    {
        if ($permissionIds === []) return [];
        $placeholders = implode(',', array_fill(0, count($permissionIds), '?'));
        $statement = $this->pdo->prepare(
            'SELECT name FROM permissions WHERE id IN (' . $placeholders . ') ORDER BY name'
        );
        $statement->execute(array_values($permissionIds));
        return array_values(array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN)));
    }

    public function permissionIdsForRole(int $roleId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT permission_id FROM role_permissions WHERE role_id = :role_id ORDER BY permission_id'
        );
        $statement->execute(['role_id' => $roleId]);
        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    public function assignRoleByName(int $userId, string $roleName): void
    {
        $role = $this->findRoleByName($roleName);
        if ($role === null) {
            throw new RuntimeException('Required default role is not configured.');
        }
        $this->assignRole($userId, (int) $role['id']);
    }

    public function assignRole(int $userId, int $roleId): void
    {
        $statement = $this->pdo->prepare(
            'INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)'
        );
        $statement->execute(['user_id' => $userId, 'role_id' => $roleId]);
    }

    public function revokeRole(int $userId, int $roleId): void
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM user_roles WHERE user_id = :user_id AND role_id = :role_id'
        );
        $statement->execute(['user_id' => $userId, 'role_id' => $roleId]);
    }

    public function userHasRole(int $userId, int $roleId): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM user_roles WHERE user_id = :user_id AND role_id = :role_id LIMIT 1'
        );
        $statement->execute(['user_id' => $userId, 'role_id' => $roleId]);
        return $statement->fetchColumn() !== false;
    }

    public function lockRole(int $roleId): ?array
    {
        $sql = 'SELECT id, name FROM roles WHERE id = :id';
        if ($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') $sql .= ' FOR UPDATE';
        $statement = $this->pdo->prepare($sql);
        $statement->execute(['id' => $roleId]);
        $role = $statement->fetch();
        return $role === false ? null : $role;
    }

    public function countActiveUsersWithRole(int $roleId): int
    {
        $statement = $this->pdo->prepare(
            "SELECT COUNT(*) FROM user_roles ur
             INNER JOIN users u ON u.id = ur.user_id
             WHERE ur.role_id = :role_id AND u.status = 'active' AND u.deleted_at IS NULL"
        );
        $statement->execute(['role_id' => $roleId]);
        return (int) $statement->fetchColumn();
    }

    public function replaceRolePermissions(int $roleId, array $permissionIds): void
    {
        $delete = $this->pdo->prepare('DELETE FROM role_permissions WHERE role_id = :role_id');
        $delete->execute(['role_id' => $roleId]);

        if ($permissionIds === []) return;

        $insert = $this->pdo->prepare(
            'INSERT INTO role_permissions (role_id, permission_id) VALUES (:role_id, :permission_id)'
        );
        foreach ($permissionIds as $permissionId) {
            $insert->execute(['role_id' => $roleId, 'permission_id' => $permissionId]);
        }
    }

    public function createRole(string $name, string $displayName, ?string $description): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO roles (name, display_name, description)
             VALUES (:name, :display_name, :description)'
        );
        $statement->execute([
            'name' => $name,
            'display_name' => $displayName,
            'description' => $description,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function createPermission(string $name, string $displayName, ?string $description): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO permissions (name, display_name, description)
             VALUES (:name, :display_name, :description)'
        );
        $statement->execute([
            'name' => $name,
            'display_name' => $displayName,
            'description' => $description,
        ]);
        return (int) $this->pdo->lastInsertId();
    }
}
