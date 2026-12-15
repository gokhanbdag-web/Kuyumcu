<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;
use PDO;

// Offline authority issues scoped grants; completion requires a pinned attestation.
// No public route, no self-attestation, no raw public-key import in the enrollment flow.
final class PrivilegedRegistration
{
    public function __construct(private readonly PDO $db,private readonly WebAuthnRegistration $registration,private readonly bool $support) {}
    private function table(): string {return $this->support?'support_webauthn_grant':'admin_webauthn_grant';}
    public function issue(string $id,?string $expertKey=null): ?array
    {
        if(strlen($id)!==16||($this->support?strlen($expertKey??'')!==32:$expertKey!==null))return null;
        $token=SessionStore::token();$nonce=random_bytes(32);
        if($this->support){
            $q=$this->db->prepare('SELECT id FROM support_expert WHERE id=?');$q->execute([$id]);
            if($q->fetchColumn()!==false)return null;
            $this->db->prepare('INSERT INTO support_webauthn_grant(token_hash,challenge,expert_id,public_key,expires_at) VALUES (?,?,?,?,UNIX_TIMESTAMP()+300)')->execute([SessionStore::digest($token),$nonce,$id,$expertKey]);
        } else {
            $a=(new SessionStore($this->db))->account(Realm::Admin,$id,null);
            if(!$a)return null;
            $q=$this->db->prepare("SELECT id FROM admin_mfa WHERE admin_id=? AND type='webauthn'");$q->execute([$id]);
            if($q->fetchColumn()!==false)return null;
            $this->db->prepare('INSERT INTO admin_webauthn_grant(token_hash,challenge,account_id,account_epoch,expires_at) VALUES (?,?,?,?,UNIX_TIMESTAMP()+300)')->execute([SessionStore::digest($token),$nonce,$id,$a['auth_epoch']]);
        }
        return ['grant'=>$token,'challenge'=>WebAuthnAssertion::b64($nonce)];
    }
    public static function expertMessage(string $nonce,string $id): string
    {
        return "kuyumcu/k09/support-registration/v1\0".$nonce.$id;
    }
    // Admin additionally needs a fresh password challenge; support proves the pre-bound expert key.
    public function complete(string $grant,string $proof,string $clientData,string $attestation,string $credentialId): ?string
    {
        if(($hash=SessionStore::digest($grant))===null)return null;
        $table=$this->table();
        $this->db->beginTransaction();
        try {
            $q=$this->db->prepare("SELECT * FROM $table WHERE token_hash=? AND used_at IS NULL AND expires_at>UNIX_TIMESTAMP() FOR UPDATE");
            $q->execute([$hash]);$g=$q->fetch(PDO::FETCH_ASSOC);
            if(!$g){$this->db->commit();return null;}
            if($this->support){
                if(!DeviceProof::verify(base64_encode($g['public_key']),self::expertMessage($g['challenge'],$g['expert_id']),$proof)){$this->db->commit();return null;}
                $q=$this->db->prepare('SELECT id FROM support_expert WHERE id=? FOR UPDATE');$q->execute([$g['expert_id']]);
                if($q->fetchColumn()!==false){$this->db->commit();return null;}
            }else{
                $ph=SessionStore::digest($proof);
                if($ph===null){$this->db->commit();return null;}
                $q=$this->db->prepare("SELECT token_hash FROM login_challenge WHERE token_hash=? AND realm='admin' AND account_id=? AND account_epoch=? AND consumed_at IS NULL AND expires_at>UNIX_TIMESTAMP() AND attempts<5 FOR UPDATE");
                $q->execute([$ph,$g['account_id'],$g['account_epoch']]);
                if($q->fetchColumn()===false){$this->db->commit();return null;}
                $this->db->prepare('UPDATE login_challenge SET attempts=attempts+1 WHERE token_hash=?')->execute([$ph]);
                $q=$this->db->prepare("SELECT auth_epoch FROM platform_admin WHERE id=? AND status='active' FOR UPDATE");$q->execute([$g['account_id']]);
                if((string)$q->fetchColumn()!==(string)$g['account_epoch']){$this->db->commit();return null;}
                $q=$this->db->prepare("SELECT id FROM admin_mfa WHERE admin_id=? AND type='webauthn' FOR UPDATE");$q->execute([$g['account_id']]);
                if($q->fetchColumn()!==false){$this->db->commit();return null;}
            }
            $credential=$this->registration->verify($g['challenge'],$clientData,$attestation,$credentialId);
            if($credential===null){$this->db->commit();return null;}
            $record=json_encode(['id'=>$credential['id'],'pem'=>$credential['pem']],JSON_THROW_ON_ERROR);
            if($this->support){
                $id=$g['expert_id'];
                $this->db->prepare("INSERT INTO support_expert(id,public_key,epoch,status,webauthn_credential,webauthn_counter) VALUES (?,?,1,'active',?,?)")->execute([$id,$g['public_key'],$record,$credential['counter']]);
            }else{
                $id=random_bytes(16);
                $this->db->prepare("INSERT INTO admin_mfa(id,admin_id,type,protected_secret_or_pubkey,status,last_counter) VALUES (?,?,'webauthn',?,'active',?)")->execute([$id,$g['account_id'],$record,$credential['counter']]);
                $this->db->prepare('UPDATE login_challenge SET consumed_at=UNIX_TIMESTAMP() WHERE token_hash=?')->execute([$ph]);
                $this->db->prepare('UPDATE platform_admin SET auth_epoch=auth_epoch+1 WHERE id=?')->execute([$g['account_id']]);
            }
            $this->db->prepare("UPDATE $table SET used_at=UNIX_TIMESTAMP() WHERE token_hash=?")->execute([$hash]);
            $this->db->commit();return $id;
        }catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
}
