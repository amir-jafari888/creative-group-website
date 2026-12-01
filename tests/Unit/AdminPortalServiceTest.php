<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__,2).'/app/Services/AdminPortalService.php';

final class AdminPortalServiceTest extends TestCase
{
    private function database(): PDO
    {
        $pdo=new PDO('sqlite::memory:');
        $schema=[
            'CREATE TABLE roles (id INTEGER PRIMARY KEY, name TEXT, display_name TEXT, description TEXT)',
            'CREATE TABLE permissions (id INTEGER PRIMARY KEY, name TEXT, display_name TEXT, description TEXT)',
            'CREATE TABLE user_roles (user_id INTEGER, role_id INTEGER)',
            'CREATE TABLE role_permissions (role_id INTEGER, permission_id INTEGER)',
            'CREATE TABLE users (id INTEGER PRIMARY KEY, deleted_at TEXT)',
            'CREATE TABLE clients (id INTEGER PRIMARY KEY, deleted_at TEXT)',
            'CREATE TABLE project_requests (id INTEGER PRIMARY KEY, status TEXT)',
            'CREATE TABLE projects (id INTEGER PRIMARY KEY, status TEXT, deleted_at TEXT)',
            'CREATE TABLE tasks (id INTEGER PRIMARY KEY, status TEXT)',
            'CREATE TABLE contact_messages (id INTEGER PRIMARY KEY, status TEXT)',
            'CREATE TABLE conversations (id INTEGER PRIMARY KEY, status TEXT)',
            'CREATE TABLE activity_logs (id INTEGER PRIMARY KEY, user_id INTEGER, action TEXT, description TEXT, entity_type TEXT, entity_id INTEGER, created_at TEXT)',
        ];
        foreach($schema as $sql)$pdo->exec($sql);
        $pdo->exec("INSERT INTO roles VALUES (1,'support','Support',NULL)");
        $pdo->exec("INSERT INTO permissions VALUES (1,'messages.view','View messages',NULL,NULL)");
        $pdo->exec("INSERT INTO user_roles VALUES (7,1)");
        $pdo->exec("INSERT INTO role_permissions VALUES (1,1)");
        $pdo->exec("INSERT INTO users VALUES (1,NULL),(2,NULL)");
        $pdo->exec("INSERT INTO contact_messages VALUES (1,'unread'),(2,'read')");
        $pdo->exec("INSERT INTO conversations VALUES (1,'open'),(2,'closed')");
        return $pdo;
    }

    public function testDashboardOnlyReturnsMetricsAllowedByActorPermissions(): void
    {
        $result=(new AdminPortalService($this->database()))->dashboard(7);
        self::assertSame(['unread_contacts'=>1,'open_conversations'=>1],$result['counts']);
        self::assertSame(['messages.view'],$result['permissions']);
        self::assertSame([],$result['recent_activity']);
    }

    public function testDashboardRejectsActorWithoutAdministrationPermission(): void
    {
        $this->expectException(AuthorizationException::class);
        (new AdminPortalService($this->database()))->dashboard(99);
    }
}
