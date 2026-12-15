<?php
declare(strict_types=1);
namespace Kuyumcu\Identity;
use PDO;

// Existing verified session plus fresh proof of old and new factors.
// First-factor bootstrap is deliberately not exposed by this service.
final class FactorRotation
{
    public function __construct(private readonly PDO $db,private readonly Totp $totp) {}
    public function rotate(string $token,Realm $realm,string $oldId,string $oldCode,#[\SensitiveParameter] string $newSecret,string $newCode): ?string
    {
        if ($realm===Realm::Admin || strlen($oldId)!==16 || strlen($newSecret)!==20) return null;
        $this->db->beginTransaction();
        try {
            $p=(new SessionStore($this->db))->resolve($token,$realm);
            if (!$p) {$this->db->rollBack();return null;}
            [$account,$aw,$aa,$factor,$fw,$fa,$state]=match($realm){
                Realm::Staff=>['staff','tenant_id=? AND id=?',[$p->tenant,$p->id],'mfa_factor','tenant_id=? AND staff_id=?',[$p->tenant,$p->id],'state'],
                Realm::Customer=>['customer','id=?',[$p->id],'customer_mfa','customer_id=?',[$p->id],'status'],
                default=>throw new \LogicException('Unsupported realm')
            };
            $q=$this->db->prepare("SELECT auth_epoch FROM $account WHERE $aw AND status='active' FOR UPDATE");
            $q->execute($aa);$epoch=$q->fetchColumn();
            if ($epoch===false || (string)$epoch!==$p->epoch) {$this->db->rollBack();return null;}
            // Bound failed old/new factor proofs per account, across sessions.
            $scope=hash('sha256',"kuyumcu/rotation/v1\0".$realm->value."\0".$p->tenant.$p->id,true);
            $this->db->prepare('INSERT IGNORE INTO auth_attempt VALUES (?,0,UNIX_TIMESTAMP())')->execute([$scope]);
            $q=$this->db->prepare('SELECT attempts,window_start,UNIX_TIMESTAMP() AS now FROM auth_attempt WHERE scope_hash=? FOR UPDATE');
            $q->execute([$scope]);$attempt=$q->fetch(PDO::FETCH_ASSOC);
            $now=(int)$attempt['now'];$reset=$now-(int)$attempt['window_start']>=300;
            if(!$reset && (int)$attempt['attempts']>=5){$this->db->commit();return null;}
            $this->db->prepare('UPDATE auth_attempt SET attempts=?,window_start=? WHERE scope_hash=?')->execute([$reset?1:(int)$attempt['attempts']+1,$reset?$now:$attempt['window_start'],$scope]);
            $q=$this->db->prepare("SELECT protected_secret_or_pubkey,last_counter FROM $factor WHERE id=? AND $fw AND $state='active' AND type='totp' FOR UPDATE");
            $q->execute([$oldId,...$fa]);$old=$q->fetch(PDO::FETCH_ASSOC);
            $now=(int)$this->db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
            $protected=$this->totp->protect($newSecret);
            $oldCounter=$old?$this->totp->counter($old['protected_secret_or_pubkey'],$oldCode,$now,(int)$old['last_counter']):null;
            $newCounter=$this->totp->counter($protected,$newCode,$now,-1);
            if ($oldCounter===null || $newCounter===null || $this->totp->matchesSecret($old['protected_secret_or_pubkey'],$newSecret)) {$this->db->commit();return null;}
            $newId=random_bytes(16);
            $this->db->prepare("UPDATE $factor SET $state='disabled',last_counter=? WHERE id=? AND $fw")->execute([$oldCounter,$oldId,...$fa]);
            if ($realm===Realm::Staff) {
                $this->db->prepare("INSERT INTO mfa_factor(tenant_id,id,staff_id,type,protected_secret_or_pubkey,state,last_counter) VALUES (?,?,?,'totp',?,'active',?)")->execute([$p->tenant,$newId,$p->id,$protected,$newCounter]);
            } else {
                $this->db->prepare("INSERT INTO customer_mfa(id,customer_id,type,protected_secret_or_pubkey,status,last_counter) VALUES (?,?,'totp',?,'active',?)")->execute([$newId,$p->id,$protected,$newCounter]);
            }
            $this->db->prepare("UPDATE $account SET auth_epoch=auth_epoch+1 WHERE $aw")->execute($aa);
            $this->db->commit();return $newId;
        } catch (\Throwable $e) {if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
}
