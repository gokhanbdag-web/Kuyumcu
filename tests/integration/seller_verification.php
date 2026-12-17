<?php
declare(strict_types=1);
use Kuyumcu\Identity\{SellerVerification,Realm,Totp,DeviceProof,SessionStore};
use Kuyumcu\Infrastructure\Grants;

// Executed by security.php with real WebAuthn admin session and new real MFA/device staff session.
(function()use($db,$root,$con,$svc,$login,$key,$sk,$token,$at,$t,$other,$b,$b2,$id,$role,$device,$password,$gate,$ct,$totp,$store):void{
    $check=fn(bool $ok,string $label)=>identityCheck($ok,'K11 '.$label);
    $newFactor=random_bytes(16);$secret=random_bytes(20);
    sql($db,'INSERT INTO mfa_factor(tenant_id,id,staff_id,type,protected_secret_or_pubkey,state) VALUES (?,?,?,?,?,?)',[$t,$newFactor,$id,'totp',$totp->protect($secret),'active']);
    $ch=$login->begin(Realm::Staff,'same@example.test',$password,$t,$device);
    $check(is_string($ch),'fresh staff challenge');
    $sig=base64_encode(sodium_crypto_sign_detached(DeviceProof::loginMessage($ch,$t,$id,$device),$sk));
    $staff=$login->complete($ch,Realm::Staff,$newFactor,Totp::code($secret,intdiv((int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn(),30)),$sig);
    $check(is_string($staff),'real MFA and device session');
    $creds=bin2hex(random_bytes(24));$evidenceKey=random_bytes(32);
    (new Grants($root,'scope011'))->provisionSellerVerification('scope011_seller',$creds,'%');
    putenv('KUYUMCU_SELLER_VERIFICATION_USER=scope011_seller');
    putenv('KUYUMCU_SELLER_VERIFICATION_PASSWORD='.$creds);
    $service=$svc->sellerVerification($evidenceKey);$limited=$con->sellerVerification();
    $grantStaff=function(string $code)use($db,$t,$role):string{
        $p=random_bytes(16);sql($db,'INSERT INTO permission(id,code,resource,action) VALUES (?,?,?,?)',[$p,$code,'seller','scope']);
        sql($db,'INSERT INTO role_permission(tenant_id,role_id,permission_id,scope_kind) VALUES (?,?,?,?)',[$t,$role,$p,'branch']);return $p;
    };
    $grantAdmin=function(string $code)use($db,$role):string{
        $p=random_bytes(16);sql($db,'INSERT INTO permission(id,code,resource,action) VALUES (?,?,?,?)',[$p,$code,'seller','scope']);
        sql($db,'INSERT INTO admin_role_permission(role_id,permission_id) VALUES (?,?)',[$role,$p]);return $p;
    };
    $future=gmdate('Y-m-d H:i:s',time()+86400*30);$past=gmdate('Y-m-d H:i:s',time()-60);
    $document=fn(string $name,string $date)=>['bytes'=>"%PDF-1.7\nK11 synthetic ".$name."\n%%EOF",'valid_until'=>$date];
    $gold=['business_registration'=>$document('business',$future),'tax_registration'=>$document('tax',$future),'trade_authorization'=>$document('authorization',$future)];
    $silver=array_slice($gold,0,2,true);
    $check(!$service->publicationEligible($t,$b),'unverified branch excluded');
    $check($service->submit($staff,$t,$b,$gold)===null,'no application permission');
    $apply=$grantStaff('seller.apply');$read=$grantStaff('seller.read');
    sql($db,"UPDATE branch SET activity='gold_retail' WHERE tenant_id=? AND id=?",[$t,$b]);
    $check($service->submit($staff,$t,$b,$gold)===null,'no approved legal policy fails closed');
    foreach(['gold_retail'=>1,'silver_only'=>0,'manufacturing_wholesale'=>0] as $activity=>$required)
        sql($root,"INSERT INTO scope011_identity.seller_verification_policy(activity,version,authorization_required,approval_ref,status) VALUES (?,1,?,?,'active')",[$activity,$required,random_bytes(16)]);
    $check($service->submit($token,$t,$b,$gold)===null,'revoked staff token denied');
    $check($service->submit($at,$t,$b,$gold)===null&&$service->submit($ct,$t,$b,$gold)===null,'admin and customer cannot impersonate applicant');
    $check($service->submit(str_repeat('0',64),$t,$b,$gold)===null,'forged token denied');
    $check($service->submit($staff,$other,$b,$gold)===null,'identical branch id foreign tenant denied');
    $check($service->submit($staff,$t,$b2,$gold)===null,'other branch denied');
    $check($service->submit($staff,$t,$b,$silver)===null,'gold activity requires authorization evidence');
    foreach([
        ['business_registration'=>$document('expired',$past),...array_slice($gold,1,null,true)],
        ['business_registration'=>['bytes'=>'<script>bad</script>','valid_until'=>$future],...array_slice($gold,1,null,true)],
        ['business_registration'=>['bytes'=>'%PDF-'.str_repeat('x',1048576),'valid_until'=>$future],...array_slice($gold,1,null,true)],
        ['business_registration'=>['bytes'=>$gold['business_registration']['bytes'],'valid_until'=>$future,'filename'=>'../../file.pdf'],...array_slice($gold,1,null,true)],
        ['business_registration'=>['bytes'=>$gold['business_registration']['bytes'],'valid_until'=>'2026-99-99 00:00:00'],...array_slice($gold,1,null,true)]
    ] as $bad)$check($service->submit($staff,$t,$b,$bad)===null,'invalid evidence rejected atomically');
    $before=(int)$limited->query('SELECT COUNT(*) FROM seller_application')->fetchColumn();
    $app=$service->submit($staff,$t,$b,$gold);
    $check(is_string($app)&&strlen($app)===16,'application atomically submitted');
    $check((int)$limited->query('SELECT COUNT(*) FROM seller_application')->fetchColumn()===$before+1,'single persisted application');
    $check($service->submit($staff,$t,$b,$gold)===null,'duplicate outstanding application denied');
    $check(!$service->publicationEligible($t,$b),'pending application cannot publish');
    $inspect=$service->inspect($staff,$t,$b,$app);
    $check($inspect!==null&&$inspect['status']==='pending'&&count($inspect['documents'])===3,'branch-scoped metadata and pending state');
    $doc=$inspect['documents'][0]['id'];
    $check(!array_key_exists('ciphertext',$inspect['documents'][0]),'staff status does not disclose protected evidence');
    $check($service->inspect($staff,$other,$b,$app)===null&&$service->inspect($staff,$t,$b2,$app)===null,'application status scope');
    $check(!$service->decide($staff,$t,$b,$app,true)&&!$service->decide($at,$t,$b,$app,true),'staff and unentitled admin cannot approve');
    $review=$grantAdmin('seller.review');
    $check(!$service->decide($at,$t,$b,$app,true),'review alone cannot access document evidence');
    $evidence=$grantAdmin('seller.evidence.read');$revoke=$grantAdmin('seller.revoke');
    $check($service->readEvidence($staff,$t,$b,$app,$doc)===null,'staff cannot read protected evidence bytes');
    $check($service->readEvidence($at,$other,$b,$app,$doc)===null&&$service->readEvidence($at,$t,$b2,$app,$doc)===null,'admin object tenant and branch binding');
    $check($service->readEvidence($at,$t,$b,$app,$doc)===$gold['business_registration']['bytes'],'authorized exact evidence read');
    $q=$root->prepare('SELECT e.object_id,e.ciphertext FROM scope011_identity.seller_protected_evidence e JOIN scope011_identity.verification_document d ON d.tenant_id=e.tenant_id AND d.protected_object_id=e.object_id WHERE d.tenant_id=? AND d.id=?');$q->execute([$t,$doc]);$raw=$q->fetch(PDO::FETCH_ASSOC);
    $check($raw!==false&&!str_contains($raw['ciphertext'],$gold['business_registration']['bytes']),'evidence encrypted at rest');
    $wrong=$svc->sellerVerification(random_bytes(32));
    $check($wrong->readEvidence($at,$t,$b,$app,$doc)===null&&!$wrong->decide($at,$t,$b,$app,true),'wrong key fails closed');
    $tampered=$raw['ciphertext'];$tampered[30]=chr(ord($tampered[30])^1);
    sql($root,'UPDATE scope011_identity.seller_protected_evidence SET ciphertext=? WHERE tenant_id=? AND object_id=?',[$tampered,$t,$raw['object_id']]);
    $check(!$service->decide($at,$t,$b,$app,true),'cipher tamper blocks approval');
    sql($root,'UPDATE scope011_identity.seller_protected_evidence SET ciphertext=? WHERE tenant_id=? AND object_id=?',[$raw['ciphertext'],$t,$raw['object_id']]);
    $check($service->decide($at,$t,$b,$app,true),'separate admin approves all current evidence');
    $check(!$service->decide($at,$t,$b,$app,true),'decision replay denied');
    $check($service->publicationEligible($t,$b)&&!$service->publicationEligible($other,$b)&&!$service->publicationEligible($t,$b2),'exact verified branch eligible, others denied');
    $check(!$wrong->publicationEligible($t,$b),'wrong evidence key cannot permit publication');
    sql($db,"UPDATE branch SET activity='silver_only' WHERE tenant_id=? AND id=?",[$t,$b]);
    $check(!$service->publicationEligible($t,$b),'changed activity invalidates earlier approval');
    sql($db,"UPDATE branch SET activity='gold_retail' WHERE tenant_id=? AND id=?",[$t,$b]);
    sql($db,'UPDATE tenant SET policy_version=2 WHERE id=?',[$t]);
    $check(!$service->publicationEligible($t,$b),'policy version change invalidates earlier approval');
    sql($db,'UPDATE tenant SET policy_version=1 WHERE id=?',[$t]);
    sql($root,"UPDATE scope011_identity.seller_verification_policy SET status='retired' WHERE activity='gold_retail' AND version=1",[]);
    $check(!$service->publicationEligible($t,$b),'retired legal policy fails closed');
    sql($root,"UPDATE scope011_identity.seller_verification_policy SET status='active' WHERE activity='gold_retail' AND version=1",[]);
    sql($db,"UPDATE branch SET status='disabled' WHERE tenant_id=? AND id=?",[$t,$b]);
    $check(!$service->publicationEligible($t,$b)&&$service->inspect($staff,$t,$b,$app)===null,'disabled branch denies live admission and staff data');
    sql($db,"UPDATE branch SET status='active' WHERE tenant_id=? AND id=?",[$t,$b]);
    sql($root,'UPDATE scope011_identity.verification_document SET valid_until=? WHERE tenant_id=? AND id=?',[$past,$t,$doc]);
    $check(!$service->publicationEligible($t,$b),'expired required document disables publication immediately');
    sql($root,'UPDATE scope011_identity.verification_document SET valid_until=? WHERE tenant_id=? AND id=?',[$future,$t,$doc]);
    $check($service->publicationEligible($t,$b),'valid unchanged evidence restored in fixture');
    // Renewal rejection preserves older live approval, approval supersedes it atomically.
    $renew=$service->submit($staff,$t,$b,$gold);
    $check(is_string($renew)&&$service->publicationEligible($t,$b),'pending renewal preserves valid prior approval');
    $check($service->decide($at,$t,$b,$renew,false)&&$service->publicationEligible($t,$b),'rejected renewal does not replace valid approval');
    $next=$service->submit($staff,$t,$b,$gold);
    $check(is_string($next)&&$service->decide($at,$t,$b,$next,true),'renewal approves new application');
    $check($service->inspect($staff,$t,$b,$app)['status']==='superseded'&&$service->publicationEligible($t,$b),'superseded historical record preserved');
    sql($db,'DELETE FROM admin_role_permission WHERE role_id=? AND permission_id=?',[$role,$revoke]);
    $check(!$service->revoke($at,$t,$b,$next),'revoked admin permission effective');
    sql($db,'INSERT INTO admin_role_permission(role_id,permission_id) VALUES (?,?)',[$role,$revoke]);
    $check(!$service->revoke($at,$t,$b,$app)&&$service->revoke($at,$t,$b,$next)&&!$service->publicationEligible($t,$b),'active revocation immediately denies publication');
    $check($service->inspect($staff,$t,$b,$next)['status']==='revoked'&&!$service->revoke($at,$t,$b,$next),'revoked historical record and replay denial');
    // Explicitly authorized policy fixture for each non-gold activity, not a legal assertion.
    foreach(['silver_only','manufacturing_wholesale'] as $activity){
        sql($db,'UPDATE branch SET activity=? WHERE tenant_id=? AND id=?',[$activity,$t,$b]);
        $exempt=$service->submit($staff,$t,$b,$silver);
        $check(is_string($exempt)&&$service->decide($at,$t,$b,$exempt,true)&&$service->publicationEligible($t,$b),'configured activity '.$activity.' uses its own requirements');
        $check($service->revoke($at,$t,$b,$exempt),'activity '.$activity.' revocation');
    }
    sql($db,"UPDATE branch SET activity='gold_retail' WHERE tenant_id=? AND id=?",[$t,$b]);
    // Independent processes contend for the same branch pending slot and verified session.
    $barrier=sys_get_temp_dir().'/k11-submit-'.bin2hex(random_bytes(8));mkdir($barrier,0700);$workers=[];
    try {
        for($i=0;$i<2;$i++){
            $env=array_merge(getenv(),['K11_BARRIER'=>$barrier,'K11_INDEX'=>(string)$i,'K11_TOKEN'=>$staff,'K11_TENANT'=>bin2hex($t),'K11_BRANCH'=>bin2hex($b),'K11_KEY'=>bin2hex($evidenceKey),'K11_DOCUMENTS'=>base64_encode(json_encode($gold,JSON_THROW_ON_ERROR))]);
            $proc=proc_open([PHP_BINARY,__DIR__.'/seller_race_worker.php'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,null,$env);
            if(!is_resource($proc))throw new RuntimeException('seller race worker');
            fclose($pipes[0]);$workers[]=[$proc,$pipes];
        }
        $deadline=microtime(true)+10;
        while(!is_file($barrier.'/ready0')||!is_file($barrier.'/ready1')){
            if(microtime(true)>$deadline)throw new RuntimeException('seller race barrier timeout');usleep(10000);
        }
        touch($barrier.'/go');$results=[];
        foreach($workers as [$proc,$pipes]){
            $out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
            $check(proc_close($proc)===0&&$err==='','seller submission race worker completed');$results[]=trim($out);
        }
        $workers=[];$wins=array_values(array_filter($results,fn($x)=>preg_match('/\A[0-9a-f]{32}\z/D',$x)));
        $check(count($wins)===1&&count(array_filter($results,fn($x)=>$x==='DENIED'))===1,'concurrent application exactly one winner');
        $check($service->decide($at,$t,$b,hex2bin($wins[0]),false),'pending race winner can be rejected');
    }finally{
        foreach($workers as [$proc,$pipes])if(is_resource($proc)){proc_terminate($proc);foreach($pipes as $pipe)if(is_resource($pipe))fclose($pipe);proc_close($proc);}
        foreach(glob($barrier.'/*')?:[] as $file)unlink($file);rmdir($barrier);
    }
    sql($db,'DELETE FROM role_permission WHERE tenant_id=? AND role_id=? AND permission_id=?',[$t,$role,$apply]);
    $check($service->submit($staff,$t,$b,$gold)===null,'withdrawn staff application permission effective');
    sql($db,'INSERT INTO role_permission(tenant_id,role_id,permission_id,scope_kind) VALUES (?,?,?,?)',[$t,$role,$apply,'branch']);
    $store->revoke($staff,Realm::Staff);
    $check($service->inspect($staff,$t,$b,$next)===null&&$service->submit($staff,$t,$b,$gold)===null,'revoked applicant session denied');
    foreach([
        [$db,'SELECT * FROM seller_protected_evidence'],[$db,'UPDATE seller_verification_policy SET status=\'active\''],
        [$limited,'SELECT password_hash FROM staff'],[$limited,'SELECT protected_secret_or_pubkey FROM admin_mfa'],
        [$limited,'UPDATE seller_verification_policy SET authorization_required=0'],[$limited,'UPDATE seller_protected_evidence SET ciphertext=0x00'],
        [$limited,'DELETE FROM seller_verification_audit'],[$limited,'UPDATE admin_role_permission SET permission_id=RANDOM_BYTES(16)'],
        [$limited,'SELECT * FROM scope011_erp.private_party'],[$limited,'SELECT * FROM scope011_commerce.seller_public']
    ] as [$c,$bad]){
        try{$c->query($bad);throw new RuntimeException('seller SQL boundary bypass');}
        catch(PDOException $e){$check(in_array((int)$e->errorInfo[1],[1044,1142,1143],true),'least privilege denies '.$bad);}
    }
    $audit=$limited->query("SELECT action,COUNT(*) AS n FROM seller_verification_audit GROUP BY action")->fetchAll(PDO::FETCH_KEY_PAIR);
    $check((int)($audit['approved']??0)===4&&(int)($audit['revoked']??0)===3&&(int)($audit['superseded']??0)===1&&(int)($audit['evidence_read']??0)===1,'immutable metadata-only audit for exact successful transitions');
    $check((int)$limited->query("SELECT COUNT(*) FROM seller_verification_audit WHERE actor_realm='staff' AND action<>'submitted'")->fetchColumn()===0,'staff cannot write reviewer audit events through service');
    sql($db,"UPDATE branch SET activity='retail' WHERE tenant_id=? AND id=?",[$t,$b]);
})();
