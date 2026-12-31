"""K06 v0.2.8 actual MariaDB design probes. Disposable fixture, not production or device I/O."""
import concurrent.futures
import hashlib
import json
import os
import tempfile
from pathlib import Path
import subprocess
from decimal import Decimal

svc = os.environ["PROBE_CONTAINER"]
def sql(q, ok=True):
    p = subprocess.run(["docker","exec","-i",svc,"mariadb","-uroot","-p06-ci-only","--batch","--skip-column-names"], input=q, text=True, capture_output=True, timeout=90)
    if ok and p.returncode:
        raise RuntimeError(p.stderr[-3000:])
    return p
def val(q): return sql(q).stdout.strip()
def U(i): return "UNHEX(LPAD(HEX(%d),32,'0'))" % i
def H(s): return "UNHEX(REPEAT('%s',32))" % s
def hx(s): return "UNHEX('%s')" % s
def ck(c, label):
    if not c: raise AssertionError(label)
    print("PASS K06 v0.2.8", label, flush=True)
def deny(q, label, codes=(1644,)):
    p=sql(q,False)
    ck(p.returncode!=0 and any("ERROR "+str(c)+" " in p.stderr for c in codes),label+" "+(p.stderr[-1000:] if p.returncode!=0 else "unexpected success"))
def canon(v): return json.dumps(v,sort_keys=True,separators=(",",":"),allow_nan=False).encode()
# Public-key verification uses OpenSSL's real NIST P-256 implementation.
# Keys are temporary fixture keys; no production trust root or provider.
class FixtureKey:
    def __init__(self):
        self.directory=tempfile.TemporaryDirectory(prefix="k06-p256-")
        self.private=Path(self.directory.name)/"private.pem"
        self.public=Path(self.directory.name)/"public.pem"
        subprocess.run(["openssl","genpkey","-algorithm","EC","-pkeyopt","ec_paramgen_curve:P-256","-out",str(self.private)],check=True,capture_output=True)
        subprocess.run(["openssl","pkey","-in",str(self.private),"-pubout","-out",str(self.public)],check=True,capture_output=True)
        self.der=subprocess.run(["openssl","pkey","-pubin","-in",str(self.public),"-outform","DER"],check=True,capture_output=True).stdout
def signed(v,key):
    return subprocess.run(["openssl","dgst","-sha256","-sign",str(key.private)],input=canon(v),capture_output=True,check=True).stdout.hex()
def verify(v,signature,key):
    try:
        data=bytes.fromhex(signature)
    except (ValueError,TypeError) as e:
        raise ValueError("invalid signature format") from e
    # Separate signature files per invocation avoid racing concurrent requests.
    with tempfile.NamedTemporaryFile() as sig:
        sig.write(data)
        sig.flush()
        result=subprocess.run(["openssl","dgst","-sha256","-verify",str(key.public),"-signature",sig.name],input=canon(v),capture_output=True)
    if result.returncode != 0: raise ValueError("invalid signature")
    return hashlib.sha256(canon(v)).hexdigest()

a,b,src,grant,batch,row1,row2,actor,store,foreign_store,store2=map(U,[1,2,920003,920005,920006,920007,920008,920001,11,920020,940010])
# The v0.2.5 fixture has one valid accepted row and one unresolved row.
for result in ("quarantine","conflict","missing","unavailable","invented","quarantined"):
    deny(f"INSERT INTO k06_erp.import_row VALUES({a},{U(940011)},{batch},3,'bad','{result}',{U(940012)})","nonaccepted result cannot hold target: "+result,(4025,))
