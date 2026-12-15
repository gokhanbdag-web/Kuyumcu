<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
use Kuyumcu\Infrastructure\{Connections,Domain};
use Kuyumcu\Identity\{IdentityServices,Credentials,Realm};
$svc=new IdentityServices(new Connections('scope011'),Credentials::hash(bin2hex(random_bytes(24))));
$login=$svc->login(hex2bin(getenv('K09_RACE_KEY')));
$barrier=getenv('K09_RACE_BARRIER');
touch($barrier.'/ready'.getenv('K09_RACE_INDEX'));
$deadline=microtime(true)+15;
while(!is_file($barrier.'/go')) {if(microtime(true)>$deadline)throw new RuntimeException('race barrier timeout');usleep(10000);}
if(getenv('K09_ROTATION_TOKEN')!==false) {
    $result=$svc->rotation(hex2bin(getenv('K09_RACE_KEY')))->rotate(getenv('K09_ROTATION_TOKEN'),Realm::Customer,hex2bin(getenv('K09_RACE_FACTOR')),getenv('K09_RACE_CODE'),hex2bin(getenv('K09_ROTATION_SECRET')),getenv('K09_ROTATION_CODE'));
    echo $result===null?'DENIED':bin2hex($result);
    exit;
}
$result=$login->complete(getenv('K09_RACE_CHALLENGE'),Realm::Customer,hex2bin(getenv('K09_RACE_FACTOR')),getenv('K09_RACE_CODE'));
echo $result??'DENIED';
