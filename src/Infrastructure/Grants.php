<?php
declare(strict_types=1);
namespace Kuyumcu\Infrastructure;
use PDO;
use RuntimeException;

final class Grants
{
    public function __construct(private readonly PDO $admin, private readonly string $prefix)
    {
        if (!preg_match('/\A[a-z][a-z0-9_]{0,30}\z/D', $prefix)) {
            throw new RuntimeException('Invalid namespace');
        }
    }
    // Dedicated new accounts only. Existing accounts are never silently reused.
    public function provision(Domain $domain, string $user, string $password, string $host = 'localhost'): void
    {
        if (!preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D', $user) ||
            !preg_match('/\A(?:localhost|[0-9.]+|%)\z/D', $host) ||
            strlen($password) < 24) {
            throw new RuntimeException('Invalid runtime account configuration');
        }
        $account = $this->admin->quote($user) . '@' . $this->admin->quote($host);
        $schema = '`' . str_replace('_', '\\_', $this->prefix . '_' . $domain->value) . '`';
        $this->admin->exec("CREATE USER $account IDENTIFIED BY " . $this->admin->quote($password));
        try {
            if (in_array($domain,[Domain::Identity,Domain::Ops,Domain::Catalog],true)) {
                $plain=$this->prefix.'_'.$domain->value;
                $q=$this->admin->prepare("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=? AND TABLE_TYPE='BASE TABLE'");
                $q->execute([$plain]);
                foreach($q->fetchAll(PDO::FETCH_COLUMN) as $table) {
                    if ($domain===Domain::Catalog && str_starts_with($table,'hub_catalog_')) continue;
                    if ($domain===Domain::Ops && (str_starts_with($table,'support_') || str_starts_with($table,'http_'))) continue;
                    if ($domain===Domain::Identity && ($table==='admin_webauthn_grant' || in_array($table,['seller_application','verification_document','seller_verification_policy','seller_branch_state','seller_protected_evidence','seller_verification_audit'],true))) continue;
                    $target=chr(96).$plain.chr(96).'.'.chr(96).str_replace(chr(96),chr(96).chr(96),$table).chr(96);
                    $privileges=match($table){'factor_enrollment_grant'=>'SELECT, UPDATE (used_at)','admin_mfa'=>'SELECT, UPDATE (last_counter)',default=>'SELECT, INSERT, UPDATE, DELETE'};
                    $this->admin->exec("GRANT $privileges ON $target TO $account");
                }
            } else {
                $this->admin->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON $schema.* TO $account");
            }
        } catch (\Throwable $error) {
            $this->admin->exec("DROP USER $account");
            throw $error;
        }
    }