deny(f"INSERT INTO k06_erp.import_row VALUES({a},{U(940011)},{batch},3,'bad','invented',NULL)","unrecognized result without target denied",(4025,))
deny(f"INSERT INTO k06_erp.import_row VALUES({a},{U(940011)},{batch},3,'bad','duplicate',NULL)","duplicate requires real target",(4025,))
deny(f"UPDATE k06_erp.import_batch_context SET store_id={foreign_store} WHERE tenant_id={a} AND batch_id={batch}","foreign tenant store denied",(1451,1452,))
deny(f"INSERT INTO k06_erp.import_source_grant VALUES({a},{U(940012)},1,{src},{actor},'api_once',{H('b1')},{H('b2')},'2099-01-01',0,{store},'v1',NULL)","API method requires connection",(4025,))
sql(f"""INSERT INTO k06_identity.branch VALUES({a},{store2},'v028-second-store','jewelry','active');
INSERT INTO k06_erp.import_source_grant VALUES({a},{U(940013)},1,{src},{actor},'file_once',{H('b1')},{H('b2')},'2099-01-01',0,{store2},'v1',NULL);
INSERT INTO k06_erp.import_batch VALUES({a},{U(940014)},{H('c2')},1,'preview',NULL);
INSERT INTO k06_erp.import_batch_context VALUES({a},{U(940014)},{src},{U(940013)},1,'stock',{H('d1')},{H('e1')},NULL,1,0,{store2},'v1');
INSERT INTO k06_erp.import_row VALUES({a},{U(940015)},{U(940014)},1,'item-2','accepted',{U(940016)});
INSERT INTO k06_erp.import_source_identity VALUES({a},{src},'stock','item-2',{H('f1')},{U(940015)},{U(940016)},{store2},{U(940014)});""")
ck(val(f"SELECT COUNT(*) FROM k06_erp.import_source_identity WHERE tenant_id={a} AND source_instance_id={src} AND source_key='item-2'")=="2","same source key is independent in two verified stores")
deny(f"INSERT INTO k06_erp.import_source_identity VALUES({a},{src},'stock','item-1',{H('f1')},{row1},{U(940016)},{store},{batch})","unresolved physical row cannot create source identity",(1452,))
deny(f"INSERT INTO k06_erp.import_source_identity VALUES({a},{src},'other','item-2',{H('f1')},{U(940015)},{U(940016)},{store},{U(940014)})","identity must match batch store and group",(1062,1452,))
# Separate valid row: wrong scope must fail the scoped batch FK, not a duplicate key.
sql(f"INSERT INTO k06_erp.import_row VALUES({a},{U(940017)},{U(940014)},2,'scope-test','accepted',{U(940018)})")
deny(f"INSERT INTO k06_erp.import_source_identity VALUES({a},{src},'stock','scope-test',{H('f1')},{U(940017)},{U(940018)},{store},{U(940014)})","first row must belong to same store",(1452,))
deny(f"INSERT INTO k06_erp.import_source_identity VALUES({a},{src},'stock','scope-test',{H('f1')},{U(940017)},{U(940019)},{store2},{U(940014)})","source identity must bind real row target",(1452,))
sql(f"""INSERT INTO k06_erp.import_source_grant VALUES({a},{grant},2,{src},{actor},'file_once',{H('b1')},{H('b2')},'2099-01-01',0,{store},'v2',NULL);
INSERT INTO k06_erp.import_batch VALUES({a},{U(940020)},{H('c3')},1,'preview',NULL);""")
deny(f"INSERT INTO k06_erp.import_batch_context VALUES({a},{U(940020)},{src},{grant},2,'stock',{H('d1')},{H('e1')},NULL,1,0,{store},'v1')","new grant revision cannot bind old source version",(1452,))
sql(f"""INSERT INTO k06_erp.import_batch_context VALUES({a},{U(940020)},{src},{grant},2,'stock',{H('d1')},{H('e1')},NULL,1,0,{store},'v2');
INSERT INTO k06_erp.import_row VALUES({a},{U(940021)},{U(940020)},1,'item-2','duplicate',{U(920099)});""")
deny(f"INSERT INTO k06_erp.import_source_identity VALUES({a},{src},'stock','item-2',{H('f1')},{U(940021)},{U(920099)},{store},{U(940020)})","source version does not create another historical identity",(1062,))

