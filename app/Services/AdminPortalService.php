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
        foreach ([
            'users' => "SELECT COUNT(*) FROM users WHERE deleted_at IS NULL",
            'clients' => "SELECT COUNT(*) FROM clients WHERE deleted_at IS NULL",
            'new_requests' => "SELECT COUNT(*) FROM project_requests WHERE status IN ('new','reviewing')",
            'active_projects' => "SELECT COUNT(*) FROM projects WHERE status IN ('planning','in_progress','on_hold') AND deleted_at IS NULL",
            'open_tasks' => "SELECT COUNT(*) FROM tasks WHERE status NOT IN ('completed','cancelled')",
            'unread_contacts' => "SELECT COUNT(*) FROM contact_messages WHERE status='unread'",
            'open_conversations' => "SELECT COUNT(*) FROM conversations WHERE status='open'",
        ] as $key => $sql) {
            if (!$auth->hasPermission($actorId, $metricPermissions[$key])) continue;
            try { $counts[$key] = (int)$this->pdo->query($sql)->fetchColumn(); }
            catch (Throwable $e) { $counts[$key] = null; }
        }
        $recent = [];
        if ($auth->hasPermission($actorId,'roles.manage')) {
            try { $q = $this->pdo->query('SELECT id,user_id,action,description,entity_type,entity_id,created_at FROM activity_logs ORDER BY id DESC LIMIT 12'); $recent = $q->fetchAll(PDO::FETCH_ASSOC); }
            catch (Throwable $e) {}
        }
        return ['counts'=>$counts,'recent_activity'=>$recent,'permissions'=>$auth->permissionsForUser($actorId)];
    }

    public function clientOverview(int $actorId): array
    {
        $projects = new ProjectTaskService($this->pdo);
        $rows = $projects->listProjects($actorId, 1, 50);
        foreach ($rows['data'] as &$project) { $project['tasks'] = $projects->listTasks($actorId,(int)$project['id'],1,100)['data']; }
        unset($project);
        $messaging = new MessagingService($this->pdo, []);
        return ['projects'=>$rows,'conversations'=>$messaging->listConversations($actorId,1,50)];
    }

    public function section(int $actorId, string $section, int $page=1, string $filter='', int $projectId=0): array
    {
        $requests = new ClientRequestService($this->pdo);
        $projects = new ProjectTaskService($this->pdo);
        $content = new ContentManagementService($this->pdo);
        return match ($section) {
            'clients' => $requests->listClients($actorId,$page,20,$filter),
            'requests' => $requests->listRequests($actorId,$page,20,$filter),
            'contacts' => $requests->listContactMessages($actorId,$page,20,$filter),
            'projects' => $projects->listProjects($actorId,$page,20,$filter !== '' ? $filter : null),
            'services' => $content->list($actorId,'service',$page,20),
            'packages' => $content->list($actorId,'package',$page,20),
            'portfolio' => $content->list($actorId,'portfolio',$page,20),
            'testimonials' => $content->list($actorId,'testimonial',$page,20),
            'settings' => ['data'=>$content->listSettings($actorId),'pagination'=>['page'=>1,'per_page'=>100,'total'=>count($content->listSettings($actorId)),'total_pages'=>1]],
            'roles' => ['roles'=>(new RoleManagementService($this->pdo))->listRoles($actorId),'permissions'=>(new RoleManagementService($this->pdo))->listPermissions($actorId)],
            'tasks' => $projects->listTasks($actorId,$projectId,1,100,$filter!==''?$filter:null),
            'conversations' => (new MessagingService($this->pdo))->listConversations($actorId,$page,20),
            default => throw new InvalidArgumentException('Unknown administration section.'),
        };
    }
}
