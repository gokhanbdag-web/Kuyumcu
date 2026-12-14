using System.Security.Cryptography;
using System.Text;
using System.Text.Json;
using Microsoft.Data.Sqlite;

// K06 design fixture: persistent native SQLCipher close, no physical device or production trust.
internal static class DynamicCloseProbe
{
    sealed record Close(string Purpose, string Tenant, string Store, string Device, string Allocation,
        string Lease, long Epoch, long KeyRevision, long Sequence, string FinalHash, long Expires);
    sealed record Proof(Close Body, byte[] Signature);
    sealed class Denied : Exception { }
    sealed class Interrupted : Exception { }
    static byte[] Bytes(Close body) => JsonSerializer.SerializeToUtf8Bytes(body);
    static string Hash(byte[] bytes) => Convert.ToHexString(SHA256.HashData(bytes));
    static string Chain(string prior, string data) => Hash(Encoding.UTF8.GetBytes(prior + "|" + data));
    static Proof Sign(ECDsa signer, Close body) => new(body, signer.SignData(Bytes(body), HashAlgorithmName.SHA256));
    static void Require(bool ok) { if (!ok) throw new Denied(); }
    static bool Reject(Action a) { try { a(); return false; } catch (Denied) { return true; } }
    static SqliteCommand Command(SqliteConnection db, SqliteTransaction? tx, string sql, params (string, object)[] args)
    {
        var c=db.CreateCommand(); c.Transaction=tx; c.CommandText=sql;
        foreach (var (name,value) in args) c.Parameters.AddWithValue(name,value);
        return c;
    }
    static int Exec(SqliteConnection db, SqliteTransaction? tx, string sql, params (string,object)[] args)
    { using var c=Command(db,tx,sql,args); return c.ExecuteNonQuery(); }
    static object? Val(SqliteConnection db, SqliteTransaction? tx, string sql, params (string,object)[] args)
    { using var c=Command(db,tx,sql,args); return c.ExecuteScalar(); }
    static long Count(SqliteConnection db, string sql) => Convert.ToInt64(Val(db,null,sql));
    static bool Verified(byte[] publicKey, Proof proof)
    {
        try
        {
            using var signer=ECDsa.Create(); signer.ImportSubjectPublicKeyInfo(publicKey,out int read);
            return read==publicKey.Length && signer.KeySize==256 &&
                signer.VerifyData(Bytes(proof.Body),proof.Signature,HashAlgorithmName.SHA256);
        }
        catch (CryptographicException) { return false; }
    }
    static string Apply(SqliteConnection db, Proof proof, long now, bool fail=false)
    {
        var p=proof.Body;
        Require(p.Purpose=="k06-close-fixture" && p.Tenant=="tenant-a" && p.Store=="store-a" &&
                p.Device=="device-a" && p.Allocation=="allocation-a" && p.Lease=="lease-a" &&
                p.Sequence>0 && p.Epoch>0 && p.KeyRevision>0);
        var digest=Hash(Bytes(p));
        using var tx=db.BeginTransaction(deferred:false);
        var previous=Val(db,tx,"SELECT digest FROM dc_receipt WHERE lease=$lease",("$lease",p.Lease));
        if(previous is string saved)
        {
            var oldKey=Val(db,tx,"SELECT public_key FROM dc_receipt WHERE lease=$lease",("$lease",p.Lease)) as byte[];
            Require(saved==digest && oldKey!=null && Verified(oldKey,proof));
            tx.Commit(); return "replay";
        }
        byte[] key;
        using(var cmd=Command(db,tx,"SELECT public_key FROM dc_trust WHERE tenant=$t AND store=$s AND device=$d AND epoch=$e AND revision=$r AND active=1",
            ("$t",p.Tenant),("$s",p.Store),("$d",p.Device),("$e",p.Epoch),("$r",p.KeyRevision)))
        {
            using var reader=cmd.ExecuteReader(); Require(reader.Read()); key=(byte[])reader[0];
        }
        Require(now<p.Expires && Verified(key,proof));
        var remaining=Val(db,tx,"SELECT held FROM dc_lease WHERE lease=$l AND allocation=$a AND device=$d AND epoch=$e AND state IN ('active','expired')",
            ("$l",p.Lease),("$a",p.Allocation),("$d",p.Device),("$e",p.Epoch));
        Require(remaining is long held && held>=0);
        Require(Convert.ToInt64(Val(db,tx,"SELECT COUNT(*) FROM dc_cursor WHERE device=$d AND epoch=$e AND seq=$q AND hash=$h",
            ("$d",p.Device),("$e",p.Epoch),("$q",p.Sequence),("$h",p.FinalHash)))==1);
        string prior=new string('0',64); long expected=1;
        using(var cmd=Command(db,tx,"SELECT seq,prev_hash,hash,body,state FROM dc_journal WHERE device=$d AND epoch=$e ORDER BY seq",
            ("$d",p.Device),("$e",p.Epoch)))
        {
            using var reader=cmd.ExecuteReader();
            while(reader.Read())
            {
                Require(reader.GetInt64(0)==expected && reader.GetString(1)==prior && reader.GetString(4)=="applied" &&
                        reader.GetString(2)==Chain(prior,reader.GetString(3)));
                prior=reader.GetString(2); expected++;
            }
        }
        Require(expected-1==p.Sequence && prior==p.FinalHash);
        Require(Exec(db,tx,"UPDATE dc_stock SET held=held-$n WHERE id=1 AND held>=$n",("$n",remaining!))==1);
        Require(Exec(db,tx,"UPDATE dc_lease SET state='closed',held=0 WHERE lease=$l AND state IN ('active','expired')",("$l",p.Lease))==1);
        Exec(db,tx,"INSERT INTO dc_receipt VALUES($l,$digest,$k)",("$l",p.Lease),("$digest",digest),("$k",key));
        Exec(db,tx,"INSERT INTO dc_outbox VALUES($l,$digest)",("$l",p.Lease),("$digest",digest));
        if(fail) throw new Interrupted();
        tx.Commit(); return "applied";
    }
    internal static void Run(SqliteConnection db, string connectionString, Action<bool,string> check)
    {
        using var signer=ECDsa.Create(ECCurve.NamedCurves.nistP256);
        using var other=ECDsa.Create(ECCurve.NamedCurves.nistP256);
        var publicKey=signer.ExportSubjectPublicKeyInfo();
        var zero=new string('0',64); var h1=Chain(zero,"first"); var h2=Chain(h1,"second");
        Exec(db,null,@"CREATE TABLE dc_trust(tenant TEXT,store TEXT,device TEXT PRIMARY KEY,epoch INTEGER,revision INTEGER,active INTEGER,public_key BLOB);
CREATE TABLE dc_stock(id INTEGER PRIMARY KEY,held INTEGER NOT NULL CHECK(held>=0));
CREATE TABLE dc_lease(lease TEXT PRIMARY KEY,allocation TEXT,device TEXT,epoch INTEGER,state TEXT,held INTEGER CHECK(held>=0));
CREATE TABLE dc_cursor(device TEXT PRIMARY KEY,epoch INTEGER,seq INTEGER,hash TEXT);
CREATE TABLE dc_journal(device TEXT,epoch INTEGER,seq INTEGER,prev_hash TEXT,hash TEXT,body TEXT,state TEXT,PRIMARY KEY(device,epoch,seq));
CREATE TABLE dc_receipt(lease TEXT PRIMARY KEY,digest TEXT,public_key BLOB);
CREATE TABLE dc_outbox(lease TEXT PRIMARY KEY,digest TEXT);
INSERT INTO dc_stock VALUES(1,3);
INSERT INTO dc_lease VALUES('lease-a','allocation-a','device-a',7,'expired',3);");
        Exec(db,null,"INSERT INTO dc_trust VALUES('tenant-a','store-a','device-a',7,1,1,$k)",("$k",publicKey));
        Exec(db,null,"INSERT INTO dc_cursor VALUES('device-a',7,2,$h)",("$h",h2));
        Exec(db,null,"INSERT INTO dc_journal VALUES('device-a',7,1,$zero,$h1,'first','applied'),('device-a',7,2,$h1,$h2,'second','applied')",
            ("$zero",zero),("$h1",h1),("$h2",h2));
        var p=new Close("k06-close-fixture","tenant-a","store-a","device-a","allocation-a","lease-a",7,1,2,h2,200);
        var proof=Sign(signer,p);
        check(Count(db,"SELECT held FROM dc_stock")==3,"native close expired lease retains held stock");
        check(Reject(()=>Apply(db,Sign(other,p),100)),"native close foreign P256 signer denied");
        check(Reject(()=>Apply(db,proof with { Body=p with { Store="store-b" } },100)),"native close wrong store denied");
        check(Reject(()=>Apply(db,Sign(signer,p with { Tenant="tenant-b" }),100)),"native close signed foreign tenant denied");
        check(Reject(()=>Apply(db,Sign(signer,p with { Allocation="other" }),100)),"native close wrong allocation denied");
        check(Reject(()=>Apply(db,Sign(signer,p with { Epoch=6 }),100)),"native close stale authority denied");
        check(Reject(()=>Apply(db,Sign(signer,p with { KeyRevision=2 }),100)),"native close stale key revision denied");
        check(Reject(()=>Apply(db,proof,200)),"native close authorization expiry denied");
        check(Reject(()=>Apply(db,Sign(signer,p with { Sequence=1 }),100)),"native close incomplete cursor denied");
        check(Reject(()=>Apply(db,Sign(signer,p with { FinalHash=h1 }),100)),"native close signed wrong cursor hash denied");
        Exec(db,null,"UPDATE dc_trust SET active=0");
        check(Reject(()=>Apply(db,proof,100)),"native close revocation denies release");
        Exec(db,null,"UPDATE dc_trust SET active=1,revision=2,public_key=$k",("$k",other.ExportSubjectPublicKeyInfo()));
        check(Reject(()=>Apply(db,proof,100)),"native close rotation invalidates old signed authorization");
        Exec(db,null,"UPDATE dc_trust SET revision=1,public_key=$k",("$k",publicKey));
        Exec(db,null,"UPDATE dc_journal SET state='pending' WHERE seq=2");
        check(Reject(()=>Apply(db,proof,100)),"native close unsettled journal denied");
        Exec(db,null,"UPDATE dc_journal SET state='applied',body='tamper' WHERE seq=2");
        check(Reject(()=>Apply(db,proof,100)),"native close recomputes journal hash");
        Exec(db,null,"UPDATE dc_journal SET body='second',prev_hash=$z WHERE seq=2",("$z",zero));
        check(Reject(()=>Apply(db,proof,100)),"native close broken chain denied");
        Exec(db,null,"UPDATE dc_journal SET prev_hash=$h WHERE seq=2",("$h",h1));
        bool failed=false; try { Apply(db,proof,100,true); } catch(Interrupted) { failed=true; }
        check(failed && Count(db,"SELECT held FROM dc_stock")==3 && Count(db,"SELECT COUNT(*) FROM dc_receipt")==0 &&
            Count(db,"SELECT COUNT(*) FROM dc_outbox")==0,"native close injected interruption rolls back all effects");
        string RunOnNewConnection()
        {
            using var c=new SqliteConnection(connectionString); c.Open(); return Apply(c,proof,100);
        }
        var tasks=new[]{Task.Run(RunOnNewConnection),Task.Run(RunOnNewConnection)};
        Task.WaitAll(tasks);
        check(tasks.Select(t=>t.Result).OrderBy(x=>x).SequenceEqual(new[]{"applied","replay"}),"native close two connections commit once");
        check(Count(db,"SELECT held FROM dc_stock")==0 && Count(db,"SELECT COUNT(*) FROM dc_receipt")==1 &&
            Count(db,"SELECT COUNT(*) FROM dc_outbox")==1 && Count(db,"SELECT COUNT(*) FROM dc_lease WHERE state='closed' AND held=0")==1,
            "native close stock receipt outbox durable together");
        using(var reopened=new SqliteConnection(connectionString))
        {
            reopened.Open();
            check(Apply(reopened,proof,100)=="replay","native close encrypted database reopened receipt replay");
            check(Reject(()=>Apply(reopened,Sign(signer,p with { FinalHash=h1 }),100)),"native close changed receipt rejected after reopen");
            Exec(reopened,null,"UPDATE dc_trust SET active=0");
            check(Apply(reopened,proof,201)=="replay" && Count(reopened,"SELECT COUNT(*) FROM dc_outbox")==1,
                "native close historical receipt replay after revocation has no new effect");
            check(Reject(()=>Apply(reopened,Sign(other,p),201)),"native close receipt replay still requires original signature");
        }
    }
}