# Fiscal retry is a durable intent only. Existing operation/amount/device evidence
# is retained. The operation row serializes all inquiries and attempts.
op,dev,eq,inq_old,inq_pending,inq_new,inq_next=map(U,[930008,930003,930005,930010,940030,940031,940032])
sql(f"""UPDATE k06_erp.equipment_profile_evidence SET status='verified' WHERE tenant_id={a} AND equipment_id={eq} AND revision=1;
INSERT INTO k06_erp.fiscal_inquiry_evidence VALUES({a},{inq_pending},{op},{dev},{eq},100.00,'TRY','unknown',{H('a8')},'2026-01-03');
CREATE DATABASE IF NOT EXISTS k06_v028_probe;
DELIMITER //
CREATE PROCEDURE k06_v028_probe.consume_retry(IN p_attempt BIGINT,IN inquiry BINARY(16),IN auth BINARY(32),IN request_hash BINARY(32),IN at_time DATETIME(6),IN fail BOOLEAN)
proc: BEGIN
DECLARE locked_op BINARY(16); DECLARE state_arg VARCHAR(191); DECLARE last_time DATETIME(6); DECLARE previous_time DATETIME(6);
DECLARE n INT; DECLARE latest BINARY(16); DECLARE auth_expiry DATETIME(6); DECLARE device_state VARCHAR(191);
DECLARE existing BINARY(32); DECLARE existing_inquiry BINARY(16); DECLARE existing_auth BINARY(32); DECLARE profile_state VARCHAR(191);
DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
START TRANSACTION;
SELECT id,state INTO locked_op,state_arg FROM k06_erp.fiscal_operation_context WHERE tenant_id={a} AND id={op} FOR UPDATE;
IF locked_op IS NULL OR p_attempt IS NULL OR p_attempt<1 OR request_hash IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='operation scope'; END IF;
SELECT request_digest,inquiry_id,authorization_digest INTO existing,existing_inquiry,existing_auth FROM k06_erp.fiscal_retry_consumption WHERE tenant_id={a} AND operation_id={op} AND fiscal_retry_consumption.attempt_no=p_attempt;
IF existing IS NOT NULL THEN
 IF NOT(existing<=>request_hash AND existing_inquiry<=>inquiry AND existing_auth<=>auth) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='retry conflict'; END IF;
 COMMIT; LEAVE proc;
END IF;
SELECT status INTO device_state FROM k06_identity.device WHERE tenant_id={a} AND id={dev} AND branch_id={U(930001)} AND epoch=1 FOR UPDATE;
SELECT status INTO profile_state FROM k06_erp.equipment_profile_evidence WHERE tenant_id={a} AND equipment_id={eq} AND revision=1 AND observed_at<=at_time AND valid_until>at_time FOR UPDATE;
SELECT COUNT(*),MAX(consumed_at) INTO n,previous_time FROM k06_erp.fiscal_retry_consumption WHERE tenant_id={a} AND operation_id={op};
SELECT MAX(observed_at) INTO last_time FROM k06_erp.fiscal_inquiry_evidence WHERE tenant_id={a} AND operation_id={op};
IF n+1<>p_attempt OR state_arg NOT IN ('unknown','definitive_failure') OR device_state IS NULL OR device_state<>'active' OR profile_state IS NULL OR profile_state<>'verified' OR last_time IS NULL OR last_time>at_time OR (previous_time IS NOT NULL AND last_time<=previous_time) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='not current operation attempt'; END IF;
SELECT COUNT(*) INTO n FROM k06_erp.fiscal_inquiry_evidence WHERE tenant_id={a} AND operation_id={op} AND observed_at=last_time;
SELECT id INTO latest FROM k06_erp.fiscal_inquiry_evidence WHERE tenant_id={a} AND operation_id={op} AND observed_at=last_time AND outcome='definitive_failure' AND device_id={dev} AND equipment_id={eq} AND amount=100 AND currency='TRY' LIMIT 1;
SELECT expires_at INTO auth_expiry FROM k06_erp.fiscal_retry_authorization WHERE tenant_id={a} AND inquiry_id=inquiry AND operation_id={op} AND authorization_digest=auth FOR UPDATE;
IF n<>1 OR latest IS NULL OR latest<>inquiry OR auth_expiry IS NULL OR auth_expiry<=at_time THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='latest definitive evidence required'; END IF;
INSERT INTO k06_erp.fiscal_retry_consumption VALUES({a},{op},p_attempt,inquiry,auth,request_hash,at_time);
INSERT INTO k06_ops.outbox_event VALUES(UNHEX(LPAD(HEX(940050+p_attempt),32,'0')),'tenant-A',{op},p_attempt,'fiscal_retry_plan',{op},at_time);
IF fail THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='before commit'; END IF;
COMMIT;
END//
DELIMITER ;""")
def retry(attempt, inquiry, auth, request, now="2026-01-05", fail=False):
    return f"CALL k06_v028_probe.consume_retry({attempt},{inquiry},{H(auth)},{H(request)},'{now}',{int(fail)})"
deny(retry(1,inq_old,"9c","d1"),"older failure cannot supersede latest unknown inquiry")
sql(f"""INSERT INTO k06_erp.fiscal_inquiry_evidence VALUES({a},{inq_new},{op},{dev},{eq},100.00,'TRY','definitive_failure',{H('a9')},'2026-01-04');
INSERT INTO k06_erp.fiscal_retry_authorization VALUES({a},{inq_new},{op},'definitive_failure',{actor},{H('c1')},'2099-01-01');""")
deny(retry(1,inq_old,"9c","d1"),"older definitive failure cannot authorize current attempt")
deny(retry(1,inq_new,"c1","d1",now="2100-01-01"),"expired trust/authorization cannot authorize retry")
sql(f"UPDATE k06_identity.device SET status='revoked' WHERE tenant_id={a} AND id={dev}")
deny(retry(1,inq_new,"c1","d1"),"revoked device cannot authorize retry")
sql(f"UPDATE k06_identity.device SET status='active' WHERE tenant_id={a} AND id={dev}")
deny(retry(1,inq_new,"c1","d1",fail=True),"fiscal retry fault before commit")
ck(val(f"SELECT COUNT(*) FROM k06_erp.fiscal_retry_consumption WHERE operation_id={op}")=="0" and val(f"SELECT COUNT(*) FROM k06_ops.outbox_event WHERE id={U(940051)}")=="0","fiscal consumption and outbox roll back together")
with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
    result=list(pool.map(lambda _:sql(retry(1,inq_new,"c1","d1"),False),range(2)))
