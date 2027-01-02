<?php
declare(strict_types=1);

namespace Kuyumcu\Http;

use Kuyumcu\Identity\{AdminPolicy,Realm,SessionStore};
use PDO;
use RuntimeException;
use Throwable;

final class SupportTranscriptReader
{
    public function __construct(
        private readonly PDO $ops,
        private readonly PDO $identity,
        private readonly string $prefix
    ) {
        if(!preg_match('/\A[a-z][a-z0-9_]{0,30}\z/D',$prefix))
            throw new RuntimeException('Invalid database namespace');
    }

    private static function uuid(string $bytes): string
    {
        $hex=bin2hex($bytes);
        return substr($hex,0,8).'-'.substr($hex,8,4).'-'.substr($hex,12,4).'-'.substr($hex,16,4).'-'.substr($hex,20,12);
    }

    private static function result(int $status,string $code,string $message,bool $retryable=false): array
    {
        return [$status,['code'=>$code,'message'=>$message,'retryable'=>$retryable]];
    }

    private static function erase(string &$key): void
    {
        if(!function_exists('sodium_memzero'))
            throw new RuntimeException('Secure data-key zeroization is unavailable');
        sodium_memzero($key);
    }

    private function kms(): AwsKmsDataKeyProvider
    {
        return new AwsKmsDataKeyProvider(
            (string)getenv('AWS_REGION'),
            (string)getenv('KUYUMCU_SUPPORT_KMS_KEY_ID'),
            (string)getenv('AWS_ACCESS_KEY_ID'),
            (string)getenv('AWS_SECRET_ACCESS_KEY'),
            (($token=getenv('AWS_SESSION_TOKEN'))!==false&&$token!=='')?(string)$token:null,
            (($endpoint=getenv('KUYUMCU_SUPPORT_KMS_ENDPOINT'))!==false&&$endpoint!=='')?(string)$endpoint:null
        );
    }

    private function decrypt(array $row): array
    {
        $ticket=$row['ticket_id'];$message=$row['id'];$customer=$row['customer_id'];$purpose=$row['purpose'];
        $keyRef=$row['key_ref'];
        if(!is_string($keyRef)||strlen($keyRef)!==16)throw new RuntimeException('Support key reference is invalid');
        $context=[
            'ticket_id'=>bin2hex($ticket),
            'message_id'=>bin2hex($message),
            'customer_id'=>bin2hex($customer),
            'purpose'=>$purpose,
            'schema'=>'kuyumcu.support-message.v1',
        ];
        $provider=(string)getenv('KUYUMCU_SUPPORT_KEY_PROVIDER');
        if($provider==='aws-kms'){
            if(!is_string($row['wrapped_key'])||$row['wrapped_key']==='')
                throw new RuntimeException('Wrapped support key is unavailable');
            $key=$this->kms()->decryptDataKey($row['wrapped_key'],$context,$keyRef);
        }elseif($provider==='local-test'){
            if(getenv('KUYUMCU_SUPPORT_ALLOW_LOCAL_TEST')!=='1'||$row['wrapped_key']!==null)
                throw new RuntimeException('Local-test support decryption is disabled');
            $keyHex=(string)getenv('KUYUMCU_SUPPORT_ENCRYPTION_KEY_HEX');
            $refHex=(string)getenv('KUYUMCU_SUPPORT_KEY_REF_HEX');
            if(!preg_match('/\A[0-9a-f]{64}\z/D',$keyHex)||!preg_match('/\A[0-9a-f]{32}\z/D',$refHex))
                throw new RuntimeException('Local-test support key is unavailable');
            $key=hex2bin($keyHex);$expected=hex2bin($refHex);
            if(function_exists('sodium_memzero'))sodium_memzero($keyHex);
            if(!is_string($key)||!is_string($expected)||!hash_equals($expected,$keyRef)){
                if(is_string($key))self::erase($key);
                throw new RuntimeException('Local-test support key reference mismatch');
            }
        }else{
            throw new RuntimeException('Production support KMS provider is not configured');
        }
        if(strlen($key)!==32) {
            if(is_string($key))self::erase($key);
            throw new RuntimeException('Support data key is invalid');
        }
        $aad="kuyumcu/support-message/v1\0".$ticket.$message.$customer."\0".$purpose;
        try {
            $plain=openssl_decrypt($row['ciphertext'],'aes-256-gcm',$key,OPENSSL_RAW_DATA,$row['nonce'],$row['auth_tag'],$aad);
        } finally {
            self::erase($key);
        }
        if(!is_string($plain)||$plain==='')throw new RuntimeException('Support message authentication failed');
        try {
            $decoded=json_decode($plain,true,8,JSON_THROW_ON_ERROR);
        } catch(\JsonException) {
            throw new RuntimeException('Support message payload is invalid');
        } finally {
            if(function_exists('sodium_memzero'))sodium_memzero($plain);
        }
        if(!is_array($decoded)||array_is_list($decoded)||!isset($decoded['subject'],$decoded['initial_message'])||
            !is_string($decoded['subject'])||!is_string($decoded['initial_message']))
            throw new RuntimeException('Support message payload is invalid');
        return $decoded;
    }

