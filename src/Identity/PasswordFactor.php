<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;

// Account identification after password verification, never an authorization credential.
final readonly class PasswordFactor
{
    public function __construct(public Realm $realm, public string $id, public ?string $tenant, public ?string $epoch) {}
}