ck(all(x.returncode==0 for x in result),"two exact retry requests replay same durable intent")
ck(val(f"SELECT COUNT(*) FROM k06_erp.fiscal_retry_consumption WHERE operation_id={op}")=="1" and val(f"SELECT COUNT(*) FROM k06_ops.outbox_event WHERE id={U(940051)}")=="1","one retry per operation attempt and one outbox")
deny(retry(1,inq_new,"c1","d2"),"conflicting same attempt rejected")
deny(retry(2,inq_new,"c1","d2"),"old inquiry cannot authorize next attempt")
sql(f"""INSERT INTO k06_erp.fiscal_inquiry_evidence VALUES({a},{inq_next},{op},{dev},{eq},100.00,'TRY','definitive_failure',{H('aa')},'2026-01-06');
INSERT INTO k06_erp.fiscal_retry_authorization VALUES({a},{inq_next},{op},'definitive_failure',{actor},{H('c2')},'2099-01-01');""")
deny(retry(1,inq_next,"c2","d2",now="2026-01-07"),"fresh inquiry still cannot reuse consumed attempt")
sql(retry(2,inq_next,"c2","d2",now="2026-01-07"))
ck(val(f"SELECT COUNT(*) FROM k06_erp.fiscal_retry_consumption WHERE operation_id={op}")=="2","new definitive inquiry after prior intent allows next bounded attempt")

# Dynamic close: use independent disposable P-256 key, not a production trust format.
# Verify signature before invoking transaction; the transaction rechecks current
# device fingerprint/epoch, cursor and actual contiguous journal.
key=FixtureKey(); fingerprint=hashlib.sha256(key.der).hexdigest()
d,allocation,lease,bucket=map(U,[940060,940061,940062,207])
zero="0"*64
hash1=hashlib.sha256(bytes.fromhex(zero)+b"fixture-event-one").hexdigest()
hash2=hashlib.sha256(bytes.fromhex(hash1)+b"fixture-event-two").hexdigest()
sql(f"""INSERT INTO k06_identity.device VALUES({a},{d},{store},'disposable-fixture-key',{hx(fingerprint)},'active',1);
UPDATE k06_erp.stock_bucket SET offline_qty=offline_qty+1,version=version+1 WHERE tenant_id={a} AND id={bucket};
INSERT INTO k06_erp.stock_allocation VALUES({a},{allocation},{bucket},NULL,'offline',{d},1,0,'held',1,'2026-01-02');
INSERT INTO k06_erp.offline_lease VALUES({a},{lease},{allocation},{d},1,'2026-01-01','2026-01-02',{H('77')},'expired',0);
INSERT INTO k06_ops.sync_event VALUES({a},{d},1,{U(940063)},{hx(hash1)},{hx(zero)},1,'applied'),({a},{d},2,{U(940064)},{hx(hash2)},{hx(hash1)},1,'applied');
INSERT INTO k06_ops.sync_device_cursor VALUES({a},{d},2,1,{hx(hash2)});
DELIMITER //
CREATE PROCEDURE k06_v028_probe.close_dynamic(IN ep BIGINT,IN p_seq BIGINT,IN final_hash BINARY(32),IN key_hash BINARY(32),IN request_hash BINARY(32),IN fail BOOLEAN)
proc: BEGIN
DECLARE locked_bucket BINARY(16); DECLARE remaining DECIMAL(24,8); DECLARE st VARCHAR(191); DECLARE lease_ep BIGINT; DECLARE base_seq BIGINT;
DECLARE device_ep BIGINT; DECLARE dev_state VARCHAR(191); DECLARE current_key BINARY(32); DECLARE cursor_ep BIGINT; DECLARE cursor_seq BIGINT; DECLARE cursor_hash BINARY(32);
DECLARE prior BINARY(32); DECLARE receipt_seq BIGINT; DECLARE n INT; DECLARE gaps INT;
DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
START TRANSACTION;
SELECT id INTO locked_bucket FROM k06_erp.stock_bucket WHERE tenant_id={a} AND id={bucket} FOR UPDATE;
SELECT qty_granted-qty_consumed INTO remaining FROM k06_erp.stock_allocation WHERE tenant_id={a} AND id={allocation} AND bucket_id={bucket} AND grantee_id={d} AND kind='offline' FOR UPDATE;
SELECT state,epoch,last_seq INTO st,lease_ep,base_seq FROM k06_erp.offline_lease WHERE tenant_id={a} AND id={lease} AND allocation_id={allocation} AND device_id={d} FOR UPDATE;
IF locked_bucket IS NULL OR remaining IS NULL OR st IS NULL OR ep IS NULL OR lease_ep<>ep OR request_hash IS NULL OR final_hash IS NULL OR p_seq IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='lease scope'; END IF;
IF st='closed' THEN
 SELECT payload_hash,last_seq INTO prior,receipt_seq FROM k06_erp.lease_close_receipt WHERE tenant_id={a} AND lease_id={lease};
 IF NOT(prior<=>request_hash AND receipt_seq<=>p_seq) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='close replay conflict'; END IF;
 COMMIT; LEAVE proc;
END IF;
SELECT epoch,status,fingerprint_hash INTO device_ep,dev_state,current_key FROM k06_identity.device WHERE tenant_id={a} AND id={d} AND branch_id={store} FOR UPDATE;
SELECT epoch,last_contiguous_seq,last_hash INTO cursor_ep,cursor_seq,cursor_hash FROM k06_ops.sync_device_cursor WHERE tenant_id={a} AND device_id={d} FOR UPDATE;
IF st NOT IN ('active','expired') OR device_ep IS NULL OR device_ep<>ep OR dev_state<>'active' OR NOT(current_key<=>key_hash) OR cursor_ep IS NULL OR cursor_ep<>ep OR cursor_seq<>p_seq OR NOT(cursor_hash<=>final_hash) OR base_seq<>0 OR p_seq<1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='current close trust or cursor'; END IF;
SELECT COUNT(*) INTO n FROM k06_ops.sync_event WHERE tenant_id={a} AND device_id={d} AND sync_event.seq BETWEEN 1 AND p_seq AND state='applied';
SELECT COUNT(*) INTO gaps FROM k06_ops.sync_event s LEFT JOIN k06_ops.sync_event p ON p.tenant_id=s.tenant_id AND p.device_id=s.device_id AND p.seq=s.seq-1 WHERE s.tenant_id={a} AND s.device_id={d} AND s.seq BETWEEN 1 AND p_seq AND ((s.seq=1 AND s.prev_hash<>{hx(zero)}) OR (s.seq>1 AND (p.seq IS NULL OR p.hash<>s.prev_hash)) OR (s.seq=p_seq AND s.hash<>final_hash));
IF n<>p_seq OR gaps<>0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='noncontiguous journal'; END IF;
UPDATE k06_erp.stock_bucket SET offline_qty=offline_qty-remaining,version=version+1 WHERE tenant_id={a} AND id={bucket} AND offline_qty>=remaining;
IF ROW_COUNT()<>1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='bucket mismatch'; END IF;
UPDATE k06_erp.stock_allocation SET state='closed',version=version+1 WHERE tenant_id={a} AND id={allocation};
UPDATE k06_erp.offline_lease SET state='closed',last_seq=p_seq WHERE tenant_id={a} AND id={lease};
INSERT INTO k06_erp.lease_close_receipt VALUES({a},{U(940065)},{lease},p_seq,request_hash,'applied',NOW(6));
INSERT INTO k06_ops.outbox_event VALUES({U(940066)},'tenant-A',{allocation},2,'lease_closed',{allocation},NOW(6));
IF fail THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='before commit'; END IF;
COMMIT;
END//
DELIMITER ;""")
claims=dict(tenant=1,store=11,device=940060,allocation=940061,lease=940062,epoch=1,seq=2,hash=hash2,key=fingerprint)
def close_command(c, signature, fail=False):
    digest=verify(c,signature,key)
    if set(c)!=set(claims) or any(c[k]!=claims[k] for k in ("tenant","store","device","allocation","lease","key")): raise ValueError("scope")
    return f"CALL k06_v028_probe.close_dynamic({int(c['epoch'])},{int(c['seq'])},{hx(c['hash'])},{hx(c['key'])},{hx(digest)},{int(fail)})"
