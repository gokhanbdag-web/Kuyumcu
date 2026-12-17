<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;

use PDO;

// Private to MFA completion and rotation. No public API can exchange
// an arbitrary account array or an access bearer for a renewable grant.
trait SessionIssuer
{
    private const ACCESS_SECONDS = 300;
    private const FAMILY_SECONDS = 28800;

    private static function table(Realm $realm): string
    {
        return match ($realm) {
            Realm::Staff => 'staff_session',
            Realm::Customer => 'customer_session',
            Realm::Admin => 'admin_session',
        };
    }

    private static function digest(Realm $realm, #[\SensitiveParameter] string $refresh): string
    {
        return hash('sha256', "kuyumcu/k12/refresh/v1\0".$realm->value."\0".$refresh, true);
    }

    private function issue(Realm $realm, array $identity, int $now, bool $renewable, ?string $family = null, ?int $until = null): string|array
    {
        if (!$this->db->inTransaction()) throw new \LogicException('Session transaction required');
        $access = SessionStore::token();
        $hash = SessionStore::digest($access);
        $until ??= $now + self::FAMILY_SECONDS;
        $expires = min($now + self::ACCESS_SECONDS, $until);
        $this->db->prepare('INSERT INTO verified_session
            (token_hash,realm,account_id,tenant_id,account_epoch,device_id,device_epoch,bound_branch,device_key_hash,expires_at)
            VALUES (?,?,?,?,?,?,?,?,?,?)')->execute([
                $hash, $realm->value, $identity['account_id'], $identity['tenant_id'], $identity['account_epoch'],
                $identity['device_id'], $identity['device_epoch'], $identity['bound_branch'], $identity['device_key_hash'], $expires
            ]);
        if (!$renewable) return $access;

        $refresh = SessionStore::token();
        $table = self::table($realm);
        $owners = match ($realm) {
            Realm::Staff => ['tenant_id'=>$identity['tenant_id'], 'staff_id'=>$identity['account_id'], 'device_id'=>$identity['device_id']],
            Realm::Customer => ['customer_id'=>$identity['account_id']],
            Realm::Admin => ['admin_id'=>$identity['account_id']],
        };
        $fields = implode(',', array_keys($owners));
        $marks = str_repeat('?,', count($owners));
        $this->db->prepare("INSERT INTO $table ($fields,id,refresh_hash,access_hash,family_hash,expires_at)
            VALUES ($marks ?,?,?,?,FROM_UNIXTIME(?))")->execute([
                ...array_values($owners), random_bytes(16), self::digest($realm, $refresh), $hash, $family ?? $hash, $until
            ]);
        return ['access_token'=>$access, 'refresh_token'=>$refresh, 'expires_at'=>gmdate('Y-m-d\TH:i:s\Z', $expires),
            'realm'=>$realm===Realm::Customer ? 'buyer' : $realm->value]
            + ($realm===Realm::Staff ? ['device_id'=>bin2hex($identity['device_id'])] : []);
    }
}

// The first verified_session row is a stable mutex for every generation,
// including logout with an access token that has just been rotated.
final class SessionRotation
{
    use SessionIssuer;

    public function __construct(private readonly PDO $db) {}

