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
            $select=$this->db->query("SELECT m.id,m.ticket_id FROM $commerce.support_message m
                WHERE m.redacted_at IS NULL AND m.retention_until<=UTC_TIMESTAMP(6)
                ORDER BY m.retention_until,m.id LIMIT $limit FOR UPDATE SKIP LOCKED");
            $ids=$select->fetchAll(PDO::FETCH_ASSOC);
            $ticketLock=$this->db->prepare("SELECT id FROM $commerce.support_ticket WHERE id=? FOR UPDATE");
            $held=$this->db->prepare("SELECT 1 FROM $ops.support_legal_hold WHERE ticket_id=? LIMIT 1");
            $redact=$this->db->prepare("UPDATE $commerce.support_message SET ciphertext=NULL,wrapped_key=NULL,redacted_at=UTC_TIMESTAMP(6) WHERE id=? AND redacted_at IS NULL AND retention_until<=UTC_TIMESTAMP(6)");
            $event=$this->db->prepare("INSERT INTO $ops.outbox_event(id,scope_ref,aggregate_ref,version,type,payload_ref,created_at) VALUES (?,'support-message',?,1,'support.message.redacted',?,UTC_TIMESTAMP(6))");
            $audit=$this->db->prepare("INSERT INTO $ops.audit_event(id,scope_ref,actor_ref,action,result,correlation,digest,at) VALUES (?,?,?, 'support.message.retention_redact','redacted',?,?,UTC_TIMESTAMP(6))");
            $count=0;
            foreach($ids as $row){
                $id=$row['id'];$ticket=$row['ticket_id'];
                $ticketLock->execute([$ticket]);
                if($ticketLock->fetchColumn()===false)continue;
                $held->execute([$ticket]);
                if($held->fetchColumn()!==false)continue;
                $redact->execute([$id]);
                if($redact->rowCount()!==1)continue;
                $eventId=self::randomId();
                $event->execute([$eventId,$id,$id]);
                $audit->execute([self::randomId(),$ticket,str_repeat("\0",16),$eventId,hash('sha256',$id."\0support.message.redacted",true)]);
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
