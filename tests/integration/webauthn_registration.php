<?php
declare(strict_types=1);

// Included after security.php's existing regressions; no replacement of prior tests.
use Kuyumcu\Identity\{Realm,Credentials,SessionStore,WebAuthnRegistration,WebAuthnAssertion,PrivilegedRegistration};
use Kuyumcu\Infrastructure\Grants;

function waHead(int $major,int $n): string {
    if($n<24)return chr(($major<<5)|$n);
    if($n<256)return chr(($major<<5)|24).chr($n);
    return chr(($major<<5)|25).pack('n',$n);
}
function waInt(int $n): string {return $n<0?waHead(1,-1-$n):waHead(0,$n);}
function waBytes(string $s): string {return waHead(2,strlen($s)).$s;}
function waText(string $s): string {return waHead(3,strlen($s)).$s;}
function waMap(array $entries): string {return waHead(5,count($entries)).implode('', $entries);}
function waCert(): array {
    $key=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_EC,'curve_name'=>'prime256v1']);
    if($key===false)throw new RuntimeException('attestation key');
    $file=tempnam(sys_get_temp_dir(),'k09-cert-');
    try {
        file_put_contents($file,"[req]\ndistinguished_name=dn\n[dn]\n[leaf]\nbasicConstraints=critical,CA:FALSE\nkeyUsage=critical,digitalSignature\n");
        $opts=['config'=>$file,'digest_alg'=>'sha256'];
        $csr=openssl_csr_new(['commonName'=>'K09 disposable attestation','organizationalUnitName'=>'Authenticator Attestation'], $key,$opts);
        if($csr===false)throw new RuntimeException('attestation CSR');
        $cert=openssl_csr_sign($csr,null,$key,1,$opts+['x509_extensions'=>'leaf']);
        if($cert===false||!openssl_x509_export($cert,$pem))throw new RuntimeException('attestation cert');
        $der=base64_decode(preg_replace('/-----[^-]+-----|\s+/','',$pem),true);
        if($der===false)throw new RuntimeException('attestation DER');
        return [$key,$der];
    }finally{unlink($file);}
}
function waFixture(string $nonce,string $rp,string $origin,array $cert,array $options=[]): array {
    [$attKey,$der]=$cert;
    $key=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_EC,'curve_name'=>'prime256v1']);
    $ec=openssl_pkey_get_details($key)['ec'];
    $x=str_pad($ec['x'],32,"\0",STR_PAD_LEFT);$y=str_pad($ec['y'],32,"\0",STR_PAD_LEFT);
    $credential=random_bytes(32);
    $client=json_encode(array_merge(['type'=>'webauthn.create','challenge'=>WebAuthnAssertion::b64($nonce),'origin'=>$origin,'crossOrigin'=>false],$options['client']??[]),JSON_THROW_ON_ERROR);
    $cose=waMap([waInt(1).waInt(2),waInt(3).waInt(-7),waInt(-1).waInt(1),waInt(-2).waBytes($x),waInt(-3).waBytes($y)]);
    $auth=hash('sha256',$options['rp']??$rp,true).chr($options['flags']??0x45).pack('N',0).str_repeat("\0",16).pack('n',strlen($credential)).$credential.$cose;
    if(!openssl_sign($auth.hash('sha256',$client,true),$sig,$attKey,OPENSSL_ALGO_SHA256))throw new RuntimeException('attestation sign');
    if(isset($options['badSignature']))$sig=random_bytes(64);
    $stmt=waMap([waText('alg').waInt(-7),waText('sig').waBytes($sig),waText('x5c').waHead(4,1).waBytes($der)]);
    $object=waMap([waText('fmt').waText($options['fmt']??'packed'),waText('authData').waBytes($auth),waText('attStmt').$stmt]);
    return [$client,$object,$credential,$key];
}
function waNonce(string $value):string {
    $raw=base64_decode(strtr($value,'-_','+/'),true);
    if($raw===false||strlen($raw)!==32)throw new RuntimeException('invalid challenge');
    return $raw;
}
$adminCert=waCert();$supportCert=waCert();
$adminReg=new WebAuthnRegistration('admin.example.test','https://admin.example.test',[hash('sha256',$adminCert[1])]);
$supportReg=new WebAuthnRegistration('support.example.test','https://support.example.test',[hash('sha256',$supportCert[1])]);
$nonce=random_bytes(32);
$valid=waFixture($nonce,'admin.example.test','https://admin.example.test',$adminCert);
identityCheck($adminReg->verify($nonce,$valid[0],$valid[1],$valid[2])!==null,'packed ES256 signed attestation with pinned leaf');
foreach([
    'foreign origin'=>['client'=>['origin'=>'https://support.example.test']],
    'foreign RP'=>['rp'=>'support.example.test'],
    'wrong challenge'=>['client'=>['challenge'=>WebAuthnAssertion::b64(random_bytes(32))]],
    'no UV'=>['flags'=>0x41],
    'no AT'=>['flags'=>0x05],
    'cross origin'=>['client'=>['crossOrigin'=>true]],
    'wrong ceremony'=>['client'=>['type'=>'webauthn.get']],
    'none fallback'=>['fmt'=>'none'],
    'bad signature'=>['badSignature'=>true]
] as $reason=>$options){
    $bad=waFixture($nonce,'admin.example.test','https://admin.example.test',$adminCert,$options);
    identityCheck($adminReg->verify($nonce,$bad[0],$bad[1],$bad[2])===null,'attestation rejects '.$reason);
}
$foreign=waFixture($nonce,'admin.example.test','https://admin.example.test',$supportCert);
identityCheck($adminReg->verify($nonce,$foreign[0],$foreign[1],$foreign[2])===null,'attestation rejects foreign trust root');
identityCheck($adminReg->verify($nonce,$valid[0],$valid[1]."\0",$valid[2])===null,'attestation rejects trailing CBOR');
identityCheck($adminReg->verify($nonce,$valid[0],substr($valid[1],0,-1),$valid[2])===null,'attestation rejects truncated CBOR');
identityCheck($adminReg->verify($nonce,$valid[0],$valid[1],random_bytes(32))===null,'attestation rejects foreign credential');

