<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;
use Kuyumcu\Infrastructure\{Connections,Domain};

final class IdentityServices
{
    public function __construct(private readonly Connections $connections, private readonly string $dummyHash) {}
    public function credentials(): Credentials
    {
        return new Credentials($this->connections->open(Domain::Identity),$this->dummyHash);
    }
    public function staffPolicy(): StaffPolicy
    {
        return new StaffPolicy($this->connections->open(Domain::Identity));
    }
    public function adminPolicy(): AdminPolicy
    {
        return new AdminPolicy($this->connections->open(Domain::Identity));
    }
}
