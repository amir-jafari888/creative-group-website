<?php
declare(strict_types=1);

use PHPUnit\\Framework\\TestCase;

require_once dirname(__DIR__,2).'/app/Services/RoleManagementService.php';

final class RoleManagementSecurityTest extends TestCase
{
    private PDO $pdo;
    private RoleManagementService $service;

    protected function setUp(): void
    {
        $this->pdo=new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('CREATE TABLE roles(id INTEGER PRIMARY KEY,name TEXT,display_name TEXT,description TEXT)');
        $this->pdo->exec('CREATE TABLE permissions(id INTEGER PRIMARY KEY,name TEXT,display_name TEXT,description TEXT)');
        $this->pdo->exec('CREATE TABLE user_roles(user_id INTEGER,role_id INTEGER,PRIMARY KEY(user_id,role_id))');
        $this->pdo->exec('CREATE TABLE role_permissions(role_id INTEGER,permission_id INTEGER,PRIMARY KEY(role_id,permission_id))');
        $this->pdo->exec('CREATE TABLE users(id INTEGER PRIMARY KEY,full_name TEXT,email TEXT,status TEXT,session_version INTEGER,deleted_at TEXT)');
        $this->pdo->exec("INSERT INTO roles VALUES(1,'staff_admin','Staff admin',NULL),(2,'super_admin','Super admin',NULL),(3,'content_editor','Content editor',NULL)");
        $this->pdo->exec("INSERT INTO permissions VALUES(1,'roles.manage','Manage roles',NULL),(2,'services.manage','Manage services',NULL)");
        $this->pdo->exec('INSERT INTO user_roles VALUES(10,1),(20,2)');
        $this->pdo->exec('INSERT INTO role_permissions VALUES(1,1),(2,1),(3,2)');
        $this->pdo->exec("INSERT INTO users VALUES(10,'Staff','staff@example.test','active',0,NULL),(20,'Root','root@example.test','active',0,NULL),(30,'Customer','customer@example.test','active',0,NULL)");
        $this->service=new RoleManagementService($this->pdo);
    }

    public function testRolesManagerCannotGrantSuperAdminRole(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->service->assignRoleToUser(10,30,2);
    }

    public function testRolesManagerCannotRevokeSuperAdminRole(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->service->revokeRoleFromUser(10,20,2);
    }

    public function testRolesManagerCannotGrantRolesManagePermissionThroughAnotherRole(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->service->syncRolePermissions(10,3,[1,2]);
    }

    public function testRolesManagerCannotEditProtectedSuperAdminRolePermissions(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->service->syncRolePermissions(10,2,[1,2]);
    }

    public function testSuperAdminCanGrantSuperAdminRole(): void
    {
        $this->service->assignRoleToUser(20,30,2);
        self::assertSame(1,(int)$this->pdo->query('SELECT COUNT(*) FROM user_roles WHERE user_id=30 AND role_id=2')->fetchColumn());
    }
}
