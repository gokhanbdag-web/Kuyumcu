#!/usr/bin/env php
<?php
declare(strict_types=1);

if(PHP_SAPI!=='cli'){
    http_response_code(404);
    exit(1);
}
require_once dirname(__DIR__).'/bootstrap.php';
require_once dirname(__DIR__).'/src/Infrastructure/Grants.php';

use Kuyumcu\Infrastructure\Grants;

$readerCreated=false;
$admin=null;
$prefix=(string)getenv('KUYUMCU_DB_PREFIX');
$reader=(string)getenv('KUYUMCU_SUPPORT_TRANSCRIPT_READER_USER');
$readerPassword=(string)getenv('KUYUMCU_SUPPORT_TRANSCRIPT_READER_PASSWORD');
$readerHost=(string)(getenv('KUYUMCU_SUPPORT_TRANSCRIPT_READER_HOST')?:'localhost');
$identity=(string)getenv('KUYUMCU_SUPPORT_TRANSCRIPT_IDENTITY_USER');
$identityPassword=(string)getenv('KUYUMCU_SUPPORT_TRANSCRIPT_IDENTITY_PASSWORD');
$identityHost=(string)(getenv('KUYUMCU_SUPPORT_TRANSCRIPT_IDENTITY_HOST')?:'localhost');

try{
    $dsn=getenv('KUYUMCU_MIGRATION_DSN');
    $user=getenv('KUYUMCU_MIGRATION_USER');
    $password=getenv('KUYUMCU_MIGRATION_PASSWORD');
    if(!$dsn||!str_starts_with($dsn,'mysql:')||!$user||$password===false||$prefix===''||
        $reader===''||$identity===''||$reader===$identity||strlen($readerPassword)<24||strlen($identityPassword)<24)
        throw new RuntimeException('Transcript provisioning configuration is missing or invalid');
    $admin=new PDO($dsn,(string)$user,(string)$password,[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_PERSISTENT=>false,
    ]);
    $grant=new Grants($admin,$prefix);
    $grant->provisionSupportTranscriptReader($reader,$readerPassword,$readerHost);
    $readerCreated=true;
    $grant->provisionSupportTranscriptIdentity($identity,$identityPassword,$identityHost);
    fwrite(STDOUT,"Support transcript reader and identity accounts provisioned with least-privilege grants.\n");
}catch(Throwable $error){
    if($readerCreated&&$admin instanceof PDO){
        try{$admin->exec('DROP USER IF EXISTS '.$admin->quote($reader).'@'.$admin->quote($readerHost));}catch(Throwable){}
    }
    fwrite(STDERR,"Support transcript provisioning failed closed; inspect protected database logs.\n");
    exit(1);
}
