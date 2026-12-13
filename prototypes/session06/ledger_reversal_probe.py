"""Real InnoDB reversal/stock/outbox fixture after semantic_probe. No production service."""
import os,subprocess,concurrent.futures
from decimal import Decimal
svc=os.environ["PROBE_CONTAINER"]
def sql(q,user="root",password="06-ci-only",ok=True):
    p=subprocess.run(["docker","exec","-i",svc,"mariadb","-u"+user,"-p"+password,"--batch","--skip-column-names"],input=q,text=True,capture_output=True,timeout=90)
    if ok and p.returncode: raise RuntimeError(p.stderr[-3000:])
    return p
def ck(cond,label):
    if not cond: raise AssertionError(label)
    print("PASS",label,flush=True)
def U(i):return "UNHEX(LPAD(HEX(%d),32,'0'))"%i
def val(q):return sql(q).stdout.strip()
a,branch,staff,bucket,tx,journal,rev,rj=map(U,[1,11,201,207,219,220,401,402])
# Exact full reversal only: partial refunds have their own quantity/amount caps, not modeled here.
sql(f"""DELIMITER //
CREATE PROCEDURE k06_ledger_probe.reverse_fixture(IN inject_failure BOOLEAN)
BEGIN
DECLARE original_state VARCHAR(191); DECLARE already INT;
DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
START TRANSACTION;
SELECT status INTO original_state FROM k06_erp.business_tx WHERE tenant_id={a} AND id={tx} FOR UPDATE;
IF original_state <> 'posted' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='original not posted'; END IF;
SELECT COUNT(*) INTO already FROM k06_erp.business_tx WHERE tenant_id={a} AND reversed_tx_id={tx} AND kind='full_reversal' AND status='posted';
IF already<>0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='already reversed'; END IF;
INSERT INTO k06_erp.business_tx VALUES({a},{rev},{branch},{staff},'physical','full_reversal','posted',1,{tx},'reverse-fixture');
INSERT INTO k06_erp.journal VALUES({a},{rj},{rev},'TRY',NOW(6),{journal},1);
INSERT INTO k06_erp.journal_line(tenant_id,id,journal_id,account_id,debit,credit,unit_code)
SELECT tenant_id,UNHEX(REPLACE(UUID(),'-','')),{rj},account_id,credit,debit,unit_code FROM k06_erp.journal_line WHERE tenant_id={a} AND journal_id={journal};
INSERT INTO k06_ops.outbox_event VALUES({U(403)},'tenant-A',{rev},1,'full_reversal',{rev},NOW(6));
IF inject_failure THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='simulated crash before commit'; END IF;
COMMIT;
END//
DELIMITER ;
CREATE USER 'probe_ledger'@'localhost' IDENTIFIED BY 'fixture-only';
GRANT SELECT ON k06_erp.journal_line TO 'probe_ledger'@'localhost';
GRANT EXECUTE ON PROCEDURE k06_ledger_probe.reverse_fixture TO 'probe_ledger'@'localhost';""")
def command(q):return sql(q,"probe_ledger","fixture-only",False)
ck(command("CALL k06_ledger_probe.reverse_fixture(TRUE)").returncode!=0,"reversal injected failure rejected")
ck(val(f"SELECT COUNT(*) FROM k06_erp.business_tx WHERE id={rev}; SELECT COUNT(*) FROM k06_ops.outbox_event WHERE id={U(403)}")=="0\n0","reversal and outbox rolled back atomically")
with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
    results=list(pool.map(lambda _:command("CALL k06_ledger_probe.reverse_fixture(FALSE)"),range(2)))
ck(sum(p.returncode==0 for p in results)==1,"concurrent full reversal has one winner")
ck(val(f"SELECT COUNT(*) FROM k06_erp.journal_line WHERE journal_id={rj}")=="2","exact reversal lines appended")
ck(Decimal(val(f"SELECT SUM(debit-credit) FROM k06_erp.journal_line WHERE journal_id IN ({journal},{rj}) AND account_id={U(221)}"))==0,"original and reversal net to zero per cash account")
ck(val(f"SELECT COUNT(*) FROM k06_erp.journal_line WHERE journal_id={journal}")=="2","original ledger lines unchanged")
ck(val(f"SELECT COUNT(*) FROM k06_ops.outbox_event WHERE id={U(403)}")=="1","one durable reversal outbox event")
ck(command(f"UPDATE k06_erp.journal_line SET debit=0 WHERE journal_id={journal}").returncode!=0,"limited ledger role cannot edit posted lines")
ck(command(f"DELETE FROM k06_erp.journal_line WHERE journal_id={journal}").returncode!=0,"limited ledger role cannot delete posted lines")
# Real transaction across stock and outbox: failure does not release stock, commit emits once.
sql(f"""START TRANSACTION;
UPDATE k06_erp.stock_bucket SET offline_qty=0,version=version+1 WHERE tenant_id={a} AND id={bucket};
INSERT INTO k06_ops.outbox_event VALUES({U(404)},'tenant-A',{bucket},2,'fixture_release',{bucket},NOW(6));
ROLLBACK;""")
ck(Decimal(val(f"SELECT offline_qty FROM k06_erp.stock_bucket WHERE id={bucket}"))==1 and val(f"SELECT COUNT(*) FROM k06_ops.outbox_event WHERE id={U(404)}")=="0","stock and outbox rollback together")
print("Full reversal fixture only; partial refund, stock return inspection and production role design remain open.")
