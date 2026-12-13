"""Isolated MariaDB 10.11.19 test; no production database or data."""
import os, subprocess, concurrent.futures
service=os.environ["PROBE_CONTAINER"]
def sql(query, ok=True):
    p=subprocess.run(["docker","exec",service,"mariadb","-uroot","-p06-ci-only","--batch","--skip-column-names","-e",query],text=True,capture_output=True,timeout=40)
    if ok and p.returncode: raise RuntimeError(p.stderr)
    return p
def check(cond,label):
    if not cond: raise AssertionError(label)
    print("PASS",label,flush=True)
check(sql("SELECT VERSION();").stdout.startswith("10.11.19"),"exact MariaDB version")
sql("""CREATE DATABASE IF NOT EXISTS probe;
USE probe;
CREATE TABLE buckets(tenant INT NOT NULL,id INT NOT NULL,qty INT NOT NULL CHECK(qty>=0),reserved INT NOT NULL DEFAULT 0 CHECK(reserved>=0 AND reserved<=qty),PRIMARY KEY(tenant,id)) ENGINE=InnoDB;
CREATE TABLE moves(tenant INT NOT NULL,id INT NOT NULL,bucket INT NOT NULL,PRIMARY KEY(tenant,id),FOREIGN KEY(tenant,bucket) REFERENCES buckets(tenant,id)) ENGINE=InnoDB;
INSERT INTO buckets VALUES(1,1,1,0),(2,2,1,0);""")
def reserve():
    return sql("USE probe; START TRANSACTION; UPDATE buckets SET reserved=reserved+1 WHERE tenant=1 AND id=1 AND qty-reserved>=1; SELECT ROW_COUNT(); DO SLEEP(1); COMMIT;").stdout.strip()
with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
    a,b=[f.result() for f in [pool.submit(reserve),pool.submit(reserve)]]
check(sorted([a,b])==["0","1"],"two concurrent last-unit reservations: one winner")
check(sql("USE probe; SELECT reserved FROM buckets WHERE tenant=1 AND id=1;").stdout.strip()=="1","one reservation retained")
check(sql("USE probe; INSERT INTO moves VALUES(1,1,2);",ok=False).returncode!=0,"composite tenant FK blocks foreign bucket")
check(sql("USE probe; UPDATE buckets SET reserved=2 WHERE tenant=1 AND id=1;",ok=False).returncode!=0,"over-allocation constraint")
sql("USE probe; START TRANSACTION; INSERT INTO moves VALUES(1,5,1); UPDATE buckets SET reserved=0 WHERE tenant=1 AND id=1; ROLLBACK;")
check(sql("USE probe; SELECT COUNT(*) FROM moves WHERE tenant=1 AND id=5; SELECT reserved FROM buckets WHERE tenant=1 AND id=1;").stdout.split()==["0","1"],"movement and stock rollback together")
print("Synthetic probe only; not application concurrency, provider or pilot acceptance.")