    private function row(string $sql, array $params): ?array
    {
        $q = $this->db->prepare($sql);
        $q->execute($params);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function lockFamily(Realm $realm, string $family): void
    {
        if (!$this->row('SELECT token_hash FROM verified_session WHERE token_hash=? AND realm=? FOR UPDATE',
            [$family, $realm->value])) throw new \RuntimeException('Missing session family');
    }

    private function invalidate(Realm $realm, string $family): void
    {
        $table = self::table($realm);
        $this->db->prepare("UPDATE verified_session v JOIN $table r ON r.access_hash=v.token_hash
            SET v.revoked_at=UNIX_TIMESTAMP() WHERE r.family_hash=? AND v.realm=? AND v.revoked_at IS NULL")
            ->execute([$family, $realm->value]);
        $this->db->prepare("UPDATE $table SET revoked_at=UTC_TIMESTAMP(6) WHERE family_hash=? AND revoked_at IS NULL")
            ->execute([$family]);
    }

    public function revoke(string $accessHash, Realm $realm): void
    {
        $table = self::table($realm);
        $own = !$this->db->inTransaction();
        if ($own) $this->db->beginTransaction();
        try {
            $lookup = "SELECT family_hash FROM $table WHERE access_hash=?";
            $r = $this->row($lookup, [$accessHash]);
            if (!$own && !$r) {
                // An outer REPEATABLE READ snapshot may predate MFA and rotation.
                // Perform a current read before taking the legacy access-only path.
                $r = $this->row($lookup.' FOR UPDATE', [$accessHash]);
            }
            if ($r) {
                $this->lockFamily($realm, $r['family_hash']);
                $this->invalidate($realm, $r['family_hash']);
            } else {
                $this->db->prepare('UPDATE verified_session SET revoked_at=UNIX_TIMESTAMP()
                    WHERE token_hash=? AND realm=? AND revoked_at IS NULL')->execute([$accessHash, $realm->value]);
            }
            if ($own) $this->db->commit();
        } finally {
            if ($own && $this->db->inTransaction()) $this->db->rollBack();
        }
    }

    public function rotate(Realm $realm, #[\SensitiveParameter] string $refresh, ?string $signature = null): ?array
    {
        if (!preg_match('/\A[0-9a-f]{64}\z/D', $refresh) || ($realm===Realm::Staff)!==($signature!==null)) return null;
        $table = self::table($realm);
        $digest = self::digest($realm, $refresh);
        $this->db->beginTransaction();
        try {
            $ref = $this->row("SELECT family_hash FROM $table WHERE refresh_hash=?", [$digest]);
            if (!isset($ref['family_hash'])) return null;
            $family = $ref['family_hash'];
            $this->lockFamily($realm, $family);
            // Locking reads see the winner even when the lookup above used a
            // pre-rotation REPEATABLE READ snapshot.
            $s = $this->row("SELECT v.*, UNIX_TIMESTAMP(r.expires_at) AS deadline, r.revoked_at AS spent
                FROM $table r JOIN verified_session v ON v.token_hash=r.access_hash AND v.realm=?
                WHERE r.refresh_hash=? AND r.family_hash=? FOR UPDATE", [$realm->value, $digest, $family]);
            if (!$s) return null;
            $account = (new SessionStore($this->db))->account($realm, $s['account_id'], $s['tenant_id'], true);
            if (!$account || (string)$account['auth_epoch']!==(string)$s['account_epoch']) return null;
            if ($realm===Realm::Staff) {
                $d = (new DeviceProof($this->db))->current($s['tenant_id'], $s['account_id'], $s['device_id'], true);
                if (!DeviceProof::matches($d, $s) || !DeviceProof::verify($d['public_key'],
                    DeviceProof::refreshMessage($refresh, $s['tenant_id'], $s['account_id'], $s['device_id']), $signature)) return null;
            }
            $now = (int)$this->db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
            if ($now >= (int)$s['deadline']) return null;
            if ($s['spent']!==null || $s['revoked_at']!==null) {
                // Authenticate first. A forged device proof must not cause logout.
                $this->invalidate($realm, $family);
                $this->db->commit();
                return null;
            }
            $this->db->prepare("UPDATE $table SET revoked_at=UTC_TIMESTAMP(6) WHERE refresh_hash=?")->execute([$digest]);
            $this->db->prepare('UPDATE verified_session SET revoked_at=UNIX_TIMESTAMP() WHERE token_hash=?')->execute([$s['token_hash']]);
            $result = $this->issue($realm, $s, $now, true, $family, (int)$s['deadline']);
            $this->db->commit();
            return $result;
        } finally {
            if ($this->db->inTransaction()) $this->db->rollBack();
        }
    }
}
