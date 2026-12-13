"""Loopback mutual TLS trust separation + consent/revocation fixture.
No remote control, user data, persistent keys or production support service."""
import ssl,socket,threading,tempfile,subprocess,pathlib,json,time
def ck(x,l):
    if not x: raise AssertionError(l)
    print("PASS",l,flush=True)
with tempfile.TemporaryDirectory() as tmp:
    p=pathlib.Path(tmp)
    def openssl(*args):
        subprocess.run(["openssl",*args],cwd=p,stdout=subprocess.DEVNULL,stderr=subprocess.PIPE,check=True,timeout=20)
    for name in ("support","market"):
        openssl("req","-x509","-newkey","rsa:2048","-nodes","-days","1","-subj","/CN="+name+"-fixture-CA","-addext","basicConstraints=critical,CA:TRUE","-addext","keyUsage=critical,keyCertSign,cRLSign","-addext","subjectKeyIdentifier=hash","-keyout",name+".key","-out",name+".crt")
    def issue(name,ca,server=False):
        openssl("req","-new","-newkey","rsa:2048","-nodes","-subj","/CN="+name,"-keyout",name+".key","-out",name+".csr")
        (p/(name+".ext")).write_text("basicConstraints=critical,CA:FALSE\nkeyUsage=critical,digitalSignature,keyEncipherment\nsubjectKeyIdentifier=hash\nauthorityKeyIdentifier=keyid,issuer\nextendedKeyUsage="+("serverAuth\nsubjectAltName=DNS:localhost" if server else "clientAuth")+"\n")
        openssl("x509","-req","-in",name+".csr","-CA",ca+".crt","-CAkey",ca+".key","-CAcreateserial","-days","1","-extfile",name+".ext","-out",name+".crt")
    issue("localhost","support",True);issue("expert","support");issue("market-admin","market")
    context=ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
    context.minimum_version=ssl.TLSVersion.TLSv1_3
    context.load_cert_chain(p/"localhost.crt",p/"localhost.key")
    context.load_verify_locations(p/"support.crt")
    context.verify_mode=ssl.CERT_REQUIRED
    listener=socket.socket();listener.bind(("127.0.0.1",0));listener.listen(5);listener.settimeout(10)
    port=listener.getsockname()[1]
    consent={"active":True,"tenant":"A","device":"D","scope":"diagnostics","deadline":time.monotonic()+60}
    def serve():
        for _ in range(6):
            raw,_=listener.accept()
            try:
                with context.wrap_socket(raw,server_side=True) as tls:
                    tls.settimeout(5)
                    request=json.loads(tls.makefile("rb").readline(4096))
                    name=dict(item for rdn in tls.getpeercert()["subject"] for item in rdn).get("commonName")
                    ok=name=="expert" and consent["active"] and time.monotonic()<consent["deadline"] and all(request.get(k)==consent[k] for k in ("tenant","device","scope"))
                    tls.sendall(b"allowed\n" if ok else b"denied\n")
            except (ssl.SSLError,OSError,ValueError) as exc:
                print("TLS server rejected:",type(exc).__name__,str(exc),flush=True)
                raw.close()
    thread=threading.Thread(target=serve,daemon=True);thread.start()
    def ask(cert,scope="diagnostics",tenant="A"):
        ctx=ssl.create_default_context(cafile=str(p/"support.crt"));ctx.minimum_version=ssl.TLSVersion.TLSv1_3
        if cert:ctx.load_cert_chain(p/(cert+".crt"),p/(cert+".key"))
        try:
            with socket.create_connection(("127.0.0.1",port),timeout=5) as raw:
                with ctx.wrap_socket(raw,server_hostname="localhost") as tls:
                    tls.sendall((json.dumps({"tenant":tenant,"device":"D","scope":scope})+"\n").encode())
                    return tls.makefile("rb").readline(256).strip()
        except (ssl.SSLError,OSError) as exc:
            print("TLS client rejected:",type(exc).__name__,str(exc),flush=True)
            return b"tls-rejected"
    ck(ask("expert")==b"allowed","mTLS independent support expert scoped consent")
    ck(ask("market-admin")==b"tls-rejected","mTLS marketplace CA rejected")
    ck(ask(None)==b"tls-rejected","mTLS unauthenticated connection rejected")
    ck(ask("expert","shell")==b"denied","mTLS authenticated shell request denied")
    ck(ask("expert",tenant="B")==b"denied","mTLS wrong tenant denied")
    consent["active"]=False
    ck(ask("expert")==b"denied","mTLS local consent revoked")
    thread.join(10);listener.close()
    ck(not thread.is_alive(),"mTLS fixture listener terminated")
print("Loopback TLS only; no actual support infrastructure, remote viewing/control or production CA.")