    public function provisionBuyerSupportIdentity(string $user,#[\SensitiveParameter] string $password,string $host='localhost'): void
    {
        if(!preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D',$user)||
            !preg_match('/\A(?:localhost|[0-9.]+|%)\z/D',$host)||strlen($password)<24) {
            throw new RuntimeException('Invalid buyer session reader account');
        }
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $identity=chr(96).$this->prefix.'_identity'.chr(96);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try {
            $this->admin->exec("GRANT SELECT (id,status,auth_epoch) ON $identity.customer TO $account");
            $this->admin->exec("GRANT SELECT ON $identity.verified_session TO $account");
        } catch (\Throwable $error) {
            $this->admin->exec("DROP USER $account");
            throw $error;
        }
    }

    // Buyer support can write only encrypted ticket envelopes and the matching outbox/idempotency rows.
    public function provisionBuyerSupport(string $user,#[\SensitiveParameter] string $password,string $host='localhost'): void
    {
        if(!preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D',$user)||
            !preg_match('/\A(?:localhost|[0-9.]+|%)\z/D',$host)||strlen($password)<24) {
            throw new RuntimeException('Invalid buyer support account');
        }
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $ops=chr(96).$this->prefix.'_ops'.chr(96);
        $commerce=chr(96).$this->prefix.'_commerce'.chr(96);
        $identity=chr(96).$this->prefix.'_identity'.chr(96);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try {
            $this->admin->exec("GRANT SELECT, INSERT, UPDATE (result_ref,state,expires_at), DELETE ON $ops.idempotency_record TO $account");
            $this->admin->exec("GRANT INSERT ON $ops.outbox_event TO $account");
            $this->admin->exec("GRANT INSERT ON $ops.audit_event TO $account");
            $this->admin->exec("GRANT SELECT, INSERT ON $commerce.support_ticket TO $account");
            $this->admin->exec("GRANT INSERT ON $commerce.support_message TO $account");
            $this->admin->exec("GRANT SELECT (tenant_id,id,customer_id,state) ON $commerce.order_header TO $account");
            $this->admin->exec("GRANT SELECT (id,status,auth_epoch), REFERENCES ON $identity.customer TO $account");
            $this->admin->exec("GRANT SELECT (id,status), REFERENCES ON $identity.tenant TO $account");
            $this->admin->exec("GRANT SELECT (tenant_id,id), REFERENCES ON $identity.staff TO $account");
            $this->admin->exec("GRANT SELECT (id), REFERENCES ON $identity.platform_admin TO $account");
        } catch (\Throwable $error) {
            $this->admin->exec("DROP USER $account");
            throw $error;
        }
    }

    public function provisionSupportRetention(string $user,#[\SensitiveParameter] string $password,string $host='localhost'): void
    {
        if(!preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D',$user)||
            !preg_match('/\A(?:localhost|[0-9.]+|%)\z/D',$host)||strlen($password)<24) {
            throw new RuntimeException('Invalid support retention account');
        }
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $ops=chr(96).$this->prefix.'_ops'.chr(96);
        $commerce=chr(96).$this->prefix.'_commerce'.chr(96);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try {
            $this->admin->exec("GRANT SELECT (id,ticket_id,retention_until,redacted_at), UPDATE (ciphertext,wrapped_key,redacted_at) ON $commerce.support_message TO $account");
            $this->admin->exec("GRANT SELECT (id) ON $commerce.support_ticket TO $account");
            $this->admin->exec("GRANT INSERT ON $ops.outbox_event TO $account");
            $this->admin->exec("GRANT INSERT ON $ops.audit_event TO $account");
            $this->admin->exec("GRANT SELECT (ticket_id) ON $ops.support_legal_hold TO $account");
        } catch (\Throwable $error) {
            $this->admin->exec("DROP USER $account");
            throw $error;
        }
    }

    public function provisionSupportGovernanceIdentity(string $user,#[\SensitiveParameter] string $password,string $host='localhost'): void
    {
        if(!preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D',$user)||!preg_match('/\A(?:localhost|[0-9.]+|%)\z/D',$host)||strlen($password)<24)
            throw new RuntimeException('Invalid support governance identity account');
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $schema=chr(96).$this->prefix.'_identity'.chr(96);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try {
            $this->admin->exec("INSERT IGNORE INTO $schema.permission(id,code,resource,action) VALUES
                (UNHEX('06000000000040008000000000000001'),'support.legal_hold.place','support.legal_hold','place'),
                (UNHEX('06000000000040008000000000000002'),'support.legal_hold.release','support.legal_hold','release')");
            foreach([
                'verified_session'=>'token_hash,realm,account_id,tenant_id,account_epoch,device_id,device_epoch,bound_branch,device_key_hash,expires_at,revoked_at',
                'platform_admin'=>'id,status,auth_epoch',
                'admin_role_member'=>'admin_id,role_id',
                'admin_role_permission'=>'role_id,permission_id',
                'permission'=>'id,code'
            ] as $table=>$columns)$this->admin->exec("GRANT SELECT ($columns) ON $schema.$table TO $account");
        }catch(\Throwable $error){$this->admin->exec("DROP USER $account");throw $error;}
    }

    public function provisionSupportTranscriptIdentity(string $user,#[\SensitiveParameter] string $password,string $host='localhost'): void
    {
        if(!preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D',$user)||!preg_match('/\A(?:localhost|[0-9.]+|%)\z/D',$host)||strlen($password)<24)
            throw new RuntimeException('Invalid support transcript identity account');
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $schema=chr(96).$this->prefix.'_identity'.chr(96);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try {
            $this->admin->exec("INSERT IGNORE INTO $schema.permission(id,code,resource,action) VALUES
                (UNHEX('06000000000040008000000000000003'),'support.transcript.read','support.transcript','read')");
            foreach([
                'verified_session'=>'token_hash,realm,account_id,tenant_id,account_epoch,device_id,device_epoch,bound_branch,device_key_hash,expires_at,revoked_at',
                'platform_admin'=>'id,status,auth_epoch',
                'admin_role_member'=>'admin_id,role_id',
                'admin_role_permission'=>'role_id,permission_id',
                'permission'=>'id,code'
            ] as $table=>$columns)$this->admin->exec("GRANT SELECT ($columns) ON $schema.$table TO $account");
        }catch(\Throwable $error){$this->admin->exec("DROP USER $account");throw $error;}
    }

    public function provisionSupportTranscriptReader(string $user,#[\SensitiveParameter] string $password,string $host='localhost'): void
    {
        if(!preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D',$user)||!preg_match('/\A(?:localhost|[0-9.]+|%)\z/D',$host)||strlen($password)<24)
            throw new RuntimeException('Invalid support transcript reader account');
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $ops=chr(96).$this->prefix.'_ops'.chr(96);$commerce=chr(96).$this->prefix.'_commerce'.chr(96);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try {
            $this->admin->exec("GRANT SELECT (id,customer_id,purpose) ON $commerce.support_ticket TO $account");
            $this->admin->exec("GRANT SELECT (id,ticket_id,sender_kind,ciphertext,nonce,auth_tag,key_ref,wrapped_key,created_at,redacted_at) ON $commerce.support_message TO $account");
            $this->admin->exec("GRANT INSERT ON $ops.audit_event TO $account");
        }catch(\Throwable $error){$this->admin->exec("DROP USER $account");throw $error;}
    }

    public function provisionSupportGovernance(string $user,#[\SensitiveParameter] string $password,string $host='localhost'): void
    {
        if(!preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D',$user)||!preg_match('/\A(?:localhost|[0-9.]+|%)\z/D',$host)||strlen($password)<24)
            throw new RuntimeException('Invalid support governance account');
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $ops=chr(96).$this->prefix.'_ops'.chr(96);$commerce=chr(96).$this->prefix.'_commerce'.chr(96);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try {
            $this->admin->exec("GRANT SELECT (id), REFERENCES ON $commerce.support_ticket TO $account");
            $identity=chr(96).$this->prefix.'_identity'.chr(96);
            $this->admin->exec("GRANT SELECT (id), REFERENCES ON $identity.platform_admin TO $account");
            $this->admin->exec("GRANT SELECT, INSERT, DELETE ON $ops.support_legal_hold TO $account");
            $this->admin->exec("GRANT INSERT ON $ops.support_legal_hold_event TO $account");
            $this->admin->exec("GRANT INSERT ON $ops.audit_event TO $account");
            $this->admin->exec("GRANT SELECT, INSERT, UPDATE (result_ref,state,expires_at), DELETE ON $ops.idempotency_record TO $account");
        }catch(\Throwable $error){$this->admin->exec("DROP USER $account");throw $error;}
    }

    // Dedicated support runtime: never grant schema-wide privileges or expert enrollment.
    public function provisionSupport(string $user, #[\SensitiveParameter] string $password, string $host='localhost'): void
    {
        if (!preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D',$user) ||
            !preg_match('/\A(?:localhost|[0-9.]+|%)\z/D',$host) || strlen($password)<24) {
            throw new RuntimeException('Invalid support account configuration');
        }
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $schema=chr(96).$this->prefix.'_ops'.chr(96);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try {
            $this->admin->exec("GRANT SELECT, UPDATE (webauthn_counter) ON $schema.support_expert TO $account");
            $this->admin->exec("GRANT SELECT ON $schema.support_control TO $account");
            $this->admin->exec("GRANT SELECT, INSERT, UPDATE (approved_at, revoked_at, proof_used_at) ON $schema.support_request TO $account");
            $this->admin->exec("GRANT SELECT, INSERT ON $schema.support_session TO $account");
            $this->admin->exec("GRANT SELECT, INSERT ON $schema.support_request_audit TO $account");
        } catch (\Throwable $error) {
            $this->admin->exec("DROP USER $account");
            throw $error;
        }
    }

    // Provision separate non-web credentials for enrollment issuance and support consent reads.
    public function provisionSecurityReader(string $purpose,string $user,#[\SensitiveParameter] string $password,string $host='localhost'): void
    {
        if (!in_array($purpose,['enrollment','support_consent'],true) ||
            !preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D',$user) ||
            !preg_match('/\A(?:localhost|[0-9.]+|%)\z/D',$host) || strlen($password)<24) {
            throw new RuntimeException('Invalid security account configuration');
        }
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $schema=chr(96).$this->prefix.'_identity'.chr(96);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try {
            $tables=$purpose==='enrollment'?['staff','tenant','customer','mfa_factor','customer_mfa']:['staff','tenant','device','branch','staff_branch','verified_session'];
            foreach($tables as $table) {
                // Never expose password hashes or protected MFA secrets to auxiliary services.
                $columns=match($table){
                    'staff'=>'id,tenant_id,status,auth_epoch',
                    'tenant'=>'id,status',
                    'customer'=>'id,status,auth_epoch',
                    'mfa_factor'=>'id,tenant_id,staff_id',
                    'customer_mfa'=>'id,customer_id',
                    default=>null
                };
                $priv=$columns===null?'SELECT':"SELECT ($columns)";
                $this->admin->exec("GRANT $priv ON $schema.$table TO $account");
            }
            if($purpose==='enrollment') $this->admin->exec("GRANT INSERT ON $schema.factor_enrollment_grant TO $account");
        } catch (\Throwable $error) {$this->admin->exec("DROP USER $account");throw $error;}
    }

    public function provisionSupportAuthority(string $user,#[\SensitiveParameter] string $password,string $host='localhost'): void
    {
        if (!preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D',$user) ||
            !preg_match('/\A(?:localhost|[0-9.]+|%)\z/D',$host) || strlen($password)<24) {
            throw new RuntimeException('Invalid independent support authority');
        }
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $schema=chr(96).$this->prefix.'_ops'.chr(96);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try {
            $this->admin->exec("GRANT SELECT, INSERT, UPDATE (enabled,epoch) ON $schema.support_control TO $account");
            $this->admin->exec("GRANT SELECT, UPDATE (status,epoch) ON $schema.support_expert TO $account");
        } catch (\Throwable $error) {$this->admin->exec("DROP USER $account");throw $error;}
    }

    public function provisionRegistration(bool $support,string $user,#[\SensitiveParameter] string $password,string $host='localhost'): void
    {
        if(!preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D',$user)||!preg_match('/\A(?:localhost|[0-9.]+|%)\z/D',$host)||strlen($password)<24)throw new RuntimeException('Invalid registration account');
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $schema=chr(96).$this->prefix.($support?'_ops':'_identity').chr(96);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try {
            if($support){
                $this->admin->exec("GRANT SELECT, INSERT ON $schema.support_expert TO $account");
                $this->admin->exec("GRANT SELECT, INSERT, UPDATE (used_at) ON $schema.support_webauthn_grant TO $account");
            }else{
                $this->admin->exec("GRANT SELECT (id,status,auth_epoch), UPDATE (auth_epoch) ON $schema.platform_admin TO $account");
                $this->admin->exec("GRANT SELECT (id,admin_id,type), INSERT ON $schema.admin_mfa TO $account");
                $this->admin->exec("GRANT SELECT (token_hash,realm,account_id,account_epoch,consumed_at,expires_at,attempts), UPDATE (consumed_at,attempts) ON $schema.login_challenge TO $account");
                $this->admin->exec("GRANT SELECT, INSERT, UPDATE (used_at) ON $schema.admin_webauthn_grant TO $account");
            }
        }catch(\Throwable $e){$this->admin->exec("DROP USER $account");throw $e;}
    }

    // Dedicated private stock reader; no mutation, credential or unrelated domain access.
    public function provisionWarehouseReader(string $user,#[\SensitiveParameter] string $password,string $host='localhost'): void
    {
        if(!preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D',$user)||!preg_match('/\A(?:localhost|[0-9.]+|%)\z/D',$host)||strlen($password)<24) {
            throw new RuntimeException('Invalid warehouse reader account');
        }
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $identity=chr(96).$this->prefix.'_identity'.chr(96);
        $erp=chr(96).$this->prefix.'_erp'.chr(96);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try {
            $tables=[
                'verified_session'=>'token_hash,realm,account_id,tenant_id,account_epoch,device_id,device_epoch,bound_branch,device_key_hash,expires_at,revoked_at',
                'staff'=>'tenant_id,id,auth_epoch,status',
                'tenant'=>'id,status',
                'device'=>'tenant_id,id,epoch,status,branch_id,public_key',
                'branch'=>'tenant_id,id,status',
                'staff_branch'=>'tenant_id,staff_id,branch_id,status',
                'staff_warehouse'=>'tenant_id,staff_id,branch_id,warehouse_id,status',
                'warehouse'=>'tenant_id,branch_id,id,status',
                'staff_role'=>'tenant_id,staff_id,role_id,branch_id,valid_until',
                'role_permission'=>'tenant_id,role_id,permission_id,scope_kind',
                'permission'=>'id,code'
            ];
            foreach($tables as $table=>$columns) {
                $this->admin->exec("GRANT SELECT ($columns) ON $identity.$table TO $account");
            }
            $this->admin->exec("GRANT SELECT (tenant_id,id,product_id,warehouse_id,physical_qty,reserved_qty,offline_qty,external_qty,other_qty,version) ON $erp.stock_bucket TO $account");
        } catch (\Throwable $e) {
            $this->admin->exec("DROP USER $account");
            throw $e;
        }
    }
    // Seller workflow is an independent server credential, never a browser or ERP SQL identity.
    public function provisionSellerVerification(string $user,#[\SensitiveParameter] string $password,string $host='localhost'): void
    {
        if(!preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D',$user)||!preg_match('/\A(?:localhost|[0-9.]+|%)\z/D',$host)||strlen($password)<24)throw new RuntimeException('Invalid seller verification account');
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $schema=chr(96).$this->prefix.'_identity'.chr(96);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try {
            foreach([
                'verified_session'=>'token_hash,realm,account_id,tenant_id,account_epoch,device_id,device_epoch,bound_branch,device_key_hash,expires_at,revoked_at',
                'staff'=>'tenant_id,id,auth_epoch,status','tenant'=>'id,status,policy_version',
                'device'=>'tenant_id,id,epoch,status,branch_id,public_key','branch'=>'tenant_id,id,status,activity',
                'staff_branch'=>'tenant_id,staff_id,branch_id,status','staff_role'=>'tenant_id,staff_id,role_id,branch_id,valid_until',
                'role_permission'=>'tenant_id,role_id,permission_id,scope_kind','permission'=>'id,code',
                'platform_admin'=>'id,auth_epoch,status','admin_role_member'=>'admin_id,role_id','admin_role_permission'=>'role_id,permission_id'
            ] as $table=>$cols)$this->admin->exec("GRANT SELECT ($cols) ON $schema.$table TO $account");
            foreach([
                'seller_verification_policy'=>'SELECT',
                'seller_application'=>'SELECT, INSERT, UPDATE (status,reviewed_by,reviewed_at)',
                'verification_document'=>'SELECT, INSERT, UPDATE (decision)',
                'seller_branch_state'=>'SELECT, INSERT, UPDATE (active_application,pending_application)',
                'seller_protected_evidence'=>'SELECT, INSERT',
                'seller_verification_audit'=>'SELECT, INSERT'
            ] as $table=>$priv)$this->admin->exec("GRANT $priv ON $schema.$table TO $account");
        } catch (\Throwable $e) {$this->admin->exec("DROP USER $account");throw $e;}
    }

    // Authentication may consume challenges and rotate sessions. It cannot
    // enroll factors, change passwords, administer roles or read ERP data.
    public function provisionHttpAuth(string $user, #[\SensitiveParameter] string $password, string $host='localhost'): void
    {
        if (!preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D',$user) ||
            !preg_match('/\A(?:localhost|[0-9.]+|%)\z/D',$host) || strlen($password)<24) {
            throw new RuntimeException('Invalid authentication account');
        }
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try {
            foreach ([
                'tenant'=>'SELECT (id,status)',
                'branch'=>'SELECT (tenant_id,id,status)',
                'staff_branch'=>'SELECT (tenant_id,staff_id,branch_id,status)',
                'device'=>'SELECT (tenant_id,id,branch_id,public_key,epoch,status)',
                'staff'=>'SELECT (id,tenant_id,login_normalized,password_hash,status,auth_epoch)',
                'customer'=>'SELECT (id,login_normalized,password_hash,status,auth_epoch)',
                'platform_admin'=>'SELECT (id,login_normalized,password_hash,status,auth_epoch)',
                'mfa_factor'=>'SELECT, UPDATE (last_counter)',
                'customer_mfa'=>'SELECT, UPDATE (last_counter)',
                'admin_mfa'=>'SELECT, UPDATE (last_counter)',
                'auth_attempt'=>'SELECT, INSERT, UPDATE (attempts,window_start)',
                'login_challenge'=>'SELECT, INSERT, UPDATE (attempts,consumed_at)',
                'verified_session'=>'SELECT, INSERT, UPDATE (revoked_at)',
                'staff_session'=>'SELECT, INSERT, UPDATE (revoked_at)',
                'customer_session'=>'SELECT, INSERT, UPDATE (revoked_at)',
                'admin_session'=>'SELECT, INSERT, UPDATE (revoked_at)',
            ] as $table=>$priv) {
                $this->admin->exec("GRANT $priv ON {$this->prefix}_identity.$table TO $account");
            }
        } catch (\Throwable $e) {
            $this->admin->exec("DROP USER $account");
            throw $e;
        }
    }

    public function provisionCatalogSync(string $user,string $password,string $host='localhost'): void
    {
        if (!preg_match('/^[a-z][a-z0-9_]{0,31}$/D',$user) || !preg_match('/^(localhost|[0-9.]+|%)$/D',$host) || strlen($password)<24) {
            throw new RuntimeException('Invalid catalog account');
        }
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $catalog=chr(96).$this->prefix.'_catalog'.chr(96);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try {
            $tables=[
                'hub_catalog_state'=>'SELECT, INSERT, UPDATE',
                'hub_catalog_snapshot'=>'SELECT, INSERT',
                'hub_catalog_node'=>'SELECT, INSERT',
                'hub_catalog_field'=>'SELECT, INSERT',
                'hub_catalog_option'=>'SELECT, INSERT',
                'hub_catalog_identity_map'=>'SELECT, INSERT, UPDATE (snapshot_token,source_revision,scope_revision,state)',
                'category'=>'SELECT, INSERT, UPDATE (parent_id,name,version,state)',
                'attribute'=>'SELECT, INSERT, UPDATE (datatype,unit,version)',
                'attribute_value'=>'SELECT, INSERT, UPDATE (display)',
                'category_attribute'=>'SELECT, INSERT, UPDATE (category_id,attribute_id,required,order_no), DELETE',
                'category_target_projection'=>'SELECT, INSERT, UPDATE (target_app_id,central_category_id,parent_central_id,local_category_id,distribution_version,schema_version,digest,state)'
            ];
            foreach($tables as $table=>$privileges){
                $this->admin->exec("GRANT $privileges ON $catalog.$table TO $account");
            }
        } catch (\Throwable $error) {
            $this->admin->exec("DROP USER $account");
            throw $error;
        }
    }

    /** Public reader can select only active, signed Hub-backed canonical variants. */
    public function provisionPublicVariantReader(string $user,#[\SensitiveParameter] string $password,string $host='localhost'): void
    {
        if(!preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D',$user)||
            !preg_match('/\A(?:localhost|[0-9.]+|%)\z/D',$host)||strlen($password)<24){
            throw new RuntimeException('Invalid public variant reader account');
        }
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $catalog=chr(96).$this->prefix.'_catalog'.chr(96);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try{
            foreach([
                'canonical_product'=>'id,category_id,sku,state,display_name',
                'canonical_variant'=>'id,product_id,version,hub_app_id,hub_snapshot_token,hub_category_node_id,hub_scope_revision',
                'hub_catalog_state'=>'app_id,revision,token,phase',
                'hub_catalog_snapshot'=>'app_id,token,revision',
                'hub_catalog_node'=>'app_id,token,node_id,selectable,scope_revision',
                'hub_catalog_identity_map'=>'app_id,entity_kind,remote_id,owner_remote_id,local_id,central_id,snapshot_token,source_revision,scope_revision,state',
                'category_target_projection'=>'target_app_id,central_category_id,distribution_version,schema_version,state'
            ] as $table=>$columns){
                $this->admin->exec("GRANT SELECT ($columns) ON $catalog.$table TO $account");
            }
        }catch(\Throwable $error){
            $this->admin->exec("DROP USER $account");
            throw $error;
        }
    }

    /** Minimal identity reader for product/media branch authorization. */
    public function provisionProductMediaIdentity(string $user,#[\SensitiveParameter] string $password,string $host='localhost'): void
    {
        if(!preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D',$user)||
            !preg_match('/\A(?:localhost|[0-9.]+|%)\z/D',$host)||strlen($password)<24){
            throw new RuntimeException('Invalid product/media identity account');
        }
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $schema=chr(96).$this->prefix.'_identity'.chr(96);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try{
            foreach([
                'tenant'=>'id,status',
                'branch'=>'tenant_id,id,status',
                'staff'=>'id,tenant_id,status,auth_epoch',
                'staff_branch'=>'tenant_id,staff_id,branch_id,status',
                'device'=>'tenant_id,id,branch_id,public_key,epoch,status',
                'verified_session'=>'*',
                'staff_role'=>'tenant_id,staff_id,role_id,branch_id,valid_until',
                'role_permission'=>'tenant_id,role_id,permission_id,scope_kind',
                'permission'=>'id,code'
            ] as $table=>$columns){
                $priv=$columns==='*'?'SELECT':"SELECT ($columns)";
                $this->admin->exec("GRANT $priv ON $schema.$table TO $account");
            }
        }catch(\Throwable $error){
            $this->admin->exec("DROP USER $account");
            throw $error;
        }
    }

    /** Writer may only create/read tenant-scoped private media metadata. */
    public function provisionProductMediaWriter(string $user,#[\SensitiveParameter] string $password,string $host='localhost'): void
    {
        if(!preg_match('/\A[a-z][a-z0-9_]{0,31}\z/D',$user)||
            !preg_match('/\A(?:localhost|[0-9.]+|%)\z/D',$host)||strlen($password)<24){
            throw new RuntimeException('Invalid product/media writer account');
        }
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $table=chr(96).$this->prefix.'_erp'.chr(96).'.'.chr(96).'tenant_media_asset'.chr(96);
        $identity=chr(96).$this->prefix.'_identity'.chr(96);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try{
            $this->admin->exec("GRANT SELECT, INSERT ON $table TO $account");
            $this->admin->exec("GRANT SELECT (id), REFERENCES ON $identity.tenant TO $account");
            $this->admin->exec("GRANT SELECT (tenant_id,staff_id,branch_id), REFERENCES ON $identity.staff_branch TO $account");
        }catch(\Throwable $error){
            $this->admin->exec("DROP USER $account");
            throw $error;
        }
    }

    /** Product writer: tenant ERP writes plus read-only Hub catalog and identity metadata. */
    public function provisionProductService(string $user,#[\SensitiveParameter] string $password,string $host='localhost'): void
    {
        if(!preg_match('/\\A[a-z][a-z0-9_]{0,31}\\z/D',$user)||
            !preg_match('/\\A(?:localhost|[0-9.]+|%)\\z/D',$host)||strlen($password)<24){
            throw new RuntimeException('Invalid product service account');
        }
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $erp=chr(96).$this->prefix.'_erp'.chr(96);
        $catalog=chr(96).$this->prefix.'_catalog'.chr(96);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try{
            $erpTables=[
                'product'=>'SELECT, INSERT',
                'product_measurement'=>'SELECT, INSERT',
                'product_certificate'=>'SELECT, INSERT',
                'product_media'=>'SELECT, INSERT',
                'tenant_media_asset'=>'SELECT (tenant_id,id,asset_kind,access_state)',
                'product_request'=>'SELECT, INSERT, UPDATE (state,product_id,response_json)'
            ];
            foreach($erpTables as $table=>$privilege){
                $this->admin->exec("GRANT $privilege ON $erp.$table TO $account");
            }
            $catalogTables=[
                'canonical_product'=>'id,category_id,sku,brand,state,display_name',
                'canonical_variant'=>'id,product_id,variant_key,version,hub_app_id,hub_snapshot_token,hub_category_node_id,hub_scope_revision',
                'hub_catalog_state'=>'app_id,revision,token,phase',
                'hub_catalog_snapshot'=>'app_id,token,revision',
                'hub_catalog_node'=>'app_id,token,node_id,selectable,scope_revision',
                'hub_catalog_identity_map'=>'app_id,entity_kind,remote_id,owner_remote_id,local_id,central_id,snapshot_token,source_revision,scope_revision,state',
                'category_target_projection'=>'target_app_id,central_category_id,distribution_version,schema_version,state',
                'purity'=>'id,metal_id,karat_theoretical,commercial_milyem',
                'certificate_type'=>'id,issuer_code,scheme,required_fields_version'
            ];
            foreach($catalogTables as $table=>$columns){
                $this->admin->exec("GRANT SELECT ($columns) ON $catalog.$table TO $account");
            }
            $identity=chr(96).$this->prefix.'_identity'.chr(96);
            $identityTables=[
                'tenant'=>'id,status',
                'branch'=>'tenant_id,id,status',
                'staff'=>'tenant_id,id,status,auth_epoch',
                'staff_branch'=>'tenant_id,staff_id,branch_id,status',
                'device'=>'tenant_id,id,branch_id,public_key,epoch,status',
                'verified_session'=>'*',
                'staff_role'=>'tenant_id,staff_id,role_id,branch_id,valid_until',
                'role'=>'tenant_id,id,version',
                'role_permission'=>'tenant_id,role_id,permission_id,scope_kind',
                'permission'=>'id,code'
            ];
            foreach($identityTables as $table=>$columns){
                $privilege=$columns==='*'?'SELECT':"SELECT ($columns)";
                $this->admin->exec("GRANT $privilege ON $identity.$table TO $account");
            }
        }catch(\Throwable $error){
            $this->admin->exec("DROP USER $account");
            throw $error;
        }
    }

    public function provisionHttp(string $user,string $password,string $host='localhost'): void
    {
        if (!preg_match('/^[a-z][a-z0-9_]{0,31}$/D',$user) || !preg_match('/^(localhost|[0-9.]+|%)$/D',$host) || strlen($password)<24) {
            throw new RuntimeException('Invalid HTTP account');
        }
        $account=$this->admin->quote($user).'@'.$this->admin->quote($host);
        $this->admin->exec("CREATE USER $account IDENTIFIED BY ".$this->admin->quote($password));
        try {
            foreach (['ops.http_source'=>'SELECT','ops.http_limit'=>'SELECT, INSERT, UPDATE',
                'ops.http_inbox'=>'SELECT, INSERT','ops.http_outbox'=>'INSERT',
                'identity.tenant'=>'SELECT (id,status)','migration.history'=>'SELECT'] as $table=>$priv) {
                $this->admin->exec("GRANT $priv ON {$this->prefix}_$table TO $account");
            }
        } catch (\Throwable $e) {
            $this->admin->exec("DROP USER $account");
            throw $e;
        }
    }
}
