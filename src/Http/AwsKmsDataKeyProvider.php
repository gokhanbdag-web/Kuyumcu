<?php
declare(strict_types=1);

namespace Kuyumcu\Http;

use Closure;
use RuntimeException;

final class AwsKmsDataKeyProvider
{
    private readonly Closure $transport;
    private readonly Closure $clock;
    private readonly string $endpoint;

    public function __construct(
        private readonly string $region,
        private readonly string $keyId,
        private readonly string $accessKey,
        private readonly string $secretKey,
        private readonly ?string $sessionToken=null,
        ?string $endpoint=null,
        ?callable $transport=null,
        ?callable $clock=null
    ) {
        if(!preg_match('/\A[a-z]{2}(?:-gov)?-[a-z]+-\d\z/D',$region)||trim($keyId)===''||
            !preg_match('/\A[A-Z0-9]{8,32}\z/D',$accessKey)||strlen($secretKey)<32)
            throw new RuntimeException('AWS KMS configuration is incomplete');
        $this->endpoint=$endpoint??'https://kms.'.$region.'.amazonaws.com/';
        $parts=parse_url($this->endpoint);
        if(!is_array($parts)||($parts['scheme']??'')!=='https'||!isset($parts['host'])||
            isset($parts['user'])||isset($parts['pass'])||isset($parts['fragment'])||isset($parts['query']))
            throw new RuntimeException('AWS KMS endpoint must be an HTTPS origin');
        $this->transport=$transport!==null?Closure::fromCallable($transport):Closure::fromCallable([$this,'curlTransport']);
        $this->clock=$clock!==null?Closure::fromCallable($clock):static fn():string=>gmdate('Ymd\\THis\\Z');
    }

    public function keyReference(string $keyId): string
    {
        if($keyId==='')throw new RuntimeException('AWS KMS returned no key identity');
        return substr(hash('sha256',$keyId,true),0,16);
    }

    private function context(array $context): array
    {
        if($context===[]||count($context)>10)throw new RuntimeException('AWS KMS encryption context is invalid');
        $clean=[];
        foreach($context as $key=>$value){
            if(!is_string($key)||!preg_match('/\A[a-z][a-z0-9_.-]{0,63}\z/D',$key)||
                !is_string($value)||$value===''||strlen($value)>256)
                throw new RuntimeException('AWS KMS encryption context is invalid');
            $clean[$key]=$value;
        }
        ksort($clean,SORT_STRING);
        if(strlen(json_encode($clean,JSON_THROW_ON_ERROR))>4096)throw new RuntimeException('AWS KMS encryption context is too large');
        return $clean;
    }

    private static function requireSecureZeroization(): void
    {
        if(!function_exists('sodium_memzero'))
            throw new RuntimeException('Secure data-key zeroization is unavailable');
    }

    private static function erase(string &$secret): void
    {
        self::requireSecureZeroization();
        sodium_memzero($secret);
    }

    private function curlTransport(string $url,array $headers,string $body): array
    {
        if(!function_exists('curl_init'))throw new RuntimeException('AWS KMS transport is unavailable');
        $handle=curl_init($url);
        if($handle===false)throw new RuntimeException('AWS KMS transport could not initialize');
        $headerLines=[];
        foreach($headers as $name=>$value)$headerLines[]=$name.': '.$value;
        curl_setopt_array($handle,[
            CURLOPT_POST=>true,
            CURLOPT_POSTFIELDS=>$body,
            CURLOPT_HTTPHEADER=>$headerLines,
            CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_CONNECTTIMEOUT=>2,
            CURLOPT_TIMEOUT=>6,
            CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_SSL_VERIFYPEER=>true,
            CURLOPT_SSL_VERIFYHOST=>2,
        ]);
        $response=curl_exec($handle);
        $status=(int)curl_getinfo($handle,CURLINFO_RESPONSE_CODE);
        $error=curl_error($handle);
        curl_close($handle);
        if(!is_string($response))throw new RuntimeException('AWS KMS transport failed: '.$error);
        return [$status,$response];
    }

