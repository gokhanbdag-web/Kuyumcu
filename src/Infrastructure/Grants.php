<?php
declare(strict_types=1);
namespace Kuyumcu\Infrastructure;
use PDO;
use RuntimeException;

final class Grants
{
    public function __construct(private readonly PDO $admin, private readonly string $prefix)
    {
        if (!preg_match('/\A[a-z][a-z0-9_]{0,30}\z/D', $prefix)) {
            throw new RuntimeException('Invalid namespace');
        }
    }
    // Dedicated new accounts only. Existing accounts are never silently reused.
    public function provision(Domain $domain, string $user, string $password, string $host = 'localhost'): void
    {
        if (!preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D', $user) ||
            !preg_match('/\A(?:localhost|[0-9.]+|%)\z/D', $host) ||
            strlen($password) < 24) {
            throw new RuntimeException('Invalid runtime account configuration');
        }
        $account = $this->admin->quote($user) . '@' . $this->admin->quote($host);
        $schema = '`' . str_replace('_', '\\_', $this->prefix . '_' . $domain->value) . '`';
        $this->admin->exec("CREATE USER $account IDENTIFIED BY " . $this->admin->quote($password));
        try {
            $this->admin->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON $schema.* TO $account");
        } catch (\Throwable $error) {
            $this->admin->exec("DROP USER $account");
            throw $error;
        }
    }

    // Dedicated support runtime: never grant schema-wide privileges or expert enrollment.
    public function provisionSupport(string $user, #[\SensitiveParameter] string $password, string $host='localhost'): void
    {
        if (!preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D',$user) ||
            !preg_match('/\A(?:localhost|[0-9.]+|%)\z/D',$host) || strlen($password)<24) {
            throw new RuntimeException('Invalid support account configuration');
        }
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $schema=chr(96).$this->prefix.'_ops'.chr(96);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try {
            $this->admin->exec("GRANT SELECT, UPDATE (webauthn_counter) ON $schema.support_expert TO $account");
            $this->admin->exec("GRANT SELECT, INSERT, UPDATE (approved_at, revoked_at, proof_used_at) ON $schema.support_request TO $account");
            $this->admin->exec("GRANT SELECT, INSERT ON $schema.support_session TO $account");
            $this->admin->exec("GRANT SELECT, INSERT ON $schema.support_request_audit TO $account");
        } catch (\Throwable $error) {
            $this->admin->exec("DROP USER $account");
            throw $error;
        }
    }
}
