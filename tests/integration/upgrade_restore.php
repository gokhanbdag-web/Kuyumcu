<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/src/Infrastructure/Migrator.php';
use Kuyumcu\Infrastructure\Migrator;
$db = new PDO(getenv('KUYUMCU_MIGRATION_DSN'), getenv('KUYUMCU_MIGRATION_USER'), getenv('KUYUMCU_MIGRATION_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
function verify(bool $ok, string $message): void {
    if (!$ok) { throw new RuntimeException($message); }
    echo "PASS $message\n";
}
$prefix = 'restore005';
$m = new Migrator($db, $prefix);
$dir = dirname(__DIR__, 2) . '/database/migrations';
$baseline = sys_get_temp_dir().'/kuyumcu-baseline-'.bin2hex(random_bytes(8));
mkdir($baseline,0700);copy($dir.'/0001_initial.sql',$baseline.'/0001_initial.sql');
$m->migrate($baseline);unlink($baseline.'/0001_initial.sql');rmdir($baseline);
$db->exec("INSERT INTO restore005_identity.tenant (id,legal_name,status,policy_version) VALUES (UNHEX('00112233445566778899AABBCCDDEEFF'),'CI tenant','active',1)");
$tmp = sys_get_temp_dir() . '/kuyumcu-' . bin2hex(random_bytes(8));
mkdir($tmp, 0700);
try {
    copy($dir . '/0001_initial.sql', $tmp . '/0001_initial.sql');
    file_put_contents($tmp . '/0002_upgrade.sql', 'ALTER TABLE `__PREFIX___identity`.`tenant` ADD COLUMN upgrade_probe INT NOT NULL DEFAULT 7;');
    $m->migrate($tmp);
    verify((int)$db->query('SELECT upgrade_probe FROM restore005_identity.tenant')->fetchColumn() === 7, 'upgrade preserves existing data');
    $m->migrate($tmp);
    verify((int)$db->query('SELECT COUNT(*) FROM restore005_migration.history WHERE state="applied"')->fetchColumn() === 2, 'upgrade replay');
    // Disposable CI only; never drop production databases.
    $schemas = array_map(fn($s) => $prefix . '_' . $s, ['identity','catalog','erp','commerce','ops','migration']);
    $dump = $tmp . '/backup.dump';
    $cmd = ['mariadb-dump','--host=127.0.0.1','--port=3306','--user=root','--single-transaction','--skip-lock-tables','--databases',...$schemas];
    $env = array_merge(getenv(), ['MYSQL_PWD' => getenv('KUYUMCU_MIGRATION_PASSWORD')]);
    $process = proc_open($cmd, [0=>['pipe','r'],1=>['file',$dump,'w'],2=>['pipe','w']], $pipes, null, $env);
    if (!is_resource($process)) { throw new RuntimeException('dump failed'); }
    fclose($pipes[0]); $err = stream_get_contents($pipes[2]); fclose($pipes[2]);
    verify(proc_close($process) === 0 && filesize($dump) > 0, 'logical backup created');
    $db->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach ($schemas as $schema) { $db->exec("DROP DATABASE `$schema`"); }
    $db->exec('SET FOREIGN_KEY_CHECKS=1');
    $process = proc_open(['mariadb','--host=127.0.0.1','--port=3306','--user=root'], [0=>['file',$dump,'r'],1=>['pipe','w'],2=>['pipe','w']], $pipes, null, $env);
    if (!is_resource($process)) { throw new RuntimeException('restore failed'); }
    stream_get_contents($pipes[1]); fclose($pipes[1]); stream_get_contents($pipes[2]); fclose($pipes[2]);
    verify(proc_close($process) === 0, 'logical restore completed');
    verify($db->query('SELECT legal_name FROM restore005_identity.tenant')->fetchColumn() === 'CI tenant', 'restored tenant data');
    verify((int)$db->query('SELECT upgrade_probe FROM restore005_identity.tenant')->fetchColumn() === 7, 'restored upgrade data');
    $m->migrate($tmp);
    verify((int)$db->query('SELECT COUNT(*) FROM restore005_migration.history')->fetchColumn() === 2, 'restored migration history replay');
    verify((int)$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA IN ('restore005_identity','restore005_catalog','restore005_erp','restore005_commerce','restore005_ops') AND ENGINE='InnoDB'")->fetchColumn() === 176, 'restored 176 tables');
} finally {
    foreach (glob($tmp . '/*') ?: [] as $file) { unlink($file); }
    rmdir($tmp);
}