try:
    close_command(claims,"0"*64)
    raise AssertionError("tampered signature accepted")
except ValueError: ck(True,"changed signature rejected before database")
foreign=FixtureKey()
try:
    close_command(claims,signed(claims,foreign))
    raise AssertionError("foreign close signer accepted")
except ValueError: ck(True,"P-256 foreign close key denied")
changed=dict(claims,epoch=2)
deny(close_command(changed,signed(changed,key)),"signed stale/wrong epoch denied")
changed=dict(claims,seq=1)
deny(close_command(changed,signed(changed,key)),"signed incomplete cursor denied")
sql(f"UPDATE k06_identity.device SET fingerprint_hash={H('ee')} WHERE tenant_id={a} AND id={d}")
deny(close_command(claims,signed(claims,key)),"old signed key fails after fingerprint rotation")
sql(f"UPDATE k06_identity.device SET fingerprint_hash={hx(fingerprint)} WHERE tenant_id={a} AND id={d}")
sql(f"UPDATE k06_ops.sync_event SET prev_hash={H('ef')} WHERE tenant_id={a} AND device_id={d} AND seq=2")
deny(close_command(claims,signed(claims,key)),"valid signature cannot close discontinuous journal")
sql(f"UPDATE k06_ops.sync_event SET prev_hash={hx(hash1)} WHERE tenant_id={a} AND device_id={d} AND seq=2")
deny(close_command(claims,signed(claims,key),True),"dynamic close rolls back injected failure")
ck(Decimal(val(f"SELECT offline_qty FROM k06_erp.stock_bucket WHERE id={bucket}"))==1 and val(f"SELECT COUNT(*) FROM k06_erp.lease_close_receipt WHERE lease_id={lease}")=="0","failed close retains stock allocation")
with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
    result=list(pool.map(lambda _:sql(close_command(claims,signed(claims,key)),False),range(2)))
