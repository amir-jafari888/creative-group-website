<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class MessagingServiceTest extends TestCase
{
    private PDO $pdo;
    private MessagingService $service;

    protected function setUp(): void
    {
        if(!in_array('sqlite',PDO::getAvailableDrivers(),true))self::markTestSkipped('PDO SQLite is required.');
        $this->pdo=new PDO('sqlite::memory:');$this->pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
        $ddl=[
            'CREATE TABLE roles(id INTEGER PRIMARY KEY,name TEXT,display_name TEXT,description TEXT)',
            'CREATE TABLE permissions(id INTEGER PRIMARY KEY,name TEXT,display_name TEXT,description TEXT)',
            'CREATE TABLE user_roles(user_id INTEGER,role_id INTEGER)',
            'CREATE TABLE role_permissions(role_id INTEGER,permission_id INTEGER)',
            'CREATE TABLE users(id INTEGER PRIMARY KEY,full_name TEXT,email TEXT,status TEXT,deleted_at TEXT)',
            'CREATE TABLE clients(id INTEGER PRIMARY KEY,user_id INTEGER UNIQUE,name TEXT,email TEXT,status TEXT,deleted_at TEXT)',
            'CREATE TABLE projects(id INTEGER PRIMARY KEY,client_id INTEGER,title TEXT,deleted_at TEXT)',
            'CREATE TABLE team_members(id INTEGER PRIMARY KEY,user_id INTEGER,full_name TEXT,status TEXT)',
            'CREATE TABLE project_members(project_id INTEGER,team_member_id INTEGER)',
            'CREATE TABLE project_requests(id INTEGER PRIMARY KEY,client_id INTEGER,title TEXT,status TEXT)',
            'CREATE TABLE conversations(id INTEGER PRIMARY KEY AUTOINCREMENT,client_id INTEGER,project_id INTEGER,request_id INTEGER,title TEXT,status TEXT,created_by INTEGER,last_message_at TEXT,created_at TEXT DEFAULT CURRENT_TIMESTAMP,updated_at TEXT DEFAULT CURRENT_TIMESTAMP)',
            'CREATE TABLE conversation_participants(id INTEGER PRIMARY KEY AUTOINCREMENT,conversation_id INTEGER,user_id INTEGER,client_id INTEGER,participant_role TEXT,joined_at TEXT DEFAULT CURRENT_TIMESTAMP,last_read_at TEXT)',
            'CREATE TABLE messages(id INTEGER PRIMARY KEY AUTOINCREMENT,conversation_id INTEGER,sender_user_id INTEGER,sender_client_id INTEGER,message_type TEXT,body TEXT,is_internal INTEGER,sent_at TEXT DEFAULT CURRENT_TIMESTAMP,edited_at TEXT,deleted_at TEXT)',
            'CREATE TABLE message_attachments(id INTEGER PRIMARY KEY AUTOINCREMENT,message_id INTEGER,uploaded_by INTEGER,original_name TEXT,stored_name TEXT,file_path TEXT,mime_type TEXT,file_size INTEGER,created_at TEXT DEFAULT CURRENT_TIMESTAMP)',
            'CREATE TABLE activity_logs(id INTEGER PRIMARY KEY,user_id INTEGER,action TEXT,entity_type TEXT,entity_id INTEGER,description TEXT,ip_address TEXT,metadata TEXT)',
        ];
        foreach($ddl as $sql)$this->pdo->exec($sql);
        $this->pdo->exec("INSERT INTO roles VALUES(1,'manager','Manager',NULL),(2,'staff','Staff',NULL)");
        $this->pdo->exec("INSERT INTO permissions VALUES(1,'messages.view','Messages view',NULL),(2,'messages.manage','Messages manage',NULL),(3,'projects.view','Projects view',NULL),(4,'requests.view','Requests view',NULL),(5,'requests.manage','Requests manage',NULL)");
        $this->pdo->exec('INSERT INTO role_permissions SELECT 1,id FROM permissions');
        $this->pdo->exec('INSERT INTO role_permissions VALUES(2,1)');
        $this->pdo->exec('INSERT INTO user_roles VALUES(1,1),(6,2)');
        $this->pdo->exec("INSERT INTO users VALUES(1,'Manager','manager@example.test','active',NULL),(2,'Team member','team@example.test','active',NULL),(3,'Client A','a@example.test','active',NULL),(4,'Client B','b@example.test','active',NULL),(5,'Team two','team2@example.test','active',NULL),(6,'Read-only viewer','viewer@example.test','active',NULL)");
        $this->pdo->exec("INSERT INTO clients VALUES(1,3,'Client A','a@example.test','active',NULL),(2,4,'Client B','b@example.test','active',NULL)");
        $this->pdo->exec("INSERT INTO projects VALUES(10,1,'Project A',NULL),(20,2,'Project B',NULL)");
        $this->pdo->exec("INSERT INTO team_members VALUES(1,2,'Team member','active'),(2,5,'Team two','active')");
        $this->pdo->exec('INSERT INTO project_members VALUES(10,1),(10,2)');
        $this->pdo->exec("INSERT INTO project_requests VALUES(100,1,'Request A','accepted')");
        $this->service=new MessagingService($this->pdo,['messaging'=>['storage_path'=>sys_get_temp_dir().'/ctg-messaging-test-'.bin2hex(random_bytes(4))]]);
    }

    public function testProjectConversationIsCreatedOnceWithClientAndTeamParticipants(): void
    {
        $id=$this->service->openConversation(1,10,null,'Project discussion');
        self::assertSame($id,$this->service->openConversation(1,10,null,'Ignored duplicate'));
        self::assertSame(4,(int)$this->pdo->query('SELECT COUNT(*) FROM conversation_participants WHERE conversation_id='.$id)->fetchColumn());
        self::assertSame(1,(int)$this->pdo->query('SELECT COUNT(*) FROM conversations WHERE project_id=10')->fetchColumn());
    }

    public function testClientCanOnlyAccessOwnConversation(): void
    {
        $id=$this->service->openConversation(1,10,null);
        self::assertSame($id,$this->service->getConversation(3,$id)['id']);
        $this->expectException(AuthorizationException::class);
        $this->service->getConversation(4,$id);
    }

    public function testProjectMemberCanReadConversationButUnrelatedUserCannot(): void
    {
        $id=$this->service->openConversation(1,10,null);
        self::assertSame($id,$this->service->getConversation(2,$id)['id']);
        $this->expectException(AuthorizationException::class);
        $this->service->getConversation(4,$id);
    }

    public function testInternalMessagesAreHiddenFromClientButVisibleToTeam(): void
    {
        $id=$this->service->openConversation(1,10,null);
        $this->service->sendMessage(1,$id,'Internal note',true);
        $this->service->sendMessage(2,$id,'Team response');
        self::assertCount(2,$this->service->listMessages(2,$id)['data']);
        self::assertCount(1,$this->service->listMessages(3,$id)['data']);
    }

    public function testManagerJoinsOnFirstReplyButReadOnlyViewerCannotSend(): void
    {
        $id=$this->service->openConversation(1,10,null);
        $this->pdo->exec('DELETE FROM conversation_participants WHERE conversation_id='.$id.' AND user_id=1');
        self::assertSame($id,$this->service->getConversation(1,$id)['id']);
        $messageId=$this->service->sendMessage(1,$id,'Manager reply');
        self::assertGreaterThan(0,$messageId);
        self::assertSame(1,(int)$this->pdo->query('SELECT COUNT(*) FROM conversation_participants WHERE conversation_id='.$id.' AND user_id=1')->fetchColumn());
        self::assertSame($id,$this->service->getConversation(6,$id)['id']);
        $this->expectException(AuthorizationException::class);
        $this->service->sendMessage(6,$id,'Read-only viewer reply');
    }

    public function testGlobalViewerHasNoUnreadCountUntilTheyJoin(): void
    {
        $id=$this->service->openConversation(1,10,null);
        $this->pdo->exec('DELETE FROM conversation_participants WHERE conversation_id='.$id.' AND user_id=1');
        $this->service->sendMessage(3,$id,'Client message');
        $list=$this->service->listConversations(1);
        $row=array_values(array_filter($list['data'],static fn(array $item):bool=>(int)$item['id']===$id))[0];
        self::assertSame(0,(int)$row['unread_count']);
    }

    public function testClientCannotSendInternalMessage(): void
    {
        $id=$this->service->openConversation(1,10,null);
        $this->expectException(AuthorizationException::class);
        $this->service->sendMessage(3,$id,'Private note',true);
    }

    public function testMessagesCanBeEditedOnlyByTheirAuthor(): void
    {
        $id=$this->service->openConversation(1,10,null);
        $message=$this->service->sendMessage(3,$id,'Original message');
        $this->expectException(AuthorizationException::class);
        $this->service->editMessage(2,$message,'Changed by another user');
    }

    public function testMessageAuthorCanEditAndDeleteOwnMessage(): void
    {
        $id=$this->service->openConversation(1,10,null);
        $message=$this->service->sendMessage(3,$id,'Original message');
        $this->service->editMessage(3,$message,'Updated message');
        self::assertSame('Updated message',$this->pdo->query('SELECT body FROM messages WHERE id='.$message)->fetchColumn());
        $this->service->deleteMessage(3,$message);
        self::assertNull($this->pdo->query('SELECT body FROM messages WHERE id='.$message)->fetchColumn());
    }

    public function testClosedConversationRejectsNewMessages(): void
    {
        $id=$this->service->openConversation(1,10,null);
        $this->service->closeConversation(1,$id);
        $this->expectException(DomainException::class);
        $this->service->sendMessage(3,$id,'Cannot send');
    }

    public function testUnreadCountsDropAfterParticipantMarksConversationRead(): void
    {
        $id=$this->service->openConversation(1,10,null);
        $this->service->sendMessage(1,$id,'A message for the client');
        $clientList=$this->service->listConversations(3);
        self::assertSame(1,(int)$clientList['data'][0]['unread_count']);
        $this->service->markRead(3,$id);
        $clientList=$this->service->listConversations(3);
        self::assertSame(0,(int)$clientList['data'][0]['unread_count']);
    }

    public function testMessageHistoryIncludesOnlySafeAttachmentMetadata(): void
    {
        $id=$this->service->openConversation(1,10,null);
        $message=$this->service->sendMessage(3,$id,'A file is attached');
        $q=$this->pdo->prepare("INSERT INTO message_attachments(message_id,uploaded_by,original_name,stored_name,file_path,mime_type,file_size) VALUES(?,NULL,?,?,?,'application/pdf',123)");
        $q->execute([$message,'proposal.pdf','random.pdf','2026/12/'.str_repeat('a',40).'.pdf']);
        $row=$this->service->listMessages(3,$id)['data'][0];
        self::assertSame('proposal.pdf',$row['attachments'][0]['original_name']);
        self::assertArrayNotHasKey('file_path',$row['attachments'][0]);
    }

    public function testClientCannotDownloadInternalMessageAttachment(): void
    {
        $id=$this->service->openConversation(1,10,null);
        $message=$this->service->sendMessage(1,$id,'Private team note',true);
        $q=$this->pdo->prepare("INSERT INTO message_attachments(message_id,uploaded_by,original_name,stored_name,file_path,mime_type,file_size) VALUES(?,1,'private.pdf','random.pdf',?,'application/pdf',123)");
        $q->execute([$message,'2026/12/'.str_repeat('b',40).'.pdf']);
        $attachment=(int)$this->pdo->lastInsertId();
        $this->expectException(AuthorizationException::class);
        $this->service->attachmentForDownload(3,$attachment);
    }

    public function testProductionAttachmentDownloadRequiresConfiguredStoragePath(): void
    {
        $id=$this->service->openConversation(1,10,null);
        $message=$this->service->sendMessage(3,$id,'A stored file');
        $q=$this->pdo->prepare("INSERT INTO message_attachments(message_id,uploaded_by,original_name,stored_name,file_path,mime_type,file_size) VALUES(?,NULL,'file.pdf','".str_repeat('c',40).".pdf','2026/12/".str_repeat('c',40).".pdf','application/pdf',100)");
        $q->execute([$message]);
        $attachment=(int)$this->pdo->lastInsertId();
        $this->expectException(RuntimeException::class);
        (new MessagingService($this->pdo,[]))->attachmentForDownload(3,$attachment);
    }

    public function testClientCanMarkConversationAsRead(): void
    {
        $id=$this->service->openConversation(1,10,null);
        $this->service->markRead(3,$id);
        self::assertNotFalse($this->pdo->query('SELECT last_read_at FROM conversation_participants WHERE conversation_id='.$id.' AND client_id=1')->fetchColumn());
    }

    public function testRequestConversationCanBeOpenedByItsOwnClient(): void
    {
        $id=$this->service->openConversation(3,null,100,'Request conversation');
        self::assertSame(100,(int)$this->service->getConversation(3,$id)['request_id']);
    }

    public function testOnlyManagersCanManageParticipants(): void
    {
        $id=$this->service->openConversation(1,null,100);
        $this->service->addParticipant(1,$id,5,null);
        self::assertSame(3,(int)$this->pdo->query('SELECT COUNT(*) FROM conversation_participants WHERE conversation_id='.$id)->fetchColumn());
        $this->expectException(AuthorizationException::class);
        $this->service->removeParticipant(2,$id,5,null);
    }

    public function testInvalidUploadIsRejected(): void
    {
        $id=$this->service->openConversation(1,10,null);
        $message=$this->service->sendMessage(3,$id,'File follows');
        $this->expectException(InvalidArgumentException::class);
        $this->service->uploadAttachment(3,$message,['error'=>UPLOAD_ERR_NO_FILE]);
    }

    public function testConversationMustBelongToExactlyOneContext(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->openConversation(1,10,100);
    }
}
