<?php
declare(strict_types=1);
namespace Kuyumcu\Http;

use Kuyumcu\Catalog\HubCatalogIdentity;
use Kuyumcu\Identity\AuthorizationGate;
use Kuyumcu\Identity\Principal;
use PDO;
use PDOException;
use JsonException;
use RuntimeException;

/**
 * Tenant-owned product registration.
 *
 * Hub variants remain read-only canonical references. Product measurements,
 * certificates and image links are tenant-scoped ERP records. Creation and
 * the idempotency receipt share one database transaction.
 */
final class ProductService
{
    private readonly string $catalog;

    public function __construct(
        private readonly PDO $db,
        private readonly PDO $authorizationDb,
        string $prefix
    ) {
        if (!preg_match('/\A[a-z][a-z0-9_]{0,30}\z/D', $prefix)) {
            throw new RuntimeException('Invalid product schema namespace');
        }
        $this->catalog=chr(96).$prefix.'_catalog'.chr(96);
    }

    private static function uuidBytes(mixed $value): ?string
    {
        if (!is_string($value) ||
            !preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/D',$value)) {
            return null;
        }
        $bytes=hex2bin(str_replace('-','',$value));
        return is_string($bytes)&&strlen($bytes)===16?$bytes:null;
    }

    private static function uuid(string $bytes): string
    {
        if(strlen($bytes)!==16)throw new RuntimeException('Invalid UUID bytes');
        $hex=bin2hex($bytes);
        return substr($hex,0,8).'-'.substr($hex,8,4).'-'.substr($hex,12,4).'-'.substr($hex,16,4).'-'.substr($hex,20,12);
    }

    private static function newId(): string
    {
        $bytes=random_bytes(16);
        $bytes[6]=chr((ord($bytes[6])&0x0f)|0x40);
        $bytes[8]=chr((ord($bytes[8])&0x3f)|0x80);
        return $bytes;
    }

    private static function duplicateKeys(string $json): bool
    {
        $stack=[];
        $length=strlen($json);
        for($i=0;$i<$length;$i++){
            $char=$json[$i];
            if($char==='"'){
                $start=$i;
                for($i++;$i<$length;$i++){
                    if($json[$i]==='\\'){$i++;continue;}
                    if($json[$i]==='"')break;
                }
                if($i>=$length)return true;
                $token=substr($json,$start,$i-$start+1);
                $next=$i+1;
                while($next<$length&&str_contains(" \t\r\n",$json[$next]))$next++;
                if($next<$length&&$json[$next]===':'&&$stack){
                    $top=count($stack)-1;
                    if(is_array($stack[$top])){
                        try{$key=json_decode($token,true,2,JSON_THROW_ON_ERROR);}
                        catch(JsonException){return true;}
                        if(!is_string($key))return true;
                        if(array_key_exists($key,$stack[$top]))return true;
                        $stack[$top][$key]=true;
                    }
                }
                continue;
            }
            if($char==='{')$stack[]=[];
            elseif($char==='[')$stack[]=null;
            elseif($char==='}'||$char===']'){
                if(!$stack)return true;
                array_pop($stack);
            }
        }
        return false;
    }

    private static function textLength(string $value): int
    {
        if(!preg_match('//u',$value))return PHP_INT_MAX;
        return function_exists('mb_strlen')?mb_strlen($value,'UTF-8'):strlen($value);
    }

    private static function validDecimal(mixed $value): bool
    {
        return is_string($value)&&preg_match('/\A(?:0|[1-9][0-9]{0,15})(?:\.[0-9]{1,8})?\z/D',$value)===1;
    }

