<?php
declare(strict_types=1);
use Kuyumcu\Identity\{AuthorizationGate,Principal,Realm,SessionStore,Credentials,Totp,DeviceProof,LoginService,IdentityServices};
use Kuyumcu\Infrastructure\{Connections,Grants};

(function(PDO $db, PDO $root, Connections $con, IdentityServices $svc, LoginService $login, string $key, string $sk, string $token, string $t, string $other, string $b, string $b2, string $id, string $role, string $device, string $password): void {
    $gate=new AuthorizationGate($db);
    $w=random_bytes(16);$w2=random_bytes(16);$w3=random_bytes(16);
    $perm=random_bytes(16);$branchPerm=random_bytes(16);
    $allow=fn(string $tenant,string $branch,string $warehouse,string $permission='stock.read')=>$gate->allowsWarehouse($token,$tenant,$branch,$warehouse,$permission);
    $check=fn(bool $ok,string $label)=>identityCheck($ok,'K10 '.$label);
    $fk=function(array $args,string $label)use($db,$check):void {
        try {sql($db,"INSERT INTO staff_warehouse(tenant_id,staff_id,branch_id,warehouse_id,status) VALUES (?,?,?,?,'active')",$args);}
        catch(PDOException $e){$check((int)($e->errorInfo[1]??0)===1452,$label);return;}
        $check(false,$label);
    };
    foreach([[$t,$w,$b,'A'],[$t,$w2,$b,'B'],[$t,$w3,$b2,'C'],[$other,$w,$b,'A']] as $row)
        sql($db,"INSERT INTO warehouse(tenant_id,id,branch_id,code,status) VALUES (?,?,?,?,'active')",$row);
    sql($db,"INSERT INTO permission(id,code,resource,action) VALUES (?,'stock.read','stock','read')",[$perm]);
    sql($db,"INSERT INTO permission(id,code,resource,action) VALUES (?,'k10.branch.read','branch','read')",[$branchPerm]);
    sql($db,"INSERT INTO role_permission(tenant_id,role_id,permission_id,scope_kind) VALUES (?,?,?,'warehouse'),(?,?,?,'branch')",[$t,$role,$perm,$t,$role,$branchPerm]);
    $check(!$allow($t,$b,$w),'missing warehouse grant denied');
    sql($db,'INSERT INTO staff_warehouse(tenant_id,staff_id,branch_id,warehouse_id) VALUES (?,?,?,?)',[$t,$id,$b,$w]);
    $check(!$allow($t,$b,$w),'warehouse grant disabled by default');
    sql($db,"UPDATE staff_warehouse SET status='active' WHERE tenant_id=? AND staff_id=? AND branch_id=? AND warehouse_id=?",[$t,$id,$b,$w]);
    $check($allow($t,$b,$w),'verified staff can access allocated warehouse');

    // Real persisted ERP objects, including deliberately overlapping tenant IDs.
    $category=random_bytes(16);$canonical=random_bytes(16);$variant=random_bytes(16);
    $product=random_bytes(16);$bucket=random_bytes(16);$blockedBucket=random_bytes(16);$branchBucket=random_bytes(16);
    sql($root,"INSERT INTO scope011_catalog.category(id,code,name,version,state) VALUES (?,'k10-fixture','K10 fixture',1,'active')",[$category]);
    sql($root,"INSERT INTO scope011_catalog.canonical_product(id,category_id,sku,brand,state,version) VALUES (?,?,'k10-fixture','Fixture','active',1)",[$canonical,$category]);
    sql($root,"INSERT INTO scope011_catalog.canonical_variant(id,product_id,variant_key,version) VALUES (?,?,'fixture',1)",[$variant,$canonical]);
    foreach([$t,$other] as $tenant)sql($root,"INSERT INTO scope011_erp.product(tenant_id,id,variant_id,local_sku,owner_kind,eligibility,version) VALUES (?,?,?,'k10-fixture','owned','eligible',1)",[$tenant,$product,$variant]);
    foreach([[$t,$bucket,$product,$w,5],[$t,$blockedBucket,$product,$w2,7],[$t,$branchBucket,$product,$w3,8],[$other,$bucket,$product,$w,99]] as $row)
        sql($root,'INSERT INTO scope011_erp.stock_bucket(tenant_id,id,product_id,warehouse_id,physical_qty,reserved_qty,offline_qty,external_qty,other_qty,version) VALUES (?,?,?,?,?,0,0,0,0,1)',$row);
    $readerPass=bin2hex(random_bytes(24));
    (new Grants($root,'scope011'))->provisionWarehouseReader('scope011_warehouse_reader',$readerPass,'%');
    putenv('KUYUMCU_WAREHOUSE_READER_USER=scope011_warehouse_reader');
    putenv('KUYUMCU_WAREHOUSE_READER_PASSWORD='.$readerPass);
    $reader=$svc->warehouseStock();$readerDb=$con->warehouseReader();
    $found=$reader->find($token,$t,$b,$w,$bucket);
    $check($found!==null&&$found['id']===$bucket&&(string)$found['physical_qty']==='5.00000000','real stock object scoped to correct tenant warehouse');
    require __DIR__.'/http.php';
    $check($reader->find($token,$other,$b,$w,$bucket)===null,'overlapping object ID in foreign tenant denied');
    $check($reader->find($token,$t,$b,$w2,$blockedBucket)===null,'unassigned warehouse object denied');
    $check($reader->find($token,$t,$b,$w,$blockedBucket)===null,'bucket ID paired with wrong warehouse denied');
    $check($reader->find($token,$t,$b2,$w3,$branchBucket)===null,'foreign branch stock object denied');
    $check($reader->find(SessionStore::token(),$t,$b,$w,$bucket)===null,'forged token cannot read stock');
    foreach([
        'SELECT password_hash FROM staff',
        'SELECT * FROM customer',
        'SELECT * FROM scope011_erp.private_party',
        'SELECT * FROM scope011_ops.support_expert',
        'UPDATE scope011_erp.stock_bucket SET physical_qty=0',
        'UPDATE staff_warehouse SET status=0',
        'INSERT INTO staff_warehouse(tenant_id,staff_id,branch_id,warehouse_id) VALUES (RANDOM_BYTES(16),RANDOM_BYTES(16),RANDOM_BYTES(16),RANDOM_BYTES(16))'
    ] as $forbidden) {
        try {$readerDb->query($forbidden);$check(false,'reader forbidden privilege '.$forbidden);}
        catch(PDOException $e){$check(in_array((int)($e->errorInfo[1]??0),[1044,1142,1143],true),'reader least privilege '.$forbidden);}
    }
    // Another verified employee of the same branch and role must not inherit warehouse access.
    $peer=random_bytes(16);$peerFactor=random_bytes(16);$peerSecret=random_bytes(20);$peerPassword=bin2hex(random_bytes(24));
    sql($db,"INSERT INTO staff(tenant_id,id,login_normalized,password_hash,status,auth_epoch) VALUES (?,?,'k10-peer@example.test',?,'active',1)",[$t,$peer,Credentials::hash($peerPassword)]);
    sql($db,"INSERT INTO staff_branch(tenant_id,staff_id,branch_id,status) VALUES (?,?,?,'active')",[$t,$peer,$b]);
    sql($db,"INSERT INTO staff_role(tenant_id,staff_id,role_id,branch_id,valid_until) VALUES (?,?,?,?,UTC_TIMESTAMP(6)+INTERVAL 1 DAY)",[$t,$peer,$role,$b]);
    sql($db,"INSERT INTO mfa_factor(tenant_id,id,staff_id,type,protected_secret_or_pubkey,state) VALUES (?,?,?,'totp',?,'active')",[$t,$peerFactor,$peer,(new Totp($key))->protect($peerSecret)]);
    $challenge=$login->begin(Realm::Staff,'k10-peer@example.test',$peerPassword,$t,$device);
    $check(is_string($challenge),'peer password challenge');
    $signature=base64_encode(sodium_crypto_sign_detached(DeviceProof::loginMessage($challenge,$t,$peer,$device),$sk));
    $peerCode=Totp::code($peerSecret,intdiv((int)$db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn(),30));
    $peerToken=$login->complete($challenge,Realm::Staff,$peerFactor,$peerCode,$signature);
    $check(is_string($peerToken)&&$gate->allowsStaff($peerToken,$t,$b,'fixture.read'),'peer verified in same role and branch');
    $check(!$gate->allowsWarehouse($peerToken,$t,$b,$w,'stock.read')&&$reader->find($peerToken,$t,$b,$w,$bucket)===null,'peer cannot inherit another employee warehouse grant');
    (new SessionStore($db))->revoke($peerToken,Realm::Staff);

    $check(!$allow($t,$b,$w2),'same branch unallocated warehouse denied');
    $check(!$allow($t,$b2,$w3),'other branch denied');
    $check(!$allow($other,$b,$w),'same warehouse and staff IDs in foreign tenant denied');
    $check(!$allow($t,$b,$w3),'wrong branch paired with warehouse denied');
    $check(!$allow($t,$b,$w,'k10.branch.read'),'branch scope cannot authorize warehouse operation');
    $check(!$gate->allowsStaff($token,$t,$b,'stock.read'),'warehouse scope cannot authorize branch-wide operation');
    $check(!$allow($t,$b,$w,'k10.stock.write'),'ungranted write denied');
    $check(!$gate->allowsWarehouse(new Principal(Realm::Staff,$id,$t,'1'),$t,$b,$w,'stock.read'),'forged principal denied');
    $check(!$gate->allowsWarehouse(SessionStore::token(),$t,$b,$w,'stock.read'),'random token denied');
    $check(!$gate->allowsWarehouse($token,$t,$b,'bad','stock.read'),'malformed scope denied');
    $fk([$t,$id,$b,$w3],'warehouse branch FK denies mismatched branch');
    $fk([$other,$id,$b,$w],'staff branch FK denies foreign unassigned staff');
    $fk([$t,random_bytes(16),$b,$w],'staff branch FK denies unknown staff');
    $fk([$t,$id,$b,random_bytes(16)],'warehouse FK denies unknown warehouse');
    foreach([
        ["UPDATE staff_warehouse SET status=? WHERE tenant_id=? AND staff_id=? AND branch_id=? AND warehouse_id=?",[$t,$id,$b,$w],'warehouse membership'],
        ["UPDATE warehouse SET status=? WHERE tenant_id=? AND id=?",[$t,$w],'warehouse'],
        ["UPDATE branch SET status=? WHERE tenant_id=? AND id=?",[$t,$b],'branch'],
        ["UPDATE staff_branch SET status=? WHERE tenant_id=? AND staff_id=? AND branch_id=?",[$t,$id,$b],'staff branch'],
        ["UPDATE device SET status=? WHERE tenant_id=? AND id=?",[$t,$device],'device'],
        ["UPDATE staff SET status=? WHERE tenant_id=? AND id=?",[$t,$id],'staff'],
        ["UPDATE tenant SET status=? WHERE id=?",[$t],'tenant']
    ] as [$query,$params,$label]){
        sql($db,$query,['disabled',...$params]);
        $check(!$allow($t,$b,$w),$label.' disabled denies live token');
        $check($reader->find($token,$t,$b,$w,$bucket)===null,$label.' disabled denies stock object');
        sql($db,$query,['active',...$params]);
        $check($allow($t,$b,$w),$label.' restored fixture permission');
    }
    sql($db,"UPDATE staff_role SET valid_until=UTC_TIMESTAMP(6)-INTERVAL 1 SECOND WHERE tenant_id=? AND staff_id=? AND role_id=? AND branch_id=?",[$t,$id,$role,$b]);
    $check(!$allow($t,$b,$w),'expired role denies live token');
    sql($db,"UPDATE staff_role SET valid_until=UTC_TIMESTAMP(6)+INTERVAL 1 DAY WHERE tenant_id=? AND staff_id=? AND role_id=? AND branch_id=?",[$t,$id,$role,$b]);
    sql($db,"DELETE FROM role_permission WHERE tenant_id=? AND role_id=? AND permission_id=?",[$t,$role,$perm]);
    $check(!$allow($t,$b,$w),'removed permission denies live token');
    sql($db,"INSERT INTO role_permission(tenant_id,role_id,permission_id,scope_kind) VALUES (?,?,?,'warehouse')",[$t,$role,$perm]);
    $check($allow($t,$b,$w),'permission and scope both required');
    sql($db,"DELETE FROM staff_warehouse WHERE tenant_id=? AND staff_id=? AND branch_id=? AND warehouse_id=?",[$t,$id,$b,$w]);
    $check(!$allow($t,$b,$w),'deleted membership denies live token');
    $check($reader->find($token,$t,$b,$w,$bucket)===null,'deleted membership denies stock object');
})($db,$root,$con,$svc,$login,$key,$sk,$token,$t,$other,$b,$b2,$id,$role,$device,$password);
