"""EKOSISTEM-02 isolated SQL fixture; no production service, rates or Hub."""
import os, subprocess
from decimal import Decimal
svc=os.environ["PROBE_CONTAINER"]
def sql(q,ok=True,user="root",password="06-ci-only"):
    p=subprocess.run(["docker","exec","-i",svc,"mariadb","-u"+user,"-p"+password,"--batch","--skip-column-names"],input=q,text=True,capture_output=True,timeout=90)
    if ok and p.returncode: raise RuntimeError(p.stderr[-3000:])
    return p
def val(q): return sql(q).stdout.strip()
def ck(v,l):
    if not v: raise AssertionError(l)
    print("PASS",l,flush=True)
def reject(q,l,codes,user="root",password="06-ci-only"):
    p=sql(q,False,user,password)
    ck(p.returncode!=0 and any("ERROR "+str(c) in p.stderr for c in codes),l)
def U(i):return "UNHEX(LPAD(HEX(%d),32,'0'))"%i
def H(s):return "UNHEX(REPEAT('%s',32))"%s
a,b,own,other,parent,child,localroot,localchild,localother,missing=map(U,[1,2,901,902,903,904,905,203,906,907])
line,order,intent=map(U,[511,509,514])
# The preceding final_scope_probe created line 511/order 509, intent 514, captured allocation.
# Reuse a real same-tenant order line instead of creating a parallel ledger.
# Exact fixture identity is selected by canonical variant and captured order below.
sql(f"""INSERT INTO k06_catalog.category VALUES({localroot},NULL,'ek02-root','Fixture parent',1,'active'),({localother},NULL,'ek02-other','Fixture other',1,'active');
INSERT INTO k06_catalog.category_target_projection VALUES
({own},{parent},NULL,{localroot},1,1,{H('a1')},'active'),
({own},{child},{parent},{localchild},1,1,{H('a2')},'active'),
({other},{child},NULL,{localother},1,1,{H('a3')},'active');
INSERT INTO k06_commerce.category_tariff_version VALUES
({own},{parent},1,0.02,'2026-01-01',NULL,1,1,1,{H('b1')}),
({other},{child},1,0.07,'2026-01-01',NULL,0,1,1,{H('b2')});""")
ck(val(f"SELECT COUNT(*) FROM k06_catalog.category_target_projection WHERE central_category_id={child}")=="2","same central category two independent target projections")
reject(f"INSERT INTO k06_catalog.category_target_projection VALUES({other},{missing},{parent},{localroot},1,1,{H('ab')},'active')","cross-target parent FK denied",(1452,))
reject(f"INSERT INTO k06_commerce.category_tariff_version VALUES({own},{missing},1,0.01,'2026-01-01',NULL,0,1,1,{H('b3')})","missing category tariff FK denied",(1452,))
reject(f"INSERT INTO k06_commerce.category_tariff_version VALUES({own},{child},1,1.1,'2026-01-01',NULL,0,1,1,{H('b3')})","invalid tariff fraction denied",(4025,))
reject(f"INSERT INTO k06_commerce.category_tariff_version VALUES({own},{child},1,0.03,'2026-02-01','2026-01-01',0,1,1,{H('b3')})","invalid tariff effective interval denied",(4025,))
# Isolated trusted-target fixture; validate the whole active ancestry even for direct tariffs.
# The 64-node defensive bound is a fixture guard, not a production taxonomy limit.
# Signed event admission and transactional concurrency remain separate requirements.
sql(f"""CREATE DATABASE IF NOT EXISTS k06_tariff_probe;
DELIMITER //
CREATE PROCEDURE k06_tariff_probe.quote_fixture(IN target BINARY(16),IN cat BINARY(16),IN at_time DATETIME(6))
BEGIN
DECLARE parent_id BINARY(16); DECLARE st VARCHAR(191); DECLARE matches INT;
DECLARE src BINARY(16) DEFAULT NULL; DECLARE node_id BINARY(16);
DECLARE depth_count INT DEFAULT 0; DECLARE visited VARCHAR(2200) DEFAULT ',';
IF target IS NULL OR target<>{own} OR cat IS NULL OR at_time IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='target scope'; END IF;
SET node_id=cat;
WHILE node_id IS NOT NULL DO
  SET depth_count=depth_count+1;
  IF depth_count>64 OR LOCATE(CONCAT(',',HEX(node_id),','),visited)>0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='invalid ancestry'; END IF;
  SET visited=CONCAT(visited,HEX(node_id),',');
  SET st=NULL; SET parent_id=NULL;
  SELECT parent_central_id,state INTO parent_id,st FROM k06_catalog.category_target_projection WHERE target_app_id=target AND central_category_id=node_id;
  IF st IS NULL OR st<>'active' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='projection unavailable'; END IF;
  IF src IS NULL THEN
    SELECT COUNT(*) INTO matches FROM k06_commerce.category_tariff_version WHERE target_app_id=target AND central_category_id=node_id AND effective_from<=at_time AND (effective_to IS NULL OR at_time<effective_to);
    IF matches>1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='ambiguous tariff'; END IF;
    IF matches=1 THEN
      IF node_id<>cat AND NOT EXISTS(SELECT 1 FROM k06_commerce.category_tariff_version WHERE target_app_id=target AND central_category_id=node_id AND allow_inherit=1 AND effective_from<=at_time AND (effective_to IS NULL OR at_time<effective_to)) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='inheritance not authorized'; END IF;
      SET src=node_id;
    END IF;
  END IF;
  SET node_id=parent_id;
END WHILE;
IF src IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='missing tariff'; END IF;
SELECT HEX(central_category_id),tariff_version,rate FROM k06_commerce.category_tariff_version WHERE target_app_id=target AND central_category_id=src AND effective_from<=at_time AND (effective_to IS NULL OR at_time<effective_to) AND (src=cat OR allow_inherit=1);
END//
DELIMITER ;""")
def quote(target,cat,when="2026-12-13"):
    return f"CALL k06_tariff_probe.quote_fixture({target},{cat},'{when}')"
