<?php
declare(strict_types=1);

final class ClientRequestController
{
    public static function handle(string $page,string $method,array $config): void
    {
        if($method!=='POST'||!in_array($page,['contact','request-project'],true))return;
        $lang=($_POST['lang']??$_GET['lang']??'fa')==='en'?'en':'fa';
        $url=static fn(string $target):string=>'?'.http_build_query(['page'=>$target,'lang'=>$lang]);
        $flashKey=$page==='contact'?'contact_flash':'request_flash';
        $redirect=static function(string $status)use($flashKey,$url,$page):never{
            $_SESSION[$flashKey]=$status;
            header('Location: '.$url($page).($page==='contact'?'#contact-form':'#request-form'),true,303);exit;
        };
        if(!Csrf::verify($_POST['_csrf']??null))$redirect('csrf');
        $ip=filter_var($_SERVER['REMOTE_ADDR']??null,FILTER_VALIDATE_IP)?:'unknown';
        $limitKey=$page==='contact'?'contact-submit:':'project-request:';
        if(!RateLimiter::allow($limitKey.$ip,5,3600))$redirect('rate');
        $emailForLimit=is_string($_POST['email']??null)?strtolower(trim($_POST['email'])):'';
        if($emailForLimit!==''&&!RateLimiter::allow($limitKey.'email:'.hash('sha256',$emailForLimit),3,3600))$redirect('rate');
        if(Validator::string($_POST['website']??'',200)!==null)$redirect('sent');
        try{
            $service=new ClientRequestService(DatabaseManager::connection(),$config);
            if($page==='contact'){
                $payload=[
                    'name'=>$_POST['name']??null,'email'=>$_POST['email']??null,
                    'phone'=>$_POST['phone']??null,'subject'=>$_POST['subject']??null,
                    'message'=>$_POST['message']??null,
                ];
                $service->submitContact($payload);
                $mailSent=ContactService::send([
                    'name'=>trim((string)$payload['name']),'email'=>trim((string)$payload['email']),
                    'subject'=>trim((string)($payload['subject']??'')),'message'=>trim((string)$payload['message']),
                ],$config);
                $redirect('sent');
            }
            $payload=[
                'name'=>$_POST['name']??null,'email'=>$_POST['email']??null,'phone'=>$_POST['phone']??null,
                'title'=>$_POST['title']??null,'description'=>$_POST['description']??null,
                'service_id'=>$_POST['service_id']??null,'package_id'=>$_POST['package_id']??null,
                'budget_min'=>$_POST['budget_min']??null,'budget_max'=>$_POST['budget_max']??null,
                'currency'=>$_POST['currency']??'IRR','expected_start_date'=>$_POST['expected_start_date']??null,
            ];
            $service->submitProjectRequest($payload);
            $redirect('sent');
        }catch(InvalidArgumentException|DomainException $exception){error_log('[CTG][requests] Validation/workflow rejected: '.$exception::class);$redirect('invalid');}
        catch(Throwable $exception){error_log('[CTG][requests] Submission failed: '.$exception::class);$redirect('error');}
    }
}