    private static function decodeCreate(string $raw): ?array
    {
        if($raw===''||strlen($raw)>65536||self::duplicateKeys($raw))return null;
        try{$data=json_decode($raw,true,16,JSON_THROW_ON_ERROR);}
        catch(JsonException){return null;}
        if(!is_array($data)||array_is_list($data))return null;
        $required=['variant_id','local_sku','owner_kind','gross_g','gemstone_ct','other_g','purity_id','actual_milyem','media_ids','certificates'];
        $keys=array_keys($data);
        sort($keys);$expected=$required;sort($expected);
        if($keys!==$expected)return null;
        if(self::uuidBytes($data['variant_id'])===null||self::uuidBytes($data['purity_id'])===null)return null;
        if(!is_string($data['local_sku'])||trim($data['local_sku'])===''||
            self::textLength($data['local_sku'])>191||preg_match('/[\x00-\x1f\x7f]/u',$data['local_sku']))return null;
        if(!in_array($data['owner_kind'],['owned','consignment','custody','repair','raw'],true))return null;
        foreach(['gross_g','gemstone_ct','other_g'] as $field)if(!self::validDecimal($data[$field]))return null;
        if(!is_string($data['actual_milyem'])||
            preg_match('/\A(?:0|[1-9][0-9]{0,2})(?:\.[0-9]{1,4})?\z|\A1000(?:\.0{1,4})?\z/D',$data['actual_milyem'])!==1)return null;
        if(!is_array($data['media_ids'])||!array_is_list($data['media_ids'])||count($data['media_ids'])>100)return null;
        $media=[];
        foreach($data['media_ids'] as $id){
            $bytes=self::uuidBytes($id);
            if($bytes===null||isset($media[$bytes]))return null;
            $media[$bytes]=true;
        }
        if(!is_array($data['certificates'])||!array_is_list($data['certificates'])||count($data['certificates'])>100)return null;
        foreach($data['certificates'] as $certificate){
            if(!is_array($certificate)||array_is_list($certificate))return null;
            $fields=array_keys($certificate);sort($fields);
            if($fields!==['media_id','number','type_id'])return null;
            if(self::uuidBytes($certificate['type_id'])===null||self::uuidBytes($certificate['media_id'])===null||
                !is_string($certificate['number'])||trim($certificate['number'])===''||
                self::textLength($certificate['number'])>191||preg_match('/[\x00-\x1f\x7f]/u',$certificate['number']))return null;
        }
        return $data;
    }

    private function authorised(string $token,Principal $principal,string $branch,string $permission): bool
    {
        if($principal->tenant===null||strlen($principal->tenant)!==16||strlen($branch)!==16)return false;
        return (new AuthorizationGate($this->authorizationDb))->allowsStaff($token,$principal->tenant,$branch,$permission);
    }

