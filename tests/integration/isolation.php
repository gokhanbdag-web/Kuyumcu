<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/bootstrap.php';
require dirname(__DIR__, 2) . '/src/Infrastructure/Grants.php';
require dirname(__DIR__, 2) . '/src/Infrastructure/Migrator.php';
use Kuyumcu\Infrastructure\{Connections,Domain,Grants,Migrator};
use Kuyumcu\Application\Runtime;
$db = new PDO(getenv('KUYUMCU_MIGRATION_DSN'), getenv('KUYUMCU_MIGRATION_USER'), getenv('KUYUMCU_MIGRATION_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
(new Migrator($db, 'scope005'))->migrate(dirname(__DIR__, 2) . '/database/migrations');
putenv('KUYUMCU_DB_HOST=127.0.0.1');
$connections = new Connections('scope005');
$grants = new Grants($db, 'scope005');
putenv('KUYUMCU_DB_PREFIX=scope005');
$runtime = kuyumcu_runtime();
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

foreach (Domain::cases() as $domain) {
    $result = $runtime->transaction($domain, function (PDO $db): string {
        $stmt = $db->prepare('INSERT INTO permission_probe VALUES (?)');
        $stmt->execute([3]);
        return 'committed';
    });
    $conn = $connections->open($domain);
    if ($result !== 'committed' || (int)$conn->query('SELECT COUNT(*) FROM permission_probe WHERE id=3')->fetchColumn() !== 1) {
        throw new RuntimeException('Commit failed');
    }
    echo "PASS transaction commit {$domain->value}\n";
    try {
        $runtime->transaction($domain, function (PDO $db): void {
            $db->exec('INSERT INTO permission_probe VALUES (4)');
            throw new DomainException('intentional rollback');
        });
        throw new RuntimeException('Expected rollback exception');
    } catch (DomainException $e) {
        if ($e->getMessage() !== 'intentional rollback') { throw $e; }
    }
    if ((int)$conn->query('SELECT COUNT(*) FROM permission_probe WHERE id=4')->fetchColumn() !== 0) {
        throw new RuntimeException('Rollback failed');
    }
    echo "PASS transaction rollback {$domain->value}\n";
}
putenv('KUYUMCU_DB_PREFIX');
try {
    kuyumcu_runtime();
    throw new LogicException('Missing config accepted');
} catch (RuntimeException $e) {
    if ($e->getMessage() !== 'Database namespace required') { throw $e; }
    echo "PASS bootstrap rejects missing namespace\n";
}
