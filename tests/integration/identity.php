<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
require dirname(__DIR__,2).'/src/Infrastructure/Grants.php';
require dirname(__DIR__,2).'/src/Infrastructure/Migrator.php';
use Kuyumcu\Infrastructure\{Connections,Domain,Grants,Migrator};
use Kuyumcu\Identity\{Realm,Credentials,IdentityServices,Principal,PasswordFactor,StaffPolicy,AdminPolicy};
function identityCheck(bool $ok,string $label):void {
    if (!$ok) { throw new RuntimeException($label); }
    echo "PASS $label\n";
}
$prefix=defined('K09_SECURITY_FIXTURE')?'scope011':'scope008';
$root=new PDO(getenv('KUYUMCU_MIGRATION_DSN'),getenv('KUYUMCU_MIGRATION_USER'),getenv('KUYUMCU_MIGRATION_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
(new Migrator($root,$prefix))->migrate(dirname(__DIR__,2).'/database/migrations');
$pass=bin2hex(random_bytes(24));
(new Grants($root,$prefix))->provision(Domain::Identity,$prefix.'_identity',$pass,'%');
putenv('KUYUMCU_DB_HOST=127.0.0.1');
putenv('KUYUMCU_IDENTITY_USER='.$prefix.'_identity');
putenv('KUYUMCU_IDENTITY_PASSWORD='.$pass);
$con=new Connections($prefix);
$db=$con->open(Domain::Identity);
function sql(PDO $db,string $sql,array $args):void {$db->prepare($sql)->execute($args);}
$t=random_bytes(16);$other=random_bytes(16);$b=random_bytes(16);$b2=random_bytes(16);$id=random_bytes(16);$role=random_bytes(16);$perm=random_bytes(16);
$password='fixture-'.bin2hex(random_bytes(16));
$hash=Credentials::hash($password);
$customerPassword='customer-'.bin2hex(random_bytes(16));
$adminPassword='admin-'.bin2hex(random_bytes(16));
foreach([$t,$other] as $tenant){
    sql($db,'INSERT INTO tenant(id,legal_name,status,policy_version) VALUES (?, ?, ?, 1)',[$tenant,'Fixture','active']);
    sql($db,'INSERT INTO branch(tenant_id,id,name,activity,status) VALUES (?,?,?,?,?)',[$tenant,$b,'Main','retail','active']);
    sql($db,'INSERT INTO staff(tenant_id,id,login_normalized,password_hash,status,auth_epoch) VALUES (?,?,?,?,?,1)',[$tenant,$id,'same@example.test',$hash,'active']);
}
sql($db,'INSERT INTO branch(tenant_id,id,name,activity,status) VALUES (?,?,?,?,?)',[$t,$b2,'Other','retail','active']);
sql($db,'INSERT INTO customer(id,login_normalized,password_hash,status) VALUES (?,?,?,?)',[$id,'same@example.test',Credentials::hash($customerPassword),'active']);
sql($db,'INSERT INTO platform_admin(id,login_normalized,password_hash,status,auth_epoch) VALUES (?,?,?,?,1)',[$id,'same@example.test',Credentials::hash($adminPassword),'active']);
sql($db,'INSERT INTO staff_branch(tenant_id,staff_id,branch_id,status) VALUES (?,?,?,?)',[$t,$id,$b,'active']);
sql($db,'INSERT INTO role(tenant_id,id,code,version) VALUES (?,?,?,1)',[$t,$role,'cashier']);
sql($db,'INSERT INTO permission(id,code,resource,action) VALUES (?,?,?,?)',[$perm,'fixture.read','fixture','read']);
sql($db,'INSERT INTO role_permission(tenant_id,role_id,permission_id,scope_kind) VALUES (?,?,?,?)',[$t,$role,$perm,'branch']);
sql($db,'INSERT INTO staff_role(tenant_id,staff_id,role_id,branch_id,valid_until) VALUES (?,?,?,?,UTC_TIMESTAMP(6)+INTERVAL 1 DAY)',[$t,$id,$role,$b]);
sql($db,'INSERT INTO admin_role(id,code,permission_version) VALUES (?,?,1)',[$role,'fixture-admin']);
sql($db,'INSERT INTO admin_role_member(admin_id,role_id) VALUES (?,?)',[$id,$role]);
sql($db,'INSERT INTO admin_role_permission(role_id,permission_id) VALUES (?,?)',[$role,$perm]);
$svc=new IdentityServices($con,Credentials::hash(bin2hex(random_bytes(24))));
$cred=$svc->credentials();$staff=$cred->verify(Realm::Staff,' SAME@example.test ',$password,$t);
identityCheck($staff!==null && $staff->tenant===$t,'staff password factor scope');
$customer=$cred->verify(Realm::Customer,'same@example.test',$customerPassword);
$admin=$cred->verify(Realm::Admin,'same@example.test',$adminPassword);
identityCheck($customer!==null && $customer->realm===Realm::Customer,'customer separate credential');
identityCheck($admin!==null && $admin->realm===Realm::Admin,'admin separate credential');
identityCheck($cred->verify(Realm::Admin,'same@example.test',$password)===null,'staff password denied in admin realm');
identityCheck($cred->verify(Realm::Customer,'same@example.test',$adminPassword)===null,'admin password denied in customer realm');
identityCheck($cred->verify(Realm::Staff,'same@example.test',$password)===null,'missing tenant denied');
identityCheck($cred->verify(Realm::Customer,'same@example.test',$customerPassword,$t)===null,'unexpected tenant denied');
identityCheck($cred->verify(Realm::Staff,'missing',$password,$t)===null,'unknown account denied');
identityCheck($cred->verify(Realm::Staff,"same' OR 1=1",$password,$t)===null,'malformed login denied');
$gate=$svc->authorization();
identityCheck($staff instanceof PasswordFactor && $admin instanceof PasswordFactor && $customer instanceof PasswordFactor,'password factor distinct type');
identityCheck(!$gate->allowsStaff($staff,$t,$b,'fixture.read')&&!$gate->allowsAdmin($admin,'fixture.read'),'password factor cannot authorize');
$policy=new StaffPolicy($db);$ap=new AdminPolicy($db);
try {$policy->hasEntitlement($staff,$t,$b,'fixture.read');throw new RuntimeException('factor accepted');} catch (TypeError) {echo "PASS staff entitlement rejects password factor\n";}
try {$ap->hasEntitlement($admin,'fixture.read');throw new RuntimeException('factor accepted');} catch (TypeError) {echo "PASS admin entitlement rejects password factor\n";}
$staff=new Principal($staff->realm,$staff->id,$staff->tenant,$staff->epoch);
$admin=new Principal($admin->realm,$admin->id,$admin->tenant,$admin->epoch);
$customer=new Principal($customer->realm,$customer->id,$customer->tenant,$customer->epoch);
identityCheck(!$gate->allowsStaff($staff,$t,$b,'fixture.read')&&!$gate->allowsAdmin($admin,'fixture.read'),'untrusted account reference cannot authorize');
identityCheck(!$gate->allowsStaff(null,$t,$b,'fixture.read')&&!$gate->allowsAdmin(['realm'=>'admin'],'fixture.read'),'missing and forged session denied');
identityCheck($policy->hasEntitlement($staff,$t,$b,'fixture.read'),'branch permission granted');
identityCheck(!$policy->hasEntitlement($staff,$other,$b,'fixture.read'),'cross tenant denied');
identityCheck(!$policy->hasEntitlement($staff,$t,$b2,'fixture.read'),'cross branch denied');
identityCheck(!$policy->hasEntitlement($staff,$t,$b,'fixture.write'),'unknown permission denied');
identityCheck(!$policy->hasEntitlement($customer,$t,$b,'fixture.read')&&!$policy->hasEntitlement($admin,$t,$b,'fixture.read'),'non staff principals denied');
identityCheck($ap->hasEntitlement($admin,'fixture.read')&&!$ap->hasEntitlement($staff,'fixture.read')&&!$ap->hasEntitlement($customer,'fixture.read'),'admin permissions isolated');
sql($db,"UPDATE staff_role SET valid_until=UTC_TIMESTAMP(6)-INTERVAL 1 SECOND WHERE tenant_id=? AND staff_id=?",[$t,$id]);
identityCheck(!$policy->hasEntitlement($staff,$t,$b,'fixture.read'),'expired role denied');
sql($db,"UPDATE staff_role SET valid_until=UTC_TIMESTAMP(6)+INTERVAL 1 DAY WHERE tenant_id=? AND staff_id=?",[$t,$id]);
sql($db,"UPDATE staff_branch SET status='disabled' WHERE tenant_id=? AND staff_id=?",[$t,$id]);
identityCheck(!$policy->hasEntitlement($staff,$t,$b,'fixture.read'),'disabled membership denied');
sql($db,"UPDATE staff_branch SET status='active' WHERE tenant_id=? AND staff_id=?",[$t,$id]);
sql($db,'UPDATE staff SET auth_epoch=2 WHERE tenant_id=? AND id=?',[$t,$id]);
identityCheck(!$policy->hasEntitlement($staff,$t,$b,'fixture.read'),'stale staff epoch denied');
sql($db,'UPDATE platform_admin SET auth_epoch=2 WHERE id=?',[$id]);
identityCheck(!$ap->hasEntitlement($admin,'fixture.read'),'stale admin epoch denied');
sql($db,"UPDATE tenant SET status='disabled' WHERE id=?",[$t]);
identityCheck($cred->verify(Realm::Staff,'same@example.test',$password,$t)===null,'disabled tenant credential denied');
identityCheck($cred->verify(Realm::Staff,'same@example.test',$password,$other)!==null,'independent tenant unaffected');
sql($db,"UPDATE customer SET status='disabled' WHERE id=?",[$id]);
identityCheck($cred->verify(Realm::Customer,'same@example.test',$customerPassword)===null,'disabled customer denied');
identityCheck((int)$db->query('SELECT COUNT(*) FROM staff_session')->fetchColumn()===0 && (int)$db->query('SELECT COUNT(*) FROM admin_session')->fetchColumn()===0 && (int)$db->query('SELECT COUNT(*) FROM customer_session')->fetchColumn()===0,'password verifier issues no sessions');
