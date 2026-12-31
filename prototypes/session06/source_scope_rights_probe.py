"""Persistent grant-scope rights must not be confused with connection method."""
import os, subprocess
svc=os.environ["PROBE_CONTAINER"]
def sql(q,ok=True):
    p=subprocess.run(["docker","exec","-i",svc,"mariadb","-uroot","-p06-ci-only","--batch","--skip-column-names"],input=q,text=True,capture_output=True,timeout=60)
    if ok and p.returncode: raise RuntimeError(p.stderr[-3000:])
    return p
def ck(ok,label):
    if not ok: raise AssertionError(label)
    print("PASS source scope",label,flush=True)
def deny(q,label):
    p=sql(q,False)
    ck(p.returncode!=0 and "ERROR 1644 " in p.stderr,label)
def U(i): return "UNHEX(LPAD(HEX(%d),32,'0'))"%i
def H(s): return "UNHEX(REPEAT('%s',32))"%s
a,src,grant,actor,store=map(U,[1,920003,920005,920001,11])
# Existing v0.2.5 grant is file_once. It may read, but it cannot claim continuous sync.
deny(f"INSERT INTO k06_erp.import_grant_scope VALUES({a},{grant},1,'stock','source_sync',{H('a1')})","file_once cannot receive source_sync")
sql(f"INSERT INTO k06_erp.import_grant_scope VALUES({a},{grant},1,'stock','source_read',{H('a2')})")
ck(sql(f"SELECT COUNT(*) FROM k06_erp.import_grant_scope WHERE tenant_id={a} AND grant_id={grant} AND right_name='source_read'").stdout.strip()=="1","source_read remains independent of method")
# Build an independent verified API connection and api_continuous grant.
binding,app,connection,continuous=map(U,[950200,950201,950202,950203])
sql(f"""INSERT INTO k06_erp.integration_binding VALUES({a},{binding},{app},'fixture-hub-tenant','active',1);
INSERT INTO k06_erp.integration_connection VALUES({a},{connection},{binding},'fixture-provider','fixture-connection','active',1);
INSERT INTO k06_erp.import_source_grant VALUES({a},{continuous},1,{src},{actor},'api_continuous',{H('b1')},{H('b2')},'2099-01-01',0,{store},'v1',{connection});""")
sql(f"INSERT INTO k06_erp.import_grant_scope VALUES({a},{continuous},1,'stock','source_sync',{H('b3')})")
ck(sql(f"SELECT COUNT(*) FROM k06_erp.import_grant_scope WHERE tenant_id={a} AND grant_id={continuous} AND right_name='source_sync'").stdout.strip()=="1","api_continuous receives source_sync")
deny(f"UPDATE k06_erp.import_source_grant SET capability='api_once' WHERE tenant_id={a} AND id={continuous} AND revision=1","grant cannot downgrade while source_sync exists")
sql(f"UPDATE k06_erp.import_grant_scope SET right_name='source_read' WHERE tenant_id={a} AND grant_id={continuous} AND revision=1 AND right_name='source_sync'")
sql(f"UPDATE k06_erp.import_source_grant SET capability='api_once' WHERE tenant_id={a} AND id={continuous} AND revision=1")
deny(f"UPDATE k06_erp.import_grant_scope SET right_name='source_sync' WHERE tenant_id={a} AND grant_id={continuous} AND revision=1 AND right_name='source_read'","api_once cannot be upgraded to source_sync by scope edit")
print("source scope rights/capability regression complete; production resolver and current-grant authorization remain downstream.")
