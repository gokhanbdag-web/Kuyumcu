<?php
declare(strict_types=1);
use Kuyumcu\Identity\{Credentials,DeviceProof,Realm,SessionStore,StaffRequestProof,Totp,WebAuthnAssertion};

(function()use($root,$db,$con,$hit,$check,$work,$stock,$t,$other,$b,$w,$id,$device,$sk,$key,$password,$token,$role):void {
    $json=['Content-Type: application/json'];
    $base='/api/v1/auth/';
    $post=fn(string $op,array $payload,int $status=200)=>$hit($base.$op,$status,$json,
        json_encode($payload,JSON_THROW_ON_ERROR),true,match(explode('/',$op)[0]) {
            'buyer'=>'127.0.0.4','admin'=>'127.0.0.5',default=>'127.0.0.2'
        });
    $read=fn(string $access,int $status)=>$hit($stock,$status,['Authorization: Bearer '.$access],null,true,'127.0.0.3');
    $auth=$con->httpAuth();
    $store=new SessionStore($auth);
    foreach ([
        [$con->http(),'SELECT password_hash FROM scope011_identity.staff'],
        [$con->warehouseReader(),'SELECT refresh_hash FROM staff_session'],
        [$auth,'SELECT physical_qty FROM scope011_erp.stock_bucket'],
        [$auth,"UPDATE staff SET auth_epoch=99 WHERE 1=0"],
        [$auth,"UPDATE device SET status='disabled' WHERE 1=0"],
        [$auth,"UPDATE admin_mfa SET status='disabled' WHERE 1=0"],
        [$auth,'DELETE FROM verified_session WHERE 1=0'],
        [$auth,'SELECT * FROM admin_webauthn_grant']
    ] as [$conn,$sql]) {
        try { $conn->query($sql); throw new RuntimeException('Excessive access'); }
        catch (PDOException $e) { if (!in_array($e->errorInfo[1],[1044,1142,1143],true)) throw $e; }
    }
    $check(true,'HTTP authentication, warehouse and receiver grants isolated');
    $dir=dirname(__DIR__,2).'/contracts/';
    $draft=json_decode(file_get_contents($dir.'openapi-v1.json'),true,64,JSON_THROW_ON_ERROR);
    $runtime=json_decode(file_get_contents($dir.'k12.openapi.json'),true,64,JSON_THROW_ON_ERROR);
    $expected=['/'=>'get','/health'=>'get','/api/v1/staff/stock/{tenant}/{branch}/{warehouse}/{bucket}'=>'get',
        '/api/v1/internal/hub/receipts'=>'post','/api/v1/admin/support/legal-holds'=>'post',
        '/api/v1/admin/support/tickets/{id}/messages'=>'get'];
    foreach (['staff','buyer','admin'] as $audience) {
        foreach (['login','mfa','refresh'] as $step) {
            $url=$base.$audience.'/'.$step;
            $expected[$url]='post';
            $op=$runtime['paths'][$url]['post'];
            if ($op['operationId']!==$draft['paths']['/auth/'.$audience.'/'.$step]['post']['operationId'] ||
                $op['requestBody']['content']['application/json']['schema']['$ref']!=='#/components/schemas/'.ucfirst($audience).ucfirst($step)) {
                throw new RuntimeException('Auth route drift');
            }
            $hit($url,405,[],null,true,'127.0.0.6');
        }
    }
    foreach ($expected as $url=>$method) {
        if (array_keys($runtime['paths'][$url])!==[$method]) throw new RuntimeException('Unexpected method');
    }
    $check(count($expected)===count($runtime['paths']),'runtime contract covers exactly the live operations');
    $login=['login'=>'same@example.test','password'=>$password,'tenant_id'=>bin2hex($t),'device_id'=>bin2hex($device)];
    $hit($base.'staff/login',405);
    $hit($base.'staff/login',415,[],'{}');
    $hit($base.'staff/login',413,$json,str_repeat(' ',16385));
    $hit($base.'buyer/refresh',422,$json,'{"refresh_token":"bad","refresh\u005ftoken":"'.str_repeat('a',64).'"}');
    $post('staff/login',$login+['role'=>'admin'],422);
    $post('staff/login',array_replace($login,['tenant_id'=>bin2hex($other)]),401);
    $post('staff/login',array_replace($login,['password'=>'wrong']),401);
    $post('buyer/login',$login,422);
    $check(true,'method, size, media, duplicate, injected scope, tenant and password negatives');

    $staffLogin=function()use($post,$login,$db,$t,$id,$device,$key,$sk,$check):array {
        $secret=random_bytes(20);
        $factor=random_bytes(16);
        sql($db,"INSERT INTO mfa_factor(tenant_id,id,staff_id,type,protected_secret_or_pubkey,state)
            VALUES (?,?,?,'totp',?,'active')",[$t,$factor,$id,(new Totp($key))->protect($secret)]);
        $challenge=$post('staff/login',$login)['challenge_id'];
        $message=DeviceProof::loginMessage($challenge,$t,$id,$device);
        $mfa=['challenge_id'=>$challenge,'factor_id'=>bin2hex($factor),'proof'=>Totp::code($secret,intdiv(time(),30))];
        $post('staff/mfa',$mfa,422);
        $post('staff/mfa',$mfa+['device_signature'=>base64_encode(random_bytes(64))],401);
        $signed=$mfa+['device_signature'=>base64_encode(sodium_crypto_sign_detached($message,$sk))];
        $result=$post('staff/mfa',$signed);
        $post('staff/mfa',$signed,401);
        $check($result['device_id']===bin2hex($device),'MFA device ownership and one-use challenge');
        return $result;
    };
    $proof=fn(string $refresh)=>['refresh_token'=>$refresh,'device_signature'=>base64_encode(
        sodium_crypto_sign_detached(DeviceProof::refreshMessage($refresh,$t,$id,$device),$sk))];
    $first=$staffLogin();
    $a=$first['access_token'];
    $r=$first['refresh_token'];
    $read($r,404);
    $read($a,200);
    $branchUuid=substr(bin2hex($b),0,8).'-'.substr(bin2hex($b),8,4).'-'.substr(bin2hex($b),12,4).'-'.substr(bin2hex($b),16,4).'-'.substr(bin2hex($b),20,12);
    $target='/api/v1/staff/products?limit=10';
    $stamp=(string)time();
    $getMessage=StaffRequestProof::canonicalMessage('GET',$target,$branchUuid,$stamp,'','',$a);
    $getServer=['REQUEST_METHOD'=>'GET','REQUEST_URI'=>$target,'HTTP_X_BRANCH_ID'=>$branchUuid,
        'HTTP_X_DEVICE_TIMESTAMP'=>$stamp,'HTTP_AUTHORIZATION'=>'Bearer '.$a,
        'HTTP_X_DEVICE_PROOF'=>base64_encode(sodium_crypto_sign_detached($getMessage,$sk))];
    $requestProof=new StaffRequestProof($auth);
    $verified=$requestProof->verify($getServer,'');
    $check($verified?->id===$id,'K14 GET proof binds live staff session, device, branch and exact request target');
    $changedTarget=$getServer;$changedTarget['REQUEST_URI']='/api/v1/staff/products?limit=11';
    $check($requestProof->verify($changedTarget,'')===null,'K14 request proof rejects changed query string');
    $mediaTarget='/api/v1/staff/media';
    $mediaBody=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/ldcAAAAASUVORK5CYII=',true);
    if(!is_string($mediaBody))throw new RuntimeException('K14 media PNG fixture unavailable');
    $mediaKey='media-proof-test-01';
    $mediaKind='product_image';
    $mediaStamp=(string)time();
    $mediaMessage=StaffRequestProof::canonicalMessage('POST',$mediaTarget,$branchUuid,$mediaStamp,$mediaKey,$mediaBody,$a,$mediaKind);
    $mediaServer=['REQUEST_METHOD'=>'POST','REQUEST_URI'=>$mediaTarget,'HTTP_X_BRANCH_ID'=>$branchUuid,
        'HTTP_X_DEVICE_TIMESTAMP'=>$mediaStamp,'HTTP_IDEMPOTENCY_KEY'=>$mediaKey,'HTTP_X_ASSET_KIND'=>$mediaKind,
        'HTTP_AUTHORIZATION'=>'Bearer '.$a,'HTTP_X_DEVICE_PROOF'=>base64_encode(sodium_crypto_sign_detached($mediaMessage,$sk))];
    $mediaPrincipal=$requestProof->verify($mediaServer,$mediaBody);
    $check($mediaPrincipal?->id===$id,'K14 media proof binds staff session, branch, asset kind and exact body');
    $changedKind=$mediaServer;$changedKind['HTTP_X_ASSET_KIND']='certificate';
    $check($requestProof->verify($changedKind,$mediaBody)===null,'K14 media proof rejects asset kind substitution');
    $mediaPermission=random_bytes(16);
    sql($db,'INSERT INTO permission(id,code,resource,action) VALUES (?,?,?,?)',[$mediaPermission,'media.write','media','write']);
    sql($db,'INSERT INTO role_permission(tenant_id,role_id,permission_id,scope_kind) VALUES (?,?,?,?)',[$t,$role,$mediaPermission,'branch']);
    foreach([['product.write','product','write'],['product.read','product','read']] as [$code,$resource,$action]){
        $permissionId=random_bytes(16);
        sql($db,'INSERT INTO permission(id,code,resource,action) VALUES (?,?,?,?)',[$permissionId,$code,$resource,$action]);
        sql($db,'INSERT INTO role_permission(tenant_id,role_id,permission_id,scope_kind) VALUES (?,?,?,?)',[$t,$role,$permissionId,'branch']);
    }
    $upload=function(string $kind,string $bytes,string $idem,int $status=201)use($hit,$branchUuid,$a,$sk):array {
        $timestamp=(string)time();
        $message=StaffRequestProof::canonicalMessage('POST','/api/v1/staff/media',$branchUuid,$timestamp,$idem,$bytes,$a,$kind);
        if(getenv('KUYUMCU_HTTP_DIAGNOSTICS')==='1')error_log('K14 upload expected: uri=/api/v1/staff/media branch='.$branchUuid.' timestamp='.$timestamp.' idem='.$idem.' kind='.$kind.' body_bytes='.strlen($bytes).' body_sha256='.hash('sha256',$bytes).' message_sha256='.hash('sha256',$message));
        $headers=['Content-Type: application/octet-stream','Authorization: Bearer '.$a,'X-Branch-ID: '.$branchUuid,
            'X-Device-Timestamp: '.$timestamp,'Idempotency-Key: '.$idem,'X-Asset-Kind: '.$kind,
            'X-Device-Proof: '.base64_encode(sodium_crypto_sign_detached($message,$sk))];
        return $hit('/api/v1/staff/media',$status,$headers,$bytes,true,'127.0.0.9');
    };
    $uploaded=$upload('product_image',$mediaBody,'media-upload-0001');
    $check($uploaded['asset_kind']==='product_image'&&$uploaded['mime_type']==='image/png'&&
        $uploaded['access_state']==='pending_review'&&!isset($uploaded['object_key']),
        'K14 image upload is private, content-sniffed and exposes no storage key');
    $replayed=$upload('product_image',$mediaBody,'media-upload-0001',200);
    $check($replayed['id']===$uploaded['id'],'K14 media idempotency returns the original asset');
    $conflict=$upload('product_image',$mediaBody.'x','media-upload-0001',409);
    $check(($conflict['error']??'')==='idempotency_conflict','K14 media idempotency rejects changed body');
    $pdf="%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
    $certificate=$upload('certificate',$pdf,'media-cert-0001');
    $check($certificate['asset_kind']==='certificate'&&$certificate['mime_type']==='application/pdf'&&
        $certificate['access_state']==='private','K14 certificate upload remains private PDF');
    $invalid=$upload('product_image','not-an-image','media-invalid-0001',422);
    $check(($invalid['error']??'')==='invalid_media','K14 media upload rejects content-type spoofing');

    // Synthetic signed-Hub fixture for the real public-variant and tenant product flows.
    $hubApp=9001;$hubNode=200;$hubToken=hash('sha256','k14-http-active-snapshot');
    $categoryId=\Kuyumcu\Catalog\HubCatalogIdentity::local($hubApp,'category',$hubNode);
    $centralCategory=\Kuyumcu\Catalog\HubCatalogIdentity::centralCategory($hubApp,$hubNode);
    $targetApp=\Kuyumcu\Catalog\HubCatalogIdentity::targetApp($hubApp);
    $canonicalProduct=random_bytes(16);$variantId=random_bytes(16);
    $metalId=random_bytes(16);$purityId=random_bytes(16);$certificateTypeId=random_bytes(16);
    $root->prepare("INSERT INTO scope011_catalog.hub_catalog_state(app_id,revision,token,phase,touched_at)
        VALUES (?,1,?,'ready',UTC_TIMESTAMP(6))")->execute([$hubApp,$hubToken]);
    $manifest=json_encode(['target_app_id'=>$hubApp,'target_app_revision'=>1,'snapshot_token'=>$hubToken],JSON_THROW_ON_ERROR);
    $root->prepare("INSERT INTO scope011_catalog.hub_catalog_snapshot(app_id,token,revision,manifest,imported_at)
        VALUES (?,?,1,?,UTC_TIMESTAMP(6))")->execute([$hubApp,$hubToken,$manifest]);
    $root->prepare("INSERT INTO scope011_catalog.hub_catalog_node
        (app_id,token,node_id,parent_id,title,release_id,selectable,scope_revision)
        VALUES (?,?,?,NULL,'Ring',1,1,1)")->execute([$hubApp,$hubToken,$hubNode]);
    $root->prepare("INSERT INTO scope011_catalog.category(id,parent_id,code,name,version,state)
        VALUES (?,NULL,?,'Ring',1,'active')")->execute([$categoryId,'k14-http-ring']);
    $root->prepare("INSERT INTO scope011_catalog.canonical_product
        (id,category_id,sku,brand,state,version,display_name)
        VALUES (?,?,?,'Fixture brand','active',1,'Test Ring')")->execute([$canonicalProduct,$categoryId,'HUB-K14-RING']);
    $root->prepare("INSERT INTO scope011_catalog.canonical_variant
        (id,product_id,variant_key,version,hub_app_id,hub_snapshot_token,hub_category_node_id,hub_scope_revision)
        VALUES (?,?, 'default',1,?,?,?,1)")->execute([$variantId,$canonicalProduct,$hubApp,$hubToken,$hubNode]);
    $root->prepare("INSERT INTO scope011_catalog.hub_catalog_identity_map
        (app_id,entity_kind,remote_id,owner_remote_id,local_id,central_id,snapshot_token,source_revision,scope_revision,state)
        VALUES (?,'category',?,0,?,?,?,1,1,'active')")
        ->execute([$hubApp,$hubNode,$categoryId,$centralCategory,$hubToken]);
    $root->prepare("INSERT INTO scope011_catalog.category_target_projection
        (target_app_id,central_category_id,parent_central_id,local_category_id,distribution_version,schema_version,digest,state)
        VALUES (?,?,NULL,?,1,1,?,'active')")
        ->execute([$targetApp,$centralCategory,$categoryId,hex2bin($hubToken)]);
    $root->prepare("INSERT INTO scope011_catalog.metal(id,code,unit) VALUES (?,'gold','g')")->execute([$metalId]);
    $root->prepare("INSERT INTO scope011_catalog.purity(id,metal_id,karat_theoretical,commercial_milyem)
        VALUES (?,?,22.0000,916.0000)")->execute([$purityId,$metalId]);
    $root->prepare("INSERT INTO scope011_catalog.certificate_type(id,issuer_code,scheme,required_fields_version)
        VALUES (?,'fixture-issuer','assay-v1',1)")->execute([$certificateTypeId]);

    $publicRows=$hit('/api/v1/public/variants',200,[],null,true,'127.0.0.17');
    $check(count($publicRows['items'])===1&&$publicRows['items'][0]['sku']==='HUB-K14-RING',
        'K14 public variant listing returns only the active signed Hub projection');
    $publicPage=$hit('/api/v1/public/variants?limit=1',200,[],null,true,'127.0.0.17');
    $check(count($publicPage['items'])===1&&$publicPage['next_cursor']===null,
        'K14 public variant keyset paging returns the last page without a false cursor');

    $variantUuid=substr(bin2hex($variantId),0,8).'-'.substr(bin2hex($variantId),8,4).'-'.substr(bin2hex($variantId),12,4).'-'.substr(bin2hex($variantId),16,4).'-'.substr(bin2hex($variantId),20,12);
    $purityUuid=substr(bin2hex($purityId),0,8).'-'.substr(bin2hex($purityId),8,4).'-'.substr(bin2hex($purityId),12,4).'-'.substr(bin2hex($purityId),16,4).'-'.substr(bin2hex($purityId),20,12);
    $certificateTypeUuid=substr(bin2hex($certificateTypeId),0,8).'-'.substr(bin2hex($certificateTypeId),8,4).'-'.substr(bin2hex($certificateTypeId),12,4).'-'.substr(bin2hex($certificateTypeId),16,4).'-'.substr(bin2hex($certificateTypeId),20,12);
    $productBody=json_encode([
        'variant_id'=>$variantUuid,'local_sku'=>'K14-HTTP-001','owner_kind'=>'owned',
        'gross_g'=>'10.00000000','gemstone_ct'=>'1.00000000','other_g'=>'0.50000000',
        'purity_id'=>$purityUuid,'actual_milyem'=>'916.0000',
        'media_ids'=>[$uploaded['id']],
        'certificates'=>[['type_id'=>$certificateTypeUuid,'number'=>'K14-CERT-001','media_id'=>$certificate['id']]]
    ],JSON_THROW_ON_ERROR);
    $productKey='product-create-0001';$productStamp=(string)time();
    $productMessage=StaffRequestProof::canonicalMessage('POST','/api/v1/staff/products',$branchUuid,$productStamp,$productKey,$productBody,$a);
    $productHeaders=['Content-Type: application/json','Authorization: Bearer '.$a,'X-Branch-ID: '.$branchUuid,
        'X-Device-Timestamp: '.$productStamp,'Idempotency-Key: '.$productKey,
        'X-Device-Proof: '.base64_encode(sodium_crypto_sign_detached($productMessage,$sk))];
    $created=$hit('/api/v1/staff/products',200,$productHeaders,$productBody,true,'127.0.0.10');
    $check(($created['state']??'')==='created'&&($created['version']??0)===1,
        'K14 branch-authorized product create persists Hub variant, measurement, image and private certificate');
    $replayedProduct=$hit('/api/v1/staff/products',200,$productHeaders,$productBody,true,'127.0.0.10');
    $check($replayedProduct['id']===$created['id'],'K14 product create idempotency returns the original receipt');
    $changedProductBody=str_replace('K14-HTTP-001','K14-HTTP-002',$productBody);
    $changedProductMessage=StaffRequestProof::canonicalMessage('POST','/api/v1/staff/products',$branchUuid,$productStamp,$productKey,$changedProductBody,$a);
    $changedProductHeaders=$productHeaders;
    foreach($changedProductHeaders as $headerIndex=>$headerLine){
        if(str_starts_with($headerLine,'X-Device-Proof: ')){
            $changedProductHeaders[$headerIndex]='X-Device-Proof: '.base64_encode(sodium_crypto_sign_detached($changedProductMessage,$sk));
        }
    }
    $productConflict=$hit('/api/v1/staff/products',409,$changedProductHeaders,$changedProductBody,true,'127.0.0.10');
    $check(($productConflict['error']??'')==='idempotency_conflict','K14 product idempotency rejects changed payload under the same key');

    $productListTarget='/api/v1/staff/products?limit=10';$listStamp=(string)time();
    $listMessage=StaffRequestProof::canonicalMessage('GET',$productListTarget,$branchUuid,$listStamp,'','',$a);
    $listHeaders=['Authorization: Bearer '.$a,'X-Branch-ID: '.$branchUuid,'X-Device-Timestamp: '.$listStamp,
        'X-Device-Proof: '.base64_encode(sodium_crypto_sign_detached($listMessage,$sk))];
    $productList=$hit($productListTarget,200,$listHeaders,null,true,'127.0.0.10');
    $check(count($productList['items'])===1&&$productList['items'][0]['id']===$created['id']&&
        $productList['items'][0]['net_g']==='9.30000000',
        'K14 tenant product list reads back measured net weight and exact product identity');

    $stale=$getServer;$stale['HTTP_X_DEVICE_TIMESTAMP']=(string)(time()-600);
    $staleMessage=StaffRequestProof::canonicalMessage('GET',$target,$branchUuid,$stale['HTTP_X_DEVICE_TIMESTAMP'],'','',$a);
    $stale['HTTP_X_DEVICE_PROOF']=base64_encode(sodium_crypto_sign_detached($staleMessage,$sk));
    $check($requestProof->verify($stale,'')===null,'K14 request proof rejects stale signed timestamps');
    $postBody='{"request":"product-create-fixture"}';
    $postKey='product-create-0001';
    $postMessage=StaffRequestProof::canonicalMessage('POST','/api/v1/staff/products',$branchUuid,$stamp,$postKey,$postBody,$a);
    $postServer=['REQUEST_METHOD'=>'POST','REQUEST_URI'=>'/api/v1/staff/products','HTTP_X_BRANCH_ID'=>$branchUuid,
        'HTTP_X_DEVICE_TIMESTAMP'=>$stamp,'HTTP_IDEMPOTENCY_KEY'=>$postKey,'HTTP_AUTHORIZATION'=>'Bearer '.$a,
        'HTTP_X_DEVICE_PROOF'=>base64_encode(sodium_crypto_sign_detached($postMessage,$sk))];
    $verifiedPost=$requestProof->verify($postServer,$postBody);
    $check($verifiedPost?->id===$id,'K14 POST proof binds raw body and idempotency key');
    $check($requestProof->verify($postServer,$postBody.' ')===null,'K14 POST proof rejects altered body');
    $changedKey=$postServer;$changedKey['HTTP_IDEMPOTENCY_KEY']='product-create-0002';
    $check($requestProof->verify($changedKey,$postBody)===null,'K14 POST proof rejects changed idempotency key');
    $missingKey=$postServer;unset($missingKey['HTTP_IDEMPOTENCY_KEY']);
    $check($requestProof->verify($missingKey,$postBody)===null,'K14 POST proof requires an idempotency key');
    $post('staff/refresh',$proof($a),401);
    $post('buyer/refresh',['refresh_token'=>$r],401);
    $post('admin/refresh',['refresh_token'=>$r],401);
    $post('staff/refresh',['refresh_token'=>$r],422);
    $post('staff/refresh',array_replace($proof($r),['device_signature'=>base64_encode(random_bytes(64))]),401);
    $post('staff/refresh',$proof($r)+['tenant_id'=>bin2hex($other)],422);
    $read($a,200);
    $check(true,'refresh and access separation, wrong realm, signature and supplied scope denied');
    $q=$db->prepare('SELECT refresh_hash,UNIX_TIMESTAMP(expires_at) FROM staff_session WHERE access_hash=?');
    $q->execute([SessionStore::digest($a)]);
    [$stored,$deadline]=$q->fetch(PDO::FETCH_NUM);
    $check($stored!==hex2bin($r) && $stored===hash('sha256',"kuyumcu/k12/refresh/v1\0staff\0".$r,true),'only domain-separated refresh digest persisted');
    sql($db,'UPDATE verified_session SET expires_at=UNIX_TIMESTAMP()-1 WHERE token_hash=?',[SessionStore::digest($a)]);
    $read($a,404);
    $next=$post('staff/refresh',$proof($r));
    $q->execute([SessionStore::digest($next['access_token'])]);
    $check($next['access_token']!==$a && $next['refresh_token']!==$r && $q->fetchColumn(1)===$deadline,
        'expired access renewed once with fixed family deadline');
    $read($next['access_token'],200);
    $post('staff/refresh',array_replace($proof($r),['device_signature'=>base64_encode(random_bytes(64))]),401);
    $read($next['access_token'],200);
    $post('staff/refresh',$proof($r),401);
    $read($next['access_token'],404);
    $post('staff/refresh',$proof($next['refresh_token']),401);
    $read($token,200);
    $check(true,'authenticated replay invalidates descendants only, forged replay cannot log out');

    $two=$staffLogin();
    $request=$proof($two['refresh_token']);
    foreach ([
        ['tenant','id=?',[$t]],['branch','tenant_id=? AND id=?',[$t,$b]],
        ['staff_branch','tenant_id=? AND staff_id=? AND branch_id=?',[$t,$id,$b]],
        ['device','tenant_id=? AND id=?',[$t,$device]],['staff','tenant_id=? AND id=?',[$t,$id]]
    ] as [$table,$where,$params]) {
        sql($db,"UPDATE $table SET status='disabled' WHERE $where",$params);
        try { $post('staff/refresh',$request,401); }
        finally { sql($db,"UPDATE $table SET status='active' WHERE $where",$params); }
    }
    foreach ([['device','epoch',$device],['staff','auth_epoch',$id]] as [$table,$field,$who]) {
        sql($db,"UPDATE $table SET $field=$field+1 WHERE tenant_id=? AND id=?",[$t,$who]);
        try { $post('staff/refresh',$request,401); $read($two['access_token'],404); }
        finally { sql($db,"UPDATE $table SET $field=$field-1 WHERE tenant_id=? AND id=?",[$t,$who]); }
    }
    $newBranch=random_bytes(16);
    sql($db,"INSERT INTO branch(tenant_id,id,name,activity,status) VALUES (?,?,'K12 Branch','retail','active')",[$t,$newBranch]);
    sql($db,"INSERT INTO staff_branch(tenant_id,staff_id,branch_id,status) VALUES (?,?,?,'active')",[$t,$id,$newBranch]);
    sql($db,'UPDATE device SET branch_id=? WHERE tenant_id=? AND id=?',[$newBranch,$t,$device]);
    try {
        $post('staff/refresh',$request,401);
        $check(!$store->resolve($two['access_token'],Realm::Staff,$newBranch),'same device transferred to another active branch needs new login');
    } finally {
        sql($db,'UPDATE device SET branch_id=? WHERE tenant_id=? AND id=?',[$b,$t,$device]);
        sql($db,'DELETE FROM staff_branch WHERE tenant_id=? AND staff_id=? AND branch_id=?',[$t,$id,$newBranch]);
        sql($db,'DELETE FROM branch WHERE tenant_id=? AND id=?',[$t,$newBranch]);
    }
    $swap=sodium_crypto_sign_keypair();
    sql($db,'UPDATE device SET public_key=? WHERE tenant_id=? AND id=?',[base64_encode(sodium_crypto_sign_publickey($swap)),$t,$device]);
    try {
        $message=DeviceProof::refreshMessage($two['refresh_token'],$t,$id,$device);
        $changed=base64_encode(sodium_crypto_sign_detached($message,sodium_crypto_sign_secretkey($swap)));
        $post('staff/refresh',array_replace($request,['device_signature'=>$changed]),401);
        $read($two['access_token'],404);
        $check($store->resolve($two['access_token'],Realm::Staff)===null,'device key substitution without epoch bump denied');
    } finally {
        sql($db,'UPDATE device SET public_key=? WHERE tenant_id=? AND id=?',[base64_encode(sodium_crypto_sign_publickey_from_secretkey($sk)),$t,$device]);
    }
    sql($db,"UPDATE staff_warehouse SET status='disabled' WHERE tenant_id=? AND staff_id=? AND warehouse_id=?",[$t,$id,$w]);
    try {
        $rotated=$post('staff/refresh',$request);
        $read($rotated['access_token'],404);
        $read($two['access_token'],404);
    } finally {
        sql($db,"UPDATE staff_warehouse SET status='active' WHERE tenant_id=? AND staff_id=? AND warehouse_id=?",[$t,$id,$w]);
    }
    $read($rotated['access_token'],200);
    $store->revoke($two['access_token'],Realm::Staff);
    $read($rotated['access_token'],404);
    $post('staff/refresh',$proof($rotated['refresh_token']),401);
    $check(true,'live membership and epochs checked, no warehouse escalation, stale access revoke reaches successor');

    $buyer=random_bytes(16);
    $pass=bin2hex(random_bytes(18)).'"test:ş';
    $loginBuyer=['login'=>'buyer-k12@example.test','password'=>$pass];
    sql($db,"INSERT INTO customer(id,login_normalized,password_hash,status) VALUES (?,?,?,'active')",
        [$buyer,$loginBuyer['login'],Credentials::hash($pass)]);
    $buyerLogin=function()use($post,$buyer,$loginBuyer,$db,$key) {
        $secret=random_bytes(20);$factor=random_bytes(16);
        sql($db,"INSERT INTO customer_mfa(id,customer_id,type,protected_secret_or_pubkey,status)
            VALUES (?,?,'totp',?,'active')",[$factor,$buyer,(new Totp($key))->protect($secret)]);
        $challenge=$post('buyer/login',$loginBuyer);
        return $post('buyer/mfa',['challenge_id'=>$challenge['challenge_id'],'factor_id'=>bin2hex($factor),
            'proof'=>Totp::code($secret,intdiv(time(),30))]);
    };
    $buyerPair=$buyerLogin();
    $supportPath='/api/v1/buyer/support/requests';
    $makeSupportOrder=function(string $customerId,string $tenantId) use ($root): array {
        $cart=random_bytes(16);$checkout=random_bytes(16);$address=random_bytes(16);$order=random_bytes(16);
        $order[6]=chr((ord($order[6])&0x0f)|0x40);$order[8]=chr((ord($order[8])&0x3f)|0x80);
        sql($root,"INSERT INTO scope011_commerce.cart(id,customer_id,state,version) VALUES (?,?,'active',1)",[$cart,$customerId]);
        sql($root,"INSERT INTO scope011_commerce.checkout(id,cart_id,customer_id,state,idempotency_ref,expires_at) VALUES (?,?,?,'confirmed',?,UTC_TIMESTAMP(6)+INTERVAL 1 DAY)",
            [$checkout,$cart,$customerId,bin2hex(random_bytes(16))]);
        sql($root,"INSERT INTO scope011_commerce.customer_address(id,customer_id,protected_address,state) VALUES (?,?,?,'active')",
            [$address,$customerId,random_bytes(64)]);
        sql($root,'INSERT INTO scope011_commerce.order_header(tenant_id,id,checkout_id,customer_id,address_ref,state,currency,version) VALUES (?,?,?,?,?,?,?,1)',
            [$tenantId,$order,$checkout,$customerId,$address,'placed','TRY']);
        $hex=bin2hex($order);
        return [$order,substr($hex,0,8).'-'.substr($hex,8,4).'-'.substr($hex,12,4).'-'.substr($hex,16,4).'-'.substr($hex,20,12)];
    };
    [$orderBytes,$orderUuid]=$makeSupportOrder($buyer,$t);
    $foreignBuyer=random_bytes(16);
    sql($db,"INSERT INTO customer(id,login_normalized,password_hash,status) VALUES (?,?,?,'active')",
        [$foreignBuyer,'foreign-support@example.test',Credentials::hash(bin2hex(random_bytes(24)))]);
    [$foreignOrder,$foreignOrderUuid]=$makeSupportOrder($foreignBuyer,$t);
    $supportPayload=['purpose'=>'order','subject'=>'Order support request','initial_message'=>'Please check this order','order_id'=>$orderUuid];
    $supportHeaders=['Content-Type: application/json','Authorization: Bearer '.$buyerPair['access_token'],'Idempotency-Key: buyer-support-0001'];
    $supportReceipt=$hit($supportPath,200,$supportHeaders,json_encode($supportPayload,JSON_THROW_ON_ERROR));
    if (!preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/D',$supportReceipt['id'])) throw new RuntimeException('Buyer support ticket UUID');
    $again=$hit($supportPath,200,$supportHeaders,json_encode($supportPayload,JSON_THROW_ON_ERROR));
    if ($again['id']!==$supportReceipt['id']) throw new RuntimeException('Buyer support idempotent replay');
    $conflict=$supportPayload;$conflict['subject']='Different subject';
    $hit($supportPath,409,$supportHeaders,json_encode($conflict,JSON_THROW_ON_ERROR));
    $duplicateJson='{"purpose":"order","subject":"first subject","subject":"second subject","initial_message":"duplicate field must fail"}';
    $hit($supportPath,422,['Content-Type: application/json','Authorization: Bearer '.$buyerPair['access_token'],'Idempotency-Key: buyer-support-duplicate'], $duplicateJson);
    $foreignPayload=$supportPayload;$foreignPayload['order_id']=$foreignOrderUuid;
    $hit($supportPath,404,['Content-Type: application/json','Authorization: Bearer '.$buyerPair['access_token'],'Idempotency-Key: buyer-support-foreign'],json_encode($foreignPayload,JSON_THROW_ON_ERROR));
    $hit($supportPath,401,['Content-Type: application/json','Idempotency-Key: buyer-support-no-auth'],json_encode($supportPayload,JSON_THROW_ON_ERROR));
    $hit($supportPath,405,[],null);
    $ticket=hex2bin(str_replace('-','',$supportReceipt['id']));
    $q=$root->prepare('SELECT m.id,m.ciphertext,m.nonce,m.auth_tag,m.key_ref,m.retention_until,t.customer_id,t.purpose FROM scope011_commerce.support_ticket t JOIN scope011_commerce.support_message m ON m.ticket_id=t.id WHERE t.id=?');
    $q->execute([$ticket]);$envelope=$q->fetch(PDO::FETCH_ASSOC);
    $aad="kuyumcu/support-message/v1\0".$ticket.$envelope['id'].$buyer."\0".$envelope['purpose'];
    $plain=openssl_decrypt($envelope['ciphertext'],'aes-256-gcm',hex2bin(getenv('KUYUMCU_SUPPORT_ENCRYPTION_KEY_HEX')),OPENSSL_RAW_DATA,$envelope['nonce'],$envelope['auth_tag'],$aad);
    $decoded=$plain===false?null:json_decode($plain,true,8,JSON_THROW_ON_ERROR);
    $check(is_array($decoded)&&$decoded['subject']===$supportPayload['subject']&&$decoded['initial_message']===$supportPayload['initial_message']&&$decoded['order_id']===$orderUuid,
        'buyer support AES-256-GCM envelope authenticates ticket, message, customer and purpose');
    $check(strlen($envelope['nonce'])===12&&strlen($envelope['auth_tag'])===16&&strlen($envelope['key_ref'])===16&&
        $envelope['ciphertext']!==''&&!str_contains($envelope['ciphertext'],$supportPayload['initial_message'])&&
        strtotime($envelope['retention_until'])>time(),'buyer support stores only bounded authenticated ciphertext and retention metadata');
    $q=$root->prepare('SELECT COUNT(*) FROM scope011_commerce.support_ticket WHERE customer_id=?');$q->execute([$buyer]);$ticketCount=(int)$q->fetchColumn();
    $q=$root->prepare("SELECT COUNT(*) FROM scope011_ops.outbox_event WHERE aggregate_ref=? AND type='support.ticket.created'");$q->execute([$ticket]);$outboxCount=(int)$q->fetchColumn();
    $q=$root->prepare("SELECT COUNT(*) FROM scope011_ops.audit_event WHERE scope_ref=? AND actor_ref=? AND action='buyer.support.ticket.create' AND result='created'");$q->execute([$buyer,$buyer]);$createAudit=(int)$q->fetchColumn();
    $q=$root->prepare("SELECT COUNT(*) FROM scope011_ops.audit_event WHERE scope_ref=? AND actor_ref=? AND action='buyer.support.ticket.replay' AND result='returned'");$q->execute([$buyer,$buyer]);$replayAudit=(int)$q->fetchColumn();
    $q=$root->prepare("SELECT COUNT(*) FROM scope011_ops.audit_event WHERE scope_ref=? AND actor_ref=? AND action='buyer.support.ticket.create' AND result='denied'");$q->execute([$buyer,$buyer]);$deniedAudit=(int)$q->fetchColumn();
    $check($ticketCount===1&&$outboxCount===1&&$createAudit===1&&$replayAudit===1&&$deniedAudit===2,
        'buyer support ticket, outbox and append-only create/replay/denial audit committed consistently');
    $q=$root->prepare('UPDATE scope011_commerce.support_message SET created_at=UTC_TIMESTAMP(6)-INTERVAL 2 DAY,retention_until=UTC_TIMESTAMP(6)-INTERVAL 1 SECOND,wrapped_key=REPEAT(CHAR(87),48) WHERE id=?');
    $q->execute([$envelope['id']]);
    $retentionWorker=new \Kuyumcu\Http\SupportRetentionWorker($con->supportRetention(),'scope011');
    $redacted=$retentionWorker->redactExpired(10);
    $redactedAgain=$retentionWorker->redactExpired(10);
    $q=$root->prepare('SELECT ciphertext,wrapped_key,redacted_at FROM scope011_commerce.support_message WHERE id=?');$q->execute([$envelope['id']]);$redaction=$q->fetch(PDO::FETCH_ASSOC);
    $q=$root->prepare("SELECT COUNT(*) FROM scope011_ops.outbox_event WHERE aggregate_ref=? AND type='support.message.redacted'");$q->execute([$envelope['id']]);$redactionEvents=(int)$q->fetchColumn();
    $q=$root->prepare("SELECT COUNT(*) FROM scope011_ops.audit_event WHERE scope_ref=? AND actor_ref=? AND action='support.message.retention_redact' AND result='redacted'");$q->execute([$ticket,str_repeat("\0",16)]);$redactionAudit=(int)$q->fetchColumn();
    $check($redacted===1&&$redactedAgain===0&&$redaction['ciphertext']===null&&$redaction['redacted_at']!==null&&$redactionEvents===1&&$redactionAudit===1,
        'expired buyer support ciphertext redacted once with outbox event');
    $supportDb=$con->buyerSupport();
    $retentionDb=$con->supportRetention();
    $supportIdentity=$con->buyerSupportIdentity();
    try {$supportIdentity->query('SELECT password_hash FROM customer');throw new RuntimeException('Buyer session reader exposed password hashes');}
    catch(PDOException $e){if(!in_array((int)($e->errorInfo[1]??0),[1044,1142,1143],true))throw $e;}
    foreach (['SELECT ciphertext FROM scope011_commerce.support_message','UPDATE scope011_commerce.support_message SET ciphertext=NULL','DELETE FROM scope011_commerce.support_message','SELECT password_hash FROM scope011_identity.customer'] as $deniedSql) {
        try {$supportDb->query($deniedSql);throw new RuntimeException('Buyer support privilege escalation');}
        catch(PDOException $e){if(!in_array((int)($e->errorInfo[1]??0),[1044,1142,1143],true))throw $e;}
    }
    try {$retentionDb->query('SELECT ciphertext FROM scope011_commerce.support_message');throw new RuntimeException('Retention worker can read ciphertext');}
    catch(PDOException $e){if(!in_array((int)($e->errorInfo[1]??0),[1044,1142,1143],true))throw $e;}
    $check(true,'buyer support and retention accounts cannot read ciphertext; session reader cannot read password hashes');
    $buyerRefresh=['refresh_token'=>$buyerPair['refresh_token']];
    $post('admin/refresh',$buyerRefresh,401);
    // Force failure after consumption but before the replacement can persist.
    $root->exec("CREATE TRIGGER scope011_identity.k12_rollback BEFORE INSERT ON scope011_identity.customer_session
        FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test rollback'");
    try { $post('buyer/refresh',$buyerRefresh,503); }
    finally { $root->exec('DROP TRIGGER scope011_identity.k12_rollback'); }
    $check($store->resolve($buyerPair['access_token'],Realm::Customer)?->id===$buyer,
        'failed rotation rolls back both grants');
    $fresh=$post('buyer/refresh',$buyerRefresh);
    $read($fresh['access_token'],404);
    $check(!$store->resolve($buyerPair['access_token'],Realm::Customer) &&
        $store->resolve($fresh['access_token'],Realm::Customer)?->id===$buyer,'buyer rotation removes old access without staff authority');
    sql($db,'UPDATE customer_session SET expires_at=UTC_TIMESTAMP()-INTERVAL 1 SECOND WHERE access_hash=?',
        [SessionStore::digest($fresh['access_token'])]);
    $post('buyer/refresh',['refresh_token'=>$fresh['refresh_token']],401);
    $check(true,'absolute refresh expiry enforced');

    // Caller already holds a snapshot that predates both generations.
    $older=$con->httpAuth();
    $older->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $older->beginTransaction();
    try {
        $older->query('SELECT COUNT(*) FROM customer_session')->fetchColumn();
        $initial=$buyerLogin();
        $next=$post('buyer/refresh',['refresh_token'=>$initial['refresh_token']]);
        $probe=$older->prepare('SELECT COUNT(*) FROM customer_session WHERE access_hash=?');
        $probe->execute([SessionStore::digest($initial['access_token'])]);
        if ((int)$probe->fetchColumn()!==0) throw new RuntimeException('Expected older snapshot');
        (new SessionStore($older))->revoke($initial['access_token'],Realm::Customer);
        if (!$older->inTransaction()) throw new RuntimeException('Caller transaction was committed');
        $older->commit();
    } finally {
        if ($older->inTransaction()) $older->rollBack();
    }
    $check(!$store->resolve($next['access_token'],Realm::Customer),
        'revoke sees the current family despite an older transaction snapshot');
    $post('buyer/refresh',['refresh_token'=>$next['refresh_token']],401);

    // Two independent HTTPS requests to multiple FPM children, no shared PDO.
    $race=$buyerLogin();
    $multi=curl_multi_init();
    $handles=[];
    foreach ([1,2] as $i) {
        $h=curl_init('https://127.0.0.1:18443'.$base.'buyer/refresh');
        curl_setopt_array($h,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CAINFO=>$work.'/cert',CURLOPT_TIMEOUT=>10,
            CURLOPT_HTTPHEADER=>$json,CURLOPT_POSTFIELDS=>json_encode(['refresh_token'=>$race['refresh_token']])]);
        curl_multi_add_handle($multi,$h);$handles[]=$h;
    }
    do {
        if (curl_multi_exec($multi,$running)!==CURLM_OK) throw new RuntimeException('Refresh race transport');
        if ($running) curl_multi_select($multi,1);
    } while ($running);
    $codes=[];
    foreach ($handles as $h) {
        $status=curl_getinfo($h,CURLINFO_HTTP_CODE);
        $codes[]=$status;
        $data=json_decode(curl_multi_getcontent($h),true,8,JSON_THROW_ON_ERROR);
        if ($status===200) $winner=$data;
        curl_multi_remove_handle($multi,$h);
    }
    sort($codes);
    $check($codes===[200,401] && !$store->resolve($winner['access_token'],Realm::Customer),
        'concurrent refresh one winner, replay revokes the family');
    $post('buyer/refresh',['refresh_token'=>$winner['refresh_token']],401);

    $admin=random_bytes(16);$factor=random_bytes(16);$cred=random_bytes(32);
    $ec=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_EC,'curve_name'=>'prime256v1']);
    $loginAdmin=['login'=>'admin-k12@example.test','password'=>bin2hex(random_bytes(16))];
    sql($db,"INSERT INTO platform_admin(id,login_normalized,password_hash,status,auth_epoch) VALUES (?,?,?,'active',1)",
        [$admin,$loginAdmin['login'],Credentials::hash($loginAdmin['password'])]);
    sql($root,"INSERT INTO scope011_identity.admin_mfa(id,admin_id,type,protected_secret_or_pubkey,status,last_counter)
        VALUES (?,?,'webauthn',?,'active',0)",[$factor,$admin,json_encode(['id'=>base64_encode($cred),'pem'=>openssl_pkey_get_details($ec)['key']])]);
    $challenge=$post('admin/login',$loginAdmin)['challenge_id'];
    $assertion=function($origin)use($ec,$challenge,$cred,$factor) {
        $client=json_encode(['type'=>'webauthn.get','origin'=>$origin,'challenge'=>WebAuthnAssertion::b64(hex2bin($challenge))]);
        $auth=hash('sha256','admin.example.test',true).chr(5).pack('N',1);
        if (!openssl_sign($auth.hash('sha256',$client,true),$signature,$ec,OPENSSL_ALGO_SHA256)) throw new RuntimeException('test signing');
        return ['challenge_id'=>$challenge,'factor_id'=>bin2hex($factor),'credential_id'=>base64_encode($cred),
            'client_data'=>base64_encode($client),'auth_data'=>base64_encode($auth),'proof'=>base64_encode($signature)];
    };
    $post('admin/mfa',$assertion('https://other.example.test'),401);
    $adminPair=$post('admin/mfa',$assertion('https://admin.example.test'));

    $transcriptOpsConnection=$con->supportTranscriptReader();
    try{$transcriptOpsConnection->query('SELECT id FROM scope011_ops.audit_event LIMIT 1');throw new RuntimeException('Transcript reader can inspect audit log');}
    catch(PDOException $error){if(!in_array($error->errorInfo[1]??0,[1142,1143],true))throw $error;}
    try{$transcriptOpsConnection->exec('UPDATE scope011_commerce.support_message SET ciphertext=ciphertext LIMIT 1');throw new RuntimeException('Transcript reader can mutate messages');}
    catch(PDOException $error){if(!in_array($error->errorInfo[1]??0,[1142,1143],true))throw $error;}
    $transcriptIdentityConnection=$con->supportTranscriptIdentity();
    try{$transcriptIdentityConnection->exec('UPDATE scope011_identity.platform_admin SET status=status LIMIT 1');throw new RuntimeException('Transcript identity can mutate admins');}
    catch(PDOException $error){if(!in_array($error->errorInfo[1]??0,[1142,1143],true))throw $error;}
    $check(true,'transcript reader can only read scoped encrypted columns and append audit; identity account is read-only');

    $buyerPairForTranscript=$buyerLogin();
    $transcriptPayload=['purpose'=>'account','subject'=>'Transcript read test','initial_message'=>'Encrypted support message must be audited before decryption'];
    $transcriptTicket=$hit('/api/v1/buyer/support/requests',200,
        ['Content-Type: application/json','Authorization: Bearer '.$buyerPairForTranscript['access_token'],'Idempotency-Key: buyer-support-transcript-read-0001'],
        json_encode($transcriptPayload,JSON_THROW_ON_ERROR));
    $transcriptTicketBytes=hex2bin(str_replace('-','',$transcriptTicket['id']));
    $transcriptMessageQuery=$root->prepare('SELECT id FROM scope011_commerce.support_message WHERE ticket_id=?');
    $transcriptMessageQuery->execute([$transcriptTicketBytes]);$transcriptMessage=$transcriptMessageQuery->fetchColumn();
    if(!is_string($transcriptMessage)||strlen($transcriptMessage)!==16)throw new RuntimeException('Support transcript test message missing');
    $transcriptPath='/api/v1/admin/support/tickets/'.$transcriptTicket['id'].'/messages';
    $transcriptReasonDigest=hash('sha256','approved support transcript review case 2027-01');
    $transcriptReasonBytes=hex2bin($transcriptReasonDigest);
    $transcriptReasonHeader='X-Access-Reason-Digest: '.$transcriptReasonDigest;
    $deniedTranscript=$hit($transcriptPath,403,['Authorization: Bearer '.$adminPair['access_token'],$transcriptReasonHeader],null,true,'127.0.0.11');
    $transcriptAudit=$root->prepare("SELECT COUNT(*) FROM scope011_ops.audit_event WHERE scope_ref=? AND action='support.transcript.message.read'");
    $transcriptAudit->execute([$transcriptMessage]);
    $deniedTicketAudit=$root->prepare("SELECT COUNT(*) FROM scope011_ops.audit_event WHERE scope_ref=? AND action='support.transcript.read' AND result='denied'");
    $deniedTicketAudit->execute([$transcriptTicketBytes]);
    $check($deniedTranscript['code']==='forbidden'&&(int)$transcriptAudit->fetchColumn()===0&&(int)$deniedTicketAudit->fetchColumn()===1,
        'support transcript read denied without entitlement, ticket-level denial audited and no message read recorded');
    $transcriptRole=random_bytes(16);
    sql($root,"INSERT INTO scope011_identity.admin_role(id,code,permission_version) VALUES (?,?,1)",[$transcriptRole,'support-transcript-read-test']);
    $permissionQuery=$root->prepare('SELECT id FROM scope011_identity.permission WHERE code=?');
    $permissionQuery->execute(['support.transcript.read']);$transcriptPermission=$permissionQuery->fetchColumn();
    if(!is_string($transcriptPermission)||strlen($transcriptPermission)!==16)throw new RuntimeException('Support transcript permission seed missing');
    sql($root,'INSERT INTO scope011_identity.admin_role_permission(role_id,permission_id) VALUES (?,?)',[$transcriptRole,$transcriptPermission]);
    sql($root,'INSERT INTO scope011_identity.admin_role_member(admin_id,role_id) VALUES (?,?)',[$admin,$transcriptRole]);
    $missingReason=$hit($transcriptPath,422,['Authorization: Bearer '.$adminPair['access_token']],null,true,'127.0.0.12');
    $check($missingReason['code']==='invalid_reason_digest','transcript reader requires a case-reason digest before reading');
    $transcriptRead=$hit($transcriptPath,200,['Authorization: Bearer '.$adminPair['access_token'],$transcriptReasonHeader],null,true,'127.0.0.13');
    $check($transcriptRead['count']===1&&$transcriptRead['messages'][0]['subject']===$transcriptPayload['subject']&&
        $transcriptRead['messages'][0]['message']===$transcriptPayload['initial_message']&&$transcriptRead['messages'][0]['redacted']===false,
        'authorized transcript read decrypts the KMS-compatible AES-GCM envelope');
    $transcriptAudit->execute([$transcriptMessage]);
    $check((int)$transcriptAudit->fetchColumn()===1,
        'each decrypted support message has one access audit committed before response');
    $envelopeQuery=$root->prepare('SELECT ciphertext,nonce,auth_tag,key_ref,wrapped_key FROM scope011_commerce.support_message WHERE id=?');
    $envelopeQuery->execute([$transcriptMessage]);$auditEnvelope=$envelopeQuery->fetch(PDO::FETCH_ASSOC);
    $envelopeAuditBytes="kuyumcu/support-envelope-audit/v1\0";
    foreach(['ciphertext','nonce','auth_tag','key_ref','wrapped_key'] as $field){
        $value=$auditEnvelope[$field]??'';
        if(!is_string($value))throw new RuntimeException('Support envelope audit fixture is invalid');
        $envelopeAuditBytes.=pack('N',strlen($value)).$value;
    }
    $envelopeAuditDigest=hash('sha256',$envelopeAuditBytes,true);
    $expectedTranscriptAudit=hash('sha256',"kuyumcu/support-transcript/read/v2\0".$transcriptTicketBytes.$transcriptMessage.$admin.$transcriptReasonBytes.$envelopeAuditDigest,true);
    $auditDigestQuery=$root->prepare("SELECT digest FROM scope011_ops.audit_event WHERE scope_ref=? AND actor_ref=? AND action='support.transcript.message.read' AND result='authorized'");
    $auditDigestQuery->execute([$transcriptMessage,$admin]);$storedTranscriptAudit=$auditDigestQuery->fetchColumn();
    $check(is_string($storedTranscriptAudit)&&hash_equals($expectedTranscriptAudit,$storedTranscriptAudit),
        'transcript access audit binds ciphertext, nonce, tag, key reference and wrapped-key envelope');
    $hit($transcriptPath,401,['Authorization: Bearer '.$token,$transcriptReasonHeader],null,true,'127.0.0.14');
    $buyerPairForHold=$buyerLogin();
    $holdPayload=['purpose'=>'account','subject'=>'Legal hold test','initial_message'=>'Retention must pause while a legal hold is active'];
    $holdTicket=$hit('/api/v1/buyer/support/requests',200,
        ['Content-Type: application/json','Authorization: Bearer '.$buyerPairForHold['access_token'],'Idempotency-Key: buyer-support-legal-hold-0001'],
        json_encode($holdPayload,JSON_THROW_ON_ERROR));
    $holdTicketBytes=hex2bin(str_replace('-','',$holdTicket['id']));
    $holdMessageQuery=$root->prepare('SELECT id FROM scope011_commerce.support_message WHERE ticket_id=?');
    $holdMessageQuery->execute([$holdTicketBytes]);$holdMessage=$holdMessageQuery->fetchColumn();
    if(!is_string($holdMessage)||strlen($holdMessage)!==16)throw new RuntimeException('Support legal hold test message missing');
    $root->prepare('UPDATE scope011_commerce.support_message SET created_at=UTC_TIMESTAMP(6)-INTERVAL 2 DAY,retention_until=UTC_TIMESTAMP(6)-INTERVAL 1 SECOND,wrapped_key=REPEAT(CHAR(87),48) WHERE id=?')->execute([$holdMessage]);
    $holdPath='/api/v1/admin/support/legal-holds';
    $holdCommand=['action'=>'place','ticket_id'=>$holdTicket['id'],'reason_digest'=>hash('sha256','test legal basis')];
    $holdHeaders=['Content-Type: application/json','Authorization: Bearer '.$adminPair['access_token'],'Idempotency-Key: support-legal-hold-place-0001'];
    $deniedHold=$hit($holdPath,403,['Content-Type: application/json','Authorization: Bearer '.$adminPair['access_token'],'Idempotency-Key: support-legal-hold-denied-0001'],json_encode($holdCommand,JSON_THROW_ON_ERROR));
    $deniedAuditQuery=$root->prepare("SELECT COUNT(*) FROM scope011_ops.audit_event WHERE scope_ref=? AND actor_ref=? AND action='support.legal_hold.place' AND result='denied'");
    $deniedAuditQuery->execute([$holdTicketBytes,$admin]);$deniedAuditCount=(int)$deniedAuditQuery->fetchColumn();
    $check($deniedHold['code']==='forbidden'&&$deniedAuditCount===1,'missing legal-hold entitlement is denied and audited');
    $holdRole=random_bytes(16);
    sql($root,"INSERT INTO scope011_identity.admin_role(id,code,permission_version) VALUES (?,?,1)",[$holdRole,'support-legal-hold-test']);
    foreach(['support.legal_hold.place','support.legal_hold.release'] as $permissionCode){
        $permissionQuery=$root->prepare('SELECT id FROM scope011_identity.permission WHERE code=?');
        $permissionQuery->execute([$permissionCode]);$permissionId=$permissionQuery->fetchColumn();
        if(!is_string($permissionId)||strlen($permissionId)!==16)throw new RuntimeException('Support legal hold permission seed missing');
        sql($root,'INSERT INTO scope011_identity.admin_role_permission(role_id,permission_id) VALUES (?,?)',[$holdRole,$permissionId]);
    }
    sql($root,'INSERT INTO scope011_identity.admin_role_member(admin_id,role_id) VALUES (?,?)',[$admin,$holdRole]);
    $placed=$hit($holdPath,200,$holdHeaders,json_encode($holdCommand,JSON_THROW_ON_ERROR));
    $placedReplay=$hit($holdPath,200,$holdHeaders,json_encode($holdCommand,JSON_THROW_ON_ERROR));
    $check($placed['state']==='placed'&&$placedReplay['state']==='replayed'&&$placedReplay['id']===$placed['id'],
        'admin entitlement and idempotent legal hold placement');
    $duplicateHold=$hit($holdPath,409,['Content-Type: application/json','Authorization: Bearer '.$adminPair['access_token'],'Idempotency-Key: support-legal-hold-place-0002'],json_encode($holdCommand,JSON_THROW_ON_ERROR));
    $check($duplicateHold['code']==='hold_exists','only one active legal hold per support ticket');
    $retentionForHold=new \Kuyumcu\Http\SupportRetentionWorker($con->supportRetention(),'scope011');
    $heldRedactions=$retentionForHold->redactExpired(10);
    $holdCipherQuery=$root->prepare('SELECT ciphertext,wrapped_key,redacted_at FROM scope011_commerce.support_message WHERE id=?');
    $holdCipherQuery->execute([$holdMessage]);$heldCipher=$holdCipherQuery->fetch(PDO::FETCH_ASSOC);
    $check($heldCipher['ciphertext']!==null&&$heldCipher['wrapped_key']!==null&&$heldCipher['redacted_at']===null,
        'active legal hold prevents expired support-message redaction');
    $releaseCommand=['action'=>'release','ticket_id'=>$holdTicket['id'],'reason_digest'=>hash('sha256','test release authority')];
    $released=$hit($holdPath,200,['Content-Type: application/json','Authorization: Bearer '.$adminPair['access_token'],'Idempotency-Key: support-legal-hold-release-0001'],json_encode($releaseCommand,JSON_THROW_ON_ERROR));
    $afterRelease=$retentionForHold->redactExpired(10);
    $holdCipherQuery->execute([$holdMessage]);$releasedCipher=$holdCipherQuery->fetch(PDO::FETCH_ASSOC);
    $holdEventQuery=$root->prepare("SELECT COUNT(*) FROM scope011_ops.support_legal_hold_event WHERE ticket_id=?");
    $holdEventQuery->execute([$holdTicketBytes]);$holdEventCount=(int)$holdEventQuery->fetchColumn();
    $check($released['state']==='released'&&$afterRelease===1&&$releasedCipher['ciphertext']===null&&$releasedCipher['wrapped_key']===null&&$holdEventCount===2,
        'legal hold release is audited and retention resumes exactly once');
    $missingTranscript='/api/v1/admin/support/tickets/'.sprintf('%08x-%04x-4%03x-8%03x-%012x',1,1,1,1,1).'/messages';
    $hit($missingTranscript,404,['Authorization: Bearer '.$adminPair['access_token'],$transcriptReasonHeader],null,true,'127.0.0.15');
    $root->prepare('UPDATE scope011_commerce.support_message SET created_at=UTC_TIMESTAMP(6)-INTERVAL 2 DAY,retention_until=UTC_TIMESTAMP(6)-INTERVAL 1 SECOND WHERE id=?')
        ->execute([$transcriptMessage]);
    $transcriptRedactedCount=$retentionForHold->redactExpired(10);
    $redactedTranscript=$hit($transcriptPath,200,['Authorization: Bearer '.$adminPair['access_token'],$transcriptReasonHeader],null,true,'127.0.0.16');
    $transcriptAudit->execute([$transcriptMessage]);
    $check($transcriptRedactedCount===1&&$redactedTranscript['count']===1&&$redactedTranscript['messages'][0]['redacted']===true&&
        !isset($redactedTranscript['messages'][0]['message'])&&(int)$transcriptAudit->fetchColumn()===2,
        'retention-redacted transcript reveals no plaintext and records each subsequent message access');
    $missingRelease=$hit($holdPath,409,['Content-Type: application/json','Authorization: Bearer '.$adminPair['access_token'],'Idempotency-Key: support-legal-hold-release-0002'],json_encode($releaseCommand,JSON_THROW_ON_ERROR));
    $check($missingRelease['code']==='hold_missing','cannot release an absent legal hold');
    $hit($holdPath,401,['Content-Type: application/json','Idempotency-Key: support-legal-hold-no-auth'],json_encode($holdCommand,JSON_THROW_ON_ERROR));
    $renewed=$post('admin/refresh',['refresh_token'=>$adminPair['refresh_token']]);
    $read($renewed['access_token'],404);
    $check($store->resolve($renewed['access_token'],Realm::Admin)?->id===$admin,'admin ES256 origin and separate refresh audience');
    sql($db,'UPDATE platform_admin SET auth_epoch=auth_epoch+1 WHERE id=?',[$admin]);
    $post('admin/refresh',['refresh_token'=>$renewed['refresh_token']],401);
    $check(!$store->resolve($renewed['access_token'],Realm::Admin),'admin credential epoch revokes access and refresh');
})();
