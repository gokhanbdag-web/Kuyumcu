<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;
use PDO;

final class DeviceProof
{
    public function __construct(private readonly PDO $db) {}
    public function current(string $tenant,string $staff,string $device): ?array
    {
        $q=$this->db->prepare("SELECT d.id,d.branch_id,d.public_key,d.epoch FROM device d JOIN branch b ON b.tenant_id=d.tenant_id AND b.id=d.branch_id AND b.status='active' JOIN staff_branch sb ON sb.tenant_id=d.tenant_id AND sb.branch_id=d.branch_id AND sb.staff_id=? AND sb.status='active' WHERE d.tenant_id=? AND d.id=? AND d.status='active'");
        $q->execute([$staff,$tenant,$device]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    public static function verify(string $publicKey,string $message,string $signature): bool
    {
        $key=base64_decode($publicKey,true);
        $sig=base64_decode($signature,true);
        return $key!==false && $sig!==false && strlen($key)===32 && strlen($sig)===64 && sodium_crypto_sign_verify_detached($sig,$message,$key);
    }
    public static function loginMessage(string $challenge,string $tenant,string $account,string $device): string
    {
        return "kuyumcu/k09/staff-login/v1\0".$challenge.$tenant.$account.$device;
    }
}
