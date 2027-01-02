<?php
declare(strict_types=1);
namespace Kuyumcu\Catalog;

use PDO;
use RuntimeException;

/**
 * Materializes the signed K13 snapshot as a read-only local taxonomy projection.
 * The Hub remains the sole category/attribute author; this class never writes upstream.
 */
final class CatalogProjectionWriter
{
    public function __construct(private readonly PDO $db,private readonly int $app)
    {
        if($app<=0)throw new RuntimeException('Invalid catalog target');
    }

    private function query(string $sql,array $params=[]): \PDOStatement
    {
        $q=$this->db->prepare($sql);
        $q->execute($params);
        return $q;
    }

    private static function positive(mixed $value): int
    {
        if((!is_int($value)&&!(is_string($value)&&ctype_digit($value)))||(int)$value<=0){
            throw new RuntimeException('Invalid positive Hub identifier');
        }
        return (int)$value;
    }

    private static function title(mixed $value): string
    {
        if(!is_string($value)||trim($value)===''||strlen($value)>764||
            preg_match('/[\\x00-\\x1f\\x7f]/',$value)||preg_match_all('/./us',$value)>191){
            throw new RuntimeException('Invalid projected catalog title');
        }
        return $value;
    }

    private static function depth(int $id,array $nodes,array &$memo,array &$visiting): int
    {
        if(isset($memo[$id]))return $memo[$id];
        if(isset($visiting[$id])||!isset($nodes[$id]))throw new RuntimeException('Invalid or cyclic Hub category hierarchy');
        $visiting[$id]=true;
        $parent=$nodes[$id]['parent_id'];
        $depth=$parent===null?0:self::depth($parent,$nodes,$memo,$visiting)+1;
        unset($visiting[$id]);
        return $memo[$id]=$depth;
    }

    private function mapping(
        string $kind,int $remote,int $owner,string $local,?string $central,string $token,
        int $release,?int $scope,string $state
    ): void {
        $q=$this->query('SELECT local_id,central_id FROM hub_catalog_identity_map
            WHERE app_id=? AND entity_kind=? AND remote_id=? AND owner_remote_id=? FOR UPDATE',
            [$this->app,$kind,$remote,$owner]);
        $old=$q->fetch(PDO::FETCH_ASSOC);
        if($old){
            if($old['local_id']!==$local||$old['central_id']!==$central){
                throw new RuntimeException('Hub identifier-to-UUID mapping changed');
            }
            $this->query('UPDATE hub_catalog_identity_map SET snapshot_token=?,source_revision=?,scope_revision=?,state=?
                WHERE app_id=? AND entity_kind=? AND remote_id=? AND owner_remote_id=?',
                [$token,$release,$scope,$state,$this->app,$kind,$remote,$owner]);
            return;
        }
        $this->query('INSERT INTO hub_catalog_identity_map
            (app_id,entity_kind,remote_id,owner_remote_id,local_id,central_id,snapshot_token,source_revision,scope_revision,state)
            VALUES (?,?,?,?,?,?,?,?,?,?)',
            [$this->app,$kind,$remote,$owner,$local,$central,$token,$release,$scope,$state]);
    }

    private function category(string $id,?string $parent,string $code,string $name,int $version,string $state): void
    {
        $q=$this->query('SELECT id FROM category WHERE code=? FOR UPDATE',[$code]);
        $byCode=$q->fetchColumn();
        if($byCode!==false&&$byCode!==$id)throw new RuntimeException('Hub category code collision');
        $q=$this->query('SELECT code FROM category WHERE id=? FOR UPDATE',[$id]);
        $byId=$q->fetchColumn();
        if($byId!==false&&$byId!==$code)throw new RuntimeException('Hub category UUID collision');
        if($byId===false){
            $this->query('INSERT INTO category(id,parent_id,code,name,version,state) VALUES (?,?,?,?,?,?)',
                [$id,$parent,$code,$name,$version,$state]);
        }else{
            $this->query('UPDATE category SET parent_id=?,name=?,version=?,state=? WHERE id=?',
                [$parent,$name,$version,$state,$id]);
        }
    }

