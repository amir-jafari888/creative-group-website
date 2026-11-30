<?php
declare(strict_types=1);

final class ClientRequestService
{
    private ClientRequestRepository $repository;
    private AuthorizationService $authorization;

    private const REQUEST_TRANSITIONS = [
        'new'=>['reviewing','rejected'],
        'reviewing'=>['quoted','accepted','rejected'],
        'quoted'=>['reviewing','accepted','rejected'],
        'accepted'=>['cancelled'],
        'rejected'=>[],
        'cancelled'=>[],
    ];

    public function __construct(private readonly PDO $pdo,private readonly array $config=[])
    {
        $this->repository=new ClientRequestRepository($pdo);
        $this->authorization=new AuthorizationService($pdo);
    }

    public function submitContact(array $payload): int
    {
        $data=$this->validateContact($payload);
        $id=$this->transaction(fn():int=>$this->repository->createContact($data));
        try{ActivityLogService::record(null,'contact_message.received',null,[],'contact_message',$id);}catch(Throwable $e){}
        return $id;
    }

    public function submitProjectRequest(array $payload,?int $actorUserId=null): int
    {
        $name=$this->requiredString($payload['name']??null,150,'Name');
        $email=$this->email($payload['email']??null);
        $phone=$this->optionalString($payload['phone']??null,40);
        $title=$this->requiredString($payload['title']??null,200,'Project title');
        $description=$this->optionalString($payload['description']??null,5000);
        $serviceId=$this->optionalPositiveInt($payload['service_id']??null);
        $packageId=$this->optionalPositiveInt($payload['package_id']??null);
        if($packageId!==null&&$serviceId===null)throw new InvalidArgumentException('A service must be selected with a package.');
        $currency=strtoupper(trim((string)($payload['currency']??'IRR')));
        if(!preg_match('/^[A-Z]{3}$/D',$currency)||!$this->repository->activeCurrency($currency))throw new InvalidArgumentException('Selected currency is not active.');
        $budgetMin=$this->money($payload['budget_min']??null);
        $budgetMax=$this->money($payload['budget_max']??null);
        if($budgetMin!==null&&$budgetMax!==null&&(float)$budgetMin>(float)$budgetMax)throw new InvalidArgumentException('Minimum budget cannot exceed maximum budget.');
        $startDate=$this->date($payload['expected_start_date']??null);
        $package=null;
        if($serviceId!==null){
            $validService=false;
            foreach($this->repository->publishedServices() as $service)if((int)$service['id']===$serviceId){$validService=true;break;}
            if(!$validService)throw new InvalidArgumentException('Selected service is not available.');
        }
        if($packageId!==null){
            $package=$this->repository->publicPackage($packageId,$serviceId);
            if($package===null)throw new InvalidArgumentException('Selected package is not available for this service.');
        }

        $linkedUserId=null;
        if($actorUserId!==null){
            $accountEmail=$this->repository->userEmail($actorUserId);
            if($accountEmail===null)throw new AuthorizationException('An active account is required.');
            if(strcasecmp($accountEmail,$email)===0&&$this->repository->hasClientUserLink())$linkedUserId=$actorUserId;
        }
        $contactMessageId=null;
        $requestId=$this->transaction(function()use($name,$email,$phone,$title,$description,$serviceId,$packageId,$package,$currency,$budgetMin,$budgetMax,$startDate,$linkedUserId,&$contactMessageId):int{
            $clientId=$this->repository->findOrCreateClient($name,$email,$phone,$linkedUserId);
            $contactMessageId=$this->repository->createContact([
                'name'=>$name,'email'=>$email,'phone'=>$phone,'subject'=>'Project request: '.$title,
                'message'=>$description??$title,
            ]);
            return $this->repository->createRequest([
                'client_id'=>$clientId,'service_id'=>$serviceId,'package_id'=>$packageId,
                'selected_package_name'=>$package===null?null:(string)$package['name_fa'],
                'selected_package_price'=>$package===null?null:$package['price'],
                'selected_currency_code'=>$package===null?null:$package['currency_code'],
                'contact_message_id'=>$contactMessageId,'title'=>$title,'description'=>$description,
                'budget_min'=>$budgetMin,'budget_max'=>$budgetMax,'currency'=>$currency,
                'expected_start_date'=>$startDate,
            ]);
        });
        try{ActivityLogService::record(null,'project_request.received',null,[],'project_request',$requestId);}catch(Throwable $e){}
        $this->notifyTeam($name,$email,$title,$description);
        return $requestId;
    }

