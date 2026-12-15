<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;
use PDO;

// First TOTP enrollment is permitted only with a separately issued, one-time
// trusted provisioning grant. Password alone must never authorize enrollment.
// Provisioning grants are issued outside the public login runtime.
final class FactorEnrollment
{
    public function __construct(private readonly PDO $db,private readonly Totp $totp) {}
    public function complete(string $grant,string $challenge,Realm $realm,#[\SensitiveParameter] string $secret,string $code,?string $deviceSignature=null): ?string
    {
        if ($realm===Realm::Admin || strlen($secret)!==20 ||
            ($gh=SessionStore::digest($grant))===null || ($ch=SessionStore::digest($challenge))===null) return null;
        $this->db->beginTransaction();
        try {
            $q=$this->db->prepare('SELECT *,UNIX_TIMESTAMP() AS now FROM login_challenge WHERE token_hash=? AND realm=? FOR UPDATE');
            $q->execute([$ch,$realm->value]);$c=$q->fetch(PDO::FETCH_ASSOC);
            if (!$c || $c['consumed_at']!==null || $c['expires_at']<=$c['now'] || $c['attempts']>=5) {$this->db->commit();return null;}
            $this->db->prepare('UPDATE login_challenge SET attempts=attempts+1 WHERE token_hash=?')->execute([$ch]);
            $q=$this->db->prepare('SELECT * FROM factor_enrollment_grant WHERE token_hash=? AND realm=? AND account_id=? AND tenant_id <=> ? AND account_epoch=? AND used_at IS NULL AND expires_at>UNIX_TIMESTAMP() FOR UPDATE');
            $q->execute([$gh,$realm->value,$c['account_id'],$c['tenant_id'],$c['account_epoch']]);
            if (!$q->fetch(PDO::FETCH_ASSOC)) {$this->db->commit();return null;}
            if ($realm===Realm::Staff) {
                $d=(new DeviceProof($this->db))->current($c['tenant_id'],$c['account_id'],$c['device_id']);
                if (!$d || (string)$d['epoch']!==(string)$c['device_epoch'] ||
                    !DeviceProof::verify($d['public_key'],DeviceProof::loginMessage($challenge,$c['tenant_id'],$c['account_id'],$c['device_id']),$deviceSignature??'')) {$this->db->commit();return null;}
                $account='staff';$aw='tenant_id=? AND id=?';$aa=[$c['tenant_id'],$c['account_id']];
                $factor='mfa_factor';$fw='tenant_id=? AND staff_id=?';$fa=$aa;$state='state';
            } else {
                $account='customer';$aw='id=?';$aa=[$c['account_id']];
                $factor='customer_mfa';$fw='customer_id=?';$fa=$aa;$state='status';
            }
            $q=$this->db->prepare("SELECT auth_epoch FROM $account WHERE $aw AND status='active' FOR UPDATE");
            $q->execute($aa);$epoch=$q->fetchColumn();
            if ($epoch===false || (string)$epoch!==(string)$c['account_epoch']) {$this->db->commit();return null;}
            $q=$this->db->prepare("SELECT id FROM $factor WHERE $fw FOR UPDATE");$q->execute($fa);
            // Any past factor means recovery/rotation, never first enrollment.
            if ($q->fetchColumn()!==false) {$this->db->commit();return null;}
            $protected=$this->totp->protect($secret);
            $counter=$this->totp->counter($protected,$code,(int)$c['now'],-1);
            if ($counter===null) {$this->db->commit();return null;}
            $id=random_bytes(16);
            if ($realm===Realm::Staff) {
                $this->db->prepare("INSERT INTO mfa_factor(tenant_id,id,staff_id,type,protected_secret_or_pubkey,state,last_counter) VALUES (?,?,?,'totp',?,'active',?)")->execute([$c['tenant_id'],$id,$c['account_id'],$protected,$counter]);
            } else {
                $this->db->prepare("INSERT INTO customer_mfa(id,customer_id,type,protected_secret_or_pubkey,status,last_counter) VALUES (?,?,'totp',?,'active',?)")->execute([$id,$c['account_id'],$protected,$counter]);
            }
            $this->db->prepare('UPDATE factor_enrollment_grant SET used_at=UNIX_TIMESTAMP() WHERE token_hash=?')->execute([$gh]);
            $this->db->prepare('UPDATE login_challenge SET consumed_at=UNIX_TIMESTAMP() WHERE token_hash=?')->execute([$ch]);
            $this->db->prepare("UPDATE $account SET auth_epoch=auth_epoch+1 WHERE $aw")->execute($aa);
            $this->db->commit();return $id;
        } catch (\Throwable $e) {if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
}
