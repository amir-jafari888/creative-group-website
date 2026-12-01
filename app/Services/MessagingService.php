<?php
declare(strict_types=1);

final class MessagingService
{
    private MessagingRepository $repository;
    private AuthorizationService $authorization;
    private const MAX_BODY=5000;
    private const MAX_FILE_BYTES=10485760;
    private const MIME_EXTENSIONS=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','text/plain'=>'txt','text/csv'=>'csv'];

    public function __construct(private readonly PDO $pdo,private readonly array $config=[])
    {
        $this->repository=new MessagingRepository($pdo);
        $this->authorization=new AuthorizationService($pdo);
    }

    public function openConversation(int $actorId,?int $projectId,?int $requestId,?string $title=null): int
    {
        $this->assertActor($actorId);
        if(($projectId===null)==($requestId===null))throw new InvalidArgumentException('A conversation must belong to exactly one project or request.');
        $identity=$this->identity($actorId);$title=$this->optionalString($title,200);
        return $this->transaction(function()use($actorId,$projectId,$requestId,$identity,$title):int{
            if($projectId!==null){
                $project=$this->repository->findProjectForUpdate($projectId);
                if($project===null)throw new InvalidArgumentException('Project was not found.');
                $this->assertProjectAccess($actorId,$projectId,$identity);$clientId=(int)$project['client_id'];
                $existing=$this->repository->findExistingProjectConversation($projectId);
            }else{
                $request=$this->repository->findRequestForUpdate((int)$requestId);
                if($request===null)throw new InvalidArgumentException('Project request was not found.');
                $clientId=(int)$request['client_id'];
                $canManage=$this->authorization->hasPermission($actorId,'requests.manage')||$this->authorization->hasPermission($actorId,'requests.view');
                if(!$canManage&&$identity['client_id']!==$clientId)throw new AuthorizationException('You cannot access this project request.');
                if($identity['client_id']!==null&&$identity['client_id']!==$clientId)throw new AuthorizationException('You cannot access this project request.');
                $existing=$this->repository->findExistingRequestConversation((int)$requestId);
            }
            if($existing!==null){$this->assertConversationAccess($actorId,$existing,$identity);return $existing;}
            $id=$this->repository->createConversation(['client_id'=>$clientId,'project_id'=>$projectId,'request_id'=>$requestId,'title'=>$title,'created_by'=>$actorId]);
            $this->repository->addClientParticipant($id,$clientId,'client');
            if($projectId!==null){
                $teamUsers=$this->repository->projectMemberUserIds($projectId);
            }else{
                $teamUsers=$this->repository->userIdsWithPermission('requests.view');
            }
            foreach($teamUsers as $memberId)if(!$this->repository->participantExists($id,$memberId,null))$this->repository->addUserParticipant($id,$memberId,'team');
            if($identity['client_id']===null&&!$this->repository->participantExists($id,$actorId,null))$this->repository->addUserParticipant($id,$actorId,'manager');
            $this->log($actorId,'conversation.created','conversation',$id,['project_id'=>$projectId,'request_id'=>$requestId]);
            return $id;
        });
    }

    public function listConversations(int $actorId,int $page=1,int $perPage=20): array
    {
        $this->assertActor($actorId);$identity=$this->identity($actorId);
        $all=$this->authorization->hasPermission($actorId,'messages.view');
        $result=$this->repository->listConversations($identity['user_id'],$identity['client_id'],$all,max(1,$page),min(100,max(1,$perPage)));
        $result['pagination']['total_pages']=$result['pagination']['total']===0?0:(int)ceil($result['pagination']['total']/$result['pagination']['per_page']);
        return $result;
    }

    public function getConversation(int $actorId,int $conversationId): array
    {
        $this->assertConversationAccess($actorId,$conversationId,$this->identity($actorId));
        $conversation=$this->repository->findConversation($conversationId);
        $conversation['participants']=$this->repository->listParticipants($conversationId);
        return $conversation;
    }

