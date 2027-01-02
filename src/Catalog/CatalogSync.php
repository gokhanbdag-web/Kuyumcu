<?php
declare(strict_types=1);
namespace Kuyumcu\Catalog;

use KodPazar\Modules\HubCatalogSnapshot;
use PDO;
use RuntimeException;

/** One server-side operation per target. No database transaction across the network. */
final class CatalogSync
{
    public function __construct(private readonly PDO $db,private readonly int $app)
    {
        if($app<=0||$db->inTransaction()||(int)$db->query('SELECT @@autocommit')->fetchColumn()!==1)
            throw new RuntimeException('Independent catalog connection required');
    }

    private function query(string $sql,array $params=[]): \PDOStatement
    {
        $q=$this->db->prepare($sql);
        $q->execute($params);
        return $q;
    }

    private static function title(mixed $name): string
    {
        if(!is_string($name)||trim($name)===''||preg_match('/[\x00-\x1f\x7f]/',$name))throw new RuntimeException('Invalid title');
        return $name;
    }

    public function sync(callable $call): array
    {
        $id=$this->app;
        $lock='kc.catalog.'.$id;
        if($this->db->inTransaction()||(int)$this->query('SELECT GET_LOCK(?,0)',[$lock])->fetchColumn()!==1)
            throw new RuntimeException('Catalog busy');
        try {
            $this->query("INSERT INTO hub_catalog_state(app_id,phase,touched_at) VALUES (?,'syncing',UTC_TIMESTAMP(6))
                ON DUPLICATE KEY UPDATE phase='syncing',touched_at=UTC_TIMESTAMP(6)",[$id]);
            $floor=(int)$this->query('SELECT revision FROM hub_catalog_state WHERE app_id=?',[$id])->fetchColumn();
            $stream=tmpfile();
            if(!$stream)throw new RuntimeException('Staging unavailable');
            $paths=[];$scopes=[];$bytes=0;
            // Stage verified pages outside the DB, discarding the entire spool on any SDK failure.
            $manifest=HubCatalogSnapshot::import($id,$call,static fn(callable $work)=>$work(),
                static function(string $phase,array $page)use(&$paths,&$scopes,$stream,&$bytes,$floor):void{
                    if($phase==='begin'&&$page['target_app_revision']<$floor)throw new RuntimeException('Stale target revision');
                    if($phase==='categories'){
                        foreach($page['categories'] as $selection){
                            $scopes[$selection['category_id']]=$selection['scope_revision'];
                            foreach($selection['path'] as $node)$paths[$node['id']]=$node;
                        }
                    }
                    if(!in_array($phase,['attributes','values'],true))return;
                    $line=json_encode([$phase,$page],JSON_THROW_ON_ERROR)."\n";
                    $bytes+=strlen($line);
                    if($bytes>134217728||fwrite($stream,$line)!==strlen($line))throw new RuntimeException('Staging failed');
                });
            $token=$manifest['snapshot_token'];
            $this->db->beginTransaction();
            $prior=$this->query('SELECT manifest FROM hub_catalog_snapshot WHERE app_id=? AND token=?',[$id,$token])->fetchColumn();
            if($prior===false){
                $this->query('INSERT INTO hub_catalog_snapshot VALUES (?,?,?,?,UTC_TIMESTAMP(6))',
                    [$id,$token,$manifest['target_app_revision'],json_encode($manifest,JSON_THROW_ON_ERROR)]);
                $this->write($manifest,$paths,$scopes,$stream,$bytes);
            }elseif(json_decode($prior,true,32,JSON_THROW_ON_ERROR)!==$manifest){
                throw new RuntimeException('Conflicting manifest');
            }
            (new CatalogProjectionWriter($this->db,$id))->project($manifest);
            CatalogVerifier::verify($this->db,$manifest);
            $this->query("UPDATE hub_catalog_state SET token=?,revision=?,phase='pending',touched_at=UTC_TIMESTAMP(6) WHERE app_id=?",
                [$token,$manifest['target_app_revision'],$id]);
            $this->db->commit();
            fclose($stream);
            $receipt=$this->query('SELECT manifest FROM hub_catalog_snapshot WHERE app_id=? AND token=?',[$id,$token])->fetchColumn();
            HubCatalogSnapshot::acknowledge($id,$call,json_decode($receipt,true,32,JSON_THROW_ON_ERROR));
            if($this->query("UPDATE hub_catalog_state SET phase='ready',touched_at=UTC_TIMESTAMP(6)
                WHERE app_id=? AND token=? AND phase='pending'",[$id,$token])->rowCount()!==1)throw new RuntimeException('Concurrent change');
            return $manifest;
        }catch(\Throwable $e){
            if($this->db->inTransaction())$this->db->rollBack();
            $this->query("UPDATE hub_catalog_state SET phase='blocked',touched_at=UTC_TIMESTAMP(6) WHERE app_id=?",[$id]);
            throw $e;
        }finally{
            $this->query('SELECT RELEASE_LOCK(?)',[$lock]);
        }
    }

    private function write(array $manifest,array $paths,array $scopes,$stream,int $bytes): void
    {
        $token=$manifest['snapshot_token'];
        foreach($paths as $id=>$node){
            if(!is_bool($node['selectable']??null)||!is_int($node['release_id']??null)||$node['release_id']<=0||
                (isset($scopes[$id])&&!$node['selectable']))throw new RuntimeException('Invalid category');
            $this->query('INSERT INTO hub_catalog_node VALUES (?,?,?,?,?,?,?,?)',
                [$this->app,$token,$id,$node['parent_id'],self::title($node['name']??null),$node['release_id'],(int)$node['selectable'],$scopes[$id]??null]);
        }
        if(!rewind($stream))throw new RuntimeException('Staging unavailable');
        $fields=0;$options=0;
        while(($line=fgets($stream))!==false){
            [$phase,$page]=json_decode($line,true,64,JSON_THROW_ON_ERROR);
            $base=[$this->app,$token,$page['category_id']];
            if($phase==='attributes'){
                foreach($page['attributes'] as $a){
                    $this->query('INSERT INTO hub_catalog_field VALUES (?,?,?,?,?,?,?,?,?)',
                        [...$base,$a['attribute_id'],self::title($a['name']),$a['data_type'],$a['release_id'],(int)$a['required'],(int)$a['variation']]);
                    $fields++;
                }
            }elseif($phase==='values'){
                foreach($page['values'] as $v){
                    $this->query('INSERT INTO hub_catalog_option VALUES (?,?,?,?,?,?,?)',
                        [...$base,$page['attribute_id'],$v['id'],self::title($v['name']),$v['release_id']]);
                    $options++;
                }
            }
        }
        if(ftell($stream)!==$bytes||$fields!==$manifest['attribute_count']||$options!==$manifest['value_count'])
            throw new RuntimeException('Incomplete local catalog');
    }
}
