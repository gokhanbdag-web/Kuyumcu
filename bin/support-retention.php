<?php
declare(strict_types=1);

require dirname(__DIR__).'/bootstrap.php';

$prefix=(string)getenv('KUYUMCU_DB_PREFIX');
$limit=isset($argv[1])?(int)$argv[1]:100;
$connections=new \Kuyumcu\Infrastructure\Connections($prefix);
$worker=new \Kuyumcu\Http\SupportRetentionWorker($connections->supportRetention(),$prefix);
$count=$worker->redactExpired($limit);
fwrite(STDOUT,"redacted_messages=".$count.PHP_EOL);
