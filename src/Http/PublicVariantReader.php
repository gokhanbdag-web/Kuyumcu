<?php
declare(strict_types=1);
namespace Kuyumcu\Http;

use Kuyumcu\Catalog\HubCatalogIdentity;
use PDO;
use RuntimeException;

/** Read-only listing of canonical variants whose signed Hub scope is still active. */
final class PublicVariantReader
{
    private readonly string $catalog;

    public function __construct(private readonly PDO $db,string $prefix)
    {
        if(!preg_match('/\A[a-z][a-z0-9_]{0,30}\z/D',$prefix))throw new RuntimeException('Invalid catalog namespace');
        $this->catalog=chr(96).$prefix.'_catalog'.chr(96);
    }

    private static function uuid(string $bytes): string
    {
        if(strlen($bytes)!==16)throw new RuntimeException('Invalid variant identity');
        $hex=bin2hex($bytes);
        return substr($hex,0,8).'-'.substr($hex,8,4).'-'.substr($hex,12,4).'-'.substr($hex,16,4).'-'.substr($hex,20,12);
    }

    public function handle(string $requestUri): array
    {
        $parts=parse_url($requestUri);
        if(!is_array($parts)||($parts['path']??null)!=='/api/v1/public/variants')return [404,['error'=>'not_found']];
        $params=[];
        $query=$parts['query']??'';
        if($query!==''){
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
            if(!is_string($decoded)||strlen($decoded)!==16||
                rtrim(strtr(base64_encode($decoded),'+/','-_'),'=')!==$cursor)return [400,['error'=>'invalid_cursor']];
            $after=$decoded;
        }

        // Parse every required projection dependency even when no Hub snapshot is ready.
        $this->db->query("SELECT v.id,cp.category_id,cp.sku,cp.display_name,v.version,
                hs.app_id,snap.token,hn.node_id,im.local_id,im.central_id,
                tp.target_app_id,tp.distribution_version,tp.schema_version
            FROM {$this->catalog}.canonical_variant v
            JOIN {$this->catalog}.canonical_product cp ON cp.id=v.product_id
            JOIN {$this->catalog}.hub_catalog_state hs ON hs.app_id=v.hub_app_id
            JOIN {$this->catalog}.hub_catalog_snapshot snap ON snap.app_id=hs.app_id AND snap.token=hs.token
            JOIN {$this->catalog}.hub_catalog_node hn ON hn.app_id=v.hub_app_id AND hn.token=v.hub_snapshot_token
            JOIN {$this->catalog}.hub_catalog_identity_map im ON im.app_id=v.hub_app_id
            JOIN {$this->catalog}.category_target_projection tp ON tp.central_category_id=im.central_id
            LIMIT 0");
        $apps=$this->db->query("SELECT app_id FROM {$this->catalog}.hub_catalog_state WHERE phase='ready'")->fetchAll(PDO::FETCH_COLUMN);
        $terms=[];$appBindings=[];
        foreach(array_unique($apps) as $appValue){
            $app=(int)$appValue;
            if($app<=0)continue;
            try{$target=HubCatalogIdentity::targetApp($app);}catch(\Throwable){continue;}
            $terms[]='(v.hub_app_id=? AND tp.target_app_id=?)';
            $appBindings[]=$app;
            $appBindings[]=$target;
        }
        if(!$terms)return [200,['items'=>[],'next_cursor'=>null]];

        $items=[];$scanAfter=$after;$exhausted=false;$batches=0;
        $batchSize=max(250,$limit+1);
        $appFilter=implode(' OR ',$terms);
        $sql="SELECT v.id,v.hub_app_id,v.hub_category_node_id,im.central_id,tp.target_app_id,
                cp.category_id,cp.sku,COALESCE(NULLIF(cp.display_name,''),cp.sku) AS name,v.version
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
                AND im.owner_remote_id=0 AND im.local_id=cp.category_id
                AND im.snapshot_token=v.hub_snapshot_token AND im.source_revision=hs.revision
                AND im.scope_revision=v.hub_scope_revision AND im.state='active'
            JOIN {$this->catalog}.category_target_projection tp ON tp.central_category_id=im.central_id
                AND tp.distribution_version=hs.revision AND tp.schema_version=v.hub_scope_revision
                AND tp.state='active' AND ($appFilter)
            WHERE v.hub_app_id IS NOT NULL AND v.hub_category_node_id IS NOT NULL
                AND (? IS NULL OR v.id>?)
            ORDER BY v.id LIMIT ".$batchSize;

        while(count($items)<=$limit&&$batches<20){
            $query=$this->db->prepare($sql);
            $bindings=[...$appBindings,$scanAfter,$scanAfter];
            $query->execute($bindings);
            $rows=$query->fetchAll(PDO::FETCH_ASSOC);
            if(!$rows){$exhausted=true;break;}
            $scanAfter=$rows[count($rows)-1]['id'];
            $batches++;
            foreach($rows as $row){
                try{
                    $app=(int)$row['hub_app_id'];$node=(int)$row['hub_category_node_id'];
                    if(!hash_equals(HubCatalogIdentity::targetApp($app),$row['target_app_id'])||
                        !hash_equals(HubCatalogIdentity::centralCategory($app,$node),$row['central_id']))continue;
                }catch(\Throwable){continue;}
                $version=(int)$row['version'];
                if($version<1||$version>9007199254740991)continue;
                $items[]=[
                    '_id'=>$row['id'],
                    'id'=>self::uuid($row['id']),
                    'category_id'=>self::uuid($row['category_id']),
                    'sku'=>(string)$row['sku'],
                    'name'=>(string)$row['name'],
                    'version'=>$version
                ];
                if(count($items)>$limit)break;
            }
            if(count($rows)<$batchSize){$exhausted=true;break;}
            if(count($items)>$limit)break;
        }
        $hasMore=count($items)>$limit;
        if($hasMore)array_pop($items);
        $next=null;
        if($hasMore&&$items){
            $last=$items[count($items)-1]['_id'];
            $next=rtrim(strtr(base64_encode($last),'+/','-_'),'=');
        }elseif(!$exhausted&&$scanAfter!==null){
            $next=rtrim(strtr(base64_encode($scanAfter),'+/','-_'),'=');
        }
        foreach($items as &$item)unset($item['_id']);
        unset($item);
        return [200,['items'=>$items,'next_cursor'=>$next]];
    }
}
