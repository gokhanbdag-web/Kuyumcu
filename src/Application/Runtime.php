<?php
declare(strict_types=1);
namespace Kuyumcu\Application;
use Kuyumcu\Infrastructure\Connections;
use Kuyumcu\Infrastructure\Domain;

final class Runtime
{
    public function __construct(private readonly Connections $connections) {}
    // A unit of work uses exactly one domain connection. No cross-domain transaction or external I/O.
    public function transaction(Domain $domain, callable $operation): mixed
    {
        $db = $this->connections->open($domain);
        $db->beginTransaction();
        try {
            $result = $operation($db);
            if (!$db->inTransaction()) {
                throw new \LogicException('Application operation ended its transaction');
            }
            $db->commit();
            return $result;
        } catch (\Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }
    }

    public function probe(Domain $domain): bool
    {
        $db = $this->connections->open($domain);
        return (int)$db->query('SELECT 1')->fetchColumn() === 1;
    }
}
