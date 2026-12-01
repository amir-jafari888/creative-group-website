<?php
declare(strict_types=1);

/** Business rules and authorization for project execution. */
final class ProjectTaskService
{
    private ProjectTaskRepository $repository;
    private AuthorizationService $authorization;

    private const PROJECT_STATUSES=['planning','in_progress','on_hold','completed','cancelled'];
    private const PROJECT_TRANSITIONS=[
        'planning'=>['in_progress','on_hold','cancelled'],
        'in_progress'=>['on_hold','completed','cancelled'],
        'on_hold'=>['planning','in_progress','cancelled'],
        'completed'=>[],
        'cancelled'=>[],
    ];
    private const TASK_STATUSES=['todo','in_progress','review','completed','cancelled'];
    private const TASK_TRANSITIONS=[
        'todo'=>['in_progress','cancelled'],
        'in_progress'=>['review','completed','todo','cancelled'],
        'review'=>['in_progress','completed','cancelled'],
        'completed'=>['in_progress'],
        'cancelled'=>['todo'],
    ];
    private const PRIORITIES=['low','normal','high','urgent'];

    public function __construct(private readonly PDO $pdo)
    {
        $this->repository=new ProjectTaskRepository($pdo);
        $this->authorization=new AuthorizationService($pdo);
    }

    public function createProjectFromAcceptedRequest(int $actorId,int $requestId,array $overrides=[]): int
    {
        $this->assertActor($actorId);
        $this->authorization->assertPermission($actorId,'projects.manage');
        if($requestId<1)throw new InvalidArgumentException('Request identifier is invalid.');
        $data=$this->validateProjectOverrides($overrides);
        $id=$this->transaction(function()use($actorId,$requestId,$data):int{
            $request=$this->repository->findRequestForUpdate($requestId);
            if($request===null)throw new InvalidArgumentException('Project request was not found.');
            $existing=$this->repository->findProjectByRequest($requestId);
            if($existing!==null)return (int)$existing['id'];
            if((string)$request['status']!=='accepted')throw new DomainException('Only accepted requests can be converted into projects.');
            if(empty($request['client_id']))throw new DomainException('The accepted request has no client profile.');
            $budget=$data['budget']??($request['selected_package_price']??$request['budget_max']??$request['budget_min']??null);
            $currency=$data['currency']??($request['selected_currency_code']??$request['currency']??'IRR');
            if(!$this->repository->activeCurrency((string)$currency))throw new InvalidArgumentException('Project currency is not active.');
            return $this->repository->createProject([
                'client_id'=>(int)$request['client_id'],'request_id'=>$requestId,
                'title'=>$data['title']??(string)$request['title'],
                'description'=>$data['description']??($request['description']??null),
                'priority'=>$data['priority']??'normal','budget'=>$budget,'currency'=>$currency,
                'start_date'=>$data['start_date']??($request['expected_start_date']??null),
                'deadline'=>$data['deadline']??null,'created_by'=>$actorId,
            ]);
        });
        $this->log($actorId,'project.created_from_request','project',$id,['request_id'=>$requestId]);
        return $id;
    }

    public function listProjects(int $actorId,int $page=1,int $perPage=20,?string $status=null): array
    {
        $this->assertActor($actorId);
        $this->validateProjectStatusFilter($status);
        $page=max(1,$page);$perPage=min(100,max(1,$perPage));
        if($this->authorization->hasPermission($actorId,'projects.manage'))return $this->repository->listProjects($page,$perPage,$status);
        $clientId=$this->repository->clientIdForUser($actorId);
        if($clientId!==null)return $this->repository->listProjectsForClient($clientId,$page,$perPage,$status);
        // projects.view is scoped to owned/assigned projects; only projects.manage grants global visibility.
        return $this->repository->listProjectsForMember($actorId,$page,$perPage,$status);
    }

    public function listPortalProjects(int $actorId,int $page=1,int $perPage=20): array
    {
        $this->assertActor($actorId);
        $clientId=$this->repository->clientIdForUser($actorId);
        if($clientId!==null)return $this->repository->listProjectsForClient($clientId,$page,$perPage);
        return $this->repository->listProjectsForMember($actorId,$page,$perPage);
    }

