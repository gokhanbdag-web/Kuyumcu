<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;

// Narrow ES256 assertion verification for an already trusted registered credential.
// Registration/attestation, challenge persistence and transactional consumption belong to the caller.
final class WebAuthnAssertion
{
    public function __construct(private readonly string $rpId,private readonly string $origin)
    {
        if (!preg_match('/\A[a-z0-9]+(?:[.-][a-z0-9]+)+\z/D',$rpId) ||
            $origin!=='https://'.$rpId) {
            throw new \InvalidArgumentException('Exact HTTPS RP origin required');
        }
    }
    public static function b64(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes),'+/','-_'),'=');
    }
    // Inputs are decoded browser response bytes. Challenge is the original random binary nonce.
    public function verify(string $challenge,string $credentialId,string $registeredId,string $pem,
        string $clientData,string $authData,string $signature,int $lastCounter): ?int
    {
        if (strlen($challenge)<32 || strlen($challenge)>128 || $credentialId==='' ||
            strlen($credentialId)>1024 || !hash_equals($registeredId,$credentialId) ||
            strlen($clientData)>8192 || strlen($authData)!==37 || strlen($signature)>80 ||
            $lastCounter<0 || $lastCounter>4294967295) return null;
        try {$client=json_decode($clientData,true,16,JSON_THROW_ON_ERROR);}
        catch (\JsonException) {return null;}
        if (!is_array($client) || ($client['type']??null)!=='webauthn.get' ||
            ($client['challenge']??null)!==self::b64($challenge) ||
            ($client['origin']??null)!==$this->origin ||
            (array_key_exists('crossOrigin',$client)&&$client['crossOrigin']!==false) ||
            array_key_exists('topOrigin',$client)) return null;
        if (!hash_equals(hash('sha256',$this->rpId,true),substr($authData,0,32))) return null;
        $flags=ord($authData[32]);
        // UP + UV required; reject AT/ED and reserved bits. This profile excludes backup credentials.
        if ($flags!==0x05) return null;
        $counter=unpack('N',substr($authData,33,4))[1];
        if (($lastCounter!==0 || $counter!==0) && $counter<=$lastCounter) return null;
        $key=openssl_pkey_get_public($pem);
        if ($key===false) return null;
        $details=openssl_pkey_get_details($key);
        if (!$details || $details['type']!==OPENSSL_KEYTYPE_EC ||
            ($details['ec']['curve_name']??null)!=='prime256v1') return null;
        return openssl_verify($authData.hash('sha256',$clientData,true),$signature,$key,OPENSSL_ALGO_SHA256)===1?$counter:null;
    }
}
