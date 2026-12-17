<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;
use Kuyumcu\Infrastructure\{Connections,Domain};

final class IdentityServices
{
    public function __construct(private readonly Connections $connections,private readonly string $dummyHash) {}
    public function warehouseStock(): WarehouseStockReader
    {
        return new WarehouseStockReader($this->connections->warehouseReader());
    }
    public function sellerVerification(#[\SensitiveParameter] string $key): SellerVerification
    {
        return new SellerVerification($this->connections->sellerVerification(),$key);
    }
    public function credentials(): Credentials
    {
        return new Credentials($this->connections->open(Domain::Identity),$this->dummyHash);
    }
    public function authorization(): AuthorizationGate
    {
        return new AuthorizationGate($this->connections->open(Domain::Identity));
    }
    public function login(#[\SensitiveParameter] string $mfaKey,?WebAuthnAssertion $adminWebAuthn=null): LoginService
    {
        $db=$this->connections->open(Domain::Identity);
        return new LoginService($db,new Credentials($db,$this->dummyHash),new Totp($mfaKey),$adminWebAuthn);
    }
    public function rotation(#[\SensitiveParameter] string $mfaKey): FactorRotation
    {
        return new FactorRotation($this->connections->open(Domain::Identity),new Totp($mfaKey));
    }
    public function enrollment(#[\SensitiveParameter] string $key): FactorEnrollment
    {
        return new FactorEnrollment($this->connections->open(Domain::Identity),new Totp($key));
    }
}
