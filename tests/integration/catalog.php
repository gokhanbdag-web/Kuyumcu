<?php
declare(strict_types=1);
use Kuyumcu\Infrastructure\{Migrator,Grants,Connections,Domain};
use Kuyumcu\Catalog\{CatalogReader,CatalogSync,HubTransport};
use KodPazar\Domain\HubProjectionPolicy;

$base=dirname(__DIR__,2);
foreach(['Infrastructure/Connections','Infrastructure/Migrator','Infrastructure/Grants','Catalog/HubTransport','Catalog/CatalogReader','Catalog/CatalogVerifier','Catalog/HubCatalogIdentity','Catalog/CatalogProjectionWriter','Catalog/CatalogSync'] as $class)
    require_once "$base/src/$class.php";

$check=static function(bool $ok,string $label):void{
    if(!$ok)throw new RuntimeException($label);
    echo "PASS K13 $label\n";
};
$reject=static function(callable $test,string $label)use($check):void{
    try{$test();}catch(RuntimeException $e){$check(true,$label);return;}
    throw new RuntimeException($label);
};
$root=new PDO('mysql:host=127.0.0.1;port=3307;charset=utf8mb4','root','ci-catalog-only');
$migrator=new Migrator($root,'k13');
$migrator->migrate($base.'/database/migrations');
$migrator->migrate($base.'/database/migrations');
$grants=new Grants($root,'k13');
$password=bin2hex(random_bytes(20));
$grants->provisionCatalogSync('sync13',$password,'%');
$ordinary=bin2hex(random_bytes(20));
$grants->provision(Domain::Catalog,'local13',$ordinary,'%');
foreach(['DB_HOST'=>'127.0.0.1','DB_PORT'=>'3307','DB_PREFIX'=>'k13','CATALOG_SYNC_USER'=>'sync13','CATALOG_SYNC_PASSWORD'=>$password,
    'CATALOG_USER'=>'local13','CATALOG_PASSWORD'=>$ordinary] as $keyName=>$value)putenv('KUYUMCU_'.$keyName.'='.$value);
$connections=new Connections('k13');
$local=$connections->catalogSync();
$regular=$connections->open(Domain::Catalog);
$reject(fn()=>$regular->query('SELECT * FROM hub_catalog_state'),'ordinary account excluded from import state');
$reject(fn()=>$local->query('SELECT * FROM canonical_product'),'synchronizer excluded from local products');
$reject(fn()=>$local->exec('DELETE FROM hub_catalog_snapshot'),'snapshot deletion denied');

