<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;

// K08 deliberately has no authenticated session issuer. K09 must install a
// verified session resolver before any permission can authorize an operation.
final class AuthorizationGate
{
    public function allowsStaff(mixed $identity, string $tenant, string $branch, string $permission): bool
    {
        return false;
    }
    public function allowsAdmin(mixed $identity, string $permission): bool
    {
        return false;
    }
}
