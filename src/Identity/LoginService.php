<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;
use PDO;

final class LoginService
{
    public function __construct(private readonly PDO $db,private readonly Credentials $credentials,private readonly Totp $totp) {}
    public function begin(Realm $realm,string $login,#[\SensitiveParameter] string $password,?string $tenant=null,?string $device=null): ?string
    {
        if (($realm===Realm::Staff)!==($device!==null) || ($device!==null && strlen($device)!==16)) { return null; }
        // Serialize a bounded per-account password attempt window, including unknown logins.
        $scope=hash('sha256',$realm->value."\0".$tenant."\0".strtolower(trim($login)),true);
        $this->db->beginTransaction();
        try {
            $this->db->prepare('INSERT IGNORE INTO auth_attempt VALUES (?,0,UNIX_TIMESTAMP())')->execute([$scope]);
            $q=$this->db->prepare('SELECT attempts,window_start,UNIX_TIMESTAMP() AS now FROM auth_attempt WHERE scope_hash=? FOR UPDATE');
            $q->execute([$scope]);$a=$q->fetch(PDO::FETCH_ASSOC);
            $now=(int)$a['now'];$reset=$now-(int)$a['window_start']>=300;
            if (!$reset && (int)$a['attempts']>=5) { $this->db->commit();return null; }
            $this->db->prepare('UPDATE auth_attempt SET attempts=?,window_start=? WHERE scope_hash=?')->execute([$reset?1:(int)$a['attempts']+1,$reset?$now:$a['window_start'],$scope]);
            $p=$this->credentials->verify($realm,$login,$password,$tenant);
            if (!$p) { $this->db->commit();return null; }
            $account=(new SessionStore($this->db))->account($realm,$p->id,$tenant);
            $d=$device!==null?(new DeviceProof($this->db))->current($tenant,$p->id,$device):null;
            if (!$account || ($p->epoch!==null && (string)$account['auth_epoch']!==$p->epoch) || ($device!==null && !$d)) { $this->db->commit();return null; }
            $token=SessionStore::token();
            $this->db->prepare('INSERT INTO login_challenge(token_hash,realm,account_id,tenant_id,account_epoch,device_id,device_epoch,expires_at) VALUES (?,?,?,?,?,?,?,?)')->execute([SessionStore::digest($token),$realm->value,$p->id,$tenant,$account['auth_epoch'],$device,$d['epoch']??null,$now+120]);
            $this->db->commit();return $token;
        } catch (\Throwable $e) { if ($this->db->inTransaction()) {$this->db->rollBack();} throw $e; }
    }
    public static function adminMessage(string $challenge,string $account): string
    {
        return "kuyumcu/k09/admin-login/v1\0".$challenge.$account;
    }
    public function complete(string $challenge,Realm $realm,string $factorId,string $code,?string $deviceSignature=null): ?string
    {
        if (($hash=SessionStore::digest($challenge))===null || strlen($factorId)!==16) { return null; }
        $this->db->beginTransaction();
        try {
            $q=$this->db->prepare('SELECT *,UNIX_TIMESTAMP() AS now FROM login_challenge WHERE token_hash=? AND realm=? FOR UPDATE');
            $q->execute([$hash,$realm->value]);$c=$q->fetch(PDO::FETCH_ASSOC);
            if (!$c || $c['consumed_at']!==null || $c['expires_at']<=$c['now'] || $c['attempts']>=5) { $this->db->commit();return null; }
            $this->db->prepare('UPDATE login_challenge SET attempts=attempts+1 WHERE token_hash=?')->execute([$hash]);
            $a=(new SessionStore($this->db))->account($realm,$c['account_id'],$c['tenant_id']);
            if (!$a || (string)$a['auth_epoch']!==(string)$c['account_epoch']) { $this->db->commit();return null; }
            if ($realm===Realm::Staff) {
                $d=(new DeviceProof($this->db))->current($c['tenant_id'],$c['account_id'],$c['device_id']);
                if (!$d || (string)$d['epoch']!==(string)$c['device_epoch'] || !DeviceProof::verify($d['public_key'],DeviceProof::loginMessage($challenge,$c['tenant_id'],$c['account_id'],$c['device_id']),$deviceSignature??'')) { $this->db->commit();return null; }
            }
            [$table,$where,$args]=match($realm) {
                Realm::Staff=>['mfa_factor',"tenant_id=? AND staff_id=? AND state='active'",[$c['tenant_id'],$c['account_id']]],
                Realm::Customer=>['customer_mfa',"customer_id=? AND status='active'",[$c['account_id']]],
                Realm::Admin=>['admin_mfa',"admin_id=? AND status='active'",[$c['account_id']]]
            };
            $q=$this->db->prepare("SELECT protected_secret_or_pubkey,last_counter FROM $table WHERE id=? AND $where AND type=? FOR UPDATE");
            $q->execute([$factorId,...$args,$realm===Realm::Admin?'ed25519':'totp']);$f=$q->fetch(PDO::FETCH_ASSOC);
            $counter=$f?($realm===Realm::Admin?(DeviceProof::verify($f['protected_secret_or_pubkey'],self::adminMessage($challenge,$c['account_id']),$code)?0:null):$this->totp->counter($f['protected_secret_or_pubkey'],$code,(int)$c['now'],(int)$f['last_counter'])):null;
            if ($counter===null) { $this->db->commit();return null; }
            $this->db->prepare("UPDATE $table SET last_counter=? WHERE id=? AND $where")->execute([$counter,$factorId,...$args]);
            $this->db->prepare('UPDATE login_challenge SET consumed_at=? WHERE token_hash=?')->execute([$c['now'],$hash]);
            $token=SessionStore::token();
            $this->db->prepare('INSERT INTO verified_session(token_hash,realm,account_id,tenant_id,account_epoch,device_id,device_epoch,expires_at) VALUES (?,?,?,?,?,?,?,?)')->execute([SessionStore::digest($token),$realm->value,$c['account_id'],$c['tenant_id'],$c['account_epoch'],$c['device_id'],$c['device_epoch'],(int)$c['now']+300]);
            $this->db->commit();return $token;
        } catch (\Throwable $e) { if ($this->db->inTransaction()) {$this->db->rollBack();} throw $e; }
    }
}