ck(all(x.returncode==0 for x in result),"same signed dynamic close is idempotent under race")
ck(Decimal(val(f"SELECT offline_qty FROM k06_erp.stock_bucket WHERE id={bucket}"))==0 and val(f"SELECT COUNT(*) FROM k06_erp.lease_close_receipt WHERE lease_id={lease}")=="1" and val(f"SELECT COUNT(*) FROM k06_ops.outbox_event WHERE id={U(940066)}")=="1","signed release, receipt and outbox commit once")

# Synthetic captured order and scoped tariff. No real rate or provider activity.
# Both projection rows are locked, and all writers must take the same scope lock.
own,cat,parent,co,order,line,intent,alloc,journal,out=map(U,[901,904,903,940100,940101,940102,940103,940104,940105,940106])
sql(f"""INSERT INTO k06_commerce.checkout VALUES({co},{U(504)},{U(501)},'paid','v028-co','2026-12-14');
INSERT INTO k06_commerce.order_header VALUES({a},{order},{co},{U(501)},{U(503)},'paid','TRY',1);
INSERT INTO k06_commerce.order_line VALUES({a},{line},{order},{U(508)},{U(940107)},100,1,1);
INSERT INTO k06_commerce.payment_intent VALUES({intent},{co},'v028-capture',100,'TRY','captured',1,'provider-A','conn-A');
INSERT INTO k06_commerce.payment_allocation VALUES({a},{alloc},{order},{intent},100,'TRY',{co});
UPDATE k06_catalog.category_target_projection SET state='active' WHERE target_app_id={own} AND central_category_id={cat};
DELIMITER //
CREATE PROCEDURE k06_v028_probe.post_tariff(IN dv BIGINT,IN sv BIGINT,IN tv BIGINT,IN policy BINARY(32),IN request_hash BINARY(32),IN fail BOOLEAN)
proc: BEGIN
DECLARE pay_state VARCHAR(191); DECLARE pay_currency CHAR(3); DECLARE cap DECIMAL(24,4); DECLARE basis DECIMAL(24,4); DECLARE current_rate DECIMAL(24,8); DECLARE commission_value DECIMAL(24,4); DECLARE tax DECIMAL(24,4);
DECLARE parent_state VARCHAR(191); DECLARE cat_state VARCHAR(191); DECLARE cat_parent BINARY(16); DECLARE dist BIGINT; DECLARE schema_v BIGINT; DECLARE policy_digest BINARY(32); DECLARE n INT; DECLARE prior BINARY(32); DECLARE locked_line BINARY(16); DECLARE order_currency CHAR(3);
DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
START TRANSACTION;
SELECT state,currency,amount INTO pay_state,pay_currency,cap FROM k06_commerce.payment_intent WHERE id={intent} FOR UPDATE;
SELECT id,price_snapshot*qty INTO locked_line,basis FROM k06_commerce.order_line WHERE tenant_id={a} AND id={line} AND order_id={order} AND offer_id={U(508)} FOR UPDATE;
IF locked_line IS NULL OR request_hash IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='line scope'; END IF;
SELECT request_digest INTO prior FROM k06_commerce.order_line_tariff_posting WHERE tenant_id={a} AND order_line_id={line};
IF prior IS NOT NULL THEN
 IF prior<>request_hash THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='snapshot conflict'; END IF;
 COMMIT; LEAVE proc;
END IF;
SELECT currency INTO order_currency FROM k06_commerce.order_header WHERE tenant_id={a} AND id={order} AND checkout_id={co} FOR UPDATE;
IF pay_state IS NULL OR pay_state<>'captured' OR pay_currency<>'TRY' OR order_currency IS NULL OR order_currency<>'TRY' OR basis<>100 OR cap<basis OR NOT EXISTS(SELECT 1 FROM k06_commerce.payment_allocation WHERE tenant_id={a} AND id={alloc} AND order_id={order} AND intent_id={intent} AND currency='TRY' AND amount>=basis) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='captured order scope'; END IF;
SELECT state INTO parent_state FROM k06_catalog.category_target_projection WHERE target_app_id={own} AND central_category_id={parent} AND parent_central_id IS NULL FOR UPDATE;
SELECT state,parent_central_id,distribution_version,schema_version INTO cat_state,cat_parent,dist,schema_v FROM k06_catalog.category_target_projection WHERE target_app_id={own} AND central_category_id={cat} AND local_category_id={U(203)} FOR UPDATE;
IF parent_state IS NULL OR parent_state<>'active' OR cat_state IS NULL OR cat_state<>'active' OR NOT(cat_parent<=>{parent}) OR dv<>dist OR sv<>schema_v THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='current projection'; END IF;
SELECT COUNT(*) INTO n FROM k06_commerce.category_tariff_version WHERE target_app_id={own} AND central_category_id={cat} AND effective_from<='2026-12-14' AND (effective_to IS NULL OR effective_to>'2026-12-14');
SELECT rate,evidence_digest INTO current_rate,policy_digest FROM k06_commerce.category_tariff_version WHERE target_app_id={own} AND central_category_id={cat} AND tariff_version=tv AND effective_from<='2026-12-14' AND (effective_to IS NULL OR effective_to>'2026-12-14') AND tax_rule_version=1 AND rounding_version=1 FOR UPDATE;
IF n<>1 OR current_rate IS NULL OR NOT(policy_digest<=>policy) OR current_rate<>0.03 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='current policy'; END IF;
SET commission_value=ROUND(basis*current_rate,2); SET tax=ROUND(commission_value*0.20,2);
INSERT INTO k06_commerce.order_line_tariff_snapshot VALUES({a},{line},{order},{own},{cat},{cat},tv,basis,current_rate,commission_value,tax,'TRY',1,1,'2026-12-14');
INSERT INTO k06_commerce.order_line_tariff_evidence VALUES({a},{line},{order},{intent},'TRY',request_hash,{H('ab')},policy,'fixture-v028-event',1);
INSERT INTO k06_commerce.commerce_journal VALUES({a},{journal},{order},'TRY',NULL,NOW(6));
INSERT INTO k06_commerce.commerce_journal_line VALUES({a},{U(940108)},{journal},'seller_receivable',commission_value+tax,0,'TRY'),({a},{U(940109)},{journal},'commission_revenue',0,commission_value,'TRY'),({a},{U(940110)},{journal},'commission_tax',0,tax,'TRY');
INSERT INTO k06_ops.outbox_event VALUES({out},'tenant-A',{line},1,'tariff_posted',{journal},NOW(6));
INSERT INTO k06_commerce.order_line_tariff_posting VALUES({a},{line},{order},{journal},{out},request_hash);
IF fail THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='before commit'; END IF;
COMMIT;
END//
DELIMITER ;""")
qkey=FixtureKey()
qclaims=dict(tenant=1,order=940101,line=940102,offer=508,intent=940103,target=901,category=904,distribution=2,schema=1,tariff=1,policy="b4"*32,basis="100.00",currency="TRY")
def post(q,signature,fail=False):
    digest=verify(q,signature,qkey)
    if set(q)!=set(qclaims) or any(q[k]!=qclaims[k] for k in ("tenant","order","line","offer","intent","target","category","basis","currency")): raise ValueError("quote scope")
    return f"CALL k06_v028_probe.post_tariff({int(q['distribution'])},{int(q['schema'])},{int(q['tariff'])},{hx(q['policy'])},{hx(digest)},{int(fail)})"
