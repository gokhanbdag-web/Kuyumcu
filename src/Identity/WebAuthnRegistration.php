<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;

// Restricted packed ES256 attestation profile. Trust is explicitly pinned to
// independently vetted attestation certificates. No self/none fallback.
final class WebAuthnRegistration
{
    public function __construct(private readonly string $rpId,private readonly string $origin,private readonly array $trustedFingerprints)
    {
        new WebAuthnAssertion($rpId,$origin);
        if (!$trustedFingerprints) throw new \InvalidArgumentException('Attestation trust required');
        foreach($trustedFingerprints as $fingerprint) {
            if (!is_string($fingerprint)||!preg_match('/\A[0-9a-f]{64}\z/D',$fingerprint)) throw new \InvalidArgumentException('Invalid attestation fingerprint');
        }
    }
    // Bounded definite-length CBOR subset. Maps preserve typed keys, reject
    // duplicates, tags, indefinite lengths, unsupported types and trailing bytes.
    private static function read(string $data,int &$offset,int $depth=0): mixed
    {
        if($depth>8||$offset>=strlen($data)) throw new \UnexpectedValueException('CBOR bounds');
        $head=ord($data[$offset++]);$major=$head>>5;$n=$head&31;
        if($n>=24){
            $size=match($n){24=>1,25=>2,26=>4,default=>throw new \UnexpectedValueException('CBOR length')};
            if($offset+$size>strlen($data))throw new \UnexpectedValueException('CBOR truncated');
            $n=0;for($i=0;$i<$size;$i++)$n=($n<<8)|ord($data[$offset++]);
            if($n>65536)throw new \UnexpectedValueException('CBOR limit');
        }
        if($major===0)return $n;
        if($major===1)return -1-$n;
        if($major===2||$major===3){
            if($offset+$n>strlen($data))throw new \UnexpectedValueException('CBOR string');
            $s=substr($data,$offset,$n);$offset+=$n;
            return [$major,$s];
        }
        if($major===4){
            if($n>16)throw new \UnexpectedValueException('CBOR array');
            $a=[];for($i=0;$i<$n;$i++)$a[]=self::read($data,$offset,$depth+1);
            return [4,$a];
        }
        if($major===5){
            if($n>16)throw new \UnexpectedValueException('CBOR map');
            $a=[];
            for($i=0;$i<$n;$i++){
                $k=self::read($data,$offset,$depth+1);
                if(is_int($k))$key='i'.$k;
                elseif(is_array($k)&&$k[0]===3)$key='s'.$k[1];
                else throw new \UnexpectedValueException('CBOR key');
                if(array_key_exists($key,$a))throw new \UnexpectedValueException('CBOR duplicate');
                $a[$key]=self::read($data,$offset,$depth+1);
            }
            return [5,$a];
        }
        throw new \UnexpectedValueException('CBOR unsupported');
    }
    private static function typed(mixed $value,int $type): mixed
    {
        if(!is_array($value)||$value[0]!==$type)throw new \UnexpectedValueException('CBOR type');
        return $value[1];
    }
    private static function pem(string $type,string $der): string
    {
        return "-----BEGIN $type-----\n".chunk_split(base64_encode($der),64,"\n")."-----END $type-----\n";
    }
    public function verify(string $challenge,string $clientData,string $attestationObject,string $credentialId): ?array
    {
        if(strlen($challenge)!==32||strlen($clientData)>8192||strlen($attestationObject)>32768||strlen($credentialId)<1||strlen($credentialId)>1024)return null;
        try {
            $client=json_decode($clientData,true,16,JSON_THROW_ON_ERROR);
            if(!is_array($client)||($client['type']??null)!=='webauthn.create'||
                ($client['challenge']??null)!==WebAuthnAssertion::b64($challenge)||($client['origin']??null)!==$this->origin||
                (array_key_exists('crossOrigin',$client)&&$client['crossOrigin']!==false)||array_key_exists('topOrigin',$client))return null;
            $pos=0;$obj=self::typed(self::read($attestationObject,$pos),5);
            if($pos!==strlen($attestationObject)||count($obj)!==3||self::typed($obj['sfmt']??null,3)!=='packed')return null;
            $auth=self::typed($obj['sauthData']??null,2);
            $stmt=self::typed($obj['sattStmt']??null,5);
            if(count($stmt)!==3||($stmt['salg']??null)!==-7)return null;
            $sig=self::typed($stmt['ssig']??null,2);
            $chain=self::typed($stmt['sx5c']??null,4);
            if(count($chain)!==1||strlen($sig)>80)return null;
            $cert=self::typed($chain[0],2);
            if(!in_array(hash('sha256',$cert),$this->trustedFingerprints,true))return null;
            if(strlen($auth)<56||!hash_equals(hash('sha256',$this->rpId,true),substr($auth,0,32))||ord($auth[32])!==0x45)return null;
            $counter=unpack('N',substr($auth,33,4))[1];
            $length=unpack('n',substr($auth,53,2))[1];
            if($length!==strlen($credentialId)||!hash_equals($credentialId,substr($auth,55,$length)))return null;
            $offset=55+$length;
            $cose=self::typed(self::read($auth,$offset),5);
            if($offset!==strlen($auth)||count($cose)!==5||($cose['i1']??null)!==2||($cose['i3']??null)!==-7||($cose['i-1']??null)!==1)return null;
            $x=self::typed($cose['i-2']??null,2);$y=self::typed($cose['i-3']??null,2);
            if(strlen($x)!==32||strlen($y)!==32)return null;
            $pem=self::pem('PUBLIC KEY',hex2bin('3059301306072a8648ce3d020106082a8648ce3d03010703420004').$x.$y);
            $key=openssl_pkey_get_public($pem);
            if($key===false)return null;
            $certificate=openssl_x509_read(self::pem('CERTIFICATE',$cert));
            if($certificate===false)return null;
            $info=openssl_x509_parse($certificate);
            if(!$info||$info['validFrom_time_t']>time()||$info['validTo_time_t']<time()||
                !str_contains($info['extensions']['basicConstraints']??'','CA:FALSE'))return null;
            $attKey=openssl_pkey_get_public($certificate);
            if($attKey===false)return null;
            $details=openssl_pkey_get_details($attKey);
            if(!$details||$details['type']!==OPENSSL_KEYTYPE_EC||($details['ec']['curve_name']??null)!=='prime256v1')return null;
            if(openssl_verify($auth.hash('sha256',$clientData,true),$sig,$attKey,OPENSSL_ALGO_SHA256)!==1)return null;
            return ['id'=>base64_encode($credentialId),'pem'=>$pem,'counter'=>$counter];
        } catch (\JsonException|\UnexpectedValueException|\ValueError) {return null;}
    }
}