    public function listMessages(int $actorId,int $conversationId,int $page=1,int $perPage=30): array
    {
        $identity=$this->identity($actorId);$this->assertConversationAccess($actorId,$conversationId,$identity);
        $result=$this->repository->listMessages($conversationId,$identity['client_id']===null,max(1,$page),min(100,max(1,$perPage)));
        $ids=array_map(static fn(array $row): int => (int)$row['id'],$result['data']);
        $attachments=$this->repository->attachmentsForMessages($ids);
        foreach($result['data'] as &$message)$message['attachments']=$attachments[(int)$message['id']]??[];
        unset($message);
        $result['pagination']['total_pages']=$result['pagination']['total']===0?0:(int)ceil($result['pagination']['total']/$result['pagination']['per_page']);
        return $result;
    }

    public function sendMessage(int $actorId,int $conversationId,mixed $body,bool $internal=false): int
    {
        $this->assertActor($actorId);
        $identity=$this->identity($actorId);
        $body=$this->requiredString($body,self::MAX_BODY);
        $id=$this->transaction(function()use($actorId,$conversationId,$body,$internal,$identity):int{
            if($this->repository->findConversationForUpdate($conversationId)===null)throw new InvalidArgumentException('Conversation was not found.');
            $conversation=$this->assertConversationAccess($actorId,$conversationId,$identity);
            if(!$this->repository->participantExists($conversationId,$identity['user_id'],$identity['client_id'])){
                if($identity['user_id']!==null&&$this->authorization->hasPermission($actorId,'messages.manage'))$this->repository->addUserParticipant($conversationId,$actorId,'manager');
                else throw new AuthorizationException('Join the conversation before sending a message.');
            }
            if($conversation['status']!=='open')throw new DomainException('This conversation is closed.');
            if($internal&&($identity['client_id']!==null||!$this->authorization->hasPermission($actorId,'messages.manage')))throw new AuthorizationException('Only authorized team managers can send internal notes.');
            $messageId=$this->repository->createMessage(['conversation_id'=>$conversationId,'sender_user_id'=>$identity['user_id'],'sender_client_id'=>$identity['client_id'],'body'=>$body,'is_internal'=>$internal?1:0]);
            $this->repository->touchConversation($conversationId);
            return $messageId;
        });
        $this->log($actorId,'message.sent','message',$id,['conversation_id'=>$conversationId,'internal'=>$internal]);
        return $id;
    }

    public function editMessage(int $actorId,int $messageId,mixed $body): void
    {
        $this->assertActor($actorId);$identity=$this->identity($actorId);$message=$this->repository->findMessage($messageId);
        if($message===null||$message['deleted_at']!==null)throw new InvalidArgumentException('Message was not found.');
        $this->assertConversationAccess($actorId,(int)$message['conversation_id'],$identity);
        if(!$this->isSender($message,$identity))throw new AuthorizationException('Only the message author can edit it.');
        if(strtotime((string)$message['sent_at'])<time()-900)throw new DomainException('Messages can only be edited for 15 minutes after sending.');
        $this->repository->editMessage($messageId,$this->requiredString($body,self::MAX_BODY));
        $this->log($actorId,'message.edited','message',$messageId);
    }

    public function deleteMessage(int $actorId,int $messageId): void
    {
        $this->assertActor($actorId);$identity=$this->identity($actorId);$message=$this->repository->findMessage($messageId);
        if($message===null||$message['deleted_at']!==null)throw new InvalidArgumentException('Message was not found.');
        $this->assertConversationAccess($actorId,(int)$message['conversation_id'],$identity);
        if(!$this->isSender($message,$identity)&&!$this->authorization->hasPermission($actorId,'messages.manage'))throw new AuthorizationException('You cannot delete this message.');
        $this->repository->softDeleteMessage($messageId);$this->log($actorId,'message.deleted','message',$messageId);
    }

    public function markRead(int $actorId,int $conversationId): void
    {
        $this->assertActor($actorId);$identity=$this->identity($actorId);$this->assertConversationAccess($actorId,$conversationId,$identity);
        if(!$this->repository->participantExists($conversationId,$identity['user_id'],$identity['client_id']))throw new AuthorizationException('Only conversation participants can mark messages as read.');
        $this->repository->markRead($conversationId,$identity['user_id'],$identity['client_id']);
    }

