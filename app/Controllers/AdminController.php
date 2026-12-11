<?php
declare(strict_types=1);

final class AdminController
{
    public static function handle(string $page,string $method,array $config,?array $user): array
    {
        if(!in_array($page,['admin','client-portal'],true))return [];
        if($user===null){$_SESSION['auth_flash']=['type'=>'error','message'=>'برای ادامه وارد حساب کاربری شوید.'];header('Location: ?page=login',true,303);exit;}
        $pdo=DatabaseManager::connection();$actor=(int)$user['id'];

        if($page==='client-portal'){
            if($method==='POST'){
                if(!Csrf::verify($_POST['_csrf']??null)){$_SESSION['auth_flash']=['type'=>'error','message'=>'درخواست معتبر نیست. صفحه را تازه‌سازی کنید.'];header('Location: ?page=client-portal&lang='.rawurlencode(is_string($_POST['lang']??null)?$_POST['lang']:'fa'),true,303);exit;}
                try{
                    $action=(string)($_POST['action']??'');
                    if($action==='feedback-submit'){
                        (new ClientRequestService($pdo,$config))->submitFeedback($actor,(int)($_POST['project_id']??0),(int)($_POST['rating']??0),is_string($_POST['comment']??null)?$_POST['comment']:null);
                        $_SESSION['auth_flash']=['type'=>'success','message'=>'بازخورد شما ثبت شد و پس از بررسی نمایش داده می‌شود.'];
                    }else throw new InvalidArgumentException('عملیات ناشناخته است.');
                }catch(Throwable $e){
                    error_log('[CTG][portal] '.$e::class.': '.$e->getMessage());
                    $_SESSION['auth_flash']=['type'=>'error','message'=>$e instanceof InvalidArgumentException||$e instanceof DomainException?$e->getMessage():'ثبت بازخورد انجام نشد.'];
                }
                header('Location: ?page=client-portal',true,303);exit;
            }
            $data=(new AdminPortalService($pdo))->clientOverview($actor);
            return ['portal'=>$data];
        }

        $service=new AdminPortalService($pdo);
        if($method==='POST'){
            if(!Csrf::verify($_POST['_csrf']??null)){$_SESSION['admin_flash']=['type'=>'error','message'=>'درخواست معتبر نیست. صفحه را تازه‌سازی کنید.'];header('Location: ?page=admin',true,303);exit;}
            try{
                $requests=new ClientRequestService($pdo,$config);$projects=new ProjectTaskService($pdo);$cms=new ContentManagementService($pdo);
                $action=is_string($_POST['action']??null)?$_POST['action']:'';
                if($action==='request-status')$requests->transitionRequest($actor,(int)($_POST['id']??0),(string)($_POST['status']??''));
                elseif($action==='request-assign')$requests->assignRequest($actor,(int)($_POST['id']??0),(int)($_POST['assigned_to']??0));
                elseif($action==='request-convert')$projects->createProjectFromAcceptedRequest($actor,(int)($_POST['id']??0));
                elseif($action==='contact-status')$requests->updateContactMessage($actor,(int)($_POST['id']??0),(string)($_POST['status']??''),($_POST['assigned_to']??'')===''?null:(int)$_POST['assigned_to']);
                elseif($action==='project-status')$projects->updateProjectStatus($actor,(int)($_POST['id']??0),(string)($_POST['status']??''));
                elseif($action==='project-update')$projects->updateProject($actor,(int)($_POST['id']??0),self::fields(['title','description','priority','budget','currency','start_date','deadline']));
                elseif($action==='project-member-add')$projects->addProjectMember($actor,(int)($_POST['project_id']??0),(int)($_POST['team_member_id']??0),is_string($_POST['project_role']??null)?$_POST['project_role']:null);
                elseif($action==='project-member-remove')$projects->removeProjectMember($actor,(int)($_POST['project_id']??0),(int)($_POST['team_member_id']??0));
                elseif($action==='task-create')$projects->createTask($actor,(int)($_POST['project_id']??0),self::taskFields());
                elseif($action==='task-update')$projects->updateTask($actor,(int)($_POST['id']??0),self::taskFields());
                elseif($action==='task-status')$projects->transitionTask($actor,(int)($_POST['id']??0),(string)($_POST['status']??''));
                elseif($action==='client-update')$requests->updateClient($actor,(int)($_POST['id']??0),self::fields(['name','email','phone','company_name','website','client_type','status','notes']));
                elseif($action==='client-archive')$requests->archiveClient($actor,(int)($_POST['id']??0));
                elseif($action==='client-link')$requests->linkClientToUser($actor,(int)($_POST['client_id']??0),(int)($_POST['user_id']??0));
                elseif($action==='feedback-moderate')$requests->moderateFeedback($actor,(int)($_POST['id']??0),(string)($_POST['status']??''));
                elseif($action==='content-save'){
                    $entity=(string)($_POST['entity']??'');$id=(int)($_POST['id']??0);$fields=self::normalizeContentFields(self::fields(['title_fa','title_en','slug','description_fa','description_en','content_fa','content_en','icon','image','status','display_order','service_id','name_fa','name_en','estimated_days','revision_count','is_custom','is_featured','is_active','package_id','is_included','currency_code','price','client_id','cover_image','project_url','project_date','person_name','company_name','job_title','avatar']));
                    $fields=self::storeContentImages($fields);
                    if($id>0)$cms->update($actor,$entity,$id,$fields);else $cms->create($actor,$entity,$fields);
                }
                elseif($action==='content-archive')$cms->archive($actor,(string)($_POST['entity']??''),(int)($_POST['id']??0));
                elseif($action==='category-services-sync')$cms->syncCategoryServices($actor,(int)($_POST['category_id']??0),array_map('intval',is_array($_POST['service_ids']??null)?$_POST['service_ids']:[]));
                elseif($action==='portfolio-services-sync')$cms->syncPortfolioServices($actor,(int)($_POST['portfolio_id']??0),array_map('intval',is_array($_POST['service_ids']??null)?$_POST['service_ids']:[]));
                elseif($action==='role-create')(new RoleManagementService($pdo))->createRole($actor,(string)($_POST['name']??''),(string)($_POST['display_name']??''),is_string($_POST['description']??null)?$_POST['description']:null);
                elseif($action==='role-assign')(new RoleManagementService($pdo))->assignRoleToUser($actor,(int)($_POST['user_id']??0),(int)($_POST['role_id']??0));
                elseif($action==='role-revoke')(new RoleManagementService($pdo))->revokeRoleFromUser($actor,(int)($_POST['user_id']??0),(int)($_POST['role_id']??0));
                elseif($action==='role-sync'){
                    $ids=is_array($_POST['permission_ids']??null)?array_map('intval',$_POST['permission_ids']):[];
                    (new RoleManagementService($pdo))->syncRolePermissions($actor,(int)($_POST['role_id']??0),$ids);
                }
                elseif($action==='user-status')self::updateUserStatus($pdo,$actor,(int)($_POST['user_id']??0),(string)($_POST['status']??''));
                elseif($action==='settings-set'){
                    $value=(string)($_POST['value']??'');$type=(string)($_POST['type']??'string');
                    $cms->setSetting($actor,(string)($_POST['key']??''),$value,$type,(string)($_POST['group']??'general'),isset($_POST['public']));
                }
                else throw new InvalidArgumentException('عملیات ناشناخته است.');
                $_SESSION['admin_flash']=['type'=>'success','message'=>'عملیات با موفقیت انجام شد.'];
            }catch(Throwable $e){
                error_log('[CTG][admin] '.$e::class.': '.$e->getMessage());
                $_SESSION['admin_flash']=['type'=>'error','message'=>$e instanceof InvalidArgumentException||$e instanceof DomainException?$e->getMessage():'عملیات انجام نشد؛ مجوز، وضعیت رکورد و تنظیمات دیتابیس را بررسی کنید.'];
            }
            $target=is_string($_POST['section']??null)?$_POST['section']:'dashboard';
            $query=['page'=>'admin','section'=>$target,'lang'=>is_string($_POST['lang']??null)?$_POST['lang']:'fa'];
            if(isset($_POST['project_id'])&&ctype_digit((string)$_POST['project_id']))$query['project_id']=(int)$_POST['project_id'];
            header('Location: ?'.http_build_query($query),true,303);exit;
        }

        $auth=new AuthorizationService($pdo);$permissions=$auth->permissionsForUser($actor);
        if(!$auth->hasAnyPermission($actor,['clients.view','messages.view','requests.view','projects.view','services.manage','portfolio.manage','testimonials.manage','settings.manage','roles.manage'])){
            http_response_code(403);return ['forbidden'=>true];
        }
        $section=is_string($_GET['section']??null)?$_GET['section']:'dashboard';
        $allowed=['dashboard','users','clients','requests','contacts','projects','services','categories','feedback','packages','package-features','package-prices','portfolio','testimonials','settings','roles','tasks','conversations'];
        if(!in_array($section,$allowed,true)){$section='dashboard';http_response_code(404);}
        $data=$section==='dashboard'?$service->dashboard($actor):$service->section($actor,$section,max(1,(int)($_GET['p']??1)),is_string($_GET['status']??null)?$_GET['status']:'',(int)($_GET['project_id']??0));
        if($section==='requests'&&isset($_GET['request_id'])&&ctype_digit((string)$_GET['request_id']))$data['selected_request']=(new ClientRequestService($pdo))->getRequest($actor,(int)$_GET['request_id']);
        if($section==='contacts'&&isset($_GET['contact_id'])&&ctype_digit((string)$_GET['contact_id']))$data['selected_contact']=(new ClientRequestService($pdo))->getContactMessage($actor,(int)$_GET['contact_id']);
        if($section==='testimonials'&&isset($_GET['feedback_id'])&&ctype_digit((string)$_GET['feedback_id']))$data['selected_feedback']=(new ClientRequestService($pdo))->getFeedback($actor,(int)$_GET['feedback_id']);
        $flash=$_SESSION['admin_flash']??null;unset($_SESSION['admin_flash']);
        return ['section'=>$section,'data'=>$data,'permissions'=>$permissions,'flash'=>$flash];
    }

