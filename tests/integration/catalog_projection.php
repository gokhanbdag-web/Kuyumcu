<?php
declare(strict_types=1);

require dirname(__DIR__,2).'/src/Infrastructure/Migrator.php';
require dirname(__DIR__,2).'/src/Catalog/HubCatalogIdentity.php';
require dirname(__DIR__,2).'/src/Catalog/CatalogProjectionWriter.php';

use Kuyumcu\Infrastructure\Migrator;
use Kuyumcu\Catalog\HubCatalogIdentity;
use Kuyumcu\Catalog\CatalogProjectionWriter;

function check(bool $condition,string $label): void
{
    if(!$condition)throw new RuntimeException($label);
    echo "PASS ".$label.PHP_EOL;
}
function rejects(callable $work,string $label): void
{
    try{$work();}catch(Throwable){check(true,$label);return;}
    throw new RuntimeException('Expected rejection: '.$label);
}
function snapshot(PDO $db,int $app,array $manifest,array $nodes,array $fields,array $options): void
{
    $token=$manifest['snapshot_token'];
    $db->prepare('INSERT INTO hub_catalog_snapshot(app_id,token,revision,manifest,imported_at)
        VALUES (?,?,?,?,UTC_TIMESTAMP(6))')->execute([$app,$token,$manifest['target_app_revision'],json_encode($manifest,JSON_THROW_ON_ERROR)]);
    $q=$db->prepare('INSERT INTO hub_catalog_node(app_id,token,node_id,parent_id,title,release_id,selectable,scope_revision)
        VALUES (?,?,?,?,?,?,?,?)');
    foreach($nodes as $node)$q->execute([$app,$token,...$node]);
    $q=$db->prepare('INSERT INTO hub_catalog_field(app_id,token,node_id,field_id,title,kind,release_id,mandatory,variation)
        VALUES (?,?,?,?,?,?,?,?,?)');
    foreach($fields as $field)$q->execute([$app,$token,...$field]);
    $q=$db->prepare('INSERT INTO hub_catalog_option(app_id,token,node_id,field_id,option_id,title,release_id)
        VALUES (?,?,?,?,?,?,?)');
    foreach($options as $option)$q->execute([$app,$token,...$option]);
}

$dsn=(string)getenv('KUYUMCU_MIGRATION_DSN');
$user=(string)getenv('KUYUMCU_MIGRATION_USER');
$password=(string)getenv('KUYUMCU_MIGRATION_PASSWORD');
if($dsn===''||$user==='')throw new RuntimeException('Kuyumcu migration CI database is required');
$prefix='k14proj'.bin2hex(random_bytes(4));
$root=new PDO($dsn,$user,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
(new Migrator($root,$prefix))->migrate(dirname(__DIR__,2).'/database/migrations');
$db=new PDO($dsn.';dbname='.$prefix.'_catalog',$user,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);

$app=9001;
$token1=hash('sha256','k14-projection-revision-1');
$manifest1=[
    'target_app_id'=>$app,'target_app_revision'=>1,'snapshot_token'=>$token1,
    'selected_count'=>1,'node_count'=>3,'attribute_count'=>3,'value_count'=>3
];
$db->prepare("INSERT INTO hub_catalog_state(app_id,revision,token,phase,touched_at)
    VALUES (?,0,NULL,'syncing',UTC_TIMESTAMP(6))")->execute([$app]);
snapshot($db,$app,$manifest1,[
    [100,null,'Jewellery',1,0,null],
    [200,100,'Rings',3,1,4],
    [300,100,'Bullion',2,1,null]
],[
    [100,400,'Precious metal family','enum',5,0,0],
    [200,500,'Material','enum',7,1,1],
    [200,600,'Engraving','text',8,0,0]
],[
    [100,400,800,'Gold family',3],
    [200,500,900,'Gold 14K',2],
    [200,500,901,'Silver',1]
]);

$writer=new CatalogProjectionWriter($db,$app);
$db->beginTransaction();
$writer->project($manifest1);
$db->commit();

$rootId=HubCatalogIdentity::local($app,'category',100);
$ringId=HubCatalogIdentity::local($app,'category',200);
$bullionId=HubCatalogIdentity::local($app,'category',300);
$centralRing=HubCatalogIdentity::centralCategory($app,200);
$target=HubCatalogIdentity::targetApp($app);
$version=hexdec(HubCatalogIdentity::hex($ringId)[12]);
$variant=hexdec(HubCatalogIdentity::hex($ringId)[16]);
check($version===8&&$variant>=8&&$variant<=11,'local Hub identities are RFC 9562 UUIDv8 values');
check($rootId!==$ringId&&$ringId!==$bullionId&&$ringId!==HubCatalogIdentity::local($app,'attribute',200),'local entity UUIDs are deterministic and domain separated');

$q=$db->prepare('SELECT parent_id,state FROM category WHERE id=?');
$q->execute([$rootId]);$root=$q->fetch(PDO::FETCH_ASSOC);
$q->execute([$ringId]);$ring=$q->fetch(PDO::FETCH_ASSOC);
$q->execute([$bullionId]);$bullion=$q->fetch(PDO::FETCH_ASSOC);
check($root['parent_id']===null&&$root['state']==='structural','Hub ancestor is projected as structural, not selectable');
check($ring['parent_id']===$rootId&&$ring['state']==='active','selected Hub category is projected with local parent identity');
check($bullion['parent_id']===$rootId&&$bullion['state']==='structural','unselected selectable node is not granted as an active category');

$q=$db->prepare('SELECT central_category_id,parent_central_id,local_category_id,distribution_version,schema_version,digest,state
    FROM category_target_projection WHERE target_app_id=? AND central_category_id=?');
$q->execute([$target,$centralRing]);$projection=$q->fetch(PDO::FETCH_ASSOC);
check($projection&&$projection['local_category_id']===$ringId&&$projection['parent_central_id']===HubCatalogIdentity::centralCategory($app,100),'central-to-local category projection is explicit and reversible');
check((int)$projection['distribution_version']===1&&(int)$projection['schema_version']===4&&$projection['digest']===hex2bin($token1)&&$projection['state']==='active','category projection pins revision, scope and signed snapshot digest');
$q->execute([$target,HubCatalogIdentity::centralCategory($app,100)]);
$parentProjection=$q->fetch(PDO::FETCH_ASSOC);
check($parentProjection&&$parentProjection['parent_central_id']===null&&$parentProjection['state']==='structural'&&(int)$parentProjection['schema_version']===0,'non-selectable ancestor is retained as a structural projection');
$q->execute([$target,HubCatalogIdentity::centralCategory($app,300)]);
$unselectedProjection=$q->fetch(PDO::FETCH_ASSOC);
check($unselectedProjection&&$unselectedProjection['parent_central_id']===HubCatalogIdentity::centralCategory($app,100)&&$unselectedProjection['state']==='structural'&&(int)$unselectedProjection['schema_version']===0,'unselected category remains structural and cannot become active');

$materialId=HubCatalogIdentity::local($app,'attribute',500);
$engravingId=HubCatalogIdentity::local($app,'attribute',600);
$goldId=HubCatalogIdentity::local($app,'option',900,500);
$q=$db->prepare('SELECT datatype,version FROM attribute WHERE id=?');
$q->execute([$materialId]);$material=$q->fetch(PDO::FETCH_ASSOC);
$q->execute([$engravingId]);$engraving=$q->fetch(PDO::FETCH_ASSOC);
check($material['datatype']==='enum'&&(int)$material['version']===7&&$engraving['datatype']==='text','Hub attributes preserve type and release metadata');
$q=$db->prepare('SELECT display FROM attribute_value WHERE id=? AND attribute_id=?');
$q->execute([$goldId,$materialId]);
check($q->fetchColumn()==='Gold 14K','enum options use deterministic local UUIDs and stay bound to their field');
$q=$db->prepare('SELECT COUNT(*) FROM category_attribute WHERE category_id=?');
$q->execute([$ringId]);
check((int)$q->fetchColumn()===2,'selected category receives its exact Hub attribute set');
$q->execute([$rootId]);
check((int)$q->fetchColumn()===1,'selected path ancestor retains its inherited Hub attribute set');
$q=$db->prepare('SELECT display FROM attribute_value WHERE id=? AND attribute_id=?');
$q->execute([HubCatalogIdentity::local($app,'option',800,400),HubCatalogIdentity::local($app,'attribute',400)]);
check($q->fetchColumn()==='Gold family','enum options attached to a structural ancestor are projected privately');
$q=$db->prepare("SELECT COUNT(*) FROM category_target_projection WHERE target_app_id=? AND state='active'");
$q->execute([$target]);
check((int)$q->fetchColumn()===1,'only selected category has an active target projection');

$token2=hash('sha256','k14-projection-revision-2');
$manifest2=[
    'target_app_id'=>$app,'target_app_revision'=>2,'snapshot_token'=>$token2,
    'selected_count'=>1,'node_count'=>2,'attribute_count'=>1,'value_count'=>0
];
$db->prepare("UPDATE hub_catalog_state SET phase='syncing',revision=1,touched_at=UTC_TIMESTAMP(6) WHERE app_id=?")->execute([$app]);
snapshot($db,$app,$manifest2,[
    [100,null,'Jewellery',2,0,null],
    [300,100,'Bullion',5,1,5]
],[
    [300,700,'Weight','text',2,1,0]
],[]);
$db->beginTransaction();
$writer->project($manifest2);
$db->commit();

$q=$db->prepare('SELECT state FROM category WHERE id=?');
$q->execute([$ringId]);
check($q->fetchColumn()==='withdrawn','category missing from new Hub snapshot is withdrawn, not deleted');
$q->execute([$bullionId]);
check($q->fetchColumn()==='active','previously structural category becomes active only with a current selected scope');
$q=$db->prepare('SELECT state FROM category_target_projection WHERE target_app_id=? AND central_category_id=?');
$q->execute([$target,$centralRing]);
check($q->fetchColumn()==='withdrawn','previous selection is withdrawn when Hub removes it');
$q->execute([$target,HubCatalogIdentity::centralCategory($app,300)]);
check($q->fetchColumn()==='active','new Hub selection becomes the only active category projection');
$q=$db->prepare('SELECT state FROM hub_catalog_identity_map WHERE app_id=? AND entity_kind=? AND remote_id=? AND owner_remote_id=0');
$q->execute([$app,'attribute',500]);
check($q->fetchColumn()==='withdrawn','removed Hub attribute mapping is retained but withdrawn');
$q=$db->prepare('SELECT state FROM hub_catalog_identity_map WHERE app_id=? AND entity_kind=? AND remote_id=? AND owner_remote_id=?');
$q->execute([$app,'option',900,500]);
check($q->fetchColumn()==='withdrawn','removed Hub option mapping is retained but withdrawn');
$q=$db->prepare('SELECT COUNT(*) FROM category_attribute WHERE category_id=?');
$q->execute([$ringId]);$oldCount=(int)$q->fetchColumn();
$q->execute([$bullionId]);$newCount=(int)$q->fetchColumn();
check($oldCount===0&&$newCount===1,'category attribute links are rebuilt from the current snapshot only');

$bad=$manifest2;$bad['snapshot_token']=str_repeat('0',64);
$db->beginTransaction();
rejects(fn()=>$writer->project($bad),'unpersisted or mismatched Hub snapshot cannot be projected');
$db->rollBack();

echo "K14 catalog projection fixture completed".PHP_EOL;
