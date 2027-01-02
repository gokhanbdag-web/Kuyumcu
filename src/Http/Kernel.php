<?php
declare(strict_types=1);
namespace Kuyumcu\Http;
use Kuyumcu\Infrastructure\Connections;
use Kuyumcu\Identity\WarehouseStockReader;
use PDO;

final class Kernel
{
    private readonly PDO $db;
    private readonly Connections $connections;
    private const EVENT='/api/v1/internal/hub/receipts';

    private static function correlationId(): string
    {
        $bytes=random_bytes(16);
        $bytes[6]=chr((ord($bytes[6])&0x0f)|0x40);
        $bytes[8]=chr((ord($bytes[8])&0x3f)|0x80);
        $hex=bin2hex($bytes);
        return substr($hex,0,8).'-'.substr($hex,8,4).'-'.substr($hex,12,4).'-'.substr($hex,16,4).'-'.substr($hex,20,12);
    }

    public function __construct(private readonly string $prefix)
    {
        $this->connections=new Connections($prefix);
        $this->db=$this->connections->http();
        $files=glob(dirname(__DIR__,2).'/database/migrations/*.sql');
        $rows=$this->db->query("SELECT name,checksum,state FROM {$prefix}_migration.history ORDER BY name")->fetchAll();
        if (count($files?:[])!==16 || count($files)!==count($rows) || basename(end($files))!=='0016_product_variant_certificate_media.sql') {
            throw new \RuntimeException('Incorrect schema');
        }
        foreach ($rows as $i=>$row) {
            if ($row['state']!=='applied'||$row['name']!==basename($files[$i])||
                $row['checksum']!==hash_file('sha256',$files[$i])) throw new \RuntimeException('Schema mismatch');
        }
    }

