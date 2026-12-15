<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;
use PDO;

final class AdminPolicy
{
    public function __construct(private readonly PDO $db) {}
    // Internal entitlement lookup; never a request authorization decision.
    public function hasEntitlement(Principal $actor, string $permission): bool
    {
        if ($actor->realm !== Realm::Admin || $actor->epoch === null || $permission === '') { return false; }
        $q = $this->db->prepare("SELECT 1 FROM platform_admin a
            JOIN admin_role_member m ON m.admin_id=a.id
            JOIN admin_role_permission rp ON rp.role_id=m.role_id
            JOIN permission p ON p.id=rp.permission_id
            WHERE a.id=? AND a.auth_epoch=? AND a.status='active' AND p.code=? LIMIT 1");
        $q->execute([$actor->id,$actor->epoch,$permission]);
        return $q->fetchColumn() !== false;
    }
}
