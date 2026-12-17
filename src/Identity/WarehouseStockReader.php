<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;

use PDO;

// Private ERP stock projection: one SQL statement scopes the object and the
// current verified staff/device/role/warehouse entitlement together.
final class WarehouseStockReader
{
    private readonly string $stockTable;
    public function __construct(private readonly PDO $db)
    {
        $schema=$db->query('SELECT DATABASE()')->fetchColumn();
        if(!is_string($schema)||!preg_match('/\A([a-z][a-z0-9_]{0,30})_identity\z/D',$schema,$m)) {
            throw new \InvalidArgumentException('Identity namespace required');
        }
        $this->stockTable=chr(96).$m[1].'_erp'.chr(96).'.stock_bucket';
    }

    public function find(mixed $token,string $tenant,string $branch,string $warehouse,string $bucket): ?array
    {
        if(!is_string($token)||($hash=SessionStore::digest($token))===null||
            strlen($tenant)!==16||strlen($branch)!==16||strlen($warehouse)!==16||strlen($bucket)!==16) return null;
        $q=$this->db->prepare($this->projection().' LIMIT 1');
        $q->execute([$tenant,$warehouse,$bucket,$hash,$branch]);
        return $q->fetch(PDO::FETCH_ASSOC)?:null;
    }

    public function checkConfiguration(): void
    {
        // Validate every referenced column with the real restricted reader,
        // without reading stock or resolving any bearer.
        $q=$this->db->prepare($this->projection().' LIMIT 0');
        $q->execute([null,null,null,null,null]);
    }

    private function projection(): string
    {
        return "SELECT k.id,k.product_id,k.warehouse_id,k.physical_qty,k.reserved_qty,k.offline_qty,k.external_qty,k.other_qty,k.version
          FROM {$this->stockTable} k
          WHERE k.tenant_id=? AND k.warehouse_id=? AND k.id=?
          AND EXISTS (
            SELECT 1 FROM verified_session v
            JOIN staff s ON s.tenant_id=v.tenant_id AND s.id=v.account_id AND s.auth_epoch=v.account_epoch AND s.status='active'
            JOIN tenant t ON t.id=s.tenant_id AND t.status='active'
            JOIN device d ON d.tenant_id=s.tenant_id AND d.id=v.device_id AND d.epoch=v.device_epoch AND d.status='active'
            AND d.branch_id=v.bound_branch AND UNHEX(SHA2(d.public_key,256))=v.device_key_hash
            JOIN branch b ON b.tenant_id=d.tenant_id AND b.id=d.branch_id AND b.status='active'
            JOIN staff_branch sb ON sb.tenant_id=s.tenant_id AND sb.staff_id=s.id AND sb.branch_id=b.id AND sb.status='active'
            JOIN staff_warehouse sw ON sw.tenant_id=sb.tenant_id AND sw.staff_id=sb.staff_id AND sw.branch_id=sb.branch_id AND sw.status='active'
            JOIN warehouse w ON w.tenant_id=sw.tenant_id AND w.branch_id=sw.branch_id AND w.id=sw.warehouse_id AND w.status='active'
            JOIN staff_role sr ON sr.tenant_id=s.tenant_id AND sr.staff_id=s.id AND sr.branch_id=b.id AND sr.valid_until>UTC_TIMESTAMP(6)
            JOIN role_permission rp ON rp.tenant_id=sr.tenant_id AND rp.role_id=sr.role_id AND rp.scope_kind='warehouse'
            JOIN permission p ON p.id=rp.permission_id AND p.code='stock.read'
            WHERE v.token_hash=? AND v.realm='staff' AND v.revoked_at IS NULL AND v.expires_at>UNIX_TIMESTAMP()
              AND s.tenant_id=k.tenant_id AND b.id=? AND w.id=k.warehouse_id
          )";
    }
}