    private function call(string $operation,array $payload): array
    {
        $parts=parse_url($this->endpoint);
        $host=(string)$parts['host'];
        if(isset($parts['port']))$host.=':'.$parts['port'];
        $uri=(string)($parts['path']??'/');
        if($uri==='')$uri='/';
        ksort($payload,SORT_STRING);
        $body=json_encode($payload,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        $amzDate=($this->clock)();
        if(!is_string($amzDate)||!preg_match('/\A[0-9]{8}T[0-9]{6}Z\z/D',$amzDate))throw new RuntimeException('AWS KMS signing clock is invalid');
        $date=substr($amzDate,0,8);
        $headers=[
            'content-type'=>'application/x-amz-json-1.1',
            'host'=>$host,
            'x-amz-date'=>$amzDate,
            'x-amz-target'=>'TrentService.'.$operation,
        ];
        if($this->sessionToken!==null&&$this->sessionToken!=='')$headers['x-amz-security-token']=$this->sessionToken;
        ksort($headers,SORT_STRING);
        $canonicalHeaders='';
        foreach($headers as $name=>$value)$canonicalHeaders.=$name.':'.trim($value)."\n";
        $signedHeaders=implode(';',array_keys($headers));
        $canonicalRequest="POST\n".$uri."\n\n".$canonicalHeaders."\n".$signedHeaders."\n".hash('sha256',$body);
        $scope=$date.'/'.$this->region.'/kms/aws4_request';
        $stringToSign="AWS4-HMAC-SHA256\n".$amzDate."\n".$scope."\n".hash('sha256',$canonicalRequest);
        $dateKey=hash_hmac('sha256',$date,'AWS4'.$this->secretKey,true);
        $regionKey=hash_hmac('sha256',$this->region,$dateKey,true);
        $serviceKey=hash_hmac('sha256','kms',$regionKey,true);
        $signingKey=hash_hmac('sha256','aws4_request',$serviceKey,true);
        $signature=hash_hmac('sha256',$stringToSign,$signingKey);
        $headers['authorization']='AWS4-HMAC-SHA256 Credential='.$this->accessKey.'/'.$scope.', SignedHeaders='.$signedHeaders.', Signature='.$signature;
        [$status,$response]=($this->transport)($this->endpoint,$headers,$body);
        if(!is_int($status)||$status<200||$status>=300)throw new RuntimeException('AWS KMS '.$operation.' failed (HTTP '.(int)$status.')');
        try{$decoded=json_decode($response,true,16,JSON_THROW_ON_ERROR);}catch(\JsonException){throw new RuntimeException('AWS KMS returned an invalid response');}
        if(!is_array($decoded))throw new RuntimeException('AWS KMS returned an invalid response');
        return $decoded;
    }

    public function generateDataKey(array $context): array
    {
        self::requireSecureZeroization();
        $response=$this->call('GenerateDataKey',[
            'KeyId'=>$this->keyId,
            'KeySpec'=>'AES_256',
            'EncryptionContext'=>$this->context($context),
        ]);
        $plain=is_string($response['Plaintext']??null)?base64_decode($response['Plaintext'],true):false;
        $wrapped=is_string($response['CiphertextBlob']??null)?base64_decode($response['CiphertextBlob'],true):false;
        $keyId=$response['KeyId']??null;
        if(!is_string($plain)||strlen($plain)!==32||!is_string($wrapped)||strlen($wrapped)<32||strlen($wrapped)>8192||
            !is_string($keyId)||$keyId==='') {
            if(is_string($plain))self::erase($plain);
            throw new RuntimeException('AWS KMS returned invalid data-key material');
        }
        return ['plaintext_key'=>$plain,'wrapped_key'=>$wrapped,'key_id'=>$keyId,'key_ref'=>$this->keyReference($keyId)];
    }

    public function decryptDataKey(string $wrappedKey,array $context,string $expectedKeyRef): string
    {
        self::requireSecureZeroization();
        if(strlen($wrappedKey)<32||strlen($wrappedKey)>8192||strlen($expectedKeyRef)!==16)
            throw new RuntimeException('Wrapped support key is invalid');
        $response=$this->call('Decrypt',[
            'CiphertextBlob'=>base64_encode($wrappedKey),
            'EncryptionContext'=>$this->context($context),
        ]);
        $plain=is_string($response['Plaintext']??null)?base64_decode($response['Plaintext'],true):false;
        $keyId=$response['KeyId']??null;
        if(!is_string($plain)||strlen($plain)!==32||!is_string($keyId)||!hash_equals($expectedKeyRef,$this->keyReference($keyId))){
            if(is_string($plain))self::erase($plain);
            throw new RuntimeException('AWS KMS key identity or plaintext is invalid');
        }
        return $plain;
    }
}
