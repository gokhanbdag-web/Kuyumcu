<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;
use PDO;

// Separate ops connection and expert key registry. No commerce/ERP command execution.
final class SupportService
{
    public function __construct(private readonly PDO $ops,private readonly PDO $identity,private readonly ?WebAuthnAssertion $webAuthn=null) {}
    private function audit(string $id,string $action): void
    {
        $this->ops->prepare('INSERT INTO support_request_audit(id,request_id,action,time,digest) VALUES (?,?,?,UTC_TIMESTAMP(6),?)')->execute([random_bytes(16),$id,$action,hash('sha256',"kuyumcu/support/audit/v1\0".$id.$action,true)]);
    }
    private function atomic(callable $work): mixed
    {
        $this->ops->beginTransaction();
        try { $result=$work(); $this->ops->commit(); return $result; }
        catch (\Throwable $e) { if ($this->ops->inTransaction()) $this->ops->rollBack(); throw $e; }
    }
    private function control(bool $lock=false): ?string
    {
        $q=$this->ops->query('SELECT epoch FROM support_control WHERE id=1 AND enabled=1'.($lock?' FOR UPDATE':''));
        $epoch=$q->fetchColumn();return $epoch===false?null:(string)$epoch;
    }
    private function requester(string $token,string $tenant,string $device): ?Principal
    {
        $p=(new SessionStore($this->identity))->resolve($token,Realm::Staff);
        if (!$p || $p->tenant!==$tenant) { return null; }
        $q=$this->identity->prepare('SELECT 1 FROM verified_session WHERE token_hash=? AND device_id=? AND revoked_at IS NULL AND expires_at>UNIX_TIMESTAMP()');
        $q->execute([SessionStore::digest($token),$device]);
        return $q->fetchColumn()?$p:null;
    }
    public function request(string $token,string $tenant,string $device,string $expert,string $scope): ?array
    {
        if (!in_array($scope,['redacted_diagnostics','view_only'],true) || strlen($expert)!==16 || !($p=$this->requester($token,$tenant,$device))) { return null; }
        $q=$this->ops->prepare("SELECT epoch FROM support_expert WHERE id=? AND status='active'");
        $q->execute([$expert]);$epoch=$q->fetchColumn();
        if ($epoch===false) { return null; }
        $id=random_bytes(16);$nonce=random_bytes(32);
        return $this->atomic(function() use ($id,$tenant,$device,$p,$expert,$epoch,$scope,$nonce) {
        $control=$this->control(true);
        if($control===null)return null;
        $this->ops->prepare('INSERT INTO support_request(id,tenant_id,device_id,requester_id,expert_id,expert_epoch,scope,consent_nonce,expires_at,control_epoch) VALUES (?,?,?,?,?,?,?,?,UNIX_TIMESTAMP()+900,?)')->execute([$id,$tenant,$device,$p->id,$expert,$epoch,$scope,$nonce,$control]);
        $this->audit($id,'requested');
        return ['id'=>$id,'nonce'=>$nonce,'expert'=>$expert,'scope'=>$scope];
        });
    }
    public function approve(string $token,string $id,string $nonce): bool
    {
        $q=$this->ops->prepare('SELECT * FROM support_request WHERE id=?');$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);
        if (!$r || !hash_equals($r['consent_nonce'],$nonce) || !($p=$this->requester($token,$r['tenant_id'],$r['device_id'])) || $p->id!==$r['requester_id']) { return false; }
        return $this->atomic(function() use ($id) {
        $control=$this->control(true);
        if($control===null)return false;
        $q=$this->ops->prepare('UPDATE support_request SET approved_at=UNIX_TIMESTAMP() WHERE id=? AND control_epoch=? AND approved_at IS NULL AND revoked_at IS NULL AND expires_at>UNIX_TIMESTAMP()');
        $q->execute([$id,$control]); if ($q->rowCount()!==1) return false;
        $this->audit($id,'approved'); return true;
        });
    }
    public static function proof(array $r): string
    {
        return "kuyumcu/k09/support/v1\0".$r['id'].$r['tenant_id'].$r['device_id'].$r['expert_id'].$r['consent_nonce']."\0".$r['scope']."\0".$r['expires_at'];
    }
    public function connect(string $id,string $signature,?array $assertion=null): ?string
    {
        if ($this->webAuthn===null || $assertion===null) return null;
        $this->ops->beginTransaction();
        try {
            $control=$this->control(true);
            if($control===null){$this->ops->commit();return null;}
            $q=$this->ops->prepare("SELECT r.*,e.public_key,e.webauthn_credential,e.webauthn_counter FROM support_request r JOIN support_expert e ON e.id=r.expert_id AND e.epoch=r.expert_epoch AND e.status='active' WHERE r.id=? AND r.control_epoch=? AND r.approved_at IS NOT NULL AND r.revoked_at IS NULL AND r.proof_used_at IS NULL AND r.expires_at>UNIX_TIMESTAMP() FOR UPDATE");
            $q->execute([$id,$control]);$r=$q->fetch(PDO::FETCH_ASSOC);
            if (!$r || !DeviceProof::verify(base64_encode($r['public_key']),self::proof($r),$signature)) { $this->ops->commit();return null; }
            $registered=json_decode($r['webauthn_credential']??'',true);
            if (!is_array($registered) || !is_string($registered['id']??null) || !is_string($registered['pem']??null) ||
                !is_string($assertion['id']??null) || !is_string($assertion['clientData']??null) ||
                !is_string($assertion['authData']??null) || !is_string($assertion['signature']??null)) {
                $this->ops->commit();return null;
            }
            $rid=base64_decode($registered['id'],true);
            $counter=$rid===false?null:$this->webAuthn->verify(hash('sha256',self::proof($r),true),$assertion['id'],$rid,$registered['pem'],$assertion['clientData'],$assertion['authData'],$assertion['signature'],(int)$r['webauthn_counter']);
            if ($counter===null) {$this->ops->commit();return null;}
            $this->ops->prepare('UPDATE support_expert SET webauthn_counter=? WHERE id=? AND epoch=?')->execute([$counter,$r['expert_id'],$r['expert_epoch']]);
            $token=SessionStore::token();
            $this->ops->prepare('UPDATE support_request SET proof_used_at=UNIX_TIMESTAMP() WHERE id=?')->execute([$id]);
            $this->ops->prepare('INSERT INTO support_session VALUES (?,?,?)')->execute([SessionStore::digest($token),$id,$r['expires_at']]);
            $this->audit($id,'connected');
            $this->ops->commit();return $token;
        } catch (\Throwable $e) { if ($this->ops->inTransaction()) {$this->ops->rollBack();} throw $e; }
    }
    public function allows(string $token,string $localToken,string $tenant,string $device,string $scope): bool
    {
        if (($hash=SessionStore::digest($token))===null || !($p=$this->requester($localToken,$tenant,$device))) { return false; }
        $q=$this->ops->prepare("SELECT 1 FROM support_session s JOIN support_request r ON r.id=s.request_id JOIN support_expert e ON e.id=r.expert_id AND e.epoch=r.expert_epoch AND e.status='active' JOIN support_control c ON c.id=1 AND c.enabled=1 AND c.epoch=r.control_epoch WHERE s.token_hash=? AND r.tenant_id=? AND r.device_id=? AND r.requester_id=? AND r.scope=? AND r.approved_at IS NOT NULL AND r.revoked_at IS NULL AND s.expires_at>UNIX_TIMESTAMP() AND r.expires_at>UNIX_TIMESTAMP()");
        $q->execute([$hash,$tenant,$device,$p->id,$scope]);return (bool)$q->fetchColumn();
    }
    public function revoke(string $token,string $id): bool
    {
        $q=$this->ops->prepare('SELECT * FROM support_request WHERE id=?');$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);
        if (!$r || !($p=$this->requester($token,$r['tenant_id'],$r['device_id'])) || $p->id!==$r['requester_id']) { return false; }
        return $this->atomic(function() use ($id) {
            $q=$this->ops->prepare('UPDATE support_request SET revoked_at=UNIX_TIMESTAMP() WHERE id=? AND revoked_at IS NULL');$q->execute([$id]);
            if ($q->rowCount()!==1) return false;
            $this->audit($id,'revoked'); return true;
        });
    }
}
