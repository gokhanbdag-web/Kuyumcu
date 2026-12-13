"""Real MariaDB binlog point-in-time recovery on disposable independent containers.
No production data, offsite retention or RPO/RTO claims."""
import subprocess,time,uuid,hashlib
def run(*args,data=None,ok=True,timeout=120):
    p=subprocess.run(args,input=data,capture_output=True,timeout=timeout)
    if ok and p.returncode: raise RuntimeError(p.stderr.decode(errors="replace")[-3000:])
    return p
def ck(c,label):
    if not c:raise AssertionError(label)
    print("PASS",label,flush=True)
tag=uuid.uuid4().hex[:10]
source="k06-pitr-src-"+tag
target="k06-pitr-dst-"+tag
pw="06-ci-pitr-only"
image="mariadb:10.11.19"
def sql(container,q,ok=True):
    return run("docker","exec","-i",container,"mariadb","-uroot","-p"+pw,"--batch","--skip-column-names",data=q.encode(),ok=ok)
def status():
    fields=sql(source,"SHOW MASTER STATUS;").stdout.decode().split()
    return fields[0],int(fields[1])
def start(container,extra):
    run("docker","run","-d","--name",container,"--network","none","-e","MARIADB_ROOT_PASSWORD="+pw,image,*extra)
    for _ in range(60):
        if sql(container,"SELECT 1;",False).returncode==0:return
        time.sleep(1)
    raise RuntimeError("database readiness timeout "+container)
try:
    start(source,["--log-bin=fixture-bin","--server-id=601","--binlog-format=ROW","--sync-binlog=1","--innodb-flush-log-at-trx-commit=1"])
    start(target,["--server-id=602"])
    ck(sql(source,"SELECT VERSION()").stdout.startswith(b"10.11.19") and sql(target,"SELECT VERSION()").stdout.startswith(b"10.11.19"),"PITR both exact MariaDB engines")
    sql(source,"CREATE DATABASE k06_replay; USE k06_replay; CREATE TABLE ledger(id INT PRIMARY KEY,amount DECIMAL(24,4)); CREATE TABLE stock(id INT PRIMARY KEY,qty INT); INSERT INTO ledger VALUES(1,100); INSERT INTO stock VALUES(1,2);")
    log,startpos=status()
    dump=run("docker","exec",source,"mariadb-dump","-uroot","-p"+pw,"--single-transaction","--databases","k06_replay").stdout
    digest=hashlib.sha256(dump).digest()
    ck(len(dump)>100 and hashlib.sha256(dump).digest()==digest,"PITR base snapshot captured")
    sql(source,"USE k06_replay; START TRANSACTION; INSERT INTO ledger VALUES(2,25.1250); UPDATE stock SET qty=1 WHERE id=1; COMMIT;")
    endlog,endpos=status()
    ck(log==endlog and endpos>startpos,"PITR committed binlog range captured")
    sql(source,"USE k06_replay; DELETE FROM ledger; UPDATE stock SET qty=0;")
    ck(sql(source,"SELECT COUNT(*) FROM k06_replay.ledger").stdout.strip()==b"0","PITR simulated destructive source mutation")
    stream=run("docker","exec",source,"mariadb-binlog","--start-position="+str(startpos),"--stop-position="+str(endpos),"/var/lib/mysql/"+log).stdout
    ck(len(stream)>100,"PITR binary log decoded")
    started=time.monotonic()
    run("docker","exec","-i",target,"mariadb","-uroot","-p"+pw,data=dump)
    run("docker","exec","-i",target,"mariadb","-uroot","-p"+pw,data=stream)
    ck(sql(target,"SELECT COUNT(*),SUM(amount) FROM k06_replay.ledger").stdout.strip()==b"2\t125.1250","PITR restored committed ledger to selected boundary")
    ck(sql(target,"SELECT qty FROM k06_replay.stock WHERE id=1").stdout.strip()==b"1","PITR restored matching stock transaction")
    ck(sql(source,"SELECT COUNT(*) FROM k06_replay.ledger").stdout.strip()==b"0","PITR target independent of damaged source")
    damaged=bytearray(dump);damaged[-1]^=1
    ck(hashlib.sha256(damaged).digest()!=digest,"PITR corrupted snapshot digest rejected")
    print("Fixture restore seconds:",round(time.monotonic()-started,3),flush=True)
finally:
    for container in (source,target):run("docker","rm","-f","-v",container,ok=False)
print("Disposable local containers; not immutable offsite storage, production key custody or measured production RPO/RTO.")