try:
    post(qclaims,signed(qclaims,foreign))
    raise AssertionError("foreign tariff signer accepted")
except ValueError: ck(True,"P-256 foreign quote key denied")
try:
    post(dict(qclaims,tariff=2),signed(qclaims,qkey))
    raise AssertionError("mutated quote accepted")
except ValueError: ck(True,"P-256 mutated quote signature denied")
stale=dict(qclaims,distribution=1)
deny(post(stale,signed(stale,qkey)),"signed old distribution cannot post current order")
stale=dict(qclaims,tariff=2)
deny(post(stale,signed(stale,qkey)),"signed future tariff cannot post current order")
sql(f"UPDATE k06_catalog.category_target_projection SET state='withdrawn' WHERE target_app_id={own} AND central_category_id={cat}")
deny(post(qclaims,signed(qclaims,qkey)),"withdrawn current category cannot post new snapshot")
sql(f"UPDATE k06_catalog.category_target_projection SET state='active' WHERE target_app_id={own} AND central_category_id={cat}")
sql(f"UPDATE k06_commerce.payment_intent SET state='pending' WHERE id={intent}")
deny(post(qclaims,signed(qclaims,qkey)),"unknown payment cannot post tariff")
sql(f"UPDATE k06_commerce.payment_intent SET state='captured' WHERE id={intent}")
deny(post(qclaims,signed(qclaims,qkey),True),"posting fault rolls back entire transaction")
ck(val(f"SELECT COUNT(*) FROM k06_commerce.order_line_tariff_snapshot WHERE order_line_id={line}")=="0" and val(f"SELECT COUNT(*) FROM k06_commerce.commerce_journal WHERE id={journal}")=="0" and val(f"SELECT COUNT(*) FROM k06_ops.outbox_event WHERE id={out}")=="0","no snapshot, journal or outbox after failure")
probe_journal,probe_out=map(U,[940120,940121])
sql(f"""INSERT INTO k06_commerce.order_line_tariff_snapshot VALUES({a},{line},{order},{own},{cat},{cat},1,100,0.03,3,0.6,'TRY',1,1,'2026-12-14');
INSERT INTO k06_commerce.commerce_journal VALUES({a},{probe_journal},{order},'TRY',NULL,NOW(6));
INSERT INTO k06_ops.outbox_event VALUES({probe_out},'tenant-A',{line},1,'tariff_evidence_guard',{probe_journal},NOW(6));""")
deny(f"INSERT INTO k06_commerce.order_line_tariff_posting VALUES({a},{line},{order},{probe_journal},{probe_out},{H('bb')})","tariff posting without evidence denied",(1452,))
sql(f"INSERT INTO k06_commerce.order_line_tariff_evidence VALUES({a},{line},{order},{intent},'TRY',{H('aa')},{H('ab')},{H('b4')},'fixture-v028-guard',1)")
deny(f"INSERT INTO k06_commerce.order_line_tariff_posting VALUES({a},{line},{order},{probe_journal},{probe_out},{H('bb')})","tariff posting digest must match evidence quote digest",(1452,))
sql(f"""DELETE FROM k06_commerce.order_line_tariff_evidence WHERE tenant_id={a} AND order_line_id={line};
DELETE FROM k06_commerce.order_line_tariff_snapshot WHERE tenant_id={a} AND order_line_id={line};
DELETE FROM k06_commerce.commerce_journal WHERE tenant_id={a} AND id={probe_journal};
DELETE FROM k06_ops.outbox_event WHERE id={probe_out};""")
with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
    result=list(pool.map(lambda _:sql(post(qclaims,signed(qclaims,qkey)),False),range(2)))
