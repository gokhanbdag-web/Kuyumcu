<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;
use PDO;

final class Credentials
{
    // This is a password-factor verifier, not a session issuer or completed MFA login.
    public function __construct(private readonly PDO $db, private readonly string $dummyHash)
    {
        if (password_get_info($dummyHash)['algoName'] !== 'argon2id') {
            throw new \InvalidArgumentException('Argon2id dummy hash required');
        }
    }

    public static function hash(string $password): string
    {
        if (strlen($password) < 12 || strlen($password) > 1024) {
            throw new \InvalidArgumentException('Invalid password length');
        }
        return password_hash($password, PASSWORD_ARGON2ID);
    }

    public function verify(Realm $realm, string $login, string $password, ?string $tenant = null): ?PasswordFactor
    {
        if (($realm === Realm::Staff) !== ($tenant !== null) || ($tenant !== null && strlen($tenant) !== 16) ||
            !preg_match('/\A[a-z0-9][a-z0-9._@+\-]{0,190}\z/D', $login = strtolower(trim($login))) ||
            strlen($password) > 1024 || $password === '') {
            return null;
        }
        $sql = match ($realm) {
            Realm::Staff => "SELECT s.id,s.password_hash,s.status,s.auth_epoch FROM staff s JOIN tenant t ON t.id=s.tenant_id AND t.status='active' WHERE s.tenant_id=? AND s.login_normalized=?",
            Realm::Customer => 'SELECT id,password_hash,status,NULL AS auth_epoch FROM customer WHERE login_normalized=?',
            Realm::Admin => 'SELECT id,password_hash,status,auth_epoch FROM platform_admin WHERE login_normalized=?',
        };
        $q = $this->db->prepare($sql);
        $q->execute($realm === Realm::Staff ? [$tenant,$login] : [$login]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        $hash = $row === false ? $this->dummyHash : $row['password_hash'];
        $valid = password_verify($password, $hash);
        if (!$valid || $row === false || $row['status'] !== 'active') { return null; }
        return new PasswordFactor($realm,$row['id'],$tenant,$row['auth_epoch'] === null ? null : (string)$row['auth_epoch']);
    }
}
