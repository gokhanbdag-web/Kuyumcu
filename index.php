<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$id=bin2hex(random_bytes(16));
$buyerSupportRoute=($_SERVER['REQUEST_URI']??'')==='/api/v1/buyer/support/requests';
$supportTranscriptRoute=preg_match('~^/api/v1/admin/support/tickets/[0-9a-f-]{36}/messages$~D',$_SERVER['REQUEST_URI']??'')===1;
$requestId=$id;
if ($buyerSupportRoute) {
    $requestBytes=random_bytes(16);$requestBytes[6]=chr((ord($requestBytes[6])&0x0f)|0x40);$requestBytes[8]=chr((ord($requestBytes[8])&0x3f)|0x80);$h=bin2hex($requestBytes);
    $requestId=substr($h,0,8).'-'.substr($h,8,4).'-'.substr($h,12,4).'-'.substr($h,16,4).'-'.substr($h,20,12);
}
header("X-Request-Id: $requestId");
try {
    require __DIR__.'/bootstrap.php';
    require __DIR__.'/src/Http/Kernel.php';
    require __DIR__.'/src/Http/Authentication.php';
    if (($_SERVER['HTTPS']??'')!=='on') {
        $bytes=random_bytes(16);$bytes[6]=chr((ord($bytes[6])&0x0f)|0x40);$bytes[8]=chr((ord($bytes[8])&0x3f)|0x80);$h=bin2hex($bytes);
        $correlation=substr($h,0,8).'-'.substr($h,8,4).'-'.substr($h,12,4).'-'.substr($h,16,4).'-'.substr($h,20,12);
        [$status,$body]=$buyerSupportRoute
            ?[403,['code'=>'https_required','message'=>'HTTPS is required','correlation_id'=>$correlation,'retryable'=>false]]
            :[403,['error'=>'https_required']];
    } else {
        kuyumcu_runtime();
        $kernel=new Kuyumcu\Http\Kernel((string)getenv('KUYUMCU_DB_PREFIX'));
        [$status,$body]=$kernel->handle($_SERVER);
    }
    $json=json_encode($buyerSupportRoute?$body:['request_id'=>$id]+$body,JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    if (getenv('KUYUMCU_HTTP_DIAGNOSTICS')==='1' &&
        (str_starts_with((string)($_SERVER['REQUEST_URI']??''),'/api/v1/public/variants') ||
         str_starts_with((string)($_SERVER['REQUEST_URI']??''),'/api/v1/staff/products') ||
         str_starts_with((string)($_SERVER['REQUEST_URI']??''),'/api/v1/staff/media'))) {
        $diagnostic=$error instanceof PDOException
            ?' sqlstate='.(string)($error->errorInfo[0]??'unknown').' driver_code='.(string)($error->errorInfo[1]??'unknown').' driver_message='.(string)($error->errorInfo[2]??'unknown')
            :'';
        error_log('K14 request failed: '.get_class($error).$diagnostic);
    }
    if ($buyerSupportRoute) {
        $detail=$error instanceof PDOException
            ?(string)($error->errorInfo[0]??'database').'/'.(string)($error->errorInfo[1]??'unknown')
            :get_class($error).':'.$error->getMessage();
        error_log('Buyer support request failed: '.$detail);
    }
    if ($supportTranscriptRoute) {
        $detail=$error instanceof PDOException
            ?(string)($error->errorInfo[0]??'database').'/'.(string)($error->errorInfo[1]??'unknown')
            :get_class($error);
        error_log('Support transcript request failed: '.$detail);
    }
    $status=503;
    $json=json_encode($buyerSupportRoute
        ?['code'=>'support_unavailable','message'=>'Support service is temporarily unavailable','correlation_id'=>$requestId,'retryable'=>true]
        :($supportTranscriptRoute
            ?['request_id'=>$id,'code'=>'support_unavailable','message'=>'Support transcript is temporarily unavailable','retryable'=>true]
            :['request_id'=>$id,'error'=>'unavailable']));
}
http_response_code($status);
echo $json;
