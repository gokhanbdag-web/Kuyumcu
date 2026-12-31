"""K06 ownership and tenant-scope MariaDB regression probes; disposable fixture only."""
import os, subprocess
svc = os.environ["PROBE_CONTAINER"]
def sql(q, ok=True):
    p = subprocess.run(["docker","exec","-i",svc,"mariadb","-uroot","-p06-ci-only","--batch","--skip-column-names"],input=q,text=True,capture_output=True,timeout=90)
    if ok and p.returncode: raise RuntimeError(p.stderr[-3000:])
    return p
def ck(ok,label):
    if not ok: raise AssertionError(label)
    print("PASS ownership scope",label,flush=True)
def deny(q,label,codes=(1452,1062,4025)):
    p=sql(q,False)
    ck(p.returncode!=0 and any("ERROR "+str(c)+" " in p.stderr for c in codes),label+" "+p.stderr[-500:])
def U(i): return "UNHEX(LPAD(HEX(%d),32,'0'))"%i
def H(s): return "UNHEX(REPEAT('%s',32))"%s
ta,tb,ba,bb=map(U,[1,2,11,22])
staff_a,staff_b,admin_a=map(U,[960003,960004,960005])
ca,cb=map(U,[960001,960002])
cart_a=U(960010)
prod,variant,cat=map(U,[960020,960021,960022])
seller_a,seller_b=map(U,[960030,960031])
offer_a,offer_b=map(U,[960040,960041])
device_a,device_b=map(U,[960050,960051])
sql(f"""INSERT INTO k06_identity.branch VALUES({tb},{bb},'B1','jewelry','active');
INSERT INTO k06_identity.staff VALUES({ta},{staff_a},'support-a','fixture-hash','active',1),({tb},{staff_b},'support-b','fixture-hash','active',1);
INSERT INTO k06_identity.platform_admin VALUES({admin_a},'platform-support','fixture-hash','active',1);
INSERT INTO k06_identity.customer VALUES
({ca},'ownership-a@example.invalid','fixture-hash','active'),
({cb},'ownership-b@example.invalid','fixture-hash','active');
INSERT INTO k06_catalog.category VALUES({cat},NULL,'ownership-fixture','Ownership fixture',1,'active');
INSERT INTO k06_catalog.canonical_product VALUES({prod},{cat},'OWNERSHIP-FIXTURE','fixture','active',1);
INSERT INTO k06_catalog.canonical_variant VALUES({variant},{prod},'default',1);
INSERT INTO k06_commerce.seller_public VALUES
({ta},{seller_a},{U(960032)},'Seller A',1,'active'),
({tb},{seller_b},{U(960033)},'Seller B',1,'active');
INSERT INTO k06_commerce.offer VALUES
({ta},{offer_a},{seller_a},{variant},{U(960034)},10,'TRY',1,'published'),
({tb},{offer_b},{seller_b},{variant},{U(960035)},12,'TRY',1,'published');
INSERT INTO k06_identity.device VALUES
({ta},{device_a},{ba},'fixture-device-A',{H('a1')},'active',1),
({tb},{device_b},{bb},'fixture-device-B',{H('b1')},'active',1);
INSERT INTO k06_commerce.cart VALUES({cart_a},{ca},'active',1);""")
sql(f"INSERT INTO k06_commerce.cart_line VALUES({U(960060)},{cart_a},{ca},{ta},{offer_a},1,1)")
sql(f"INSERT INTO k06_commerce.cart_line VALUES({U(960061)},{cart_a},{ca},{tb},{offer_b},1,1)")
ck(sql(f"SELECT COUNT(*) FROM k06_commerce.cart_line WHERE cart_id={cart_a}").stdout.strip()=="2","one customer cart may contain offers from two seller tenants")
deny(f"INSERT INTO k06_commerce.cart_line VALUES({U(960062)},{cart_a},{cb},{ta},{offer_a},1,1)","cart line cannot substitute another customer for cart owner")
deny(f"INSERT INTO k06_commerce.cart_line VALUES({U(960063)},{cart_a},{ca},{ta},{offer_a},2,1)","same cart cannot duplicate one seller offer line")
alert=U(960070)
sql(f"INSERT INTO k06_commerce.price_alert VALUES({alert},{ca},{ta},{offer_a},'TRY','price',9,'active',1,NOW(6))")
sql(f"INSERT INTO k06_commerce.alert_delivery VALUES({U(960071)},{ca},{ta},{alert},{U(960072)},'email','queued',0,NOW(6))")
deny(f"INSERT INTO k06_commerce.alert_delivery VALUES({U(960073)},{cb},{ta},{alert},{U(960074)},'email','queued',0,NOW(6))","delivery cannot change alert customer")
deny(f"INSERT INTO k06_commerce.alert_delivery VALUES({U(960075)},{ca},{tb},{alert},{U(960076)},'email','queued',0,NOW(6))","delivery cannot change alert seller tenant")
deny(f"INSERT INTO k06_commerce.support_ticket VALUES({U(960080)},NULL,NULL,'fixture','open',{U(960081)})","support ticket cannot be anonymous/unscoped")
sql(f"""INSERT INTO k06_commerce.support_ticket VALUES
({U(960082)},{ca},NULL,'customer-support','open',{U(960083)}),
({U(960084)},NULL,{ta},'tenant-device-support','open',{U(960085)}),
({U(960086)},{ca},{ta},'customer-and-tenant-support','open',{U(960087)});""")
ck(sql(f"SELECT COUNT(*) FROM k06_commerce.support_ticket WHERE id IN ({U(960082)},{U(960084)},{U(960086)})").stdout.strip()=="3","three declared support ownership shapes persist")
sql(f"INSERT INTO k06_ops.support_grant VALUES({U(960090)},{ta},{device_a},'independent-expert','diagnostics','2099-01-01','active')")
deny(f"INSERT INTO k06_ops.support_grant VALUES({U(960091)},{tb},{device_a},'independent-expert','diagnostics','2099-01-01','active')","support grant cannot cross tenant/device binding")
sql(f"INSERT INTO k06_ops.diagnostics_event VALUES({U(960092)},{ta},{device_a},'fixture://redacted',{U(960093)},DATE_ADD(NOW(6),INTERVAL 1 DAY))")
deny(f"INSERT INTO k06_ops.diagnostics_event VALUES({U(960094)},{tb},{device_a},'fixture://redacted',{U(960095)},DATE_ADD(NOW(6),INTERVAL 1 DAY))","diagnostics event cannot cross tenant/device binding")
# Typed sender principal and ticket-owner/tenant binding.
sql(f"""INSERT INTO k06_commerce.support_message
(id,ticket_id,sender_kind,sender_customer_id,sender_tenant_id,sender_staff_id,sender_admin_id,ciphertext,nonce,auth_tag,key_ref,created_at,retention_until,redacted_at)
VALUES ({U(960100)},{U(960082)},'buyer',{ca},NULL,NULL,NULL,UNHEX('A1B2C3'),RANDOM_BYTES(12),RANDOM_BYTES(16),{U(960101)},NOW(6),DATE_ADD(NOW(6),INTERVAL 365 DAY),NULL),
({U(960112)},{U(960084)},'seller',NULL,{ta},{staff_a},NULL,UNHEX('A1B2C3'),RANDOM_BYTES(12),RANDOM_BYTES(16),{U(960113)},NOW(6),DATE_ADD(NOW(6),INTERVAL 365 DAY),NULL),
({U(960114)},{U(960082)},'support',NULL,NULL,NULL,{admin_a},UNHEX('A1B2C3'),RANDOM_BYTES(12),RANDOM_BYTES(16),{U(960115)},NOW(6),DATE_ADD(NOW(6),INTERVAL 365 DAY),NULL),
({U(960116)},{U(960084)},'support',NULL,{ta},{staff_a},NULL,UNHEX('A1B2C3'),RANDOM_BYTES(12),RANDOM_BYTES(16),{U(960117)},NOW(6),DATE_ADD(NOW(6),INTERVAL 365 DAY),NULL)""")
ck(sql(f"SELECT COUNT(*) FROM k06_commerce.support_message WHERE id IN ({U(960100)},{U(960112)},{U(960114)},{U(960116)})").stdout.strip()=="4","buyer, seller and platform/tenant support senders bind to typed principals and ticket scope")
deny(f"""INSERT INTO k06_commerce.support_message (id,ticket_id,sender_kind,sender_customer_id,sender_tenant_id,sender_staff_id,sender_admin_id,ciphertext,nonce,auth_tag,key_ref,created_at,retention_until,redacted_at) VALUES ({U(960118)},{U(960082)},'buyer',{cb},NULL,NULL,NULL,UNHEX('A1'),RANDOM_BYTES(12),RANDOM_BYTES(16),{U(960119)},NOW(6),DATE_ADD(NOW(6),INTERVAL 365 DAY),NULL)""","buyer sender must equal ticket customer")
deny(f"""INSERT INTO k06_commerce.support_message (id,ticket_id,sender_kind,sender_customer_id,sender_tenant_id,sender_staff_id,sender_admin_id,ciphertext,nonce,auth_tag,key_ref,created_at,retention_until,redacted_at) VALUES ({U(960120)},{U(960084)},'seller',NULL,{tb},{staff_b},NULL,UNHEX('A1'),RANDOM_BYTES(12),RANDOM_BYTES(16),{U(960121)},NOW(6),DATE_ADD(NOW(6),INTERVAL 365 DAY),NULL)""","seller staff tenant must equal ticket tenant")
deny(f"""INSERT INTO k06_commerce.support_message (id,ticket_id,sender_kind,sender_customer_id,sender_tenant_id,sender_staff_id,sender_admin_id,ciphertext,nonce,auth_tag,key_ref,created_at,retention_until,redacted_at) VALUES ({U(960122)},{U(960082)},'buyer',{U(969991)},NULL,NULL,NULL,UNHEX('A1'),RANDOM_BYTES(12),RANDOM_BYTES(16),{U(960123)},NOW(6),DATE_ADD(NOW(6),INTERVAL 365 DAY),NULL)""","buyer sender must reference an existing customer")
deny(f"""INSERT INTO k06_commerce.support_message (id,ticket_id,sender_kind,sender_customer_id,sender_tenant_id,sender_staff_id,sender_admin_id,ciphertext,nonce,auth_tag,key_ref,created_at,retention_until,redacted_at) VALUES ({U(960124)},{U(960084)},'seller',NULL,{ta},{U(969992)},NULL,UNHEX('A1'),RANDOM_BYTES(12),RANDOM_BYTES(16),{U(960125)},NOW(6),DATE_ADD(NOW(6),INTERVAL 365 DAY),NULL)""","seller sender must reference existing staff")
deny(f"""INSERT INTO k06_commerce.support_message (id,ticket_id,sender_kind,sender_customer_id,sender_tenant_id,sender_staff_id,sender_admin_id,ciphertext,nonce,auth_tag,key_ref,created_at,retention_until,redacted_at) VALUES ({U(960126)},{U(960082)},'support',NULL,NULL,NULL,{U(969993)},UNHEX('A1'),RANDOM_BYTES(12),RANDOM_BYTES(16),{U(960127)},NOW(6),DATE_ADD(NOW(6),INTERVAL 365 DAY),NULL)""","platform support sender must reference existing admin")
deny(f"""INSERT INTO k06_commerce.support_message (id,ticket_id,sender_kind,sender_customer_id,sender_tenant_id,sender_staff_id,sender_admin_id,ciphertext,nonce,auth_tag,key_ref,created_at,retention_until,redacted_at) VALUES ({U(960128)},{U(960082)},'buyer',{ca},{ta},{staff_a},NULL,UNHEX('A1'),RANDOM_BYTES(12),RANDOM_BYTES(16),{U(960129)},NOW(6),DATE_ADD(NOW(6),INTERVAL 365 DAY),NULL)""","sender kind rejects mixed principal shapes",(4025,))
deny(f"""INSERT INTO k06_commerce.support_message (id,ticket_id,sender_kind,sender_customer_id,sender_tenant_id,sender_staff_id,sender_admin_id,ciphertext,nonce,auth_tag,key_ref,created_at,retention_until,redacted_at) VALUES ({U(960130)},{U(960082)},'buyer',NULL,NULL,NULL,NULL,UNHEX('A1'),RANDOM_BYTES(12),RANDOM_BYTES(16),{U(960131)},NOW(6),DATE_ADD(NOW(6),INTERVAL 365 DAY),NULL)""","sender kind rejects missing principal",(4025,))
deny(f"UPDATE k06_commerce.support_message SET sender_customer_id={cb} WHERE id={U(960100)}","redaction cannot rewrite sender identity",(1644,))
ck(sql(f"SELECT COUNT(*) FROM k06_commerce.support_message WHERE id={U(960100)} AND OCTET_LENGTH(ciphertext)=3").stdout.strip()=="1","support message stores ciphertext and typed sender metadata")
sql(f"UPDATE k06_commerce.support_message SET ciphertext=NULL,redacted_at=NOW(6) WHERE id={U(960100)}")
ck(sql(f"SELECT COUNT(*) FROM k06_commerce.support_message WHERE id={U(960100)} AND ciphertext IS NULL AND redacted_at IS NOT NULL").stdout.strip()=="1","support retention redaction removes ciphertext and records timestamp")
deny(f"UPDATE k06_commerce.support_message SET ciphertext=UNHEX('A1B2C3'),redacted_at=NULL WHERE id={U(960100)}","redacted support message cannot be restored",(1644,))
deny(f"""INSERT INTO k06_commerce.support_message (id,ticket_id,sender_kind,sender_customer_id,sender_tenant_id,sender_staff_id,sender_admin_id,ciphertext,nonce,auth_tag,key_ref,created_at,retention_until,redacted_at) VALUES ({U(960132)},{U(960082)},'buyer',{ca},NULL,NULL,NULL,X'',RANDOM_BYTES(12),RANDOM_BYTES(16),{U(960133)},NOW(6),DATE_ADD(NOW(6),INTERVAL 365 DAY),NULL)""","support message rejects empty ciphertext")
deny(f"""INSERT INTO k06_commerce.support_message (id,ticket_id,sender_kind,sender_customer_id,sender_tenant_id,sender_staff_id,sender_admin_id,ciphertext,nonce,auth_tag,key_ref,created_at,retention_until,redacted_at) VALUES ({U(960134)},{U(969999)},'buyer',{ca},NULL,NULL,NULL,UNHEX('A1'),RANDOM_BYTES(12),RANDOM_BYTES(16),{U(960135)},NOW(6),DATE_ADD(NOW(6),INTERVAL 365 DAY),NULL)""","support message cannot reference another or missing ticket")
deny(f"""INSERT INTO k06_commerce.support_message (id,ticket_id,sender_kind,sender_customer_id,sender_tenant_id,sender_staff_id,sender_admin_id,ciphertext,nonce,auth_tag,key_ref,created_at,retention_until,redacted_at) VALUES ({U(960136)},{U(960082)},'buyer',{ca},NULL,NULL,NULL,UNHEX('A1'),RANDOM_BYTES(12),RANDOM_BYTES(16),{U(960137)},NOW(6),NOW(6),NULL)""","support retention must end after message creation")
deny(f"""INSERT INTO k06_commerce.support_message (id,ticket_id,sender_kind,sender_customer_id,sender_tenant_id,sender_staff_id,sender_admin_id,ciphertext,nonce,auth_tag,key_ref,created_at,retention_until,redacted_at) VALUES ({U(960138)},{U(960082)},'buyer',{ca},NULL,NULL,NULL,UNHEX('A1'),RANDOM_BYTES(12),RANDOM_BYTES(16),{U(960139)},NOW(6),DATE_ADD(NOW(6),INTERVAL 365 DAY),DATE_SUB(NOW(6),INTERVAL 1 DAY))""","support redaction cannot predate message creation")
print("Ownership scope MariaDB probes complete; disposable fixture only.")
