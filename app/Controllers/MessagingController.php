<?php
declare(strict_types=1);

final class MessagingController
{
    public static function handle(string $method,array $config): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, private');
        header('X-Content-Type-Options: nosniff');
        if(!in_array($method,['GET','POST'],true)){self::respond(405,['error'=>'Method not allowed.']);return;}
        $user=AuthenticationMiddleware::user($config);
        if($user===null){self::respond(401,['error'=>'Authentication required.']);return;}
        $actorId=(int)$user['id'];
        $ip=filter_var($_SERVER['REMOTE_ADDR']??null,FILTER_VALIDATE_IP)?:'unknown';
        if($method==='POST'){
            $isUpload=isset($_FILES['file']);$limit=$isUpload?10:60;$window=$isUpload?3600:60;$bucket=$isUpload?'upload':'write';
            if(!RateLimiter::allow('messaging:'.$bucket.':'.$actorId.':'.$ip,$limit,$window)){self::respond(429,['error'=>'Too many messaging requests.']);return;}
            $csrf=$_SERVER['HTTP_X_CSRF_TOKEN']??($_POST['_csrf']??null);
            if(!Csrf::verify($csrf)){self::respond(419,['error'=>'CSRF validation failed.']);return;}
        }
        try{
            $service=new MessagingService(DatabaseManager::connection(),$config);
            $input=self::input();
            $action=is_string($_GET['action']??null)?$_GET['action']:(is_string($input['action']??null)?$input['action']:'');
            if($method==='GET'){
                switch($action){
                    case 'conversations':self::respond(200,$service->listConversations($actorId,self::int($_GET['page']??1),self::int($_GET['per_page']??20)));return;
                    case 'conversation':self::respond(200,$service->getConversation($actorId,self::int($_GET['conversation_id']??0)));return;
                    case 'messages':self::respond(200,$service->listMessages($actorId,self::int($_GET['conversation_id']??0),self::int($_GET['page']??1),self::int($_GET['per_page']??30)));return;
                    case 'download-attachment':
                        $file=$service->attachmentForDownload($actorId,self::int($_GET['attachment_id']??0));
                        header('Content-Type: '.$file['mime']);header('Content-Length: '.(string)$file['size']);
                        header('Content-Disposition: attachment; filename="attachment"; filename*=UTF-8\'\''.rawurlencode($file['name']));
                        header('X-Content-Type-Options: nosniff');readfile($file['path']);return;
                    default:self::respond(404,['error'=>'Unknown messaging action.']);return;
                }
            }
            switch($action){
                case 'create-conversation':
                    $id=$service->openConversation($actorId,self::nullableInt($input['project_id']??null),self::nullableInt($input['request_id']??null),$input['title']??null);
                    self::respond(201,['conversation_id'=>$id]);return;
                case 'send-message':
                    $id=$service->sendMessage($actorId,self::int($input['conversation_id']??0),$input['body']??null,($input['is_internal']??false)===true||($input['is_internal']??null)===1||($input['is_internal']??null)==='1');
                    self::respond(201,['message_id'=>$id]);return;
                case 'edit-message':$service->editMessage($actorId,self::int($input['message_id']??0),$input['body']??null);self::respond(200,['updated'=>true]);return;
                case 'delete-message':$service->deleteMessage($actorId,self::int($input['message_id']??0));self::respond(200,['deleted'=>true]);return;
                case 'mark-read':$service->markRead($actorId,self::int($input['conversation_id']??0));self::respond(200,['read'=>true]);return;
                case 'add-participant':
                    $service->addParticipant($actorId,self::int($input['conversation_id']??0),self::nullableInt($input['user_id']??null),self::nullableInt($input['client_id']??null));
                    self::respond(201,['added'=>true]);return;
                case 'remove-participant':
                    $service->removeParticipant($actorId,self::int($input['conversation_id']??0),self::nullableInt($input['user_id']??null),self::nullableInt($input['client_id']??null));
                    self::respond(200,['removed'=>true]);return;
                case 'close-conversation':$service->closeConversation($actorId,self::int($input['conversation_id']??0));self::respond(200,['status'=>'closed']);return;
                case 'reopen-conversation':$service->reopenConversation($actorId,self::int($input['conversation_id']??0));self::respond(200,['status'=>'open']);return;
                case 'upload-attachment':
                    $id=$service->uploadAttachment($actorId,self::int($input['message_id']??0),$_FILES['file']??[]);
                    self::respond(201,['attachment_id'=>$id]);return;
                default:self::respond(404,['error'=>'Unknown messaging action.']);return;
            }
        }catch(InvalidArgumentException $e){self::respond(422,['error'=>$e->getMessage()]);}
        catch(AuthorizationException $e){self::respond(403,['error'=>'Access denied.']);}
        catch(DomainException $e){self::respond(409,['error'=>$e->getMessage()]);}
        catch(DatabaseException $e){self::respond(503,['error'=>'Messaging service is temporarily unavailable.']);}
        catch(Throwable $e){error_log('[CTG][messaging] Request failed: '.$e::class);self::respond(500,['error'=>'Messaging request failed.']);}
    }

    private static function input(): array
    {
        if(isset($_POST)&&$_POST!==[])return $_POST;
        $type=strtolower((string)($_SERVER['CONTENT_TYPE']??''));
        if(str_contains($type,'application/json')){
            $raw=file_get_contents('php://input');$data=json_decode($raw?:'',true);
            return is_array($data)?$data:[];
        }
        return [];
    }

    private static function int(mixed $value): int
    {
        if((!is_int($value)&&!is_string($value))||!preg_match('/^\d+$/D',(string)$value))return 0;
        return (int)$value;
    }

    private static function nullableInt(mixed $value): ?int
    {
        if($value===null||$value==='')return null;$number=self::int($value);
        if($number<1)throw new InvalidArgumentException('Identifier is invalid.');
        return $number;
    }

    private static function respond(int $status,array $payload): void
    {
        http_response_code($status);
        echo json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
