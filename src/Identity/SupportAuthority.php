<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;
use PDO;

// Only the separately provisioned, non-web support authority may call these operations.
final class SupportAuthority
{
    public function __construct(private readonly PDO $db) {}
    public function setEnabled(bool $enabled): void
    {
        // Do not grant UPDATE on the immutable singleton primary key.
        try {
            $this->db->prepare('INSERT INTO support_control (id,enabled,epoch) VALUES (1,?,1)')->execute([(int)$enabled]);
        } catch (\PDOException $e) {
            if ((int)($e->errorInfo[1]??0)!==1062) throw $e;
            $v=(int)$enabled;
            $this->db->prepare('UPDATE support_control SET epoch=epoch+1,enabled=? WHERE id=1 AND enabled<>?')->execute([$v,$v]);
        }
    }
    public function revokeExpert(string $id): bool
    {
        if(strlen($id)!==16)return false;
        $q=$this->db->prepare("UPDATE support_expert SET status='disabled',epoch=epoch+1 WHERE id=? AND status='active'");
        $q->execute([$id]);return $q->rowCount()===1;
    }
}