    public function createClient(int $actorId,array $data): int
    {
        $this->authorization->assertPermission($actorId,'clients.manage');
        $data=$this->validateClientData($data,true);
        $id=$this->repository->createClient($data);
        $this->log($actorId,'client.created','client',$id);
        return $id;
    }

    public function getClient(int $actorId,int $clientId): array
    {
        $this->authorization->assertPermission($actorId,'clients.view');
        $row=$this->repository->findClient($clientId);
        if($clientId<1||$row===null)throw new InvalidArgumentException('Client was not found.');
        return $row;
    }

    public function listClients(int $actorId,int $page=1,int $perPage=20,string $search=''): array
    {
        $this->authorization->assertPermission($actorId,'clients.view');
        return $this->repository->listClients(max(1,$page),min(100,max(1,$perPage)),trim($search));
    }

    public function updateClient(int $actorId,int $clientId,array $data): void
    {
        $this->authorization->assertPermission($actorId,'clients.manage');
        if($clientId<1)throw new InvalidArgumentException('Client identifier is invalid.');
        $data=$this->validateClientData($data,false);
        $this->repository->saveClient($clientId,$data);
        $this->log($actorId,'client.updated','client',$clientId);
    }

    public function linkClientToUser(int $actorId,int $clientId,int $userId): void
    {
        $this->authorization->assertPermission($actorId,'clients.manage');
        if($clientId<1||$userId<1)throw new InvalidArgumentException('Client/account identifiers are invalid.');
        $q=$this->pdo->prepare("SELECT u.email,c.email FROM users u CROSS JOIN clients c WHERE u.id=:user_id AND u.status='active' AND u.deleted_at IS NULL AND c.id=:client_id AND c.deleted_at IS NULL");
        $q->execute(['user_id'=>$userId,'client_id'=>$clientId]);$row=$q->fetch(PDO::FETCH_NUM);
        if($row===false)throw new InvalidArgumentException('Client or active account was not found.');
        if(strcasecmp((string)$row[0],(string)$row[1])!==0)throw new DomainException('Client and account emails must match before linking. Verify the identity with the customer first.');
        $this->repository->linkClientToUser($clientId,$userId);
        $this->log($actorId,'client.account_linked','client',$clientId,['user_id'=>$userId]);
    }

    public function archiveClient(int $actorId,int $clientId): void
    {
        $this->authorization->assertPermission($actorId,'clients.manage');
        if($clientId<1)throw new InvalidArgumentException('Client identifier is invalid.');
        $this->repository->archiveClient($clientId);
        $this->log($actorId,'client.archived','client',$clientId);
    }

    public function listContactMessages(int $actorId,int $page=1,int $perPage=20,string $status=''): array
    {
        $this->authorization->assertPermission($actorId,'messages.view');
        if($status!==''&&!in_array($status,['unread','read','replied','spam','archived'],true))throw new InvalidArgumentException('Contact status filter is invalid.');
        return $this->repository->listContacts(max(1,$page),min(100,max(1,$perPage)),$status);
    }

    public function getContactMessage(int $actorId,int $messageId): array
    {
        $this->authorization->assertPermission($actorId,'messages.view');
        $row=$this->repository->findContactMessage($messageId);
        if($messageId<1||$row===null)throw new InvalidArgumentException('Contact message was not found.');
        return $row;
    }

    public function updateContactMessage(int $actorId,int $messageId,string $status,?int $assignedTo=null): void
    {
        $this->authorization->assertPermission($actorId,'messages.manage');
        if($messageId<1||!in_array($status,['unread','read','replied','spam','archived'],true))throw new InvalidArgumentException('Contact message update is invalid.');
        if($assignedTo!==null){$q=$this->pdo->prepare("SELECT 1 FROM users WHERE id=:id AND status='active' AND deleted_at IS NULL");$q->execute(['id'=>$assignedTo]);if($q->fetchColumn()===false)throw new InvalidArgumentException('Assigned user is not active.');}
        $this->repository->updateContactStatus($messageId,$status,$assignedTo);
        $this->log($actorId,'contact_message.updated','contact_message',$messageId,['status'=>$status]);
    }

