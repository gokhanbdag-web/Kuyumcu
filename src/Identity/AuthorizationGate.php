<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;
use PDO;

final class AuthorizationGate
{
    public function __construct(private readonly ?PDO $db=null) {}
    public function allowsStaff(mixed $identity,string $tenant,string $branch,string $permission): bool
    {
        if (!$this->db) { return false; }
        $p=(new SessionStore($this->db))->resolve($identity,Realm::Staff,$branch);
        return $p!==null && (new StaffPolicy($this->db))->hasEntitlement($p,$tenant,$branch,$permission);
    }
    public function allowsAdmin(mixed $identity,string $permission): bool
    {
        if (!$this->db) { return false; }
        $p=(new SessionStore($this->db))->resolve($identity,Realm::Admin);
        return $p!==null && (new AdminPolicy($this->db))->hasEntitlement($p,$permission);
    }

    public function allowsWarehouse(mixed $identity,string $tenant,string $branch,string $warehouse,string $permission): bool
    {
        if (!$this->db) { return false; }
        $p=(new SessionStore($this->db))->resolve($identity,Realm::Staff,$branch);
        return $p!==null && (new StaffPolicy($this->db))->hasWarehouseEntitlement($p,$tenant,$branch,$warehouse,$permission);
    }
}
