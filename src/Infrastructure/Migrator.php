<?php
declare(strict_types=1);

namespace Kuyumcu\Infrastructure;

use PDO;
use RuntimeException;

final class Migrator
{
    public function __construct(private readonly PDO $db, private readonly string $prefix)
    {
        if (!preg_match('/\A[a-z][a-z0-9_]{0,30}\z/D', $prefix)) {
            throw new RuntimeException('Invalid database namespace');
        }
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        $db->exec("SET time_zone = '+00:00'");
        $db->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
    }

    public function migrate(string $directory): void
    {
        if (PHP_VERSION_ID < 80500 || PHP_VERSION_ID >= 80600) {
            throw new RuntimeException('PHP 8.5 required');
        }
        $version = (string)$this->db->query('SELECT VERSION()')->fetchColumn();
        if (!preg_match('/\A10\.11\.[0-9]+.*MariaDB/i', $version)) {
            throw new RuntimeException('MariaDB 10.11 required');
        }
        $lock = 'kuyumcu:migrate:' . $this->prefix;
        $query = $this->db->prepare('SELECT GET_LOCK(?, 10)');
        $query->execute([$lock]);
        if ((int)$query->fetchColumn() !== 1) {
            throw new RuntimeException('Migration lock unavailable');
        }
        try {
            $files = glob($directory . '/*.sql');
            if (!$files) {
                throw new RuntimeException('No migration files');
            }
            sort($files, SORT_STRING);
            $plan = [];
            $expectedVersion = 1;
            foreach ($files as $file) {
                $name = basename($file);
                if (!preg_match('/\A[0-9]{4}_[a-z0-9_]+\.sql\z/D', $name)) {
                    throw new RuntimeException('Invalid migration filename');
                }
                $fileVersion = (int)substr($name, 0, 4);
                if ($fileVersion !== $expectedVersion) {
                    throw new RuntimeException('Migration versions must be contiguous and unique starting at 0001');
                }
                $expectedVersion++;
                $raw = file_get_contents($file);
                if ($raw === false || trim($raw) === '') {
                    throw new RuntimeException('Unreadable migration');
                }
                // Initial migrations contain only reviewed, static DDL; no procedures or embedded semicolons.
                $sql = str_replace('__PREFIX__', $this->prefix, $raw);
                $parts = array_values(array_filter(array_map('trim', explode(';', preg_replace('/^--[^\n]*$/m', '', $sql)))));
                if (!$parts) {
                    throw new RuntimeException('Empty migration');
                }
                foreach ($parts as $part) {
                    if (!preg_match('/\A(?:CREATE DATABASE |CREATE TABLE |ALTER TABLE )/D', $part)) {
                        throw new RuntimeException('Unsupported migration statement');
                    }
                }
                $plan[$name] = [hash('sha256', $raw), $parts];
            }
            $meta = chr(96) . $this->prefix . '_migration' . chr(96);
            $this->db->exec("CREATE DATABASE IF NOT EXISTS $meta CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $this->db->exec("CREATE TABLE IF NOT EXISTS $meta.history (name VARCHAR(191) PRIMARY KEY, checksum CHAR(64) NOT NULL, state ENUM('running','applied') NOT NULL, applied_at DATETIME(6) NULL) ENGINE=InnoDB");
            $history = $this->db->query("SELECT name, checksum, state FROM $meta.history ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
            $previous = [];
            foreach ($history as $row) {
                $name = $row['name'];
                if (!isset($plan[$name]) || !hash_equals($row['checksum'], $plan[$name][0]) || $row['state'] !== 'applied') {
                    throw new RuntimeException('Migration history mismatch or interrupted DDL; restore verified backup before retry');
                }
                $previous[] = $name;
            }
            if ($previous !== array_slice(array_keys($plan), 0, count($previous))) {
                throw new RuntimeException('Migration order mismatch');
            }
            foreach ($plan as $name => [$hash, $parts]) {
                if (in_array($name, $previous, true)) {
                    continue;
                }
                $insert = $this->db->prepare("INSERT INTO $meta.history (name,checksum,state) VALUES (?,?,'running')");
                $insert->execute([$name, $hash]);
                // MariaDB DDL implicitly commits: never pretend an interrupted migration rolled back.
                foreach ($parts as $part) {
                    $this->db->exec($part);
                }
                $finish = $this->db->prepare("UPDATE $meta.history SET state='applied', applied_at=UTC_TIMESTAMP(6) WHERE name=? AND state='running'");
                $finish->execute([$name]);
                if ($finish->rowCount() !== 1) {
                    throw new RuntimeException('Migration completion record failed');
                }
            }
        } finally {
            $release = $this->db->prepare('SELECT RELEASE_LOCK(?)');
            $release->execute([$lock]);
        }
    }
}
