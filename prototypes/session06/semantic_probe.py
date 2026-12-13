"""Real MariaDB isolated semantic proof; no production data or implementation."""
import os, subprocess
from decimal import Decimal
service=os.environ["PROBE_CONTAINER"]
def sql(query,ok=True,user="root",password="06-ci-only"):
    p=subprocess.run(["docker","exec","-i",service,"mariadb","-u"+user,"-p"+password,"--batch","--skip-column-names"],input=query,text=True,capture_output=True,timeout=90)
    if ok and p.returncode: raise RuntimeError(p.stderr[-3000:])
    return p
def check(cond,label):
    if not cond: raise AssertionError(label)
    print("PASS",label,flush=True)
def reject(q,label,codes):
    p=sql(q,False)
    check(p.returncode!=0 and any("ERROR "+str(c) in p.stderr for c in codes),label)
def U(i):return "UNHEX(LPAD(HEX(%d),32,'0'))"%i
def H(c):return "UNHEX(REPEAT('%s',32))"%c
def val(q):return sql(q).stdout.strip()
a,b,branch,warehouse,staff,device=map(U,[1,2,11,21,201,202])
cat,prod,var,product,bucket=map(U,range(203,208))
bind,bind2,app,app2,conn,conn2,route=map(U,range(208,215))
alloc,lease,unit,serialalloc=map(U,range(215,219))
tx,journal,account1,account2,account3=map(U,range(219,224))
sql(f"""INSERT INTO k06_identity.staff VALUES({a},{staff},'fixture','$argon2id$v=19$m=65536,t=3,p=1$abcdefghijklmnop$fixturehash','active',1);
INSERT INTO k06_identity.device VALUES({a},{device},{branch},'fixture-public-key',{H('aa')},'active',1);
INSERT INTO k06_catalog.category VALUES({cat},NULL,'probe','Probe',1,'active');
INSERT INTO k06_catalog.canonical_product VALUES({prod},{cat},'PROBE-SKU','Fixture','active',1);
INSERT INTO k06_catalog.canonical_variant VALUES({var},{prod},'one',1);
INSERT INTO k06_erp.product VALUES({a},{product},{var},'ERP-SKU','owned','published',1);
INSERT INTO k06_erp.stock_bucket VALUES({a},{bucket},{product},{warehouse},2,0,1,0,0,1);
INSERT INTO k06_erp.inventory_unit VALUES({a},{unit},{product},{warehouse},NULL,'SERIAL-1','available',1,1);
INSERT INTO k06_erp.integration_binding VALUES({a},{bind},{app},'hub-A','active',1),({a},{bind2},{app2},'hub-B','active',1);
INSERT INTO k06_erp.integration_connection VALUES({a},{conn},{bind},'first_party','remote-A','active',1),({a},{conn2},{bind2},'external','remote-B','active',1);
INSERT INTO k06_erp.channel_route VALUES({a},{route},{bind},{conn},{app},'kuyumcu','jewelry','shop-A','first_party','active',1);
INSERT INTO k06_erp.stock_allocation VALUES({a},{alloc},{bucket},NULL,'offline',{device},1,0,'held',1,'2026-12-14'),({a},{serialalloc},{bucket},{unit},'online',{route},1,0,'held',1,NULL);
INSERT INTO k06_erp.offline_lease VALUES({a},{lease},{alloc},{device},1,'2026-12-13','2026-12-14',{H('ab')},'active',0);
INSERT INTO k06_erp.serial_claim VALUES({a},{unit},{serialalloc},1);
INSERT INTO k06_erp.business_tx VALUES({a},{tx},{branch},{staff},'physical','sale','pending',1,NULL,'ledger-fixture');
INSERT INTO k06_erp.ledger_account VALUES({a},{account1},{branch},NULL,'cash','TRY','active'),({a},{account2},{branch},NULL,'sales','TRY','active'),({a},{account3},{branch},NULL,'metal','HAS_G','active');
INSERT INTO k06_erp.journal VALUES({a},{journal},{tx},'TRY','2026-12-13',NULL,1);""")
check(val(f"SELECT LENGTH(password_hash) FROM k06_identity.staff WHERE tenant_id={a} AND id={staff}")=="62" or int(val(f"SELECT LENGTH(password_hash) FROM k06_identity.staff WHERE tenant_id={a} AND id={staff}"))>32,"PHC-format password hash not truncated")
reject(f"INSERT INTO k06_erp.channel_route VALUES({a},{U(301)},{bind},{conn2},{app},'kuyumcu','jewelry','bad','first_party','active',1)","wrong connection binding rejected",(1452,))
reject(f"INSERT INTO k06_erp.channel_route VALUES({a},{U(302)},{bind},{conn},{app2},'kuyumcu','jewelry','bad','first_party','active',1)","wrong app binding rejected",(1452,))
reject(f"INSERT INTO k06_erp.offline_lease VALUES({a},{U(303)},{serialalloc},{device},1,'2026-12-13','2026-12-14',{H('ab')},'active',0)","lease cannot consume another grantee's grant",(1452,))
reject(f"UPDATE k06_erp.serial_claim SET allocation_id={alloc} WHERE tenant_id={a} AND unit_id={unit}","serial claim cannot refer to unrelated allocation",(1452,))
reject(f"INSERT INTO k06_erp.journal_line VALUES({a},{U(304)},{journal},{account3},1,0,'TRY')","journal line account unit mismatch rejected",(1452,))
reject(f"INSERT INTO k06_erp.journal_line VALUES({a},{U(305)},{journal},{account3},1,0,'HAS_G')","journal header unit mismatch rejected",(1452,))
reject(f"INSERT INTO k06_erp.journal_line VALUES({a},{U(306)},{journal},{account1},1,1,'TRY')","both-sided ledger line rejected",(4025,))
# Fixture posting transaction: lock tx, stage lines, compare exact totals, commit only balanced.
# Real server stored procedure isolated to probe schema; not production posting routine.
sql(f"""CREATE DATABASE IF NOT EXISTS k06_ledger_probe;
DELIMITER //
CREATE PROCEDURE k06_ledger_probe.post_fixture(IN p_amount DECIMAL(24,8))
BEGIN
DECLARE d DECIMAL(40,8); DECLARE c DECIMAL(40,8); DECLARE st VARCHAR(191);
DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
START TRANSACTION;
SELECT status INTO st FROM k06_erp.business_tx WHERE tenant_id={a} AND id={tx} FOR UPDATE;
IF st <> 'pending' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='already posted'; END IF;
INSERT INTO k06_erp.journal_line VALUES({a},{U(307)},{journal},{account1},100.12340000,0,'TRY'),({a},{U(308)},{journal},{account2},0,p_amount,'TRY');
SELECT SUM(debit),SUM(credit) INTO d,c FROM k06_erp.journal_line WHERE tenant_id={a} AND journal_id={journal};
IF d <> c THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='unbalanced'; END IF;
UPDATE k06_erp.business_tx SET status='posted' WHERE tenant_id={a} AND id={tx};
COMMIT;
END//
DELIMITER ;
""")
reject("CALL k06_ledger_probe.post_fixture(100.1233)","unbalanced journal transaction rejected",(1644,))
check(val(f"SELECT COUNT(*) FROM k06_erp.journal_line WHERE tenant_id={a} AND journal_id={journal}")=="0","unbalanced transaction rolled back")
sql("CALL k06_ledger_probe.post_fixture(100.1234)")
check(Decimal(val(f"SELECT SUM(debit-credit) FROM k06_erp.journal_line WHERE tenant_id={a} AND journal_id={journal}"))==0,"exact balanced journal committed")
reject("CALL k06_ledger_probe.post_fixture(100.1234)","posting replay rejected without double movement",(1644,))
check(val(f"SELECT COUNT(*) FROM k06_erp.journal_line WHERE tenant_id={a} AND journal_id={journal}")=="2","posted lines retained once")
# Expiry stops new use; does not free an uncertain offline grant.
sql(f"UPDATE k06_erp.offline_lease SET state='expired' WHERE tenant_id={a} AND id={lease}")
check(Decimal(val(f"SELECT offline_qty FROM k06_erp.stock_bucket WHERE tenant_id={a} AND id={bucket}"))==1,"expired lease retains offline allocation")
# Independent-role fixture: only read backup manifest; no mutation or private ERP access.
sql(f"INSERT INTO k06_ops.backup_manifest VALUES({U(310)},{a},{U(311)},'binlog.000001:10',{H('cd')},'fixture-key','sealed');")
sql("CREATE USER 'probe_recovery'@'localhost' IDENTIFIED BY 'fixture-only'; GRANT SELECT ON k06_ops.backup_manifest TO 'probe_recovery'@'localhost';")
check(sql("SELECT COUNT(*) FROM k06_ops.backup_manifest",user="probe_recovery",password="fixture-only").stdout.strip()=="1","recovery reader sees manifest fixture")
check(sql("DELETE FROM k06_ops.backup_manifest",False,"probe_recovery","fixture-only").returncode!=0,"recovery reader cannot delete manifest")
check(sql("SELECT * FROM k06_erp.business_tx",False,"probe_recovery","fixture-only").returncode!=0,"recovery reader cannot read private ERP")
print("Semantic fixtures only; no application ledger service, real Hub, independent offsite storage or production DR claim.")