ck(val(quote(own,child)).split("\t")[1:]==["1","0.02000000"],"explicit inherited own-target tariff selected")
sql(f"INSERT INTO k06_commerce.category_tariff_version VALUES({own},{parent},2,0.05,'2026-12-01','2027-01-01',0,1,1,{H('bc')})")
reject(quote(own,child),"overlapping parent tariff denied even when only one permits inheritance",(1644,))
sql(f"DELETE FROM k06_commerce.category_tariff_version WHERE target_app_id={own} AND central_category_id={parent} AND tariff_version=2")
ck(val(quote(own,child)).split("\t")[1:]==["1","0.02000000"],"unambiguous parent tariff restored")
ck(Decimal(val(f"SELECT rate FROM k06_commerce.category_tariff_version WHERE target_app_id={other} AND central_category_id={child}"))==Decimal("0.07"),"same category foreign target has independent fixture rate")
reject(quote(other,child),"foreign target quote denied",(1644,))
reject(quote(own,missing),"unassigned category quote denied",(1644,))
sql(f"UPDATE k06_commerce.category_tariff_version SET allow_inherit=0 WHERE target_app_id={own} AND central_category_id={parent}")
reject(quote(own,child),"no implicit parent inheritance",(1644,))
sql(f"UPDATE k06_commerce.category_tariff_version SET allow_inherit=1 WHERE target_app_id={own} AND central_category_id={parent}")
sql(f"INSERT INTO k06_commerce.category_tariff_version VALUES({own},{child},1,0.03,'2026-01-01','2027-01-01',0,1,1,{H('b4')})")
ck(val(quote(own,child)).split("\t")[1:]==["1","0.03000000"],"exact category overrides inherited rate")
sql(f"INSERT INTO k06_commerce.category_tariff_version VALUES({own},{child},2,0.04,'2026-12-01','2027-01-01',0,1,1,{H('b5')})")
reject(quote(own,child),"overlapping active tariff fails closed",(1644,))
sql(f"DELETE FROM k06_commerce.category_tariff_version WHERE target_app_id={own} AND central_category_id={child} AND tariff_version=2")
# Multi-level ancestry tests; separate synthetic category so existing order fixture is unchanged.
grand,localgrand=U(9901),U(9902)
sql(f"""INSERT INTO k06_catalog.category VALUES({localgrand},{localchild},'ek02-grand','Fixture grandchild',1,'active');
INSERT INTO k06_catalog.category_target_projection VALUES({own},{grand},{child},{localgrand},1,1,{H('d1')},'active');""")
reject(quote(own,grand),"nearest noninheritable tariff blocks fallback to grandparent",(1644,))
sql(f"UPDATE k06_commerce.category_tariff_version SET allow_inherit=1 WHERE target_app_id={own} AND central_category_id={child} AND tariff_version=1")
ck(val(quote(own,grand)).split("\t")[1:]==["1","0.03000000"],"nearest explicitly inheritable parent wins")
ck(val(quote(own,grand,"2027-01-01")).split("\t")[1:]==["1","0.02000000"],"grandparent inheritance when nearer interval expired")
sql(f"UPDATE k06_commerce.category_tariff_version SET allow_inherit=0 WHERE target_app_id={own} AND central_category_id={child} AND tariff_version=1")
sql(f"UPDATE k06_catalog.category_target_projection SET state='pending' WHERE target_app_id={own} AND central_category_id={parent}")
reject(quote(own,child),"direct tariff cannot bypass pending ancestor",(1644,))
reject(quote(own,grand,"2027-01-01"),"grandparent pending denies inherited quote",(1644,))
sql(f"UPDATE k06_catalog.category_target_projection SET state='active' WHERE target_app_id={own} AND central_category_id={parent}")
sql(f"UPDATE k06_catalog.category_target_projection SET parent_central_id={grand} WHERE target_app_id={own} AND central_category_id={parent}")
reject(quote(own,child),"multi-node cycle denies even direct tariff",(1644,))
sql(f"UPDATE k06_catalog.category_target_projection SET parent_central_id=NULL WHERE target_app_id={own} AND central_category_id={parent}")
ck(val(quote(own,child)).split("\t")[1:]==["1","0.03000000"],"valid ancestry restored after cycle")
# Use existing order line with captured allocation and matching canonical category.
row=val(f"""SELECT HEX(l.id),HEX(l.order_id) FROM k06_commerce.order_line l
JOIN k06_commerce.offer o ON o.tenant_id=l.tenant_id AND o.id=l.offer_id
JOIN k06_catalog.canonical_variant v ON v.id=o.variant_id
JOIN k06_catalog.canonical_product p ON p.id=v.product_id
JOIN k06_commerce.payment_allocation pa ON pa.tenant_id=l.tenant_id AND pa.order_id=l.order_id
JOIN k06_commerce.payment_intent pi ON pi.id=pa.intent_id
WHERE l.tenant_id={a} AND p.category_id={localchild} AND pi.state='captured' ORDER BY l.id LIMIT 1""").split("\t")
ck(len(row)==2 and all(len(x)==32 for x in row),"verified captured fixture order and category located")
line,order=("UNHEX('%s')"%x for x in row)
# Exact amounts are fixture examples only. No actual commission/settlement posting.
snapshot=f"({a},{line},{order},{own},{child},{child},1,100,0.03,3,0.6,'TRY',1,1,'2026-12-13')"
sql("INSERT INTO k06_commerce.order_line_tariff_snapshot VALUES"+snapshot)
reject("INSERT INTO k06_commerce.order_line_tariff_snapshot VALUES"+snapshot,"duplicate line snapshot denied",(1062,))
reject(f"INSERT INTO k06_commerce.order_line_tariff_snapshot VALUES({b},{line},{order},{own},{child},{child},1,100,0.03,3,0.6,'TRY',1,1,'2026-12-13')","foreign tenant order line snapshot denied",(1452,))
reject(f"INSERT INTO k06_commerce.order_line_tariff_snapshot VALUES({a},{U(990)},{order},{own},{child},{child},1,100,0.03,3,0.6,'TRY',1,1,'2026-12-13')","unknown order line snapshot denied",(1452,))
sql(f"INSERT INTO k06_commerce.category_tariff_version VALUES({own},{child},2,0.04,'2027-01-01',NULL,0,1,1,{H('b5')})")
ck(val(quote(own,child,"2027-01-01")).split("\t")[1:]==["2","0.04000000"],"new tariff selected at exclusive prior interval end")
ck(Decimal(val(f"SELECT commission_amount FROM k06_commerce.order_line_tariff_snapshot WHERE tenant_id={a} AND order_line_id={line}"))==3,"historical commission unchanged by new tariff")
sql(f"UPDATE k06_catalog.category_target_projection SET state='withdrawn',distribution_version=2 WHERE target_app_id={own} AND central_category_id={child}")
reject(quote(own,child),"withdrawn category denies new quote",(1644,))
ck(val(f"SELECT COUNT(*) FROM k06_commerce.order_line_tariff_snapshot WHERE tenant_id={a} AND order_line_id={line}")=="1","withdrawal preserves historical snapshot")
ck(val(f"SELECT state FROM k06_catalog.category_target_projection WHERE target_app_id={other} AND central_category_id={child}")=="active","withdrawal independent of other target")
reject(f"DELETE FROM k06_commerce.category_tariff_version WHERE target_app_id={own} AND central_category_id={child} AND tariff_version=1","referenced historical tariff cannot be deleted",(1451,))
sql("""CREATE USER 'probe_tariff_writer'@'localhost' IDENTIFIED BY 'fixture-only';
GRANT SELECT,INSERT ON k06_commerce.order_line_tariff_snapshot TO 'probe_tariff_writer'@'localhost';""")
reject(f"UPDATE k06_commerce.order_line_tariff_snapshot SET commission_amount=0 WHERE tenant_id={a} AND order_line_id={line}","limited snapshot writer cannot update history",(1142,),"probe_tariff_writer","fixture-only")
reject(f"DELETE FROM k06_commerce.order_line_tariff_snapshot WHERE tenant_id={a} AND order_line_id={line}","limited snapshot writer cannot delete history",(1142,),"probe_tariff_writer","fixture-only")
reject("SELECT COUNT(*) FROM k06_commerce.category_tariff_version","public reader cannot access tariffs",(1142,),"probe_web","fixture-only")
reject("SELECT COUNT(*) FROM k06_commerce.order_line_tariff_snapshot","public reader cannot access private commission snapshots",(1142,),"probe_web","fixture-only")
print("EKOSISTEM-02 fixture only; full signed ingest, concurrent admission/snapshot, refund/ledger and cross-app service acceptance open.")
