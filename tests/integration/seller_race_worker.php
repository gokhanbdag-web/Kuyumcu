<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
use Kuyumcu\Infrastructure\Connections;
use Kuyumcu\Identity\SellerVerification;
$db=(new Connections('scope011'))->sellerVerification();
$service=new SellerVerification($db,hex2bin(getenv('K11_KEY')));
$barrier=getenv('K11_BARRIER');$index=getenv('K11_INDEX');
touch($barrier.'/ready'.$index);$deadline=microtime(true)+10;
while(!is_file($barrier.'/go')){if(microtime(true)>$deadline)throw new RuntimeException('seller barrier timeout');usleep(10000);}
$result=$service->submit(getenv('K11_TOKEN'),hex2bin(getenv('K11_TENANT')),hex2bin(getenv('K11_BRANCH')),json_decode(base64_decode(getenv('K11_DOCUMENTS'),true),true,512,JSON_THROW_ON_ERROR));
echo $result===null?'DENIED':bin2hex($result);
