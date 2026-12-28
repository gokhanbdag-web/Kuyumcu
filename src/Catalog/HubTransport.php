<?php
declare(strict_types=1);
namespace Kuyumcu\Catalog;

/** Operator-provisioned target only. No incoming HTTP parameters or per-seller keys. */
final class HubTransport
{
    public function __construct(
        private readonly string $origin,private readonly string $issuer,private readonly string $audience,
        private readonly string $keyId,#[\SensitiveParameter] private readonly string $secret,
        private readonly ?string $ca=null
    ) {
        if(!preg_match('~\Ahttps://[a-zA-Z0-9.-]+(:[0-9]{1,5})?\z~D',$origin)||
           !preg_match('/\A[a-zA-Z0-9._:-]{1,120}\z/D',$issuer)||!preg_match('/\A[a-zA-Z0-9._:-]{1,120}\z/D',$audience)||
           !preg_match('/\A[0-9a-f]{32}\z/D',$keyId)||strlen($secret)!==SODIUM_CRYPTO_SIGN_SECRETKEYBYTES)
            throw new \InvalidArgumentException('Invalid catalog configuration');
    }

    public function __invoke(string $action,array $args): array
    {
        if(!in_array($action,['catalog-snapshot','catalog-categories','catalog-attributes','catalog-values','catalog-receipt','catalog-ack'],true))
            throw new \InvalidArgumentException('Unsupported catalog request');
        $now=time();
        $claim=['issuer'=>$this->issuer,'audience'=>$this->audience,'key_id'=>$this->keyId,'nonce'=>bin2hex(random_bytes(32)),
            'issued_at'=>$now,'expires_at'=>$now+30,'operation'=>$action==='catalog-ack'?'catalog.ack':'catalog.read',
            'payload_hash'=>hash('sha256',json_encode(['h05.catalog',$action,$args],JSON_THROW_ON_ERROR))];
        $signature=sodium_crypto_sign_detached("kodpazar/h02/service/v1\n".json_encode($claim,JSON_THROW_ON_ERROR),$this->secret);
        $body=json_encode(['assertion'=>$claim,'signature'=>base64_encode($signature),'arguments'=>$args],JSON_THROW_ON_ERROR);
        $reply='';
        $ch=curl_init($this->origin.'/index.php?r=api/hub/v1/'.$action);
        curl_setopt_array($ch,[CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json'],
            CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>30,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_SSL_VERIFYPEER=>true,
            CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$reply):int{
                if(strlen($reply)+strlen($chunk)>8388608)return 0;
                $reply.=$chunk;
                return strlen($chunk);
            }]);
        if($this->ca!==null)curl_setopt($ch,CURLOPT_CAINFO,$this->ca);
        $ok=curl_exec($ch);
        $status=curl_getinfo($ch,CURLINFO_HTTP_CODE);
        if(!$ok||$status!==200)throw new \RuntimeException('Catalog unavailable',$status);
        $data=json_decode($reply,true,64,JSON_THROW_ON_ERROR);
        if(!is_array($data))throw new \UnexpectedValueException('Invalid catalog page');
        return $data;
    }
}
