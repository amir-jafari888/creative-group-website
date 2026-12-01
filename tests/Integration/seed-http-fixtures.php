<?php
declare(strict_types=1);

$dsn=getenv('CTG_MARIADB_DSN')?:'';
if(getenv('CTG_ALLOW_TEST_FIXTURES')!=='1')throw new RuntimeException('Refusing to seed test accounts without CTG_ALLOW_TEST_FIXTURES=1.');
if(!str_contains($dsn,'host=127.0.0.1')||!str_contains($dsn,'dbname=creative_technology_group'))throw new RuntimeException('HTTP fixtures are restricted to the disposable local CI database.');
$pdo=new PDO($dsn,getenv('CTG_MARIADB_USER')?:'',getenv('CTG_MARIADB_PASSWORD')?:'',[
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
]);
$roles=[];
foreach($pdo->query('SELECT id,name FROM roles') as $row)$roles[$row['name']]=(int)$row['id'];
$required=['super_admin','staff','customer'];
foreach($required as $role)if(!isset($roles[$role]))throw new RuntimeException('Missing seeded role: '.$role);
$password=password_hash('QA-Integration-Password-2026!',PASSWORD_DEFAULT);
$insertUser=$pdo->prepare('INSERT INTO users(full_name,email,password_hash,status) VALUES(?,?,?,\'active\')');
$users=[];
foreach([
 ['QA Admin','qa-admin@example.test','super_admin'],
 ['QA Staff','qa-staff@example.test','staff'],
 ['QA Client A','qa-client-a@example.test','customer'],
 ['QA Client B','qa-client-b@example.test','customer'],
] as [$name,$email,$role]){
    $insertUser->execute([$name,$email,$password]);
    $id=(int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO user_roles(user_id,role_id) VALUES(?,?)')->execute([$id,$roles[$role]]);
    $users[$role][]=$id;
}
[$admin,$staff,$clientA,$clientB]=[$users['super_admin'][0],$users['staff'][0],$users['customer'][0],$users['customer'][1]];
$insertClient=$pdo->prepare("INSERT INTO clients(user_id,name,email,client_type,status) VALUES(?,?,?,'individual','active')");
$insertClient->execute([$clientA,'QA Client A','qa-client-a@example.test']);$clientIdA=(int)$pdo->lastInsertId();
$insertClient->execute([$clientB,'QA Client B','qa-client-b@example.test']);$clientIdB=(int)$pdo->lastInsertId();
$team=$pdo->prepare("INSERT INTO team_members(user_id,full_name,email,status) VALUES(?,?,?,'active')");
$team->execute([$staff,'QA Staff','qa-staff@example.test']);$teamId=(int)$pdo->lastInsertId();
$project=$pdo->prepare("INSERT INTO projects(client_id,title,status,priority,currency,created_by) VALUES(?,?,'in_progress','normal','IRR',?)");
$project->execute([$clientIdA,'QA Client A Project',$admin]);$projectA=(int)$pdo->lastInsertId();
$project->execute([$clientIdB,'QA Client B Private Project',$admin]);$projectB=(int)$pdo->lastInsertId();
$pdo->prepare('INSERT INTO project_members(project_id,team_member_id,project_role) VALUES(?,?,?)')->execute([$projectA,$teamId,'developer']);
$task=$pdo->prepare("INSERT INTO tasks(project_id,assigned_to,created_by,title,status,priority,completed_at) VALUES(?,?,?,?,'completed','normal',CURRENT_TIMESTAMP)");
$task->execute([$projectA,$teamId,$admin,'QA completed task']);
$task2=$pdo->prepare("INSERT INTO tasks(project_id,assigned_to,created_by,title,status,priority) VALUES(?,?,?,?,'todo','normal')");
$task2->execute([$projectA,$teamId,$admin,'QA open task']);$taskId=(int)$pdo->lastInsertId();
$conversation=$pdo->prepare("INSERT INTO conversations(client_id,project_id,title,status,created_by) VALUES(?,?,?,'open',?)");
$conversation->execute([$clientIdA,$projectA,'QA Client A Conversation',$admin]);$conversationA=(int)$pdo->lastInsertId();
$conversation->execute([$clientIdB,$projectB,'QA Client B Conversation',$admin]);$conversationB=(int)$pdo->lastInsertId();
$participant=$pdo->prepare('INSERT INTO conversation_participants(conversation_id,user_id,client_id,participant_role) VALUES(?,?,?,?)');
foreach([[$conversationA,$admin,null,'manager'],[$conversationA,$staff,null,'member'],[$conversationA,null,$clientIdA,'client'],[$conversationB,$admin,null,'manager'],[$conversationB,null,$clientIdB,'client']] as $row)$participant->execute($row);
$message=$pdo->prepare('INSERT INTO messages(conversation_id,sender_user_id,sender_client_id,body,is_internal) VALUES(?,?,NULL,?,?)');
$message->execute([$conversationA,$admin,'QA internal note must stay private',1]);$internalMessage=(int)$pdo->lastInsertId();
$message->execute([$conversationA,$staff,'QA public team message',0]);
$attachment=$pdo->prepare("INSERT INTO message_attachments(message_id,uploaded_by,original_name,stored_name,file_path,mime_type,file_size) VALUES(?,?,'internal.pdf','".str_repeat('d',40).".pdf','2026/12/".str_repeat('d',40).".pdf','application/pdf',100)");
$attachment->execute([$internalMessage,$admin]);$internalAttachment=(int)$pdo->lastInsertId();
echo json_encode([
 'admin_user_id'=>$admin,'staff_user_id'=>$staff,'client_a_user_id'=>$clientA,'client_b_user_id'=>$clientB,
 'project_a_id'=>$projectA,'project_b_id'=>$projectB,'task_id'=>$taskId,
 'conversation_a_id'=>$conversationA,'conversation_b_id'=>$conversationB,'internal_attachment_id'=>$internalAttachment,
],JSON_THROW_ON_ERROR);
