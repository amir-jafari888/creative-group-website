<?php
declare(strict_types=1);

/** Read model for the role-aware administration and customer portal. */
final class AdminPortalService
{
    public function __construct(private readonly PDO $pdo) {}

    public function dashboard(int $actorId): array
    {
        $auth = new AuthorizationService($this->pdo);
        if (!$auth->hasAnyPermission($actorId, ['clients.view','messages.view','requests.view','projects.view','services.manage','portfolio.manage','testimonials.manage','settings.manage','roles.manage'])) {
            throw new AuthorizationException('Administration access is required.');
        }
        $counts = [];
        $metricPermissions = ['users'=>'roles.manage','clients'=>'clients.view','new_requests'=>'requests.view','active_projects'=>'projects.view','open_tasks'=>'tasks.view','unread_contacts'=>'messages.view','open_conversations'=>'messages.view'];
        $queries = [
            'users' => "SELECT COUNT(*) FROM users WHERE deleted_at IS NULL",
            'clients' => "SELECT COUNT(*) FROM clients WHERE deleted_at IS NULL",
            'new_requests' => "SELECT COUNT(*) FROM project_requests WHERE status IN ('new','reviewing')",
            'active_projects' => "SELECT COUNT(*) FROM projects WHERE status IN ('planning','in_progress','on_hold') AND deleted_at IS NULL",
            'open_tasks' => "SELECT COUNT(*) FROM tasks WHERE status NOT IN ('completed','cancelled')",
            'unread_contacts' => "SELECT COUNT(*) FROM contact_messages WHERE status='unread'",
            'open_conversations' => "SELECT COUNT(*) FROM conversations WHERE status='open'",
        ];
        foreach ($queries as $key => $sql) {
            if (!$auth->hasPermission($actorId, $metricPermissions[$key])) continue;
            try {
                if (in_array($key, ['active_projects','open_tasks'], true) && !$auth->hasPermission($actorId, 'projects.manage')) {
                    $clientId = (new ProjectTaskRepository($this->pdo))->clientIdForUser($actorId);
                    $scope = $clientId !== null
                        ? 'p.client_id = :client_id'
                        : "EXISTS (SELECT 1 FROM project_members pm INNER JOIN team_members tm ON tm.id=pm.team_member_id WHERE pm.project_id=p.id AND tm.user_id=:actor_id AND tm.status='active')";
                    $scopedSql = $key === 'active_projects'
                        ? "SELECT COUNT(*) FROM projects p WHERE p.status IN ('planning','in_progress','on_hold') AND p.deleted_at IS NULL AND ".$scope
                        : "SELECT COUNT(*) FROM tasks t INNER JOIN projects p ON p.id=t.project_id WHERE t.status NOT IN ('completed','cancelled') AND p.deleted_at IS NULL AND ".$scope;
                    $statement=$this->pdo->prepare($scopedSql);
                    $statement->execute($clientId!==null?['client_id'=>$clientId]:['actor_id'=>$actorId]);
                    $counts[$key]=(int)$statement->fetchColumn();
                } else {
                    $counts[$key]=(int)$this->pdo->query($sql)->fetchColumn();
                }
            } catch (Throwable $e) { $counts[$key]=null; }
        }
        $recent=[];
        if($auth->hasPermission($actorId,'roles.manage')) {
            try {$recent=$this->pdo->query('SELECT id,user_id,action,description,entity_type,entity_id,created_at FROM activity_logs ORDER BY id DESC LIMIT 12')->fetchAll(PDO::FETCH_ASSOC);} catch(Throwable $e){}
        }
        return ['counts'=>$counts,'recent_activity'=>$recent,'permissions'=>$auth->permissionsForUser($actorId)];
    }

