"""Real MariaDB scoped payment/partial return and atomic offline closure design fixtures."""
import os,subprocess,concurrent.futures
from decimal import Decimal
svc=os.environ["PROBE_CONTAINER"]
def sql(q,ok=True):
    p=subprocess.run(["docker","exec","-i",svc,"mariadb","-uroot","-p06-ci-only","--batch","--skip-column-names"],input=q,text=True,capture_output=True,timeout=90)
    if ok and p.returncode:raise RuntimeError(p.stderr[-3000:])
    return p
def val(q):return sql(q).stdout.strip()
def ck(v,l):
    if not v:raise AssertionError(l)
    print("PASS",l,flush=True)
def reject(q,l,codes):
    p=sql(q,False);ck(p.returncode!=0 and any("ERROR "+str(c) in p.stderr for c in codes),l)
def U(i):return "UNHEX(LPAD(HEX(%d),32,'0'))"%i
def H(s):return "UNHEX(REPEAT('%s',32))"%s
a,customer,customer2,address,cart,checkout,other,seller,offer,order,order2,line,line2,case,intent,intent2,intent3,alloc=map(U,[1,*range(501,518)])
sql(f"""INSERT INTO k06_identity.customer VALUES({customer},'probe-customer','fixture','active'),({customer2},'probe-other','fixture','active');
INSERT INTO k06_commerce.customer_address VALUES({address},{customer},'fixture','active');
INSERT INTO k06_commerce.cart VALUES({cart},{customer},'active',1);
INSERT INTO k06_commerce.checkout VALUES({checkout},{cart},{customer},'paid','co-1','2026-12-14'),({other},{cart},{customer},'paid','co-2','2026-12-14');
INSERT INTO k06_commerce.seller_public VALUES({a},{seller},{U(518)},'Fixture',1,'active');
INSERT INTO k06_commerce.offer VALUES({a},{offer},{seller},{U(205)},{U(206)},100,'TRY',1,'published');
INSERT INTO k06_commerce.order_header VALUES({a},{order},{checkout},{customer},{address},'paid','TRY',1),({a},{order2},{other},{customer},{address},'paid','TRY',1);
INSERT INTO k06_commerce.order_line VALUES({a},{line},{order},{offer},{U(519)},100,2,1),({a},{line2},{order2},{offer},{U(520)},100,2,1);
INSERT INTO k06_commerce.return_case VALUES({a},{case},{order},'approved','fixture',1);
INSERT INTO k06_commerce.payment_intent VALUES({intent},{checkout},'same-ref',200,'TRY','captured',1,'provider-A','conn-A'),({intent2},{checkout},'same-ref',200,'TRY','captured',1,'provider-A','conn-B'),({intent3},{other},'other-ref',200,'TRY','captured',1,'provider-A','conn-A');
INSERT INTO k06_commerce.payment_allocation VALUES({a},{alloc},{order},{intent},200,'TRY',{checkout});
INSERT INTO k06_commerce.payment_event VALUES({U(521)},{intent},'event-1',{H('aa')},'applied',NOW(6),'provider-A','conn-A');
""")
ck(val(f"SELECT COUNT(*) FROM k06_commerce.payment_intent WHERE provider_ref='same-ref'")=="2","provider reference independently scoped by connection")
reject(f"INSERT INTO k06_commerce.checkout VALUES({U(522)},{cart},{customer2},'pending','bad','2026-12-14')","checkout cannot use another customer cart",(1452,))
reject(f"INSERT INTO k06_commerce.payment_event VALUES({U(523)},{intent2},'bad',{H('aa')},'applied',NOW(6),'provider-A','conn-A')","payment event wrong connection denied",(1452,))
reject(f"INSERT INTO k06_commerce.payment_event VALUES({U(524)},{intent3},'event-1',{H('bb')},'applied',NOW(6),'provider-A','conn-A')","same provider connection event cannot target second intent",(1062,))
reject(f"INSERT INTO k06_commerce.payment_allocation VALUES({a},{U(525)},{order},{intent3},100,'TRY',{checkout})","payment cannot allocate to unrelated checkout",(1452,))
reject(f"INSERT INTO k06_commerce.return_line VALUES({a},{U(526)},{case},{line2},1,'accepted','pending',{order})","return cannot reference unrelated order line",(1452,))
reject(f"INSERT INTO k06_commerce.refund VALUES({a},{U(527)},{case},{intent2},NULL,50,'pending','provider-A','conn-B',{order},'TRY','bad')","refund requires actual order payment allocation",(1452,))
# A captured intent is shared across seller orders; its cap is global, never per tenant.
# Use the previously unallocated second intent and a second tenant in the same checkout.
sql(f"""INSERT INTO k06_commerce.order_header VALUES({U(2)},{U(530)},{checkout},{customer},{address},'paid','TRY',1);
INSERT INTO k06_commerce.offer VALUES({a},{U(531)},{seller},{U(205)},{U(532)},200,'TRY',1,'draft');
DELIMITER //
CREATE PROCEDURE k06_ledger_probe.allocate_fixture(IN seller_tenant BINARY(16),IN seller_order BINARY(16),IN allocation_id BINARY(16),IN amt DECIMAL(24,4))
BEGIN
DECLARE cap DECIMAL(24,4); DECLARE used_amt DECIMAL(24,4); DECLARE st VARCHAR(191);
DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
START TRANSACTION;
SELECT amount,state INTO cap,st FROM k06_commerce.payment_intent WHERE id={intent2} FOR UPDATE;
SELECT COALESCE(SUM(amount),0) INTO used_amt FROM k06_commerce.payment_allocation WHERE intent_id={intent2};
IF cap IS NULL OR st<>'captured' OR amt IS NULL OR amt<=0 OR used_amt+amt>cap THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='capture allocation cap'; END IF;
INSERT INTO k06_commerce.payment_allocation VALUES(seller_tenant,allocation_id,seller_order,{intent2},amt,'TRY',{checkout});
COMMIT;
END//
DELIMITER ;""")
def public_query(query):
    return subprocess.run(["docker","exec",svc,"mariadb","-uprobe_web","-pfixture-only","--batch","--skip-column-names","-e",query],capture_output=True,text=True,timeout=30)
