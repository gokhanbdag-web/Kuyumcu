<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;
use PDO;

final class SessionStore
{
    public function __construct(private readonly PDO $db) {}
    public static function token(): string { return bin2hex(random_bytes(32)); }
    public static function digest(string $token): ?string
    {
        return preg_match('/\A[0-9a-f]{64}\z/D',$token) ? hash('sha256',$token,true) : null;
    }
    public function account(Realm $realm,string $id,?string $tenant): ?array
    {
        $sql=match($realm) {
            Realm::Staff=>"SELECT s.auth_epoch FROM staff s JOIN tenant t ON t.id=s.tenant_id AND t.status='active' WHERE s.id=? AND s.tenant_id=? AND s.status='active'",
            Realm::Customer=>"SELECT auth_epoch FROM customer WHERE id=? AND status='active'",
            Realm::Admin=>"SELECT auth_epoch FROM platform_admin WHERE id=? AND status='active'"
        };
        if (strlen($id)!==16 || ($realm===Realm::Staff)!==($tenant!==null)) { return null; }
        $q=$this->db->prepare($sql);$q->execute($realm===Realm::Staff?[$id,$tenant]:[$id]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    public function resolve(mixed $token,Realm $realm,?string $branch=null): ?Principal
    {
        if (!is_string($token) || ($hash=self::digest($token))===null) { return null; }
        $q=$this->db->prepare('SELECT * FROM verified_session WHERE token_hash=? AND realm=? AND revoked_at IS NULL AND expires_at>UNIX_TIMESTAMP()');
        $q->execute([$hash,$realm->value]);$s=$q->fetch(PDO::FETCH_ASSOC);
        if (!$s) { return null; }
        $a=$this->account($realm,$s['account_id'],$s['tenant_id']);
        if (!$a || (string)$a['auth_epoch']!==(string)$s['account_epoch']) { return null; }
        if ($realm===Realm::Staff) {
            if ($s['device_id']===null) { return null; }
            $d=(new DeviceProof($this->db))->current($s['tenant_id'],$s['account_id'],$s['device_id']);
            if (!$d || (string)$d['epoch']!==(string)$s['device_epoch'] || ($branch!==null && $d['branch_id']!==$branch)) { return null; }
        }
        return new Principal($realm,$s['account_id'],$s['tenant_id'],(string)$s['account_epoch']);
    }
    public function revoke(string $token,Realm $realm): void
    {
        if (($hash=self::digest($token))===null) { return; }
        $this->db->prepare('UPDATE verified_session SET revoked_at=UNIX_TIMESTAMP() WHERE token_hash=? AND realm=? AND revoked_at IS NULL')->execute([$hash,$realm->value]);
    }
}
