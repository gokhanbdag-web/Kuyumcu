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
            // Every support operation takes the ticket lock before its messages.
            // Selecting candidate ticket IDs without locks prevents this worker
            // from inverting the transcript/legal-hold lock order.
            $candidates=$this->db->prepare("SELECT ticket_id,MIN(retention_until) AS first_expiry
                FROM $commerce.support_message
                WHERE redacted_at IS NULL AND retention_until<=UTC_TIMESTAMP(6)
                GROUP BY ticket_id
                ORDER BY first_expiry,ticket_id LIMIT ?");
            $candidates->bindValue(1,$limit,PDO::PARAM_INT);
            $candidates->execute();
            $tickets=$candidates->fetchAll(PDO::FETCH_COLUMN,0);

            $ticketLock=$this->db->prepare("SELECT id FROM $commerce.support_ticket WHERE id=? FOR UPDATE");
            $held=$this->db->prepare("SELECT 1 FROM $ops.support_legal_hold WHERE ticket_id=? LIMIT 1 FOR UPDATE");
            $messages=$this->db->prepare("SELECT id FROM $commerce.support_message
                WHERE ticket_id=? AND redacted_at IS NULL AND retention_until<=UTC_TIMESTAMP(6)
                ORDER BY retention_until,id LIMIT ? FOR UPDATE SKIP LOCKED");
            $redact=$this->db->prepare("UPDATE $commerce.support_message SET ciphertext=NULL,wrapped_key=NULL,redacted_at=UTC_TIMESTAMP(6) WHERE id=? AND redacted_at IS NULL AND retention_until<=UTC_TIMESTAMP(6)");
            $event=$this->db->prepare("INSERT INTO $ops.outbox_event(id,scope_ref,aggregate_ref,version,type,payload_ref,created_at) VALUES (?,'support-message',?,1,'support.message.redacted',?,UTC_TIMESTAMP(6))");
            $audit=$this->db->prepare("INSERT INTO $ops.audit_event(id,scope_ref,actor_ref,action,result,correlation,digest,at) VALUES (?,?,?, 'support.message.retention_redact','redacted',?,?,UTC_TIMESTAMP(6))");
            $count=0;
            foreach($tickets as $ticket){
                if($count>=$limit)break;
                $ticketLock->execute([$ticket]);
                if($ticketLock->fetchColumn()===false)continue;
                $held->execute([$ticket]);
                if($held->fetchColumn()!==false)continue;

                $remaining=$limit-$count;
                $messages->bindValue(1,$ticket,PDO::PARAM_STR);
                $messages->bindValue(2,$remaining,PDO::PARAM_INT);
                $messages->execute();
                foreach($messages->fetchAll(PDO::FETCH_COLUMN,0) as $id){
                    $redact->execute([$id]);
                    if($redact->rowCount()!==1)continue;
                    $eventId=self::randomId();
                    $event->execute([$eventId,$id,$id]);
                    $audit->execute([self::randomId(),$ticket,str_repeat("\0",16),$eventId,hash('sha256',$id."\0support.message.redacted",true)]);
                    $count++;
                    if($count>=$limit)break;
                }
            }
            $this->db->commit();
            return $count;
        } catch(Throwable $error) {
            if($this->db->inTransaction())$this->db->rollBack();
            throw $error;
        }
    }
}
