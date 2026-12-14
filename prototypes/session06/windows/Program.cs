using System.IO;
using System.Security.Cryptography;
using System.Text;
using System.Windows;
using System.Windows.Markup;
using System.Windows.Media;
using System.Windows.Media.Imaging;
using Microsoft.Data.Sqlite;

// Isolated architecture probe, synthetic data only; never ship this as ERP.
internal static class Program
{
    [STAThread]
    public static int Main()
    {
        string dir = Path.Combine(Path.GetTempPath(), "kuyumcu-06-" + Guid.NewGuid());
        Directory.CreateDirectory(dir);
        try
        {
            Check(OperatingSystem.IsWindows(), "Windows runtime");
            var root = (FrameworkElement)XamlReader.Parse("<Border xmlns='http://schemas.microsoft.com/winfx/2006/xaml/presentation' Background='#182823' Width='320' Height='120'><TextBlock Foreground='#F6F3EC' Text='Kuyumcu WPF probe' Margin='20'/></Border>");
            root.Measure(new Size(320, 120)); root.Arrange(new Rect(0, 0, 320, 120)); root.UpdateLayout();
            var bitmap = new RenderTargetBitmap(320, 120, 96, 96, PixelFormats.Pbgra32);
            bitmap.Render(root);
            var pixels = new byte[320 * 120 * 4]; bitmap.CopyPixels(pixels, 320 * 4, 0);
            Check(pixels.Any(x => x != 0) && root.ActualWidth == 320, "WPF XAML layout and raster render");
            byte[] key = RandomNumberGenerator.GetBytes(32);
            byte[] protectedKey = ProtectedData.Protect(key, null, DataProtectionScope.CurrentUser);
            var restored = ProtectedData.Unprotect(protectedKey, null, DataProtectionScope.CurrentUser);
            Check(CryptographicOperations.FixedTimeEquals(key, restored), "DPAPI current-user roundtrip");
            var pass = Convert.ToHexString(restored);
            CryptographicOperations.ZeroMemory(key); CryptographicOperations.ZeroMemory(restored);
            SQLitePCL.Batteries_V2.Init();
            var db = Path.Combine(dir, "probe.db");
            var cs = new SqliteConnectionStringBuilder { DataSource = db, Password = pass, Pooling = false };
            using (var c = new SqliteConnection(cs.ToString()))
            {
                c.Open();
                Check(!string.IsNullOrWhiteSpace(Convert.ToString(Scalar(c, "PRAGMA cipher_version;"))), "SQLCipher native provider loaded");
                Exec(c, "CREATE TABLE stock(id INTEGER PRIMARY KEY,remaining INTEGER NOT NULL CHECK(remaining>=0)); INSERT INTO stock VALUES(1,1); CREATE TABLE events(id TEXT PRIMARY KEY,hash TEXT NOT NULL);");
                Check(Post(c,"op1","hash-a",false) == "committed", "local stock and journal atomic post");
                Check(Post(c,"op1","hash-a",false) == "duplicate", "duplicate is idempotent");
                Check(Post(c,"op1","hash-b",false) == "conflict", "duplicate different payload rejected");
                Check(Post(c,"op2","hash-a",false) == "no-stock", "second sale denied");
                Check(Post(c,"op3","hash-a",true) == "expired", "expired grant denied");
                Check(Convert.ToInt64(Scalar(c,"SELECT remaining FROM stock"))==0 && Convert.ToInt64(Scalar(c,"SELECT COUNT(*) FROM events"))==1,"local balance and event count");
                SourceMigrationProbe.Run(c, Check);
                DynamicCloseProbe.Run(c, cs.ToString(), Check);
            }
            var header = File.ReadAllBytes(db).Take(16).ToArray();
            Check(!header.SequenceEqual(Encoding.ASCII.GetBytes("SQLite format 3\0")), "encrypted database header");
            var bad = new SqliteConnectionStringBuilder { DataSource = db, Password = "wrong-" + Guid.NewGuid(), Pooling = false };
            bool denied = false;
            try { using var c = new SqliteConnection(bad.ToString()); c.Open(); Scalar(c,"SELECT COUNT(*) FROM events"); }
            catch (SqliteException) { denied = true; }
            Check(denied,"wrong key rejected");
            using (var c = new SqliteConnection(cs.ToString())) { c.Open(); Check(Convert.ToInt64(Scalar(c,"SELECT COUNT(*) FROM events"))==1,"correct key reopen"); }
            Check(10m*916m/1000m==9.16m && (9.16m+0.50m)*6000m==57960m && 12m*585m/1000m-6.95m==0.07m, "V01/V04 decimal vectors");
            // Synthetic asymmetric lease signature: no production trust root or clock claims.
            using var signer = ECDsa.Create(ECCurve.NamedCurves.nistP256);
            using var verifier = ECDsa.Create();
            verifier.ImportSubjectPublicKeyInfo(signer.ExportSubjectPublicKeyInfo(),out _);
            var expiry = DateTimeOffset.UtcNow.AddMinutes(5).ToUnixTimeSeconds();
            var lease = Encoding.UTF8.GetBytes("tenant-1|device-1|epoch-1|allocation-1|" + expiry);
            var signature = signer.SignData(lease,HashAlgorithmName.SHA256);
            Check(verifier.VerifyData(lease,signature,HashAlgorithmName.SHA256), "signed lease verified with public key");
            var forged = Encoding.UTF8.GetBytes("tenant-2|device-1|epoch-1|allocation-1|" + expiry);
            Check(!verifier.VerifyData(forged,signature,HashAlgorithmName.SHA256), "changed tenant lease denied");
            Check(expiry > DateTimeOffset.UtcNow.ToUnixTimeSeconds() && expiry <= DateTimeOffset.UtcNow.AddMinutes(6).ToUnixTimeSeconds(), "lease expiry bounded in fixture");
            var backup = Path.Combine(dir,"backup.db");
            var digest = SHA256.HashData(File.ReadAllBytes(db));
            File.Copy(db,backup);
            Check(CryptographicOperations.FixedTimeEquals(digest,SHA256.HashData(File.ReadAllBytes(backup))),"closed encrypted backup digest");
            var recovered = Path.Combine(dir,"recovered.db");
            File.Copy(backup,recovered);
            var rc = new SqliteConnectionStringBuilder { DataSource = recovered, Password = pass, Pooling = false };
            using(var c = new SqliteConnection(rc.ToString())) {
                c.Open();
                Check(Convert.ToInt64(Scalar(c,"SELECT remaining FROM stock"))==0 && Convert.ToInt64(Scalar(c,"SELECT COUNT(*) FROM events"))==1,"restored encrypted stock and journal");
                Check(Post(c,"op1","hash-a",false)=="duplicate","restored event replay idempotent");
                Check(Post(c,"op1","hash-b",false)=="conflict","restored conflicting event denied");
            }
            var damaged = File.ReadAllBytes(backup); damaged[0] ^= 1;
            Check(!CryptographicOperations.FixedTimeEquals(digest,SHA256.HashData(damaged)),"tampered backup digest denied");
            OfflineClockAndCloseProbe();
            Console.WriteLine("06 Windows isolated proof passed; no installer signature, device or production acceptance.");
            return 0;
        }
        catch (Exception ex) { Console.Error.WriteLine(ex.GetType().Name + ": " + ex.Message); return 1; }
        finally { try { Directory.Delete(dir,true); } catch { } }
    }

