<?php
declare(strict_types=1);
namespace Kuyumcu\Http;

use Kuyumcu\Identity\AuthorizationGate;
use Kuyumcu\Identity\Principal;
use Kuyumcu\Media\PrivateMediaStore;
use PDO;
use PDOException;
use RuntimeException;

/** Device-proofed, branch-authorized private media upload. */
final class ProductMediaUploadService
{
    public function __construct(
        private readonly PDO $authorizationDb,
        private readonly PDO $mediaDb,
        private readonly PrivateMediaStore $store
    ) {}

    private static function uuid(string $bytes): string
    {
        if(strlen($bytes)!==16)throw new RuntimeException('Invalid media identity');
        $hex=bin2hex($bytes);
        return substr($hex,0,8).'-'.substr($hex,8,4).'-'.substr($hex,12,4).'-'.substr($hex,16,4).'-'.substr($hex,20,12);
    }

    private function receipt(string $tenant,string $staff,string $branch,string $keyHash,string $requestHash): ?array
    {
        $q=$this->mediaDb->prepare("SELECT id,asset_kind,mime_type,byte_size,access_state,sha256,request_hash
            FROM tenant_media_asset WHERE tenant_id=? AND uploaded_by=? AND branch_id=? AND idempotency_key_hash=?");
        $q->execute([$tenant,$staff,$branch,$keyHash]);
        $row=$q->fetch(PDO::FETCH_ASSOC);
        if(!$row)return null;
        if(!hash_equals($row['request_hash'],$requestHash))return ['conflict'=>true];
        return [
            'id'=>self::uuid($row['id']),
            'asset_kind'=>$row['asset_kind'],
            'mime_type'=>$row['mime_type'],
            'byte_size'=>(int)$row['byte_size'],
            'access_state'=>$row['access_state'],
            'sha256'=>bin2hex($row['sha256'])
        ];
    }

    public function handle(array $server,string $raw,Principal $principal,string $branch): array
    {
        $token=$server['HTTP_AUTHORIZATION']??'';
        $kind=$server['HTTP_X_ASSET_KIND']??'';
        $key=$server['HTTP_IDEMPOTENCY_KEY']??'';
        if(!is_string($token)||!preg_match('/\ABearer ([0-9a-f]{64})\z/D',$token,$match))return [401,['error'=>'unauthorized']];
        if(!in_array($kind,['product_image','certificate'],true))return [422,['error'=>'invalid_asset_kind']];
        if($raw===''||strlen($raw)>PrivateMediaStore::MAX_BYTES)return [413,['error'=>'invalid_size']];
        if(!is_string($key)||!preg_match('/\A[A-Za-z0-9._:-]{8,128}\z/D',$key))return [422,['error'=>'invalid_idempotency_key']];
        if($principal->tenant===null||strlen($principal->tenant)!==16||strlen($principal->id)!==16||strlen($branch)!==16)return [401,['error'=>'unauthorized']];
        if(!(new AuthorizationGate($this->authorizationDb))->allowsStaff($match[1],$principal->tenant,$branch,'media.write'))return [403,['error'=>'forbidden']];

        $tenant=$principal->tenant;
        $staff=$principal->id;
        $keyHash=hash('sha256',$key,true);
        $requestHash=hash('sha256',$kind."\0".$raw,true);
        try{
            $existing=$this->receipt($tenant,$staff,$branch,$keyHash,$requestHash);
            if($existing!==null)return isset($existing['conflict'])?[409,['error'=>'idempotency_conflict']]:[200,$existing];
        }catch(\Throwable){return [503,['error'=>'unavailable']];}

        $temp=tempnam(sys_get_temp_dir(),'kuyumcu-media-');
        if(!is_string($temp))return [503,['error'=>'unavailable']];
        $asset=null;
        try{
            if(!chmod($temp,0600)||file_put_contents($temp,$raw,LOCK_EX)!==strlen($raw))return [503,['error'=>'unavailable']];
            $state=$kind==='certificate'?'private':'pending_review';
            $asset=$this->store->put($temp,$tenant,$kind,$state);
            try{
                $insert=$this->mediaDb->prepare("INSERT INTO tenant_media_asset
                    (tenant_id,id,uploaded_by,branch_id,idempotency_key_hash,request_hash,asset_kind,object_key,sha256,mime_type,byte_size,access_state,created_at)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP(6))");
                $insert->execute([$tenant,$asset['id'],$staff,$branch,$keyHash,$requestHash,$asset['asset_kind'],
                    $asset['object_key'],$asset['sha256'],$asset['mime_type'],$asset['byte_size'],$asset['access_state']]);
            }catch(PDOException $error){
                if(($error->errorInfo[1]??0)!==1062)throw $error;
                $this->store->delete($tenant,$asset['object_key']);
                $asset=null;
                $existing=$this->receipt($tenant,$staff,$branch,$keyHash,$requestHash);
                if($existing===null)return [409,['error'=>'conflict']];
                return isset($existing['conflict'])?[409,['error'=>'idempotency_conflict']]:[200,$existing];
            }
            return [201,[
                'id'=>self::uuid($asset['id']),
                'asset_kind'=>$asset['asset_kind'],
                'mime_type'=>$asset['mime_type'],
                'byte_size'=>$asset['byte_size'],
                'access_state'=>$asset['access_state'],
                'sha256'=>bin2hex($asset['sha256'])
            ]];
        }catch(PDOException){
            if(is_array($asset))$this->store->delete($tenant,$asset['object_key']);
            return [503,['error'=>'unavailable']];
        }catch(\Throwable){
            if(is_array($asset))$this->store->delete($tenant,$asset['object_key']);
            return [422,['error'=>'invalid_media']];
        }finally{
            @unlink($temp);
            if(function_exists('sodium_memzero'))sodium_memzero($raw);
        }
    }
}