    public function getProject(int $actorId,int $projectId): array
    {
        $this->assertProjectAccess($actorId,$projectId);
        $project=$this->repository->findProject($projectId);
        if($project===null)throw new InvalidArgumentException('Project was not found.');
        $project['members']=$this->repository->listProjectMembers($projectId);
        return $project;
    }

    public function updateProject(int $actorId,int $projectId,array $payload): void
    {
        $this->assertActor($actorId);
        $this->authorization->assertPermission($actorId,'projects.manage');
        $this->requireProject($projectId);
        $data=$this->validateProjectOverrides($payload);
        if($data===[])throw new InvalidArgumentException('At least one project field must be supplied.');
        $current=$this->repository->findProject($projectId);
        $merged=[
            'title'=>$data['title']??(string)$current['title'],
            'description'=>array_key_exists('description',$data)?$data['description']:$current['description'],
            'priority'=>$data['priority']??(string)$current['priority'],
            'budget'=>array_key_exists('budget',$data)?$data['budget']:$current['budget'],
            'currency'=>$data['currency']??(string)$current['currency'],
            'start_date'=>array_key_exists('start_date',$data)?$data['start_date']:$current['start_date'],
            'deadline'=>array_key_exists('deadline',$data)?$data['deadline']:$current['deadline'],
        ];
        if($merged['start_date']!==null&&$merged['deadline']!==null&&$merged['start_date']>$merged['deadline'])throw new InvalidArgumentException('Project deadline cannot be before its start date.');
        if(!$this->repository->activeCurrency($merged['currency']))throw new InvalidArgumentException('Project currency is not active.');
        $this->repository->updateProjectDetails($projectId,$merged);
        $this->log($actorId,'project.updated','project',$projectId,array_keys($data));
    }

    public function updateProjectStatus(int $actorId,int $projectId,string $nextStatus): void
    {
        $this->assertActor($actorId);
        $this->authorization->assertPermission($actorId,'projects.manage');
        if(!in_array($nextStatus,self::PROJECT_STATUSES,true))throw new InvalidArgumentException('Project status is invalid.');
        $transition=$this->transaction(function()use($projectId,$nextStatus):array{
            $project=$this->repository->findProjectForUpdate($projectId);
            if($project===null)throw new InvalidArgumentException('Project was not found.');
            $current=(string)$project['status'];
            if(!in_array($nextStatus,self::PROJECT_TRANSITIONS[$current]??[],true))throw new DomainException('Project status transition is not allowed.');
            if($nextStatus==='completed'&&$this->repository->countOpenTasks($projectId)>0)throw new DomainException('All project tasks must be completed or cancelled before completing the project.');
            $this->repository->updateProjectStatus($projectId,$nextStatus,$current);
            return ['from'=>$current,'to'=>$nextStatus];
        });
        $this->log($actorId,'project.status_changed','project',$projectId,$transition);
    }

    public function addProjectMember(int $actorId,int $projectId,int $teamMemberId,?string $role=null): void
    {
        $this->assertActor($actorId);
        $this->authorization->assertPermission($actorId,'projects.manage');
        $role=$this->optionalString($role,100);
        $member=$this->transaction(function()use($projectId,$teamMemberId,$role):array{
            $project=$this->repository->findProjectForUpdate($projectId);
            if($project===null)throw new InvalidArgumentException('Project was not found.');
            if(in_array((string)$project['status'],['completed','cancelled'],true))throw new DomainException('Members cannot be added to a completed or cancelled project.');
            $member=$this->repository->activeTeamMember($teamMemberId);
            if($member===null)throw new InvalidArgumentException('An active team member linked to an active user is required.');
            if($this->repository->isProjectMember($projectId,$teamMemberId))throw new DomainException('This team member is already assigned to the project.');
            $this->repository->addProjectMember($projectId,$teamMemberId,$role);
            return $member;
        });
        $this->log($actorId,'project.member_added','project',$projectId,['team_member_id'=>$teamMemberId,'user_id'=>(int)$member['user_id']]);
    }

