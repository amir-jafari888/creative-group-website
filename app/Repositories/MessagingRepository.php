<?php
declare(strict_types=1);

final class MessagingRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function findConversation(int $id): ?array
    {
        $q=$this->pdo->prepare('SELECT * FROM conversations WHERE id=:id LIMIT 1');
        $q->execute(['id'=>$id]);$r=$q->fetch(PDO::FETCH_ASSOC);return $r===false?null:$r;
    }

    public function findConversationForUpdate(int $id): ?array
    {
        $sql='SELECT * FROM conversations WHERE id=:id LIMIT 1';
        if($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql')$sql.=' FOR UPDATE';
        $q=$this->pdo->prepare($sql);$q->execute(['id'=>$id]);$row=$q->fetch(PDO::FETCH_ASSOC);
        return $row===false?null:$row;
    }

    public function createConversation(array $data): int
    {
        $q=$this->pdo->prepare('INSERT INTO conversations (client_id,project_id,request_id,title,status,created_by) VALUES (:client_id,:project_id,:request_id,:title,\'open\',:created_by)');
        $q->execute($data);return (int)$this->pdo->lastInsertId();
    }

    public function findExistingProjectConversation(int $projectId): ?int
    {
        $q=$this->pdo->prepare("SELECT id FROM conversations WHERE project_id=:id AND status='open' ORDER BY id LIMIT 1");
        $q->execute(['id'=>$projectId]);$v=$q->fetchColumn();return $v===false?null:(int)$v;
    }

    public function findExistingRequestConversation(int $requestId): ?int
    {
        $q=$this->pdo->prepare("SELECT id FROM conversations WHERE request_id=:id AND status='open' ORDER BY id LIMIT 1");
        $q->execute(['id'=>$requestId]);$v=$q->fetchColumn();return $v===false?null:(int)$v;
    }

    public function addUserParticipant(int $conversationId,int $userId,string $role='member'): void
    {
        $q=$this->pdo->prepare('INSERT INTO conversation_participants (conversation_id,user_id,client_id,participant_role) VALUES (:conversation_id,:user_id,NULL,:role)');
        $q->execute(['conversation_id'=>$conversationId,'user_id'=>$userId,'role'=>$role]);
    }

    public function addClientParticipant(int $conversationId,int $clientId,string $role='client'): void
    {
        $q=$this->pdo->prepare('INSERT INTO conversation_participants (conversation_id,user_id,client_id,participant_role) VALUES (:conversation_id,NULL,:client_id,:role)');
        $q->execute(['conversation_id'=>$conversationId,'client_id'=>$clientId,'role'=>$role]);
    }

    public function participantExists(int $conversationId,?int $userId,?int $clientId): bool
    {
        if($userId!==null){$q=$this->pdo->prepare('SELECT 1 FROM conversation_participants WHERE conversation_id=:conversation_id AND user_id=:id');$q->execute(['conversation_id'=>$conversationId,'id'=>$userId]);}
        else{$q=$this->pdo->prepare('SELECT 1 FROM conversation_participants WHERE conversation_id=:conversation_id AND client_id=:id');$q->execute(['conversation_id'=>$conversationId,'id'=>$clientId]);}
        return $q->fetchColumn()!==false;
    }

    public function removeParticipant(int $conversationId,?int $userId,?int $clientId): void
    {
        if($userId!==null){$q=$this->pdo->prepare('DELETE FROM conversation_participants WHERE conversation_id=:conversation_id AND user_id=:id');$q->execute(['conversation_id'=>$conversationId,'id'=>$userId]);}
        else{$q=$this->pdo->prepare('DELETE FROM conversation_participants WHERE conversation_id=:conversation_id AND client_id=:id');$q->execute(['conversation_id'=>$conversationId,'id'=>$clientId]);}
        if($q->rowCount()===0)throw new InvalidArgumentException('Conversation participant was not found.');
    }

    public function listParticipants(int $conversationId): array
    {
        $q=$this->pdo->prepare("SELECT cp.id,cp.user_id,cp.client_id,cp.participant_role,cp.joined_at,cp.last_read_at,
            COALESCE(u.full_name,c.name) AS display_name
            FROM conversation_participants cp
            LEFT JOIN users u ON u.id=cp.user_id
            LEFT JOIN clients c ON c.id=cp.client_id
            WHERE cp.conversation_id=:id ORDER BY cp.joined_at,cp.id");
        $q->execute(['id'=>$conversationId]);return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listConversations(?int $userId,?int $clientId,bool $all,int $page,int $perPage): array
    {
        $where='1=1';$params=[];
        if(!$all){
            if($userId!==null){$where='EXISTS(SELECT 1 FROM conversation_participants cp WHERE cp.conversation_id=c.id AND cp.user_id=:filter_user)';$params['filter_user']=$userId;}
            else{$where='EXISTS(SELECT 1 FROM conversation_participants cp WHERE cp.conversation_id=c.id AND cp.client_id=:filter_client)';$params['filter_client']=$clientId;}
        }
        $count=$this->pdo->prepare("SELECT COUNT(*) FROM conversations c WHERE $where");$count->execute($params);
        if($userId!==null){
            $mine='mine.user_id=:participant_id';$unread="(m.sender_user_id IS NULL OR m.sender_user_id<>:sender_id)";
            $params['participant_id']=$userId;$params['sender_id']=$userId;
        }else{
            $mine='mine.client_id=:participant_id';$unread="(m.sender_client_id IS NULL OR m.sender_client_id<>:sender_id) AND m.is_internal=0";
            $params['participant_id']=$clientId;$params['sender_id']=$clientId;
        }
        $q=$this->pdo->prepare("SELECT c.*,(SELECT COUNT(*) FROM messages m WHERE m.conversation_id=c.id AND m.deleted_at IS NULL AND mine.id IS NOT NULL AND $unread AND (mine.last_read_at IS NULL OR m.sent_at>mine.last_read_at)) AS unread_count,
            (SELECT COUNT(*) FROM messages m2 WHERE m2.conversation_id=c.id AND m2.deleted_at IS NULL AND (m2.is_internal=0 OR :client_mode=0)) AS message_count
            FROM conversations c LEFT JOIN conversation_participants mine ON mine.conversation_id=c.id AND $mine
            WHERE $where ORDER BY COALESCE(c.last_message_at,c.created_at) DESC,c.id DESC LIMIT :limit OFFSET :offset");
        foreach($params as $k=>$v)$q->bindValue(':'.$k,$v);
        $q->bindValue(':client_mode',$clientId===null?0:1,PDO::PARAM_INT);
        $q->bindValue(':limit',$perPage,PDO::PARAM_INT);$q->bindValue(':offset',($page-1)*$perPage,PDO::PARAM_INT);$q->execute();
        return ['data'=>$q->fetchAll(PDO::FETCH_ASSOC),'pagination'=>['page'=>$page,'per_page'=>$perPage,'total'=>(int)$count->fetchColumn(),'total_pages'=>0]];
    }

    public function listMessages(int $conversationId,bool $includeInternal,int $page,int $perPage): array
    {
        $where='m.conversation_id=:conversation_id AND m.deleted_at IS NULL';$params=['conversation_id'=>$conversationId];
        if(!$includeInternal)$where.=' AND m.is_internal=0';
        $count=$this->pdo->prepare("SELECT COUNT(*) FROM messages m WHERE $where");$count->execute($params);
        $q=$this->pdo->prepare("SELECT m.id,m.conversation_id,m.sender_user_id,m.sender_client_id,m.message_type,m.body,m.is_internal,m.sent_at,m.edited_at,
            COALESCE(u.full_name,c.name) AS sender_name
            FROM messages m LEFT JOIN users u ON u.id=m.sender_user_id LEFT JOIN clients c ON c.id=m.sender_client_id
            WHERE $where ORDER BY m.sent_at DESC,m.id DESC LIMIT :limit OFFSET :offset");
        foreach($params as $k=>$v)$q->bindValue(':'.$k,$v);$q->bindValue(':limit',$perPage,PDO::PARAM_INT);$q->bindValue(':offset',($page-1)*$perPage,PDO::PARAM_INT);$q->execute();
        $rows=array_reverse($q->fetchAll(PDO::FETCH_ASSOC));
        return ['data'=>$rows,'pagination'=>['page'=>$page,'per_page'=>$perPage,'total'=>(int)$count->fetchColumn(),'total_pages'=>0]];
    }

    public function attachmentsForMessages(array $messageIds): array
    {
        if($messageIds===[])return [];
        $placeholders=[];$params=[];
        foreach(array_values($messageIds) as $i=>$id){$key='message_'.$i;$placeholders[]=':'.$key;$params[$key]=(int)$id;}
        $q=$this->pdo->prepare('SELECT id,message_id,original_name,mime_type,file_size,created_at FROM message_attachments WHERE message_id IN ('.implode(',',$placeholders).') ORDER BY id');
        $q->execute($params);$rows=$q->fetchAll(PDO::FETCH_ASSOC);$grouped=[];
        foreach($rows as $row)$grouped[(int)$row['message_id']][]=$row;
        return $grouped;
    }

    public function createMessage(array $data): int
    {
        $q=$this->pdo->prepare('INSERT INTO messages (conversation_id,sender_user_id,sender_client_id,message_type,body,is_internal) VALUES (:conversation_id,:sender_user_id,:sender_client_id,\'text\',:body,:is_internal)');
        $q->execute($data);return (int)$this->pdo->lastInsertId();
    }

    public function findMessage(int $id): ?array
    {
        $q=$this->pdo->prepare('SELECT * FROM messages WHERE id=:id LIMIT 1');$q->execute(['id'=>$id]);$r=$q->fetch(PDO::FETCH_ASSOC);return $r===false?null:$r;
    }

    public function editMessage(int $id,string $body): void
    {
        $q=$this->pdo->prepare('UPDATE messages SET body=:body,edited_at=CURRENT_TIMESTAMP WHERE id=:id AND deleted_at IS NULL');
        $q->execute(['body'=>$body,'id'=>$id]);
    }

    public function softDeleteMessage(int $id): void
    {
        $q=$this->pdo->prepare('UPDATE messages SET deleted_at=CURRENT_TIMESTAMP,body=NULL WHERE id=:id AND deleted_at IS NULL');
        $q->execute(['id'=>$id]);
    }

    public function touchConversation(int $id): void
    {
        $q=$this->pdo->prepare('UPDATE conversations SET last_message_at=CURRENT_TIMESTAMP WHERE id=:id');$q->execute(['id'=>$id]);
    }

    public function markRead(int $conversationId,?int $userId,?int $clientId): void
    {
        if($userId!==null){$q=$this->pdo->prepare('UPDATE conversation_participants SET last_read_at=CURRENT_TIMESTAMP WHERE conversation_id=:conversation_id AND user_id=:id');$q->execute(['conversation_id'=>$conversationId,'id'=>$userId]);}
        else{$q=$this->pdo->prepare('UPDATE conversation_participants SET last_read_at=CURRENT_TIMESTAMP WHERE conversation_id=:conversation_id AND client_id=:id');$q->execute(['conversation_id'=>$conversationId,'id'=>$clientId]);}
    }

    public function setConversationStatus(int $id,string $status): void
    {
        $q=$this->pdo->prepare('UPDATE conversations SET status=:status WHERE id=:id');$q->execute(['status'=>$status,'id'=>$id]);
    }

    public function createAttachment(array $data): int
    {
        $q=$this->pdo->prepare('INSERT INTO message_attachments (message_id,uploaded_by,original_name,stored_name,file_path,mime_type,file_size) VALUES (:message_id,:uploaded_by,:original_name,:stored_name,:file_path,:mime_type,:file_size)');
        $q->execute($data);return (int)$this->pdo->lastInsertId();
    }

    public function findAttachment(int $id): ?array
    {
        $q=$this->pdo->prepare('SELECT a.*,m.conversation_id,m.sender_user_id,m.sender_client_id,m.deleted_at AS message_deleted_at,m.is_internal FROM message_attachments a INNER JOIN messages m ON m.id=a.message_id WHERE a.id=:id LIMIT 1');
        $q->execute(['id'=>$id]);$r=$q->fetch(PDO::FETCH_ASSOC);return $r===false?null:$r;
    }

    public function countParticipants(int $conversationId): int
    {
        $q=$this->pdo->prepare('SELECT COUNT(*) FROM conversation_participants WHERE conversation_id=:id');$q->execute(['id'=>$conversationId]);return (int)$q->fetchColumn();
    }

    public function findProjectForUpdate(int $projectId): ?array
    {
        $sql='SELECT id,client_id,title FROM projects WHERE id=:id AND deleted_at IS NULL LIMIT 1';
        if($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql')$sql.=' FOR UPDATE';
        $q=$this->pdo->prepare($sql);$q->execute(['id'=>$projectId]);$r=$q->fetch(PDO::FETCH_ASSOC);return $r===false?null:$r;
    }

    public function findRequestForUpdate(int $requestId): ?array
    {
        $sql='SELECT id,client_id,title,status FROM project_requests WHERE id=:id LIMIT 1';
        if($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql')$sql.=' FOR UPDATE';
        $q=$this->pdo->prepare($sql);$q->execute(['id'=>$requestId]);$r=$q->fetch(PDO::FETCH_ASSOC);return $r===false?null:$r;
    }

    public function userIdsWithPermission(string $permission): array
    {
        $q=$this->pdo->prepare("SELECT DISTINCT u.id FROM users u INNER JOIN user_roles ur ON ur.user_id=u.id INNER JOIN role_permissions rp ON rp.role_id=ur.role_id INNER JOIN permissions p ON p.id=rp.permission_id WHERE p.name=:permission AND u.status='active' AND u.deleted_at IS NULL");
        $q->execute(['permission'=>$permission]);return array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));
    }

    public function findProject(int $projectId): ?array
    {
        $q=$this->pdo->prepare('SELECT id,client_id,title FROM projects WHERE id=:id AND deleted_at IS NULL LIMIT 1');$q->execute(['id'=>$projectId]);$r=$q->fetch(PDO::FETCH_ASSOC);return $r===false?null:$r;
    }

    public function findRequest(int $requestId): ?array
    {
        $q=$this->pdo->prepare('SELECT id,client_id,title,status FROM project_requests WHERE id=:id LIMIT 1');$q->execute(['id'=>$requestId]);$r=$q->fetch(PDO::FETCH_ASSOC);return $r===false?null:$r;
    }

    public function findClientIdForUser(int $userId): ?int
    {
        if(!$this->columnExists('clients','user_id'))return null;
        $q=$this->pdo->prepare("SELECT id FROM clients WHERE user_id=:id AND status='active' AND deleted_at IS NULL LIMIT 1");$q->execute(['id'=>$userId]);$v=$q->fetchColumn();return $v===false?null:(int)$v;
    }

    public function projectMemberUserIds(int $projectId): array
    {
        $q=$this->pdo->prepare("SELECT tm.user_id FROM project_members pm INNER JOIN team_members tm ON tm.id=pm.team_member_id INNER JOIN users u ON u.id=tm.user_id AND u.status='active' AND u.deleted_at IS NULL WHERE pm.project_id=:id AND tm.status='active'");
        $q->execute(['id'=>$projectId]);return array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));
    }

    public function userIsProjectMember(int $projectId,int $userId): bool
    {
        $q=$this->pdo->prepare("SELECT 1 FROM project_members pm INNER JOIN team_members tm ON tm.id=pm.team_member_id WHERE pm.project_id=:project_id AND tm.user_id=:user_id AND tm.status='active'");$q->execute(['project_id'=>$projectId,'user_id'=>$userId]);return $q->fetchColumn()!==false;
    }

    public function activeUser(int $userId): bool
    {
        $q=$this->pdo->prepare("SELECT 1 FROM users WHERE id=:id AND status='active' AND deleted_at IS NULL");$q->execute(['id'=>$userId]);return $q->fetchColumn()!==false;
    }

    public function userHasPermission(int $userId,string $permission): bool
    {
        $auth=new AuthorizationService($this->pdo);return $auth->hasPermission($userId,$permission);
    }

    private function columnExists(string $table,string $column): bool
    {
        if($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'){$q=$this->pdo->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=:table AND COLUMN_NAME=:column');$q->execute(['table'=>$table,'column'=>$column]);return $q->fetchColumn()!==false;}
        if($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite'){foreach($this->pdo->query('PRAGMA table_info('.$table.')')->fetchAll(PDO::FETCH_ASSOC) as $row)if(($row['name']??null)===$column)return true;}
        return false;
    }
}
