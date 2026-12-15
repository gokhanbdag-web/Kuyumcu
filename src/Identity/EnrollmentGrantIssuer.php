<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;
use PDO;

// Offline trusted operator boundary. Never expose through public HTTP or share its credential.
final class EnrollmentGrantIssuer
{
    public function __construct(private readonly PDO $db) {}
    public function issue(Realm $realm,string $id,?string $tenant=null): ?string
    {
        if ($realm===Realm::Admin || strlen($id)!==16 ||
            ($realm===Realm::Staff)!==($tenant!==null) ||
            ($tenant!==null && strlen($tenant)!==16)) return null;
        $a=(new SessionStore($this->db))->account($realm,$id,$tenant);
        if (!$a) return null;
        $q=$realm===Realm::Staff
            ?$this->db->prepare('SELECT id FROM mfa_factor WHERE tenant_id=? AND staff_id=? LIMIT 1')
            :$this->db->prepare('SELECT id FROM customer_mfa WHERE customer_id=? LIMIT 1');
        $q->execute($realm===Realm::Staff?[$tenant,$id]:[$id]);
        if ($q->fetchColumn()!==false) return null;
        $token=SessionStore::token();
        $this->db->prepare('INSERT INTO factor_enrollment_grant(token_hash,realm,account_id,tenant_id,account_epoch,expires_at) VALUES (?,?,?,?,?,UNIX_TIMESTAMP()+300)')->execute([SessionStore::digest($token),$realm->value,$id,$tenant,$a['auth_epoch']]);
        return $token;
    }
}