    public function removeProjectMember(int $actorId,int $projectId,int $teamMemberId): void
    {
        $this->assertActor($actorId);
        $this->authorization->assertPermission($actorId,'projects.manage');
        $this->transaction(function()use($projectId,$teamMemberId):void{
            $project=$this->repository->findProjectForUpdate($projectId);
            if($project===null)throw new InvalidArgumentException('Project was not found.');
            if($this->repository->countAssignedTasks($projectId,$teamMemberId)>0)throw new DomainException('Reassign or close this member’s open tasks before removing them from the project.');
            $this->repository->removeProjectMember($projectId,$teamMemberId);
        });
        $this->log($actorId,'project.member_removed','project',$projectId,['team_member_id'=>$teamMemberId]);
    }

    public function listTasks(int $actorId,int $projectId,int $page=1,int $perPage=20,?string $status=null): array
    {
        $this->assertProjectAccess($actorId,$projectId);
        if($status!==null&&!in_array($status,self::TASK_STATUSES,true))throw new InvalidArgumentException('Task status filter is invalid.');
        return $this->repository->listTasks($projectId,max(1,$page),min(100,max(1,$perPage)),$status);
    }

    public function createTask(int $actorId,int $projectId,array $payload): int
    {
        $this->assertActor($actorId);
        $this->authorization->assertPermission($actorId,'tasks.manage');
        $data=$this->validateTaskData($payload);
        $id=$this->transaction(function()use($actorId,$projectId,$data):int{
            $project=$this->repository->findProjectForUpdate($projectId);
            if($project===null)throw new InvalidArgumentException('Project was not found.');
            if(in_array((string)$project['status'],['completed','cancelled'],true))throw new DomainException('Tasks cannot be created in a completed or cancelled project.');
            if($data['assigned_to']!==null&&($this->repository->activeTeamMember($data['assigned_to'])===null||!$this->repository->isProjectMember($projectId,$data['assigned_to'])))throw new DomainException('The assignee must be a member of this project.');
            return $this->repository->createTask([
                'project_id'=>$projectId,'assigned_to'=>$data['assigned_to'],'created_by'=>$actorId,
                'title'=>$data['title'],'description'=>$data['description'],'priority'=>$data['priority'],
                'start_date'=>$data['start_date'],'due_date'=>$data['due_date'],
            ]);
        });
        $this->log($actorId,'task.created','task',$id,['project_id'=>$projectId,'assigned_to'=>$data['assigned_to']]);
        return $id;
    }

    public function updateTask(int $actorId,int $taskId,array $payload): void
    {
        $this->assertActor($actorId);
        $this->authorization->assertPermission($actorId,'tasks.manage');
        $data=$this->validateTaskData($payload);
        $projectId=$this->transaction(function()use($actorId,$taskId,$data):int{
            $initial=$this->repository->findTask($taskId);
            if($initial===null)throw new InvalidArgumentException('Task was not found.');
            $projectId=(int)$initial['project_id'];
            $project=$this->repository->findProjectForUpdate($projectId);
            if($project===null)throw new InvalidArgumentException('Project was not found.');
            if(in_array((string)$project['status'],['completed','cancelled'],true))throw new DomainException('Tasks cannot be changed in a completed or cancelled project.');
            $task=$this->repository->findTask($taskId);
            if($task===null||(int)$task['project_id']!==$projectId)throw new InvalidArgumentException('Task was not found.');
            if($data['assigned_to']!==null&&($this->repository->activeTeamMember($data['assigned_to'])===null||!$this->repository->isProjectMember($projectId,$data['assigned_to'])))throw new DomainException('The assignee must be a member of this project.');
            $this->repository->updateTask($taskId,[
                'title'=>$data['title'],'description'=>$data['description'],'assigned_to'=>$data['assigned_to'],
                'priority'=>$data['priority'],'start_date'=>$data['start_date'],'due_date'=>$data['due_date'],
            ],(string)$task['status']);
            return $projectId;
        });
        $this->log($actorId,'task.updated','task',$taskId,['project_id'=>$projectId]);
    }

