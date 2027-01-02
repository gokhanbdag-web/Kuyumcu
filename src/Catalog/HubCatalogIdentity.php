<?php
declare(strict_types=1);
namespace Kuyumcu\\Catalog;

use InvalidArgumentException;

/** Stable local UUIDv8 surrogates for numeric identifiers owned by the signed Hub catalog. */
final class HubCatalogIdentity
{
    private static function derive(int $app,string $kind,int $remote, int $owner=0): string
    {
        if($app<=0||$remote<=0||$owner<0||!preg_match('/\\A[a-z][a-z0-9-]{0,31}\\z/D',$kind)){
            throw new InvalidArgumentException('Invalid Hub catalog identity');
        }
        $name="Kuyumcu\\0HubCatalog\\0v1\\0".$app."\\0".$kind."\\0".$owner."\\0".$remote;
        $bytes=substr(hash('sha256',$name,true),0,16);
        $bytes[6]=chr((ord($bytes[6])&0x0f)|0x80);
        $bytes[8]=chr((ord($bytes[8])&0x3f)|0x80);
        return $bytes;
    }

    public static function local(int $app,string $kind,int $remote,int $owner=0): string
    {
        if(!in_array($kind,['category','attribute','option'],true)){
            throw new InvalidArgumentException('Unknown Hub catalog entity');
        }
        return self::derive($app,'local-'.$kind,$remote,$owner);
    }

    public static function centralCategory(int $app,int $remote): string
    {
        return self::derive($app,'central-category',$remote);
    }

    public static function targetApp(int $app): string
    {
        return self::derive($app,'target-app',$app);
    }

    public static function hex(string $id): string
    {
        if(strlen($id)!==16)throw new InvalidArgumentException('Expected binary UUID');
        return bin2hex($id);
    }
}
