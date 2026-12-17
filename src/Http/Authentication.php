<?php
declare(strict_types=1);
namespace Kuyumcu\Http;

use Kuyumcu\Identity\{Credentials,LoginService,Realm,SessionRotation,SessionStore,Totp,WebAuthnAssertion};
use Kuyumcu\Infrastructure\Connections;
use PDO;

final class Authentication
{
    public function __construct(private readonly Connections $connections) {}

    private function login(PDO $db): LoginService
    {
        $rp = (string)getenv('KUYUMCU_ADMIN_RP');
        $key = (string)getenv('KUYUMCU_MFA_KEY_HEX');
        if (!preg_match('/\A[0-9a-f]{64}\z/D', $key)) throw new \RuntimeException('Missing MFA key');
        return new LoginService($db, new Credentials($db, (string)getenv('KUYUMCU_DUMMY_HASH')),
            new Totp(hex2bin($key)), new WebAuthnAssertion($rp, 'https://'.$rp));
    }

    public function checkConfiguration(): void
    {
        $db = $this->connections->httpAuth();
        $this->login($db);
        // LIMIT 0 checks schema and SELECT privileges without fetching credentials.
        $db->query('SELECT t.id,t.status,b.tenant_id,b.id,b.status,sb.tenant_id,sb.staff_id,sb.branch_id,sb.status,
            d.id,d.tenant_id,d.branch_id,d.public_key,d.epoch,d.status,
            s.id,s.tenant_id,s.login_normalized,s.password_hash,s.status,s.auth_epoch,
            c.id,c.login_normalized,c.password_hash,c.status,c.auth_epoch,
            a.id,a.login_normalized,a.password_hash,a.status,a.auth_epoch
            FROM tenant t,branch b,staff_branch sb,device d,staff s,customer c,platform_admin a LIMIT 0');
        // Include predicates as well as returned values: a column-only grant
        // can otherwise pass readiness and fail a real login or MFA request.
        $db->query('SELECT id,tenant_id,staff_id,state,type,last_counter,protected_secret_or_pubkey FROM mfa_factor LIMIT 0');
        $db->query('SELECT id,customer_id,status,type,last_counter,protected_secret_or_pubkey FROM customer_mfa LIMIT 0');
        $db->query('SELECT id,admin_id,status,type,last_counter,protected_secret_or_pubkey FROM admin_mfa LIMIT 0');
        $db->query('SELECT scope_hash,attempts,window_start FROM auth_attempt LIMIT 0');
        // LoginService and SessionRotation read the full row. LIMIT 0
        // verifies column privileges without returning any private values.
        $db->query('SELECT * FROM login_challenge LIMIT 0');
        $db->query('SELECT * FROM verified_session LIMIT 0');
        foreach (['staff_session','customer_session','admin_session'] as $table) {
            $db->query("SELECT refresh_hash,access_hash,family_hash,revoked_at,expires_at FROM $table LIMIT 0");
        }
    }

    // Auth requests are flat, closed objects of required strings. Use the
    // published wire constraints directly. Missing contract data is fatal.
    private function parse(#[\SensitiveParameter] string $raw, string $schemaName): ?array
    {
        try {
            $data = json_decode($raw, true, 4, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        // Count actual JSON member names, including escaped aliases. Never
        // accept json_decode's last-value-wins behaviour on duplicate keys.
        if (!is_array($data) || preg_match_all('/"(?:[^"\\\\]++|\\\\.)*+"\s*:/s', $raw)!==count($data)) return null;
        $spec = json_decode(file_get_contents(dirname(__DIR__,2).'/contracts/k12.openapi.json'),true,64,JSON_THROW_ON_ERROR);
        $schema = $spec['components']['schemas'][$schemaName] ?? null;
        if (!$schema || $schema['additionalProperties']!==false ||
            count($schema['required'])!==count($schema['properties'])) throw new \RuntimeException('Invalid contract');
        if (count($data)!==count($schema['properties'])) return null;
        foreach ($schema['properties'] as $key=>$rule) {
            $v = $data[$key] ?? null;
            if (!is_string($v) || strlen($v)<$rule['minLength'] || strlen($v)>$rule['maxLength'] ||
                (isset($rule['pattern']) && !preg_match('~'.$rule['pattern'].'~D', $v))) return null;
        }
        return $data;
    }

    public function handle(array $server, string $audience, string $action): array
    {
        if (strtolower($server['CONTENT_TYPE']??'')!=='application/json') return [415,['error'=>'invalid_type']];
        $raw = file_get_contents('php://input',false,null,0,16385);
        if ($raw===false || strlen($raw)>16384) return [413,['error'=>'invalid_size']];
        $input = $this->parse($raw, ucfirst($audience).ucfirst($action));
        if ($input===null) return [422,['error'=>'invalid_request']];
        $realm = $audience==='buyer' ? Realm::Customer : Realm::from($audience);
        $db = $this->connections->httpAuth();
        $denied = [401,['error'=>'unauthorized']];
        if ($action==='refresh') {
            $pair = (new SessionRotation($db))->rotate($realm,$input['refresh_token'],$input['device_signature']??null);
            return $pair ? [200,$pair] : $denied;
        }
        $login = $this->login($db);
        if ($action==='login') {
            $challenge = $login->begin($realm,$input['login'],$input['password'],
                isset($input['tenant_id']) ? hex2bin($input['tenant_id']) : null,
                isset($input['device_id']) ? hex2bin($input['device_id']) : null);
            if ($challenge===null) return $denied;
            $q = $db->prepare('SELECT expires_at FROM login_challenge WHERE token_hash=? AND realm=?');
            $q->execute([SessionStore::digest($challenge),$realm->value]);
            return [200,['challenge_id'=>$challenge, 'expires_at'=>gmdate('Y-m-d\TH:i:s\Z',(int)$q->fetchColumn()),
                'method'=>$realm===Realm::Admin?'webauthn':'totp', 'device_required'=>$realm===Realm::Staff]];
        }
        $assertion = null;
        if ($realm===Realm::Admin) {
            $assertion = [];
            foreach (['id'=>'credential_id','clientData'=>'client_data','authData'=>'auth_data','signature'=>'proof'] as $key=>$field) {
                $bytes = base64_decode($input[$field],true);
                if ($bytes===false || base64_encode($bytes)!==$input[$field]) return $denied;
                $assertion[$key] = $bytes;
            }
        }
        $pair = $login->completePair($input['challenge_id'],$realm,hex2bin($input['factor_id']),
            $input['proof'],$input['device_signature']??null,$assertion);
        return $pair ? [200,$pair] : $denied;
    }
}
