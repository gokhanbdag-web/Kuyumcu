#!/usr/bin/env php
<?php
declare(strict_types=1);

require_once dirname(__DIR__).'/bootstrap.php';

use Kuyumcu\Http\AwsKmsDataKeyProvider;

try {
    $token=getenv('AWS_SESSION_TOKEN');
    $endpoint=getenv('KUYUMCU_SUPPORT_KMS_ENDPOINT');
    $kms=new AwsKmsDataKeyProvider(
        (string)getenv('AWS_REGION'),
        (string)getenv('KUYUMCU_SUPPORT_KMS_KEY_ID'),
        (string)getenv('AWS_ACCESS_KEY_ID'),
        (string)getenv('AWS_SECRET_ACCESS_KEY'),
        ($token!==false&&$token!=='')?(string)$token:null,
        ($endpoint!==false&&$endpoint!=='')?(string)$endpoint:null
    );
    $context=[
        'ticket_id'=>bin2hex(random_bytes(16)),
        'message_id'=>bin2hex(random_bytes(16)),
        'customer_id'=>bin2hex(random_bytes(16)),
        'purpose'=>'kms-readiness',
        'schema'=>'kuyumcu.support-message.v1',
    ];
    $material=$kms->generateDataKey($context);
    $plain=$material['plaintext_key'];
    unset($material['plaintext_key']);
    $recovered=$kms->decryptDataKey($material['wrapped_key'],$context,$material['key_ref']);
    $matches=hash_equals($plain,$recovered);
    if(function_exists('sodium_memzero')){sodium_memzero($plain);sodium_memzero($recovered);}
    else{$plain=str_repeat("\0",strlen($plain));$recovered=str_repeat("\0",strlen($recovered));}
    if(!$matches)throw new RuntimeException('AWS KMS round-trip verification failed');
    fwrite(STDOUT,"AWS KMS GenerateDataKey/Decrypt and EncryptionContext verified. No key material was printed.\n");
    exit(0);
} catch(Throwable $error) {
    fwrite(STDERR,"AWS KMS readiness check failed closed: ".$error->getMessage()."\n");
    exit(1);
}
