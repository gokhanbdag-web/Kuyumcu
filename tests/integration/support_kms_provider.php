<?php
declare(strict_types=1);

use Kuyumcu\Http\AwsKmsDataKeyProvider;

require_once dirname(__DIR__,2).'/bootstrap.php';

function kmsCheck(bool $condition,string $label): void
{
    if(!$condition)throw new RuntimeException('FAIL '.$label);
    echo 'PASS '.$label.PHP_EOL;
}

$context=[
    'ticket_id'=>'9999aaaabbbbccccddddeeeeffff0000',
    'message_id'=>'11112222333344445555666677778888',
    'customer_id'=>'00112233445566778899aabbccddeeff',
    'purpose'=>'account',
    'schema'=>'kuyumcu.support-message.v1',
];
$keyId='arn:aws:kms:us-east-1:111122223333:key/12345678-1234-4234-8234-123456789012';
$plain=str_repeat('P',32);
$wrapped=str_repeat('W',48);
$requests=[];
$transport=static function(string $url,array $headers,string $body)use(&$requests,$keyId,$plain,$wrapped):array {
    $requests[]=['url'=>$url,'headers'=>$headers,'body'=>$body];
    if(($headers['x-amz-target']??'')==='TrentService.GenerateDataKey')
        return [200,json_encode(['Plaintext'=>base64_encode($plain),'CiphertextBlob'=>base64_encode($wrapped),'KeyId'=>$keyId],JSON_THROW_ON_ERROR)];
    if(($headers['x-amz-target']??'')==='TrentService.Decrypt')
        return [200,json_encode(['Plaintext'=>base64_encode($plain),'KeyId'=>$keyId],JSON_THROW_ON_ERROR)];
    return [400,'{}'];
};
$provider=new AwsKmsDataKeyProvider(
    'us-east-1','alias/kuyumcu-support-test','AKIDEXAMPLE',
    'wJalrXUtnFEMI/K7MDENG+bPxRfiCYEXAMPLEKEY',null,null,$transport,
    static fn():string=>'20150830T123600Z'
);
$material=$provider->generateDataKey($context);
kmsCheck($material['plaintext_key']===$plain&&$material['wrapped_key']===$wrapped,'GenerateDataKey validates 256-bit plaintext and wrapped key');
kmsCheck($material['key_id']===$keyId&&hash_equals($material['key_ref'],$provider->keyReference($keyId)),'KMS key identity pinned to 128-bit key reference');
$generate=$requests[0];
kmsCheck($generate['url']==='https://kms.us-east-1.amazonaws.com/','KMS uses regional HTTPS endpoint');
kmsCheck(($generate['headers']['authorization']??'')==='AWS4-HMAC-SHA256 Credential=AKIDEXAMPLE/20150830/us-east-1/kms/aws4_request, SignedHeaders=content-type;host;x-amz-date;x-amz-target, Signature=07935ac6da9f00dc6851ff108d1e212d43f9c47c27710bcf714a592a0532907a','AWS SigV4 canonical request signature matches fixed vector');
$decoded=json_decode($generate['body'],true,16,JSON_THROW_ON_ERROR);
$expectedContext=$context;ksort($expectedContext,SORT_STRING);
kmsCheck($decoded['KeyId']==='alias/kuyumcu-support-test'&&$decoded['KeySpec']==='AES_256'&&$decoded['EncryptionContext']===$expectedContext,'GenerateDataKey binds immutable message context');
$recovered=$provider->decryptDataKey($wrapped,$context,$material['key_ref']);
kmsCheck($recovered===$plain,'Decrypt restores data key under identical encryption context');
$wrongReferenceRejected=false;
try{$provider->decryptDataKey($wrapped,$context,str_repeat("\x00",16));}
catch(RuntimeException){$wrongReferenceRejected=true;}
kmsCheck($wrongReferenceRejected,'wrong key reference rejected');
$denied=new AwsKmsDataKeyProvider('us-east-1','alias/kuyumcu-support-test','AKIDEXAMPLE',
    'wJalrXUtnFEMI/K7MDENG+bPxRfiCYEXAMPLEKEY',null,null,
    static fn():array=>[400,'{"__type":"AccessDeniedException"}'],
    static fn():string=>'20150830T123600Z');
$kmsDenied=false;
try{$denied->generateDataKey($context);}
catch(RuntimeException){$kmsDenied=true;}
kmsCheck($kmsDenied,'KMS denial fails closed');
kmsCheck(count($requests)===3,'KMS calls are bounded to requested generate/decrypt operations');


$invalidPlainProvider=new AwsKmsDataKeyProvider('us-east-1','alias/kuyumcu-support-test','AKIDEXAMPLE',
    'wJalrXUtnFEMI/K7MDENG+bPxRfiCYEXAMPLEKEY',null,null,
    static fn():array=>[200,json_encode(['Plaintext'=>base64_encode(str_repeat('X',31)),'KeyId'=>$keyId],JSON_THROW_ON_ERROR)],
    static fn():string=>'20150830T123600Z');
$invalidPlainRejected=false;
try{$invalidPlainProvider->decryptDataKey($wrapped,$context,$provider->keyReference($keyId));}
catch(RuntimeException){$invalidPlainRejected=true;}
kmsCheck($invalidPlainRejected,'Decrypt rejects and erases non-256-bit plaintext data keys');
