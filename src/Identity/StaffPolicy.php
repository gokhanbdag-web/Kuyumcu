<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;
use PDO;

final class StaffPolicy
{
    public function __construct(private readonly PDO $db) {}

    // Scope is explicit; unknown scopes and missing memberships deny.
    // Internal entitlement lookup; never a request authorization decision.
    public function hasEntitlement(Principal $actor, string $tenant, string $branch, string $permission): bool
    {
        if ($actor->realm !== Realm::Staff || $actor->tenant !== $tenant || $actor->epoch === null ||
            strlen($tenant)!==16 || strlen($branch)!==16 || $permission==='') { return false; }
        $q=$this->db->prepare("SELECT 1 FROM staff s
          JOIN tenant t ON t.id=s.tenant_id AND t.status='active'
          JOIN staff_branch sb ON sb.tenant_id=s.tenant_id AND sb.staff_id=s.id AND sb.status='active'
          JOIN branch b ON b.tenant_id=sb.tenant_id AND b.id=sb.branch_id AND b.status='active'
          JOIN staff_role sr ON sr.tenant_id=s.tenant_id AND sr.staff_id=s.id AND sr.branch_id=b.id AND sr.valid_until>UTC_TIMESTAMP(6)
          JOIN role_permission rp ON rp.tenant_id=sr.tenant_id AND rp.role_id=sr.role_id AND rp.scope_kind='branch'
          JOIN permission p ON p.id=rp.permission_id
          WHERE s.tenant_id=? AND s.id=? AND s.auth_epoch=? AND s.status='active' AND b.id=? AND p.code=? LIMIT 1");
        $q->execute([$tenant,$actor->id,$actor->epoch,$branch,$permission]);
        return $q->fetchColumn() !== false;
    }

    // Warehouse permission is a separate scope, not inherited from branch permission.
    public function hasWarehouseEntitlement(Principal $actor, string $tenant, string $branch, string $warehouse, string $permission): bool
    {
        if ($actor->realm !== Realm::Staff || $actor->tenant !== $tenant || $actor->epoch === null ||
            strlen($tenant)!==16 || strlen($branch)!==16 || strlen($warehouse)!==16 || $permission==='') { return false; }
        $q=$this->db->prepare("SELECT 1 FROM staff s
          JOIN tenant t ON t.id=s.tenant_id AND t.status='active'
          JOIN staff_branch sb ON sb.tenant_id=s.tenant_id AND sb.staff_id=s.id AND sb.status='active'
          JOIN branch b ON b.tenant_id=sb.tenant_id AND b.id=sb.branch_id AND b.status='active'
          JOIN staff_warehouse sw ON sw.tenant_id=sb.tenant_id AND sw.staff_id=sb.staff_id AND sw.branch_id=sb.branch_id AND sw.status='active'
          JOIN warehouse w ON w.tenant_id=sw.tenant_id AND w.branch_id=sw.branch_id AND w.id=sw.warehouse_id AND w.status='active'
          JOIN staff_role sr ON sr.tenant_id=s.tenant_id AND sr.staff_id=s.id AND sr.branch_id=b.id AND sr.valid_until>UTC_TIMESTAMP(6)
          JOIN role_permission rp ON rp.tenant_id=sr.tenant_id AND rp.role_id=sr.role_id AND rp.scope_kind='warehouse'
          JOIN permission p ON p.id=rp.permission_id
          WHERE s.tenant_id=? AND s.id=? AND s.auth_epoch=? AND s.status='active' AND b.id=? AND w.id=? AND p.code=? LIMIT 1");
        $q->execute([$tenant,$actor->id,$actor->epoch,$branch,$warehouse,$permission]);
        return $q->fetchColumn() !== false;
    }
}
