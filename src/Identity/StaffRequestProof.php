<?php
declare(strict_types=1);
namespace Kuyumcuif (!preg_match('/\\A[A-Za-z0-9._:-]{8,128}\\z/D',$idempotencyKey)||
                $rawBody===''||strlen($rawBody)>($mediaPath?self::MAX_MEDIA_BODY:self::MAX_JSON_BODY)) return null;Identity;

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
        if (!in_array($method,['GET','POST'],true)) return null;

        $requestTarget=$server['REQUEST_URI']??'';
        if (!is_string($requestTarget)||$requestTarget===''||strlen($requestTarget)>self::MAX_REQUEST_TARGET) return null;
        $parsed=parse_url($requestTarget);
        if (!is_array($parsed)||isset($parsed['fragment'])) return null;
        $path=$parsed['path']??null;
        $productPath=$path==='/api/v1/staff/products';
        $mediaPath=$path==='/api/v1/staff/media';
        if ((!$productPath&&!$mediaPath)||($mediaPath&&$method!=='POST')||($productPath&&!in_array($method,['GET','POST'],true))) return null;

        $assetKind=$server['HTTP_X_ASSET_KIND']??'';
        if($mediaPath&&!in_array($assetKind,['product_image','certificate'],true))return null;
        if($productPath&&$assetKind!=='')return null;

        $branchUuid=$server['HTTP_X_BRANCH_ID']??'';
        if (!is_string($branchUuid)||($branch=self::branch($branchUuid))===null) return null;

        $timestamp=$server['HTTP_X_DEVICE_TIMESTAMP']??'';
        if (!is_string($timestamp)||!preg_match('/\A[0-9]{10}\z/D',$timestamp)||
            abs(time()-(int)$timestamp)>self::MAX_CLOCK_SKEW) return null;

        $idempotencyKey=$server['HTTP_IDEMPOTENCY_KEY']??'';
        if (!is_string($idempotencyKey)) return null;
        if ($method==='POST') {
            if (!preg_match('/\A[A-Za-z0-9._:-]{8,128}\z/D',$idempotencyKey)||
                $rawBody===''||strlen($rawBody)>self::MAX_JSON_BODY) return null;
        } elseif ($idempotencyKey!==''||$rawBody!=='') {
            return null;
        }

        $authorization=$server['HTTP_AUTHORIZATION']??'';
        if (!is_string($authorization)||!preg_match('/\ABearer ([0-9a-f]{64})\z/D',$authorization,$match)) return null;
        $token=$match[1];
        $principal=(new SessionStore($this->db))->resolve($token,Realm::Staff,$branch);
        if ($principal===null||$principal->tenant===null) return null;

        $tokenHash=SessionStore::digest($token);
        if ($tokenHash===null) return null;
        $q=$this->db->prepare("SELECT device_id,bound_branch,device_epoch,device_key_hash
            FROM verified_session
            WHERE token_hash=? AND realm='staff' AND revoked_at IS NULL AND expires_at>UNIX_TIMESTAMP()");
        $q->execute([$tokenHash]);
        $session=$q->fetch(PDO::FETCH_ASSOC);
        if (!$session||!is_string($session['device_id'])||!hash_equals($branch,$session['bound_branch'])) return null;

        $device=(new DeviceProof($this->db))->current($principal->tenant,$principal->id,$session['device_id']);
        if (!DeviceProof::matches($device,$session)) return null;

        $message=self::canonicalMessage($method,$requestTarget,$branchUuid,$timestamp,$idempotencyKey,$rawBody,$token,$assetKind);
        $signature=$server['HTTP_X_DEVICE_PROOF']??'';
        if (!is_string($signature)||strlen($signature)!==88||
            !DeviceProof::verify($device['public_key'],$message,$signature)) return null;

        return $principal;
    }
}
