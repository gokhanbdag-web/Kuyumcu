<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;

// Internal account reference for entitlement calculation, NOT authenticated session evidence.
final readonly class Principal
{
    public function __construct(
        public Realm $realm,
        public string $id,
        public ?string $tenant,
        public ?string $epoch
    ) {
        if (strlen($id) !== 16 || ($realm === Realm::Staff) !== ($tenant !== null) || ($tenant !== null && strlen($tenant) !== 16)) {
            throw new \InvalidArgumentException('Invalid identity scope');
        }
    }
}