    public function clientOverview(int $actorId): array
    {
        $projects=new ProjectTaskService($this->pdo);
        $rows=$projects->listPortalProjects($actorId,1,50);
        foreach($rows['data'] as &$project) {
            $project['tasks']=$projects->listTasks($actorId,(int)$project['id'],1,100)['data'];
        }
        unset($project);
        $clientId=(new ProjectTaskRepository($this->pdo))->clientIdForUser($actorId);
        $requests=['data'=>[],'pagination'=>['page'=>1,'per_page'=>50,'total'=>0,'total_pages'=>0]];
        $feedbackProjects=[];
        if($clientId!==null) {
            $q=$this->pdo->prepare("SELECT pr.id,pr.title,pr.description,pr.status,pr.created_at,pr.updated_at,pr.expected_start_date,pr.budget_min,pr.budget_max,pr.currency,pr.selected_package_name,s.title_fa AS service_name FROM project_requests pr LEFT JOIN services s ON s.id=pr.service_id WHERE pr.client_id=:client_id ORDER BY pr.created_at DESC,pr.id DESC LIMIT 50");
            $q->execute(['client_id'=>$clientId]);$requestRows=$q->fetchAll(PDO::FETCH_ASSOC);
            $requests['data']=$requestRows;$requests['pagination']['total']=count($requestRows);$requests['pagination']['total_pages']=$requestRows===[]?0:1;
            $q=$this->pdo->prepare("SELECT p.id,p.title FROM projects p WHERE p.client_id=:client_id AND p.status='completed' AND p.deleted_at IS NULL AND NOT EXISTS(SELECT 1 FROM client_feedback f WHERE f.project_id=p.id AND f.client_id=p.client_id) ORDER BY p.completed_at DESC,p.id DESC");
            $q->execute(['client_id'=>$clientId]);$feedbackProjects=$q->fetchAll(PDO::FETCH_ASSOC);
        }
        $messaging=new MessagingService($this->pdo,[]);
        return ['client_id'=>$clientId,'projects'=>$rows,'requests'=>$requests,'feedback_projects'=>$feedbackProjects,'conversations'=>$messaging->listConversations($actorId,1,50)];
    }

    public function section(int $actorId,string $section,int $page=1,string $filter='',int $projectId=0): array
    {
        $requests=new ClientRequestService($this->pdo);
        $projects=new ProjectTaskService($this->pdo);
        $content=new ContentManagementService($this->pdo);
        $auth=new AuthorizationService($this->pdo);
        $result=match($section) {
            'users'=>$this->users($actorId,$filter,$page),
            'clients'=>$requests->listClients($actorId,$page,20,$filter),
            'requests'=>$requests->listRequests($actorId,$page,20,$filter),
            'contacts'=>$requests->listContactMessages($actorId,$page,20,$filter),
            'projects'=>$projects->listProjects($actorId,$page,20,$filter!==''?$filter:null),
            'services'=>$content->list($actorId,'service',$page,20),
            'categories'=>$content->list($actorId,'category',$page,20),
            'packages'=>$content->list($actorId,'package',$page,20),
            'package-features'=>$content->list($actorId,'package_feature',$page,20),
            'package-prices'=>$content->list($actorId,'package_price',$page,20),
            'portfolio'=>$content->list($actorId,'portfolio',$page,20),
            'testimonials'=>$content->list($actorId,'testimonial',$page,20),
            'feedback'=>['data'=>[],'pagination'=>$this->pagination(1,20,0)],
            'settings'=>$this->settings($actorId,$content),
            'roles'=>$this->roles($actorId),
            'tasks'=>$projectId>0?$projects->listTasks($actorId,$projectId,1,100,$filter!==''?$filter:null):['data'=>[],'pagination'=>$this->pagination(1,100,0)],
            'conversations'=>(new MessagingService($this->pdo))->listConversations($actorId,$page,20),
            default=>throw new InvalidArgumentException('Unknown administration section.'),
        };
        if($section==='users') $result['roles']=(new RoleManagementService($this->pdo))->listRoles($actorId);
        if($section==='clients') {
            $result['available_users']=$this->activeUsers();
            $result['has_client_user_link']=$this->columnExists('clients','user_id');
            if($result['has_client_user_link']) {
                $links=$this->pdo->query('SELECT id,user_id FROM clients WHERE deleted_at IS NULL')->fetchAll(PDO::FETCH_KEY_PAIR);
                foreach($result['data'] as &$client) $client['user_id']=$links[(int)$client['id']]??null;
                unset($client);
            }
        }
        if($section==='requests') $result['assignees']=$this->activeUsers();
        if($section==='projects') {
            $result['team_members']=$this->activeTeamMembers();
            if($projectId>0) $result['selected_project']=$projects->getProject($actorId,$projectId);
        }
        if($section==='tasks'&&$projectId>0) $result['selected_project']=$projects->getProject($actorId,$projectId);
        elseif($section==='tasks') $result['available_projects']=$projects->listProjects($actorId,1,100)['data'];
        if($section==='contacts') $result['assignees']=$this->activeUsers();
        if($section==='conversations'&&$auth->hasPermission($actorId,'messages.manage')) $result['available_users']=$this->activeUsers();
        return $result;
    }