    public function handle(array $server,string $ticketUuid): array
    {
        if(!preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/D',$ticketUuid))
            return self::result(404,'ticket_unavailable','Ticket not found');
        if(!preg_match('/\ABearer ([0-9a-f]{64})\z/D',(string)($server['HTTP_AUTHORIZATION']??''),$m))
            return self::result(401,'unauthorized','Authentication required');
        $actor=(new SessionStore($this->identity))->resolve($m[1],Realm::Admin);
        if($actor===null)return self::result(401,'unauthorized','Authentication required');
        $ticket=hex2bin(str_replace('-','',$ticketUuid));
        $reason=(string)($server['HTTP_X_ACCESS_REASON_DIGEST']??'');
        $reasonBytes=preg_match('/\A[a-f0-9]{64}\z/D',$reason)?hex2bin($reason):'';
        $q=chr(96);$ops=$q.$this->prefix.'_ops'.$q;$commerce=$q.$this->prefix.'_commerce'.$q;
        if(!(new AdminPolicy($this->identity))->hasEntitlement($actor,'support.transcript.read')) {
            $correlation=random_bytes(16);
            $digest=hash('sha256',"kuyumcu/support-transcript/denied/v1\0".$ticket.$actor->id.$reasonBytes,true);
            $this->ops->prepare("INSERT INTO $ops.audit_event(id,scope_ref,actor_ref,action,result,correlation,digest,at)
                VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(6))")
                ->execute([random_bytes(16),$ticket,$actor->id,'support.transcript.read','denied',$correlation,$digest]);
            return self::result(403,'forbidden','Permission denied');
        }
        if($reasonBytes==='') {
            $correlation=random_bytes(16);
            $digest=hash('sha256',"kuyumcu/support-transcript/invalid-reason/v1\0".$ticket.$actor->id.hash('sha256',$reason,true),true);
            $this->ops->prepare("INSERT INTO $ops.audit_event(id,scope_ref,actor_ref,action,result,correlation,digest,at)
                VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(6))")
                ->execute([random_bytes(16),$ticket,$actor->id,'support.transcript.read','invalid_reason_digest',$correlation,$digest]);
            return self::result(422,'invalid_reason_digest','A valid SHA-256 access-reason digest is required');
        }
        $this->ops->beginTransaction();
        try {
            $find=$this->ops->prepare("SELECT id,customer_id,purpose FROM $commerce.support_ticket WHERE id=? FOR UPDATE");
            $find->execute([$ticket]);$owner=$find->fetch(PDO::FETCH_ASSOC);
            if(!$owner||!is_string($owner['customer_id'])||strlen($owner['customer_id'])!==16)
                {$this->ops->rollBack();return self::result(404,'ticket_unavailable','Ticket not found');}
            $query=$this->ops->prepare("SELECT id,ticket_id,sender_kind,ciphertext,nonce,auth_tag,key_ref,wrapped_key,created_at,redacted_at
                FROM $commerce.support_message WHERE ticket_id=? ORDER BY created_at,id LIMIT 101 FOR UPDATE");
            $query->execute([$ticket]);$rows=$query->fetchAll(PDO::FETCH_ASSOC);
            if(count($rows)>100){$this->ops->rollBack();return self::result(413,'transcript_too_large','Transcript exceeds the read limit');}
            $correlation=random_bytes(16);
            foreach($rows as $row){
                $envelope="kuyumcu/support-envelope-audit/v1\0";
                foreach(['ciphertext','nonce','auth_tag','key_ref','wrapped_key'] as $field){
                    $value=$row[$field]??'';
                    if(!is_string($value))throw new RuntimeException('Support envelope audit input is invalid');
                    $envelope.=pack('N',strlen($value)).$value;
                }
                $envelopeDigest=hash('sha256',$envelope,true);
                $digest=hash('sha256',"kuyumcu/support-transcript/read/v2\0".$ticket.$row['id'].$actor->id.$reasonBytes.$envelopeDigest,true);
                $this->ops->prepare("INSERT INTO $ops.audit_event(id,scope_ref,actor_ref,action,result,correlation,digest,at)
                    VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(6))")
                    ->execute([random_bytes(16),$row['id'],$actor->id,'support.transcript.message.read','authorized',$correlation,$digest]);
            }
            $this->ops->commit();
        } catch(Throwable $error) {
            if($this->ops->inTransaction())$this->ops->rollBack();
            throw $error;
        }

        $messages=[];
        try {
            foreach($rows as $row){
                $created=(new \DateTimeImmutable((string)$row['created_at'],new \DateTimeZone('UTC')))->format(DATE_ATOM);
                if($row['redacted_at']!==null||$row['ciphertext']===null){
                    $messages[]=['id'=>self::uuid($row['id']),'sender_kind'=>$row['sender_kind'],'created_at'=>$created,'redacted'=>true];
                    continue;
                }
                if(!is_string($row['ciphertext'])||$row['ciphertext']===''||strlen($row['nonce'])!==12||strlen($row['auth_tag'])!==16)
                    throw new RuntimeException('Support message envelope is invalid');
                $row['customer_id']=$owner['customer_id'];$row['purpose']=$owner['purpose'];
                $payload=$this->decrypt($row);
                $messages[]=['id'=>self::uuid($row['id']),'sender_kind'=>$row['sender_kind'],'created_at'=>$created,
                    'redacted'=>false,'subject'=>$payload['subject'],'message'=>$payload['initial_message'],
                    'order_id'=>isset($payload['order_id'])&&is_string($payload['order_id'])?$payload['order_id']:null];
            }
        } catch(Throwable $error) {
            return self::result(503,'support_unavailable','Support transcript is temporarily unavailable',true);
        }
        return [200,['ticket_id'=>$ticketUuid,'messages'=>$messages,'count'=>count($messages)]];
    }
}