ck(all(x.returncode==0 for x in result),"signed quote posts once under concurrent exact replay")
ck(val(f"SELECT COUNT(*) FROM k06_commerce.order_line_tariff_posting WHERE order_line_id={line}")=="1" and val(f"SELECT COUNT(*) FROM k06_ops.outbox_event WHERE id={out}")=="1","one durable snapshot posting and outbox")
ck(Decimal(val(f"SELECT SUM(debit-credit) FROM k06_commerce.commerce_journal_line WHERE tenant_id={a} AND journal_id={journal}"))==0,"exact balanced commission and tax journal")
sql(f"UPDATE k06_catalog.category_target_projection SET state='withdrawn' WHERE target_app_id={own} AND central_category_id={cat}")
sql(post(qclaims,signed(qclaims,qkey)))
ck(Decimal(val(f"SELECT commission_amount FROM k06_commerce.order_line_tariff_snapshot WHERE order_line_id={line}"))==3,"historical exact replay retains original rate after withdrawal")
deny(post(stale,signed(stale,qkey)),"changed quote cannot replace historical posting")
# A new commission is sourced from this exact immutable own-order snapshot,
# including tenant, order, line, target, source category, version and currency.
commission_id=U(940131)
sql(f"INSERT INTO k06_commerce.commission VALUES({a},{commission_id},{order},NULL,{line},{own},{cat},1,100,3,'TRY','accrued')")
ck(val(f"SELECT COUNT(*) FROM k06_commerce.commission WHERE tenant_id={a} AND id={commission_id} AND order_line_id={line} AND amount=3")=="1","new commission accrual is bound to exact tariff snapshot")
deny(f"INSERT INTO k06_commerce.commission VALUES({a},{U(940136)},{order},NULL,{line},{own},{cat},1,100,3,'TRY','accrued')","duplicate commission accrual for one order line denied",(1062,))
deny(f"INSERT INTO k06_commerce.commission VALUES({a},{U(940137)},{order},NULL,{line},{own},{cat},1,100,4,'TRY','accrued')","commission amount must equal snapshot amount",(1644,))
deny(f"INSERT INTO k06_commerce.commission VALUES({a},{U(940138)},{order},NULL,{line},{own},{cat},1,99,3,'TRY','accrued')","commission basis must equal snapshot basis",(1644,))
deny(f"UPDATE k06_commerce.commission SET amount=4 WHERE tenant_id={a} AND id={commission_id}","commission amount cannot be changed after accrual",(1644,))
sql(f"UPDATE k06_commerce.commission SET state='settlement_pending' WHERE tenant_id={a} AND id={commission_id}")
ck(val(f"SELECT state FROM k06_commerce.commission WHERE tenant_id={a} AND id={commission_id}")== "settlement_pending","commission lifecycle state may advance without changing provenance")
# A global legacy commission_rule may remain for historical reference but cannot
# originate a new commission accrual.
legacy_rule=U(940130)
sql(f"INSERT INTO k06_commerce.commission_rule VALUES({legacy_rule},1,0.03,'2026-01-01','legacy')")
deny(f"INSERT INTO k06_commerce.commission VALUES({a},{U(940132)},{order},{legacy_rule},NULL,NULL,NULL,NULL,100,3,'TRY','accrued')","legacy unscoped commission_rule cannot create new accrual",(1644,))
deny(f"INSERT INTO k06_commerce.commission VALUES({a},{U(940133)},{order},NULL,{line},{own},{U(940134)},1,100,3,'TRY','accrued')","commission cannot bind another category snapshot",(1644,))
deny(f"INSERT INTO k06_commerce.commission VALUES({a},{U(940135)},{order},NULL,{line},{own},{cat},1,100,3,'USD','accrued')","commission currency must match immutable snapshot",(1644,))
print("K06 v0.2.8 physical and signed transaction fixture; production key, device, tax/provider and real Hub remain downstream.")