    private function limit(string $peer): bool
    {
        // Bounded set of IP buckets. No forwarded client header or raw IP persisted.
        $key=hash('sha256',substr(hash('sha256',$peer),0,5),true);
        $slot=intdiv(time(),60);
        $this->db->prepare('INSERT INTO http_limit(scope_hash,slot,hits) VALUES(?,?,1)
            ON DUPLICATE KEY UPDATE hits=LAST_INSERT_ID(IF(slot=VALUES(slot),LEAST(hits+1,1000000),1)),slot=VALUES(slot)')
            ->execute([$key,$slot]);
        return (int)$this->db->query('SELECT LAST_INSERT_ID()')->fetchColumn()<=60;
    }

    public function handle(array $s): array
    {
        // PHP-FPM may expose custom headers inconsistently across FastCGI pools;
        // Nginx also supplies these exact values under application-scoped params.
        if(getenv('KUYUMCU_HTTP_DIAGNOSTICS')==='1'){
            $rawHeaders=function_exists('getallheaders')?getallheaders():[];
            $nativeTimestamp=$s['HTTP_X_DEVICE_TIMESTAMP']??null;
            $aliasTimestamp=$s['KUYUMCU_DEVICE_TIMESTAMP']??null;
            $headerTimestamp=null;
            foreach($rawHeaders as $name=>$value)if(strcasecmp((string)$name,'X-Device-Timestamp')===0)$headerTimestamp=$value;
            error_log('K14 FastCGI timestamp inputs: native='.json_encode($nativeTimestamp,JSON_THROW_ON_ERROR).
                ' native_present='.(array_key_exists('HTTP_X_DEVICE_TIMESTAMP',$s)?'1':'0').
                ' alias='.json_encode($aliasTimestamp,JSON_THROW_ON_ERROR).
                ' alias_present='.(array_key_exists('KUYUMCU_DEVICE_TIMESTAMP',$s)?'1':'0').
                ' headers='.json_encode($headerTimestamp,JSON_THROW_ON_ERROR));
        }
        foreach([
            'HTTP_X_BRANCH_ID'=>'KUYUMCU_REQUEST_BRANCH',
            'HTTP_X_DEVICE_TIMESTAMP'=>'KUYUMCU_DEVICE_TIMESTAMP',
            'HTTP_X_DEVICE_PROOF'=>'KUYUMCU_DEVICE_PROOF',
            'HTTP_X_ASSET_KIND'=>'KUYUMCU_ASSET_KIND',
            'HTTP_IDEMPOTENCY_KEY'=>'KUYUMCU_IDEMPOTENCY_KEY'
        ] as $header=>$parameter){
            if(array_key_exists($parameter,$s))$s[$header]=$s[$parameter];
        }
        $path=$s['REQUEST_URI'];
        $routePath=parse_url($path,PHP_URL_PATH);
        // Query strings are not part of any v1 route contract. Reject them
        // instead of silently routing a different URI to a public endpoint.
        if (!is_string($routePath)||($path!==$routePath&&!in_array($routePath,['/api/v1/staff/products','/api/v1/public/variants'],true))) return [404,['error'=>'not_found']];
        $productRoute=$routePath==='/api/v1/staff/products';
        $variantsRoute=$routePath==='/api/v1/public/variants';
        $mediaRoute=$routePath==='/api/v1/staff/media';
        $buyerSupport=$path==='/api/v1/buyer/support/requests';
        $supportLegalHold=$path==='/api/v1/admin/support/legal-holds';
        $supportTranscript=preg_match('~\\A/api/v1/admin/support/tickets/([0-9a-f-]{36})/messages\\z~D',$path,$transcript);
        if (!$this->limit($s['REMOTE_ADDR'])) {
            header('Retry-After: '.(60-time()%60));
            if ($buyerSupport) return [429,['code'=>'rate_limited','message'=>'Too many requests','correlation_id'=>self::correlationId(),'retryable'=>true]];
            return [429,['error'=>'rate_limited']];
        }
        $stock=preg_match('~^/api/v1/staff/stock/([a-f0-9]{32})/([a-f0-9]{32})/([a-f0-9]{32})/([a-f0-9]{32})$~D',$routePath,$ids);
        $auth=preg_match('~^/api/v1/auth/(buyer|staff|admin)/(login|mfa|refresh)$~D',$routePath,$route);
        if (!$stock&&!$auth&&!$buyerSupport&&!$supportLegalHold&&!$supportTranscript&&!$productRoute&&!$mediaRoute&&!$variantsRoute&&!in_array($routePath,['/','/health',self::EVENT],true)) return [404,['error'=>'not_found']];
        $method=($auth||$buyerSupport||$supportLegalHold||$mediaRoute||$path===self::EVENT)?'POST':'GET';
        if (!$productRoute && !$mediaRoute && $s['REQUEST_METHOD']!==$method) {
            header("Allow: $method");
            if ($buyerSupport) return [405,['code'=>'method_not_allowed','message'=>'Only POST is supported','correlation_id'=>self::correlationId(),'retryable'=>false]];
            return [405,['error'=>'method_not_allowed']];
        }
        if ($productRoute||$mediaRoute) {
            if ($mediaRoute && $s['REQUEST_METHOD']!=='POST') {
                header('Allow: POST');
                return [405,['error'=>'method_not_allowed']];
            }
            if ($productRoute && !in_array($s['REQUEST_METHOD'],['GET','POST'],true)) {
                header('Allow: GET, POST');
                return [405,['error'=>'method_not_allowed']];
            }
            if ($productRoute && $s['REQUEST_METHOD']==='GET') {
                if ((int)($s['CONTENT_LENGTH']??0)>0) return [400,['error'=>'invalid_request']];
                $raw='';
            } else {
                $contentType=strtolower(trim(explode(';',(string)($s['CONTENT_TYPE']??''))[0]));
                $expectedType=$mediaRoute?'application/octet-stream':'application/json';
                if ($contentType!==$expectedType) return [415,['error'=>'invalid_type']];
                $max=$mediaRoute?20971520:65536;
                if ((int)($s['CONTENT_LENGTH']??0)>$max) return [413,['error'=>'invalid_size']];
                $raw=file_get_contents('php://input',false,null,0,$max+1);
                if (!is_string($raw)||strlen($raw)>$max) return [413,['error'=>'invalid_size']];
            }
            $principal=(new \Kuyumcu\Identity\StaffRequestProof($this->connections->httpAuth()))->verify($s,$raw);
            if ($principal===null) return [401,['error'=>'unauthorized']];
            $branchHeader=$s['HTTP_X_BRANCH_ID']??'';
            if (!is_string($branchHeader)||!preg_match('/\\\\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\\\\z/D',$branchHeader)) {
                return [401,['error'=>'unauthorized']];
            }
            $branch=hex2bin(str_replace('-','',$branchHeader));
            if (!is_string($branch)||strlen($branch)!==16) return [401,['error'=>'unauthorized']];
            if ($mediaRoute) {
                $mediaRoot=getenv('KUYUMCU_PRIVATE_MEDIA_ROOT');
                if (!is_string($mediaRoot)||$mediaRoot==='') return [503,['error'=>'unavailable']];
                try {$store=new \Kuyumcu\Media\PrivateMediaStore($mediaRoot);}
                catch (\Throwable) {return [503,['error'=>'unavailable']];}
                return (new ProductMediaUploadService(
                    $this->connections->productMediaIdentity(),
                    $this->connections->productMediaWriter(),
                    $store
                ))->handle($s,$raw,$principal,$branch);
            }
            return (new ProductService($this->connections->productService(),$this->connections->productMediaIdentity(),$this->prefix))->handle($s,$raw,$principal,$branch);
        }
        if ($variantsRoute) return (new PublicVariantReader($this->connections->publicVariantReader(),$this->prefix))->handle($path);
        if ($auth) return (new Authentication($this->connections))->handle($s,$route[1],$route[2]);
        if ($buyerSupport) return (new BuyerSupportService($this->connections->buyerSupport(),$this->connections->buyerSupportIdentity(),$this->prefix))->handle($s);
        if ($supportLegalHold) return (new SupportLegalHoldService($this->connections->supportGovernance(),$this->connections->supportGovernanceIdentity(),$this->prefix))->handle($s);
        if ($supportTranscript) return (new SupportTranscriptReader($this->connections->supportTranscriptReader(),$this->connections->supportTranscriptIdentity(),$this->prefix))->handle($s,$transcript[1]);
        if ($path===self::EVENT) return $this->receipt($s);
        if (!$stock) {
            (new WarehouseStockReader($this->connections->warehouseReader()))->checkConfiguration();
            $this->db->query("SELECT s.source_id,s.tenant_id,s.verify_key,s.active,t.id,t.status,i.source_id,i.event_id,i.tenant_id,i.digest
                FROM http_source s, {$this->prefix}_identity.tenant t, http_inbox i LIMIT 0");
            (new Authentication($this->connections))->checkConfiguration();
            return [200,['status'=>'ready','version'=>'v1']];
        }
        if (!preg_match('/^Bearer ([0-9a-f]{64})$/D',$s['HTTP_AUTHORIZATION']??'',$m)) return [401,['error'=>'unauthorized']];
        $reader=new WarehouseStockReader($this->connections->warehouseReader());
        $row=$reader->find($m[1],hex2bin($ids[1]),hex2bin($ids[2]),hex2bin($ids[3]),hex2bin($ids[4]));
        if (!$row) return [404,['error'=>'not_found']];
        return [200,['id'=>bin2hex($row['id']),'physical_qty'=>(string)$row['physical_qty'],'version'=>(string)$row['version']]];
    }

    private function receipt(array $s): array
    {
        if (strtolower($s['CONTENT_TYPE']??'')!=='application/json') return [415,['error'=>'invalid_type']];
        $raw=file_get_contents('php://input',false,null,0,4097);
        if ($raw===false||strlen($raw)>4096) return [413,['error'=>'invalid_size']];
        $source=$s['HTTP_X_SOURCE']??'';
        $time=$s['HTTP_X_EVENT_TIMESTAMP']??'';
        $sig=$s['HTTP_X_SIGNATURE']??'';
        $id=$s['HTTP_IDEMPOTENCY_KEY']??'';
        $deny=[401,['error'=>'unauthorized']];
        if (!preg_match('/^[a-f0-9]{32}$/D',$source)||!preg_match('/^[0-9]{10}$/D',$time)||
            abs(time()-(int)$time)>300||!preg_match('/^[a-f0-9]{128}$/D',$sig)||
            !preg_match('/^[a-f0-9]{32}$/D',$id)) return $deny;
        $this->db->beginTransaction();
        try {
            $q=$this->db->prepare("SELECT s.tenant_id,s.verify_key FROM http_source s
                JOIN {$this->prefix}_identity.tenant t ON t.id=s.tenant_id
                WHERE s.source_id=? AND s.active=1 AND t.status='active' FOR UPDATE");
            $q->execute([hex2bin($source)]);
            $binding=$q->fetch();
            $msg="K12-V1\nPOST\n".self::EVENT."\n$source\n$time\n$id\n".hash('sha256',$raw);
            if (!$binding||!sodium_crypto_sign_verify_detached(hex2bin($sig),$msg,$binding['verify_key'])) return $deny;
            if (!preg_match('/^\{"type":"receipt","reference":"[0-9a-f]{32}"\}$/D',$raw)) return [422,['error'=>'invalid_event']];
            $args=[hex2bin($source),hex2bin($id)];
            $digest=hash('sha256',$raw,true);
            $q=$this->db->prepare('SELECT digest,tenant_id FROM http_inbox WHERE source_id=? AND event_id=? FOR UPDATE');
            $q->execute($args);
            if ($old=$q->fetch()) {
                return $old['digest']===$digest&&$old['tenant_id']===$binding['tenant_id']
                    ?[200,['status'=>'duplicate']]:[409,['error'=>'conflict']];
            }
            $this->db->prepare('INSERT INTO http_inbox(source_id,event_id,tenant_id,digest) VALUES(?,?,?,?)')
                ->execute([...$args,$binding['tenant_id'],$digest]);
            $this->db->prepare('INSERT INTO http_outbox(source_id,event_id) VALUES(?,?)')->execute($args);
            $this->db->commit();
            return [202,['status'=>'accepted']];
        } finally {
            if ($this->db->inTransaction()) $this->db->rollBack();
        }
    }
}