    public function addParticipant(int $actorId,int $conversationId,?int $userId,?int $clientId): void
    {
        $this->assertActor($actorId);$this->authorization->assertPermission($actorId,'messages.manage');
        if(($userId===null)==($clientId===null))throw new InvalidArgumentException('Provide exactly one participant identity.');
        $conversation=$this->repository->findConversation($conversationId);
        if($conversation===null)throw new InvalidArgumentException('Conversation was not found.');
        if($clientId!==null){
            if($clientId!==(int)$conversation['client_id'])throw new DomainException('Only the conversation client can participate.');
            if($this->repository->participantExists($conversationId,null,$clientId))throw new DomainException('Participant already exists.');
            $this->repository->addClientParticipant($conversationId,$clientId);
        }else{
            if(!$this->repository->activeUser((int)$userId))throw new InvalidArgumentException('An active user is required.');
            if($conversation['project_id']!==null&&!$this->repository->userIsProjectMember((int)$conversation['project_id'],(int)$userId))throw new DomainException('The user must be a member of this project.');
            if($this->repository->participantExists($conversationId,$userId,null))throw new DomainException('Participant already exists.');
            $this->repository->addUserParticipant($conversationId,(int)$userId);
        }
        $this->log($actorId,'conversation.participant_added','conversation',$conversationId,['user_id'=>$userId,'client_id'=>$clientId]);
    }

    public function removeParticipant(int $actorId,int $conversationId,?int $userId,?int $clientId): void
    {
        $this->assertActor($actorId);$this->authorization->assertPermission($actorId,'messages.manage');
        if(($userId===null)==($clientId===null))throw new InvalidArgumentException('Provide exactly one participant identity.');
        $conversation=$this->repository->findConversation($conversationId);
        if($conversation===null)throw new InvalidArgumentException('Conversation was not found.');
        if($clientId!==null&&(int)$conversation['client_id']===$clientId)throw new DomainException('The primary client cannot be removed.');
        if($this->repository->countParticipants($conversationId)<=2)throw new DomainException('A conversation must retain at least two participants.');
        $this->repository->removeParticipant($conversationId,$userId,$clientId);
        $this->log($actorId,'conversation.participant_removed','conversation',$conversationId,['user_id'=>$userId,'client_id'=>$clientId]);
    }

    public function closeConversation(int $actorId,int $conversationId): void
    {
        $this->assertActor($actorId);
        $this->authorization->assertPermission($actorId,'messages.manage');
        $this->transaction(function()use($conversationId):void{
            if($this->repository->findConversationForUpdate($conversationId)===null)throw new InvalidArgumentException('Conversation was not found.');
            $this->repository->setConversationStatus($conversationId,'closed');
        });
        $this->log($actorId,'conversation.closed','conversation',$conversationId);
    }

    public function reopenConversation(int $actorId,int $conversationId): void
    {
        $this->assertActor($actorId);
        $this->authorization->assertPermission($actorId,'messages.manage');
        $this->transaction(function()use($conversationId):void{
            if($this->repository->findConversationForUpdate($conversationId)===null)throw new InvalidArgumentException('Conversation was not found.');
            $this->repository->setConversationStatus($conversationId,'open');
        });
        $this->log($actorId,'conversation.reopened','conversation',$conversationId);
    }

