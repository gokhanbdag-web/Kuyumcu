<?php
declare(strict_types=1);
use KodPazar\Core\{Installer,Config,Database,AccountCredentials,SessionStore};
use KodPazar\Domain\{CoreApplicationRegistry,CoreApplicationBindings,CoreApplicationConnections,HubServiceIdentity,HubDelegation};
use Kuyumcu\Http\HubDiscovery;
require __DIR__.'/../../src/Http/HubDiscovery.php';
require 'app/bootstrap.php';
require 'tests/h03-fixtures.php';
(new Installer())->install(['mode'=>'personal','host'=>'127.0.0.1','database'=>'k12hub','username'=>'root',
    'db_password'=>getenv('MYSQL_ROOT_PASSWORD'),'company'=>'Disposable','email'=>'fixture@example.invalid','admin_password'=>bin2hex(random_bytes(16))]);
$config=Config::read();
$db=new Database($config);
$owner=$db->one("SELECT id,tenant_id,role FROM account_identities WHERE role='owner'");
$tenant=(int)$owner['tenant_id'];
$uid=(int)$owner['id'];
$stamp=hash('sha256',(new AccountCredentials($db))->hash($uid));
$_SESSION=['uid'=>$uid,'account_role'=>'owner','credential_stamp'=>$stamp,'session_token'=>(new SessionStore($db))->issue($uid,$stamp,'K12 CI')];
$m=h03Module('marketplace');
$m['capabilities']=['category_map'];
$name=$m['id'];
$db->execute('INSERT INTO modules(id,name,type,version,manifest,installed,active) VALUES(?,?,?,?,?,1,1)',[$name,$m['name'],$m['type'],$m['version'],json_encode($m,JSON_THROW_ON_ERROR)]);
$db->execute('INSERT INTO tenant_modules(tenant_id,module_id,active) VALUES(?,?,1)',[$tenant,$name]);
$registry=new CoreApplicationRegistry($db);
$sector=$registry->sector($owner,'jewelry','1');
$app=$registry->register($owner,'k12-ci','K12 CI','1');
$registry->status($owner,$app,1,'active');
$registry->grant($owner,$app,$sector,true);
$binding=(new CoreApplicationBindings($db))->bind($owner,$app,$sector,'k12-disposable',$uid,'k12-ci-request');
$connection=(new CoreApplicationConnections($db))->create($owner,$app,$binding,$sector,$name,'K12 test');
$identity=new HubServiceIdentity($db,'k12-audience');
$pair=sodium_crypto_sign_keypair();
$key=$identity->rotate($owner,$app,sodium_crypto_sign_publickey($pair));
$grant=(new HubDelegation($db,$identity))->approve($app,$binding,$sector,$connection,'k12-owner','connection.read');
$defs=h03Registry();
$defs['types']['marketplace']['1'][]='category_map';
$profile=&$defs['profiles'][$name]['1.0.0'];
$profile['operations']=['category_map'=>h03Operation(false)];
$profile['categories']=['k12'];
$scope=implode(':',[$app,$binding,$tenant,$sector,$connection]);
$policy=['module'=>$name,'module_version'=>'1.0.0','countries'=>['tr'],'products'=>['shipping'],'categories'=>['k12'],'mode'=>'personal','quota'=>20];
foreach(['application','sector','tenant','role','provider'] as $dimension) $policy[$dimension]=['category_map'];
$config['universal_sdk']=['registry'=>$defs,'grants'=>[$scope=>$policy]];
$config['hub_audience']='k12-audience';
Config::write($config);
$client=new HubDiscovery('https://127.0.0.1:8143','k12-ci','k12-audience',$key,sodium_crypto_sign_secretkey($pair),getenv('K12_CA'));
$result=$client->discover($grant,'k12-owner',$name,'jewelry');
if ($result['operations']!==['category_map']) throw new RuntimeException('Policy mismatch');
echo "PASS K12 signed discovery against pinned Hub over TLS\n";
foreach([['wrong-subject',$name],['k12-owner','other-module']] as [$subject,$module]) {
    try { $client->discover($grant,$subject,$module,'jewelry'); }
    catch (UnexpectedValueException $e) { if ($module===$name) throw $e; continue; }
    catch (RuntimeException $e) { if ($subject==='k12-owner'||$e->getCode()!==403) throw $e; continue; }
    throw new RuntimeException('Unverified metadata accepted');
}
echo "PASS K12 mismatched subject and module denied\n";
require __DIR__.'/catalog.php';
