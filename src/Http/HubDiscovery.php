<?php
declare(strict_types=1);
namespace Kuyumcu\Http;

/** Server-only client. Origin, identity and delegation come from trusted provisioning, never request parameters. */
final class HubDiscovery
{
    public function __construct(
        private readonly string $origin, private readonly string $issuer, private readonly string $audience,
        private readonly string $keyId, #[\SensitiveParameter] private readonly string $secret,
        private readonly ?string $ca=null
    ) {
        if (!preg_match('~^https://[a-zA-Z0-9.-]+(:[0-9]{1,5})?$~D',$origin) ||
            !preg_match('/^[0-9a-f]{32}$/D',$keyId)||strlen($secret)!==SODIUM_CRYPTO_SIGN_SECRETKEYBYTES)
            throw new \InvalidArgumentException('Invalid service configuration');
    }

    public function request(string $grant,string $subject): array
    {
        if (!preg_match('/^[a-f0-9]{32}$/D',$grant)||!preg_match('/^[a-zA-Z0-9._:-]{1,190}$/D',$subject))
            throw new \InvalidArgumentException('Invalid delegation');
        $now=time();
        $digest=hash('sha256',json_encode(['sdk.discovery','1'],JSON_THROW_ON_ERROR));
        $claim=['issuer'=>$this->issuer,'audience'=>$this->audience,'key_id'=>$this->keyId,
            'nonce'=>bin2hex(random_bytes(32)),'issued_at'=>$now,'expires_at'=>$now+30,'operation'=>'connection.read',
            'payload_hash'=>hash('sha256',json_encode([$grant,$subject,$digest],JSON_THROW_ON_ERROR))];
        $signature=sodium_crypto_sign_detached("kodpazar/h02/service/v1\n".json_encode($claim,JSON_THROW_ON_ERROR),$this->secret);
        return ['assertion'=>$claim,'signature'=>base64_encode($signature),'subject'=>$subject,'grant'=>$grant,'client_version'=>'1'];
    }

    public function discover(string $grant,string $subject,string $module,string $sector): array
    {
        $ch=curl_init($this->origin.'/index.php?r=api/hub/v1/discover');
        curl_setopt_array($ch,[CURLOPT_POSTFIELDS=>json_encode($this->request($grant,$subject),JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json'],
            CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>10,
            CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_SSL_VERIFYPEER=>true]);
        if ($this->ca!==null) curl_setopt($ch,CURLOPT_CAINFO,$this->ca);
        $reply=curl_exec($ch);
        $code=curl_getinfo($ch,CURLINFO_HTTP_CODE);
        if ($code!==200||!is_string($reply)||strlen($reply)>1048576) throw new \RuntimeException('Hub unavailable',$code);
        $data=json_decode($reply,true,32,JSON_THROW_ON_ERROR);
        if (($data['module']??null)!==$module||($data['sector']??null)!==$sector||
            ($data['schema_version']??null)!=='1'||!is_string($data['min_client']??null)||
            version_compare('1',$data['min_client'],'<')||!is_array($data['operations']??null)||!$data['operations'])
            throw new \UnexpectedValueException('Incompatible Hub metadata');
        return ['module'=>$module,'sector'=>$sector,'operations'=>array_keys($data['operations'])];
    }
}
