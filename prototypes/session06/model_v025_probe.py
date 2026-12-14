"""Actual MariaDB candidate v0.2.5 relation proof, not production migration."""
import os, subprocess
svc=os.environ["PROBE_CONTAINER"]
def sql(q, ok=True):
    p=subprocess.run(["docker","exec","-i",svc,"mariadb","-uroot","-p06-ci-only","--batch","--skip-column-names"],input=q,text=True,capture_output=True,timeout=90)
    if ok and p.returncode: raise RuntimeError(p.stderr[-3000:])
    return p
def U(i): return "UNHEX(LPAD(HEX(%d),32,'0'))"%i
def H(s): return "UNHEX(REPEAT('%s',32))"%s
def deny(q,label,codes,constraint=None):
    p=sql(q,False)
    if not p.returncode or not any("ERROR "+str(c) in p.stderr for c in codes): raise AssertionError(label+" "+p.stderr[-500:])
    if constraint is not None and ("CONSTRAINT `"+constraint+"`") not in p.stderr: raise AssertionError(label+" "+p.stderr[-1000:])
    print("PASS K06 v0.2.5",label,flush=True)
def ck(ok,label):
    if not ok: raise AssertionError(label)
    print("PASS K06 v0.2.5",label,flush=True)
a,b,actor,actor_b,src,src_b,grant,batch,row1,row2,row3=map(U,[1,2,920001,920002,920003,920004,920005,920006,920007,920008,920009])
store_a,store_b=U(11),U(920020)
sql(f"""INSERT INTO k06_identity.branch VALUES({b},{store_b},'v025-store-b','jewelry','active');
INSERT INTO k06_identity.staff VALUES({a},{actor},'v025-owner-a','fixture-only','active',1),({b},{actor_b},'v025-owner-b','fixture-only','active',1);
INSERT INTO k06_erp.import_source_instance VALUES({a},{src},'test-source','instance-a','v1','own_erp'),({b},{src_b},'test-source','instance-b','v1','own_erp');
INSERT INTO k06_erp.import_source_grant VALUES({a},{grant},1,{src},{actor},'file_once',{H('a1')},{H('b1')},'2099-01-01',0,{store_a},'v1',NULL);
INSERT INTO k06_erp.import_batch VALUES({a},{batch},{H('c1')},1,'preview',NULL);
INSERT INTO k06_erp.import_batch_context VALUES({a},{batch},{src},{grant},1,'stock',{H('d1')},{H('e1')},NULL,1,0,{store_a},'v1');
INSERT INTO k06_erp.import_row VALUES({a},{row1},{batch},1,'item-1','quarantine',NULL);
INSERT INTO k06_erp.import_row VALUES({a},{row2},{batch},2,'item-2','accepted',{U(920099)});
""")
ck(sql(f"SELECT COUNT(*) FROM k06_erp.import_row WHERE tenant_id={a} AND id={row1} AND target_ref IS NULL").stdout.strip()=="1","quarantine does not invent a target")
deny(f"INSERT INTO k06_erp.import_row VALUES({a},{row3},{batch},3,'item-3','accepted',NULL)","accepted row cannot have absent target",(4025,))
deny(f"INSERT INTO k06_erp.import_source_grant VALUES({a},{U(920010)},1,{src_b},{actor},'file_once',{H('a1')},{H('b1')},'2099-01-01',0,{store_a},'v1',NULL)","cross-tenant source denied",(1452,))
deny(f"INSERT INTO k06_erp.import_source_grant VALUES({a},{U(920011)},1,{src},{actor_b},'file_once',{H('a1')},{H('b1')},'2099-01-01',0,{store_a},'v1',NULL)","cross-tenant actor denied",(1452,))
deny(f"UPDATE k06_erp.import_batch_context SET grant_revision=2 WHERE tenant_id={a} AND batch_id={batch}","batch cannot reference absent grant revision",(1452,))
deny(f"UPDATE k06_erp.import_batch_context SET source_instance_id={src_b} WHERE tenant_id={a} AND batch_id={batch}","batch grant/source mismatch denied",(1452,),"fk_import_batch_context_1")
sql(f"INSERT INTO k06_erp.import_source_identity VALUES({a},{src},'stock','item-2',{H('f1')},{row2},{U(920099)},{store_a},{batch});")
deny(f"UPDATE k06_erp.import_batch_context SET source_instance_id={src_b} WHERE tenant_id={a} AND batch_id={batch}","persisted identity protects batch scope",(1451,),"fk_import_source_identity_3")
deny(f"INSERT INTO k06_erp.import_source_identity VALUES({a},{src},'stock','item-2',{H('f2')},{row2},{U(920099)},{store_a},{batch})","duplicate source identity rejected even with changed digest",(1062,))
deny(f"INSERT INTO k06_erp.import_source_grant VALUES({a},{U(920012)},1,{src},{actor},'unknown',{H('a1')},{H('b1')},'2099-01-01',0,{store_a},'v1',NULL)","unknown source capability rejected",(4025,))
# Validate real same-order allocation FK by using existing final_scope fixture records.
# Evidence construction/quote signature/ledger remain separate, not claimed by DDL.
line=sql("SELECT HEX(s.tenant_id),HEX(s.order_line_id),HEX(s.order_id),HEX(p.intent_id),p.currency FROM k06_commerce.order_line_tariff_snapshot s JOIN k06_commerce.payment_allocation p ON p.tenant_id=s.tenant_id AND p.order_id=s.order_id LIMIT 1").stdout.strip()
if line:
    tenant_id,line_id,order_id,intent_id,currency=line.split("\t")
    ids=[f"UNHEX('{x}')" for x in (tenant_id,line_id,order_id,intent_id)]
    args=",".join(ids)+f",'{currency}',{H('11')},{H('22')},{H('33')},'fixture-event',1"
    sql("INSERT INTO k06_commerce.order_line_tariff_evidence VALUES("+args+")")
    deny(f"UPDATE k06_commerce.order_line_tariff_evidence SET intent_id={U(920999)} WHERE tenant_id={ids[0]} AND order_line_id={ids[1]}","evidence cannot reference absent order allocation",(1452,))
else:
    print("NOTE tariff evidence row scenario unavailable in prior fixture graph; explicit constraint metadata checked below",flush=True)
ck(sql("SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA='k06_commerce' AND TABLE_NAME='order_line_tariff_evidence'").stdout.strip()=="4","tariff evidence has four scoped foreign keys including currency")
print("K06 v0.2.5 relational design proof; current policy/atomic ledger/real trust remain OPEN.")
