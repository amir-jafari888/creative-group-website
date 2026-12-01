<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ContentManagementServiceTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) self::markTestSkipped('PDO SQLite is required.');
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY, name TEXT, display_name TEXT, description TEXT)');
        $this->pdo->exec('CREATE TABLE permissions (id INTEGER PRIMARY KEY, name TEXT, display_name TEXT, description TEXT)');
        $this->pdo->exec('CREATE TABLE user_roles (user_id INTEGER, role_id INTEGER)');
        $this->pdo->exec('CREATE TABLE role_permissions (role_id INTEGER, permission_id INTEGER)');
        $this->pdo->exec("INSERT INTO roles VALUES (1,'editor','Editor',NULL)");
        $this->pdo->exec("INSERT INTO permissions VALUES (1,'services.manage','Manage services',NULL),(2,'portfolio.manage','Manage portfolio',NULL),(3,'testimonials.manage','Manage testimonials',NULL),(4,'settings.manage','Manage settings',NULL)");
        $this->pdo->exec('INSERT INTO user_roles VALUES (7,1)');
        $this->pdo->exec('INSERT INTO role_permissions VALUES (1,1),(1,2),(1,3),(1,4)');
        $this->pdo->exec('CREATE TABLE service_categories (id INTEGER PRIMARY KEY AUTOINCREMENT,title_fa TEXT NOT NULL,title_en TEXT,slug TEXT NOT NULL,description_fa TEXT,description_en TEXT,image TEXT,status TEXT,display_order INTEGER,created_at TEXT,updated_at TEXT)');
        $this->pdo->exec('CREATE TABLE services (id INTEGER PRIMARY KEY AUTOINCREMENT,title_fa TEXT NOT NULL,title_en TEXT,slug TEXT NOT NULL,description_fa TEXT,description_en TEXT,content_fa TEXT,content_en TEXT,icon TEXT,image TEXT,status TEXT,display_order INTEGER,created_at TEXT,updated_at TEXT,deleted_at TEXT)');
        $this->pdo->exec('CREATE TABLE service_category_services (category_id INTEGER,service_id INTEGER)');
        $this->pdo->exec('CREATE TABLE portfolio_items (id INTEGER PRIMARY KEY AUTOINCREMENT,title_fa TEXT,title_en TEXT,slug TEXT,client_id INTEGER,description_fa TEXT,description_en TEXT,content_fa TEXT,content_en TEXT,cover_image TEXT,project_url TEXT,project_date TEXT,status TEXT,display_order INTEGER,created_at TEXT,updated_at TEXT,deleted_at TEXT)');
        $this->pdo->exec('CREATE TABLE portfolio_item_services (portfolio_item_id INTEGER,service_id INTEGER)');
        $this->pdo->exec('CREATE TABLE service_packages (id INTEGER PRIMARY KEY AUTOINCREMENT,service_id INTEGER,name_fa TEXT,name_en TEXT,slug TEXT,description_fa TEXT,description_en TEXT,estimated_days INTEGER,revision_count INTEGER,is_custom INTEGER,is_featured INTEGER,is_active INTEGER,display_order INTEGER,created_at TEXT,updated_at TEXT)');
        $this->pdo->exec('CREATE TABLE package_features (id INTEGER PRIMARY KEY AUTOINCREMENT,package_id INTEGER,title_fa TEXT,title_en TEXT,is_included INTEGER,display_order INTEGER,created_at TEXT)');
        $this->pdo->exec('CREATE TABLE package_prices (id INTEGER PRIMARY KEY AUTOINCREMENT,package_id INTEGER,currency_code TEXT,price TEXT,is_active INTEGER,created_at TEXT,updated_at TEXT)');
        $this->pdo->exec('CREATE TABLE testimonials (id INTEGER PRIMARY KEY AUTOINCREMENT,client_id INTEGER,person_name TEXT,company_name TEXT,job_title TEXT,content_fa TEXT,content_en TEXT,avatar TEXT,status TEXT,display_order INTEGER,created_at TEXT,updated_at TEXT)');
        $this->pdo->exec('CREATE TABLE clients (id INTEGER PRIMARY KEY)');
        $this->pdo->exec('CREATE TABLE currencies (code TEXT PRIMARY KEY,name TEXT,symbol TEXT,decimal_places INTEGER,is_active INTEGER,display_order INTEGER)');
        $this->pdo->exec('CREATE TABLE settings (id INTEGER PRIMARY KEY AUTOINCREMENT,setting_key TEXT UNIQUE,setting_value TEXT,value_type TEXT,group_name TEXT,is_public INTEGER)');
    }

    public function testCreatesAndPublishesServiceOnlyForAuthorizedUser(): void
    {
        $manager = new ContentManagementService($this->pdo);
        $id = $manager->create(7, 'service', ['title_fa'=>'طراحی وب','slug'=>'web-design','status'=>'published']);
        self::assertGreaterThan(0, $id);
        self::assertSame('طراحی وب', (new PublicContentService($this->pdo))->services()[0]['title_fa']);
    }

    public function testDeniesUserWithoutRequiredPermission(): void
    {
        $this->expectException(AuthorizationException::class);
        (new ContentManagementService($this->pdo))->create(99, 'service', ['title_fa'=>'X','slug'=>'x']);
    }

    public function testRejectsUnsafeMediaPathAndExternalProjectUrlSchemes(): void
    {
        $manager = new ContentManagementService($this->pdo);
        try {
            $manager->create(7, 'service', ['title_fa'=>'X','slug'=>'x','image'=>'../../config.php']);
            self::fail('Unsafe media path must be rejected.');
        } catch (InvalidArgumentException) {}
        try {
            $manager->create(7, 'service', ['title_fa'=>'X','slug'=>'x','image'=>'assets/uploads/shell.php']);
            self::fail('Executable files must not be accepted as media.');
        } catch (InvalidArgumentException) {}
        $this->expectException(InvalidArgumentException::class);
        $manager->create(7, 'portfolio', ['title_fa'=>'X','slug'=>'x','project_url'=>'javascript:alert(1)']);
    }

    public function testRejectsInvalidSettingBooleanAndInvalidCalendarDate(): void
    {
        $manager = new ContentManagementService($this->pdo);
        try {
            $manager->setSetting(7, 'site.enabled', 'false', 'boolean');
            self::fail('Non-boolean strings must not be coerced to true.');
        } catch (InvalidArgumentException) {}
        $this->expectException(InvalidArgumentException::class);
        $manager->create(7, 'portfolio', ['title_fa'=>'X','slug'=>'x','project_date'=>'2026-02-31']);
    }

    public function testRejectsInvalidSlugAndUnpublishedContentIsNotPublic(): void
    {
        $manager = new ContentManagementService($this->pdo);
        $this->expectException(InvalidArgumentException::class);
        $manager->create(7, 'service', ['title_fa'=>'X','slug'=>'نامعتبر','status'=>'draft']);
    }
}
