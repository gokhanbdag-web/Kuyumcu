<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;

use PDO;

/**
 * Bind a staff API request to the currently verified device and access session.
 * The Ed25519 message covers the exact request target, branch, timestamp,
 * idempotency key, raw body digest and access-token fingerprint.
 */
final class StaffRequestProof
{
    private const MAX_CLOCK_SKEW = 90;
    private const MAX_REQUEST_TARGET = 2048;
    private const MAX_JSON_BODY = 65536;
    private const MAX_MEDIA_BODY = 20971520;

    public function __construct(private readonly PDO $db) {}
    private function reject(string $reason): ?Principal
    {
        if (getenv('KUYUMCU_HTTP_DIAGNOSTICS')==='1') error_log('K14 StaffRequestProof rejected: '.$reason);
        return null;
    }

    private static function branch(string $uuid): ?string
    {
        if (!preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/D', $uuid)) {
            return null;
        }
        return hex2bin(str_replace('-', '', $uuid)) ?: null;
    }

    /**
     * Stable client/server signing format. REQUEST_URI includes the exact raw
     * query string; callers must not reorder or normalize its parameters.
     */
    public static function canonicalMessage(
        string $method,
        string $requestTarget,
        string $branchUuid,
        string $timestamp,
        string $idempotencyKey,
        string $rawBody,
        string $accessToken,
        string $assetKind=''
    ): string {
        return "kuyumcu/k14/staff-request/v1\0"
            .$method."\n"
            .$requestTarget."\n"
            .$branchUuid."\n"
            .$timestamp."\n"
            .$idempotencyKey."\n"
            .$assetKind."\n"
            .hash('sha256', $rawBody)."\n"
            .hash('sha256', $accessToken);
    }

    /** Returns a verified session Principal or null; a password factor is never accepted. */
    public function verify(array $server, string $rawBody): ?Principal
    {
        $method=$server['REQUEST_METHOD']??'';
        if (!in_array($method,['GET','POST'],true)) return $this->reject('method');

        $requestTarget=$server['REQUEST_URI']??'';
        if (!is_string($requestTarget)||$requestTarget===''||strlen($requestTarget)>self::MAX_REQUEST_TARGET) return $this->reject('request_target');
        $parsed=parse_url($requestTarget);
        if (!is_array($parsed)||isset($parsed['fragment'])) return $this->reject('request_target_parse');
        $path=$parsed['path']??null;
        $productPath=$path==='/api/v1/staff/products';
        $mediaPath=$path==='/api/v1/staff/media';
        if ((!$productPath&&!$mediaPath)||($mediaPath&&$method!=='POST')||($productPath&&!in_array($method,['GET','POST'],true))) return $this->reject('route');

        $assetKind=$server['HTTP_X_ASSET_KIND']??'';
        if($mediaPath&&!in_array($assetKind,['product_image','certificate'],true))return $this->reject('asset_kind');
        if($productPath&&$assetKind!=='')return $this->reject('unexpected_asset_kind');

        $branchUuid=$server['HTTP_X_BRANCH_ID']??'';
        if (!is_string($branchUuid)||($branch=self::branch($branchUuid))===null) return $this->reject('branch');

        $timestamp=$server['HTTP_X_DEVICE_TIMESTAMP']??'';
        $timestampValid=is_string($timestamp)&&preg_match('/\\A[0-9]{10}\\z/D',$timestamp)===1;
        $clockSkew=$timestampValid?time()-(int)$timestamp:null;
        if (!$timestampValid||abs((int)$clockSkew)>self::MAX_CLOCK_SKEW) {
            if (getenv('KUYUMCU_HTTP_DIAGNOSTICS')==='1') {
                error_log('K14 timestamp detail: present='.(array_key_exists('HTTP_X_DEVICE_TIMESTAMP',$server)?'1':'0').
                    ' value='.json_encode($timestamp,JSON_THROW_ON_ERROR).
                    ' bytes='.(is_string($timestamp)?strlen($timestamp):0).
                    ' server_time='.time().
                    ' skew='.($clockSkew===null?'invalid':(string)$clockSkew));
            }
            return $this->reject('timestamp');
        }

        $idempotencyKey=$server['HTTP_IDEMPOTENCY_KEY']??'';
        if (!is_string($idempotencyKey)) return $this->reject('idempotency_type');
        if ($method==='POST') {
            if (!preg_match('/\A[A-Za-z0-9._:-]{8,128}\z/D',$idempotencyKey)||
                $rawBody===''||strlen($rawBody)>($mediaPath?self::MAX_MEDIA_BODY:self::MAX_JSON_BODY)) return $this->reject('idempotency_or_body');
        } elseif ($idempotencyKey!==''||$rawBody!=='') {
            return $this->reject('get_body');
        }

        $authorization=$server['HTTP_AUTHORIZATION']??'';
        if (!is_string($authorization)||!preg_match('/\ABearer ([0-9a-f]{64})\z/D',$authorization,$match)) return $this->reject('authorization');
        $token=$match[1];
        $principal=(new SessionStore($this->db))->resolve($token,Realm::Staff,$branch);
        if ($principal===null||$principal->tenant===null) return $this->reject('session');

        $tokenHash=SessionStore::digest($token);
        if ($tokenHash===null) return $this->reject('token_hash');
        $q=$this->db->prepare("SELECT device_id,bound_branch,device_epoch,device_key_hash
            FROM verified_session
            WHERE token_hash=? AND realm='staff' AND revoked_at IS NULL AND expires_at>UNIX_TIMESTAMP()");
        $q->execute([$tokenHash]);
        $session=$q->fetch(PDO::FETCH_ASSOC);
        if (!$session||!is_string($session['device_id'])||!hash_equals($branch,$session['bound_branch'])) return $this->reject('session_binding');

        $device=(new DeviceProof($this->db))->current($principal->tenant,$principal->id,$session['device_id']);
        if (!DeviceProof::matches($device,$session)) return $this->reject('device_binding');

        $message=self::canonicalMessage($method,$requestTarget,$branchUuid,$timestamp,$idempotencyKey,$rawBody,$token,$assetKind);
        $signature=$server['HTTP_X_DEVICE_PROOF']??'';
        if (!is_string($signature)||strlen($signature)!==88||
            !DeviceProof::verify($device['public_key'],$message,$signature)) {
            if (getenv('KUYUMCU_HTTP_DIAGNOSTICS')==='1') error_log('K14 signature context: uri='.$requestTarget.' branch='.$branchUuid.' timestamp='.$timestamp.' idem='.$idempotencyKey.' kind='.$assetKind.' body_bytes='.strlen($rawBody).' body_sha256='.hash('sha256',$rawBody).' signature_bytes='.(is_string($signature)?strlen($signature):0).' message_sha256='.hash('sha256',$message));
            return $this->reject('signature');
        }

        return $principal;
    }
}
