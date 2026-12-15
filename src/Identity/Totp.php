<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;

final class Totp
{
    public function __construct(private readonly string $key)
    {
        if (strlen($key)!==SODIUM_CRYPTO_SECRETBOX_KEYBYTES) { throw new \InvalidArgumentException('MFA encryption key required'); }
    }
    public function protect(#[\SensitiveParameter] string $secret): string
    {
        if (strlen($secret)<20 || strlen($secret)>64) { throw new \InvalidArgumentException('Invalid TOTP secret'); }
        $nonce=random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return $nonce.sodium_crypto_secretbox($secret,$nonce,$this->key);
    }
    public static function code(#[\SensitiveParameter] string $secret,int $counter): string
    {
        $mac=hash_hmac('sha1',pack('N2',intdiv($counter,4294967296),$counter%4294967296),$secret,true);
        $offset=ord($mac[19])&15;
        return str_pad((string)((unpack('N',substr($mac,$offset,4))[1]&0x7fffffff)%1000000),6,'0',STR_PAD_LEFT);
    }
    public function matchesSecret(string $protected,#[\SensitiveParameter] string $candidate): bool
    {
        if(strlen($protected)<60)return false;
        $n=SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
        $secret=sodium_crypto_secretbox_open(substr($protected,$n),substr($protected,0,$n),$this->key);
        if($secret===false)return false;
        try {return hash_equals($secret,$candidate);}
        finally {sodium_memzero($secret);}
    }
    public function counter(string $protected,string $code,int $now,int $last): ?int
    {
        if (!preg_match('/\A[0-9]{6}\z/D',$code) || strlen($protected)<60) { return null; }
        $n=SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
        $secret=sodium_crypto_secretbox_open(substr($protected,$n),substr($protected,0,$n),$this->key);
        if ($secret===false) { return null; }
        try {
            $current=intdiv($now,30);
            foreach ([$current,$current-1,$current+1] as $step) {
                if ($step>$last && $step>=0 && hash_equals(self::code($secret,$step),$code)) { return $step; }
            }
            return null;
        } finally { sodium_memzero($secret); }
    }
}
