<?php
declare(strict_types=1);
namespace Kuyumcu\Application;
use Kuyumcu\Infrastructure\Connections;
use Kuyumcu\Infrastructure\Domain;

final class Runtime
{
    public function __construct(private readonly Connections $connections) {}
    public function probe(Domain $domain): bool
    {
        $db = $this->connections->open($domain);
        return (int)$db->query('SELECT 1')->fetchColumn() === 1;
    }
}