    // In-process monotonic anchor only. Reboot/process restart must reacquire online authorization.
    static void OfflineClockAndCloseProbe()
    {
        var wall = DateTimeOffset.UtcNow;
        var anchor = System.Diagnostics.Stopwatch.GetTimestamp();
        var boot = Guid.NewGuid();
        long epoch = 7;
        bool ClockAllowed(DateTimeOffset observed,Guid session,long tokenEpoch,bool revoked)
        {
            if(session!=boot || tokenEpoch!=epoch || revoked) return false;
            var elapsed=System.Diagnostics.Stopwatch.GetElapsedTime(anchor);
            if(elapsed<TimeSpan.Zero || elapsed>=TimeSpan.FromMinutes(5))return false;
            return (observed-(wall+elapsed)).Duration()<=TimeSpan.FromSeconds(5);
        }
        Check(ClockAllowed(DateTimeOffset.UtcNow,boot,7,false),"real monotonic anchor allows current session");
        Check(!ClockAllowed(wall.AddMinutes(-10),boot,7,false),"wall clock rollback denied");
        Check(!ClockAllowed(wall.AddMinutes(10),boot,7,false),"wall clock forward jump denied");
        Check(!ClockAllowed(DateTimeOffset.UtcNow,Guid.NewGuid(),7,false),"new process session requires online renewal");
        Check(!ClockAllowed(DateTimeOffset.UtcNow,boot,6,false),"stale lease epoch denied");
        Check(!ClockAllowed(DateTimeOffset.UtcNow,boot,7,true),"locally observed revocation denied");
        using var device=ECDsa.Create(ECCurve.NamedCurves.nistP256);
        using var key=ECDsa.Create();
        key.ImportSubjectPublicKeyInfo(device.ExportSubjectPublicKeyInfo(),out _);
        using var wrong=ECDsa.Create(ECCurve.NamedCurves.nistP256);
        var close=Encoding.UTF8.GetBytes("tenant-A|device-D|allocation-L|epoch-7|seq-2|remaining-1");
        var sig=device.SignData(close,HashAlgorithmName.SHA256);
        bool CloseAllowed(byte[] data,byte[] proof,int acknowledged,int last,bool revoked)
            => acknowledged==last && last==2 && !revoked &&
               data.SequenceEqual(close) && key.VerifyData(data,proof,HashAlgorithmName.SHA256);
        Check(CloseAllowed(close,sig,2,2,false),"device signed close verifies at reconciled cursor");
        Check(!CloseAllowed(close,sig,1,2,false),"close before contiguous acknowledgement denied");
        Check(!CloseAllowed(close,wrong.SignData(close,HashAlgorithmName.SHA256),2,2,false),"foreign device close signature denied");
        Check(!CloseAllowed(Encoding.UTF8.GetBytes("altered"),sig,2,2,false),"tampered close denied");
        Check(!CloseAllowed(close,sig,2,2,true),"revoked fixture close requires supervised reconciliation");
        // No actual stock release here: atomic server-side release after receipt verification remains required.
    }

