<?php
declare(strict_types=1);

namespace Kuyumcu\Http;

use Kuyumcu\Identity\{Realm,SessionStore};
use PDO;
use PDOException;
use Throwable;

final class BuyerSupportService
{
    public function __construct(
        private readonly PDO $db,
        private readonly PDO $identity,
        private readonly string $prefix
    ) {
        if (!preg_match('/\A[a-z][a-z0-9_]{0,30}\z/D', $prefix)) {
            throw new \RuntimeException('Invalid database namespace');
        }
    }

    private static function randomId(): string
    {
        $bytes=random_bytes(16);
        $bytes[6]=chr((ord($bytes[6])&0x0f)|0x40);
        $bytes[8]=chr((ord($bytes[8])&0x3f)|0x80);
        return $bytes;
    }

    private static function uuid(string $bytes): string
    {
        $hex=bin2hex($bytes);
        return substr($hex,0,8).'-'.substr($hex,8,4).'-'.substr($hex,12,4).'-'.substr($hex,16,4).'-'.substr($hex,20,12);
    }

    private static function chars(string $value): int
    {
        $count=preg_match_all('/./us',$value);
        return $count===false?-1:$count;
    }

    private static function response(int $status,string $code,string $message,bool $retryable=false,?string $correlation=null): array
    {
        return [$status,['code'=>$code,'message'=>$message,'correlation_id'=>self::uuid($correlation??self::randomId()),'retryable'=>$retryable]];
    }

    private function audit(string $scope,string $actor,string $action,string $result,string $digest,?string $correlation=null): string
    {
        $correlation??=self::randomId();
        $ops=chr(96).$this->prefix.'_ops'.chr(96);
        $this->db->prepare("INSERT INTO $ops.audit_event(id,scope_ref,actor_ref,action,result,correlation,digest,at) VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(6))")
            ->execute([self::randomId(),$scope,$actor,$action,$result,$correlation,$digest]);
        return $correlation;
    }

    private function auditDenied(string $customer,string $action,string $digest): string
    {
        if($this->db->inTransaction())$this->db->rollBack();
        $this->db->beginTransaction();
        try {
            $correlation=$this->audit($customer,$customer,$action,'denied',$digest);
            $this->db->commit();
            return $correlation;
        } catch(Throwable $error) {
            if($this->db->inTransaction())$this->db->rollBack();
            throw $error;
        }
    }