    private function attribute(string $id,string $code,string $name,string $kind,int $version): void
    {
        $q=$this->query('SELECT id FROM attribute WHERE code=? FOR UPDATE',[$code]);
        $byCode=$q->fetchColumn();
        if($byCode!==false&&$byCode!==$id)throw new RuntimeException('Hub attribute code collision');
        $q=$this->query('SELECT code FROM attribute WHERE id=? FOR UPDATE',[$id]);
        $byId=$q->fetchColumn();
        if($byId!==false&&$byId!==$code)throw new RuntimeException('Hub attribute UUID collision');
        if($byId===false){
            $this->query('INSERT INTO attribute(id,code,datatype,unit,version) VALUES (?,?,?,?,?)',
                [$id,$code,$kind,'',$version]);
        }else{
            $this->query('UPDATE attribute SET datatype=?,unit=?,version=? WHERE id=?',
                [$kind,'',$version,$id]);
        }
    }

    private function value(string $id,string $attribute,string $code,string $display): void
    {
        $q=$this->query('SELECT id FROM attribute_value WHERE attribute_id=? AND code=? FOR UPDATE',[$attribute,$code]);
        $byCode=$q->fetchColumn();
        if($byCode!==false&&$byCode!==$id)throw new RuntimeException('Hub option code collision');
        $q=$this->query('SELECT attribute_id,code FROM attribute_value WHERE id=? FOR UPDATE',[$id]);
        $byId=$q->fetch(PDO::FETCH_ASSOC);
        if($byId&&($byId['attribute_id']!==$attribute||$byId['code']!==$code)){
            throw new RuntimeException('Hub option UUID collision');
        }
        if(!$byId){
            $this->query('INSERT INTO attribute_value(id,attribute_id,code,display) VALUES (?,?,?,?)',
                [$id,$attribute,$code,$display]);
        }else{
            $this->query('UPDATE attribute_value SET display=? WHERE id=?',[$display,$id]);
        }
    }