    static void Check(bool value,string label) { if(!value) throw new InvalidOperationException(label); Console.WriteLine("PASS " + label); }
    static object? Scalar(SqliteConnection c,string sql) { using var cmd=c.CreateCommand();cmd.CommandText=sql;return cmd.ExecuteScalar(); }
    static void Exec(SqliteConnection c,string sql) { using var cmd=c.CreateCommand();cmd.CommandText=sql;cmd.ExecuteNonQuery(); }
    static string Post(SqliteConnection c,string id,string hash,bool expired)
    {
        if(expired)return "expired";
        using var tx=c.BeginTransaction();
        using var q=c.CreateCommand();q.Transaction=tx;q.CommandText="SELECT hash FROM events WHERE id=$id";q.Parameters.AddWithValue("$id",id);
        var prev=q.ExecuteScalar();
        if(prev is string old){tx.Rollback();return old==hash?"duplicate":"conflict";}
        using var u=c.CreateCommand();u.Transaction=tx;u.CommandText="UPDATE stock SET remaining=remaining-1 WHERE id=1 AND remaining>=1";
        if(u.ExecuteNonQuery()!=1){tx.Rollback();return "no-stock";}
        using var e=c.CreateCommand();e.Transaction=tx;e.CommandText="INSERT INTO events(id,hash) VALUES($id,$hash)";e.Parameters.AddWithValue("$id",id);e.Parameters.AddWithValue("$hash",hash);e.ExecuteNonQuery();
        tx.Commit();return "committed";
    }
}
