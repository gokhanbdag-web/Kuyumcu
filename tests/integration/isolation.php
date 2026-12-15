<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/src/Infrastructure/Connections.php';
require dirname(__DIR__, 2) . '/src/Infrastructure/Grants.php';
require dirname(__DIR__, 2) . '/src/Application/Runtime.php';
require dirname(__DIR__, 2) . '/src/Infrastructure/Migrator.php';
use Kuyumcu\Infrastructure\{Connections,Domain,Grants,Migrator};
use Kuyumcu\Application\Runtime;
$db = new PDO(getenv('KUYUMCU_MIGRATION_DSN'), getenv('KUYUMCU_MIGRATION_USER'), getenv('KUYUMCU_MIGRATION_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
(new Migrator($db, 'scope005'))->migrate(dirname(__DIR__, 2) . '/database/migrations');
putenv('KUYUMCU_DB_HOST=127.0.0.1');
$connections = new Connections('scope005');
$grants = new Grants($db, 'scope005');
$runtime = new Runtime($connections);
function denied(PDO $db, string $sql): void {
    try { $db->exec($sql); } catch (PDOException $e) {
        if (!in_array((int)($e->errorInfo[1] ?? 0), [1044,1142,1143], true)) { throw $e; }
        echo "PASS denied $sql\n"; return;
    }
    throw new RuntimeException("Unexpected permission: $sql");
}
foreach (Domain::cases() as $domain) {
    $user = 'scope005_' . $domain->value;
    $pass = bin2hex(random_bytes(24));
    $grants->provision($domain, $user, $pass, '%');
    putenv('KUYUMCU_' . strtoupper($domain->value) . '_USER=' . $user);
    putenv('KUYUMCU_' . strtoupper($domain->value) . '_PASSWORD=' . $pass);
    $schema = 'scope005_' . $domain->value;
    $db->exec("CREATE TABLE $schema.permission_probe (id INT PRIMARY KEY)");
    $conn = $connections->open($domain);
    $conn->exec('INSERT INTO permission_probe VALUES (1)');
    if ((int)$conn->query('SELECT COUNT(*) FROM permission_probe')->fetchColumn() !== 1 || !$runtime->probe($domain)) {
        throw new RuntimeException('Own domain unavailable');
    }
    echo "PASS own domain {$domain->value}\n";
    denied($conn, 'CREATE TABLE forbidden_probe (id INT)');
    denied($conn, 'SELECT * FROM scope005_migration.history');
}
foreach (Domain::cases() as $domain) {
    $conn = $connections->open($domain);
    foreach (Domain::cases() as $other) {
        if ($other === $domain) { continue; }
        $table = 'scope005_' . $other->value . '.permission_probe';
        denied($conn, "SELECT * FROM $table");
        denied($conn, "INSERT INTO $table VALUES (2)");
    }
}
