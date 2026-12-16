<?php
declare(strict_types=1);
use Kuyumcu\Identity\{AuthorizationGate,Principal,Realm,SessionStore};

(function(PDO $db, string $token, string $t, string $other, string $b, string $b2, string $id, string $role, string $device): void {
    $gate=new AuthorizationGate($db);
    $w=random_bytes(16);$w2=random_bytes(16);$w3=random_bytes(16);
    $perm=random_bytes(16);$branchPerm=random_bytes(16);
    $allow=fn(string $tenant,string $branch,string $warehouse,string $permission='k10.stock.read')=>$gate->allowsWarehouse($token,$tenant,$branch,$warehouse,$permission);
    $check=fn(bool $ok,string $label)=>identityCheck($ok,'K10 '.$label);
    $fk=function(array $args,string $label)use($db,$check):void {
        try {sql($db,"INSERT INTO staff_warehouse(tenant_id,staff_id,branch_id,warehouse_id,status) VALUES (?,?,?,?,'active')",$args);}
        catch(PDOException $e){$check((int)($e->errorInfo[1]??0)===1452,$label);return;}
        $check(false,$label);
    };
    foreach([[$t,$w,$b,'A'],[$t,$w2,$b,'B'],[$t,$w3,$b2,'C'],[$other,$w,$b,'A']] as $row)
        sql($db,"INSERT INTO warehouse(tenant_id,id,branch_id,code,status) VALUES (?,?,?,?,'active')",$row);
    sql($db,"INSERT INTO permission(id,code,resource,action) VALUES (?,'k10.stock.read','stock','read')",[$perm]);
    sql($db,"INSERT INTO permission(id,code,resource,action) VALUES (?,'k10.branch.read','branch','read')",[$branchPerm]);
    sql($db,"INSERT INTO role_permission(tenant_id,role_id,permission_id,scope_kind) VALUES (?,?,?,'warehouse'),(?,?,?,'branch')",[$t,$role,$perm,$t,$role,$branchPerm]);
    $check(!$allow($t,$b,$w),'missing warehouse grant denied');
    sql($db,'INSERT INTO staff_warehouse(tenant_id,staff_id,branch_id,warehouse_id) VALUES (?,?,?,?)',[$t,$id,$b,$w]);
    $check(!$allow($t,$b,$w),'warehouse grant disabled by default');
    sql($db,"UPDATE staff_warehouse SET status='active' WHERE tenant_id=? AND staff_id=? AND branch_id=? AND warehouse_id=?",[$t,$id,$b,$w]);
    $check($allow($t,$b,$w),'verified staff can access allocated warehouse');
    $check(!$allow($t,$b,$w2),'same branch unallocated warehouse denied');
    $check(!$allow($t,$b2,$w3),'other branch denied');
    $check(!$allow($other,$b,$w),'same warehouse and staff IDs in foreign tenant denied');
    $check(!$allow($t,$b,$w3),'wrong branch paired with warehouse denied');
    $check(!$allow($t,$b,$w,'k10.branch.read'),'branch scope cannot authorize warehouse operation');
    $check(!$gate->allowsStaff($token,$t,$b,'k10.stock.read'),'warehouse scope cannot authorize branch-wide operation');
    $check(!$allow($t,$b,$w,'k10.stock.write'),'ungranted write denied');
    $check(!$gate->allowsWarehouse(new Principal(Realm::Staff,$id,$t,'1'),$t,$b,$w,'k10.stock.read'),'forged principal denied');
    $check(!$gate->allowsWarehouse(SessionStore::token(),$t,$b,$w,'k10.stock.read'),'random token denied');
    $check(!$gate->allowsWarehouse($token,$t,$b,'bad','k10.stock.read'),'malformed scope denied');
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
})($db,$token,$t,$other,$b,$b2,$id,$role,$device);
