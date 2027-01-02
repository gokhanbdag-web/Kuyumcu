<?php
declare(strict_types=1);
use Kuyumcu\Infrastructure\Grants;
require_once __DIR__.'/http_contract.php';

(function() use ($root,$db,$con,$t,$other,$b,$w,$bucket,$token,$key,$sk,$device,$id,$role,$password): void {
    $work=sys_get_temp_dir().'/http-'.bin2hex(random_bytes(8));
    if (!mkdir($work,0700)) throw new RuntimeException('temp directory');
    $pass=bin2hex(random_bytes(24));
    (new Grants($root,'scope011'))->provisionHttp('scope011_http',$pass,'%');
    putenv('KUYUMCU_DB_PREFIX=scope011');
    putenv('KUYUMCU_HTTP_USER=scope011_http');
    putenv('KUYUMCU_HTTP_PASSWORD='.$pass);
    $authPass=bin2hex(random_bytes(24));
    (new Grants($root,'scope011'))->provisionHttpAuth('scope011_http_auth',$authPass,'%');
    putenv('KUYUMCU_HTTP_AUTH_USER=scope011_http_auth');
    putenv('KUYUMCU_HTTP_AUTH_PASSWORD='.$authPass);
    $buyerSupportPass=bin2hex(random_bytes(24));
    (new Grants($root,'scope011'))->provisionBuyerSupport('scope011_buyer_support',$buyerSupportPass,'%');
    putenv('KUYUMCU_BUYER_SUPPORT_USER=scope011_buyer_support');
    putenv('KUYUMCU_BUYER_SUPPORT_PASSWORD='.$buyerSupportPass);
    $buyerIdentityPass=bin2hex(random_bytes(24));
    (new Grants($root,'scope011'))->provisionBuyerSupportIdentity('scope011_buyer_support_identity',$buyerIdentityPass,'%');
    putenv('KUYUMCU_BUYER_SUPPORT_IDENTITY_USER=scope011_buyer_support_identity');
    putenv('KUYUMCU_BUYER_SUPPORT_IDENTITY_PASSWORD='.$buyerIdentityPass);
    putenv('KUYUMCU_SUPPORT_KEY_PROVIDER=local-test');
putenv('KUYUMCU_SUPPORT_ALLOW_LOCAL_TEST=1');
    putenv('KUYUMCU_SUPPORT_ENCRYPTION_KEY_HEX='.bin2hex(random_bytes(32)));
    putenv('KUYUMCU_SUPPORT_KEY_REF_HEX='.bin2hex(random_bytes(16)));
    putenv('KUYUMCU_SUPPORT_RETENTION_DAYS=365');
    $retentionPass=bin2hex(random_bytes(24));
    (new Grants($root,'scope011'))->provisionSupportRetention('scope011_support_retention',$retentionPass,'%');
    putenv('KUYUMCU_SUPPORT_RETENTION_USER=scope011_support_retention');
    putenv('KUYUMCU_SUPPORT_RETENTION_PASSWORD='.$retentionPass);
    $governancePass=bin2hex(random_bytes(24));
    (new Grants($root,'scope011'))->provisionSupportGovernance('scope011_support_governance',$governancePass,'%');
    putenv('KUYUMCU_SUPPORT_GOVERNANCE_USER=scope011_support_governance');
    putenv('KUYUMCU_SUPPORT_GOVERNANCE_PASSWORD='.$governancePass);
    $governanceIdentityPass=bin2hex(random_bytes(24));
    (new Grants($root,'scope011'))->provisionSupportGovernanceIdentity('scope011_support_gov_id',$governanceIdentityPass,'%');
    putenv('KUYUMCU_SUPPORT_GOVERNANCE_IDENTITY_USER=scope011_support_gov_id');
    putenv('KUYUMCU_SUPPORT_GOVERNANCE_IDENTITY_PASSWORD='.$governanceIdentityPass);

    $transcriptPass=bin2hex(random_bytes(24));
    (new Grants($root,'scope011'))->provisionSupportTranscriptReader('scope011_support_transcript',$transcriptPass,'%');
    putenv('KUYUMCU_SUPPORT_TRANSCRIPT_READER_USER=scope011_support_transcript');
    putenv('KUYUMCU_SUPPORT_TRANSCRIPT_READER_PASSWORD='.$transcriptPass);
    $transcriptIdentityPass=bin2hex(random_bytes(24));
    (new Grants($root,'scope011'))->provisionSupportTranscriptIdentity('scope011_support_transcript_id',$transcriptIdentityPass,'%');
    putenv('KUYUMCU_SUPPORT_TRANSCRIPT_IDENTITY_USER=scope011_support_transcript_id');
    putenv('KUYUMCU_SUPPORT_TRANSCRIPT_IDENTITY_PASSWORD='.$transcriptIdentityPass);
    $productPass=bin2hex(random_bytes(24));
    (new Grants($root,'scope011'))->provisionProductService('scope011_product_service',$productPass,'%');
    putenv('KUYUMCU_PRODUCT_SERVICE_USER=scope011_product_service');
    putenv('KUYUMCU_PRODUCT_SERVICE_PASSWORD='.$productPass);
    $productIdentityPass=bin2hex(random_bytes(24));
    (new Grants($root,'scope011'))->provisionProductMediaIdentity('scope011_product_identity',$productIdentityPass,'%');
    putenv('KUYUMCU_PRODUCT_MEDIA_IDENTITY_USER=scope011_product_identity');
    putenv('KUYUMCU_PRODUCT_MEDIA_IDENTITY_PASSWORD='.$productIdentityPass);
    $mediaWriterPass=bin2hex(random_bytes(24));
    (new Grants($root,'scope011'))->provisionProductMediaWriter('scope011_product_media',$mediaWriterPass,'%');
    putenv('KUYUMCU_PRODUCT_MEDIA_WRITER_USER=scope011_product_media');
    putenv('KUYUMCU_PRODUCT_MEDIA_WRITER_PASSWORD='.$mediaWriterPass);
    $variantReaderPass=bin2hex(random_bytes(24));
    (new Grants($root,'scope011'))->provisionPublicVariantReader('scope011_variant_reader',$variantReaderPass,'%');
    putenv('KUYUMCU_PUBLIC_VARIANT_READER_USER=scope011_variant_reader');
    putenv('KUYUMCU_PUBLIC_VARIANT_READER_PASSWORD='.$variantReaderPass);
    putenv('KUYUMCU_PRIVATE_MEDIA_ROOT='.$work.'/private-media');
    putenv('KUYUMCU_HTTP_DIAGNOSTICS=1');
    putenv('KUYUMCU_MFA_KEY_HEX='.bin2hex($key));
    putenv('KUYUMCU_DUMMY_HASH='.\Kuyumcu\Identity\Credentials::hash(bin2hex(random_bytes(24))));
    putenv('KUYUMCU_ADMIN_RP=admin.example.test');
    $check=fn($ok,$label)=>identityCheck($ok,'K12 '.$label);
    $hit=function(string $path,int $expected,array $headers=[],?string $body=null,bool $tls=true,?string $peer=null)use($work,$check){
        $curl=curl_init(($tls?'https://127.0.0.1:18443':'http://127.0.0.1:18080').$path);
        curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CAINFO=>$work.'/cert',
            CURLOPT_HTTPHEADER=>$headers,CURLOPT_TIMEOUT=>6,CURLOPT_HEADER=>true,CURLINFO_HEADER_OUT=>true]);
        if ($peer!==null) curl_setopt($curl,CURLOPT_INTERFACE,$peer);
        if ($body!==null) curl_setopt($curl,CURLOPT_POSTFIELDS,$body);
        $reply=curl_exec($curl);
        if ($reply===false) throw new RuntimeException(curl_error($curl));
        $code=curl_getinfo($curl,CURLINFO_HTTP_CODE);
        if ($code!==$expected) {
            if (getenv('KUYUMCU_HTTP_DIAGNOSTICS')==='1') {
                $outgoing=(string)curl_getinfo($curl,CURLINFO_HEADER_OUT);
                $responseHeaderSize=(int)curl_getinfo($curl,CURLINFO_HEADER_SIZE);
                $responseHeaders=substr((string)$reply,0,$responseHeaderSize);
                foreach (explode("\r\n",$responseHeaders) as $observedLine) {
                    if (preg_match('/^X-K14-Test-(Timestamp|Branch|Asset):/i',$observedLine)) {
                        echo 'K14 Nginx parsed header: '.$observedLine.PHP_EOL;
                    }
                }
                foreach (explode("\r\n",$outgoing) as $outgoingLine) {
                    if (preg_match('/^(X-Device-Timestamp|X-Branch-ID|X-Asset-Kind):/i',$outgoingLine)) {
                        echo 'K14 cURL sent header: '.$outgoingLine.PHP_EOL;
                    }
                    if (preg_match('/^(Authorization|X-Device-Proof):/i',$outgoingLine)) {
                        echo 'K14 cURL sent header: '.strtok($outgoingLine,':').': [redacted]'.PHP_EOL;
                    }
                }
                foreach ([$work.'/php-error.log',$work.'/fpm.log',$work.'/error.log'] as $diagnosticFile) {
                    if (is_file($diagnosticFile)) {
                        $diagnosticText=(string)file_get_contents($diagnosticFile);
                        if ($diagnosticText!=='') echo "K14 HTTP diagnostic ".$diagnosticFile.PHP_EOL.$diagnosticText.PHP_EOL;
                    }
                }
            }
            throw new RuntimeException("HTTP $code expected $expected for ".substr($path,0,20));
        }
        $size=curl_getinfo($curl,CURLINFO_HEADER_SIZE);
        $data=json_decode(substr($reply,$size),true,8,JSON_THROW_ON_ERROR);
        $buyerRoute=$path==='/api/v1/buyer/support/requests';
        if ($buyerRoute) {
            if (!preg_match('/^[0-9a-f]{32}$/D',$id=trim((string)($data['correlation_id']??''))) &&
                !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D',$id)) throw new RuntimeException('buyer support correlation');
            if (!preg_match('/^x-request-id: [0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\r?$/mi',substr($reply,0,$size))) throw new RuntimeException('request header correlation');
        } elseif (!preg_match('/^[0-9a-f]{32}$/D',$data['request_id']??'') ||
            !str_contains(strtolower(substr($reply,0,$size)),'x-request-id: '.$data['request_id'])) throw new RuntimeException('correlation');
        if ($expected===429) $check(str_contains(strtolower($reply),'retry-after:'),'Retry-After');
        checkK12Response($path,$body===null?'get':'post',$code,substr($reply,0,$size),$data);
        return $data;
    };
    try {
        passthru('bash tests/integration/k12-server.sh '.escapeshellarg($work),$rc);
        $check($rc===0,'nginx FPM TLS boot');
        $hit('/',403,['X-Forwarded-Proto: https'],null,false);
        $check($hit('/',200)['status']==='ready','root TLS ready and plaintext blocked');
        $hit('/health',200);
        $hit('/health',405,[],'x');
        $variants=$hit('/api/v1/public/variants',200,[],null,true,'127.0.0.17');
        $check(($variants['items']??null)===[]&&array_key_exists('next_cursor',$variants),
            'K14 public variants return an empty list when no signed selectable Hub variant exists');
        $paged=$hit('/api/v1/public/variants?limit=10',200,[],null,true,'127.0.0.17');
        $check(($paged['items']??null)===[],'K14 public variants validate and accept bounded pagination');
        $hit('/api/v1/public/variants?unknown=1',400,[],null,true,'127.0.0.17');
        $root->exec("REVOKE SELECT (display_name) ON scope011_catalog.canonical_product FROM 'scope011_variant_reader'@'%'");
        try {
            $hit('/api/v1/public/variants',503,[],null,true,'127.0.0.17');
        } finally {
            $root->exec("GRANT SELECT (display_name) ON scope011_catalog.canonical_product TO 'scope011_variant_reader'@'%'");
        }
        $hit('/api/v1/public/variants',200,[],null,true,'127.0.0.17');
        $hit('/api/v1/public/variants',405,['Content-Type: application/json'],'{}',true,'127.0.0.17');
        // A live PDO connection alone cannot detect a pre-upgrade column grant.
        foreach ([
            ['scope011_warehouse_reader','scope011_identity.device','SELECT (public_key)'],
            ['scope011_warehouse_reader','scope011_identity.verified_session','SELECT (bound_branch,device_key_hash)'],
            ['scope011_http_auth','scope011_identity.customer_session','SELECT'],
            ['scope011_http_auth','scope011_identity.admin_mfa','SELECT'],
            ['scope011_http','scope011_ops.http_source','SELECT']
        ] as [$account,$table,$permission]) {
            $root->exec("REVOKE $permission ON $table FROM '$account'@'%'");
            try {
                $hit('/',503,[],null,true,'127.0.0.7');
                $hit('/health',503,[],null,true,'127.0.0.7');
            } finally {
                $root->exec("GRANT $permission ON $table TO '$account'@'%'");
            }
            $hit('/health',200,[],null,true,'127.0.0.7');
        }
        $check(true,'readiness detects missing warehouse, auth and receipt privileges and recovers');
        // A partial column grant containing every original readiness field must
        // still fail closed if columns used by actual auth queries are absent.
        foreach ([
            'mfa_factor'=>'last_counter,protected_secret_or_pubkey',
            'customer_mfa'=>'last_counter,protected_secret_or_pubkey',
            'admin_mfa'=>'last_counter,protected_secret_or_pubkey',
            'auth_attempt'=>'attempts',
            'login_challenge'=>'bound_branch,device_key_hash',
            'verified_session'=>'bound_branch,device_key_hash',
        ] as $table=>$columns) {
            $table='scope011_identity.'.$table;
            $account="'scope011_http_auth'@'%'";
            $root->exec("REVOKE SELECT ON $table FROM $account");
            try {
                $root->exec("GRANT SELECT ($columns) ON $table TO $account");
                try {
                    $hit('/',503,[],null,true,'127.0.0.8');
                    $hit('/health',503,[],null,true,'127.0.0.8');
                } finally {
                    $root->exec("REVOKE SELECT ($columns) ON $table FROM $account");
                }
            } finally {
                $root->exec("GRANT SELECT ON $table TO $account");
            }
            $hit('/',200,[],null,true,'127.0.0.8');
            $hit('/health',200,[],null,true,'127.0.0.8');
        }
        $check(true,'readiness rejects partial auth column grants and recovers');
        $root->exec('RENAME TABLE scope011_migration.history TO scope011_migration.unavailable_history');
        try {
            $hit('/',503);
            $hit('/health',503);
            $hit('/api/v1/auth/admin/login',503,['Content-Type: application/json'],'{}');
        } finally {
            $root->exec('RENAME TABLE scope011_migration.unavailable_history TO scope011_migration.history');
        }
        $check(true,'missing installation closes root, health and authentication');
        foreach(['/index.php','/bootstrap.php','/.git/config','/src/Http/Kernel.php','/database/migrations/0010_http.sql','/tests/integration/http.php','/missing'] as $path) $hit($path,404);
        foreach(['/src/','/contracts/k12.openapi.json','/database/','/bin/migrate.php','/.env','/.git%2fconfig','/src%2fHttp%2fKernel.php','/%69ndex.php','/README.md','/health?x=1','/index.php/health','/deploy/nginx-k12.conf'] as $path) $hit($path,404);
        $hit('/api/v1/staff/media',405,[],null,true,'127.0.0.17');
        $hit('/api/v1/staff/media',415,['Content-Type: text/plain'],'x',true,'127.0.0.17');
        $hit('/api/v1/staff/media',401,['Content-Type: application/octet-stream','X-Asset-Kind: product_image',
            'X-Branch-ID: 00000000-0000-4000-8000-000000000001','Idempotency-Key: media-http-test-01'],'x',true,'127.0.0.17');
        $check(true,'private files, unknown routes and media upload guards denied safely');
        $root->exec("UPDATE scope011_migration.history SET state='running' WHERE name='0010_http.sql'");
        try {$check($hit('/health',503)['error']==='unavailable','incomplete migration fail closed');}
        finally {$root->exec("UPDATE scope011_migration.history SET state='applied' WHERE name='0010_http.sql'");}
        $stock='/api/v1/staff/stock/'.implode('/',array_map('bin2hex',[$t,$b,$w,$bucket]));
        $auth=['Authorization: Bearer '.$token];
        $hit($stock,401);
        $hit($stock,404,['Authorization: Bearer '.bin2hex(random_bytes(32))]);
        $hit(str_replace(bin2hex($t),bin2hex($other),$stock),404,$auth);
        $check($hit($stock,200,$auth)['physical_qty']==='5.00000000','live staff stock tenant and device scope');
        $pair=sodium_crypto_sign_keypair();
        $source=bin2hex(random_bytes(16));
        sql($root,'INSERT INTO scope011_ops.http_source VALUES (?,?,?,1)',[hex2bin($source),$t,sodium_crypto_sign_publickey($pair)]);
        $eventId=bin2hex(random_bytes(16));
        $path='/api/v1/internal/hub/receipts';
        $body=json_encode(['type'=>'receipt','reference'=>bin2hex(random_bytes(16))]);
        $headers=function($raw,$time)use($source,$path,$eventId,$pair){
            $msg="K12-V1\nPOST\n$path\n$source\n$time\n$eventId\n".hash('sha256',$raw);
            return ['Content-Type: application/json','X-Source: '.$source,'X-Event-Timestamp: '.$time,
                'Idempotency-Key: '.$eventId,'X-Signature: '.bin2hex(sodium_crypto_sign_detached($msg,sodium_crypto_sign_secretkey($pair)))];
        };
        $h=$headers($body,time());
        $hit($path,401,$headers($body,time()-600),$body);
        $hit($path,401,$h,$body.' ');
        $hit($path,422,$headers('{}',time()),'{}');
        $hit($path,202,$h,$body);
        $hit($path,200,$h,$body);
        $changed=json_encode(['type'=>'receipt','reference'=>bin2hex(random_bytes(16))]);
        $hit($path,409,$headers($changed,time()),$changed);
        $check((int)$root->query('SELECT COUNT(*) FROM scope011_ops.http_inbox i JOIN scope011_ops.http_outbox o USING(source_id,event_id)')->fetchColumn()===1,'signed webhook replay conflict inbox outbox');
        $root->exec('UPDATE scope011_ops.http_source SET active=0');
        $hit($path,401,$h,$body);
        $check(true,'source revoked');
        require __DIR__.'/http_sessions.php';
        if (time()%60>=58) sleep(3);
        $root->exec('UPDATE scope011_ops.http_limit SET slot=FLOOR(UNIX_TIMESTAMP()/60),hits=59');
        $hit('/health',200);
        $hit('/health',429,['X-Forwarded-For: 203.0.113.1']);
    } finally {
        foreach (['nginx','fpm'] as $name) {
            $pid=$work.'/'.$name.'.pid';
            if (is_file($pid) && ($number=(int)file_get_contents($pid))>1) posix_kill($number,15);
        }
        usleep(250000);
        if (getenv('KUYUMCU_HTTP_DIAGNOSTICS')==='1' && is_file($work.'/fpm.log')) {
            $diagnostics=array_values(array_filter(file($work.'/fpm.log')?:[],fn($line)=>str_contains($line,'K14 StaffRequestProof rejected:')));
            if ($diagnostics) fwrite(STDERR,implode('',array_slice($diagnostics,-20)));
        }
        exec('rm -rf -- '.escapeshellarg($work));
    }
})();