    public function listRequests(int $actorId,int $page=1,int $perPage=20,string $status=''): array
    {
        $this->authorization->assertPermission($actorId,'requests.view');
        if($status!==''&&!array_key_exists($status,self::REQUEST_TRANSITIONS)&&$status!=='cancelled')throw new InvalidArgumentException('Request status filter is invalid.');
        return $this->repository->listRequests(max(1,$page),min(100,max(1,$perPage)),$status);
    }

    public function getRequest(int $actorId,int $requestId): array
    {
        $this->authorization->assertPermission($actorId,'requests.view');
        $row=$this->repository->findRequest($requestId);
        if($requestId<1||$row===null)throw new InvalidArgumentException('Project request was not found.');
        return $row;
    }

    public function transitionRequest(int $actorId,int $requestId,string $nextStatus): void
    {
        $this->authorization->assertPermission($actorId,'requests.manage');
        if($requestId<1||!isset(self::REQUEST_TRANSITIONS[$nextStatus]))throw new InvalidArgumentException('Requested workflow status is invalid.');
        $request=$this->repository->findRequest($requestId);
        if($request===null)throw new InvalidArgumentException('Project request was not found.');
        $current=(string)$request['status'];
        if(!in_array($nextStatus,self::REQUEST_TRANSITIONS[$current]??[],true))throw new DomainException('This request status transition is not allowed.');
        $this->repository->updateRequestStatus($requestId,$nextStatus,null,$current);
        $this->log($actorId,'project_request.status_changed','project_request',$requestId,['from'=>$current,'to'=>$nextStatus]);
        if(in_array($nextStatus,['quoted','accepted','rejected'],true))$this->notifyClient((string)($request['client_email']??''),(string)$request['title'],$nextStatus);
    }

    public function assignRequest(int $actorId,int $requestId,int $assigneeId): void
    {
        $this->authorization->assertPermission($actorId,'requests.manage');
        if($requestId<1||$assigneeId<1)throw new InvalidArgumentException('Request assignment is invalid.');
        $q=$this->pdo->prepare("SELECT 1 FROM users WHERE id=:id AND status='active' AND deleted_at IS NULL");$q->execute(['id'=>$assigneeId]);
        if($q->fetchColumn()===false)throw new InvalidArgumentException('Assigned user is not active.');
        $request=$this->repository->findRequest($requestId);if($request===null)throw new InvalidArgumentException('Project request was not found.');
        $this->repository->updateRequestStatus($requestId,(string)$request['status'],$assigneeId,(string)$request['status']);
        $this->log($actorId,'project_request.assigned','project_request',$requestId,['assigned_to'=>$assigneeId]);
    }

    public function submitFeedback(int $actorId,int $projectId,int $rating,?string $comment): int
    {
        if($actorId<1||$projectId<1||$rating<1||$rating>5)throw new InvalidArgumentException('Feedback details are invalid.');
        $email=$this->repository->userEmail($actorId);
        if($email===null)throw new AuthorizationException('An active account is required.');
        $clientId=$this->repository->clientIdByUserId($actorId);
        if($clientId===null)throw new AuthorizationException('Your account is not linked to a client profile. Contact the team to verify and link your client profile.');
        $comment=$this->optionalString($comment,5000);
        $id=$this->transaction(function()use($projectId,$clientId,$rating,$comment):int{
            if($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'){
                $lock=$this->pdo->prepare("SELECT id FROM projects WHERE id=:id AND client_id=:client_id AND status='completed' AND deleted_at IS NULL FOR UPDATE");
                $lock->execute(['id'=>$projectId,'client_id'=>$clientId]);
                if($lock->fetchColumn()===false)throw new AuthorizationException('Feedback can only be submitted for your completed project.');
            } elseif(!$this->repository->projectBelongsToClient($projectId,$clientId)) {
                throw new AuthorizationException('Feedback can only be submitted for your completed project.');
            }
            if($this->repository->feedbackExists($projectId,$clientId))throw new DomainException('Feedback has already been submitted for this project.');
            return $this->repository->createFeedback($projectId,$clientId,$rating,$comment);
        });
        $this->log($actorId,'client_feedback.submitted','client_feedback',$id,['rating'=>$rating]);
        return $id;
    }

