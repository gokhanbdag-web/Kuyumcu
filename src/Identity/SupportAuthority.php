<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;
use PDO;

// Only the separately provisioned, non-web support authority may call these operations.
final class SupportAuthority
{
    public function __construct(private readonly PDO $db) {}
    public function setEnabled(bool $enabled): void
    {
        $q=$this->db->prepare('INSERT INTO support_control (id,enabled,epoch) VALUES (1,?,1) ON DUPLICATE KEY UPDATE epoch=epoch+IF(enabled<>VALUES(enabled),1,0),enabled=VALUES(enabled)');
        $q->execute([(int)$enabled]);
    }
    public function revokeExpert(string $id): bool
    {
        if(strlen($id)!==16)return false;
        $q=$this->db->prepare("UPDATE support_expert SET status='disabled',epoch=epoch+1 WHERE id=? AND status='active'");
        $q->execute([$id]);return $q->rowCount()===1;
    }
    // Import only credentials already registered and vetted by the independent authority.
    // This is NOT an authenticator registration or attestation ceremony.
    public function importVerifiedExpert(string $id,string $publicKey,string $credentialId,string $pem): bool
    {
        if(strlen($id)!==16 || strlen($publicKey)!==32 || $credentialId==='' || strlen($credentialId)>1024)return false;
        $key=openssl_pkey_get_public($pem);
        if($key===false)return false;
        $d=openssl_pkey_get_details($key);
        if(!$d || $d['type']!==OPENSSL_KEYTYPE_EC || ($d['ec']['curve_name']??null)!=='prime256v1')return false;
        $q=$this->db->prepare("INSERT INTO support_expert(id,public_key,epoch,status,webauthn_credential,webauthn_counter) VALUES (?,?,1,'active',?,0)");
        $q->execute([$id,$publicKey,json_encode(['id'=>base64_encode($credentialId),'pem'=>$d['key']],JSON_THROW_ON_ERROR)]);
        return $q->rowCount()===1;
    }
}
