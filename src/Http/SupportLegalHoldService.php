<?php
declare(strict_types=1);

namespace Kuyumcu\Http;

use Kuyumcu\Identity\{AdminPolicy,Realm,SessionStore};
use PDO;
use PDOException;
use Throwable;

final class SupportLegalHoldService
{
    public function __construct(private readonly PDO $ops, private readonly PDO $identity, private readonly string $prefix)
    {
        if (!preg_match('/\A[a-z][a-z0-9_]{0,30}\z/D',$prefix)) throw new \RuntimeException('Invalid database namespace');
    }

    private static function randomId(): string
    {
        $id=random_bytes(16);
        $id[6]=chr((ord($id[6])&0x0f)|0x40);
        $id[8]=chr((ord($id[8])&0x3f)|0x80);
        return $id;
    }

    private static function uuid(string $bytes): string
    {
        $hex=bin2hex($bytes);
        return substr($hex,0,8).'-'.substr($hex,8,4).'-'.substr($hex,12,4).'-'.substr($hex,16,4).'-'.substr($hex,20,12);
    }

    private static function result(int $status,string $code,string $message): array
    {
        return [$status,['code'=>$code,'message'=>$message,'retryable'=>false]];
    }

    private function auditDenied(string $ticket,string $actor,string $action,string $requestHash): void
    {
        $q=chr(96);$ops=$q.$this->prefix.'_ops'.$q;
        $this->ops->prepare("INSERT INTO $ops.audit_event(id,scope_ref,actor_ref,action,result,correlation,digest,at) VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(6))")
            ->execute([self::randomId(),$ticket,$actor,'support.legal_hold.'.$action,'denied',self::randomId(),hash('sha256',$requestHash."\0denied",true)]);
    }

    private static function uniqueObjectKeys(string $raw): bool
    {
        $length=strlen($raw);$i=0;$seen=[];
        $skip=static function()use($raw,$length,&$i):void {
            while($i<$length&&str_contains(" \t\r\n",$raw[$i]))$i++;
        };
        $read=static function()use($raw,$length,&$i):?string {
            if($i>=$length||$raw[$i]!=='"')return null;
            $start=$i++;
            while($i<$length){
                if($raw[$i]==='\\'){$i+=2;continue;}
                if($raw[$i]==='"'){$i++;return substr($raw,$start,$i-$start);}
                $i++;
            }
            return null;
        };
        $skip();
        if($i>=$length||$raw[$i++]!=='{')return false;
        $skip();
        if($i<$length&&$raw[$i]==='}'){$i++;$skip();return $i===$length;}
        while($i<$length){
            $token=$read();
            if($token===null)return false;
            try{$key=json_decode($token,true,2,JSON_THROW_ON_ERROR);}catch(\JsonException){return false;}
            if(!is_string($key)||array_key_exists($key,$seen))return false;
            $seen[$key]=true;
            $skip();
            if($i>=$length||$raw[$i++]!==':')return false;
            $skip();
            if($read()===null)return false;
            $skip();
            if($i<$length&&$raw[$i]==','){$i++;$skip();continue;}
            if($i<$length&&$raw[$i]==='}'){$i++;$skip();return $i===$length;}
            return false;
        }
        return false;
    }