    private static function uniqueFlatObjectKeys(string $raw): bool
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
            if($i<$length&&$raw[$i]===','){$i++;$skip();continue;}
            if($i<$length&&$raw[$i]==='}'){$i++;$skip();return $i===$length;}
            return false;
        }
        return false;
    }

    private function parse(string $raw): ?array
    {
        try { $data=json_decode($raw,true,8,JSON_THROW_ON_ERROR); }
        catch (\JsonException) { return null; }
        if (!is_array($data)||array_is_list($data)||!self::uniqueFlatObjectKeys($raw)) return null;
        $allowed=['purpose','subject','initial_message','order_id'];
        if (array_diff(array_keys($data),$allowed)!==[] ||
            array_diff(['purpose','subject','initial_message'],array_keys($data))!==[]) return null;
        if (!is_string($data['purpose'])||!in_array($data['purpose'],['order','payment','delivery','product','account','other'],true)||
            !is_string($data['subject'])||self::chars($data['subject'])<3||self::chars($data['subject'])>160||
            !is_string($data['initial_message'])||self::chars($data['initial_message'])<1||self::chars($data['initial_message'])>10000) return null;
        if (array_key_exists('order_id',$data)) {
            if (!is_string($data['order_id'])||
                !preg_match('/\A[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[1-8][0-9a-fA-F]{3}-[89aAbB][0-9a-fA-F]{3}-[0-9a-fA-F]{12}\z/D',$data['order_id'])) return null;
            $data['order_id']=strtolower($data['order_id']);
        }
        return $data;
    }

    private function encrypt(string $ticket,string $message,string $customer,string $purpose,string $plaintext): array
    {
        if(!function_exists('openssl_encrypt'))throw new \RuntimeException('Support encryption is unavailable');
        $provider=(string)getenv('KUYUMCU_SUPPORT_KEY_PROVIDER');
        $wrappedKey=null;
        if($provider==='local-test'){
            if(getenv('KUYUMCU_SUPPORT_ALLOW_LOCAL_TEST')!=='1')throw new \\RuntimeException('Local-test support encryption is disabled');
            $keyHex=(string)getenv('KUYUMCU_SUPPORT_ENCRYPTION_KEY_HEX');
            $refHex=(string)getenv('KUYUMCU_SUPPORT_KEY_REF_HEX');
            if(!preg_match('/\A[0-9a-f]{64}\z/D',$keyHex)||!preg_match('/\A[0-9a-f]{32}\z/D',$refHex))
                throw new \RuntimeException('Support encryption key unavailable');
            $key=hex2bin($keyHex);$keyRef=hex2bin($refHex);
            if(function_exists('sodium_memzero'))sodium_memzero($keyHex);
            unset($keyHex);
        }elseif($provider==='aws-kms'){
            $kms=new AwsKmsDataKeyProvider(
                (string)getenv('AWS_REGION'),
                (string)getenv('KUYUMCU_SUPPORT_KMS_KEY_ID'),
                (string)getenv('AWS_ACCESS_KEY_ID'),
                (string)getenv('AWS_SECRET_ACCESS_KEY'),
                (($token=getenv('AWS_SESSION_TOKEN'))!==false&&$token!=='')?(string)$token:null,
                (($endpoint=getenv('KUYUMCU_SUPPORT_KMS_ENDPOINT'))!==false&&$endpoint!=='')?(string)$endpoint:null
            );
            $material=$kms->generateDataKey([
                'ticket_id'=>bin2hex($ticket),
                'message_id'=>bin2hex($message),
                'customer_id'=>bin2hex($customer),
                'purpose'=>$purpose,
                'schema'=>'kuyumcu.support-message.v1',
            ]);
            $key=$material['plaintext_key'];unset($material['plaintext_key']);
            $keyRef=$material['key_ref'];$wrappedKey=$material['wrapped_key'];
        }else{
            throw new \RuntimeException('Production KMS key provider is not configured');
        }
        if(strlen($key)!==32||strlen($keyRef)!==16||($wrappedKey!==null&&strlen($wrappedKey)<32)) {
            if(is_string($key)&&function_exists('sodium_memzero'))sodium_memzero($key);
            throw new \RuntimeException('Support encryption key material is invalid');
        }
        $nonce=random_bytes(12);
        $aad="kuyumcu/support-message/v1\0".$ticket.$message.$customer."\0".$purpose;
        $tag='';
        try{$cipher=openssl_encrypt($plaintext,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$nonce,$tag,$aad,16);}
        finally{
            if(function_exists('sodium_memzero'))sodium_memzero($key);
            else $key=str_repeat("\0",strlen($key));
        }
        if($cipher===false||strlen($tag)!==16||$cipher==='')throw new \RuntimeException('Support encryption failed');
        return [$cipher,$nonce,$tag,$keyRef,$wrappedKey];
    }

    public function handle(array $server): array
    {
        if (strtolower(trim(explode(';',(string)($server['CONTENT_TYPE']??''))[0]))!=='application/json') {
            return self::response(415,'invalid_type','Content-Type must be application/json');
        }
        $raw=file_get_contents('php://input',false,null,0,16385);
        if ($raw===false||strlen($raw)>16384) return self::response(413,'invalid_size','Request body exceeds the limit');
        $token='';
        if (preg_match('/\ABearer ([0-9a-f]{64})\z/D',(string)($server['HTTP_AUTHORIZATION']??''),$m)) $token=$m[1];
        $principal=(new SessionStore($this->identity))->resolve($token,Realm::Customer);
        if ($principal===null) return self::response(401,'unauthorized','Authentication required');
        $key=(string)($server['HTTP_IDEMPOTENCY_KEY']??'');
        if (!preg_match('/\A[!-~]{8,128}\z/D',$key)) return self::response(400,'invalid_idempotency_key','A bounded Idempotency-Key is required');
        $input=$this->parse($raw);
        if ($input===null) return self::response(422,'invalid_request','Request does not match the buyer support contract');

        $retention=(string)getenv('KUYUMCU_SUPPORT_RETENTION_DAYS');
        if (!ctype_digit($retention)||(int)$retention<1||(int)$retention>3650) {
            return self::response(503,'support_unavailable','Support retention policy is not configured',true);
        }

        $customer=$principal->id;
        $scope=hash('sha256',"kuyumcu/idempotency/v1\0buyer-support\0".$customer,true);
        ksort($input);
        $requestHash=hash('sha256',json_encode($input,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),true);
        $quote=chr(96);
        $commerce=$quote.$this->prefix.'_commerce'.$quote;
        $ops=$quote.$this->prefix.'_ops'.$quote;
        $quotedKey=$quote.'key'.$quote;
        $ticket=self::randomId();$message=self::randomId();
        $payload=['subject'=>$input['subject'],'initial_message'=>$input['initial_message']];
        if (isset($input['order_id'])) $payload['order_id']=$input['order_id'];
        $plain=json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        [$cipher,$nonce,$tag,$keyRef,$wrappedKey]=$this->encrypt($ticket,$message,$customer,$input['purpose'],$plain);
        $retentionUntil=(new \DateTimeImmutable('now',new \DateTimeZone('UTC')))
            ->modify('+'.(int)$retention.' days')->format('Y-m-d H:i:s.u');

        $this->db->beginTransaction();
        try {
            $this->db->prepare("DELETE FROM $ops.idempotency_record WHERE scope_hash=? AND $quotedKey=? AND expires_at<=UTC_TIMESTAMP(6)")
                ->execute([$scope,$key]);
            try {
                $this->db->prepare("INSERT INTO $ops.idempotency_record(scope_hash,$quotedKey,request_hash,result_ref,state,expires_at) VALUES (?,?,?,NULL,'processing',UTC_TIMESTAMP(6)+INTERVAL 1 DAY)")
                    ->execute([$scope,$key,$requestHash]);
            } catch (PDOException $e) {
                if ((int)($e->errorInfo[1]??0)!==1062) throw $e;
                $q=$this->db->prepare("SELECT request_hash,result_ref,state FROM $ops.idempotency_record WHERE scope_hash=? AND $quotedKey=? FOR UPDATE");
                $q->execute([$scope,$key]);$old=$q->fetch(PDO::FETCH_ASSOC);
                if (!$old||!hash_equals($old['request_hash'],$requestHash)) {
                    $correlation=$this->auditDenied($customer,'buyer.support.ticket.create',$requestHash);
                    return self::response(409,'idempotency_conflict','The idempotency key was already used for a different request',false,$correlation);
                }
                if ($old['state']==='complete'&&is_string($old['result_ref'])&&strlen($old['result_ref'])===16) {
                    $correlation=$this->audit($customer,$customer,'buyer.support.ticket.replay','returned',$requestHash);
                    $this->db->commit();
                    return [200,['id'=>self::uuid($old['result_ref']),'state'=>'accepted','version'=>1,'correlation_id'=>self::uuid($correlation)]];
                }
                $correlation=$this->auditDenied($customer,'buyer.support.ticket.create',$requestHash);
                return self::response(409,'request_in_progress','The original request has not completed',false,$correlation);
            }

            if (isset($input['order_id'])) {
                $orderId=hex2bin(str_replace('-','',$input['order_id']));
                $q=$this->db->prepare("SELECT tenant_id,id,customer_id,state FROM $commerce.order_header WHERE id=? AND customer_id=? LIMIT 2 FOR UPDATE");
                $q->execute([$orderId,$customer]);
                $orders=$q->fetchAll(PDO::FETCH_ASSOC);
                if (count($orders)!==1||!is_string($orders[0]['state'])||$orders[0]['state']==='') {
                    $correlation=$this->auditDenied($customer,'buyer.support.ticket.create',$requestHash);
                    return self::response(404,'order_unavailable','The referenced order is not available to this buyer',false,$correlation);
                }
            }

            $this->db->prepare("INSERT INTO $commerce.support_ticket(id,customer_id,tenant_id,purpose,state,protected_ref) VALUES (?, ?, NULL, ?, 'open', ?)")
                ->execute([$ticket,$customer,$input['purpose'],$message]);
            $this->db->prepare("INSERT INTO $commerce.support_message(id,ticket_id,sender_kind,sender_customer_id,sender_tenant_id,sender_staff_id,sender_admin_id,ciphertext,nonce,auth_tag,key_ref,wrapped_key,created_at,retention_until,redacted_at) VALUES (?,?, 'buyer', ?,NULL,NULL,NULL,?,?,?,?,?,UTC_TIMESTAMP(6),?,NULL)")
                ->execute([$message,$ticket,$customer,$cipher,$nonce,$tag,$keyRef,$wrappedKey,$retentionUntil]);
            $this->db->prepare("INSERT INTO $ops.outbox_event(id,scope_ref,aggregate_ref,version,type,payload_ref,created_at) VALUES (?,?,?,?,?,?,UTC_TIMESTAMP(6))")
                ->execute([self::randomId(),'buyer',$ticket,1,'support.ticket.created',$message]);
            $correlation=$this->audit($customer,$customer,'buyer.support.ticket.create','created',hash('sha256',$requestHash.$ticket.$message,true));
            $update=$this->db->prepare("UPDATE $ops.idempotency_record SET result_ref=?,state='complete' WHERE scope_hash=? AND $quotedKey=? AND state='processing'");
            $update->execute([$ticket,$scope,$key]);
            if ($update->rowCount()!==1) throw new \RuntimeException('Idempotency completion failed');
            $this->db->commit();
            return [200,['id'=>self::uuid($ticket),'state'=>'accepted','version'=>1,'correlation_id'=>self::uuid($correlation)]];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