    public function listFeedback(int $actorId,int $page=1,int $perPage=20,string $status=''): array
    {
        $this->authorization->assertPermission($actorId,'testimonials.manage');
        if($status!==''&&!in_array($status,['pending','approved','rejected','published','hidden'],true))throw new InvalidArgumentException('Feedback status filter is invalid.');
        return $this->repository->listFeedback(max(1,$page),min(100,max(1,$perPage)),$status);
    }

    public function getFeedback(int $actorId,int $feedbackId): array
    {
        $this->authorization->assertPermission($actorId,'testimonials.manage');
        $row=$this->repository->findFeedback($feedbackId);
        if($feedbackId<1||$row===null)throw new InvalidArgumentException('Feedback was not found.');
        return $row;
    }

    public function moderateFeedback(int $actorId,int $feedbackId,string $status): void
    {
        $this->authorization->assertPermission($actorId,'testimonials.manage');
        if($feedbackId<1||!in_array($status,['pending','approved','rejected','published','hidden'],true))throw new InvalidArgumentException('Feedback moderation status is invalid.');
        $this->repository->moderateFeedback($feedbackId,$status);
        $this->log($actorId,'client_feedback.moderated','client_feedback',$feedbackId,['status'=>$status]);
    }

    private function validateClientData(array $data,bool $creating): array
    {
        $allowed=['name','company_name','email','phone','website','client_type','status','notes'];
        $data=array_intersect_key($data,array_flip($allowed));
        if($creating&&!isset($data['name']))throw new InvalidArgumentException('Client name is required.');
        if(isset($data['name']))$data['name']=$this->requiredString($data['name'],180,'Name');
        if(array_key_exists('email',$data))$data['email']=$data['email']===null||$data['email']===''?null:$this->email($data['email']);
        foreach(['company_name'=>180,'phone'=>40,'website'=>255,'notes'=>10000] as $key=>$max)if(array_key_exists($key,$data))$data[$key]=$this->optionalString($data[$key],$max);
        if(isset($data['website'])&&$data['website']!==null&&(!filter_var($data['website'],FILTER_VALIDATE_URL)||!in_array(parse_url($data['website'],PHP_URL_SCHEME),['http','https'],true)))throw new InvalidArgumentException('Website URL must use HTTP or HTTPS.');
        if(isset($data['client_type'])&&!in_array($data['client_type'],['individual','company'],true))throw new InvalidArgumentException('Client type is invalid.');
        if(isset($data['status'])&&!in_array($data['status'],['active','inactive','blocked'],true))throw new InvalidArgumentException('Client status is invalid.');
        if($data===[])throw new InvalidArgumentException('No client fields were supplied.');
        return $data;
    }

    private function validateContact(array $payload): array
    {
        return [
            'name'=>$this->requiredString($payload['name']??null,150,'Name'),
            'email'=>$this->email($payload['email']??null),
            'phone'=>$this->optionalString($payload['phone']??null,40),
            'subject'=>$this->optionalString($payload['subject']??null,200),
            'message'=>$this->requiredString($payload['message']??null,5000,'Message'),
        ];
    }

    private function requiredString(mixed $value,int $max,string $field): string
    {
        if(!is_string($value))throw new InvalidArgumentException($field.' is required.');
        $value=trim($value);$length=preg_match_all('/./us',$value);
        if($value===''||$length===false||$length>$max)throw new InvalidArgumentException($field.' is invalid.');
        return $value;
    }

    private function optionalString(mixed $value,int $max): ?string
    {
        if($value===null||$value==='')return null;
        if(!is_string($value))throw new InvalidArgumentException('Optional text field is invalid.');
        $value=trim($value);$length=preg_match_all('/./us',$value);
        if($length===false||$length>$max)throw new InvalidArgumentException('Text field is too long.');
        return $value===''?null:$value;
    }