foreach([false,true] as $supportRealm){
    $kind=$supportRealm?'SUPPORT':'ADMIN';$user='scope011_'.strtolower($kind).'_register';$pw=bin2hex(random_bytes(24));
    (new Grants($root,'scope011'))->provisionRegistration($supportRealm,$user,$pw,'%');
    putenv('KUYUMCU_'.$kind.'_REGISTRATION_USER='.$user);putenv('KUYUMCU_'.$kind.'_REGISTRATION_PASSWORD='.$pw);
}
$adminRegDb=$con->registration(false);$supportRegDb=$con->registration(true);
$adminAuthority=new PrivilegedRegistration($adminRegDb,$adminReg,false);
$supportAuthority=new PrivilegedRegistration($supportRegDb,$supportReg,true);
$newAdmin=random_bytes(16);$newPass=bin2hex(random_bytes(24));
sql($db,'INSERT INTO platform_admin(id,login_normalized,password_hash,status,auth_epoch) VALUES (?,?,?,?,1)',[$newAdmin,'attested@example.test',Credentials::hash($newPass),'active']);
$grant=$adminAuthority->issue($newAdmin);
identityCheck(is_array($grant),'trusted administrator registration grant');
$proof=$adminLogin->begin(Realm::Admin,'attested@example.test',$newPass);
identityCheck(is_string($proof),'administrator registration password challenge');
$nonce=waNonce($grant['challenge']);
$fixture=waFixture($nonce,'admin.example.test','https://admin.example.test',$adminCert);
[$client,$object,$credential,$registeredKey]=$fixture;
identityCheck($adminAuthority->complete(SessionStore::token(),$proof,$client,$object,$credential)===null,'administrator forged enrollment grant denied');
identityCheck($adminAuthority->complete($grant['grant'],SessionStore::token(),$client,$object,$credential)===null,'administrator password proof required');
identityCheck($adminAuthority->complete($grant['grant'],$proof,$client,$object."\0",$credential)===null,'administrator invalid attestation denied');
$factorId=$adminAuthority->complete($grant['grant'],$proof,$client,$object,$credential);
identityCheck(is_string($factorId)&&strlen($factorId)===16,'administrator attestation enrollment committed');
identityCheck($adminAuthority->complete($grant['grant'],$proof,$client,$object,$credential)===null,'administrator registration replay denied');
identityCheck($adminAuthority->issue($newAdmin)===null,'administrator duplicate initial enrollment denied');
$next=$adminLogin->begin(Realm::Admin,'attested@example.test',$newPass);
$client=json_encode(['type'=>'webauthn.get','challenge'=>WebAuthnAssertion::b64(hex2bin($next)),'origin'=>'https://admin.example.test'],JSON_THROW_ON_ERROR);
$auth=hash('sha256','admin.example.test',true).chr(5).pack('N',1);
openssl_sign($auth.hash('sha256',$client,true),$sig,$registeredKey,OPENSSL_ALGO_SHA256);
$session=$adminLogin->complete($next,Realm::Admin,$factorId,'',null,['id'=>$credential,'clientData'=>$client,'authData'=>$auth,'signature'=>$sig]);
identityCheck(is_string($session)&&$store->resolve($session,Realm::Admin)!==null,'registered administrator key authenticates');
$expert=random_bytes(16);$kp=sodium_crypto_sign_keypair();$pk=sodium_crypto_sign_publickey($kp);$sk=sodium_crypto_sign_secretkey($kp);
$grant=$supportAuthority->issue($expert,$pk);
identityCheck(is_array($grant),'independent support registration grant');
$nonce=waNonce($grant['challenge']);
$fixture=waFixture($nonce,'support.example.test','https://support.example.test',$supportCert);
[$client,$object,$credential]=$fixture;
$proof=base64_encode(sodium_crypto_sign_detached(PrivilegedRegistration::expertMessage($nonce,$expert),$sk));
identityCheck($supportAuthority->complete($grant['grant'],base64_encode(random_bytes(64)),$client,$object,$credential)===null,'support expert key possession required');
identityCheck($supportAuthority->complete($grant['grant'],$proof,$client,$object,$credential)===$expert,'independent support attestation enrollment committed');
identityCheck($supportAuthority->complete($grant['grant'],$proof,$client,$object,$credential)===null,'support registration replay denied');
identityCheck($supportAuthority->issue($expert,$pk)===null,'support duplicate registration denied');
foreach([
    [$db,'SELECT * FROM admin_webauthn_grant'],
    [$ops,'SELECT * FROM support_webauthn_grant'],
    [$limited,'SELECT * FROM support_webauthn_grant'],
    [$authorityDb,'INSERT INTO support_expert(id,public_key,epoch,status) VALUES (RANDOM_BYTES(16),RANDOM_BYTES(32),1,\'active\')'],
    [$adminRegDb,'SELECT password_hash FROM platform_admin'],
    [$adminRegDb,'DELETE FROM admin_webauthn_grant'],
    [$supportRegDb,'UPDATE support_control SET enabled=1'],
    [$supportRegDb,'UPDATE support_expert SET epoch=99'],
    [$supportRegDb,'SELECT * FROM scope011_identity.admin_webauthn_grant']
] as [$connection,$query]){
    try{$connection->query($query);throw new RuntimeException('registration privilege bypass');}
    catch(PDOException $e){identityCheck(in_array((int)$e->errorInfo[1],[1044,1142,1143],true),'registration boundary: '.$query);}
}
