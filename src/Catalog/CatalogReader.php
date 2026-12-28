<?php
declare(strict_types=1);
namespace Kuyumcu\Catalog;

use PDO;
use RuntimeException;

/** Operator read model. A structural parent is visible, never a publication grant. */
final class CatalogReader
{
    public function __construct(private readonly PDO $db,private readonly int $app) {}

    private function rows(string $sql,array $params): array
    {
        $query=$this->db->prepare($sql);
        $query->execute($params);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function status(): array
    {
        $row=$this->rows('SELECT revision,phase,touched_at FROM hub_catalog_state WHERE app_id=?',[$this->app])[0]??[];
        return $row+['phase'=>'missing'];
    }

    public function page(callable $call,string $kind,int $after=0,int $node=0,int $field=0,?string $token=null): array
    {
        if($this->db->inTransaction()||min($after,$node,$field)<0||($after>0&&$token===null))throw new RuntimeException('Invalid cursor');
        $app=$this->app;
        $state=$this->rows("SELECT s.token,r.manifest FROM hub_catalog_state s
            JOIN hub_catalog_snapshot r ON r.app_id=s.app_id AND r.token=s.token AND r.revision=s.revision
            WHERE s.app_id=? AND s.phase='ready'",[$app])[0]??null;
        if(!$state||($token!==null&&$token!==$state['token']))throw new RuntimeException('Catalog pending');
        $token=$state['token'];
        $proof=$call('catalog-receipt',['snapshot_token'=>$token]);
        if(($proof['acknowledged']??null)!==true)throw new RuntimeException('Catalog not acknowledged');
        foreach(json_decode($state['manifest'],true,32,JSON_THROW_ON_ERROR) as $key=>$value)
            if(($proof[$key]??null)!==$value)throw new RuntimeException('Catalog changed');
        $scope=[$app,$token];
        [$table,$columns,$id,$filter,$args]=match($kind){
            'categories'=>['node','node_id,parent_id,title,release_id,selectable,scope_revision','node_id','',[]],
            'attributes'=>['field','field_id,title,kind,release_id,mandatory,variation','field_id',' AND node_id=?',[$node]],
            'values'=>['option','option_id,title,release_id','option_id',' AND node_id=? AND field_id=?',[$node,$field]],
            default=>throw new RuntimeException('Unsupported catalog page'),
        };
        $rows=$this->rows("SELECT $columns FROM hub_catalog_$table WHERE app_id=? AND token=? $filter AND $id>? ORDER BY $id LIMIT 101",
            [...$scope,...$args,$after]);
        if(!$this->rows("SELECT app_id FROM hub_catalog_state WHERE app_id=? AND token=? AND phase='ready'",$scope))
            throw new RuntimeException('Catalog changed');
        $more=count($rows)>100;
        if($more)array_pop($rows);
        return ['snapshot_token'=>$token,'rows'=>$rows,'next_after'=>$more?(int)$rows[99][$id]:null];
    }
}
