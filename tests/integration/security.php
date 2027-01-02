<?php
declare(strict_types=1);
define('K09_SECURITY_FIXTURE',true);
require __DIR__.'/identity.php';
use Kuyumcu\Identity\{Totp,DeviceProof,SessionStore,SupportService,Realm};
use Kuyumcu\Infrastructure\{Domain,Grants};

identityCheck((int)$root->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA IN ('scope011_identity','scope011_catalog','scope011_erp','scope011_commerce','scope011_ops') AND ENGINE='InnoDB'")->fetchColumn()===207,'207 InnoDB tables including K14 catalog identity, private media and product request records');
identityCheck((int)$root->query("SELECT COUNT(*) FROM scope011_migration.history WHERE state='applied'")->fetchColumn()===16,'sixteen immutable migrations applied');
(new \Kuyumcu\Infrastructure\Migrator($root,'scope011'))->migrate(dirname(__DIR__,2).'/database/migrations');
identityCheck((int)$root->query('SELECT COUNT(*) FROM scope011_migration.history')->fetchColumn()===16,'K14 security migration replay');
identityCheck((int)$root->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='scope011_catalog' AND TABLE_NAME='hub_catalog_identity_map' AND ENGINE='InnoDB'")->fetchColumn()===1,'K14 central-to-local catalog identity map is present');
identityCheck((int)$root->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='scope011_erp' AND TABLE_NAME='tenant_media_asset' AND ENGINE='InnoDB'")->fetchColumn()===1,'K14 tenant-owned private media table is present');
identityCheck((int)$root->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='scope011_erp' AND TABLE_NAME='product_request' AND ENGINE='InnoDB'")->fetchColumn()===1,'K14 atomic product idempotency receipt table is present');
$stage=sys_get_temp_dir().'/k09-stage-'.bin2hex(random_bytes(8));
mkdir($stage,0700);
try {
    $migrationDir=dirname(__DIR__,2).'/database/migrations';
    copy($migrationDir.'/0001_initial.sql',$stage.'/0001_initial.sql');
    $stageMigrator=new \Kuyumcu\Infrastructure\Migrator($root,'stage011');
    $stageMigrator->migrate($stage);
    $countStage=fn()=>(int)$root->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA IN ('stage011_identity','stage011_catalog','stage011_erp','stage011_commerce','stage011_ops') AND ENGINE='InnoDB'")->fetchColumn();
    identityCheck($countStage()===176,'K09 baseline 176 tables');
    copy($migrationDir.'/0002_identity_security.sql',$stage.'/0002_identity_security.sql');
    $stageMigrator->migrate($stage);
    identityCheck($countStage()===182,'K09 second migration preserves 176 and adds six tables');
    copy($migrationDir.'/0003_support_audit.sql',$stage.'/0003_support_audit.sql');
    $stageMigrator->migrate($stage);
    identityCheck($countStage()===183,'K09 third migration preserves 182 and adds audit table');
    copy($migrationDir.'/0004_support_webauthn.sql',$stage.'/0004_support_webauthn.sql');
    $stageMigrator->migrate($stage);
    identityCheck($countStage()===183,'K09 fourth migration preserves all 183 tables');
    identityCheck((int)$root->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='stage011_ops' AND TABLE_NAME='support_expert' AND COLUMN_NAME IN ('webauthn_credential','webauthn_counter')")->fetchColumn()===2,'support credential columns present');
    copy($migrationDir.'/0005_factor_enrollment.sql',$stage.'/0005_factor_enrollment.sql');
    $stageMigrator->migrate($stage);
    identityCheck($countStage()===184,'K09 fifth migration preserves 183 tables and adds grant');
    $stageMigrator->migrate($stage);
    identityCheck((int)$root->query("SELECT COUNT(*) FROM stage011_migration.history WHERE state='applied'")->fetchColumn()===5,'all five staged migrations replay');
    copy($migrationDir.'/0006_support_control.sql',$stage.'/0006_support_control.sql');
    $stageMigrator->migrate($stage);
    identityCheck($countStage()===185,'K09 sixth migration preserves 184 tables and adds emergency control');
    identityCheck($root->query('SELECT enabled FROM stage011_ops.support_control WHERE id=1')->fetchColumn()===false,'support disabled by default');
    $stageMigrator->migrate($stage);
    identityCheck((int)$root->query("SELECT COUNT(*) FROM stage011_migration.history WHERE state='applied'")->fetchColumn()===6,'all six staged migrations replay');
    copy($migrationDir.'/0007_webauthn_enrollment.sql',$stage.'/0007_webauthn_enrollment.sql');
    $stageMigrator->migrate($stage);
    identityCheck($countStage()===187,'K09 seventh migration adds two registration grants');
    $stageMigrator->migrate($stage);
    identityCheck((int)$root->query("SELECT COUNT(*) FROM stage011_migration.history WHERE state='applied'")->fetchColumn()===7,'all seven staged migrations replay');
    copy($migrationDir.'/0008_warehouse_scope.sql',$stage.'/0008_warehouse_scope.sql');
    $stageMigrator->migrate($stage);
    identityCheck($countStage()===188,'K10 eighth migration preserves 187 tables and adds warehouse membership');
    $stageMigrator->migrate($stage);
    identityCheck((int)$root->query("SELECT COUNT(*) FROM stage011_migration.history WHERE state='applied'")->fetchColumn()===8,'all eight staged migrations replay');
    copy($migrationDir.'/0009_seller_verification.sql',$stage.'/0009_seller_verification.sql');
    $stageMigrator->migrate($stage);
    identityCheck($countStage()===192,'K11 ninth migration preserves 188 tables and adds four verification tables');
    $stageMigrator->migrate($stage);
    identityCheck((int)$root->query("SELECT COUNT(*) FROM stage011_migration.history WHERE state='applied'")->fetchColumn()===9,'all nine staged migrations replay');
    copy($migrationDir.'/0010_http.sql',$stage.'/0010_http.sql');
    $stageMigrator->migrate($stage);
    $stageMigrator->migrate($stage);
    identityCheck($countStage()===196,'K12 staged upgrade and replay');
    identityCheck((int)$root->query("SELECT COUNT(*) FROM stage011_migration.history WHERE state='applied'")->fetchColumn()===10,'ten immutable migrations applied');
    copy($migrationDir.'/0011_session_rotation.sql',$stage.'/0011_session_rotation.sql');
    $stageMigrator->migrate($stage);
    $stageMigrator->migrate($stage);
    identityCheck($countStage()===196 && (int)$root->query("SELECT COUNT(*) FROM stage011_migration.history WHERE state='applied'")->fetchColumn()===11,'K12 session upgrade and replay preserve 196 tables');
    copy($migrationDir.'/0012_hub_catalog.sql',$stage.'/0012_hub_catalog.sql');
    $stageMigrator->migrate($stage);
    $stageMigrator->migrate($stage);
    identityCheck($countStage()===201 && (int)$root->query("SELECT COUNT(*) FROM stage011_migration.history WHERE state='applied'")->fetchColumn()===12,'K13 additive upgrade and replay preserve K12 tables');
    copy($migrationDir.'/0013_buyer_support.sql',$stage.'/0013_buyer_support.sql');
    $stageMigrator->migrate($stage);
    $stageMigrator->migrate($stage);
    identityCheck($countStage()===202 && (int)$root->query("SELECT COUNT(*) FROM stage011_migration.history WHERE state='applied'")->fetchColumn()===13,'K06 buyer support migration adds typed encrypted message envelope and replays');
    copy($migrationDir.'/0014_support_legal_hold.sql',$stage.'/0014_support_legal_hold.sql');
    $stageMigrator->migrate($stage);
    $stageMigrator->migrate($stage);
    identityCheck($countStage()===204 && (int)$root->query("SELECT COUNT(*) FROM stage011_migration.history WHERE state='applied'")->fetchColumn()===14,'K06 legal hold migration adds active hold and immutable event history and replays');
    identityCheck((int)$root->query("SELECT COUNT(DISTINCT CONSTRAINT_NAME) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA='stage011_ops' AND TABLE_NAME='support_legal_hold' AND REFERENCED_TABLE_NAME IS NOT NULL")->fetchColumn()===2,'legal hold ticket and admin ownership foreign keys');
    identityCheck((int)$root->query("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA='stage011_ops' AND TABLE_NAME='support_legal_hold_event' AND CONSTRAINT_TYPE='CHECK'")->fetchColumn()===1,'legal hold event action constrained to placed/released');
    copy($migrationDir.'/0015_support_wrapped_data_key.sql',$stage.'/0015_support_wrapped_data_key.sql');
    $stageMigrator->migrate($stage);
    $stageMigrator->migrate($stage);
    identityCheck($countStage()===204 && (int)$root->query("SELECT COUNT(*) FROM stage011_migration.history WHERE state='applied'")->fetchColumn()===15,'K06 wrapped data-key migration replays without table-count drift');
    identityCheck((int)$root->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='stage011_commerce' AND TABLE_NAME='support_message' AND COLUMN_NAME='wrapped_key' AND IS_NULLABLE='YES' AND DATA_TYPE='mediumblob'")->fetchColumn()===1,'support messages can persist an opaque KMS-wrapped data key');
    identityCheck((int)$root->query("SELECT COUNT(DISTINCT CONSTRAINT_NAME) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA='stage011_commerce' AND TABLE_NAME='support_message' AND REFERENCED_TABLE_NAME IS NOT NULL")->fetchColumn()===6,'buyer support sender and ticket ownership foreign keys');
    identityCheck((int)$root->query("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA='stage011_commerce' AND TABLE_NAME='support_message' AND CONSTRAINT_TYPE='CHECK'")->fetchColumn()===5,'buyer support sender, ciphertext, retention and wrapped-key checks');
} finally {foreach(glob($stage.'/*')?:[] as $file)unlink($file);rmdir($stage);}
sql($db,"UPDATE tenant SET status='active' WHERE id=?",[$t]);
sql($db,"UPDATE customer SET status='active' WHERE id=?",[$id]);
$key=random_bytes(32);$secret=random_bytes(20);$totp=new Totp($key);
identityCheck(Totp::code('12345678901234567890',1)==='287082','RFC 6238 SHA1 vector six digits');
$protected=$totp->protect($secret);
identityCheck($protected!==$secret && strlen($protected)===60,'factor secret authenticated encryption');
identityCheck((new Totp(random_bytes(32)))->counter($protected,'123456',time(),-1)===null,'wrong encryption key denied');
$device=random_bytes(16);$factor=random_bytes(16);$kp=sodium_crypto_sign_keypair();$pk=sodium_crypto_sign_publickey($kp);$sk=sodium_crypto_sign_secretkey($kp);
sql($db,'INSERT INTO device(tenant_id,id,branch_id,public_key,fingerprint_hash,status,epoch) VALUES (?,?,?,?,?,?,1)',[$t,$device,$b,base64_encode($pk),hash('sha256',$pk,true),'active']);
sql($db,'INSERT INTO mfa_factor(tenant_id,id,staff_id,type,protected_secret_or_pubkey,state) VALUES (?,?,?,?,?,?)',[$t,$factor,$id,'totp',$protected,'active']);
$login=$svc->login($key);$store=new SessionStore($db);
$challenge=$login->begin(Realm::Staff,'same@example.test',$password,$t,$device);
identityCheck(is_string($challenge),'valid password issues challenge only');
identityCheck(!$gate->allowsStaff($challenge,$t,$b,'fixture.read'),'challenge cannot authorize');
identityCheck($login->begin(Realm::Staff,'same@example.test',$password,$other,$device)===null,'foreign tenant device denied');
$signature=base64_encode(sodium_crypto_sign_detached(DeviceProof::loginMessage($challenge,$t,$id,$device),$sk));
$now=(int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();$code=Totp::code($secret,intdiv($now,30));
identityCheck($login->complete($challenge,Realm::Admin,$factor,$code,$signature)===null,'challenge realm isolation');
identityCheck($login->complete($challenge,Realm::Staff,$factor,$code,base64_encode(random_bytes(64)))===null,'invalid device proof denied');
$token=$login->complete($challenge,Realm::Staff,$factor,$code,$signature);
identityCheck(is_string($token)&&$gate->allowsStaff($token,$t,$b,'fixture.read'),'MFA and device proof unlock scoped permission');
identityCheck(!$gate->allowsStaff($token,$other,$b,'fixture.read')&&!$gate->allowsStaff($token,$t,$b2,'fixture.read')&&!$gate->allowsAdmin($token,'fixture.read'),'verified token realm tenant branch isolation');
require __DIR__.'/warehouse_scope.php';
identityCheck($login->complete($challenge,Realm::Staff,$factor,$code,$signature)===null,'consumed challenge rejected');
$c2=$login->begin(Realm::Staff,'same@example.test',$password,$t,$device);
$s2=base64_encode(sodium_crypto_sign_detached(DeviceProof::loginMessage($c2,$t,$id,$device),$sk));
identityCheck($login->complete($c2,Realm::Staff,$factor,$code,$s2)===null,'TOTP counter replay across challenges denied');
$opsPass=bin2hex(random_bytes(24));(new Grants($root,'scope011'))->provision(Domain::Ops,'scope011_ops',$opsPass,'%');
putenv('KUYUMCU_OPS_USER=scope011_ops');putenv('KUYUMCU_OPS_PASSWORD='.$opsPass);
$ops=$con->open(Domain::Ops);
$supportPass=bin2hex(random_bytes(24));
(new Grants($root,'scope011'))->provisionSupport('scope011_support',$supportPass,'%');
putenv('KUYUMCU_SUPPORT_USER=scope011_support');putenv('KUYUMCU_SUPPORT_PASSWORD='.$supportPass);
$limited=$con->support();$supportRp='support.example.test';$supportOrigin='https://'.$supportRp;
$consentPass=bin2hex(random_bytes(24));
(new Grants($root,'scope011'))->provisionSecurityReader('support_consent','scope011_consent',$consentPass,'%');
putenv('KUYUMCU_SUPPORT_CONSENT_USER=scope011_consent');putenv('KUYUMCU_SUPPORT_CONSENT_PASSWORD='.$consentPass);
$consent=$con->supportConsent();
$support=new SupportService($limited,$consent,new \Kuyumcu\Identity\WebAuthnAssertion($supportRp,$supportOrigin));
$expert=random_bytes(16);$ek=sodium_crypto_sign_keypair();$ep=sodium_crypto_sign_publickey($ek);$es=sodium_crypto_sign_secretkey($ek);
$supportKey=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_EC,'curve_name'=>'prime256v1']);
$supportPem=openssl_pkey_get_details($supportKey)['key'];$supportId=random_bytes(32);
require_once dirname(__DIR__,2).'/src/Identity/SupportAuthority.php';
$authorityPass=bin2hex(random_bytes(24));
(new Grants($root,'scope011'))->provisionSupportAuthority('scope011_support_authority',$authorityPass,'%');
putenv('KUYUMCU_SUPPORT_AUTHORITY_USER=scope011_support_authority');putenv('KUYUMCU_SUPPORT_AUTHORITY_PASSWORD='.$authorityPass);
$authorityDb=$con->supportAuthority();
$authority=new \Kuyumcu\Identity\SupportAuthority($authorityDb);
sql($root,'INSERT INTO scope011_ops.support_expert(id,public_key,epoch,status,webauthn_credential) VALUES (?,?,1,?,?)',[$expert,$ep,'active',json_encode(['id'=>base64_encode($supportId),'pem'=>$supportPem],JSON_THROW_ON_ERROR)]);
identityCheck($support->request($token,$t,$device,$expert,'view_only')===null,'emergency control defaults to disabled');
$authority->setEnabled(true);
$makeSupport=function(array $row,string $origin,int $counter) use($supportKey,$supportRp,$supportId):array {
    $client=json_encode(['type'=>'webauthn.get','challenge'=>\Kuyumcu\Identity\WebAuthnAssertion::b64(hash('sha256',SupportService::proof($row),true)),'origin'=>$origin,'crossOrigin'=>false],JSON_THROW_ON_ERROR);
    $auth=hash('sha256',$supportRp,true).chr(5).pack('N',$counter);
    if(!openssl_sign($auth.hash('sha256',$client,true),$sig,$supportKey,OPENSSL_ALGO_SHA256))throw new RuntimeException('support assertion sign');
    return ['id'=>$supportId,'clientData'=>$client,'authData'=>$auth,'signature'=>$sig];
};
identityCheck($support->request($token,$t,$device,$expert,'shell')===null,'support shell forbidden');
$r=$support->request($token,$t,$device,$expert,'view_only');identityCheck(is_array($r),'local user starts support request');
$q=$limited->prepare('SELECT * FROM support_request WHERE id=?');$q->execute([$r['id']]);$row=$q->fetch(PDO::FETCH_ASSOC);
$proof=base64_encode(sodium_crypto_sign_detached(SupportService::proof($row),$es));
$supportProof=$makeSupport($row,$supportOrigin,1);
identityCheck($support->connect($r['id'],$proof,$supportProof)===null,'no support before local consent');
identityCheck(!$support->approve($token,$r['id'],random_bytes(32)),'wrong consent nonce rejected');
identityCheck($support->approve($token,$r['id'],$r['nonce']),'explicit consent accepted');
identityCheck(!$support->approve($token,$r['id'],$r['nonce']),'consent replay rejected');
identityCheck($support->connect($r['id'],base64_encode(random_bytes(64)),$supportProof)===null,'foreign support proof denied');
identityCheck($support->connect($r['id'],$proof)===null,'support Ed25519 fallback denied');
identityCheck($support->connect($r['id'],$proof,$makeSupport($row,'https://admin.example.test',1))===null,'support foreign origin denied');
$badSupport=$supportProof;$badSupport['signature']=random_bytes(64);
identityCheck($support->connect($r['id'],$proof,$badSupport)===null,'support invalid WebAuthn signature denied');
$st=$support->connect($r['id'],$proof,$supportProof);
identityCheck(is_string($st)&&$support->allows($st,$token,$t,$device,'view_only'),'consented expert scoped session');
identityCheck(!$support->allows($st,$token,$t,$device,'redacted_diagnostics')&&!$support->allows($st,$token,$other,$device,'view_only'),'support scope tenant isolation');
identityCheck(!$gate->allowsAdmin($st,'fixture.read'),'support cannot become admin');
identityCheck($support->connect($r['id'],$proof,$supportProof)===null,'support proof replay denied');
identityCheck($support->revoke($token,$r['id'])&&!$support->allows($st,$token,$t,$device,'view_only'),'local stop immediately denies subsequent access');
$aq=$limited->prepare('SELECT action FROM support_request_audit WHERE request_id=? ORDER BY time,id');
$aq->execute([$r['id']]);
identityCheck($aq->fetchAll(PDO::FETCH_COLUMN)===['requested','approved','connected','revoked'],'support audit exact lifecycle without replay duplicates');
try {sql($limited,'INSERT INTO support_request_audit(id,request_id,action,time,digest) VALUES (?,?,?,UTC_TIMESTAMP(6),?)',[random_bytes(16),random_bytes(16),'requested',random_bytes(32)]);throw new RuntimeException('orphan audit accepted');}
catch(PDOException $e){identityCheck((int)$e->errorInfo[1]===1452,'orphan audit foreign key denied');}
foreach ([
    'UPDATE support_request_audit SET digest=UNHEX(REPEAT(\'00\',32))',
    'DELETE FROM support_request_audit',
    'INSERT INTO support_expert(id,public_key,epoch,status) VALUES (UNHEX(REPEAT(\'00\',16)),UNHEX(REPEAT(\'00\',32)),1,\'active\')',
    'UPDATE support_expert SET epoch=99',
    'UPDATE support_request SET scope=\'redacted_diagnostics\'',
    'DELETE FROM support_request',
    'SELECT * FROM scope011_identity.staff',
    'SELECT * FROM scope011_erp.count_session',
    'SELECT * FROM scope011_ops.sync_device_cursor'
] as $forbidden) {
    try {$limited->query($forbidden);throw new RuntimeException('support privilege unexpectedly granted');}
    catch(PDOException $e){identityCheck(in_array((int)$e->errorInfo[1],[1044,1142,1143],true),'support restricted: '.$forbidden);}
}
$r2=$support->request($token,$t,$device,$expert,'view_only');
identityCheck(is_array($r2)&&$support->approve($token,$r2['id'],$r2['nonce']),'second consent before emergency stop');
$q->execute([$r2['id']]);$row2=$q->fetch(PDO::FETCH_ASSOC);
$proof2=base64_encode(sodium_crypto_sign_detached(SupportService::proof($row2),$es));
identityCheck($support->connect($r2['id'],$proof2,$makeSupport($row2,$supportOrigin,1))===null,'support counter replay across requests denied');
$st2=$support->connect($r2['id'],$proof2,$makeSupport($row2,$supportOrigin,2));
identityCheck(is_string($st2)&&$support->allows($st2,$token,$t,$device,'view_only'),'second support session established');
$authority->setEnabled(false);
identityCheck(!$support->allows($st2,$token,$t,$device,'view_only')&&$support->request($token,$t,$device,$expert,'view_only')===null,'independent emergency stop denies active and new sessions');
$authority->setEnabled(true);
identityCheck(!$support->allows($st2,$token,$t,$device,'view_only'),'reenabling cannot resurrect invalidated session');
$r3=$support->request($token,$t,$device,$expert,'view_only');
identityCheck(is_array($r3)&&$support->approve($token,$r3['id'],$r3['nonce']),'new support request after restart');
$q->execute([$r3['id']]);$row3=$q->fetch(PDO::FETCH_ASSOC);
$proof3=base64_encode(sodium_crypto_sign_detached(SupportService::proof($row3),$es));
$st3=$support->connect($r3['id'],$proof3,$makeSupport($row3,$supportOrigin,3));
identityCheck(is_string($st3),'new support session after restart');
identityCheck($authority->revokeExpert($expert)&&!$support->allows($st3,$token,$t,$device,'view_only'),'independent expert epoch revocation');
foreach([[$limited,'UPDATE support_control SET enabled=1'],[$ops,'SELECT * FROM support_control'],[$authorityDb,'DELETE FROM support_request_audit'],[$authorityDb,'SELECT * FROM scope011_identity.staff']] as [$boundary,$forbidden]){
    try{$boundary->query($forbidden);throw new RuntimeException('emergency authority boundary unexpectedly permitted');}
    catch(PDOException $e){identityCheck(in_array((int)$e->errorInfo[1],[1044,1142,1143],true),'emergency authority boundary: '.$forbidden);}
}
sql($db,'UPDATE device SET epoch=2 WHERE tenant_id=? AND id=?',[$t,$device]);
identityCheck(!$gate->allowsStaff($token,$t,$b,'fixture.read'),'device epoch invalidates session');
$store->revoke($token,Realm::Staff);
identityCheck($store->resolve($token,Realm::Staff)===null,'session revocation');
for($i=0;$i<5;$i++) { identityCheck($login->begin(Realm::Customer,'same@example.test','wrong-password')===null,'invalid password attempt '.($i+1)); }
identityCheck($login->begin(Realm::Customer,'same@example.test',$customerPassword)===null,'account rate limit enforced');


// Independent PHP processes and database connections contend for the same TOTP counter.
$raceSecret=random_bytes(20);$raceFactor=random_bytes(16);
sql($db,'INSERT INTO customer_mfa(id,customer_id,type,protected_secret_or_pubkey,status) VALUES (?,?,?,?,?)',[$raceFactor,$id,'totp',$totp->protect($raceSecret),'active']);
sql($db,'DELETE FROM auth_attempt',[]);
$challenges=[];
for($i=0;$i<2;$i++) {
    $challenges[]=$login->begin(Realm::Customer,'same@example.test',$customerPassword);
}
identityCheck(is_string($challenges[0])&&is_string($challenges[1]),'two independent customer MFA challenges');
$raceCode=Totp::code($raceSecret,intdiv((int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn(),30));
$barrier=sys_get_temp_dir().'/k09-race-'.bin2hex(random_bytes(12));
mkdir($barrier,0700);
$workers=[];
try {
    foreach($challenges as $i=>$challenge) {
        $env=array_merge(getenv(),['K09_RACE_KEY'=>bin2hex($key),'K09_RACE_FACTOR'=>bin2hex($raceFactor),'K09_RACE_CHALLENGE'=>$challenge,'K09_RACE_CODE'=>$raceCode,'K09_RACE_BARRIER'=>$barrier,'K09_RACE_INDEX'=>(string)$i]);
        $proc=proc_open([PHP_BINARY,__DIR__.'/security_race_worker.php'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,null,$env);
        if(!is_resource($proc)) {throw new RuntimeException('race worker start failed');}
        fclose($pipes[0]);$workers[]=[$proc,$pipes];
    }
    $deadline=microtime(true)+10;
    while(!is_file($barrier.'/ready0')||!is_file($barrier.'/ready1')) {
        if(microtime(true)>$deadline) {throw new RuntimeException('race readiness timeout');}
        usleep(10000);
    }
    touch($barrier.'/go');
    $results=[];
    foreach($workers as [$proc,$pipes]) {
        $out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);
        fclose($pipes[1]);fclose($pipes[2]);
        identityCheck(proc_close($proc)===0 && $err==='','race worker completed');
        $results[]=trim($out);
    }
    $workers=[];
    $wins=array_values(array_filter($results,fn($v)=>preg_match('/\A[0-9a-f]{64}\z/D',$v)));
    identityCheck(count($wins)===1 && count(array_filter($results,fn($v)=>$v==='DENIED'))===1,'concurrent TOTP replay exactly one winner');
    $ct=$wins[0];
    identityCheck($store->resolve($ct,Realm::Customer)!==null,'customer MFA session resolves');
    identityCheck(!$gate->allowsAdmin($ct,'fixture.read')&&!$gate->allowsStaff($ct,$t,$b,'fixture.read'),'customer session cannot cross realms');
    sql($db,'UPDATE customer SET auth_epoch=auth_epoch+1 WHERE id=?',[$id]);
    identityCheck($store->resolve($ct,Realm::Customer)===null,'customer epoch invalidates verified session');
} finally {
    foreach($workers as [$proc,$pipes]) {if(is_resource($proc)){proc_terminate($proc);foreach($pipes as $pipe){if(is_resource($pipe))fclose($pipe);}proc_close($proc);}}
    foreach(glob($barrier.'/*')?:[] as $file)unlink($file);
    rmdir($barrier);
}

$ak=sodium_crypto_sign_keypair();$apub=sodium_crypto_sign_publickey($ak);$asec=sodium_crypto_sign_secretkey($ak);
$af=random_bytes(16);
sql($root,'INSERT INTO scope011_identity.admin_mfa(id,admin_id,type,protected_secret_or_pubkey,status) VALUES (?,?,?,?,?)',[$af,$id,'ed25519',base64_encode($apub),'active']);
$adminRp='admin.example.test';$adminOrigin='https://'.$adminRp;
$adminLogin=$svc->login($key,new \Kuyumcu\Identity\WebAuthnAssertion($adminRp,$adminOrigin));
$ac=$adminLogin->begin(Realm::Admin,'same@example.test',$adminPassword);
identityCheck(is_string($ac),'administrator password challenge');
identityCheck($adminLogin->complete($ac,Realm::Admin,$af,'123456')===null,'administrator TOTP fallback denied');
$asig=base64_encode(sodium_crypto_sign_detached(\Kuyumcu\Identity\LoginService::adminMessage($ac,$id),$asec));
identityCheck($adminLogin->complete($ac,Realm::Admin,$af,$asig)===null,'administrator Ed25519 fallback denied');
$adminKey=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_EC,'curve_name'=>'prime256v1']);
$adminPem=openssl_pkey_get_details($adminKey)['key'];
$adminCredential=random_bytes(32);$adminFactor=random_bytes(16);
sql($root,'INSERT INTO scope011_identity.admin_mfa(id,admin_id,type,protected_secret_or_pubkey,status,last_counter) VALUES (?,?,?,?,?,0)',[$adminFactor,$id,'webauthn',json_encode(['id'=>base64_encode($adminCredential),'pem'=>$adminPem],JSON_THROW_ON_ERROR),'active']);
$makeAdmin=function(string $challenge,string $origin,int $counter) use($adminKey,$adminRp,$adminCredential):array {
    $client=json_encode(['type'=>'webauthn.get','challenge'=>\Kuyumcu\Identity\WebAuthnAssertion::b64(hex2bin($challenge)),'origin'=>$origin,'crossOrigin'=>false],JSON_THROW_ON_ERROR);
    $auth=hash('sha256',$adminRp,true).chr(5).pack('N',$counter);
    if(!openssl_sign($auth.hash('sha256',$client,true),$sig,$adminKey,OPENSSL_ALGO_SHA256))throw new RuntimeException('admin assertion sign');
    return ['id'=>$adminCredential,'clientData'=>$client,'authData'=>$auth,'signature'=>$sig];
};
$adminProof=$makeAdmin($ac,$adminOrigin,1);
identityCheck($login->complete($ac,Realm::Admin,$adminFactor,'',null,$adminProof)===null,'administrator without trusted RP config denied');
identityCheck($adminLogin->complete($ac,Realm::Admin,$af,'',null,$adminProof)===null,'administrator legacy credential denied even with assertion');
identityCheck($adminLogin->complete($ac,Realm::Admin,$adminFactor,'',null,$makeAdmin($ac,'https://evil.example.test',1))===null,'administrator foreign origin denied');
$badAdmin=$adminProof;$badAdmin['signature']=random_bytes(64);
identityCheck($adminLogin->complete($ac,Realm::Admin,$adminFactor,'',null,$badAdmin)===null,'administrator foreign signature denied');
$at=$adminLogin->complete($ac,Realm::Admin,$adminFactor,'',null,$adminProof);
identityCheck(is_string($at)&&$gate->allowsAdmin($at,'fixture.read'),'administrator WebAuthn challenge authorizes scoped role');
identityCheck(!$gate->allowsStaff($at,$t,$b,'fixture.read'),'administrator cannot cross staff realm');
require __DIR__.'/seller_verification.php';
identityCheck($adminLogin->complete($ac,Realm::Admin,$adminFactor,'',null,$adminProof)===null,'administrator challenge replay denied');
$ac2=$adminLogin->begin(Realm::Admin,'same@example.test',$adminPassword);
identityCheck($adminLogin->complete($ac2,Realm::Admin,$adminFactor,'',null,$makeAdmin($ac2,$adminOrigin,1))===null,'administrator counter replay across challenges denied');
sql($db,'UPDATE platform_admin SET auth_epoch=auth_epoch+1 WHERE id=?',[$id]);
identityCheck(!$gate->allowsAdmin($at,'fixture.read'),'administrator epoch revocation');

$rotation=$svc->rotation($key);
$rc=$login->begin(Realm::Customer,'same@example.test',$customerPassword);
$step=intdiv((int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn(),30);
$oldSecret=random_bytes(20);$oldId=random_bytes(16);
sql($db,'INSERT INTO customer_mfa(id,customer_id,type,protected_secret_or_pubkey,status) VALUES (?,?,?,?,?)',[$oldId,$id,'totp',$totp->protect($oldSecret),'active']);
$rt=$login->complete($rc,Realm::Customer,$oldId,Totp::code($oldSecret,$step-1));
identityCheck(is_string($rt),'rotation fixture authenticated');
$newSecret=random_bytes(20);$oldCode=Totp::code($oldSecret,$step);$newCode=Totp::code($newSecret,$step);
identityCheck($rotation->rotate(str_repeat('0',64),Realm::Customer,$oldId,$oldCode,$newSecret,$newCode)===null,'rotation forged session denied');
identityCheck($rotation->rotate($rt,Realm::Customer,random_bytes(16),$oldCode,$newSecret,$newCode)===null,'rotation foreign factor denied');
identityCheck($rotation->rotate($rt,Realm::Customer,$oldId,$oldCode,$newSecret,'invalid')===null,'rotation new possession proof required');
identityCheck($rotation->rotate($rt,Realm::Customer,$oldId,$oldCode,$oldSecret,Totp::code($oldSecret,$step+1))===null,'rotation rejects identical secret even with different codes');
$replacement=$rotation->rotate($rt,Realm::Customer,$oldId,$oldCode,$newSecret,$newCode);
identityCheck(is_string($replacement)&&strlen($replacement)===16,'rotation atomic replacement');
identityCheck($store->resolve($rt,Realm::Customer)===null,'rotation invalidates old session');
$q=$db->prepare('SELECT status FROM customer_mfa WHERE id=?');$q->execute([$oldId]);
identityCheck($q->fetchColumn()==='disabled','rotation disables old factor');
$q->execute([$replacement]);identityCheck($q->fetchColumn()==='active','rotation activates new factor');
identityCheck($rotation->rotate($rt,Realm::Customer,$oldId,$oldCode,$newSecret,$newCode)===null,'rotation replay denied');


// Cryptographic WebAuthn assertion tests with real P-256 signatures.
$rp='admin.example.test';$origin='https://'.$rp;
$wa=new \Kuyumcu\Identity\WebAuthnAssertion($rp,$origin);
$wk=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_EC,'curve_name'=>'prime256v1']);
identityCheck($wk!==false,'WebAuthn P256 key generated');
$wp=openssl_pkey_get_details($wk)['key'];$wi=random_bytes(32);$wn=random_bytes(32);
$assertion=function(string $origin,string $rp,string $nonce,int $flags,int $counter,array $extra=[]) use($wk):array {
    $client=json_encode(array_merge(['type'=>'webauthn.get','challenge'=>\Kuyumcu\Identity\WebAuthnAssertion::b64($nonce),'origin'=>$origin,'crossOrigin'=>false],$extra),JSON_THROW_ON_ERROR);
    $auth=hash('sha256',$rp,true).chr($flags).pack('N',$counter);
    if(!openssl_sign($auth.hash('sha256',$client,true),$signature,$wk,OPENSSL_ALGO_SHA256))throw new RuntimeException('assertion signing failed');
    return [$client,$auth,$signature];
};
$valid=$assertion($origin,$rp,$wn,5,2);
identityCheck($wa->verify($wn,$wi,$wi,$wp,...[...$valid,1])===2,'WebAuthn real ES256 signature accepted');
foreach([
    'foreign origin'=>$assertion('https://phishing.example.test',$rp,$wn,5,2),
    'foreign RP'=>$assertion($origin,'support.example.test',$wn,5,2),
    'wrong challenge'=>$assertion($origin,$rp,random_bytes(32),5,2),
    'missing UV'=>$assertion($origin,$rp,$wn,1,2),
    'missing UP'=>$assertion($origin,$rp,$wn,4,2),
    'cross origin'=>$assertion($origin,$rp,$wn,5,2,['crossOrigin'=>true]),
    'wrong ceremony'=>$assertion($origin,$rp,$wn,5,2,['type'=>'webauthn.create']),
    'counter replay'=>$assertion($origin,$rp,$wn,5,1),
    'modified signature'=>[$valid[0],$valid[1],random_bytes(strlen($valid[2]))]
] as $reason=>$bad) {
    identityCheck($wa->verify($wn,$wi,$wi,$wp,...[...$bad,1])===null,'WebAuthn rejects '.$reason);
}
identityCheck($wa->verify($wn,random_bytes(32),$wi,$wp,...[...$valid,1])===null,'WebAuthn rejects foreign credential');


// Two independent connections contend for one verified session and old factor.
$raceOld=random_bytes(20);$raceOldId=random_bytes(16);
sql($db,'INSERT INTO customer_mfa(id,customer_id,type,protected_secret_or_pubkey,status) VALUES (?,?,?,?,?)',[$raceOldId,$id,'totp',$totp->protect($raceOld),'active']);
sql($db,'DELETE FROM auth_attempt',[]);
$raceChallenge=$login->begin(Realm::Customer,'same@example.test',$customerPassword);
$step=intdiv((int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn(),30);
$rotationToken=$login->complete($raceChallenge,Realm::Customer,$raceOldId,Totp::code($raceOld,$step-1));
identityCheck(is_string($rotationToken),'rotation race verified session');
$oldCode=Totp::code($raceOld,$step);
$barrier=sys_get_temp_dir().'/k09-rotation-'.bin2hex(random_bytes(12));mkdir($barrier,0700);
$workers=[];
try {
    for($i=0;$i<2;$i++) {
        do {$newSecret=random_bytes(20);$newCode=Totp::code($newSecret,$step);} while($newCode===$oldCode);
        $env=array_merge(getenv(),['K09_RACE_KEY'=>bin2hex($key),'K09_RACE_FACTOR'=>bin2hex($raceOldId),'K09_RACE_CODE'=>$oldCode,'K09_RACE_BARRIER'=>$barrier,'K09_RACE_INDEX'=>(string)$i,'K09_ROTATION_TOKEN'=>$rotationToken,'K09_ROTATION_SECRET'=>bin2hex($newSecret),'K09_ROTATION_CODE'=>$newCode]);
        $proc=proc_open([PHP_BINARY,__DIR__.'/security_race_worker.php'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,null,$env);
        if(!is_resource($proc))throw new RuntimeException('rotation worker start');
        fclose($pipes[0]);$workers[]=[$proc,$pipes];
    }
    $deadline=microtime(true)+10;
    while(!is_file($barrier.'/ready0')||!is_file($barrier.'/ready1')) {
        if(microtime(true)>$deadline)throw new RuntimeException('rotation barrier timeout');
        usleep(10000);
    }
    touch($barrier.'/go');$results=[];
    foreach($workers as [$proc,$pipes]){
        $out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
        identityCheck(proc_close($proc)===0&&$err==='','rotation worker completed');
        $results[]=trim($out);
    }
    $workers=[];
    identityCheck(count(array_filter($results,fn($v)=>preg_match('/\A[0-9a-f]{32}\z/D',$v)))===1 && count(array_filter($results,fn($v)=>$v==='DENIED'))===1,'concurrent rotation exactly one winner');
    identityCheck($store->resolve($rotationToken,Realm::Customer)===null,'rotation race revokes session');
} finally {
    foreach($workers as [$proc,$pipes]){if(is_resource($proc)){proc_terminate($proc);foreach($pipes as $pipe){if(is_resource($pipe))fclose($pipe);}proc_close($proc);}}
    foreach(glob($barrier.'/*')?:[] as $file)unlink($file);
    rmdir($barrier);
}


// Enrollment authority is deliberately outside the ordinary identity account.
require_once dirname(__DIR__,2).'/src/Identity/EnrollmentGrantIssuer.php';
$issuerPass=bin2hex(random_bytes(24));
(new Grants($root,'scope011'))->provisionSecurityReader('enrollment','scope011_enrollment',$issuerPass,'%');
putenv('KUYUMCU_ENROLLMENT_USER=scope011_enrollment');putenv('KUYUMCU_ENROLLMENT_PASSWORD='.$issuerPass);
$issuerDb=$con->enrollmentIssuer();
$issuer=new \Kuyumcu\Identity\EnrollmentGrantIssuer($issuerDb);
$enroll=$svc->enrollment($key);
$eid=random_bytes(16);$epass=bin2hex(random_bytes(24));$email='enroll@example.test';
sql($db,'INSERT INTO customer(id,login_normalized,password_hash,status) VALUES (?,?,?,?)',[$eid,$email,\Kuyumcu\Identity\Credentials::hash($epass),'active']);
$grant=$issuer->issue(Realm::Customer,$eid);
identityCheck(is_string($grant),'trusted enrollment grant issued');
identityCheck($issuer->issue(Realm::Admin,$eid)===null,'TOTP admin enrollment denied');
$ec=$login->begin(Realm::Customer,$email,$epass);
$esecret=random_bytes(20);$ecode=Totp::code($esecret,intdiv((int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn(),30));
identityCheck(is_string($ec),'enrollment password challenge');
identityCheck($enroll->complete(SessionStore::token(),$ec,Realm::Customer,$esecret,$ecode)===null,'forged grant denied');
identityCheck($enroll->complete($grant,$ec,Realm::Customer,$esecret,'invalid')===null,'enrollment possession required');
$ef=$enroll->complete($grant,$ec,Realm::Customer,$esecret,$ecode);
identityCheck(is_string($ef)&&strlen($ef)===16,'first enrollment with trusted grant');
identityCheck($enroll->complete($grant,$ec,Realm::Customer,$esecret,$ecode)===null,'enrollment grant and challenge replay denied');
identityCheck($issuer->issue(Realm::Customer,$eid)===null,'existing factor blocks first enrollment');
$eq=$db->prepare('SELECT last_counter,protected_secret_or_pubkey FROM customer_mfa WHERE id=? AND customer_id=?');$eq->execute([$ef,$eid]);$er=$eq->fetch(PDO::FETCH_ASSOC);
identityCheck($er!==false&&$er['protected_secret_or_pubkey']!==$esecret&&(int)$er['last_counter']>=0,'enrollment encrypted factor and consumed counter');
$ec2=$login->begin(Realm::Customer,$email,$epass);
identityCheck($login->complete($ec2,Realm::Customer,$ef,$ecode)===null,'enrollment code replay denied');
foreach ([
    [$db,'INSERT INTO factor_enrollment_grant(token_hash,realm,account_id,account_epoch,expires_at) VALUES (RANDOM_BYTES(32),\'customer\',RANDOM_BYTES(16),1,UNIX_TIMESTAMP()+300)'],
    [$db,'DELETE FROM factor_enrollment_grant'],
    [$db,'UPDATE factor_enrollment_grant SET account_epoch=99'],
    [$issuerDb,'SELECT password_hash FROM customer'],
    [$issuerDb,'SELECT protected_secret_or_pubkey FROM customer_mfa'],
    [$issuerDb,'UPDATE customer SET auth_epoch=99'],
    [$consent,'SELECT password_hash FROM staff'],
    [$consent,'UPDATE verified_session SET revoked_at=0'],
    [$ops,'SELECT * FROM support_expert'],
    [$ops,'DELETE FROM support_request_audit'],
    [$ops,'UPDATE support_request SET scope=\'redacted_diagnostics\''],
    [$limited,'UPDATE support_expert SET webauthn_credential=NULL']
] as [$conn,$forbidden]){
    try{$conn->query($forbidden);throw new RuntimeException('security boundary unexpectedly permitted');}
    catch(PDOException $e){identityCheck(in_array((int)$e->errorInfo[1],[1044,1142,1143],true),'independent security boundary: '.$forbidden);}
}

require __DIR__.'/webauthn_registration.php';
