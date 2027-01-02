<?php
declare(strict_types=1);
use Kuyumcu\Catalog\{CatalogReader,CatalogSync,HubTransport};
use Kuyumcu\Infrastructure\Connections;

if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
ini_set('display_errors','0');
require dirname(__DIR__).'/src/Infrastructure/Connections.php';
foreach(['CatalogReader','CatalogVerifier','HubCatalogIdentity','CatalogProjectionWriter','CatalogSync','HubTransport'] as $class)require dirname(__DIR__).'/src/Catalog/'.$class.'.php';
try {
    $app=filter_var(getenv('KUYUMCU_HUB_APP_ID'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if(!$app)throw new RuntimeException();
    $db=(new Connections((string)getenv('KUYUMCU_DB_PREFIX')))->catalogSync();
    $reader=new CatalogReader($db,$app);
    $action=$argv[1]??'status';
    if($action==='status'){
        $result=$reader->status();
    }else{
        $client=new HubTransport((string)getenv('KUYUMCU_HUB_ORIGIN'),(string)getenv('KUYUMCU_HUB_ISSUER'),
            (string)getenv('KUYUMCU_HUB_AUDIENCE'),(string)getenv('KUYUMCU_HUB_KEY_ID'),
            base64_decode((string)getenv('KUYUMCU_HUB_SIGNING_KEY'),true),getenv('KUYUMCU_HUB_CA')?:null);
        if($action==='sync'){
            $path=(string)getenv('KUYUMCU_CATALOG_SDK');
            if(!str_starts_with($path,'/')||!is_file($path)||is_link($path)||
                hash_file('sha256',$path)!=='5cf19ff760db9f438d5e0505e912f1719534fcfc3c69d11b28ac6ccf5fe14668')
                throw new RuntimeException('Invalid catalog SDK');
            require_once $path;
            $result=(new CatalogSync($db,$app))->sync($client);
        }else{
            $number=static function(int $index)use($argv):int{
                $value=filter_var($argv[$index]??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
                if($value===false)throw new RuntimeException();
                return $value;
            };
            $result=$reader->page($client,$action,$number(2),$number(3),$number(4),$argv[5]??null);
        }
    }
    echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL;
}catch(Throwable){
    fwrite(STDERR,"Katalog doğrulanamadı. Yetki, bağlantı ve sürüm kontrolü gerekiyor.\n");
    exit(1);
}