    private static function fields(array $allowed): array
    {
        $source=is_array($_POST['fields']??null)?$_POST['fields']:$_POST;
        return array_intersect_key($source,array_flip($allowed));
    }

    private static function normalizeContentFields(array $fields): array
    {
        foreach(['client_id','image','cover_image','avatar','project_url','project_date'] as $nullable) if(array_key_exists($nullable,$fields)&&$fields[$nullable]==='') $fields[$nullable]=null;
        foreach(['estimated_days','revision_count','display_order','service_id','package_id'] as $numeric) if(array_key_exists($numeric,$fields)&&$fields[$numeric]!=='') $fields[$numeric]=(int)$fields[$numeric];
        foreach(['is_custom','is_featured','is_active','is_included'] as $boolean) if(array_key_exists($boolean,$fields)) $fields[$boolean]=(int)$fields[$boolean];
        if(isset($fields['price'])&&$fields['price']!=='') $fields['price']=(string)$fields['price'];
        return $fields;
    }

    private static function storeContentImages(array $fields): array
    {
        $uploads=is_array($_FILES['media']??null)?$_FILES['media']:[];
        $map=['image'=>['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/avif'=>'avif','image/gif'=>'gif'],'cover_image'=>['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/avif'=>'avif','image/gif'=>'gif'],'avatar'=>['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/avif'=>'avif','image/gif'=>'gif']];
        foreach($map as $field=>$types){
            if(!isset($uploads['error'][$field])||$uploads['error'][$field]===UPLOAD_ERR_NO_FILE) continue;
            if($uploads['error'][$field]!==UPLOAD_ERR_OK||!isset($uploads['tmp_name'][$field],$uploads['size'][$field])||(int)$uploads['size'][$field]<1||(int)$uploads['size'][$field]>5*1024*1024) throw new InvalidArgumentException('تصویر باید معتبر و حداکثر ۵ مگابایت باشد.');
            $tmp=(string)$uploads['tmp_name'][$field];if(!is_uploaded_file($tmp))throw new InvalidArgumentException('فایل تصویر معتبر نیست.');
            $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);if(!is_string($mime)||!isset($types[$mime]))throw new InvalidArgumentException('فرمت تصویر پشتیبانی نمی‌شود.');
            $relative='assets/uploads/cms';$directory=dirname(__DIR__,2).DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$relative);
            if(!is_dir($directory)&&!mkdir($directory,0750,true)&&!is_dir($directory))throw new RuntimeException('فضای ذخیره تصویر در دسترس نیست.');
            $filename=bin2hex(random_bytes(16)).'.'.$types[$mime];$target=$directory.DIRECTORY_SEPARATOR.$filename;
            if(!move_uploaded_file($tmp,$target))throw new RuntimeException('ذخیره تصویر انجام نشد.');
            @chmod($target,0640);$fields[$field]=$relative.'/'.$filename;
        }
        return $fields;
    }

    private static function taskFields(): array
    {
        return [
            'title'=>$_POST['title']??null,'description'=>$_POST['description']??null,
            'priority'=>$_POST['priority']??'normal','start_date'=>($_POST['start_date']??'')===''?null:$_POST['start_date'],
            'due_date'=>($_POST['due_date']??'')===''?null:$_POST['due_date'],
            'assigned_to'=>($_POST['assigned_to']??'')===''?null:(int)$_POST['assigned_to'],
        ];
    }

    private static function updateUserStatus(PDO $pdo,int $actorId,int $userId,string $status): void
    {
        (new AuthorizationService($pdo))->assertPermission($actorId,'roles.manage');
        if($userId<1||!in_array($status,['active','blocked'],true))throw new InvalidArgumentException('وضعیت حساب معتبر نیست.');
        if($userId===$actorId)throw new DomainException('امکان مسدودکردن حساب واردشده وجود ندارد.');
        $q=$pdo->prepare('SELECT id FROM users WHERE id=:id AND deleted_at IS NULL');$q->execute(['id'=>$userId]);
        if($q->fetchColumn()===false)throw new InvalidArgumentException('کاربر پیدا نشد.');
        $role=$pdo->prepare("SELECT 1 FROM user_roles ur INNER JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=:id AND r.name='super_admin' LIMIT 1");$role->execute(['id'=>$userId]);
        if($role->fetchColumn()!==false){
            $actorRole=$pdo->prepare("SELECT 1 FROM user_roles ur INNER JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=:id AND r.name='super_admin' LIMIT 1");$actorRole->execute(['id'=>$actorId]);
            if($actorRole->fetchColumn()===false)throw new AuthorizationException('فقط مدیر کل می‌تواند وضعیت حساب مدیر کل دیگری را تغییر دهد.');
            if($status!=='active'){
                $count=$pdo->prepare("SELECT COUNT(DISTINCT u.id) FROM users u INNER JOIN user_roles ur ON ur.user_id=u.id INNER JOIN roles r ON r.id=ur.role_id WHERE r.name='super_admin' AND u.status='active' AND u.deleted_at IS NULL");
                $count->execute();if((int)$count->fetchColumn()<=1)throw new DomainException('آخرین مدیر کل فعال را نمی‌توان مسدود کرد.');
            }
        }
        $q=$pdo->prepare('UPDATE users SET status=:status,session_version=session_version+1 WHERE id=:id AND deleted_at IS NULL');$q->execute(['status'=>$status,'id'=>$userId]);
        ActivityLogService::record($actorId,'user.status_changed','User account status changed',['status'=>$status],'user',$userId);
    }
}
