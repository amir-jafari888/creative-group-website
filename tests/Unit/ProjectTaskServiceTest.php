<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ProjectTaskServiceTest extends TestCase
{
    private PDO $pdo;
    private ProjectTaskService $service;

    protected function setUp(): void
    {
        if(!in_array('sqlite',PDO::getAvailableDrivers(),true))self::markTestSkipped('PDO SQLite is required.');
        $this->pdo=new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('CREATE TABLE roles(id INTEGER PRIMARY KEY,name TEXT,display_name TEXT,description TEXT)');
        $this->pdo->exec('CREATE TABLE permissions(id INTEGER PRIMARY KEY,name TEXT,display_name TEXT,description TEXT)');
        $this->pdo->exec('CREATE TABLE user_roles(user_id INTEGER,role_id INTEGER)');
        $this->pdo->exec('CREATE TABLE role_permissions(role_id INTEGER,permission_id INTEGER)');
        $this->pdo->exec("INSERT INTO roles VALUES(1,'manager','Manager',NULL),(2,'staff','Staff',NULL),(3,'customer','Customer',NULL)");
        $this->pdo->exec("INSERT INTO permissions VALUES
            (1,'projects.view','Projects view',NULL),(2,'projects.manage','Projects manage',NULL),
            (3,'tasks.view','Tasks view',NULL),(4,'tasks.manage','Tasks manage',NULL)");
        $this->pdo->exec('INSERT INTO role_permissions SELECT 1,id FROM permissions');
        $this->pdo->exec('INSERT INTO role_permissions VALUES(2,1),(2,3)');
        $this->pdo->exec('INSERT INTO user_roles VALUES(10,1),(20,2)');
        $this->pdo->exec('CREATE TABLE users(id INTEGER PRIMARY KEY,full_name TEXT,email TEXT,status TEXT,deleted_at TEXT)');
        $this->pdo->exec("INSERT INTO users VALUES(10,'Manager','manager@example.com','active',NULL),(20,'Staff','staff@example.com','active',NULL),(30,'Client A','a@example.com','active',NULL),(31,'Client B','b@example.com','active',NULL)");
        $this->pdo->exec('CREATE TABLE clients(id INTEGER PRIMARY KEY,user_id INTEGER UNIQUE,name TEXT,email TEXT,status TEXT,deleted_at TEXT)');
        $this->pdo->exec("INSERT INTO clients VALUES(1,30,'Client A','a@example.com','active',NULL),(2,31,'Client B','b@example.com','active',NULL)");
        $this->pdo->exec('CREATE TABLE project_requests(id INTEGER PRIMARY KEY,client_id INTEGER,title TEXT,description TEXT,status TEXT,budget_min TEXT,budget_max TEXT,currency TEXT,selected_package_price TEXT,selected_currency_code TEXT,expected_start_date TEXT)');
        $this->pdo->exec("INSERT INTO project_requests VALUES(1,1,'Website','Build a site','accepted','1000','2500','USD','1800','USD','2027-01-15'),(2,2,'Not accepted',NULL,'reviewing',NULL,NULL,'IRR',NULL,NULL,NULL),(3,1,'Second accepted','Another scope','accepted',NULL,NULL,'USD',NULL,NULL,NULL)");
        $this->pdo->exec('CREATE TABLE currencies(code TEXT PRIMARY KEY,is_active INTEGER)');
        $this->pdo->exec("INSERT INTO currencies VALUES('IRR',1),('USD',1)");
        $this->pdo->exec('CREATE TABLE projects(id INTEGER PRIMARY KEY AUTOINCREMENT,client_id INTEGER,request_id INTEGER UNIQUE,title TEXT,description TEXT,status TEXT,priority TEXT,budget TEXT,currency TEXT,start_date TEXT,deadline TEXT,completed_at TEXT,created_by INTEGER,created_at TEXT DEFAULT CURRENT_TIMESTAMP,updated_at TEXT DEFAULT CURRENT_TIMESTAMP,deleted_at TEXT)');
        $this->pdo->exec('CREATE TABLE team_members(id INTEGER PRIMARY KEY,user_id INTEGER,full_name TEXT,job_title TEXT,status TEXT)');
        $this->pdo->exec("INSERT INTO team_members VALUES(5,20,'Staff','Developer','active')");
        $this->pdo->exec('CREATE TABLE project_members(project_id INTEGER,team_member_id INTEGER,assigned_at TEXT DEFAULT CURRENT_TIMESTAMP,project_role TEXT,PRIMARY KEY(project_id,team_member_id))');
        $this->pdo->exec('CREATE TABLE tasks(id INTEGER PRIMARY KEY AUTOINCREMENT,project_id INTEGER,assigned_to INTEGER,created_by INTEGER,title TEXT,description TEXT,status TEXT,priority TEXT,start_date TEXT,due_date TEXT,completed_at TEXT,created_at TEXT DEFAULT CURRENT_TIMESTAMP,updated_at TEXT DEFAULT CURRENT_TIMESTAMP)');
        $this->pdo->exec('CREATE TABLE activity_logs(id INTEGER PRIMARY KEY,user_id INTEGER,action TEXT,entity_type TEXT,entity_id INTEGER,description TEXT,ip_address TEXT,metadata TEXT)');
        $this->service=new ProjectTaskService($this->pdo);
    }

    public function testAcceptedRequestConvertsOnceAndKeepsCommercialSnapshot(): void
    {
        $first=$this->service->createProjectFromAcceptedRequest(10,1);
        $second=$this->service->createProjectFromAcceptedRequest(10,1);
        self::assertSame($first,$second);
        $row=$this->pdo->query('SELECT client_id,request_id,title,budget,currency,start_date,status FROM projects WHERE id='.$first)->fetch(PDO::FETCH_ASSOC);
        self::assertSame('1',(string)$row['client_id']);
        self::assertSame('1',(string)$row['request_id']);
        self::assertSame('1800',(string)$row['budget']);
        self::assertSame('USD',$row['currency']);
        self::assertSame('planning',$row['status']);
    }

    public function testOnlyAcceptedRequestCanBeConverted(): void
    {
        $this->expectException(DomainException::class);
        $this->service->createProjectFromAcceptedRequest(10,2);
    }

    public function testConversionRequiresProjectManagementPermission(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->service->createProjectFromAcceptedRequest(20,1);
    }

    public function testTaskAssigneeMustAlreadyBeProjectMember(): void
    {
        $project=$this->service->createProjectFromAcceptedRequest(10,1);
        $this->expectException(DomainException::class);
        $this->service->createTask(10,$project,['title'=>'Build homepage','assigned_to'=>5]);
    }

    public function testTaskWorkflowAndProgressAreConsistent(): void
    {
        $project=$this->service->createProjectFromAcceptedRequest(10,1);
        $this->service->addProjectMember(10,$project,5,'Developer');
        $task=$this->service->createTask(10,$project,['title'=>'Build homepage','assigned_to'=>5,'priority'=>'high','due_date'=>'2027-02-01']);
        $this->service->transitionTask(10,$task,'in_progress');
        $this->service->transitionTask(10,$task,'completed');
        $detail=$this->service->getProject(10,$project);
        self::assertSame(1,$detail['task_count']);
        self::assertSame(1,$detail['completed_task_count']);
        self::assertSame(100,$detail['progress_percent']);
        self::assertNotNull($this->pdo->query('SELECT completed_at FROM tasks WHERE id='.$task)->fetchColumn());
    }

    public function testProjectCannotCompleteWhileTasksRemainOpen(): void
    {
        $project=$this->service->createProjectFromAcceptedRequest(10,1);
        $this->service->createTask(10,$project,['title'=>'Open task']);
        $this->service->updateProjectStatus(10,$project,'in_progress');
        $this->expectException(DomainException::class);
        $this->service->updateProjectStatus(10,$project,'completed');
    }


    public function testCompletedProjectRejectsNewTasks(): void
    {
        $project=$this->service->createProjectFromAcceptedRequest(10,1);
        $this->service->updateProjectStatus(10,$project,'in_progress');
        $this->service->updateProjectStatus(10,$project,'completed');
        $this->expectException(DomainException::class);
        $this->service->createTask(10,$project,['title'=>'Late task']);
    }

    public function testCompletedProjectRejectsReopeningTask(): void
    {
        $project=$this->service->createProjectFromAcceptedRequest(10,1);
        $task=$this->service->createTask(10,$project,['title'=>'Finish scope']);
        $this->service->transitionTask(10,$task,'in_progress');
        $this->service->transitionTask(10,$task,'completed');
        $this->service->updateProjectStatus(10,$project,'in_progress');
        $this->service->updateProjectStatus(10,$project,'completed');
        $this->expectException(DomainException::class);
        $this->service->transitionTask(10,$task,'in_progress');
    }

    public function testCompletedProjectRejectsTaskEdits(): void
    {
        $project=$this->service->createProjectFromAcceptedRequest(10,1);
        $task=$this->service->createTask(10,$project,['title'=>'Finish scope']);
        $this->service->transitionTask(10,$task,'in_progress');
        $this->service->transitionTask(10,$task,'completed');
        $this->service->updateProjectStatus(10,$project,'in_progress');
        $this->service->updateProjectStatus(10,$project,'completed');
        $this->expectException(DomainException::class);
        $this->service->updateTask(10,$task,['title'=>'Change after close']);
    }

    public function testClientAndTeamMemberCannotReadAnotherProjectsData(): void
    {
        $project=$this->service->createProjectFromAcceptedRequest(10,1);
        $this->service->addProjectMember(10,$project,5,'Developer');
        $this->expectException(AuthorizationException::class);
        $this->service->getProject(31,$project);
    }

    public function testProjectsViewPermissionDoesNotGrantGlobalProjectVisibility(): void
    {
        $own=$this->service->createProjectFromAcceptedRequest(10,1);
        $other=$this->service->createProjectFromAcceptedRequest(10,3,['title'=>'Unassigned project']);
        $this->service->addProjectMember(10,$own,5,'Developer');
        $list=$this->service->listProjects(20);
        self::assertSame(1,$list['pagination']['total']);
        self::assertSame($own,$list['data'][0]['id']);
        $this->expectException(AuthorizationException::class);
        $this->service->getProject(20,$other);
    }

    public function testProjectMemberCanReadAssignedProjectButNotOtherProjects(): void
    {
        $project=$this->service->createProjectFromAcceptedRequest(10,1);
        $other=$this->service->createProjectFromAcceptedRequest(10,3,['title'=>'Second project']);
        $this->service->addProjectMember(10,$project,5,'Developer');
        self::assertSame($project,$this->service->getProject(20,$project)['id']);
        $this->expectException(AuthorizationException::class);
        $this->service->getProject(20,$other);
    }

    public function testClientCanOnlyReadTheirOwnProject(): void
    {
        $project=$this->service->createProjectFromAcceptedRequest(10,1);
        $own=$this->service->getProject(30,$project);
        self::assertSame($project,$own['id']);
        $this->expectException(AuthorizationException::class);
        $this->service->getProject(31,$project);
    }

    public function testClientAndTeamProjectListsRespectOwnershipAndStatusFilter(): void
    {
        $project=$this->service->createProjectFromAcceptedRequest(10,1);
        $this->service->addProjectMember(10,$project,5,'Developer');
        $clientList=$this->service->listProjects(30,1,20,'planning');
        self::assertSame(1,$clientList['pagination']['total']);
        self::assertSame($project,$clientList['data'][0]['id']);
        $memberList=$this->service->listProjects(20,1,20,'planning');
        self::assertSame(1,$memberList['pagination']['total']);
        self::assertSame($project,$memberList['data'][0]['id']);
        self::assertSame(0,$this->service->listProjects(20,1,20,'completed')['pagination']['total']);
    }

    public function testProjectDetailsCanBeUpdatedWithValidDateAndCurrency(): void
    {
        $project=$this->service->createProjectFromAcceptedRequest(10,1);
        $this->service->updateProject(10,$project,['title'=>'Updated title','start_date'=>'2027-01-20','deadline'=>'2027-02-20','currency'=>'IRR']);
        $updated=$this->service->getProject(10,$project);
        self::assertSame('Updated title',$updated['title']);
        self::assertSame('IRR',$updated['currency']);
        self::assertSame('2027-02-20',$updated['deadline']);
    }

    public function testCannotRemoveMemberWithOpenAssignedTasks(): void
    {
        $project=$this->service->createProjectFromAcceptedRequest(10,1);
        $this->service->addProjectMember(10,$project,5,'Developer');
        $this->service->createTask(10,$project,['title'=>'Assigned task','assigned_to'=>5]);
        $this->expectException(DomainException::class);
        $this->service->removeProjectMember(10,$project,5);
    }

    public function testTaskDateRangeAndInvalidPriorityAreRejected(): void
    {
        $project=$this->service->createProjectFromAcceptedRequest(10,1);
        $this->expectException(InvalidArgumentException::class);
        $this->service->createTask(10,$project,['title'=>'Bad task','priority'=>'critical','start_date'=>'2027-03-02','due_date'=>'2027-03-01']);
    }
}
