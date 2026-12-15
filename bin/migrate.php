<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/Infrastructure/Migrator.php';

use Kuyumcu\Infrastructure\Migrator;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}
try {
    $dsn = getenv('KUYUMCU_MIGRATION_DSN');
    $user = getenv('KUYUMCU_MIGRATION_USER');
    $password = getenv('KUYUMCU_MIGRATION_PASSWORD');
    $prefix = getenv('KUYUMCU_DB_PREFIX');
    if (!$dsn || !str_starts_with($dsn, 'mysql:') || !$user || $password === false || !$prefix) {
        throw new RuntimeException('Migration configuration missing');
    }
    $pdo = new PDO($dsn, $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_PERSISTENT => false]);
    (new Migrator($pdo, $prefix))->migrate(dirname(__DIR__) . '/database/migrations');
    fwrite(STDOUT, "Migration completed\n");
} catch (Throwable $e) {
    fwrite(STDERR, "Migration failed; inspect protected database logs and restore procedure.\n");
    exit(1);
}
