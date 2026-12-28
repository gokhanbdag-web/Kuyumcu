<?php
declare(strict_types=1);
namespace Kuyumcu\Catalog;

use KodPazar\Modules\HubCatalogSnapshot as Snapshot;
use PDO;
use RuntimeException;

/** Rebuild the SDK fingerprint from persisted values, including the order of each ancestor path. */
final class CatalogVerifier
{
    public static function verify(PDO $db,array $manifest): void
    {
        $app=$manifest['target_app_id'];
        $token=$manifest['snapshot_token'];
        $hash=Snapshot::begin($app,$manifest['target_app_revision']);
        $query=$db->prepare('SELECT node_id,parent_id,title,selectable,release_id,scope_revision
            FROM hub_catalog_node WHERE app_id=? AND token=? ORDER BY node_id');
        $query->execute([$app,$token]);
        $nodes=[];$selections=[];
        while($row=$query->fetch(PDO::FETCH_ASSOC)){
            $id=(int)$row['node_id'];
            $nodes[$id]=['id'=>$id,'parent_id'=>$row['parent_id']===null?null:(int)$row['parent_id'],
                'name'=>$row['title'],'selectable'=>(bool)$row['selectable'],'release_id'=>(int)$row['release_id']];
            if($row['scope_revision']!==null)$selections[$id]=(int)$row['scope_revision'];
        }
        if(count($nodes)!==$manifest['node_count']||count($selections)!==$manifest['selected_count'])
            throw new RuntimeException('Incomplete stored hierarchy');
        foreach($selections as $id=>$scope){
            $path=[];$cursor=$id;
            while($cursor!==null){
                if(!isset($nodes[$cursor])||count($path)>=64)throw new RuntimeException('Invalid stored path');
                $path[]=$nodes[$cursor];
                $cursor=$nodes[$cursor]['parent_id'];
            }
            Snapshot::add($hash,['selection',$id,$scope,array_reverse($path)]);
        }
        $query=$db->prepare('SELECT f.node_id,f.field_id,f.title,f.kind,f.release_id,f.mandatory,f.variation,
            v.option_id,v.title option_title,v.release_id option_release
            FROM hub_catalog_field f LEFT JOIN hub_catalog_option v USING(app_id,token,node_id,field_id)
            WHERE f.app_id=? AND f.token=? ORDER BY f.node_id,f.field_id,v.option_id');
        $query->execute([$app,$token]);
        $row=$query->fetch(PDO::FETCH_ASSOC);
        $fields=0;$values=0;
        foreach($nodes as $id=>$node){
            $context=Snapshot::node($id);
            $last=null;
            while($row!==false&&(int)$row['node_id']===$id){
                $field=(int)$row['field_id'];
                if($last!==$field){$fields++;$last=$field;}
                $line=[$field,$row['title'],$row['kind'],(int)$row['release_id'],(int)$row['mandatory'],(int)$row['variation']];
                if($row['option_id']===null){
                    Snapshot::add($context,[...$line,null,null,null]);
                }else{
                    $values++;
                    Snapshot::add($context,[...$line,(int)$row['option_id'],$row['option_title'],(int)$row['option_release']]);
                }
                $row=$query->fetch(PDO::FETCH_ASSOC);
            }
            Snapshot::add($hash,['node',$id,hash_final($context)]);
        }
        if($row!==false||$fields!==$manifest['attribute_count']||$values!==$manifest['value_count']||!hash_equals($token,hash_final($hash)))
            throw new RuntimeException('Stored catalog mismatch');
    }
}