    public function transitionTask(int $actorId,int $taskId,string $nextStatus): void
    {
        $this->assertActor($actorId);
        $canManage=$this->authorization->hasPermission($actorId,'tasks.manage');
        $context=$this->transaction(function()use($actorId,$taskId,$nextStatus,$canManage):array{
            $initial=$this->repository->findTask($taskId);
            if($initial===null)throw new InvalidArgumentException('Task was not found.');
            $projectId=(int)$initial['project_id'];
            $project=$this->repository->findProjectForUpdate($projectId);
            if($project===null)throw new InvalidArgumentException('Project was not found.');
            if(in_array((string)$project['status'],['completed','cancelled'],true))throw new DomainException('Tasks cannot change status in a completed or cancelled project.');
            $task=$this->repository->findTask($taskId);
            if($task===null||(int)$task['project_id']!==$projectId)throw new InvalidArgumentException('Task was not found.');
            $this->assertProjectAccess($actorId,$projectId);
            if(!$canManage){
                $q=$this->pdo->prepare("SELECT 1 FROM project_members pm INNER JOIN team_members tm ON tm.id=pm.team_member_id WHERE pm.project_id=:project_id AND tm.user_id=:user_id AND tm.id=:assignee AND tm.status='active'");
                $q->execute(['project_id'=>$projectId,'user_id'=>$actorId,'assignee'=>$task['assigned_to']]);
                if($q->fetchColumn()===false)throw new AuthorizationException('Only the assigned project member or an authorized manager can update this task.');
            }
            if(!in_array($nextStatus,self::TASK_STATUSES,true))throw new InvalidArgumentException('Task status is invalid.');
            $current=(string)$task['status'];
            if(!in_array($nextStatus,self::TASK_TRANSITIONS[$current]??[],true))throw new DomainException('Task status transition is not allowed.');
            $this->repository->transitionTask($taskId,$nextStatus,$current);
            return ['project_id'=>$projectId,'from'=>$current];
        });
        $this->log($actorId,'task.status_changed','task',$taskId,['project_id'=>$context['project_id'],'from'=>$context['from'],'to'=>$nextStatus]);
    }

    private function assertProjectAccess(int $actorId,int $projectId): void
    {
        $this->assertActor($actorId);if($projectId<1)throw new InvalidArgumentException('Project identifier is invalid.');
        if($this->authorization->hasPermission($actorId,'projects.manage'))return;
        $access=$this->repository->projectAccess($projectId,$actorId);
        if($access===[])throw new InvalidArgumentException('Project was not found.');
        if((int)$access['is_client']!==1&&(int)$access['is_member']!==1)throw new AuthorizationException('You do not have access to this project.');
    }

    private function requireProject(int $projectId): array
    {
        if($projectId<1)throw new InvalidArgumentException('Project identifier is invalid.');
        $project=$this->repository->findProject($projectId);
        if($project===null)throw new InvalidArgumentException('Project was not found.');
        return $project;
    }

    private function assertActor(int $actorId): void
    {
        if($actorId<1)throw new InvalidArgumentException('User identifier is invalid.');
        $q=$this->pdo->prepare("SELECT 1 FROM users WHERE id=:id AND status='active' AND deleted_at IS NULL");
        $q->execute(['id'=>$actorId]);if($q->fetchColumn()===false)throw new AuthorizationException('An active account is required.');
    }

    private function validateProjectOverrides(array $data): array
    {
        $allowed=['title','description','priority','budget','currency','start_date','deadline'];$data=array_intersect_key($data,array_flip($allowed));
        if(isset($data['title']))$data['title']=$this->requiredString($data['title'],200);
        if(array_key_exists('description',$data))$data['description']=$this->optionalString($data['description'],10000);
        if(isset($data['priority'])&&!in_array($data['priority'],self::PRIORITIES,true))throw new InvalidArgumentException('Project priority is invalid.');
        if(array_key_exists('budget',$data))$data['budget']=$this->money($data['budget']);
        if(isset($data['currency'])){$data['currency']=strtoupper((string)$data['currency']);if(!preg_match('/^[A-Z]{3}$/D',$data['currency']))throw new InvalidArgumentException('Currency code is invalid.');}
        foreach(['start_date','deadline'] as $key)if(array_key_exists($key,$data))$data[$key]=$this->date($data[$key]);
        if(($data['start_date']??null)!==null&&($data['deadline']??null)!==null&&$data['start_date']>$data['deadline'])throw new InvalidArgumentException('Project deadline cannot be before its start date.');
        return $data;
    }

