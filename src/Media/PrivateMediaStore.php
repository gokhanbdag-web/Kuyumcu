<?php
declare(strict_types=1);
namespace Kuyumcu\Media;

use finfo;
use RuntimeException;

/**
 * Private, tenant-scoped binary storage.
 * The returned object key is metadata only; this class never creates a public URL.
 */
final class PrivateMediaStore
{
    public const MAX_BYTES=20971520;

    private readonly string $root;

    public function __construct(string $root)
    {
        if($root===''||$root[0]!==DIRECTORY_SEPARATOR){
            throw new RuntimeException('Private media root must be an absolute path');
        }
        if(is_link($root))throw new RuntimeException('Private media root cannot be a symlink');
        if(!is_dir($root)&&!@mkdir($root,0700,true)&&!is_dir($root)){
            throw new RuntimeException('Private media root cannot be created');
        }
        if(is_link($root)||!is_dir($root))throw new RuntimeException('Private media root is unsafe');
        $real=realpath($root);
        if($real===false)throw new RuntimeException('Private media root cannot be resolved');
        $documentRoot=isset($_SERVER['DOCUMENT_ROOT'])&&$_SERVER['DOCUMENT_ROOT']!==''
            ?realpath((string)$_SERVER['DOCUMENT_ROOT']):false;
        if($documentRoot!==false&&($real===$documentRoot||str_starts_with($real,rtrim($documentRoot,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR))){
            throw new RuntimeException('Private media root must be outside the document root');
        }
        if(!chmod($real,0700))throw new RuntimeException('Private media root permissions are unsafe');
        $this->root=$real;
    }

    private static function id(): string
    {
        $bytes=random_bytes(16);
        $bytes[6]=chr((ord($bytes[6])&0x0f)|0x40);
        $bytes[8]=chr((ord($bytes[8])&0x3f)|0x80);
        return $bytes;
    }

    private function tenantDirectory(string $tenantId,bool $create=true): ?string
    {
        if(strlen($tenantId)!==16)throw new RuntimeException('Invalid tenant identity');
        $directory=$this->root.DIRECTORY_SEPARATOR.bin2hex($tenantId);
        if(is_link($directory))throw new RuntimeException('Tenant storage cannot be a symlink');
        if(!is_dir($directory)){
            if(!$create)return null;
            if(!@mkdir($directory,0700,false)&&!is_dir($directory)){
                throw new RuntimeException('Tenant storage cannot be created');
            }
        }
        if(is_link($directory)||!chmod($directory,0700))throw new RuntimeException('Tenant storage permissions are unsafe');
        $real=realpath($directory);
        if($real===false||!str_starts_with($real,$this->root.DIRECTORY_SEPARATOR)){
            throw new RuntimeException('Tenant storage escaped the private root');
        }
        return $real;
    }

    /**
     * Store only accepted raster images or PDF certificates.
     * Certificate files are always private. Images may remain private or wait for moderation.
     *
     * @return array{id:string,object_key:string,sha256:string,mime_type:string,byte_size:int,asset_kind:string,access_state:string}
     */
    public function put(string $source,string $tenantId,string $kind,string $accessState='private'): array
    {
        if(!in_array($kind,['product_image','certificate'],true)||
            !in_array($accessState,['private','pending_review'],true)||
            ($kind==='certificate'&&$accessState!=='private')){
            throw new RuntimeException('Invalid private asset policy');
        }
        if(is_link($source)||!is_file($source)||!is_readable($source)){
            throw new RuntimeException('Media source is not a regular readable file');
        }
        $stat=@lstat($source);
        if(!is_array($stat)||($stat['mode']&0170000)!==0100000||$stat['size']<1||$stat['size']>self::MAX_BYTES){
            throw new RuntimeException('Media source size or type is invalid');
        }
        $input=@fopen($source,'rb');
        if(!is_resource($input))throw new RuntimeException('Media source cannot be opened');
        try{
            $opened=fstat($input);
            if(!is_array($opened)||($opened['mode']&0170000)!==0100000||
                $opened['dev']!==$stat['dev']||$opened['ino']!==$stat['ino']||
                $opened['size']!==$stat['size']){
                throw new RuntimeException('Media source changed while opening');
            }
            $bytes=stream_get_contents($input,self::MAX_BYTES+1);
            $after=fstat($input);
            if(!is_string($bytes)||strlen($bytes)!==$stat['size']||strlen($bytes)>self::MAX_BYTES||
                !is_array($after)||$after['size']!==$opened['size']||
                $after['mtime']!==$opened['mtime']||$after['ctime']!==$opened['ctime']){
                if(is_string($bytes)&&$bytes!=='')sodium_memzero($bytes);
                throw new RuntimeException('Media source changed or exceeded its size limit');
            }
        }finally{
            fclose($input);
        }
        try{
            $mime=(new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
            $allowed=$kind==='certificate'
                ?$mime==='application/pdf'
                :in_array($mime,['image/jpeg','image/png','image/webp'],true);
            if(!$allowed)throw new RuntimeException('Media content type is not allowed');
            if($kind==='product_image'){
                $image=@getimagesizefromstring($bytes);
                if(!is_array($image)||($image['mime']??null)!==$mime||
                    !isset($image[0],$image[1])||$image[0]<1||$image[1]<1||
                    $image[0]>12000||$image[1]>12000){
                    throw new RuntimeException('Image data is invalid or exceeds dimensions');
                }
            }elseif(!str_starts_with($bytes,'%PDF-')){
                throw new RuntimeException('Certificate file is not a PDF document');
            }

            $directory=$this->tenantDirectory($tenantId);
            $objectKey=bin2hex(random_bytes(32));
            $destination=$directory.DIRECTORY_SEPARATOR.$objectKey;
            $out=@fopen($destination,'xb');
            if(!is_resource($out))throw new RuntimeException('Private media object cannot be created');
            try{
                if(!chmod($destination,0600))throw new RuntimeException('Private media file permissions are unsafe');
                for($offset=0,$length=strlen($bytes);$offset<$length;){
                    $written=fwrite($out,substr($bytes,$offset,1048576));
                    if($written===false||$written===0)throw new RuntimeException('Private media write failed');
                    $offset+=$written;
                }
                if(!fflush($out))throw new RuntimeException('Private media flush failed');
            }catch(\Throwable $error){
                fclose($out);
                if(is_file($destination))@unlink($destination);
                throw $error;
            }
            fclose($out);
            return [
                'id'=>self::id(),
                'object_key'=>$objectKey,
                'sha256'=>hash('sha256',$bytes,true),
                'mime_type'=>$mime,
                'byte_size'=>strlen($bytes),
                'asset_kind'=>$kind,
                'access_state'=>$accessState
            ];
        }finally{
            if($bytes!=='')sodium_memzero($bytes);
        }
    }

    public function delete(string $tenantId,string $objectKey): bool
    {
        if(strlen($tenantId)!==16||preg_match('/\A[a-f0-9]{64}\z/D',$objectKey)!==1)return false;
        $directory=$this->tenantDirectory($tenantId,false);
        if($directory===null)return false;
        $path=$directory.DIRECTORY_SEPARATOR.$objectKey;
        if(is_link($path)||!is_file($path))return false;
        return @unlink($path);
    }

    public function exists(string $tenantId,string $objectKey): bool
    {
        if(strlen($tenantId)!==16||preg_match('/\A[a-f0-9]{64}\z/D',$objectKey)!==1)return false;
        $directory=$this->tenantDirectory($tenantId,false);
        if($directory===null)return false;
        $path=$directory.DIRECTORY_SEPARATOR.$objectKey;
        return !is_link($path)&&is_file($path);
    }
}
