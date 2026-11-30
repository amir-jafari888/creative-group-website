<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class AuthorizationServiceTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            self::markTestSkipped('PDO SQLite is required for authorization repository tests.');
        }

        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY, name TEXT, display_name TEXT, description TEXT)');
        $this->pdo->exec('CREATE TABLE permissions (id INTEGER PRIMARY KEY, name TEXT, display_name TEXT, description TEXT)');
        $this->pdo->exec('CREATE TABLE user_roles (user_id INTEGER, role_id INTEGER, PRIMARY KEY (user_id, role_id))');
        $this->pdo->exec('CREATE TABLE role_permissions (role_id INTEGER, permission_id INTEGER, PRIMARY KEY (role_id, permission_id))');

        $this->pdo->exec("INSERT INTO roles VALUES (1, 'staff', 'Staff', NULL), (2, 'content_editor', 'Content editor', NULL)");
        $this->pdo->exec("INSERT INTO permissions VALUES
            (1, 'projects.view', 'View projects', NULL),
            (2, 'tasks.view', 'View tasks', NULL),
            (3, 'services.manage', 'Manage services', NULL)");
        $this->pdo->exec('INSERT INTO user_roles VALUES (10, 1), (10, 2)');
        $this->pdo->exec('INSERT INTO role_permissions VALUES (1, 1), (1, 2), (2, 1), (2, 3)');
    }

    public function testPermissionsAreUnionedAcrossAllUserRolesWithoutDuplicates(): void
    {
        $authorization = new AuthorizationService($this->pdo);
        self::assertSame(
            ['projects.view', 'services.manage', 'tasks.view'],
            $authorization->permissionsForUser(10)
        );
        self::assertTrue($authorization->hasPermission(10, 'services.manage'));
        self::assertTrue($authorization->hasAllPermissions(10, ['projects.view', 'tasks.view']));
        self::assertTrue($authorization->hasAnyPermission(10, ['users.manage', 'services.manage']));
    }

    public function testUserWithoutRolesHasNoPermissions(): void
    {
        $authorization = new AuthorizationService($this->pdo);
        self::assertSame([], $authorization->permissionsForUser(99));
        self::assertFalse($authorization->hasPermission(99, 'projects.view'));
    }

    public function testMissingPermissionIsDeniedByDefault(): void
    {
        $authorization = new AuthorizationService($this->pdo);
        self::assertFalse($authorization->hasPermission(10, 'users.delete'));
    }
}
