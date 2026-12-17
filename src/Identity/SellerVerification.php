<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;

use PDO;
use Throwable;

// Private server component. Callers may not supply trusted actor ids, legal approvals or raw SQL.
// Application and document identifiers are opaque binary(16) values, never bearer credentials.
final class SellerVerification
{
    private const TYPES = ['business_registration','tax_registration','trade_authorization'];
    public function __construct(private readonly PDO $db, #[\SensitiveParameter] private readonly string $key)
    {
        if (strlen($key)!==32) throw new \InvalidArgumentException('Seller evidence key required');
    }

    private function row(string $sql,array $args): ?array
    {
        $q=$this->db->prepare($sql);$q->execute($args);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    private function run(string $sql,array $args): void {$this->db->prepare($sql)->execute($args);}
    private function tx(callable $operation): mixed
    {
        // Current locking reads, including live authorization and policy rows.
        $this->db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $this->db->beginTransaction();
        try {$out=$operation();$this->db->commit();return $out;}
        catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
    private function ids(string ...$ids): bool
    {
        foreach($ids as $id) if(strlen($id)!==16)return false;
        return true;
    }
    private function staff(mixed $token,string $tenant,string $branch,string $permission): ?string
    {
        if(!is_string($token)||!($hash=SessionStore::digest($token)))return null;
        $r=$this->row("SELECT s.id FROM verified_session v
          JOIN staff s ON s.tenant_id=v.tenant_id AND s.id=v.account_id AND s.auth_epoch=v.account_epoch AND s.status='active'
          JOIN tenant t ON t.id=s.tenant_id AND t.status='active'
          JOIN device d ON d.tenant_id=s.tenant_id AND d.id=v.device_id AND d.epoch=v.device_epoch AND d.status='active'
            AND d.branch_id=v.bound_branch AND UNHEX(SHA2(d.public_key,256))=v.device_key_hash
          JOIN branch b ON b.tenant_id=d.tenant_id AND b.id=d.branch_id AND b.status='active'
          JOIN staff_branch sb ON sb.tenant_id=s.tenant_id AND sb.staff_id=s.id AND sb.branch_id=b.id AND sb.status='active'
          JOIN staff_role sr ON sr.tenant_id=s.tenant_id AND sr.staff_id=s.id AND sr.branch_id=b.id AND sr.valid_until>UTC_TIMESTAMP(6)
          JOIN role_permission rp ON rp.tenant_id=sr.tenant_id AND rp.role_id=sr.role_id AND rp.scope_kind='branch'
          JOIN permission p ON p.id=rp.permission_id
          WHERE v.token_hash=? AND v.realm='staff' AND v.revoked_at IS NULL AND v.expires_at>UNIX_TIMESTAMP()
          AND s.tenant_id=? AND b.id=? AND p.code=? LIMIT 1 FOR UPDATE",[$hash,$tenant,$branch,$permission]);
        return $r['id']??null;
    }
    private function admin(mixed $token,string $permission): ?string
    {
        if(!is_string($token)||!($hash=SessionStore::digest($token)))return null;
        $r=$this->row("SELECT a.id FROM verified_session v
          JOIN platform_admin a ON a.id=v.account_id AND a.auth_epoch=v.account_epoch AND a.status='active'
          JOIN admin_role_member m ON m.admin_id=a.id
          JOIN admin_role_permission rp ON rp.role_id=m.role_id
          JOIN permission p ON p.id=rp.permission_id
          WHERE v.token_hash=? AND v.realm='admin' AND v.tenant_id IS NULL AND v.revoked_at IS NULL
          AND v.expires_at>UNIX_TIMESTAMP() AND p.code=? LIMIT 1 FOR UPDATE",[$hash,$permission]);
        return $r['id']??null;
    }
    private function policy(string $tenant,string $branch): ?array
    {
        return $this->row("SELECT b.activity,t.policy_version,p.authorization_required,p.approval_ref
          FROM tenant t JOIN branch b ON b.tenant_id=t.id AND b.status='active'
          JOIN seller_verification_policy p ON p.activity=b.activity AND p.version=t.policy_version AND p.status='active'
          WHERE t.id=? AND t.status='active' AND b.id=? FOR UPDATE",[$tenant,$branch]);
    }
    private function required(array $policy): array
    {
        return (int)$policy['authorization_required']===1?self::TYPES:array_slice(self::TYPES,0,2);
    }
    private function state(string $tenant,string $branch): ?array
    {
        return $this->row('SELECT active_application,pending_application FROM seller_branch_state WHERE tenant_id=? AND branch_id=? FOR UPDATE',[$tenant,$branch]);
    }
    private function application(string $tenant,string $branch,string $id): ?array
    {
        return $this->row('SELECT id,status,activity_snapshot,policy_snapshot,policy_ref,submitted_at,reviewed_at FROM seller_application WHERE tenant_id=? AND branch_id=? AND id=? FOR UPDATE',[$tenant,$branch,$id]);
    }
    private function matches(array $app,array $policy): bool
    {
        return $app['activity_snapshot']===$policy['activity']&&(string)$app['policy_snapshot']===(string)$policy['policy_version']&&$app['policy_ref']===$policy['approval_ref'];
    }
    private function aad(string $tenant,string $app,string $object,string $type,string $until): string
    {
        return "kuyumcu/k11/evidence/v1\0".$tenant.$app.$object."\0".$type."\0".$until;
    }
    private function validDate(string $value): bool
    {
        $d=\DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$value,new \DateTimeZone('UTC'));
        return $d!==false && $d->format('Y-m-d H:i:s')===$value && $d->getTimestamp()>time() && $d->getTimestamp()<time()+10*366*86400;
    }
    private function evidence(string $tenant,string $app,array $doc): ?string
    {
        $until=substr($doc['valid_until'],0,19);
        $blob=$doc['ciphertext'];
        if(!is_string($blob)||strlen($blob)<41)return null;
        $plain=sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($blob,24),$this->aad($tenant,$app,$doc['protected_object_id'],$doc['type'],$until),substr($blob,0,24),$this->key);
        return $plain===false?null:$plain;
    }
    private function documents(string $tenant,string $app): array
    {
        $q=$this->db->prepare("SELECT d.id,d.type,d.protected_object_id,d.valid_until,d.decision,e.ciphertext,
          (d.valid_until>UTC_TIMESTAMP(6)) AS current FROM verification_document d
          LEFT JOIN seller_protected_evidence e ON e.tenant_id=d.tenant_id AND e.object_id=d.protected_object_id
          WHERE d.tenant_id=? AND d.application_id=? ORDER BY d.type FOR UPDATE");
        $q->execute([$tenant,$app]);return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    private function documentSet(array $docs,array $policy,string $decision): bool
    {
        $types=array_column($docs,'type');$required=$this->required($policy);sort($types);sort($required);
        if($types!==$required)return false;
        foreach($docs as $doc)if((int)$doc['current']!==1||$doc['decision']!==$decision||$doc['ciphertext']===null)return false;
        return true;
    }
    private function audit(string $tenant,string $branch,string $app,string $realm,string $actor,string $action): void
    {
        $this->run('INSERT INTO seller_verification_audit(id,tenant_id,branch_id,application_id,actor_realm,actor_id,action,at) VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(6))',
          [random_bytes(16),$tenant,$branch,$app,$realm,$actor,$action]);
    }

    // All required evidence is submitted atomically. Opaque, bounded PDF bytes are not rendered/executed.
    // The future transport must quarantine/scan uploads before human viewing; no filename or URL is accepted.
    public function submit(mixed $token,string $tenant,string $branch,array $documents): ?string
    {
        if(!$this->ids($tenant,$branch)||count($documents)<2||count($documents)>3)return null;
        foreach($documents as $type=>$doc){
            if(!in_array($type,self::TYPES,true)||!is_array($doc)||count($doc)!==2
                ||!is_string($doc['bytes']??null)||!is_string($doc['valid_until']??null)
                ||strlen($doc['bytes'])<9||strlen($doc['bytes'])>1048576
                ||!str_starts_with($doc['bytes'],'%PDF-')||!$this->validDate($doc['valid_until']))return null;
        }
        return $this->tx(function()use($token,$tenant,$branch,$documents){
            $actor=$this->staff($token,$tenant,$branch,'seller.apply');
            $p=$this->policy($tenant,$branch);
            if($actor===null||$p===null)return null;
            $types=array_keys($documents);$req=$this->required($p);sort($types);sort($req);
            if($types!==$req)return null;
            $state=$this->state($tenant,$branch);
            if($state!==null&&$state['pending_application']!==null)return null;
            $id=random_bytes(16);
            $this->run("INSERT INTO seller_application(tenant_id,id,branch_id,status,submitted_at,activity_snapshot,policy_snapshot,policy_ref,submitted_by) VALUES (?,?,?,'pending',UTC_TIMESTAMP(6),?,?,?,?)",
              [$tenant,$id,$branch,$p['activity'],$p['policy_version'],$p['approval_ref'],$actor]);
            foreach($documents as $type=>$doc){
                $obj=random_bytes(16);$nonce=random_bytes(24);$until=$doc['valid_until'];
                $cipher=$nonce.sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($doc['bytes'],$this->aad($tenant,$id,$obj,$type,$until),$nonce,$this->key);
                $this->run("INSERT INTO verification_document(tenant_id,id,application_id,type,protected_object_id,valid_until,decision) VALUES (?,?,?,?,?,?,'pending')",
                  [$tenant,random_bytes(16),$id,$type,$obj,$until]);
                $this->run('INSERT INTO seller_protected_evidence(tenant_id,object_id,ciphertext) VALUES (?,?,?)',[$tenant,$obj,$cipher]);
            }
            if($state===null)$this->run('INSERT INTO seller_branch_state(tenant_id,branch_id,pending_application) VALUES (?,?,?)',[$tenant,$branch,$id]);
            else $this->run('UPDATE seller_branch_state SET pending_application=? WHERE tenant_id=? AND branch_id=?',[$id,$tenant,$branch]);
            $this->audit($tenant,$branch,$id,'staff',$actor,'submitted');
            return $id;
        });
    }

    public function inspect(mixed $token,string $tenant,string $branch,string $id,bool $admin=false): ?array
    {
        if(!$this->ids($tenant,$branch,$id))return null;
        return $this->tx(function()use($token,$tenant,$branch,$id,$admin){
            $actor=$admin?$this->admin($token,'seller.review'):$this->staff($token,$tenant,$branch,'seller.read');
            if($actor===null||!($app=$this->application($tenant,$branch,$id)))return null;
            unset($app['policy_ref']);
            $app['documents']=array_map(fn($d)=>['id'=>$d['id'],'type'=>$d['type'],'valid_until'=>$d['valid_until'],'decision'=>$d['decision']],$this->documents($tenant,$id));
            return $app;
        });
    }

    // Only authorized reviewers receive bytes, as opaque data for isolated examination, not an inline HTTP response.
    public function readEvidence(mixed $token,string $tenant,string $branch,string $app,string $document): ?string
    {
        if(!$this->ids($tenant,$branch,$app,$document))return null;
        return $this->tx(function()use($token,$tenant,$branch,$app,$document){
            $actor=$this->admin($token,'seller.evidence.read');
            if($actor===null||!$this->application($tenant,$branch,$app))return null;
            foreach($this->documents($tenant,$app) as $doc)if($doc['id']===$document){
                $plain=$this->evidence($tenant,$app,$doc);
                if($plain!==null)$this->audit($tenant,$branch,$app,'admin',$actor,'evidence_read');
                return $plain;
            }
            return null;
        });
    }

    public function decide(mixed $token,string $tenant,string $branch,string $id,bool $approve): bool
    {
        if(!$this->ids($tenant,$branch,$id))return false;
        return $this->tx(function()use($token,$tenant,$branch,$id,$approve){
            $actor=$this->admin($token,'seller.review');
            if($actor===null)return false;
            $p=$this->policy($tenant,$branch);
            $state=$this->state($tenant,$branch);
            $app=$this->application($tenant,$branch,$id);
            if(!$state||$state['pending_application']!==$id||!$app||$app['status']!=='pending')return false;
            if($approve){
                // No policy, expired document, altered evidence or mismatched activity may be approved.
                if(!$p||!$this->matches($app,$p)||!$this->admin($token,'seller.evidence.read'))return false;
                $docs=$this->documents($tenant,$id);
                if(!$this->documentSet($docs,$p,'pending'))return false;
                foreach($docs as $doc){
                    $plain=$this->evidence($tenant,$id,$doc);
                    if($plain===null)return false;
                    sodium_memzero($plain);
                }
                if($state['active_application']!==null){
                    $this->run("UPDATE seller_application SET status='superseded' WHERE tenant_id=? AND id=? AND status='approved'",[$tenant,$state['active_application']]);
                    $this->audit($tenant,$branch,$state['active_application'],'admin',$actor,'superseded');
                }
            }
            $decision=$approve?'approved':'rejected';
            $this->run('UPDATE seller_application SET status=?,reviewed_by=?,reviewed_at=UTC_TIMESTAMP(6) WHERE tenant_id=? AND id=?',[$decision,$actor,$tenant,$id]);
            $this->run('UPDATE verification_document SET decision=? WHERE tenant_id=? AND application_id=?',[$decision,$tenant,$id]);
            $this->run('UPDATE seller_branch_state SET active_application=?,pending_application=NULL WHERE tenant_id=? AND branch_id=?',
              [$approve?$id:$state['active_application'],$tenant,$branch]);
            $this->audit($tenant,$branch,$id,'admin',$actor,$decision);
            return true;
        });
    }

    public function revoke(mixed $token,string $tenant,string $branch,string $id): bool
    {
        if(!$this->ids($tenant,$branch,$id))return false;
        return $this->tx(function()use($token,$tenant,$branch,$id){
            $actor=$this->admin($token,'seller.revoke');
            if($actor===null)return false;
            // Serialize with submission/approval even if policy is retired.
            $this->row('SELECT id FROM branch WHERE tenant_id=? AND id=? FOR UPDATE',[$tenant,$branch]);
            $state=$this->state($tenant,$branch);
            if(!$state||$state['active_application']!==$id||($this->application($tenant,$branch,$id)['status']??null)!=='approved')return false;
            $this->run("UPDATE seller_application SET status='revoked' WHERE tenant_id=? AND id=?",[$tenant,$id]);
            $this->run("UPDATE verification_document SET decision='revoked' WHERE tenant_id=? AND application_id=?",[$tenant,$id]);
            $this->run('UPDATE seller_branch_state SET active_application=NULL WHERE tenant_id=? AND branch_id=?',[$tenant,$branch]);
            $this->audit($tenant,$branch,$id,'admin',$actor,'revoked');
            return true;
        });
    }

    // Restricted internal admission predicate, queried live; no cached verified flag or external dispatch.
    // Later publication paths must call this gate for the exact branch on each admission/revalidation.
    public function publicationEligible(string $tenant,string $branch): bool
    {
        if(!$this->ids($tenant,$branch))return false;
        return $this->tx(function()use($tenant,$branch){
            $p=$this->policy($tenant,$branch);
            $s=$this->state($tenant,$branch);
            if(!$p||!$s||$s['active_application']===null)return false;
            $id=$s['active_application'];$a=$this->application($tenant,$branch,$id);
            if(!$a||$a['status']!=='approved'||!$this->matches($a,$p))return false;
            $docs=$this->documents($tenant,$id);
            if(!$this->documentSet($docs,$p,'approved'))return false;
            foreach($docs as $doc){
                $plain=$this->evidence($tenant,$id,$doc);
                if($plain===null)return false;
                sodium_memzero($plain);
            }
            return true;
        });
    }
}
