"""Design-fixture DDL and negative checks; never use for real data."""
import json, os, subprocess
from pathlib import Path
service=os.environ["PROBE_CONTAINER"]
model=json.loads(Path("contracts/physical-model-v0.2.json").read_text())
def sql(query, ok=True):
    p=subprocess.run(["docker","exec","-i",service,"mariadb","-uroot","-p06-ci-only","--batch","--skip-column-names"],input=query,text=True,capture_output=True,timeout=180)
    if ok and p.returncode: raise RuntimeError(p.stderr[-4000:])
    return p
def check(cond,label):
    if not cond: raise AssertionError(label)
    print("PASS",label,flush=True)
sql(Path("prototypes/session06/physical-schema.sql").read_text())
schemas="('k06_identity','k06_catalog','k06_erp','k06_commerce','k06_ops')"
def number(q): return int(sql(q).stdout.strip())
m=model["metrics"]
check(number(f"SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA IN {schemas} AND ENGINE='InnoDB'")==m["tables"],"all physical model tables created in real InnoDB")
check(number(f"SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA IN {schemas}")==m["columns"],"all physical columns present")
check(number(f"SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA IN {schemas}")==m["fks"],"all explicit foreign keys installed")
check(number(f"SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA IN {schemas} AND CONSTRAINT_TYPE='UNIQUE'")==m["unique"],"all explicit unique constraints installed")
# MariaDB includes JSON validation checks implicitly, so count explicit named checks only.
check(number(f"SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA IN {schemas} AND CONSTRAINT_TYPE='CHECK' AND CONSTRAINT_NAME LIKE 'ck\\_%'")==m["checks"],"all explicit named check constraints installed")
check(number(f"SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA IN {schemas} AND SEQ_IN_INDEX=1 AND INDEX_NAME REGEXP '^i[0-9]+$'")==m["indexes"],"all explicit secondary indexes installed")
for trigger_schema,trigger_name in (("k06_erp","bi_import_grant_scope_source_sync"),("k06_erp","bu_import_grant_scope_source_sync"),("k06_erp","bu_import_source_grant_source_sync"),("k06_commerce","bi_commission_snapshot_only"),("k06_commerce","bu_commission_snapshot_immutable"),("k06_commerce","bu_support_message_redaction")):
    check(number("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA="+repr(trigger_schema)+" AND TRIGGER_NAME="+repr(trigger_name))==1,"domain guard trigger "+trigger_name)
# Insert minimal fixture graph with a valid tenant, then a cross-tenant reference.
u=lambda i: "UNHEX(LPAD(HEX(%d),32,'0'))"%i
sql(f"""INSERT INTO k06_identity.tenant VALUES({u(1)},'A','active',1),({u(2)},'B','active',1);
INSERT INTO k06_identity.branch VALUES({u(1)},{u(11)},'A1','jewelry','active');
INSERT INTO k06_identity.warehouse VALUES({u(1)},{u(21)},{u(11)},'W','active');""")
check(sql(f"INSERT INTO k06_identity.warehouse VALUES({u(2)},{u(22)},{u(11)},'W','active');",False).returncode!=0,"physical composite FK rejects other tenant branch")
sql(f"INSERT INTO k06_commerce.sitemap_manifest VALUES({u(40)},1,'published',NOW(6));")
check(sql(f"INSERT INTO k06_commerce.sitemap_segment VALUES({u(41)},{u(40)},'test',50001,100,UNHEX(REPEAT('ab',32)),NOW(6));",False).returncode!=0,"sitemap URL limit check rejects overflow")
# Restrict anonymous web reader to an explicit public projection, not the commerce schema.
# The disposable definer is fixture-only; production uses a dedicated least-privilege definer.
sql("""CREATE SQL SECURITY DEFINER VIEW k06_commerce.probe_public_offer AS
SELECT o.id,o.variant_id,o.price,o.currency,s.display_name
FROM k06_commerce.offer o JOIN k06_commerce.seller_public s
ON s.tenant_id=o.tenant_id AND s.id=o.seller_id
WHERE o.state='published' AND s.state='active' AND s.verified=1;
CREATE USER 'probe_web'@'localhost' IDENTIFIED BY 'fixture-only';
GRANT SELECT ON k06_commerce.probe_public_offer TO 'probe_web'@'localhost';""")
def web(query): return subprocess.run(["docker","exec",service,"mariadb","-uprobe_web","-pfixture-only","-e",query],capture_output=True,text=True)
check(web("SELECT COUNT(*) FROM k06_commerce.probe_public_offer").returncode==0,"commerce reader can access public projection fixture")
for table in ("offer","customer_address","order_header","payment_intent","payment_event","refund"):
    result=web("SELECT COUNT(*) FROM k06_commerce."+table)
    check(result.returncode!=0 and "ERROR 1142" in result.stderr,"public reader cannot read raw commerce "+table)
result=web("UPDATE k06_commerce.probe_public_offer SET price=0")
check(result.returncode!=0 and "ERROR 1142" in result.stderr,"public projection reader cannot write")
check(web("SELECT COUNT(*) FROM k06_erp.business_tx").returncode!=0,"commerce reader cannot access private ERP fixture")
# Real isolated logical dump and restore of populated schema. No production DR or RPO/RTO claim.
dump=subprocess.run(["docker","exec",service,"mariadb-dump","-uroot","-p06-ci-only","--single-transaction","--no-create-info","k06_identity","warehouse"],capture_output=True,text=True,check=True).stdout
sql("DELETE FROM k06_identity.warehouse;")
sql("USE k06_identity;\n"+dump)
check(number("SELECT COUNT(*) FROM k06_identity.warehouse")==1,"real MariaDB logical data restore")
print("Design schema smoke only; not production migration, complete domain invariants, load or real DR acceptance.")