    public function handle(array $server): array
    {
        if(strtolower(trim(explode(';',(string)($server['CONTENT_TYPE']??''))[0]))!=='application/json')return self::result(415,'invalid_type','Content-Type must be application/json');
        $raw=file_get_contents('php://input',false,null,0,4097);
        if($raw===false||strlen($raw)>4096)return self::result(413,'invalid_size','Request body exceeds the limit');
        try{$data=json_decode($raw,true,4,JSON_THROW_ON_ERROR);}catch(\JsonException){return self::result(422,'invalid_request','Invalid request');}
        if(!is_array($data)||array_is_list($data)||!self::uniqueObjectKeys($raw)||array_diff(array_keys($data),['action','ticket_id','reason_digest'])!==[]||
            array_diff(['action','ticket_id','reason_digest'],array_keys($data))!==[])return self::result(422,'invalid_request','Invalid request');
        if(!is_string($data['action'])||!in_array($data['action'],['place','release'],true)||
            !is_string($data['ticket_id'])||!preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/D',$data['ticket_id'])||
            !is_string($data['reason_digest'])||!preg_match('/\A[0-9a-f]{64}\z/D',$data['reason_digest']))return self::result(422,'invalid_request','Invalid request');
        if(!preg_match('/\ABearer ([0-9a-f]{64})\z/D',(string)($server['HTTP_AUTHORIZATION']??''),$m))return self::result(401,'unauthorized','Authentication required');
        $principal=(new SessionStore($this->identity))->resolve($m[1],Realm::Admin);
        if($principal===null)return self::result(401,'unauthorized','Authentication required');
        $ticket=hex2bin(str_replace('-','',$data['ticket_id']));
        $reason=hex2bin($data['reason_digest']);
        $requestHash=hash('sha256',json_encode(['action'=>$data['action'],'ticket_id'=>$data['ticket_id'],'reason_digest'=>$data['reason_digest']],JSON_THROW_ON_ERROR),true);
        $permission=$data['action']==='place'?'support.legal_hold.place':'support.legal_hold.release';
        if(!(new AdminPolicy($this->identity))->hasEntitlement($principal,$permission)) {
            $this->auditDenied($ticket,$principal->id,$data['action'],$requestHash);
            return self::result(403,'forbidden','Permission denied');
        }
        $idempotency=(string)($server['HTTP_IDEMPOTENCY_KEY']??'');
        if(!preg_match('/\A[!-~]{8,128}\z/D',$idempotency))return self::result(400,'invalid_idempotency_key','A bounded Idempotency-Key is required');

        $scope=hash('sha256',"kuyumcu/idempotency/v1\0support-legal-hold\0".$principal->id,true);
        $q=chr(96);$ops=$q.$this->prefix.'_ops'.$q;$commerce=$q.$this->prefix.'_commerce'.$q;$keyCol=$q.'key'.$q;
        $this->ops->beginTransaction();
        try{
            $this->ops->prepare("DELETE FROM $ops.idempotency_record WHERE scope_hash=? AND $keyCol=? AND expires_at<=UTC_TIMESTAMP(6)")->execute([$scope,$idempotency]);
            try{
                $this->ops->prepare("INSERT INTO $ops.idempotency_record(scope_hash,$keyCol,request_hash,result_ref,state,expires_at) VALUES (?,?,?,NULL,'processing',UTC_TIMESTAMP(6)+INTERVAL 1 DAY)")
                    ->execute([$scope,$idempotency,$requestHash]);
            }catch(PDOException $error){
                if((int)($error->errorInfo[1]??0)!==1062)throw $error;
                $old=$this->ops->prepare("SELECT request_hash,result_ref,state FROM $ops.idempotency_record WHERE scope_hash=? AND $keyCol=? FOR UPDATE");
                $old->execute([$scope,$idempotency]);$row=$old->fetch(PDO::FETCH_ASSOC);
                $this->ops->rollBack();
                if($row&&hash_equals($row['request_hash'],$requestHash)&&$row['state']==='complete'&&is_string($row['result_ref'])&&strlen($row['result_ref'])===16) {
                    $replayCorrelation=substr(hash('sha256',"kuyumcu/support-legal-hold/replay\0".$row['result_ref'],true),0,16);
                    return [200,['id'=>self::uuid($row['result_ref']),'state'=>'replayed','correlation_id'=>self::uuid($replayCorrelation)]];
                }
                $this->auditDenied($ticket,$principal->id,$data['action'],$requestHash);
                return self::result(409,'idempotency_conflict','The idempotency key is already in use');
            }
            $exists=$this->ops->prepare("SELECT id FROM $commerce.support_ticket WHERE id=? FOR UPDATE");
            $exists->execute([$ticket]);
            if(!$exists->fetchColumn()){$this->ops->rollBack();$this->auditDenied($ticket,$principal->id,$data['action'],$requestHash);return self::result(404,'ticket_unavailable','Ticket not found');}

            if($data['action']==='place'){
                $hold=self::randomId();
                try{
                    $this->ops->prepare("INSERT INTO $ops.support_legal_hold(id,ticket_id,actor_admin_id,reason_digest,placed_at) VALUES (?,?,?,?,UTC_TIMESTAMP(6))")
                        ->execute([$hold,$ticket,$principal->id,$reason]);
                }catch(PDOException $error){
                    if((int)($error->errorInfo[1]??0)===1062){$this->ops->rollBack();$this->auditDenied($ticket,$principal->id,$data['action'],$requestHash);return self::result(409,'hold_exists','An active legal hold already exists');}
                    throw $error;
                }
                $action='placed';$auditAction='support.legal_hold.place';$auditResult='created';
            }else{
                $find=$this->ops->prepare("SELECT id FROM $ops.support_legal_hold WHERE ticket_id=? FOR UPDATE");
                $find->execute([$ticket]);$hold=$find->fetchColumn();
                if(!is_string($hold)||strlen($hold)!==16){$this->ops->rollBack();$this->auditDenied($ticket,$principal->id,$data['action'],$requestHash);return self::result(409,'hold_missing','No active legal hold exists');}
                $release=$this->ops->prepare("DELETE FROM $ops.support_legal_hold WHERE id=? AND ticket_id=?");
                $release->execute([$hold,$ticket]);
                if($release->rowCount()!==1)throw new \RuntimeException('Legal hold release race');
                $action='released';$auditAction='support.legal_hold.release';$auditResult='released';
            }
            $event=self::randomId();$correlation=self::randomId();
            $this->ops->prepare("INSERT INTO $ops.support_legal_hold_event(id,hold_id,ticket_id,actor_admin_id,action,reason_digest,created_at) VALUES (?,?,?,?,?,?,UTC_TIMESTAMP(6))")
                ->execute([$event,$hold,$ticket,$principal->id,$action,$reason]);
            $this->ops->prepare("INSERT INTO $ops.audit_event(id,scope_ref,actor_ref,action,result,correlation,digest,at) VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(6))")
                ->execute([self::randomId(),$ticket,$principal->id,$auditAction,$auditResult,$correlation,hash('sha256',$requestHash.$hold,true)]);
            $update=$this->ops->prepare("UPDATE $ops.idempotency_record SET result_ref=?,state='complete' WHERE scope_hash=? AND $keyCol=? AND state='processing'");
            $update->execute([$hold,$scope,$idempotency]);
            if($update->rowCount()!==1)throw new \RuntimeException('Idempotency completion failed');
            $this->ops->commit();
            return [200,['id'=>self::uuid($hold),'state'=>$action,'correlation_id'=>self::uuid($correlation)]];
        }catch(Throwable $error){
            if($this->ops->inTransaction())$this->ops->rollBack();
            throw $error;
        }
    }
}