    private function validateTaskData(array $data): array
    {
        $title=$this->requiredString($data['title']??null,200);
        $description=$this->optionalString($data['description']??null,10000);
        $assigned=$this->positiveInt($data['assigned_to']??null,true);
        $priority=$data['priority']??'normal';if(!is_string($priority)||!in_array($priority,self::PRIORITIES,true))throw new InvalidArgumentException('Task priority is invalid.');
        $start=$this->date($data['start_date']??null);$due=$this->date($data['due_date']??null);
        if($start!==null&&$due!==null&&$start>$due)throw new InvalidArgumentException('Task due date cannot be before its start date.');
        return ['title'=>$title,'description'=>$description,'assigned_to'=>$assigned,'priority'=>$priority,'start_date'=>$start,'due_date'=>$due];
    }

    private function validateProjectStatusFilter(?string $status): void
    { if($status!==null&&!in_array($status,self::PROJECT_STATUSES,true))throw new InvalidArgumentException('Project status filter is invalid.'); }
    private function requiredString(mixed $v,int $max): string
    { if(!is_string($v))throw new InvalidArgumentException('Required text is invalid.');$v=trim($v);$n=preg_match_all('/./us',$v);if($v===''||$n===false||$n>$max)throw new InvalidArgumentException('Text field is invalid.');return $v; }
    private function optionalString(mixed $v,int $max): ?string
    { if($v===null||$v==='')return null;if(!is_string($v))throw new InvalidArgumentException('Optional text is invalid.');$v=trim($v);$n=preg_match_all('/./us',$v);if($n===false||$n>$max)throw new InvalidArgumentException('Optional text is too long.');return $v===''?null:$v; }
    private function positiveInt(mixed $v,bool $nullable=false): ?int
    { if($nullable&&($v===null||$v===''))return null;if((!is_int($v)&&!is_string($v))||!ctype_digit((string)$v)||(int)$v<1)throw new InvalidArgumentException('Identifier is invalid.');return (int)$v; }
    private function money(mixed $v): ?string
    { if($v===null||$v==='')return null;if((!is_string($v)&&!is_int($v)&&!is_float($v))||!preg_match('/^\d{1,13}(\.\d{1,2})?$/D',(string)$v))throw new InvalidArgumentException('Money value is invalid.');return (string)$v; }
    private function date(mixed $v): ?string
    { if($v===null||$v==='')return null;if(!is_string($v))throw new InvalidArgumentException('Date is invalid.');$d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);$e=DateTimeImmutable::getLastErrors();if($d===false||$d->format('Y-m-d')!==$v||($e!==false&&($e['warning_count']>0||$e['error_count']>0)))throw new InvalidArgumentException('Date is invalid.');return $v; }

    private function transaction(callable $callback): mixed
    {
        $nested=$this->pdo->inTransaction();$savepoint='ctg_phase6_'.bin2hex(random_bytes(4));
        if($nested)$this->pdo->exec('SAVEPOINT '.$savepoint);else $this->pdo->beginTransaction();
        try{$result=$callback();if($nested)$this->pdo->exec('RELEASE SAVEPOINT '.$savepoint);else $this->pdo->commit();return $result;}
        catch(Throwable $e){if($nested)$this->pdo->exec('ROLLBACK TO SAVEPOINT '.$savepoint);elseif($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }
    private function log(int $actor,string $action,string $entity,int $id,array $metadata=[]): void
    { try{ActivityLogService::record($actor,$action,null,$metadata,$entity,$id);}catch(Throwable $e){error_log('[CTG][projects] Activity log failed: '.$e::class);} }
}
