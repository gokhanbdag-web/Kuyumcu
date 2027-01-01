<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$id=bin2hex(random_bytes(16));
header("X-Request-Id: $id");
try {
    require __DIR__.'/bootstrap.php';
    require __DIR__.'/src/Http/Kernel.php';
    require __DIR__.'/src/Http/Authentication.php';
    require __DIR__.'/src/Http/BuyerSupportService.php';
    if (($_SERVER['HTTPS']??'')!=='on') {
        [$status,$body]=[403,['error'=>'https_required']];
    } else {
        kuyumcu_runtime();
        $kernel=new Kuyumcu\Http\Kernel((string)getenv('KUYUMCU_DB_PREFIX'));
        [$status,$body]=$kernel->handle($_SERVER);
    }
    $json=json_encode(['request_id'=>$id]+$body,JSON_THROW_ON_ERROR);
} catch (Throwable) {
    $status=503;
    $json=json_encode(['request_id'=>$id,'error'=>'unavailable']);
}
http_response_code($status);
echo $json;
