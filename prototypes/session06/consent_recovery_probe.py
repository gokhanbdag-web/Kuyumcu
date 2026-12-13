"""Synthetic state-machine acceptance examples, no actual service or cryptographic protocol."""
import hashlib,hmac,json
def ck(v,label):
    assert v,label
    print("PASS",label,flush=True)
# Independent support issuer fixture. Real support transport and key custody remain open.
key=b"test-only-support-issuer"
def sign(x,k=key):return hmac.new(k,json.dumps(x,sort_keys=True,separators=(",",":")).encode(),hashlib.sha256).hexdigest()
grant={"id":"G","tenant":"A","device":"D","expert":"E","scope":"erp_view","expires":900,"epoch":2}
sig=sign(grant)
def allowed(g,s,now,tenant,device,expert,scope,consent,revoked,epoch):
    return hmac.compare_digest(sign(g),s) and now<g["expires"] and (tenant,device,expert)==(g["tenant"],g["device"],g["expert"]) and scope==g["scope"] and consent and not revoked and epoch==g["epoch"] and scope in {"erp_view","diagnostics"}
args=[grant,sig,10,"A","D","E","erp_view",True,False,2]
ck(allowed(*args),"support consent-bound read scope fixture")
for index,value,label in [(2,900,"expired"),(3,"B","wrong tenant"),(4,"other","wrong device"),(5,"other","wrong expert"),(6,"shell","shell prohibited"),(7,False,"no consent"),(8,True,"local revocation"),(9,3,"stale epoch"),(1,sign(grant,b"marketplace-fixture"),"wrong issuer")]:
    q=args.copy();q[index]=value;ck(not allowed(*q),"support deny "+label)
bad=dict(grant,scope="erp_control")
ck(not allowed(bad,sig,10,"A","D","E","erp_control",True,False,2),"support tampered scope denied")
# Recovery replay: contiguous seq and hash, conflicting payload quarantined, no automatic stock release.
cursor=0;seen={};stock=2
def replay(seq,body):
    global cursor,stock
    digest=hashlib.sha256(body.encode()).hexdigest()
    if seq in seen:return "duplicate" if seen[seq]==digest else "quarantine"
    if seq!=cursor+1:return "gap"
    if stock<1:return "reject"
    seen[seq]=digest;cursor=seq;stock-=1;return "applied"
ck(replay(2,"sale2")=="gap","restore sequence gap held")
ck(replay(1,"sale1")=="applied","restore first event accepted")
ck(replay(1,"sale1")=="duplicate" and stock==1,"restore duplicate no additional stock movement")
ck(replay(1,"tamper")=="quarantine" and stock==1,"restore conflicting event quarantined")
ck(replay(2,"sale2")=="applied" and stock==0,"restore next event accepted")
print("Synthetic state examples only; real secure support and distributed recovery not implemented or tested.")