    public function uploadAttachment(int $actorId,int $messageId,array $upload): int
    {
        $this->assertActor($actorId);$identity=$this->identity($actorId);$message=$this->repository->findMessage($messageId);
        if($message===null||$message['deleted_at']!==null)throw new InvalidArgumentException('Message was not found.');
        $conversation=$this->assertConversationAccess($actorId,(int)$message['conversation_id'],$identity);
        if($conversation['status']!=='open')throw new DomainException('Conversation is closed.');
        if(!$this->isSender($message,$identity)&&!$this->authorization->hasPermission($actorId,'messages.manage'))throw new AuthorizationException('Only the message author can attach a file.');
        if(($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!isset($upload['tmp_name'],$upload['size'],$upload['name']))throw new InvalidArgumentException('File upload failed.');
        $tmp=(string)$upload['tmp_name'];
        if(!is_uploaded_file($tmp))throw new InvalidArgumentException('Invalid HTTP file upload.');
        $actualSize=filesize($tmp);$size=$actualSize===false?0:(int)$actualSize;
        if($size<1||$size>self::MAX_FILE_BYTES)throw new InvalidArgumentException('File size must be between 1 byte and 10 MB.');
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if(!is_string($mime)||!isset(self::MIME_EXTENSIONS[$mime]))throw new InvalidArgumentException('This file type is not allowed.');
        $original=$this->safeFilename((string)$upload['name']);$stored=bin2hex(random_bytes(20)).'.'.self::MIME_EXTENSIONS[$mime];
        $root=$this->storageRoot();$month=gmdate('Y/m');$relative=$month.'/'.$stored;$directory=$root.DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$month);
        if(!is_dir($directory)&&!mkdir($directory,0700,true)&&!is_dir($directory))throw new RuntimeException('Private attachment storage is unavailable.');
        $target=$directory.DIRECTORY_SEPARATOR.$stored;
        if(!move_uploaded_file($tmp,$target))throw new RuntimeException('Unable to store uploaded attachment.');
        @chmod($target,0600);
        try{
            $id=$this->transaction(function()use($actorId,$messageId,$identity,$original,$stored,$relative,$mime,$size):int{
                $currentMessage=$this->repository->findMessage($messageId);
                if($currentMessage===null||$currentMessage['deleted_at']!==null)throw new InvalidArgumentException('Message was not found.');
                $lockedConversation=$this->repository->findConversationForUpdate((int)$currentMessage['conversation_id']);
                if($lockedConversation===null)throw new InvalidArgumentException('Conversation was not found.');
                $conversation=$this->assertConversationAccess($actorId,(int)$currentMessage['conversation_id'],$identity);
                if($conversation['status']!=='open')throw new DomainException('Conversation is closed.');
                if(!$this->isSender($currentMessage,$identity)&&!$this->authorization->hasPermission($actorId,'messages.manage'))throw new AuthorizationException('Only the message author can attach a file.');
                return $this->repository->createAttachment(['message_id'=>$messageId,'uploaded_by'=>$identity['user_id'],'original_name'=>$original,'stored_name'=>$stored,'file_path'=>$relative,'mime_type'=>$mime,'file_size'=>$size]);
            });
        }catch(Throwable $e){@unlink($target);throw $e;}
        $this->log($actorId,'message.attachment_added','message_attachment',$id,['message_id'=>$messageId,'mime_type'=>$mime,'file_size'=>$size]);
        return $id;
    }