    private function email(mixed $value): string
    {
        $email=$this->requiredString($value,190,'Email');
        $email=strtolower($email);
        if(!filter_var($email,FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Email address is invalid.');
        return $email;
    }

    private function optionalPositiveInt(mixed $value): ?int
    {
        if($value===null||$value==='')return null;
        if((!is_int($value)&&!is_string($value))||!ctype_digit((string)$value)||(int)$value<1)throw new InvalidArgumentException('Selected identifier is invalid.');
        return (int)$value;
    }

    private function money(mixed $value): ?string
    {
        if($value===null||$value==='')return null;
        if((!is_string($value)&&!is_int($value)&&!is_float($value))||!preg_match('/^\d{1,13}(\.\d{1,2})?$/D',(string)$value))throw new InvalidArgumentException('Budget amount is invalid.');
        return (string)$value;
    }

    private function date(mixed $value): ?string
    {
        if($value===null||$value==='')return null;
        if(!is_string($value))throw new InvalidArgumentException('Expected date is invalid.');
        $date=DateTimeImmutable::createFromFormat('!Y-m-d',$value);$errors=DateTimeImmutable::getLastErrors();
        if($date===false||$date->format('Y-m-d')!==$value||($errors!==false&&($errors['warning_count']>0||$errors['error_count']>0)))throw new InvalidArgumentException('Expected date is invalid.');
        return $value;
    }

    private function transaction(callable $callback): mixed
    {
        $level=$this->pdo->inTransaction();
        $savepoint='ctg_phase5_'.bin2hex(random_bytes(4));
        if($level)$this->pdo->exec('SAVEPOINT '.$savepoint);else $this->pdo->beginTransaction();
        try{$result=$callback();if($level)$this->pdo->exec('RELEASE SAVEPOINT '.$savepoint);else $this->pdo->commit();return $result;}
        catch(Throwable $e){if($level)$this->pdo->exec('ROLLBACK TO SAVEPOINT '.$savepoint);elseif($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    private function log(int $actorId,string $action,string $entity,int $id,array $metadata=[]): void
    {
        try{ActivityLogService::record($actorId,$action,null,$metadata,$entity,$id);}catch(Throwable $e){error_log('[CTG][requests] Activity log failed: '.$e::class);}
    }

    private function notifyTeam(string $name,string $email,string $title,?string $description): void
    {
        $recipient=(string)($this->config['contact']['recipient']??'');$sender=(string)($this->config['contact']['sender']??'');
        if(!filter_var($recipient,FILTER_VALIDATE_EMAIL)||!filter_var($sender,FILTER_VALIDATE_EMAIL))return;
        $subject='=?UTF-8?B?'.base64_encode('درخواست پروژه جدید: '.$title).'?=';
        $body="نام: $name\nایمیل: $email\nعنوان: $title\n\n".($description??'');
        $headers="MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nFrom: Creative Technology Group <$sender>\r\nReply-To: $email";
        if(!mail($recipient,$subject,$body,$headers))error_log('[CTG][requests] Team notification mail was not accepted.');
    }

    private function notifyClient(string $email,string $title,string $status): void
    {
        $sender=(string)($this->config['contact']['sender']??'');if(!filter_var($email,FILTER_VALIDATE_EMAIL)||!filter_var($sender,FILTER_VALIDATE_EMAIL))return;
        $messages=['quoted'=>'درخواست شما بررسی شده و برای ارائه پیشنهاد در حال آماده‌سازی است.','accepted'=>'درخواست پروژه شما پذیرفته شد. برای هماهنگی مراحل بعدی با شما تماس می‌گیریم.','rejected'=>'پس از بررسی، در حال حاضر امکان پذیرش درخواست شما وجود ندارد.'];
        $subject='=?UTF-8?B?'.base64_encode('به‌روزرسانی درخواست پروژه').'?=';
        $body="درخواست: $title\n\n".($messages[$status]??'وضعیت درخواست شما تغییر کرده است.');
        $headers="MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nFrom: Creative Technology Group <$sender>";
        if(!mail($email,$subject,$body,$headers))error_log('[CTG][requests] Client notification mail was not accepted.');
    }
}
