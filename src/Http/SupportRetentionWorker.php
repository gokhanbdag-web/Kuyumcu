<?php
declare(strict_types=1);

namespace Kuyumcu\Http;

use PDO;
use Throwable;

final class SupportRetentionWorker
{
    public function __construct(private readonly PDO $db,private readonly string $prefix)
    {
        if(!preg_match('/\A[a-z][a-z0-9_]{0,30}\z/D',$prefix))throw new \RuntimeException('Invalid database namespace');
    }

    private static function randomId(): string
    {
        $id=random_bytes(16);
        $id[6]=chr((ord($id[6])&0x0f)|0x40);
        $id[8]=chr((ord($id[8])&0x3f)|0x80);
        return $id;
    }

    public function redactExpired(int $limit=100): int
    {
        if($limit<1||$limit>500)throw new \InvalidArgumentException('Batch size must be 1..500');
        $q=chr(96);$commerce=$q.$this->prefix.'_commerce'.$q;$ops=$q.$this->prefix.'_ops'.$q;
        $this->db->beginTransaction();
        try {
            $select=$this->db->query("SELECT id FROM $commerce.support_message WHERE redacted_at IS NULL AND retention_until<=UTC_TIMESTAMP(6) ORDER BY retention_until,id LIMIT $limit FOR UPDATE SKIP LOCKED");
            $ids=$select->fetchAll(PDO::FETCH_COLUMN);
            $redact=$this->db->prepare("UPDATE $commerce.support_message SET ciphertext=NULL,redacted_at=UTC_TIMESTAMP(6) WHERE id=? AND redacted_at IS NULL AND retention_until<=UTC_TIMESTAMP(6)");
            $event=$this->db->prepare("INSERT INTO $ops.outbox_event(id,scope_ref,aggregate_ref,version,type,payload_ref,created_at) VALUES (?,'support-message',?,1,'support.message.redacted',?,UTC_TIMESTAMP(6))");
            $count=0;
            foreach($ids as $id){
                $redact->execute([$id]);
                if($redact->rowCount()!==1)continue;
                $event->execute([self::randomId(),$id,$id]);
                $count++;
            }
            $this->db->commit();
            return $count;
        } catch(Throwable $error) {
            if($this->db->inTransaction())$this->db->rollBack();
            throw $error;
        }
    }
}