    /** Must run inside the same local transaction that persists the signed K13 snapshot. */
    public function project(array $manifest): void
    {
        if(!$this->db->inTransaction())throw new RuntimeException('Catalog projection requires the snapshot transaction');
        if(($manifest['target_app_id']??null)!==$this->app||
            !is_int($manifest['target_app_revision']??null)||$manifest['target_app_revision']<=0||
            !is_string($manifest['snapshot_token']??null)||
            preg_match('/\A[a-f0-9]{64}\z/D',$manifest['snapshot_token'])!==1){
            throw new RuntimeException('Invalid projection manifest');
        }
        $token=$manifest['snapshot_token'];
        $state=$this->query('SELECT phase FROM hub_catalog_state WHERE app_id=? FOR UPDATE',[$this->app])->fetchColumn();
        if($state!=='syncing')throw new RuntimeException('Hub catalog is not in its sync transaction');
        $saved=$this->query('SELECT revision,manifest FROM hub_catalog_snapshot WHERE app_id=? AND token=?',
            [$this->app,$token])->fetch(PDO::FETCH_ASSOC);
        if(!$saved||(int)$saved['revision']!==$manifest['target_app_revision']||
            json_decode($saved['manifest'],true,32,JSON_THROW_ON_ERROR)!==$manifest){
            throw new RuntimeException('Projection snapshot is not the persisted signed manifest');
        }

        $this->query("UPDATE hub_catalog_identity_map SET state='withdrawn'
            WHERE app_id=? AND entity_kind='category' AND snapshot_token<>?",[$this->app,$token]);
        $this->query("UPDATE hub_catalog_identity_map SET state='withdrawn'
            WHERE app_id=? AND entity_kind IN ('attribute','option') AND snapshot_token<>?",[$this->app,$token]);
        $target=HubCatalogIdentity::targetApp($this->app);
        $this->query("UPDATE category_target_projection SET state='withdrawn' WHERE target_app_id=?",[$target]);
        $this->query("UPDATE category c JOIN hub_catalog_identity_map m ON m.local_id=c.id
            SET c.state='withdrawn' WHERE m.app_id=? AND m.entity_kind='category' AND m.state='withdrawn'",
            [$this->app]);

        $q=$this->query('SELECT node_id,parent_id,title,release_id,selectable,scope_revision
            FROM hub_catalog_node WHERE app_id=? AND token=? ORDER BY node_id',[$this->app,$token]);
        $nodes=[];
        while($row=$q->fetch(PDO::FETCH_ASSOC)){
            $id=self::positive($row['node_id']);
            if(array_key_exists($id,$nodes))throw new RuntimeException('Duplicate Hub category');
            $parent=$row['parent_id']===null?null:self::positive($row['parent_id']);
            $selectable=(int)$row['selectable'];
            if(!in_array($selectable,[0,1],true))throw new RuntimeException('Invalid Hub selectable flag');
            $scope=$row['scope_revision']===null?null:self::positive($row['scope_revision']);
            if($scope!==null&&$selectable!==1)throw new RuntimeException('Non-selectable category has a scope');
            $nodes[$id]=[
                'parent_id'=>$parent,
                'title'=>self::title($row['title']),
                'release'=>self::positive($row['release_id']),
                'selectable'=>$selectable===1,
                'scope'=>$scope
            ];
        }
        if(count($nodes)!==$manifest['node_count'])throw new RuntimeException('Projected hierarchy count mismatch');
        $memo=[];$visiting=[];
        foreach(array_keys($nodes) as $id)self::depth($id,$nodes,$memo,$visiting);
        $ordered=array_keys($nodes);
        usort($ordered,static fn(int $a,int $b):int=>[$memo[$a],$a]<=>[$memo[$b],$b]);
        $localCategories=[];$centralCategories=[];
        foreach($ordered as $remote){
            $node=$nodes[$remote];
            $local=HubCatalogIdentity::local($this->app,'category',$remote);
            $central=HubCatalogIdentity::centralCategory($this->app,$remote);
            $parentLocal=$node['parent_id']===null?null:($localCategories[$node['parent_id']]??null);
            if($node['parent_id']!==null&&$parentLocal===null)throw new RuntimeException('Hub parent missing from projection');
            $state=$node['scope']===null?'structural':'active';
            $this->mapping('category',$remote,0,$local,$central,$token,$node['release'],$node['scope'],$state);
            $code='hub:'.$this->app.':category:'.$remote;
            $this->category($local,$parentLocal,$code,$node['title'],$node['release'],$state);
            $localCategories[$remote]=$local;
            $centralCategories[$remote]=$central;
        }

        $selected=array_filter($nodes,static fn(array $node):bool=>$node['scope']!==null);
        if(count($selected)!==$manifest['selected_count'])throw new RuntimeException('Selected category count mismatch');
        foreach($ordered as $remote){
            $node=$nodes[$remote];
            $parentCentral=$node['parent_id']===null?null:($centralCategories[$node['parent_id']]??null);
            if($node['parent_id']!==null&&$parentCentral===null)throw new RuntimeException('Hub central parent missing');
            $state=$node['scope']===null?'structural':'active';
            $schemaVersion=$node['scope']??0;
            $this->query('INSERT INTO category_target_projection
                (target_app_id,central_category_id,parent_central_id,local_category_id,distribution_version,schema_version,digest,state)
                VALUES (?,?,?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE parent_central_id=VALUES(parent_central_id),
                local_category_id=VALUES(local_category_id),distribution_version=VALUES(distribution_version),
                schema_version=VALUES(schema_version),digest=VALUES(digest),state=VALUES(state)',
                [$target,$centralCategories[$remote],$parentCentral,$localCategories[$remote],
                    $manifest['target_app_revision'],$schemaVersion,hex2bin($token),$state]);
        }

        $this->query('DELETE ca FROM category_attribute ca
            JOIN hub_catalog_identity_map m ON m.local_id=ca.attribute_id
            WHERE m.app_id=? AND m.entity_kind=\'attribute\'',[$this->app]);

        $fieldQuery=$this->query('SELECT node_id,field_id,title,kind,release_id,mandatory,variation
            FROM hub_catalog_field WHERE app_id=? AND token=? ORDER BY node_id,field_id',[$this->app,$token]);
        $fields=[];$fieldByRemote=[];
        while($row=$fieldQuery->fetch(PDO::FETCH_ASSOC)){
            $node=self::positive($row['node_id']);$remote=self::positive($row['field_id']);
            if(!isset($nodes[$node])||$nodes[$node]['scope']===null)throw new RuntimeException('Field is outside a selected category');
            $kind=$row['kind'];
            if(!in_array($kind,['text','enum'],true))throw new RuntimeException('Unsupported Hub attribute kind');
            $mandatory=(int)$row['mandatory'];$variation=(int)$row['variation'];
            if(!in_array($mandatory,[0,1],true)||!in_array($variation,[0,1],true)||($variation===1&&$kind!=='enum'))
                throw new RuntimeException('Invalid Hub attribute flags');
            $title=self::title($row['title']);$release=self::positive($row['release_id']);
            $definition=[$title,$kind,$release];
            if(isset($fieldByRemote[$remote])&&$fieldByRemote[$remote]['definition']!==$definition)
                throw new RuntimeException('Conflicting global Hub attribute definition');
            $local=HubCatalogIdentity::local($this->app,'attribute',$remote);
            $this->mapping('attribute',$remote,0,$local,null,$token,$release,null,'active');
            $this->attribute($local,'hub:'.$this->app.':attribute:'.$remote,$title,$kind,$release);
            $fieldByRemote[$remote]=['id'=>$local,'kind'=>$kind,'definition'=>$definition];
            $fields[]=[$node,$remote,$local,$mandatory,$title,$kind,$release];
            $this->query('INSERT INTO category_attribute(category_id,attribute_id,required,order_no)
                VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE required=VALUES(required),order_no=VALUES(order_no)',
                [$localCategories[$node],$local,$mandatory,$remote]);
        }
        if(count($fields)!==$manifest['attribute_count'])throw new RuntimeException('Projected field count mismatch');

        $optionQuery=$this->query('SELECT node_id,field_id,option_id,title,release_id
            FROM hub_catalog_option WHERE app_id=? AND token=? ORDER BY node_id,field_id,option_id',
            [$this->app,$token]);
        $options=0;$optionDefinitions=[];
        while($row=$optionQuery->fetch(PDO::FETCH_ASSOC)){
            $node=self::positive($row['node_id']);$field=self::positive($row['field_id']);$remote=self::positive($row['option_id']);
            if(!isset($nodes[$node])||$nodes[$node]['scope']===null||!isset($fieldByRemote[$field])||$fieldByRemote[$field]['kind']!=='enum')
                throw new RuntimeException('Hub option is outside an enum field');
            $title=self::title($row['title']);$release=self::positive($row['release_id']);
            $definition=[$title,$release];
            $key=$field.':'.$remote;
            if(isset($optionDefinitions[$key])&&$optionDefinitions[$key]!==$definition)
                throw new RuntimeException('Conflicting global Hub option definition');
            $optionDefinitions[$key]=$definition;
            $local=HubCatalogIdentity::local($this->app,'option',$remote,$field);
            $this->mapping('option',$remote,$field,$local,null,$token,$release,null,'active');
            $this->value($local,$fieldByRemote[$field]['id'],
                'hub:'.$this->app.':field:'.$field.':option:'.$remote,$title);
            $options++;
        }
        if($options!==$manifest['value_count'])throw new RuntimeException('Projected option count mismatch');
    }
}
