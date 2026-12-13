"""Isolated exact-engine design evidence; no actual device or fiscal provider."""
import os, subprocess
svc=os.environ["PROBE_CONTAINER"]
def sql(q,ok=True):
    p=subprocess.run(["docker","exec","-i",svc,"mariadb","-uroot","-p06-ci-only","--batch","--skip-column-names"],input=q,text=True,capture_output=True,timeout=90)
    if ok and p.returncode: raise RuntimeError(p.stderr[-3000:])
    return p
def U(i): return "UNHEX(LPAD(HEX(%d),32,'0'))"%i
def H(s): return "UNHEX(REPEAT('%s',32))"%s
def deny(q,label,codes,constraint=None):
    p=sql(q,False)
    if not p.returncode or not any("ERROR "+str(c) in p.stderr for c in codes): raise AssertionError(label+" "+p.stderr[-500:])
    if constraint is not None and ("CONSTRAINT `"+constraint+"`") not in p.stderr: raise AssertionError(label+" unexpected constraint "+p.stderr[-1000:])
    print("PASS K06 v0.2.6",label,flush=True)
def ck(ok,label):
    if not ok: raise AssertionError(label)
    print("PASS K06 v0.2.6",label,flush=True)
a,branch,other,actor,dev,dev2,eq,tx,doc,op,inq1,inq2,inq3=map(U,[1,930001,930002,920001,930003,930004,930005,930006,930007,930008,930009,930010,930011])
sql(f"""INSERT INTO k06_identity.branch VALUES({a},{branch},'v026-branch','jewelry','active'),({a},{other},'v026-other','jewelry','active');
INSERT INTO k06_identity.device VALUES({a},{dev},{branch},'fixture-key',{H('91')},'active',1),({a},{dev2},{other},'fixture-key',{H('92')},'active',1);
INSERT INTO k06_erp.equipment VALUES({a},{eq},{branch},'fiscal',1,'2026-01-01','candidate');
INSERT INTO k06_erp.business_tx VALUES({a},{tx},{branch},{actor},'physical','sale','pending',1,NULL,'v026-tx');
INSERT INTO k06_erp.fiscal_document VALUES({a},{doc},{tx},'receipt','fixture-ref','pending',1,{H('93')});
INSERT INTO k06_erp.equipment_profile_evidence VALUES({a},{eq},1,'fixture-maker','fixture-model','fw1','driver1','Windows fixture','USB','fixture-protocol',{H('94')},{H('95')},{H('96')},'2026-01-01','2099-01-01','candidate');
INSERT INTO k06_erp.fiscal_operation_context VALUES({a},{op},{tx},{branch},{dev},{eq},1,{doc},'v026-operation',100.00,'TRY',{H('97')},'unknown');
""")
deny(f"UPDATE k06_erp.fiscal_operation_context SET device_id={dev2} WHERE tenant_id={a} AND id={op}","other branch device denied",(1452,),"fk_fiscal_operation_context_1")
deny(f"UPDATE k06_erp.fiscal_operation_context SET profile_revision=2 WHERE tenant_id={a} AND id={op}","absent profile revision denied",(1452,),"fk_fiscal_operation_context_3")
# Verify operation admission before children can reject a parent-key update.
# A child-protection error is different evidence from the intended scope FK.
sql(f"""INSERT INTO k06_erp.fiscal_inquiry_evidence VALUES({a},{inq1},{op},{dev},{eq},100.00,'TRY','unknown',{H('98')},'2026-01-01'),({a},{inq2},{op},{dev},{eq},100.00,'TRY','definitive_failure',{H('99')},'2026-01-02');""")
deny(f"UPDATE k06_erp.fiscal_operation_context SET amount=101.00 WHERE tenant_id={a} AND id={op}","inquiry freezes original operation amount",(1451,),"fk_fiscal_inquiry_evidence_0")
deny(f"INSERT INTO k06_erp.fiscal_inquiry_evidence VALUES({a},{inq3},{op},{dev},{eq},101.00,'TRY','definitive_failure',{H('9a')},'2026-01-02')","wrong inquiry amount denied",(1452,))
deny(f"INSERT INTO k06_erp.fiscal_inquiry_evidence VALUES({a},{inq3},{op},{dev},{eq},100.00,'USD','definitive_failure',{H('9a')},'2026-01-02')","wrong inquiry currency denied",(1452,))
def retry(i,outcome,digest):
    return f"INSERT INTO k06_erp.fiscal_retry_authorization VALUES({a},{i},{op},'{outcome}',{actor},{H(digest)},'2099-01-01')"
deny(retry(inq1,'unknown','9b'),"unknown outcome cannot authorize retry",(4025,))
deny(retry(inq1,'definitive_failure','9b'),"cannot relabel unknown evidence",(1452,))
sql(retry(inq2,'definitive_failure','9c'))
deny(retry(inq2,'definitive_failure','9d'),"same inquiry cannot issue second authorization",(1062,))
ck(sql(f"SELECT COUNT(*) FROM k06_erp.fiscal_retry_authorization WHERE tenant_id={a} AND operation_id={op}").stdout.strip()=="1","one authorization per inquiry; runtime consumption still required")
grant,batch,row1,row2=map(U,[920005,920006,920007,920008])
sql(f"INSERT INTO k06_erp.import_grant_scope VALUES({a},{grant},1,'stock','source_import',{H('a1')});")
deny(f"INSERT INTO k06_erp.import_grant_scope VALUES({a},{grant},1,'stock','publish',{H('a1')})","source right cannot grant publication",(4025,))
deny(f"INSERT INTO k06_erp.import_grant_scope VALUES({a},{grant},2,'stock','source_import',{H('a1')})","absent grant revision denied",(1452,))
sql(f"INSERT INTO k06_erp.import_row_receipt VALUES({a},{batch},{row1},1,{H('a2')},{H('a3')},{H('a4')});")
deny(f"INSERT INTO k06_erp.import_row_receipt VALUES({a},{batch},{row2},1,{H('a2')},{H('a3')},{H('a4')})","duplicate checkpoint sequence denied",(1062,))
ck(bool(sql("SELECT HEX(tenant_id) FROM k06_commerce.order_line_tariff_evidence LIMIT 1").stdout.strip()),"existing tariff evidence row present")
ck(sql("SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA='k06_commerce' AND TABLE_NAME='order_line_tariff_evidence'").stdout.strip()=="4","tariff currency FK installed")
print("K06 candidate only: actual trust, latest outcome lock, signed query, one-use execution and permissions remain runtime gates.")
