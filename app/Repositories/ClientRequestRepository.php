<?php
declare(strict_types=1);

/** Persistence for contacts, clients, project requests and client feedback. */
final class ClientRequestRepository
{
    private ?bool $clientUserLinkAvailable = null;

    public function __construct(private readonly PDO $pdo) {}

    public function createContact(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO contact_messages (full_name,email,phone,subject,message,status,ip_address,user_agent)
             VALUES (:full_name,:email,:phone,:subject,:message,\'unread\',:ip_address,:user_agent)'
        );
        $statement->execute([
            'full_name'=>$data['name'], 'email'=>$data['email'], 'phone'=>$data['phone'] ?? null,
            'subject'=>$data['subject'] ?? null, 'message'=>$data['message'],
            'ip_address'=>filter_var($_SERVER['REMOTE_ADDR'] ?? null,FILTER_VALIDATE_IP) ?: null,
            'user_agent'=>isset($_SERVER['HTTP_USER_AGENT']) ? substr((string)$_SERVER['HTTP_USER_AGENT'],0,500) : null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function findOrCreateClient(string $name,string $email,?string $phone,?int $userId=null): int
    {
        if($userId!==null&&$this->hasClientUserLink()){
            $lockSuffix=$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'?' FOR UPDATE':'';
            $find=$this->pdo->prepare("SELECT id,status,deleted_at FROM clients WHERE user_id=:user_id ORDER BY id LIMIT 1".$lockSuffix);
            $find->execute(['user_id'=>$userId]);
            $existing=$find->fetch(PDO::FETCH_ASSOC);
            if($existing!==false){
                if($existing['deleted_at']!==null||$existing['status']!=='active')throw new DomainException('The linked client profile is inactive. Contact the team before submitting another request.');
                return (int)$existing['id'];
            }
            $insert=$this->pdo->prepare("INSERT INTO clients (user_id,name,email,phone,client_type,status) VALUES (:user_id,:name,:email,:phone,'individual','active')");
            $insert->execute(['user_id'=>$userId,'name'=>$name,'email'=>$email,'phone'=>$phone]);
            return (int)$this->pdo->lastInsertId();
        }
        // Guest submissions never claim or mutate an existing client by email alone.
        $insert=$this->pdo->prepare("INSERT INTO clients (name,email,phone,client_type,status) VALUES (:name,:email,:phone,'individual','active')");
        $insert->execute(['name'=>$name,'email'=>$email,'phone'=>$phone]);
        return (int)$this->pdo->lastInsertId();
    }

    public function hasClientUserLink(): bool
    {
        if($this->clientUserLinkAvailable!==null)return $this->clientUserLinkAvailable;
        $driver=$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if($driver==='mysql'){
            $q=$this->pdo->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='clients' AND COLUMN_NAME='user_id'");
            return $this->clientUserLinkAvailable=$q->fetchColumn()!==false;
        }
        if($driver==='sqlite'){
            foreach($this->pdo->query('PRAGMA table_info(clients)')->fetchAll(PDO::FETCH_ASSOC) as $column){
                if(($column['name']??null)==='user_id')return $this->clientUserLinkAvailable=true;
            }
        }
        return $this->clientUserLinkAvailable=false;
    }

    public function clientIdByUserId(int $userId): ?int
    {
        if(!$this->hasClientUserLink())return null;
        $q=$this->pdo->prepare("SELECT id FROM clients WHERE user_id=:user_id AND status='active' AND deleted_at IS NULL LIMIT 1");
        $q->execute(['user_id'=>$userId]);$value=$q->fetchColumn();return $value===false?null:(int)$value;
    }

    public function linkClientToUser(int $clientId,int $userId): void
    {
        if(!$this->hasClientUserLink())throw new LogicException('Apply PHASE-5-MIGRATION.sql before linking client accounts.');
        $q=$this->pdo->prepare('UPDATE clients SET user_id=:user_id WHERE id=:client_id AND deleted_at IS NULL AND (user_id IS NULL OR user_id=:same_user)');
        $q->execute(['user_id'=>$userId,'same_user'=>$userId,'client_id'=>$clientId]);
        if($q->rowCount()===0){
            $check=$this->pdo->prepare('SELECT user_id FROM clients WHERE id=:id AND deleted_at IS NULL');$check->execute(['id'=>$clientId]);$current=$check->fetchColumn();
            if($current===false)throw new InvalidArgumentException('Client was not found.');
            if((int)$current!==$userId)throw new DomainException('This client is already linked to another account.');
        }
    }

    public function createRequest(array $data): int
    {
        $statement=$this->pdo->prepare(
            'INSERT INTO project_requests
             (client_id,service_id,package_id,selected_package_name,selected_package_price,selected_currency_code,
              contact_message_id,title,description,budget_min,budget_max,currency,expected_start_date,source,priority,status)
             VALUES
             (:client_id,:service_id,:package_id,:selected_package_name,:selected_package_price,:selected_currency_code,
              :contact_message_id,:title,:description,:budget_min,:budget_max,:currency,:expected_start_date,\'website\',\'normal\',\'new\')'
        );
        $statement->execute($data);
        return (int)$this->pdo->lastInsertId();
    }

    public function publishedServices(): array
    {
        return $this->pdo->query("SELECT id,title_fa,title_en FROM services WHERE status='published' AND deleted_at IS NULL ORDER BY display_order,id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function activePackagesForService(int $serviceId): array
    {
        $statement=$this->pdo->prepare(
            "SELECT p.id,p.service_id,p.name_fa,p.name_en,p.slug,
                    (SELECT pp.price FROM package_prices pp INNER JOIN currencies c ON c.code=pp.currency_code
                     WHERE pp.package_id=p.id AND pp.is_active=1 AND c.is_active=1 ORDER BY c.display_order LIMIT 1) AS starting_price,
                    (SELECT pp.currency_code FROM package_prices pp INNER JOIN currencies c ON c.code=pp.currency_code
                     WHERE pp.package_id=p.id AND pp.is_active=1 AND c.is_active=1 ORDER BY c.display_order LIMIT 1) AS starting_currency
             FROM service_packages p INNER JOIN services s ON s.id=p.service_id
             WHERE p.service_id=:service_id AND p.is_active=1 AND s.status='published' AND s.deleted_at IS NULL
             ORDER BY p.display_order,p.id"
        );
        $statement->execute(['service_id'=>$serviceId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function publicPackage(int $packageId,int $serviceId): ?array
    {
        $statement=$this->pdo->prepare(
            "SELECT p.id,p.service_id,p.name_fa,p.name_en,
                    pp.price,pp.currency_code
             FROM service_packages p INNER JOIN services s ON s.id=p.service_id
             LEFT JOIN package_prices pp ON pp.package_id=p.id AND pp.is_active=1 AND EXISTS (SELECT 1 FROM currencies active_currency WHERE active_currency.code=pp.currency_code AND active_currency.is_active=1)
             LEFT JOIN currencies c ON c.code=pp.currency_code AND c.is_active=1
             WHERE p.id=:package_id AND p.service_id=:service_id AND p.is_active=1
               AND s.status='published' AND s.deleted_at IS NULL
             ORDER BY c.display_order LIMIT 1"
        );
        $statement->execute(['package_id'=>$packageId,'service_id'=>$serviceId]);
        $row=$statement->fetch(PDO::FETCH_ASSOC);
        if ($row===false) return null;
        if ($row['currency_code'] !== null) {
            $currency=$this->pdo->prepare('SELECT is_active FROM currencies WHERE code=:code');
            $currency->execute(['code'=>$row['currency_code']]);
            if ((int)$currency->fetchColumn() !== 1) { $row['price']=null; $row['currency_code']=null; }
        }
        return $row;
    }

    public function activeCurrency(string $code): bool
    {
        $statement=$this->pdo->prepare('SELECT 1 FROM currencies WHERE code=:code AND is_active=1');
        $statement->execute(['code'=>$code]);
        return $statement->fetchColumn()!==false;
    }

    public function listClients(int $page,int $perPage,string $search=''): array
    {
        $where="deleted_at IS NULL"; $params=[];
        if ($search!=='') { $where.=" AND (name LIKE :name_search OR email LIKE :email_search OR company_name LIKE :company_search)"; $needle='%'.$search.'%'; $params=['name_search'=>$needle,'email_search'=>$needle,'company_search'=>$needle]; }
        $count=$this->pdo->prepare("SELECT COUNT(*) FROM clients WHERE $where"); $count->execute($params);
        $query=$this->pdo->prepare("SELECT id,name,company_name,email,phone,website,client_type,status,created_at,updated_at FROM clients WHERE $where ORDER BY id DESC LIMIT :limit OFFSET :offset");
        foreach($params as $key=>$value)$query->bindValue(':'.$key,$value);
        $query->bindValue(':limit',$perPage,PDO::PARAM_INT);$query->bindValue(':offset',($page-1)*$perPage,PDO::PARAM_INT);$query->execute();
        return ['data'=>$query->fetchAll(PDO::FETCH_ASSOC),'pagination'=>$this->pagination($page,$perPage,(int)$count->fetchColumn())];
    }

    public function createClient(array $data): int
    {
        $allowed=['name','company_name','email','phone','website','client_type','status','notes'];
        $data=array_intersect_key($data,array_flip($allowed));
        if(!isset($data['name']))throw new InvalidArgumentException('Client name is required.');
        $columns=array_keys($data);
        $sql='INSERT INTO clients ('.implode(',',array_map(static fn($key)=>"`$key`",$columns)).') VALUES ('.implode(',',array_map(static fn($key)=>':'.$key,$columns)).')';
        $q=$this->pdo->prepare($sql);$q->execute($data);return (int)$this->pdo->lastInsertId();
    }

    public function findClient(int $id): ?array
    {
        $q=$this->pdo->prepare('SELECT id,name,company_name,email,phone,website,client_type,status,notes,created_at,updated_at FROM clients WHERE id=:id AND deleted_at IS NULL LIMIT 1');
        $q->execute(['id'=>$id]);$row=$q->fetch(PDO::FETCH_ASSOC);return $row===false?null:$row;
    }

    public function findContactMessage(int $id): ?array
    {
        $q=$this->pdo->prepare('SELECT id,full_name,email,phone,subject,message,status,assigned_to,ip_address,user_agent,created_at,updated_at FROM contact_messages WHERE id=:id LIMIT 1');
        $q->execute(['id'=>$id]);$row=$q->fetch(PDO::FETCH_ASSOC);return $row===false?null:$row;
    }

    public function findFeedback(int $id): ?array
    {
        $q=$this->pdo->prepare('SELECT f.*,c.name AS client_name,p.title AS project_title FROM client_feedback f INNER JOIN clients c ON c.id=f.client_id INNER JOIN projects p ON p.id=f.project_id WHERE f.id=:id LIMIT 1');
        $q->execute(['id'=>$id]);$row=$q->fetch(PDO::FETCH_ASSOC);return $row===false?null:$row;
    }

    public function saveClient(int $id,array $data): void
    {
        $allowed=['name','company_name','email','phone','website','client_type','status','notes'];
        $data=array_intersect_key($data,array_flip($allowed));
        if($data===[])throw new InvalidArgumentException('No client fields were supplied.');
        $set=[];foreach(array_keys($data) as $key)$set[]="`$key`=:$key";
        $data['id']=$id;
        $query=$this->pdo->prepare('UPDATE clients SET '.implode(',',$set).' WHERE id=:id AND deleted_at IS NULL');
        $query->execute($data);
        if($query->rowCount()===0&&!$this->clientExists($id))throw new InvalidArgumentException('Client was not found.');
    }

    public function archiveClient(int $id): void
    {
        $q=$this->pdo->prepare('UPDATE clients SET deleted_at=CURRENT_TIMESTAMP,status=\'inactive\' WHERE id=:id AND deleted_at IS NULL');
        $q->execute(['id'=>$id]);
        if($q->rowCount()===0&&!$this->clientExists($id))throw new InvalidArgumentException('Client was not found.');
    }

    public function clientExists(int $id): bool
    {
        $q=$this->pdo->prepare('SELECT 1 FROM clients WHERE id=:id AND deleted_at IS NULL');$q->execute(['id'=>$id]);return $q->fetchColumn()!==false;
    }

    public function listContacts(int $page,int $perPage,string $status=''): array
    {
        $where='1=1';$params=[];if($status!==''){$where.=' AND status=:status';$params['status']=$status;}
        $count=$this->pdo->prepare("SELECT COUNT(*) FROM contact_messages WHERE $where");$count->execute($params);
        $q=$this->pdo->prepare("SELECT id,full_name,email,phone,subject,message,status,assigned_to,created_at,updated_at FROM contact_messages WHERE $where ORDER BY id DESC LIMIT :limit OFFSET :offset");
        foreach($params as $key=>$value)$q->bindValue(':'.$key,$value);
        $q->bindValue(':limit',$perPage,PDO::PARAM_INT);$q->bindValue(':offset',($page-1)*$perPage,PDO::PARAM_INT);$q->execute();
        return ['data'=>$q->fetchAll(PDO::FETCH_ASSOC),'pagination'=>$this->pagination($page,$perPage,(int)$count->fetchColumn())];
    }

    public function updateContactStatus(int $id,string $status,?int $assignedTo): void
    {
        $q=$this->pdo->prepare('UPDATE contact_messages SET status=:status,assigned_to=:assigned_to WHERE id=:id');
        $q->execute(['status'=>$status,'assigned_to'=>$assignedTo,'id'=>$id]);
        if($q->rowCount()===0){$check=$this->pdo->prepare('SELECT 1 FROM contact_messages WHERE id=:id');$check->execute(['id'=>$id]);if($check->fetchColumn()===false)throw new InvalidArgumentException('Contact message was not found.');}
    }

    public function listRequests(int $page,int $perPage,string $status=''): array
    {
        $where='1=1';$params=[];if($status!==''){$where.=' AND r.status=:status';$params['status']=$status;}
        $count=$this->pdo->prepare("SELECT COUNT(*) FROM project_requests r WHERE $where");$count->execute($params);
        $q=$this->pdo->prepare("SELECT r.*,c.name AS client_name,c.email AS client_email,s.title_fa AS service_title_fa,p.name_fa AS package_name_fa FROM project_requests r LEFT JOIN clients c ON c.id=r.client_id LEFT JOIN services s ON s.id=r.service_id LEFT JOIN service_packages p ON p.id=r.package_id WHERE $where ORDER BY r.id DESC LIMIT :limit OFFSET :offset");
        foreach($params as $key=>$value)$q->bindValue(':'.$key,$value);
        $q->bindValue(':limit',$perPage,PDO::PARAM_INT);$q->bindValue(':offset',($page-1)*$perPage,PDO::PARAM_INT);$q->execute();
        return ['data'=>$q->fetchAll(PDO::FETCH_ASSOC),'pagination'=>$this->pagination($page,$perPage,(int)$count->fetchColumn())];
    }

    public function findRequest(int $id): ?array
    {
        $q=$this->pdo->prepare('SELECT r.*,c.name AS client_name,c.email AS client_email FROM project_requests r LEFT JOIN clients c ON c.id=r.client_id WHERE r.id=:id LIMIT 1');
        $q->execute(['id'=>$id]);$row=$q->fetch(PDO::FETCH_ASSOC);return $row===false?null:$row;
    }

    public function updateRequestStatus(int $id,string $status,?int $assignedTo=null,?string $expectedStatus=null): void
    {
        $sql='UPDATE project_requests SET status=:status';
        if($assignedTo!==null)$sql.=',assigned_to=:assigned_to';
        $sql.=' WHERE id=:id';
        if($expectedStatus!==null)$sql.=' AND status=:expected_status';
        $q=$this->pdo->prepare($sql);$params=['status'=>$status,'id'=>$id];if($assignedTo!==null)$params['assigned_to']=$assignedTo;if($expectedStatus!==null)$params['expected_status']=$expectedStatus;$q->execute($params);
        if($q->rowCount()===0){$current=$this->findRequest($id);if($current===null)throw new InvalidArgumentException('Project request was not found.');if($expectedStatus!==null&&(string)$current['status']!==$expectedStatus)throw new DomainException('The request status changed concurrently. Reload and try again.');}
    }

    public function userEmail(int $userId): ?string
    {
        $q=$this->pdo->prepare("SELECT email FROM users WHERE id=:id AND status='active' AND deleted_at IS NULL");
        $q->execute(['id'=>$userId]);$v=$q->fetchColumn();return is_string($v)?$v:null;
    }


    public function projectBelongsToClient(int $projectId,int $clientId): bool
    {
        $q=$this->pdo->prepare("SELECT 1 FROM projects WHERE id=:project_id AND client_id=:client_id AND status='completed' AND deleted_at IS NULL");
        $q->execute(['project_id'=>$projectId,'client_id'=>$clientId]);return $q->fetchColumn()!==false;
    }

    public function feedbackExists(int $projectId,int $clientId): bool
    {
        $q=$this->pdo->prepare('SELECT 1 FROM client_feedback WHERE project_id=:project_id AND client_id=:client_id LIMIT 1');
        $q->execute(['project_id'=>$projectId,'client_id'=>$clientId]);return $q->fetchColumn()!==false;
    }

    public function createFeedback(int $projectId,int $clientId,int $rating,?string $comment): int
    {
        $q=$this->pdo->prepare("INSERT INTO client_feedback (project_id,client_id,rating,comment,status) VALUES (:project_id,:client_id,:rating,:comment,'pending')");
        $q->execute(['project_id'=>$projectId,'client_id'=>$clientId,'rating'=>$rating,'comment'=>$comment]);return (int)$this->pdo->lastInsertId();
    }

    public function listFeedback(int $page,int $perPage,string $status=''): array
    {
        $where='1=1';$params=[];if($status!==''){$where.=' AND f.status=:status';$params['status']=$status;}
        $count=$this->pdo->prepare("SELECT COUNT(*) FROM client_feedback f WHERE $where");$count->execute($params);
        $q=$this->pdo->prepare("SELECT f.*,c.name AS client_name,p.title AS project_title FROM client_feedback f INNER JOIN clients c ON c.id=f.client_id INNER JOIN projects p ON p.id=f.project_id WHERE $where ORDER BY f.id DESC LIMIT :limit OFFSET :offset");
        foreach($params as $key=>$value)$q->bindValue(':'.$key,$value);
        $q->bindValue(':limit',$perPage,PDO::PARAM_INT);$q->bindValue(':offset',($page-1)*$perPage,PDO::PARAM_INT);$q->execute();
        return ['data'=>$q->fetchAll(PDO::FETCH_ASSOC),'pagination'=>$this->pagination($page,$perPage,(int)$count->fetchColumn())];
    }

    public function moderateFeedback(int $id,string $status): void
    {
        $q=$this->pdo->prepare('UPDATE client_feedback SET status=:status WHERE id=:id');
        $q->execute(['status'=>$status,'id'=>$id]);
        if($q->rowCount()===0){$check=$this->pdo->prepare('SELECT 1 FROM client_feedback WHERE id=:id');$check->execute(['id'=>$id]);if($check->fetchColumn()===false)throw new InvalidArgumentException('Feedback was not found.');}
    }

    private function pagination(int $page,int $perPage,int $total): array
    {
        return ['page'=>$page,'per_page'=>$perPage,'total'=>$total,'total_pages'=>$total===0?0:(int)ceil($total/$perPage)];
    }
}