    public function attachmentForDownload(int $actorId,int $attachmentId): array
    {
        $this->assertActor($actorId);$identity=$this->identity($actorId);$attachment=$this->repository->findAttachment($attachmentId);
        if($attachment===null||$attachment['message_deleted_at']!==null)throw new InvalidArgumentException('Attachment was not found.');
        $this->assertConversationAccess($actorId,(int)$attachment['conversation_id'],$identity);
        if((int)$attachment['is_internal']===1&&$identity['client_id']!==null)throw new AuthorizationException('You cannot download this attachment.');
        $root=$this->storageRoot();$relative=(string)$attachment['file_path'];
        if(!preg_match('#^\d{4}/\d{2}/[a-f0-9]{40}\.(pdf|jpg|png|webp|txt|csv)$#D',$relative))throw new RuntimeException('Attachment path is invalid.');
        $path=realpath($root.DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$relative));
        if($path===false||!is_file($path)||!str_starts_with($path,$root.DIRECTORY_SEPARATOR))throw new InvalidArgumentException('Attachment file was not found.');
        return ['path'=>$path,'name'=>(string)$attachment['original_name'],'mime'=>(string)$attachment['mime_type'],'size'=>(int)$attachment['file_size']];
    }

    private function assertConversationAccess(int $actorId,int $conversationId,array $identity): array
    {
        $this->assertActor($actorId);$conversation=$this->repository->findConversation($conversationId);
        if($conversation===null)throw new InvalidArgumentException('Conversation was not found.');
        if($this->authorization->hasPermission($actorId,'messages.view'))return $conversation;
        if(!$this->repository->participantExists($conversationId,$identity['user_id'],$identity['client_id']))throw new AuthorizationException('You are not a participant in this conversation.');
        return $conversation;
    }

    private function assertProjectAccess(int $actorId,int $projectId,array $identity): void
    {
        if($this->authorization->hasPermission($actorId,'projects.view'))return;
        $project=$this->repository->findProject($projectId);
        if($project===null)throw new InvalidArgumentException('Project was not found.');
        $client=$identity['client_id']!==null&&$identity['client_id']===(int)$project['client_id'];
        $member=$identity['user_id']!==null&&$this->repository->userIsProjectMember($projectId,$actorId);
        if(!$client&&!$member)throw new AuthorizationException('You cannot access this project.');
    }

    private function identity(int $actorId): array
    {
        $clientId=$this->repository->findClientIdForUser($actorId);
        return $clientId===null?['user_id'=>$actorId,'client_id'=>null]:['user_id'=>null,'client_id'=>$clientId];
    }

    private function assertActor(int $actorId): void
    {
        if($actorId<1||!$this->repository->activeUser($actorId))throw new AuthorizationException('An active account is required.');
    }

    private function isSender(array $message,array $identity): bool
    {
        return $identity['user_id']!==null?(int)($message['sender_user_id']??0)===$identity['user_id']:(int)($message['sender_client_id']??0)===$identity['client_id'];
    }

    private function storageRoot(): string
    {
        $configured=trim((string)($this->config['messaging']['storage_path']??''));
        if($configured===''&&($this->config['environment']??'production')==='production')throw new RuntimeException('MESSAGE_STORAGE_PATH must be configured in production.');
        $windowsAbsolute=strlen($configured)>=3&&ctype_alpha($configured[0])&&$configured[1]===':'&&($configured[2]===chr(92)||$configured[2]==='/');
        $uncAbsolute=str_starts_with($configured,chr(92).chr(92));
        if($configured!==''&&!str_starts_with($configured,DIRECTORY_SEPARATOR)&&!$windowsAbsolute&&!$uncAbsolute)throw new RuntimeException('MESSAGE_STORAGE_PATH must be an absolute path.');
        $root=$configured!==''?$configured:rtrim(sys_get_temp_dir(),DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'ctg-private-message-attachments';
        if(!is_dir($root)&&!mkdir($root,0700,true)&&!is_dir($root))throw new RuntimeException('Private attachment storage is unavailable.');
        $real=realpath($root);if($real===false)throw new RuntimeException('Private attachment storage is unavailable.');
        $doc=isset($_SERVER['DOCUMENT_ROOT'])?realpath((string)$_SERVER['DOCUMENT_ROOT']):false;
        if($doc!==false){$publicPrefix=rtrim($doc,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;if($real===$doc||str_starts_with($real,$publicPrefix))throw new RuntimeException('Attachment storage must be outside the public document root.');}
        return $real;
    }

    private function safeFilename(string $name): string
    {
        $name=str_replace(["\\","/","\0"],'',basename($name));
        $name=preg_replace('/[^\pL\pN._ -]/u','_',trim($name))??'attachment';
        $name=trim($name," .\t\n\r\0\x0B");if($name==='')$name='attachment';
        return function_exists('mb_substr')?mb_substr($name,0,240,'UTF-8'):substr($name,0,240);
    }

    private function requiredString(mixed $value,int $max): string
    {
        if(!is_string($value))throw new InvalidArgumentException('Message body is required.');
        $value=trim($value);$length=preg_match_all('/./us',$value);
        if($value===''||$length===false||$length>$max)throw new InvalidArgumentException('Message body is invalid.');
        return $value;
    }

    private function optionalString(mixed $value,int $max): ?string
    {
        if($value===null||$value==='')return null;
        if(!is_string($value))throw new InvalidArgumentException('Conversation title is invalid.');
        $value=trim($value);$length=preg_match_all('/./us',$value);
        if($length===false||$length>$max)throw new InvalidArgumentException('Conversation title is too long.');
        return $value===''?null:$value;
    }

    private function transaction(callable $callback): mixed
    {
        $nested=$this->pdo->inTransaction();$savepoint='ctg_phase7_'.bin2hex(random_bytes(4));
        if($nested)$this->pdo->exec('SAVEPOINT '.$savepoint);else $this->pdo->beginTransaction();
        try{$result=$callback();if($nested)$this->pdo->exec('RELEASE SAVEPOINT '.$savepoint);else $this->pdo->commit();return $result;}
        catch(Throwable $e){if($nested)$this->pdo->exec('ROLLBACK TO SAVEPOINT '.$savepoint);elseif($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    private function log(int $actor,string $action,string $entity,int $id,array $metadata=[]): void
    {
        ActivityLogService::record($actor,$action,null,$metadata,$entity,$id);
    }
}
