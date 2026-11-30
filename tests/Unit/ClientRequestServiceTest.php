<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ClientRequestServiceTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        if(!in_array('sqlite',PDO::getAvailableDrivers(),true))self::markTestSkipped('PDO SQLite is required.');
        $this->pdo=new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('CREATE TABLE roles(id INTEGER PRIMARY KEY,name TEXT,display_name TEXT,description TEXT)');
        $this->pdo->exec('CREATE TABLE permissions(id INTEGER PRIMARY KEY,name TEXT,display_name TEXT,description TEXT)');
        $this->pdo->exec('CREATE TABLE user_roles(user_id INTEGER,role_id INTEGER)');
        $this->pdo->exec('CREATE TABLE role_permissions(role_id INTEGER,permission_id INTEGER)');
        $this->pdo->exec("INSERT INTO roles VALUES(1,'admin','Admin',NULL)");
        $this->pdo->exec("INSERT INTO permissions VALUES(1,'clients.view','Clients',NULL),(2,'clients.manage','Clients manage',NULL),(3,'messages.view','Messages',NULL),(4,'messages.manage','Messages manage',NULL),(5,'requests.view','Requests',NULL),(6,'requests.manage','Requests manage',NULL),(7,'testimonials.manage','Feedback manage',NULL)");
        $this->pdo->exec('INSERT INTO user_roles VALUES(9,1)');
        $this->pdo->exec('INSERT INTO role_permissions SELECT 1,id FROM permissions');
        $this->pdo->exec('CREATE TABLE clients(id INTEGER PRIMARY KEY AUTOINCREMENT,user_id INTEGER UNIQUE,name TEXT NOT NULL,company_name TEXT,email TEXT,phone TEXT,website TEXT,client_type TEXT,status TEXT,notes TEXT,created_at TEXT,updated_at TEXT,deleted_at TEXT)');
        $this->pdo->exec('CREATE TABLE contact_messages(id INTEGER PRIMARY KEY AUTOINCREMENT,full_name TEXT,email TEXT,phone TEXT,subject TEXT,message TEXT,status TEXT,assigned_to INTEGER,ip_address TEXT,user_agent TEXT,created_at TEXT,updated_at TEXT)');
        $this->pdo->exec('CREATE TABLE project_requests(id INTEGER PRIMARY KEY AUTOINCREMENT,client_id INTEGER,service_id INTEGER,package_id INTEGER,selected_package_name TEXT,selected_package_price TEXT,selected_currency_code TEXT,assigned_to INTEGER,contact_message_id INTEGER,title TEXT,description TEXT,budget_min TEXT,budget_max TEXT,currency TEXT,expected_start_date TEXT,source TEXT,priority TEXT,status TEXT,created_at TEXT,updated_at TEXT)');
        $this->pdo->exec('CREATE TABLE services(id INTEGER PRIMARY KEY,title_fa TEXT,title_en TEXT,status TEXT,deleted_at TEXT,display_order INTEGER)');
        $this->pdo->exec('CREATE TABLE service_packages(id INTEGER PRIMARY KEY,service_id INTEGER,name_fa TEXT,name_en TEXT,slug TEXT,is_active INTEGER,display_order INTEGER)');
        $this->pdo->exec('CREATE TABLE package_prices(id INTEGER PRIMARY KEY,package_id INTEGER,currency_code TEXT,price TEXT,is_active INTEGER)');
        $this->pdo->exec('CREATE TABLE currencies(code TEXT PRIMARY KEY,is_active INTEGER,display_order INTEGER)');
        $this->pdo->exec("INSERT INTO currencies VALUES('IRR',1,1),('USD',1,2)");
        $this->pdo->exec("INSERT INTO services VALUES(3,'طراحی وب','Web design','published',NULL,1)");
        $this->pdo->exec("INSERT INTO service_packages VALUES(4,3,'پایه','Basic','basic',1,1)");
        $this->pdo->exec("INSERT INTO package_prices VALUES(1,4,'IRR','1200000',1)");
        $this->pdo->exec('CREATE TABLE users(id INTEGER PRIMARY KEY,email TEXT,status TEXT,deleted_at TEXT)');
        $this->pdo->exec('CREATE TABLE projects(id INTEGER PRIMARY KEY,client_id INTEGER,title TEXT,status TEXT,deleted_at TEXT)');
        $this->pdo->exec('CREATE TABLE client_feedback(id INTEGER PRIMARY KEY AUTOINCREMENT,project_id INTEGER,client_id INTEGER,rating INTEGER,comment TEXT,status TEXT,created_at TEXT,updated_at TEXT)');
        $this->pdo->exec('CREATE TABLE activity_logs(id INTEGER PRIMARY KEY,user_id INTEGER,action TEXT,entity_type TEXT,entity_id INTEGER,description TEXT,ip_address TEXT,metadata TEXT)');
    }

    public function testContactMessageIsPersisted(): void
    {
        $service=new ClientRequestService($this->pdo);
        $id=$service->submitContact(['name'=>'Test Person','email'=>'test@example.com','subject'=>'Hello','message'=>'Need a website']);
        self::assertSame(1,$id);
        self::assertSame('unread',$this->pdo->query('SELECT status FROM contact_messages WHERE id=1')->fetchColumn());
    }

    public function testProjectRequestCreatesClientContactAndRequestAtomically(): void
    {
        $service=new ClientRequestService($this->pdo);
        $id=$service->submitProjectRequest([
            'name'=>'Test Client','email'=>'client@example.com','phone'=>'123',
            'title'=>'New website','description'=>'Build a site','service_id'=>'3','package_id'=>'4',
            'currency'=>'IRR','budget_min'=>'1000000','budget_max'=>'2000000',
        ]);
        self::assertSame(1,$id);
        self::assertSame(1,(int)$this->pdo->query('SELECT COUNT(*) FROM clients')->fetchColumn());
        self::assertSame(1,(int)$this->pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn());
        self::assertSame('new',$this->pdo->query('SELECT status FROM project_requests WHERE id=1')->fetchColumn());
        self::assertSame('پایه',$this->pdo->query('SELECT selected_package_name FROM project_requests WHERE id=1')->fetchColumn());
    }

    public function testProjectRequestRollsBackClientAndContactWhenRequestInsertFails(): void
    {
        $this->pdo->exec("CREATE TRIGGER fail_project_request BEFORE INSERT ON project_requests BEGIN SELECT RAISE(ABORT, 'forced failure'); END");
        $service=new ClientRequestService($this->pdo);
        try {
            $service->submitProjectRequest(['name'=>'Client','email'=>'client@example.com','title'=>'Website','currency'=>'IRR']);
            self::fail('The simulated insert failure should be propagated.');
        } catch (PDOException) {
            self::assertSame(0,(int)$this->pdo->query('SELECT COUNT(*) FROM clients')->fetchColumn());
            self::assertSame(0,(int)$this->pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn());
            self::assertSame(0,(int)$this->pdo->query('SELECT COUNT(*) FROM project_requests')->fetchColumn());
        }
    }

    public function testAuthenticatedRequestLinksClientOnlyToItsOwnAccount(): void
    {
        $this->pdo->exec("INSERT INTO users VALUES(9,'client@example.com','active',NULL)");
        $service=new ClientRequestService($this->pdo);
        $service->submitProjectRequest(['name'=>'Client','email'=>'client@example.com','title'=>'Website','currency'=>'IRR'],9);
        self::assertSame(9,(int)$this->pdo->query('SELECT user_id FROM clients WHERE id=1')->fetchColumn());
    }

    public function testGuestRequestDoesNotClaimAnExistingClientByEmail(): void
    {
        $this->pdo->exec("INSERT INTO clients(id,user_id,name,email,status) VALUES(1,NULL,'Existing','client@example.com','active')");
        $service=new ClientRequestService($this->pdo);
        $service->submitProjectRequest(['name'=>'Impersonator','email'=>'client@example.com','title'=>'New request','currency'=>'IRR']);
        self::assertSame(2,(int)$this->pdo->query('SELECT COUNT(*) FROM clients')->fetchColumn());
        self::assertSame('Existing',$this->pdo->query('SELECT name FROM clients WHERE id=1')->fetchColumn());
        self::assertNull($this->pdo->query('SELECT user_id FROM clients WHERE id=2')->fetchColumn());
    }

    public function testRejectsPackageNotBelongingToSelectedService(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new ClientRequestService($this->pdo))->submitProjectRequest([
            'name'=>'Client','email'=>'client@example.com','title'=>'Site','service_id'=>'99','package_id'=>'4','currency'=>'IRR'
        ]);
    }

    public function testRejectsInvalidBudgetRangeAndCurrency(): void
    {
        $service=new ClientRequestService($this->pdo);
        try{$service->submitProjectRequest(['name'=>'Client','email'=>'client@example.com','title'=>'Site','budget_min'=>'500','budget_max'=>'100','currency'=>'IRR']);self::fail('Invalid budget range should fail.');}
        catch(InvalidArgumentException){}
        $this->expectException(InvalidArgumentException::class);
        $service->submitProjectRequest(['name'=>'Client','email'=>'client@example.com','title'=>'Site','currency'=>'ZZZ']);
    }

    public function testRequestWorkflowRejectsInvalidTransitions(): void
    {
        $this->pdo->exec("INSERT INTO clients(id,user_id,name,email,status) VALUES(1,9,'Client','client@example.com','active')");
        $this->pdo->exec("INSERT INTO project_requests(id,client_id,title,status,currency) VALUES(1,1,'Site','new','IRR')");
        $service=new ClientRequestService($this->pdo);
        $this->expectException(DomainException::class);
        $service->transitionRequest(9,1,'accepted');
    }

    public function testFeedbackIsRestrictedToCompletedOwnedProjectsAndOneSubmission(): void
    {
        $this->pdo->exec("INSERT INTO users VALUES(9,'client@example.com','active',NULL)");
        $this->pdo->exec("INSERT INTO clients(id,user_id,name,email,status) VALUES(1,9,'Client','client@example.com','active')");
        $this->pdo->exec("INSERT INTO projects VALUES(1,1,'Completed site','completed',NULL)");
        $service=new ClientRequestService($this->pdo);
        $id=$service->submitFeedback(9,1,5,'Great collaboration');
        self::assertSame(1,$id);
        $this->expectException(DomainException::class);
        $service->submitFeedback(9,1,4,'Second rating');
    }

    public function testRejectsFeedbackOutsideRatingRange(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new ClientRequestService($this->pdo))->submitFeedback(9,1,6,null);
    }
}
