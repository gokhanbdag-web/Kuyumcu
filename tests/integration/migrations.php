<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/src/Infrastructure/Migrator.php';
use Kuyumcu\\Infrastructure\\Migrator;
$db = new PDO(getenv('KUYUMCU_MIGRATION_DSN'), getenv('KUYUMCU_MIGRATION_USER'), getenv('KUYUMCU_MIGRATION_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
function check(bool $ok, string $label): void {
    if (!$ok) { throw new RuntimeException($label); }
    echo "PASS $label\\n";
}
function rejects(callable $f, string $label): void {
    try { $f(); } catch (Throwable $e) { check(true, $label); return; }
    throw new RuntimeException("Expected failure: $label");
}
$source = dirname(__DIR__, 2) . '/database/migrations';
$dir = sys_get_temp_dir().'/kuyumcu-baseline-'.bin2hex(random_bytes(8));
mkdir($dir,0700);
copy($source.'/0001_initial.sql',$dir.'/0001_initial.sql');
$m = new Migrator($db, 'ci005');
$m->migrate($dir);
check((int)$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA IN ('ci005_identity','ci005_catalog','ci005_erp','ci005_commerce','ci005_ops') AND ENGINE='InnoDB'")->fetchColumn() === 176, 'all 176 InnoDB tables');
check((int)$db->query("SELECT COUNT(*) FROM ci005_migration.history WHERE state='applied'")->fetchColumn() === 1, 'baseline recorded');
$m->migrate($dir);
check((int)$db->query("SELECT COUNT(*) FROM ci005_migration.history")->fetchColumn() === 1, 'exact replay');
rejects(fn() => new Migrator($db, 'bad;name'), 'invalid namespace');

// Migration version numbers are part of the immutable upgrade contract. A gap,
// duplicate or missing initial version must fail before any schema is created.
$invalidPlans = [
    ['gap005', ['0001_initial.sql', '0003_gap.sql'], 'migration version gap rejected'],
    ['duplicate005', ['0001_initial.sql', '0001_duplicate.sql'], 'duplicate migration version rejected'],
    ['start005', ['0002_initial.sql'], 'migration sequence starting at 0001 required'],
];
foreach ($invalidPlans as [$prefix, $names, $label]) {
    $planDir = sys_get_temp_dir().'/kuyumcu-plan-'.bin2hex(random_bytes(8));
    mkdir($planDir,0700);
    foreach ($names as $name) {
        copy($source.'/0001_initial.sql', $planDir.'/'.$name);
    }
    $planMigrator = new Migrator($db, $prefix);
    rejects(fn() => $planMigrator->migrate($planDir), $label);
    $schemaCheck = $db->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?');
    $schemaCheck->execute([$prefix.'_migration']);
    check((int)$schemaCheck->fetchColumn() === 0, $label.' before migration metadata creation');
    foreach (glob($planDir.'/*') ?: [] as $file) { unlink($file); }
    rmdir($planDir);
}

$tmp = sys_get_temp_dir() . '/kuyumcu-' . bin2hex(random_bytes(8));
mkdir($tmp, 0700);
copy($dir . '/0001_initial.sql', $tmp . '/0001_initial.sql');
file_put_contents($tmp . '/0001_initial.sql', "\\n-- tampered", FILE_APPEND);
rejects(fn() => $m->migrate($tmp), 'checksum tamper');
copy($dir . '/0001_initial.sql', $tmp . '/0001_initial.sql');
file_put_contents($tmp . '/0002_failure.sql', 'CREATE TABLE ci005_ops.partial_probe (id INT PRIMARY KEY); ALTER TABLE ci005_ops.missing_probe ADD COLUMN value INT;');
rejects(fn() => $m->migrate($tmp), 'partial DDL failure');
check($db->query("SELECT state FROM ci005_migration.history WHERE name='0002_failure.sql'")->fetchColumn() === 'running', 'dirty migration retained');
rejects(fn() => $m->migrate($tmp), 'dirty retry refused');
unlink($tmp . '/0001_initial.sql');
unlink($tmp . '/0002_failure.sql');
rmdir($tmp);
unlink($dir.'/0001_initial.sql');rmdir($dir);