visible=public_query(f"SELECT COUNT(*) FROM k06_commerce.probe_public_offer WHERE id IN ({offer},{U(531)})")
ck(visible.returncode==0 and visible.stdout.strip()=="1","public projection hides draft offer")
visible=public_query(f"SELECT COUNT(*) FROM k06_commerce.probe_public_offer WHERE id={offer}")
ck(visible.returncode==0 and visible.stdout.strip()=="1","published verified offer visible in public projection")
with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
    commands=[f"CALL k06_ledger_probe.allocate_fixture({a},{order},{U(533)},120)",f"CALL k06_ledger_probe.allocate_fixture({U(2)},{U(530)},{U(534)},120)"]
    results=list(pool.map(lambda q:sql(q,False),commands))
ck(sum(x.returncode==0 for x in results)==1 and sum("ERROR 1644" in x.stderr for x in results)==1,"concurrent seller allocations share one captured cap")
ck(Decimal(val(f"SELECT SUM(amount) FROM k06_commerce.payment_allocation WHERE intent_id={intent2}"))==120,"captured amount not overallocated across sellers")
# Fixture partial return admission. Locks the payment intent then order line; pending/confirmed reservations count.
sql(f"""DELIMITER //
CREATE PROCEDURE k06_ledger_probe.partial_fixture(IN seq INT,IN q DECIMAL(24,8),IN amt DECIMAL(24,4))
BEGIN
DECLARE cap DECIMAL(24,4); DECLARE used_amt DECIMAL(24,4);
DECLARE sold DECIMAL(24,8); DECLARE used_qty DECIMAL(24,8); DECLARE dummy BINARY(16);
DECLARE ret BINARY(16); DECLARE rid BINARY(16);
DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
START TRANSACTION;
SELECT id INTO dummy FROM k06_commerce.payment_intent WHERE id={intent} FOR UPDATE;
SELECT amount INTO cap FROM k06_commerce.payment_allocation WHERE tenant_id={a} AND id={alloc} FOR UPDATE;
SELECT qty INTO sold FROM k06_commerce.order_line WHERE tenant_id={a} AND id={line} FOR UPDATE;
SELECT COALESCE(SUM(r.qty),0) INTO used_qty FROM k06_commerce.return_line r JOIN k06_commerce.return_case c ON c.tenant_id=r.tenant_id AND c.id=r.case_id WHERE r.tenant_id={a} AND r.order_line_id={line} AND c.state IN ('approved','pending','completed');
SELECT COALESCE(SUM(amount),0) INTO used_amt FROM k06_commerce.refund WHERE tenant_id={a} AND order_id={order} AND intent_id={intent} AND state IN ('pending','confirmed','uncertain');
IF q<=0 OR amt<=0 OR used_qty+q>sold OR used_amt+amt>cap OR amt>100*q THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='partial cap'; END IF;
SET ret=UNHEX(LPAD(HEX(600+seq),32,'0')); SET rid=UNHEX(LPAD(HEX(700+seq),32,'0'));
INSERT INTO k06_commerce.return_case VALUES({a},ret,{order},'pending','fixture',1);
INSERT INTO k06_commerce.return_line VALUES({a},rid,ret,{line},q,'pending','pending',{order});
INSERT INTO k06_commerce.refund VALUES({a},rid,ret,{intent},NULL,amt,'pending','provider-A','conn-A',{order},'TRY',CONCAT('partial-',seq));
COMMIT;
END//
DELIMITER ;""")
sql("CALL k06_ledger_probe.partial_fixture(1,1,100)")
ck(val(f"SELECT COUNT(*) FROM k06_commerce.refund WHERE order_id={order}")=="1","partial refund reserves pending amount")
reject("CALL k06_ledger_probe.partial_fixture(2,1,101)","partial refund cannot exceed line value",(1644,))
with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:results=list(pool.map(lambda i:sql(f"CALL k06_ledger_probe.partial_fixture({i},1,100)",False),[3,4]))
ck(sum(r.returncode==0 for r in results)==1,"concurrent partial return cannot exceed sold quantity")
ck(Decimal(val(f"SELECT SUM(amount) FROM k06_commerce.refund WHERE order_id={order}"))==200,"pending refunds bounded by allocated captured amount")
reject("CALL k06_ledger_probe.partial_fixture(5,0.1,10)","additional refund after cap denied",(1644,))
# Existing expired allocation fixture. Close only on verified receipt scope and durable cursor.
# Signature verification already exercised on Windows; fixed digest here stands for the verified command.
device,bucket,grant,lease=map(U,[202,207,215,216])
sql(f"""INSERT INTO k06_ops.sync_device_cursor VALUES({a},{device},2,1,{H('cc')});
DELIMITER //
CREATE PROCEDURE k06_ledger_probe.close_fixture(IN seq BIGINT,IN epoch_arg BIGINT,IN digest_arg BINARY(32),IN inject_failure BOOLEAN)
main: BEGIN
DECLARE cur BIGINT; DECLARE ep BIGINT; DECLARE lease_ep BIGINT; DECLARE receipt_seq BIGINT; DECLARE prior BINARY(32); DECLARE state_arg VARCHAR(191); DECLARE remaining DECIMAL(24,8); DECLARE dummy BINARY(16);
DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
START TRANSACTION;
SELECT id INTO dummy FROM k06_erp.stock_bucket WHERE tenant_id={a} AND id={bucket} FOR UPDATE;
SELECT qty_granted-qty_consumed INTO remaining FROM k06_erp.stock_allocation WHERE tenant_id={a} AND id={grant} AND grantee_id={device} AND kind='offline' FOR UPDATE;
SELECT state,epoch INTO state_arg,lease_ep FROM k06_erp.offline_lease WHERE tenant_id={a} AND id={lease} AND allocation_id={grant} AND device_id={device} FOR UPDATE;
IF seq IS NULL OR epoch_arg IS NULL OR digest_arg IS NULL OR state_arg IS NULL OR lease_ep<>epoch_arg THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='invalid lease scope'; END IF;
IF state_arg='closed' THEN
SELECT payload_hash,last_seq INTO prior,receipt_seq FROM k06_erp.lease_close_receipt WHERE tenant_id={a} AND lease_id={lease};
IF prior IS NULL OR receipt_seq IS NULL OR prior<>digest_arg OR seq<>receipt_seq THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='close conflict'; END IF;
COMMIT; LEAVE main;
END IF;
SELECT last_contiguous_seq,epoch INTO cur,ep FROM k06_ops.sync_device_cursor WHERE tenant_id={a} AND device_id={device} FOR UPDATE;
IF cur IS NULL OR ep IS NULL OR cur<>seq OR ep<>epoch_arg OR digest_arg<>{H('cc')} OR state_arg NOT IN ('active','expired') THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='unreconciled close'; END IF;
UPDATE k06_erp.stock_bucket SET offline_qty=offline_qty-remaining,version=version+1 WHERE tenant_id={a} AND id={bucket} AND offline_qty>=remaining;
IF ROW_COUNT()<>1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='grant mismatch'; END IF;
UPDATE k06_erp.stock_allocation SET state='closed',version=version+1 WHERE tenant_id={a} AND id={grant};
UPDATE k06_erp.offline_lease SET state='closed',last_seq=seq WHERE tenant_id={a} AND id={lease};
INSERT INTO k06_erp.lease_close_receipt VALUES({a},{U(800)},{lease},seq,digest_arg,'applied',NOW(6));
INSERT INTO k06_ops.outbox_event VALUES({U(801)},'tenant-A',{grant},2,'lease_closed',{grant},NOW(6));
IF inject_failure THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='before commit'; END IF;
COMMIT;
END//
DELIMITER ;""")
reject(f"CALL k06_ledger_probe.close_fixture(3,1,{H('cc')},FALSE)","unacknowledged offline sequence denied",(1644,))
reject(f"CALL k06_ledger_probe.close_fixture(2,2,{H('cc')},FALSE)","wrong offline epoch denied",(1644,))
sql(f"UPDATE k06_ops.sync_device_cursor SET epoch=2 WHERE tenant_id={a} AND device_id={device}")
reject(f"CALL k06_ledger_probe.close_fixture(2,2,{H('cc')},FALSE)","new cursor epoch cannot close old lease",(1644,))
sql(f"UPDATE k06_ops.sync_device_cursor SET epoch=1 WHERE tenant_id={a} AND device_id={device}")
reject("CALL k06_ledger_probe.close_fixture(2,1,NULL,FALSE)","null close proof denied",(1644,))
reject(f"CALL k06_ledger_probe.close_fixture(2,1,{H('cc')},TRUE)","offline close injected failure rejected",(1644,))
ck(Decimal(val(f"SELECT offline_qty FROM k06_erp.stock_bucket WHERE id={bucket}"))==1 and val(f"SELECT COUNT(*) FROM k06_erp.lease_close_receipt WHERE lease_id={lease}")=="0","offline close failure retains grant and no receipt")
with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:results=list(pool.map(lambda _:sql(f"CALL k06_ledger_probe.close_fixture(2,1,{H('cc')},FALSE)",False),range(2)))
ck(all(r.returncode==0 for r in results),"concurrent same close idempotent")
ck(Decimal(val(f"SELECT offline_qty FROM k06_erp.stock_bucket WHERE id={bucket}"))==0 and val(f"SELECT state FROM k06_erp.offline_lease WHERE id={lease}")=="closed","offline release and lease closed together")
ck(val(f"SELECT COUNT(*) FROM k06_ops.outbox_event WHERE id={U(801)}")=="1" and val(f"SELECT COUNT(*) FROM k06_erp.lease_close_receipt WHERE lease_id={lease}")=="1","one atomic close receipt and outbox")
reject(f"CALL k06_ledger_probe.close_fixture(2,1,{H('dd')},FALSE)","conflicting close digest denied",(1644,))
reject(f"CALL k06_ledger_probe.close_fixture(3,1,{H('cc')},FALSE)","conflicting close sequence denied",(1644,))
sql(f"UPDATE k06_ops.sync_device_cursor SET last_contiguous_seq=3,epoch=2,last_hash={H('dd')} WHERE tenant_id={a} AND device_id={device}")
sql(f"CALL k06_ledger_probe.close_fixture(2,1,{H('cc')},FALSE)")
ck(val(f"SELECT COUNT(*) FROM k06_erp.lease_close_receipt WHERE lease_id={lease}")=="1" and val(f"SELECT COUNT(*) FROM k06_ops.outbox_event WHERE id={U(801)}")=="1","closed receipt replay remains idempotent after cursor advances")
print("Isolated transaction fixtures, not real provider or signed device service.")