$issuer='k13-catalog';
$target=$registry->register($owner,$issuer,'K13 target fixture','1','web_panel');
$registry->status($owner,$target,1,'active');
$registry->grant($owner,$target,$sector,true);
$targetPair=sodium_crypto_sign_keypair();
$keyId=$identity->rotate($owner,$target,sodium_crypto_sign_publickey($targetPair));
$secret=sodium_crypto_sign_secretkey($targetPair);
$config['hub_projection_commission_caps']=[$issuer=>0];
\KodPazar\Core\Config::write($config);
$policy=new HubProjectionPolicy($db);
$policy->registerTarget($owner,$target,$name,true);
$db->execute("INSERT INTO global_catalog_releases(source,source_version,locale,content_sha256,status) VALUES('k13-fixture','1','tr',?,'approved')",[hash('sha256','k13')]);
$release=$db->id();
$db->execute("INSERT INTO global_catalog_categories(source,source_key,name,active,selectable,release_id) VALUES('k13-fixture','parent','Üst',1,0,?)",[$release]);
$parent=$db->id();
$db->execute("INSERT INTO global_catalog_categories(source,source_key,parent_id,name,active,selectable,release_id) VALUES('k13-fixture','leaf',?,'Yüzük',1,1,?)",[$parent,$release]);
$leaf=$db->id();
$db->execute("INSERT INTO global_catalog_categories(source,source_key,parent_id,name,active,selectable,release_id) VALUES('k13-fixture','other',?,'Kapsam dışı',1,1,?)",[$parent,$release]);
$db->execute("INSERT INTO global_catalog_attributes(source,source_key,name,data_type,active,release_id) VALUES('k13-fixture','tone','Renk','enum',1,?)",[$release]);
$tone=$db->id();
$db->execute('INSERT INTO global_catalog_category_attributes(category_id,attribute_id,required,variation,active) VALUES(?,?,1,1,1)',[$leaf,$tone]);
for($i=0;$i<103;$i++)$db->execute("INSERT INTO global_catalog_values(attribute_id,source_key,name,active,release_id) VALUES(?,?,?,1,?)",[$tone,'tone-'.$i,'Ton '.$i,$release]);
$db->execute("INSERT INTO global_catalog_attributes(source,source_key,name,data_type,active,release_id) VALUES('k13-fixture','note','Açıklama','text',1,?)",[$release]);
$note=$db->id();
$db->execute('INSERT INTO global_catalog_category_attributes(category_id,attribute_id,required,variation,active) VALUES(?,?,0,0,1)',[$parent,$note]);
$policy->selectCategory($owner,$target,$leaf,true,true);
$origin='https://127.0.0.1:8143';
$ca=getenv('K12_CA');
$transport=new HubTransport($origin,$issuer,'k12-audience',$keyId,$secret,$ca);
$sync=new CatalogSync($local,$target);
$reader=new CatalogReader($local,$target);
$check($reader->status()['phase']==='missing','no implicit initial grant');
$reject(fn()=>(new CatalogSync($local,$target+100))->sync($transport),'different target cannot import');
$reject(fn()=>$sync->sync(new HubTransport($origin,$issuer,'wrong',$keyId,$secret,$ca)),'wrong service audience denied');
$count=fn()=>(int)$local->query('SELECT COUNT(*) FROM hub_catalog_snapshot')->fetchColumn();
$reject(fn()=>$sync->sync(static function($action,$args)use($transport){
    $page=$transport($action,$args);
    if($action==='catalog-values')$page['next_after']=null;
    return $page;
}),'truncated enumeration rejected');
$check($count()===0&&$reader->status()['phase']==='blocked','failed staging rolls back');
$observer=$connections->catalogSync();
$observed=false;
try{
    $sync->sync(static function($action,$args)use($transport,$observer,&$observed){
        if($action==='catalog-ack'){
            $observed=(int)$observer->query('SELECT COUNT(*) FROM hub_catalog_option')->fetchColumn()===103;
            $transport($action,$args);
            throw new RuntimeException('lost acknowledgement');
        }
        return $transport($action,$args);
    });
}catch(RuntimeException $e){if(!$observed)throw $e;}
$check($observed&&$count()===1&&$reader->status()['phase']==='blocked','separate DB connection observes durable commit before lost ACK');
$reject(fn()=>$reader->page($transport,'categories'),'lost ACK blocks use');
$first=$sync->sync($transport);
$check($count()===1&&$first===$sync->sync($transport)&&$count()===1,'duplicate sync and signed ACK retry are idempotent');
$rows=$reader->page($transport,'categories')['rows'];
$check(count($rows)===2&&$rows[0]['scope_revision']===null&&(int)$rows[1]['parent_id']===$parent&&$rows[1]['title']==='Yüzük','ancestor retained without grant and sibling excluded');
$fields=$reader->page($transport,'attributes',0,$leaf)['rows'];
$check(count($fields)===1&&(int)$fields[0]['variation']===1&&(int)$fields[0]['mandatory']===1,'required variation retained');
$check($reader->page($transport,'attributes',0,$parent)['rows'][0]['kind']==='text','parent text field retained');
$page=$reader->page($transport,'values',0,$leaf,$tone);
$check(count($page['rows'])===100&&count($reader->page($transport,'values',$page['next_after'],$leaf,$tone,$page['snapshot_token'])['rows'])===3,'snapshot-bound 103 values over two pages');
$command=static function(array $args)use($base):array{
    $process=proc_open([PHP_BINARY,$base.'/bin/catalog.php',...$args],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
    if(!is_resource($process))throw new RuntimeException('Operator process failed');
    fclose($pipes[0]);
    $out=stream_get_contents($pipes[1]);fclose($pipes[1]);
    $error=stream_get_contents($pipes[2]);fclose($pipes[2]);
    return [proc_close($process),$out,$error];
};
foreach(['HUB_APP_ID'=>(string)$target,'HUB_ORIGIN'=>$origin,'HUB_ISSUER'=>$issuer,'HUB_AUDIENCE'=>'k12-audience',
    'HUB_KEY_ID'=>$keyId,'HUB_SIGNING_KEY'=>base64_encode($secret),'HUB_CA'=>$ca,'CATALOG_SDK'=>realpath('app/Modules/HubCatalogSnapshot.php')] as $var=>$value)
    putenv('KUYUMCU_'.$var.'='.$value);
[$exit,$out]=$command(['sync']);
$check($exit===0&&json_decode($out,true)===$first,'separate CLI imports with exact pinned SDK');
[$exit,$out]=$command(['values','0',(string)$leaf,(string)$tone]);
$check($exit===0&&count(json_decode($out,true)['rows'])===100,'CLI reads live confirmed values');
putenv('KUYUMCU_CATALOG_SDK='.$base.'/bootstrap.php');
[$exit,$out,$error]=$command(['sync']);
$check($exit!==0&&$out===''&&!str_contains($error,base64_encode($secret)),'unapproved SDK refused without exposing key');
$corrupt=$root->prepare('UPDATE k13_catalog.hub_catalog_option SET title=? WHERE app_id=? AND token=? AND title=?');
$corrupt->execute(['Changed',$target,$first['snapshot_token'],'Ton 0']);
$reject(fn()=>$sync->sync($transport),'persisted option mismatch prevents renewed ACK');
$check($reader->status()['phase']==='blocked','damaged persisted content quarantined');
$corrupt->execute(['Ton 0',$target,$first['snapshot_token'],'Changed']);
$check($sync->sync($transport)===$first,'verified repair restores matching receipt');
$lock='kc.catalog.'.$target;
$observer->query("SELECT GET_LOCK('$lock',0)")->fetchColumn();
$reject(fn()=>$sync->sync($transport),'independent concurrent import denied');
$observer->query("SELECT RELEASE_LOCK('$lock')")->fetchColumn();
$db->execute("UPDATE global_catalog_categories SET name='Yüzük güncel' WHERE id=?",[$leaf]);
$reject(fn()=>$reader->page($transport,'categories'),'stale remote receipt blocks prior snapshot');
$next=$sync->sync($transport);
$check($next['snapshot_token']!==$first['snapshot_token']&&$count()===2,'rename creates new immutable content');
$reject(fn()=>$reader->page($transport,'values',100,$leaf,$tone,$first['snapshot_token']),'old page cursor denied');
$policy->selectCategory($owner,$target,$leaf,false,true);
$reject(fn()=>$reader->page($transport,'categories'),'removed grant immediately blocks live reads');
$empty=$sync->sync($transport);
$check($empty['selected_count']===0&&$reader->page($transport,'categories')['rows']===[]&&$count()===3,'scope removal preserves history');
