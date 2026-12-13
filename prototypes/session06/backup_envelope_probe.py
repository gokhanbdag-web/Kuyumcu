"""Local encrypted backup envelope/independent signer fixture, not WORM storage."""
import tempfile,subprocess,pathlib,hashlib,json,os
def ck(x,l):
    if not x:raise AssertionError(l)
    print("PASS",l,flush=True)
with tempfile.TemporaryDirectory() as d:
    p=pathlib.Path(d)
    def cmd(*a,ok=True):
        r=subprocess.run(["openssl",*a],cwd=p,capture_output=True,timeout=20)
        if ok and r.returncode:raise RuntimeError(r.stderr.decode(errors="replace"))
        return r
    for role in ("recover","sign","foreign"):
        cmd("req","-x509","-newkey","rsa:2048","-nodes","-days","1","-subj","/CN="+role,"-keyout",role+".key","-out",role+".crt")
        os.chmod(p/(role+".key"),0o600)
    payload=b"synthetic tenant-A ledger snapshot and binlog boundary"
    (p/"snapshot").write_bytes(payload)
    cmd("cms","-encrypt","-binary","-aes-256-gcm","-in","snapshot","-outform","DER","-out","sealed","recover.crt")
    sealed=(p/"sealed").read_bytes()
    ck(payload not in sealed,"backup envelope ciphertext differs from plaintext")
    manifest={"scope":"tenant-A","position":"fixture-bin.000001:123","digest":hashlib.sha256(sealed).hexdigest(),"version":1}
    (p/"manifest").write_text(json.dumps(manifest,sort_keys=True,separators=(",",":")))
    cmd("dgst","-sha256","-sign","sign.key","-out","manifest.sig","manifest")
    for role in ("sign","foreign"):
        r=cmd("x509","-in",role+".crt","-pubkey","-noout");(p/(role+".pub")).write_bytes(r.stdout)
    ck(cmd("dgst","-sha256","-verify","sign.pub","-signature","manifest.sig","manifest",ok=False).returncode==0,"backup independent manifest signature verified")
    ck(cmd("dgst","-sha256","-verify","foreign.pub","-signature","manifest.sig","manifest",ok=False).returncode!=0,"foreign signing identity denied")
    ck(cmd("cms","-decrypt","-binary","-inform","DER","-in","sealed","-recip","foreign.crt","-inkey","foreign.key","-out","wrong",ok=False).returncode!=0,"foreign recovery key cannot decrypt envelope")
    (p/"snapshot").unlink()
    cmd("cms","-decrypt","-binary","-inform","DER","-in","sealed","-recip","recover.crt","-inkey","recover.key","-out","restored")
    ck((p/"restored").read_bytes()==payload,"encrypted recovery after local source removed")
    changed=bytearray(sealed);changed[-1]^=1;(p/"changed").write_bytes(changed)
    ck(hashlib.sha256(changed).hexdigest()!=manifest["digest"],"changed ciphertext rejected before decrypt")
    ck(cmd("cms","-decrypt","-binary","-inform","DER","-in","changed","-recip","recover.crt","-inkey","recover.key","-out","tampered",ok=False).returncode!=0,"AEAD tampering rejected")
    manifest["scope"]="tenant-B";(p/"manifest").write_text(json.dumps(manifest,sort_keys=True,separators=(",",":")))
    ck(cmd("dgst","-sha256","-verify","sign.pub","-signature","manifest.sig","manifest",ok=False).returncode!=0,"altered manifest scope denied")
print("Local cryptographic fixture only; not actual WORM/offsite/key custody.")