    private function users(int $actorId,string $search,int $page): array
    {
        (new AuthorizationService($this->pdo))->assertPermission($actorId,'roles.manage');
        $where="u.deleted_at IS NULL";$params=[];
        if(trim($search)!=='') {$where.=" AND (u.full_name LIKE :search_name OR u.email LIKE :search_email OR CAST(u.id AS CHAR)=:exact)";$term='%'.trim($search).'%';$params=['search_name'=>$term,'search_email'=>$term,'exact'=>trim($search)];}
        $count=$this->pdo->prepare("SELECT COUNT(*) FROM users u WHERE $where");$count->execute($params);$total=(int)$count->fetchColumn();
        $q=$this->pdo->prepare("SELECT u.id,u.full_name,u.email,u.status,u.last_login_at,u.created_at,GROUP_CONCAT(DISTINCT r.display_name ORDER BY r.display_name SEPARATOR '، ') AS roles FROM users u LEFT JOIN user_roles ur ON ur.user_id=u.id LEFT JOIN roles r ON r.id=ur.role_id WHERE $where GROUP BY u.id ORDER BY u.created_at DESC,u.id DESC LIMIT :limit OFFSET :offset");
        foreach($params as $key=>$value)$q->bindValue(':'.$key,$value);
        $q->bindValue(':limit',20,PDO::PARAM_INT);$q->bindValue(':offset',(max(1,$page)-1)*20,PDO::PARAM_INT);$q->execute();
        return ['data'=>$q->fetchAll(PDO::FETCH_ASSOC),'pagination'=>$this->pagination(max(1,$page),20,$total)];
    }

    private function roles(int $actorId): array
    {
        $service=new RoleManagementService($this->pdo);
        $roleId=isset($_GET['role_id'])&&ctype_digit((string)$_GET['role_id'])?(int)$_GET['role_id']:0;
        return ['roles'=>$service->listRoles($actorId),'permissions'=>$service->listPermissions($actorId),'users'=>$this->activeUsers(),'selected_role_id'=>$roleId,'selected_permission_ids'=>$roleId>0?$service->permissionsForRole($actorId,$roleId):[]];
    }

    private function settings(int $actorId,ContentManagementService $content): array
    {
        $data=$content->listSettings($actorId);
        return ['data'=>$data,'pagination'=>$this->pagination(1,100,count($data))];
    }

    private function activeUsers(): array
    {
        return $this->pdo->query("SELECT id,full_name,email FROM users WHERE status='active' AND deleted_at IS NULL ORDER BY full_name LIMIT 500")->fetchAll(PDO::FETCH_ASSOC);
    }

    private function activeTeamMembers(): array
    {
        return $this->pdo->query("SELECT tm.id,tm.full_name,tm.job_title,u.email FROM team_members tm INNER JOIN users u ON u.id=tm.user_id AND u.status='active' AND u.deleted_at IS NULL WHERE tm.status='active' ORDER BY tm.full_name LIMIT 500")->fetchAll(PDO::FETCH_ASSOC);
    }

    private function relationMap(string $table,string $ownerColumn): array
    {
        $allowed=['service_category_services'=>'category_id','portfolio_item_services'=>'portfolio_item_id'];
        if(($allowed[$table]??null)!==$ownerColumn) throw new InvalidArgumentException('Unsupported content relation.');
        $rows=$this->pdo->query('SELECT '.$ownerColumn.',service_id FROM '.$table)->fetchAll(PDO::FETCH_ASSOC);
        $map=[];foreach($rows as $row)$map[(int)$row[$ownerColumn]][]=(int)$row['service_id'];return $map;
    }

    private function optionRows(string $table): array
    {
        $columns=['services'=>'id,title_fa','service_categories'=>'id,title_fa','service_packages'=>'id,name_fa','currencies'=>'code,code','clients'=>'id,name'];
        if(!isset($columns[$table])) throw new InvalidArgumentException('Unsupported option source.');
        $where=match($table){'services'=>" WHERE status='published' AND deleted_at IS NULL",'service_categories'=>" WHERE status='active'",'service_packages'=>" WHERE is_active=1",'currencies'=>" WHERE is_active=1",'clients'=>" WHERE deleted_at IS NULL"};
        return $this->pdo->query('SELECT '.$columns[$table].' FROM '.$table.$where.' ORDER BY 1 LIMIT 500')->fetchAll(PDO::FETCH_ASSOC);
    }
    private function columnExists(string $table,string $column): bool
    {
        if($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql') {
            $q=$this->pdo->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=:table AND COLUMN_NAME=:column');
            $q->execute(['table'=>$table,'column'=>$column]);return $q->fetchColumn()!==false;
        }
        if($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite') {
            foreach($this->pdo->query('PRAGMA table_info('.$table.')')->fetchAll(PDO::FETCH_ASSOC) as $row) if(($row['name']??null)===$column)return true;
        }
        return false;
    }

    private function pagination(int $page,int $perPage,int $total): array
    {
        return ['page'=>$page,'per_page'=>$perPage,'total'=>$total,'total_pages'=>$total===0?0:(int)ceil($total/$perPage)];
    }
}