    private function variant(string $variantId): ?array
    {
        $appAndNode=$this->db->prepare("SELECT v.hub_app_id,v.hub_category_node_id
            FROM {$this->catalog}.canonical_variant v WHERE v.id=?");
        $appAndNode->execute([$variantId]);
        $binding=$appAndNode->fetch(PDO::FETCH_ASSOC);
        if(!$binding||$binding['hub_app_id']===null||$binding['hub_category_node_id']===null)return null;
        $app=(int)$binding['hub_app_id'];
        $node=(int)$binding['hub_category_node_id'];
        try{
            $target=HubCatalogIdentity::targetApp($app);
            $central=HubCatalogIdentity::centralCategory($app,$node);
        }catch(\Throwable){return null;}
        $q=$this->db->prepare("SELECT v.id
            FROM {$this->catalog}.canonical_variant v
            JOIN {$this->catalog}.canonical_product cp ON cp.id=v.product_id AND cp.state='active'
            JOIN {$this->catalog}.hub_catalog_state hs ON hs.app_id=v.hub_app_id
                AND hs.token=v.hub_snapshot_token AND hs.phase='ready'
            JOIN {$this->catalog}.hub_catalog_snapshot snap ON snap.app_id=hs.app_id
                AND snap.token=hs.token AND snap.revision=hs.revision
            JOIN {$this->catalog}.hub_catalog_node hn ON hn.app_id=v.hub_app_id
                AND hn.token=v.hub_snapshot_token AND hn.node_id=v.hub_category_node_id
                AND hn.selectable=1 AND hn.scope_revision=v.hub_scope_revision
            JOIN {$this->catalog}.hub_catalog_identity_map im ON im.app_id=v.hub_app_id
                AND im.entity_kind='category' AND im.remote_id=v.hub_category_node_id
                AND im.owner_remote_id=0 AND im.local_id=cp.category_id AND im.central_id=?
                AND im.snapshot_token=v.hub_snapshot_token AND im.source_revision=hs.revision
                AND im.scope_revision=v.hub_scope_revision AND im.state='active'
            JOIN {$this->catalog}.category_target_projection tp ON tp.target_app_id=?
                AND tp.central_category_id=im.central_id AND tp.central_category_id=? AND tp.distribution_version=hs.revision
                AND tp.schema_version=v.hub_scope_revision AND tp.state='active'
            WHERE v.id=?");
        $q->execute([$target,$central,$central,$variantId]);
        return $q->fetch(PDO::FETCH_ASSOC)?:null;
    }

    private function asset(string $tenant,string $id,string $kind,bool $forCertificate=false): bool
    {
        $q=$this->db->prepare("SELECT asset_kind,access_state FROM tenant_media_asset WHERE tenant_id=? AND id=?");
        $q->execute([$tenant,$id]);
        $row=$q->fetch(PDO::FETCH_ASSOC);
        if(!$row||$row['asset_kind']!==$kind)return false;
        return $forCertificate?$row['access_state']==='private':in_array($row['access_state'],['private','pending_review'],true);
    }

    private function create(array $server,string $raw,Principal $principal,string $branch,string $token): array
    {
        $data=self::decodeCreate($raw);
        if($data===null)return [422,['error'=>'invalid_request']];
        $key=$server['HTTP_IDEMPOTENCY_KEY']??'';
        if(!is_string($key)||!preg_match('/\A[A-Za-z0-9._:-]{8,128}\z/D',$key))return [422,['error'=>'invalid_idempotency_key']];
        $tenant=$principal->tenant;
        $staff=$principal->id;
        $keyHash=hash('sha256',$key,true);
        $requestHash=hash('sha256',$raw,true);
        $productId=self::newId();
        $measurementId=self::newId();
        $correlation=self::uuid(self::newId());
        $receipt=['id'=>self::uuid($productId),'state'=>'created','version'=>1,'correlation_id'=>$correlation];

        $this->db->beginTransaction();
        try{
            if(!$this->authorised($token,$principal,$branch,'product.write')){
                $this->db->rollBack();
                return [403,['error'=>'forbidden']];
            }
            try{
                $insert=$this->db->prepare("INSERT INTO product_request
                    (tenant_id,branch_id,staff_id,idempotency_key_hash,request_hash,state,product_id,response_json,created_at)
                    VALUES (?,?,?,?,?,'processing',NULL,NULL,UTC_TIMESTAMP(6))");
                $insert->execute([$tenant,$branch,$staff,$keyHash,$requestHash]);
            }catch(PDOException $error){
                if(($error->errorInfo[1]??0)!==1062)throw $error;
                $old=$this->db->prepare("SELECT request_hash,state,response_json FROM product_request
                    WHERE tenant_id=? AND branch_id=? AND staff_id=? AND idempotency_key_hash=? FOR UPDATE");
                $old->execute([$tenant,$branch,$staff,$keyHash]);
                $prior=$old->fetch(PDO::FETCH_ASSOC);
                $this->db->rollBack();
                if(!$prior)return [409,['error'=>'conflict']];
                if(!hash_equals($prior['request_hash'],$requestHash))return [409,['error'=>'idempotency_conflict']];
                if($prior['state']!=='completed'||!is_string($prior['response_json']))return [503,['error'=>'unavailable']];
                try{$saved=json_decode($prior['response_json'],true,8,JSON_THROW_ON_ERROR);}
                catch(JsonException){return [503,['error'=>'unavailable']];}
                return is_array($saved)?[200,$saved]:[503,['error'=>'unavailable']];
            }

            $variant=self::uuidBytes($data['variant_id']);
            $purity=self::uuidBytes($data['purity_id']);
            if($variant===null||!$this->variant($variant)){
                $this->db->rollBack();
                return [404,['error'=>'variant_not_found']];
            }
            $q=$this->db->prepare("SELECT id FROM {$this->catalog}.purity WHERE id=?");
            $q->execute([$purity]);
            if(!$q->fetchColumn()){
                $this->db->rollBack();
                return [422,['error'=>'invalid_purity']];
            }

            foreach($data['media_ids'] as $id){
                if(!$this->asset($tenant,self::uuidBytes($id),'product_image')){
                    $this->db->rollBack();
                    return [404,['error'=>'media_not_found']];
                }
            }
            foreach($data['certificates'] as $certificate){
                $type=self::uuidBytes($certificate['type_id']);
                $media=self::uuidBytes($certificate['media_id']);
                $typeQuery=$this->db->prepare("SELECT id FROM {$this->catalog}.certificate_type WHERE id=?");
                $typeQuery->execute([$type]);
                if(!$typeQuery->fetchColumn()){
                    $this->db->rollBack();
                    return [422,['error'=>'invalid_certificate_type']];
                }
                if(!$this->asset($tenant,$media,'certificate',true)){
                    $this->db->rollBack();
                    return [404,['error'=>'certificate_media_not_found']];
                }
            }

            $this->db->prepare("INSERT INTO product
                (tenant_id,id,variant_id,local_sku,owner_kind,eligibility,version)
                VALUES (?,?,?,?,?,'pending',1)")
                ->execute([$tenant,$productId,$variant,$data['local_sku'],$data['owner_kind']]);

            $measurement=$this->db->prepare("INSERT INTO product_measurement
                (tenant_id,id,product_id,gross_g,gemstone_ct,other_g,net_g,purity_id,actual_milyem,measured_at)
                VALUES (?,?,?,?,?,?,CAST(CAST(? AS DECIMAL(24,8))-CAST(? AS DECIMAL(24,8))*0.2-CAST(? AS DECIMAL(24,8)) AS DECIMAL(24,8)),?,?,UTC_TIMESTAMP(6))");
            $measurement->execute([
                $tenant,$measurementId,$productId,
                $data['gross_g'],$data['gemstone_ct'],$data['other_g'],
                $data['gross_g'],$data['gemstone_ct'],$data['other_g'],
                $purity,$data['actual_milyem']
            ]);

            $mediaInsert=$this->db->prepare('INSERT INTO product_media(tenant_id,product_id,media_id,sort_no) VALUES(?,?,?,?)');
            foreach($data['media_ids'] as $index=>$id){
                $mediaInsert->execute([$tenant,$productId,self::uuidBytes($id),$index]);
            }
            $certificateInsert=$this->db->prepare("INSERT INTO product_certificate
                (tenant_id,id,product_id,type_id,number,secure_asset_ref) VALUES(?,?,?,?,?,?)");
            foreach($data['certificates'] as $certificate){
                $certificateInsert->execute([
                    $tenant,self::newId(),$productId,self::uuidBytes($certificate['type_id']),
                    $certificate['number'],self::uuidBytes($certificate['media_id'])
                ]);
            }

            $update=$this->db->prepare("UPDATE product_request SET state='completed',product_id=?,response_json=?
                WHERE tenant_id=? AND branch_id=? AND staff_id=? AND idempotency_key_hash=? AND state='processing'");
            $update->execute([$productId,json_encode($receipt,JSON_THROW_ON_ERROR),$tenant,$branch,$staff,$keyHash]);
            if($update->rowCount()!==1)throw new RuntimeException('Product request receipt was not completed');
            $this->db->commit();
            return [200,$receipt];
        }catch(PDOException $error){
            if($this->db->inTransaction())$this->db->rollBack();
            $code=(int)($error->errorInfo[1]??0);
            if($code===1062)return [409,['error'=>'conflict']];
            if(in_array($code,[1451,1452,3819],true))return [422,['error'=>'domain_rejected']];
            return [503,['error'=>'unavailable']];
        }catch(\Throwable){
            if($this->db->inTransaction())$this->db->rollBack();
            return [503,['error'=>'unavailable']];
        }
    }

    private function list(array $server,Principal $principal,string $branch,string $token): array
    {
        if(!$this->authorised($token,$principal,$branch,'product.read'))return [403,['error'=>'forbidden']];
        $uri=$server['REQUEST_URI']??'';
        $query=parse_url($uri,PHP_URL_QUERY);
        $params=[];
        if(is_string($query)&&$query!==''){
            foreach(explode('&',$query) as $pair){
                if($pair==='')return [400,['error'=>'invalid_query']];
                [$name,$value]=array_pad(explode('=',$pair,2),2,'');
                $name=urldecode($name);$value=urldecode($value);
                if(!in_array($name,['cursor','limit'],true)||array_key_exists($name,$params))return [400,['error'=>'invalid_query']];
                $params[$name]=$value;
            }
        }
        $limit=30;
        if(isset($params['limit'])){
            if(!preg_match('/\A[0-9]{1,3}\z/D',$params['limit']))return [400,['error'=>'invalid_limit']];
            $limit=(int)$params['limit'];
            if($limit<1||$limit>100)return [400,['error'=>'invalid_limit']];
        }
        $after=null;
        if(isset($params['cursor'])){
            $cursor=$params['cursor'];
            if(!preg_match('/\A[A-Za-z0-9_-]{22}\z/D',$cursor))return [400,['error'=>'invalid_cursor']];
            $decoded=base64_decode(strtr($cursor,'-_','+/').'==',true);
            if(!is_string($decoded)||strlen($decoded)!==16||rtrim(strtr(base64_encode($decoded),'+/','-_'),'=')!==$cursor)return [400,['error'=>'invalid_cursor']];
            $after=$decoded;
        }
        $sql="SELECT p.id,p.variant_id,p.local_sku,p.eligibility,p.version,m.net_g,m.actual_milyem
            FROM product p
            JOIN product_measurement m ON m.tenant_id=p.tenant_id AND m.product_id=p.id
                AND m.id=(SELECT m2.id FROM product_measurement m2
                    WHERE m2.tenant_id=p.tenant_id AND m2.product_id=p.id
                    ORDER BY m2.measured_at DESC,m2.id DESC LIMIT 1)
            WHERE p.tenant_id=?".($after!==null?' AND p.id>?':'')."
            ORDER BY p.id LIMIT ".($limit+1);
        $q=$this->db->prepare($sql);
        $q->execute($after!==null?[$principal->tenant,$after]:[$principal->tenant]);
        $rows=$q->fetchAll(PDO::FETCH_ASSOC);
        $more=count($rows)>$limit;
        if($more)array_pop($rows);
        $items=[];
        foreach($rows as $row){
            $version=(int)$row['version'];
            if($version<1||$version>9007199254740991)return [503,['error'=>'unavailable']];
            $items[]=[
                'id'=>self::uuid($row['id']),
                'variant_id'=>self::uuid($row['variant_id']),
                'local_sku'=>$row['local_sku'],
                'eligibility'=>$row['eligibility'],
                'version'=>$version,
                'net_g'=>(string)$row['net_g'],
                'actual_milyem'=>(string)$row['actual_milyem']
            ];
        }
        $next=null;
        if($more&&$rows){
            $last=$rows[count($rows)-1]['id'];
            $next=rtrim(strtr(base64_encode($last),'+/','-_'),'=');
        }
        return [200,['items'=>$items,'next_cursor'=>$next]];
    }

    public function handle(array $server,string $raw,Principal $principal,string $branch): array
    {
        $token=$server['HTTP_AUTHORIZATION']??'';
        if(!is_string($token)||!preg_match('/\ABearer ([0-9a-f]{64})\z/D',$token,$match))return [401,['error'=>'unauthorized']];
        if(($server['REQUEST_METHOD']??'')==='GET')return $this->list($server,$principal,$branch,$match[1]);
        if(($server['REQUEST_METHOD']??'')==='POST')return $this->create($server,$raw,$principal,$branch,$match[1]);
        return [405,['error'=>'method_not_allowed']];
    }
}
