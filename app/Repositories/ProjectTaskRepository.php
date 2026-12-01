<?php
declare(strict_types=1);

/** Persistence for projects, project membership and tasks. */
final class ProjectTaskRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function findRequestForUpdate(int $id): ?array
    {
        $suffix=$this->driver()==='mysql'?' FOR UPDATE':'';
        $q=$this->pdo->prepare('SELECT r.*,c.name AS client_name FROM project_requests r LEFT JOIN clients c ON c.id=r.client_id WHERE r.id=:id LIMIT 1'.$suffix);
        $q->execute(['id'=>$id]);$row=$q->fetch(PDO::FETCH_ASSOC);
        return $row===false?null:$row;
    }

    public function findProjectByRequest(int $requestId): ?array
    {
        $q=$this->pdo->prepare('SELECT * FROM projects WHERE request_id=:request_id AND deleted_at IS NULL LIMIT 1');
        $q->execute(['request_id'=>$requestId]);$row=$q->fetch(PDO::FETCH_ASSOC);
        return $row===false?null:$row;
    }

    public function createProject(array $data): int
    {
        $q=$this->pdo->prepare("INSERT INTO projects (client_id,request_id,title,description,status,priority,budget,currency,start_date,deadline,created_by) VALUES (:client_id,:request_id,:title,:description,'planning',:priority,:budget,:currency,:start_date,:deadline,:created_by)");
        $q->execute($data);return (int)$this->pdo->lastInsertId();
    }

    public function findProjectForUpdate(int $id): ?array
    {
        $sql='SELECT * FROM projects WHERE id=:id AND deleted_at IS NULL LIMIT 1';
        if($this->driver()==='mysql')$sql.=' FOR UPDATE';
        $q=$this->pdo->prepare($sql);$q->execute(['id'=>$id]);$row=$q->fetch(PDO::FETCH_ASSOC);
        return $row===false?null:$row;
    }

    public function findProject(int $id): ?array
    {
        $q=$this->pdo->prepare('SELECT p.*,c.name AS client_name,c.email AS client_email FROM projects p INNER JOIN clients c ON c.id=p.client_id WHERE p.id=:id AND p.deleted_at IS NULL LIMIT 1');
        $q->execute(['id'=>$id]);$row=$q->fetch(PDO::FETCH_ASSOC);
        if($row===false)return null;
        return $this->withProgress($row);
    }

    public function listProjects(int $page,int $perPage,?string $status=null): array
    {
        $where='p.deleted_at IS NULL';$params=[];
        if($status!==null){$where.=' AND p.status=:status';$params['status']=$status;}
        $count=$this->pdo->prepare("SELECT COUNT(*) FROM projects p WHERE $where");$count->execute($params);
        $q=$this->pdo->prepare("SELECT p.*,c.name AS client_name FROM projects p INNER JOIN clients c ON c.id=p.client_id WHERE $where ORDER BY p.updated_at DESC,p.id DESC LIMIT :limit OFFSET :offset");
        foreach($params as $k=>$v)$q->bindValue(':'.$k,$v);
        $q->bindValue(':limit',$perPage,PDO::PARAM_INT);$q->bindValue(':offset',($page-1)*$perPage,PDO::PARAM_INT);$q->execute();
        $rows=$q->fetchAll(PDO::FETCH_ASSOC);foreach($rows as &$row)$row=$this->withProgress($row);unset($row);
        return ['data'=>$rows,'pagination'=>$this->pagination($page,$perPage,(int)$count->fetchColumn())];
    }

    public function listProjectsForClient(int $clientId,int $page,int $perPage,?string $status=null): array
    {
        $where='p.client_id=:client_id AND p.deleted_at IS NULL';$params=['client_id'=>$clientId];
        if($status!==null){$where.=' AND p.status=:status';$params['status']=$status;}
        $count=$this->pdo->prepare("SELECT COUNT(*) FROM projects p WHERE $where");$count->execute($params);
        $q=$this->pdo->prepare("SELECT p.*,c.name AS client_name FROM projects p INNER JOIN clients c ON c.id=p.client_id WHERE $where ORDER BY p.updated_at DESC,p.id DESC LIMIT :limit OFFSET :offset");
        foreach($params as $k=>$v)$q->bindValue(':'.$k,$v);
        $q->bindValue(':limit',$perPage,PDO::PARAM_INT);$q->bindValue(':offset',($page-1)*$perPage,PDO::PARAM_INT);$q->execute();
        $rows=$q->fetchAll(PDO::FETCH_ASSOC);foreach($rows as &$row)$row=$this->withProgress($row);unset($row);
        return ['data'=>$rows,'pagination'=>$this->pagination($page,$perPage,(int)$count->fetchColumn())];
    }

    public function listProjectsForMember(int $userId,int $page,int $perPage,?string $status=null): array
    {
        $where="p.deleted_at IS NULL AND tm.user_id=:user_id AND tm.status='active'";$params=['user_id'=>$userId];
        if($status!==null){$where.=' AND p.status=:status';$params['status']=$status;}
        $count=$this->pdo->prepare("SELECT COUNT(DISTINCT p.id) FROM projects p INNER JOIN project_members pm ON pm.project_id=p.id INNER JOIN team_members tm ON tm.id=pm.team_member_id WHERE $where");
        $count->execute($params);
        $q=$this->pdo->prepare("SELECT DISTINCT p.*,c.name AS client_name FROM projects p INNER JOIN clients c ON c.id=p.client_id INNER JOIN project_members pm ON pm.project_id=p.id INNER JOIN team_members tm ON tm.id=pm.team_member_id WHERE $where ORDER BY p.updated_at DESC,p.id DESC LIMIT :limit OFFSET :offset");
        foreach($params as $k=>$v)$q->bindValue(':'.$k,$v);
        $q->bindValue(':limit',$perPage,PDO::PARAM_INT);$q->bindValue(':offset',($page-1)*$perPage,PDO::PARAM_INT);$q->execute();
        $rows=$q->fetchAll(PDO::FETCH_ASSOC);foreach($rows as &$row)$row=$this->withProgress($row);unset($row);
        return ['data'=>$rows,'pagination'=>$this->pagination($page,$perPage,(int)$count->fetchColumn())];
    }

    public function projectAccess(int $projectId,int $userId): array
    {
        $clientCheck=$this->columnExists('clients','user_id')
            ? 'EXISTS(SELECT 1 FROM clients c WHERE c.id=p.client_id AND c.user_id=:client_user AND c.deleted_at IS NULL)'
            : '0';
        $params=['member_user'=>$userId,'project_id'=>$projectId];if($this->columnExists('clients','user_id'))$params['client_user']=$userId;
        $q=$this->pdo->prepare("SELECT p.id,p.client_id,$clientCheck AS is_client,
            EXISTS(SELECT 1 FROM project_members pm INNER JOIN team_members tm ON tm.id=pm.team_member_id WHERE pm.project_id=p.id AND tm.user_id=:member_user AND tm.status='active') AS is_member
            FROM projects p WHERE p.id=:project_id AND p.deleted_at IS NULL LIMIT 1");
        $q->execute($params);
        $row=$q->fetch(PDO::FETCH_ASSOC);return $row===false?[]:$row;
    }

    public function clientIdForUser(int $userId): ?int
    {
        if(!$this->columnExists('clients','user_id'))return null;
        $q=$this->pdo->prepare("SELECT id FROM clients WHERE user_id=:user_id AND status='active' AND deleted_at IS NULL LIMIT 1");
        $q->execute(['user_id'=>$userId]);$v=$q->fetchColumn();return $v===false?null:(int)$v;
    }

    public function activeTeamMember(int $teamMemberId): ?array
    {
        $q=$this->pdo->prepare("SELECT tm.id,tm.user_id,tm.full_name FROM team_members tm INNER JOIN users u ON u.id=tm.user_id AND u.status='active' AND u.deleted_at IS NULL WHERE tm.id=:id AND tm.status='active' LIMIT 1");
        $q->execute(['id'=>$teamMemberId]);$row=$q->fetch(PDO::FETCH_ASSOC);return $row===false?null:$row;
    }

    public function isProjectMember(int $projectId,int $teamMemberId): bool
    {
        $q=$this->pdo->prepare('SELECT 1 FROM project_members WHERE project_id=:project_id AND team_member_id=:team_member_id');
        $q->execute(['project_id'=>$projectId,'team_member_id'=>$teamMemberId]);return $q->fetchColumn()!==false;
    }

    public function addProjectMember(int $projectId,int $teamMemberId,?string $role): void
    {
        $q=$this->pdo->prepare('INSERT INTO project_members (project_id,team_member_id,project_role) VALUES (:project_id,:team_member_id,:project_role)');
        $q->execute(['project_id'=>$projectId,'team_member_id'=>$teamMemberId,'project_role'=>$role]);
    }

    public function removeProjectMember(int $projectId,int $teamMemberId): void
    {
        $q=$this->pdo->prepare('DELETE FROM project_members WHERE project_id=:project_id AND team_member_id=:team_member_id');
        $q->execute(['project_id'=>$projectId,'team_member_id'=>$teamMemberId]);
        if($q->rowCount()===0&&!$this->isProjectMember($projectId,$teamMemberId))throw new InvalidArgumentException('Project member was not found.');
    }

    public function listProjectMembers(int $projectId): array
    {
        $q=$this->pdo->prepare('SELECT tm.id AS team_member_id,tm.user_id,tm.full_name,tm.job_title,pm.project_role,pm.assigned_at FROM project_members pm INNER JOIN team_members tm ON tm.id=pm.team_member_id WHERE pm.project_id=:project_id ORDER BY tm.full_name');
        $q->execute(['project_id'=>$projectId]);return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createTask(array $data): int
    {
        $q=$this->pdo->prepare('INSERT INTO tasks (project_id,assigned_to,created_by,title,description,status,priority,start_date,due_date) VALUES (:project_id,:assigned_to,:created_by,:title,:description,\'todo\',:priority,:start_date,:due_date)');
        $q->execute($data);return (int)$this->pdo->lastInsertId();
    }

    public function findTask(int $taskId): ?array
    {
        $q=$this->pdo->prepare('SELECT t.*,tm.full_name AS assignee_name FROM tasks t LEFT JOIN team_members tm ON tm.id=t.assigned_to WHERE t.id=:id LIMIT 1');
        $q->execute(['id'=>$taskId]);$row=$q->fetch(PDO::FETCH_ASSOC);return $row===false?null:$row;
    }

    public function listTasks(int $projectId,int $page,int $perPage,?string $status=null): array
    {
        $where='t.project_id=:project_id';$params=['project_id'=>$projectId];
        if($status!==null){$where.=' AND t.status=:status';$params['status']=$status;}
        $count=$this->pdo->prepare("SELECT COUNT(*) FROM tasks t WHERE $where");$count->execute($params);
        $q=$this->pdo->prepare("SELECT t.*,tm.full_name AS assignee_name FROM tasks t LEFT JOIN team_members tm ON tm.id=t.assigned_to WHERE $where ORDER BY CASE t.priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END,t.due_date IS NULL,t.due_date,t.id LIMIT :limit OFFSET :offset");
        foreach($params as $k=>$v)$q->bindValue(':'.$k,$v);$q->bindValue(':limit',$perPage,PDO::PARAM_INT);$q->bindValue(':offset',($page-1)*$perPage,PDO::PARAM_INT);$q->execute();
        return ['data'=>$q->fetchAll(PDO::FETCH_ASSOC),'pagination'=>$this->pagination($page,$perPage,(int)$count->fetchColumn())];
    }

    public function updateTask(int $taskId,array $data,string $expectedStatus): void
    {
        $q=$this->pdo->prepare('UPDATE tasks SET title=:title,description=:description,assigned_to=:assigned_to,priority=:priority,start_date=:start_date,due_date=:due_date WHERE id=:id AND status=:expected_status');
        $q->execute($data+['id'=>$taskId,'expected_status'=>$expectedStatus]);
        if($q->rowCount()===0){$current=$this->findTask($taskId);if($current===null)throw new InvalidArgumentException('Task was not found.');if((string)$current['status']!==$expectedStatus)throw new DomainException('Task changed concurrently. Reload and retry.');}
    }

    public function transitionTask(int $taskId,string $next,string $expected): void
    {
        $q=$this->pdo->prepare("UPDATE tasks SET status=:next,completed_at=CASE WHEN :completed='completed' THEN CURRENT_TIMESTAMP ELSE NULL END WHERE id=:id AND status=:expected");
        $q->execute(['next'=>$next,'completed'=>$next,'id'=>$taskId,'expected'=>$expected]);
        if($q->rowCount()===0){$current=$this->findTask($taskId);if($current===null)throw new InvalidArgumentException('Task was not found.');if((string)$current['status']!==$expected)throw new DomainException('Task changed concurrently. Reload and retry.');}
    }

    public function updateProjectDetails(int $projectId,array $data): void
    {
        $q=$this->pdo->prepare('UPDATE projects SET title=:title,description=:description,priority=:priority,budget=:budget,currency=:currency,start_date=:start_date,deadline=:deadline WHERE id=:id AND deleted_at IS NULL');
        $q->execute($data+['id'=>$projectId]);
        if($q->rowCount()===0&&!$this->findProject($projectId))throw new InvalidArgumentException('Project was not found.');
    }

    public function activeCurrency(string $code): bool
    {
        $q=$this->pdo->prepare('SELECT 1 FROM currencies WHERE code=:code AND is_active=1');
        $q->execute(['code'=>$code]);return $q->fetchColumn()!==false;
    }

    public function countAssignedTasks(int $projectId,int $teamMemberId): int
    {
        $q=$this->pdo->prepare('SELECT COUNT(*) FROM tasks WHERE project_id=:project_id AND assigned_to=:team_member_id AND status NOT IN (\'completed\',\'cancelled\')');
        $q->execute(['project_id'=>$projectId,'team_member_id'=>$teamMemberId]);return (int)$q->fetchColumn();
    }

    public function countOpenTasks(int $projectId): int
    {
        $q=$this->pdo->prepare('SELECT COUNT(*) FROM tasks WHERE project_id=:project_id AND status NOT IN (\'completed\',\'cancelled\')');
        $q->execute(['project_id'=>$projectId]);return (int)$q->fetchColumn();
    }

    public function updateProjectStatus(int $projectId,string $next,string $expected): void
    {
        $q=$this->pdo->prepare("UPDATE projects SET status=:next,completed_at=CASE WHEN :completed='completed' THEN CURRENT_TIMESTAMP ELSE NULL END WHERE id=:id AND status=:expected AND deleted_at IS NULL");
        $q->execute(['next'=>$next,'completed'=>$next,'id'=>$projectId,'expected'=>$expected]);
        if($q->rowCount()===0){$current=$this->findProject($projectId);if($current===null)throw new InvalidArgumentException('Project was not found.');if((string)$current['status']!==$expected)throw new DomainException('Project changed concurrently. Reload and retry.');}
    }

    public function withProgress(array $project): array
    {
        $q=$this->pdo->prepare("SELECT COUNT(*) AS total,SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) AS completed FROM tasks WHERE project_id=:id");
        $q->execute(['id'=>(int)$project['id']]);$stats=$q->fetch(PDO::FETCH_ASSOC);
        $total=(int)($stats['total']??0);$completed=(int)($stats['completed']??0);
        $project['task_count']=$total;$project['completed_task_count']=$completed;
        $project['progress_percent']=$total===0?0:(int)round(($completed/$total)*100);
        return $project;
    }

    private function columnExists(string $table,string $column): bool
    {
        if($this->driver()==='mysql'){$q=$this->pdo->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=:table AND COLUMN_NAME=:column');$q->execute(['table'=>$table,'column'=>$column]);return $q->fetchColumn()!==false;}
        if($this->driver()==='sqlite'){foreach($this->pdo->query('PRAGMA table_info('.$table.')')->fetchAll(PDO::FETCH_ASSOC) as $row)if(($row['name']??null)===$column)return true;}
        return false;
    }

    private function driver(): string { return (string)$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME); }
    private function pagination(int $page,int $perPage,int $total): array
    { return ['page'=>$page,'per_page'=>$perPage,'total'=>$total,'total_pages'=>$total===0?0:(int)ceil($total/$perPage)]; }
}
