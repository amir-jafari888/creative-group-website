<?php
declare(strict_types=1);

final class AdminController
{
    public static function handle(string $page,string $method,array $config,?array $user): array
    {
        if (!in_array($page,['admin','client-portal'],true)) return [];
        if ($user===null) {
            $_SESSION['auth_flash']=['type'=>'error','message'=>'برای ادامه وارد حساب کاربری شوید.'];
            header('Location: ?page=login',true,303); exit;
        }
        $pdo=DatabaseManager::connection();
        $actor=(int)$user['id'];
        if ($page==='client-portal') {
            $data=(new AdminPortalService($pdo))->clientOverview($actor);
            return ['portal'=>$data];
        }
        $service=new AdminPortalService($pdo);
        if ($method==='POST') {
            if (!Csrf::verify($_POST['_csrf']??null)) {
                $_SESSION['admin_flash']=['type'=>'error','message'=>'درخواست معتبر نیست. صفحه را تازه‌سازی کنید.'];
                header('Location: ?page=admin',true,303);exit;
            }
            try {
                $requests=new ClientRequestService($pdo,$config);
                $projects=new ProjectTaskService($pdo);
                $action=is_string($_POST['action']??null)?$_POST['action']:'';
                if($action==='request-status')$requests->transitionRequest($actor,(int)($_POST['id']??0),(string)($_POST['status']??''));
                elseif($action==='request-convert')$projects->createProjectFromAcceptedRequest($actor,(int)($_POST['id']??0));
                elseif($action==='contact-status')$requests->updateContactMessage($actor,(int)($_POST['id']??0),(string)($_POST['status']??''));
                elseif($action==='project-status')$projects->updateProjectStatus($actor,(int)($_POST['id']??0),(string)($_POST['status']??''));
                elseif($action==='content-create'){
                    $entity=(string)($_POST['entity']??'');
                    $json=is_string($_POST['payload']??null)?$_POST['payload']:'{}';
                    $payload=json_decode($json,true,32,JSON_THROW_ON_ERROR);
                    if(!is_array($payload)||array_is_list($payload))throw new InvalidArgumentException('محتوا باید یک شیء JSON باشد.');
                    (new ContentManagementService($pdo))->create($actor,$entity,$payload);
                }
                elseif($action==='content-archive')(new ContentManagementService($pdo))->archive($actor,(string)($_POST['entity']??''),(int)($_POST['id']??0));
                elseif($action==='content-update'){
                    $entity=(string)($_POST['entity']??'');$id=(int)($_POST['id']??0);
                    $payload=json_decode(is_string($_POST['payload']??null)?$_POST['payload']:'{}',true,32,JSON_THROW_ON_ERROR);
                    if(!is_array($payload)||array_is_list($payload))throw new InvalidArgumentException('محتوا باید یک شیء JSON باشد.');
                    (new ContentManagementService($pdo))->update($actor,$entity,$id,$payload);
                }
                elseif($action==='task-create'){
                    $payload=['title'=>$_POST['title']??null,'description'=>$_POST['description']??null,'priority'=>$_POST['priority']??'normal','start_date'=>$_POST['start_date']??null,'due_date'=>$_POST['due_date']??null,'assigned_to'=>($_POST['assigned_to']??'')===''?null:(int)$_POST['assigned_to']];
                    $projects->createTask($actor,(int)($_POST['project_id']??0),$payload);
                }
                elseif($action==='task-status')$projects->transitionTask($actor,(int)($_POST['id']??0),(string)($_POST['status']??''));
                elseif($action==='client-update')$requests->updateClient($actor,(int)($_POST['id']??0),['name'=>$_POST['name']??'','email'=>$_POST['email']??'','phone'=>$_POST['phone']??'']);
                elseif($action==='client-archive')$requests->archiveClient($actor,(int)($_POST['id']??0));
                elseif($action==='project-member-add')$projects->addProjectMember($actor,(int)($_POST['project_id']??0),(int)($_POST['team_member_id']??0),is_string($_POST['project_role']??null)?$_POST['project_role']:null);
                elseif($action==='role-revoke')(new RoleManagementService($pdo))->revokeRoleFromUser($actor,(int)($_POST['user_id']??0),(int)($_POST['role_id']??0));
                elseif($action==='role-create')(new RoleManagementService($pdo))->createRole($actor,(string)($_POST['name']??''),(string)($_POST['display_name']??''),is_string($_POST['description']??null)?$_POST['description']:null);
                elseif($action==='role-assign')(new RoleManagementService($pdo))->assignRoleToUser($actor,(int)($_POST['user_id']??0),(int)($_POST['role_id']??0));
                elseif($action==='role-revoke')(new RoleManagementService($pdo))->revokeRoleFromUser($actor,(int)($_POST['user_id']??0),(int)($_POST['role_id']??0));
                elseif($action==='role-sync'){
                    $ids=is_array($_POST['permission_ids']??null)?array_map('intval',$_POST['permission_ids']):[];
                    (new RoleManagementService($pdo))->syncRolePermissions($actor,(int)($_POST['role_id']??0),$ids);
                }
                elseif($action==='settings-set'){
                    $value=(string)($_POST['value']??'');$type=(string)($_POST['type']??'string');
                    (new ContentManagementService($pdo))->setSetting($actor,(string)($_POST['key']??''),$value,$type,(string)($_POST['group']??'general'),isset($_POST['public']));
                }
                else throw new InvalidArgumentException('عملیات ناشناخته است.');
                $_SESSION['admin_flash']=['type'=>'success','message'=>'عملیات با موفقیت انجام شد.'];
            } catch(Throwable $e) {
                error_log('[CTG][admin] '.$e::class.': '.$e->getMessage());
                $_SESSION['admin_flash']=['type'=>'error','message'=>$e instanceof InvalidArgumentException || $e instanceof DomainException ? $e->getMessage() : 'عملیات انجام نشد؛ مجوز و وضعیت رکورد را بررسی کنید.'];
            }
            $target=is_string($_POST['section']??null)?$_POST['section']:'dashboard';
            header('Location: ?page=admin&section='.rawurlencode($target),true,303);exit;
        }
        $auth=new AuthorizationService($pdo);
        $permissions=$auth->permissionsForUser($actor);
        if(!$auth->hasAnyPermission($actor,['clients.view','messages.view','requests.view','projects.view','services.manage','portfolio.manage','testimonials.manage','settings.manage','roles.manage'])){
            http_response_code(403);return ['forbidden'=>true];
        }
        $section=is_string($_GET['section']??null)?$_GET['section']:'dashboard';
        $allowed=['dashboard','clients','requests','contacts','projects','services','packages','portfolio','testimonials','settings','roles','tasks','conversations'];
        if(!in_array($section,$allowed,true)){$section='dashboard';http_response_code(404);}
        $data=$section==='dashboard'?$service->dashboard($actor):$service->section($actor,$section,max(1,(int)($_GET['p']??1)),is_string($_GET['status']??null)?$_GET['status']:'',(int)($_GET['project_id']??0));
        $flash=$_SESSION['admin_flash']??null;unset($_SESSION['admin_flash']);
        return ['section'=>$section,'data'=>$data,'permissions'=>$permissions,'flash'=>$flash];
    }
}
