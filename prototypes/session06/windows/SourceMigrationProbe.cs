using System.Globalization;
using System.Security.Cryptography;
using System.Text;
using System.Text.Json;
using System.Text.RegularExpressions;
using Microsoft.Data.Sqlite;

// Session 06 design proof, not a migration product, device driver, payment adapter or Hub.
// Every issuer/key/source/record is disposable and synthetic. No network or hardware I/O.
internal static class SourceMigrationProbe
{
    internal sealed record Context(string Tenant, string App, string Actor, string Device, long Epoch);
    internal sealed record Route(string Path, string StockWriter, string Client, string Scope, string Via);
    internal sealed record SourceGrant(string Purpose, Context Context, string Sector, string Source,
        string Product, string Version, string Capability, string Scope, string Access, long Expires);
    internal sealed record Approval(string Purpose, Context Context, string Batch, string Digest, long Expires);
    internal sealed record SourceClose(string Purpose, string Tenant, string Source, long Epoch,
        string Batch, string Digest, int LastSequence, string Totals, int OpenEffects);
    internal sealed record Cutover(string Purpose, Context Context, string Batch, string Receipt,
        string From, string To, long Expires);
    internal sealed record PairGrant(string Purpose, Context Context, string Equipment, string Kind,
        string Scope, long DeviceEpoch, string Nonce, long Expires);
    internal sealed record FiscalReceipt(string Purpose, Context Context, string Equipment, long DeviceEpoch,
        string Request, string PayloadHash, int Attempt, long Sequence, string Outcome, long ObservedAt);
    internal sealed record Proof<T>(T Body, byte[] Signature);
    internal sealed record Mapping(string Revision, string Id, string Name, string Quantity, string Unit,
        string PrivateNote, string ArchiveRef);
    internal sealed record Input(string Batch, Mapping Mapping, IReadOnlyList<SortedDictionary<string, string>> Rows);
    internal sealed record Row(string SourceId, string Name, string Quantity, string Unit,
        string PrivateNote, string ArchiveRef);
    internal sealed record Stage(int Sequence, Row Row, bool Valid, string Reason);
    internal sealed record PreviewBinding(Context Context, SourceGrant Grant, Route Route, string Batch,
        string MappingHash, string InputHash, string ManifestHash);
    internal sealed record Preview(string Batch, string Digest, int Total, int Accepted, int Quarantined,
        string Totals, string State);
    internal sealed class Rejected(string reason) : Exception(reason);
    internal sealed class SimulatedInterruption : Exception;

    static byte[] Bytes<T>(T value) => JsonSerializer.SerializeToUtf8Bytes(value);
    static string Hash<T>(T value) => Convert.ToHexString(SHA256.HashData(Bytes(value)));
    static Proof<T> Sign<T>(ECDsa key, T body) => new(body, key.SignData(Bytes(body), HashAlgorithmName.SHA256));
    static bool Verified<T>(ECDsa key, Proof<T> proof)
    {
        try { return key.VerifyData(Bytes(proof.Body), proof.Signature, HashAlgorithmName.SHA256); }
        catch (CryptographicException) { return false; }
    }
    static ECDsa PublicKey(ECDsa signer)
    {
        var key = ECDsa.Create();
        key.ImportSubjectPublicKeyInfo(signer.ExportSubjectPublicKeyInfo(), out _);
        return key;
    }
    static void Require(bool condition, string reason) { if (!condition) throw new Rejected(reason); }
    static bool Denied(Action action)
    {
        try { action(); return false; }
        catch (Rejected) { return true; }
    }
    static bool SafeId(string value) => Regex.IsMatch(value, "\\A[A-Za-z0-9][A-Za-z0-9_.:-]{0,63}\\z", RegexOptions.CultureInvariant);
    static bool SafeText(string value, int limit, bool required)
        => (!required || !string.IsNullOrWhiteSpace(value)) && value.Length <= limit &&
           !value.Any(c => char.IsControl(c) || c is '<' or '>') &&
           (value.TrimStart().Length == 0 || !"=+-@".Contains(value.TrimStart()[0]));
    static bool Quantity(string value, string unit, out decimal quantity)
    {
        quantity = 0;
        return Regex.IsMatch(value, "\\A(0|[1-9][0-9]{0,15})(\\.[0-9]{1,8})?\\z", RegexOptions.CultureInvariant) &&
            decimal.TryParse(value, NumberStyles.AllowDecimalPoint, CultureInfo.InvariantCulture, out quantity) &&
            quantity > 0 && unit is "g" or "has_g" or "adet" && (unit != "adet" || quantity == decimal.Truncate(quantity));
    }
    static string Fixed(decimal value) => value.ToString("0.00000000", CultureInfo.InvariantCulture);
    static string Totals(IEnumerable<Row> rows)
    {
        var totals = new SortedDictionary<string, string>(StringComparer.Ordinal);
        foreach (var group in rows.GroupBy(x => x.Unit))
            totals[group.Key] = Fixed(group.Sum(x => decimal.Parse(x.Quantity, CultureInfo.InvariantCulture)));
        return JsonSerializer.Serialize(totals);
    }
    static bool RouteAllowed(Route route) => route.Via == "kodpazar" && route.Path switch
    {
        "own_erp" => route.StockWriter == "kuyumcu_erp" && route.Client == "windows" && route.Scope == "private_local",
        "web" => route.StockWriter == "kodpazar_stock" && route.Client == "web" && route.Scope == "integration_projection",
        "external_erp" => route.StockWriter == "source_erp" && route.Client == "external" && route.Scope == "integration_projection",
        _ => false
    };

    sealed class Store(SqliteConnection db, Context profile, ECDsa sourceKey, ECDsa ownerKey, ECDsa fiscalKey, long now)
    {
        SqliteCommand Command(string sql, SqliteTransaction? tx, params (string, object?)[] args)
        {
            var command = db.CreateCommand(); command.CommandText = sql; command.Transaction = tx;
            foreach (var (name, value) in args) command.Parameters.AddWithValue(name, value ?? DBNull.Value);
            return command;
        }
        internal object? Scalar(string sql, params (string, object?)[] args)
        { using var command = Command(sql, null, args); return command.ExecuteScalar(); }
        internal int Execute(string sql, params (string, object?)[] args)
        { using var command = Command(sql, null, args); return command.ExecuteNonQuery(); }
        object? ScalarTx(string sql, SqliteTransaction tx, params (string, object?)[] args)
        { using var command = Command(sql, tx, args); return command.ExecuteScalar(); }
        int ExecuteTx(string sql, SqliteTransaction tx, params (string, object?)[] args)
        { using var command = Command(sql, tx, args); return command.ExecuteNonQuery(); }
        internal void Initialize(SourceGrant grant)
        {
            Execute("""
                PRAGMA foreign_keys=ON;
                CREATE TABLE k06_profile(tenant TEXT PRIMARY KEY,app TEXT NOT NULL,actor TEXT NOT NULL,
                  device TEXT NOT NULL,epoch INTEGER NOT NULL,source TEXT NOT NULL,version TEXT NOT NULL);
                CREATE TABLE k06_batch(tenant TEXT NOT NULL,id TEXT NOT NULL,source TEXT NOT NULL,version TEXT NOT NULL,
                  digest TEXT NOT NULL,binding TEXT NOT NULL,state TEXT NOT NULL,total INTEGER NOT NULL,accepted INTEGER NOT NULL,
                  quarantined INTEGER NOT NULL,totals TEXT NOT NULL,checkpoint INTEGER NOT NULL DEFAULT 0,
                  approval TEXT,signature BLOB,PRIMARY KEY(tenant,id),CHECK(total=accepted+quarantined),
                  CHECK(checkpoint>=0 AND checkpoint<=total),FOREIGN KEY(tenant) REFERENCES k06_profile(tenant));
                CREATE TABLE k06_stage(tenant TEXT NOT NULL,batch TEXT NOT NULL,seq INTEGER NOT NULL,
                  source_id TEXT NOT NULL,row_json TEXT NOT NULL,row_hash TEXT NOT NULL,valid INTEGER NOT NULL,
                  reason TEXT NOT NULL,PRIMARY KEY(tenant,batch,seq),
                  FOREIGN KEY(tenant,batch) REFERENCES k06_batch(tenant,id));
                CREATE TABLE k06_history(tenant TEXT NOT NULL,source TEXT NOT NULL,source_id TEXT NOT NULL,
                  row_json TEXT NOT NULL,row_hash TEXT NOT NULL,PRIMARY KEY(tenant,source,source_id));
                CREATE TRIGGER k06_history_no_update BEFORE UPDATE ON k06_history BEGIN
                  SELECT RAISE(ABORT,'historical source record is immutable'); END;
                CREATE TRIGGER k06_history_no_delete BEFORE DELETE ON k06_history BEGIN
                  SELECT RAISE(ABORT,'historical source record is immutable'); END;
                CREATE TABLE k06_audit(tenant TEXT NOT NULL,batch TEXT NOT NULL,seq INTEGER NOT NULL,
                  action TEXT NOT NULL,digest TEXT NOT NULL,PRIMARY KEY(tenant,batch,seq,action));
                CREATE TABLE k06_authority(tenant TEXT PRIMARY KEY,writer TEXT NOT NULL,state TEXT NOT NULL,
                  epoch INTEGER NOT NULL,batch TEXT,receipt TEXT,cutover_hash TEXT);
                CREATE TABLE k06_pair(tenant TEXT NOT NULL,equipment TEXT NOT NULL,device TEXT NOT NULL,
                  kind TEXT NOT NULL,scope TEXT NOT NULL,epoch INTEGER NOT NULL,nonce TEXT NOT NULL UNIQUE,
                  state TEXT NOT NULL,PRIMARY KEY(tenant,equipment));
                CREATE TABLE k06_fiscal(tenant TEXT NOT NULL,request TEXT NOT NULL,device TEXT NOT NULL,
                  equipment TEXT NOT NULL,epoch INTEGER NOT NULL,payload_hash TEXT NOT NULL,
                  state TEXT NOT NULL,attempt INTEGER NOT NULL DEFAULT 1,retry_used INTEGER NOT NULL DEFAULT 0,
                  last_sequence INTEGER NOT NULL DEFAULT 0,receipt_hash TEXT,receipt_json TEXT,receipt_signature BLOB,
                  PRIMARY KEY(tenant,request),CHECK(retry_used IN (0,1)),CHECK(attempt IN (1,2)));
                """);
            Execute("INSERT INTO k06_profile VALUES($t,$a,$o,$d,$e,$s,$v)", ("$t", profile.Tenant),
                ("$a", profile.App), ("$o", profile.Actor), ("$d", profile.Device), ("$e", profile.Epoch),
                ("$s", grant.Source), ("$v", grant.Version));
            Execute("INSERT INTO k06_authority(tenant,writer,state,epoch) VALUES($t,'source_erp','active',1)", ("$t", profile.Tenant));
        }
        void Current(Context actor)
        {
            Require(actor == profile && actor.App == "kuyumcu", "private profile denied");
            Require(Convert.ToInt64(Scalar("SELECT COUNT(*) FROM k06_profile WHERE tenant=$t AND app=$a AND actor=$o AND device=$d AND epoch=$e",
                ("$t", actor.Tenant), ("$a", actor.App), ("$o", actor.Actor), ("$d", actor.Device), ("$e", actor.Epoch))) == 1,
                "revoked or stale profile");
        }
        internal void Authorize(Context actor, Route route, Proof<SourceGrant> proof)
        {
            Current(actor); var grant = proof.Body;
            Require(RouteAllowed(route), "source route denied");
            Require(Verified(sourceKey, proof) && grant.Purpose == "source-read" && grant.Context == actor &&
                grant.Sector == "jewelry" && grant.Scope == "private_local" && route.Path == "own_erp" &&
                grant.Expires > now && grant.Expires <= now + 600 && grant.Access == "read_only" &&
                grant.Capability is "file_migration" or "api_migration" or "database_migration" &&
                SafeId(grant.Source) && SafeText(grant.Product, 100, true) && SafeId(grant.Version), "source permission denied");
            Require(Convert.ToInt64(Scalar("SELECT COUNT(*) FROM k06_profile WHERE tenant=$t AND source=$s AND version=$v",
                ("$t", actor.Tenant), ("$s", grant.Source), ("$v", grant.Version))) == 1, "source version changed");
        }
        internal Preview Get(Context actor, string id)
        {
            Current(actor);
            using var command = Command("SELECT digest,total,accepted,quarantined,totals,state FROM k06_batch WHERE tenant=$t AND id=$i", null,
                ("$t", actor.Tenant), ("$i", id));
            using var reader = command.ExecuteReader(); Require(reader.Read(), "batch unavailable");
            return new(id, reader.GetString(0), reader.GetInt32(1), reader.GetInt32(2), reader.GetInt32(3), reader.GetString(4), reader.GetString(5));
        }
        internal Preview Preview(Context actor, Route route, Proof<SourceGrant> proof, Input input)
        {
            Authorize(actor, route, proof);
            Require(SafeId(input.Batch) && SafeId(input.Mapping.Revision) && input.Rows.Count is > 0 and <= 32,
                "bounded batch required");
            var map = input.Mapping;
            var columns = new[] { map.Id, map.Name, map.Quantity, map.Unit, map.PrivateNote, map.ArchiveRef };
            Require(columns.All(SafeId) && columns.Distinct(StringComparer.Ordinal).Count() == 6, "mapping is incomplete or ambiguous");
            string[] forbidden = ["password", "secret", "token", "api_key", "access_key", "pan", "cvv", "card_number"];
            Require(!columns.Any(x => forbidden.Any(f => x.Contains(f, StringComparison.OrdinalIgnoreCase))), "secret column denied");
            Require(Bytes(input).Length <= 32768, "bounded input exceeded");
            var prepared = new List<Stage>();
            var ids = new HashSet<string>(StringComparer.Ordinal);
            foreach (var raw in input.Rows)
            {
                // Unknown, missing and forbidden fields are rejected as a batch. Never silently drop a source column.
                Require(raw.Count == 6 && columns.All(raw.ContainsKey) && raw.Keys.All(columns.Contains), "source schema or secret column denied");
                var row = new Row(raw[map.Id], raw[map.Name], raw[map.Quantity], raw[map.Unit], raw[map.PrivateNote], raw[map.ArchiveRef]);
                bool numeric = Quantity(row.Quantity, row.Unit, out var quantity);
                bool valid = SafeId(row.SourceId) && ids.Add(row.SourceId) && SafeText(row.Name, 160, true) && numeric &&
                    SafeText(row.PrivateNote, 256, false) && SafeText(row.ArchiveRef, 120, false);
                prepared.Add(new(prepared.Count + 1, numeric ? row with { Quantity = Fixed(quantity) } : row, valid,
                    valid ? "" : "invalid_or_duplicate_record"));
            }
            var binding = new PreviewBinding(actor, proof.Body, route, input.Batch, Hash(map), Hash(input), Hash(prepared));
            var digest = Hash(binding);
            var existing = Scalar("SELECT digest FROM k06_batch WHERE tenant=$t AND id=$i", ("$t", actor.Tenant), ("$i", input.Batch));
            if (existing is string prior) { Require(prior == digest, "batch identity conflict"); return Get(actor, input.Batch); }
            int accepted = prepared.Count(x => x.Valid);
            string totals = Totals(prepared.Where(x => x.Valid).Select(x => x.Row));
            using var tx = db.BeginTransaction();
            ExecuteTx("INSERT INTO k06_batch(tenant,id,source,version,digest,binding,state,total,accepted,quarantined,totals) VALUES($t,$i,$s,$v,$h,$c,'preview',$n,$a,$q,$z)", tx,
                ("$t", actor.Tenant), ("$i", input.Batch), ("$s", proof.Body.Source), ("$v", proof.Body.Version), ("$h", digest),
                ("$c", JsonSerializer.Serialize(binding)),
                ("$n", prepared.Count), ("$a", accepted), ("$q", prepared.Count - accepted), ("$z", totals));
            for (int i = 0; i < prepared.Count; i++)
                ExecuteTx("INSERT INTO k06_stage VALUES($t,$b,$n,$i,$r,$h,$v,$e)", tx, ("$t", actor.Tenant), ("$b", input.Batch),
                    ("$n", i + 1), ("$i", prepared[i].Row.SourceId), ("$r", JsonSerializer.Serialize(prepared[i].Row)),
                    ("$h", Hash(prepared[i].Row)), ("$v", prepared[i].Valid ? 1 : 0), ("$e", prepared[i].Reason));
            tx.Commit(); return Get(actor, input.Batch);
        }
        internal void Approve(Context actor, Route route, Proof<SourceGrant> source, Proof<Approval> approval)
        {
            Authorize(actor, route, source);
            var body = approval.Body; var batch = Get(actor, body.Batch);
            Require(Verified(ownerKey, approval) && body.Purpose == "approve-import" && body.Context == actor &&
                body.Expires > now && body.Expires <= now + 600 && body.Digest == batch.Digest && batch.Quarantined == 0 &&
                batch.State == "preview", "import approval denied");
            Execute("UPDATE k06_batch SET state='approved',approval=$a,signature=$s WHERE tenant=$t AND id=$i",
                ("$a", JsonSerializer.Serialize(body)), ("$s", approval.Signature), ("$t", actor.Tenant), ("$i", body.Batch));
        }
        internal string Apply(Context actor, Route route, Proof<SourceGrant> source, string id, int pageSize, int failAfter = 0)
        {
            Authorize(actor, route, source); Require(pageSize is > 0 and <= 16, "bounded page required");
            using var tx = db.BeginTransaction();
            string digest, state, version; int checkpoint, total, quarantined; Approval approval; PreviewBinding binding; byte[] signature;
            using (var command = Command("SELECT digest,state,version,checkpoint,total,quarantined,approval,signature,binding FROM k06_batch WHERE tenant=$t AND id=$i", tx,
                ("$t", actor.Tenant), ("$i", id)))
            using (var reader = command.ExecuteReader())
            {
                Require(reader.Read() && !reader.IsDBNull(6) && !reader.IsDBNull(7), "missing import approval");
                digest = reader.GetString(0); state = reader.GetString(1); version = reader.GetString(2); checkpoint = reader.GetInt32(3);
                total = reader.GetInt32(4); quarantined = reader.GetInt32(5);
                approval = JsonSerializer.Deserialize<Approval>(reader.GetString(6))!; signature = (byte[])reader[7];
                binding = JsonSerializer.Deserialize<PreviewBinding>(reader.GetString(8))!;
            }
            Require(version == source.Body.Version && quarantined == 0 && state is "approved" or "importing" or "complete" &&
                approval.Context == actor && approval.Batch == id && approval.Digest == digest && approval.Purpose == "approve-import" &&
                approval.Expires > now && Verified(ownerKey, new Proof<Approval>(approval, signature)), "stale import approval");
            Require(binding.Context == actor && binding.Grant == source.Body && binding.Route == route && binding.Batch == id && Hash(binding) == digest,
                "preview binding integrity failure");
            // Revalidate the complete bounded manifest, not just a row hash that could be replaced alongside its row.
            var manifest = new List<Stage>();
            using (var command = Command("SELECT seq,source_id,row_json,row_hash,valid,reason FROM k06_stage WHERE tenant=$t AND batch=$b ORDER BY seq LIMIT 33", tx,
                ("$t", actor.Tenant), ("$b", id)))
            using (var reader = command.ExecuteReader())
                while (reader.Read())
                {
                    var row = JsonSerializer.Deserialize<Row>(reader.GetString(2))!;
                    Require(row.SourceId == reader.GetString(1) && Hash(row) == reader.GetString(3), "stage row integrity failure");
                    manifest.Add(new(reader.GetInt32(0), row, reader.GetInt32(4) == 1, reader.GetString(5)));
                }
            Require(manifest.Count is > 0 and <= 32 && manifest.Count == total && manifest.All(x => x.Valid) &&
                Hash(manifest) == binding.ManifestHash, "approved manifest changed");
            Require(Convert.ToInt64(ScalarTx("SELECT COUNT(*) FROM k06_profile WHERE tenant=$t AND epoch=$e AND source=$s AND version=$v", tx,
                ("$t", actor.Tenant), ("$e", actor.Epoch), ("$s", source.Body.Source), ("$v", source.Body.Version))) == 1,
                "profile changed before import transaction");
            if (state == "complete") { tx.Rollback(); return "duplicate"; }
            var rows = new List<(int Sequence, string Id, string Json, string Hash)>();
            using (var command = Command("SELECT seq,source_id,row_json,row_hash FROM k06_stage WHERE tenant=$t AND batch=$b AND seq>$q AND valid=1 ORDER BY seq LIMIT $n", tx,
                ("$t", actor.Tenant), ("$b", id), ("$q", checkpoint), ("$n", pageSize)))
            using (var reader = command.ExecuteReader())
                while (reader.Read()) rows.Add((reader.GetInt32(0), reader.GetString(1), reader.GetString(2), reader.GetString(3)));
            Require(rows.Count > 0, "missing checkpoint rows");
            int applied = 0;
            foreach (var row in rows)
            {
                Require(row.Sequence == checkpoint + 1 && Hash(JsonSerializer.Deserialize<Row>(row.Json)!) == row.Hash, "stage integrity failure");
                var prior = ScalarTx("SELECT row_hash FROM k06_history WHERE tenant=$t AND source=$s AND source_id=$i", tx,
                    ("$t", actor.Tenant), ("$s", source.Body.Source), ("$i", row.Id));
                if (prior is string old) Require(old == row.Hash, "immutable source identity conflict");
                else ExecuteTx("INSERT INTO k06_history VALUES($t,$s,$i,$j,$h)", tx,
                    ("$t", actor.Tenant), ("$s", source.Body.Source), ("$i", row.Id), ("$j", row.Json), ("$h", row.Hash));
                checkpoint = row.Sequence; applied++;
                if (failAfter != 0 && applied == failAfter) throw new SimulatedInterruption();
            }
            state = checkpoint == total ? "complete" : "importing";
            ExecuteTx("UPDATE k06_batch SET checkpoint=$q,state=$s WHERE tenant=$t AND id=$i", tx,
                ("$q", checkpoint), ("$s", state), ("$t", actor.Tenant), ("$i", id));
            ExecuteTx("INSERT INTO k06_audit VALUES($t,$b,$q,'history_checkpoint',$h)", tx,
                ("$t", actor.Tenant), ("$b", id), ("$q", checkpoint), ("$h", digest));
            tx.Commit(); return state;
        }
        internal string Reconcile(Context actor, string id)
        {
            var batch = Get(actor, id); Require(batch.State == "complete" && batch.Quarantined == 0, "incomplete reconciliation");
            using var tx = db.BeginTransaction();
            var binding = JsonSerializer.Deserialize<PreviewBinding>(Convert.ToString(ScalarTx(
                "SELECT binding FROM k06_batch WHERE tenant=$t AND id=$b", tx, ("$t", actor.Tenant), ("$b", id)))!)!;
            Require(binding.Context == actor && binding.Batch == id && Hash(binding) == batch.Digest &&
                Convert.ToInt64(ScalarTx("SELECT COUNT(*) FROM k06_profile WHERE tenant=$t AND epoch=$e AND source=$s AND version=$v", tx,
                    ("$t", actor.Tenant), ("$e", actor.Epoch), ("$s", binding.Grant.Source), ("$v", binding.Grant.Version))) == 1,
                "reconciliation source context changed");
            var manifest = new List<Stage>();
            using (var command = Command("SELECT seq,row_json,valid,reason FROM k06_stage WHERE tenant=$t AND batch=$b ORDER BY seq LIMIT 33", tx,
                ("$t", actor.Tenant), ("$b", id)))
            using (var reader = command.ExecuteReader()) while (reader.Read())
                manifest.Add(new(reader.GetInt32(0), JsonSerializer.Deserialize<Row>(reader.GetString(1))!, reader.GetInt32(2) == 1, reader.GetString(3)));
            Require(Hash(manifest) == binding.ManifestHash && manifest.Count == batch.Total, "reconciliation manifest changed");
            var rows = new List<Row>();
            using (var command = Command("SELECT h.row_json FROM k06_stage s JOIN k06_batch b ON b.tenant=s.tenant AND b.id=s.batch JOIN k06_history h ON h.tenant=s.tenant AND h.source=b.source AND h.source_id=s.source_id AND h.row_hash=s.row_hash WHERE s.tenant=$t AND s.batch=$b ORDER BY s.seq", tx,
                ("$t", actor.Tenant), ("$b", id)))
            using (var reader = command.ExecuteReader()) while (reader.Read()) rows.Add(JsonSerializer.Deserialize<Row>(reader.GetString(0))!);
            Require(rows.Count == batch.Total && Totals(rows) == batch.Totals, "count or unit reconciliation mismatch");
            tx.Commit();
            return Hash(new { batch.Digest, batch.Total, batch.Totals });
        }
        internal string HubStatus(Context actor, string id)
        {
            var batch = Get(actor, id);
            // Explicit minimal status projection; never serialize rows, source IDs, private notes or archive documents.
            return JsonSerializer.Serialize(new { app = actor.App, batch = batch.Batch, state = batch.State,
                total = batch.Total, accepted = batch.Accepted, quarantined = batch.Quarantined });
        }
        internal bool CanWrite(string writer, long epoch) => Convert.ToInt64(Scalar(
            "SELECT COUNT(*) FROM k06_authority WHERE tenant=$t AND writer=$w AND epoch=$e AND state='active'",
            ("$t", profile.Tenant), ("$w", writer), ("$e", epoch))) == 1;
        internal void Freeze(Context actor, Proof<Approval> approval)
        {
            Current(actor); var body = approval.Body; var batch = Get(actor, body.Batch);
            Require(Verified(ownerKey, approval) && body.Purpose == "freeze-source" && body.Context == actor &&
                body.Digest == batch.Digest && body.Expires > now && body.Expires <= now + 600, "freeze approval denied");
            Reconcile(actor, body.Batch);
            Require(Execute("UPDATE k06_authority SET state='frozen',batch=$b WHERE tenant=$t AND state='active' AND writer='source_erp' AND epoch=$e",
                ("$b", body.Batch), ("$t", actor.Tenant), ("$e", actor.Epoch)) == 1, "source freeze conflict");
        }
        internal string AcceptClose(Context actor, Proof<SourceClose> proof)
        {
            Current(actor); var body = proof.Body; var batch = Get(actor, body.Batch);
            Require(Verified(sourceKey, proof) && body.Purpose == "source-closed" && body.Tenant == actor.Tenant &&
                body.Source == Convert.ToString(Scalar("SELECT source FROM k06_profile WHERE tenant=$t", ("$t", actor.Tenant))) &&
                body.Source == Convert.ToString(Scalar("SELECT source FROM k06_batch WHERE tenant=$t AND id=$b", ("$t", actor.Tenant), ("$b", body.Batch))) &&
                body.Epoch == actor.Epoch && body.Digest == batch.Digest && body.LastSequence == batch.Total &&
                body.Totals == batch.Totals && body.OpenEffects == 0, "source close evidence denied");
            Reconcile(actor, body.Batch); string receipt = Hash(body);
            Require(Execute("UPDATE k06_authority SET state='reconciled',receipt=$r WHERE tenant=$t AND batch=$b AND state='frozen' AND epoch=$e",
                ("$r", receipt), ("$t", actor.Tenant), ("$b", body.Batch), ("$e", actor.Epoch)) == 1, "close requires frozen source");
            return receipt;
        }
        internal string CutOver(Context actor, Proof<Cutover> proof)
        {
            Current(actor); var body = proof.Body;
            Require(Verified(ownerKey, proof) && body.Purpose == "cutover" && body.Context == actor && body.From == "source_erp" &&
                body.To == "kuyumcu_erp" && body.Expires > now && body.Expires <= now + 600, "cutover approval denied");
            using var tx = db.BeginTransaction(); string hash = Hash(body);
            if (Equals(ScalarTx("SELECT cutover_hash FROM k06_authority WHERE tenant=$t", tx, ("$t", actor.Tenant)), hash))
            { tx.Rollback(); return "duplicate"; }
            Require(ExecuteTx("UPDATE k06_authority SET state='active',writer=$to,epoch=epoch+1,cutover_hash=$h WHERE tenant=$t AND writer=$from AND epoch=$e AND state='reconciled' AND batch=$b AND receipt=$r", tx,
                ("$to", body.To), ("$h", hash), ("$t", actor.Tenant), ("$from", body.From), ("$e", actor.Epoch),
                ("$b", body.Batch), ("$r", body.Receipt)) == 1, "unreconciled cutover denied");
            tx.Commit(); return "transferred";
        }
        internal void Pair(Context actor, Route route, Proof<PairGrant> proof)
        {
            Current(actor); var body = proof.Body;
            Require(RouteAllowed(route) && route.Path == "own_erp" && Verified(ownerKey, proof) && body.Purpose == "pair-diagnostic" &&
                body.Context == actor && body.Scope == "diagnostic_only" && body.Kind is "scanner" or "scale" or "printer" or "fiscal" &&
                body.DeviceEpoch == 1 && SafeId(body.Equipment) && SafeId(body.Nonce) && body.Expires > now && body.Expires <= now + 600,
                "device pairing denied");
            Require(Scalar("SELECT state FROM k06_pair WHERE tenant=$t AND equipment=$d", ("$t", actor.Tenant), ("$d", body.Equipment)) == null,
                "paired or revoked identity requires separate reenrollment");
            Execute("INSERT INTO k06_pair VALUES($t,$a,$d,$k,$s,$e,$n,'paired')", ("$t", actor.Tenant), ("$a", body.Equipment),
                ("$d", actor.Device), ("$k", body.Kind), ("$s", body.Scope), ("$e", body.DeviceEpoch), ("$n", body.Nonce));
        }
        internal string Diagnostic(Context actor, string equipment, long epoch)
        {
            Current(actor);
            Require(Convert.ToInt64(Scalar("SELECT COUNT(*) FROM k06_pair WHERE tenant=$t AND equipment=$a AND device=$d AND epoch=$e AND scope='diagnostic_only' AND state='paired'",
                ("$t", actor.Tenant), ("$a", equipment), ("$d", actor.Device), ("$e", epoch))) == 1, "device unavailable or revoked");
            return "synthetic-ready-no-device-io";
        }
        internal void Revoke(Context actor, string equipment)
        {
            Current(actor);
            Require(Execute("UPDATE k06_pair SET state='revoked',epoch=epoch+1 WHERE tenant=$t AND equipment=$a AND device=$d AND state='paired'",
                ("$t", actor.Tenant), ("$a", equipment), ("$d", actor.Device)) == 1, "device revoke denied");
        }
        internal string BeginFiscal(Context actor, string equipment, long epoch, string request, string payloadHash)
        {
            Diagnostic(actor, equipment, epoch);
            Require(Equals(Scalar("SELECT kind FROM k06_pair WHERE tenant=$t AND equipment=$a", ("$t", actor.Tenant), ("$a", equipment)), "fiscal") &&
                SafeId(request) && Regex.IsMatch(payloadHash, "\\A[A-F0-9]{64}\\z", RegexOptions.CultureInvariant), "fiscal request scope denied");
            using var tx = db.BeginTransaction();
            var existing = ScalarTx("SELECT payload_hash FROM k06_fiscal WHERE tenant=$t AND request=$r", tx, ("$t", actor.Tenant), ("$r", request));
            if (existing is string prior)
            {
                Require(prior == payloadHash && Convert.ToInt64(ScalarTx("SELECT COUNT(*) FROM k06_fiscal WHERE tenant=$t AND request=$r AND equipment=$a AND device=$d AND epoch=$e", tx,
                    ("$t", actor.Tenant), ("$r", request), ("$a", equipment), ("$d", actor.Device), ("$e", epoch))) == 1, "fiscal request identity conflict");
                tx.Rollback(); return "duplicate";
            }
            ExecuteTx("INSERT INTO k06_fiscal(tenant,request,device,equipment,epoch,payload_hash,state) VALUES($t,$r,$d,$a,$e,$h,'unknown')", tx,
                ("$t", actor.Tenant), ("$r", request), ("$d", actor.Device), ("$a", equipment), ("$e", epoch), ("$h", payloadHash));
            tx.Commit(); return "recorded-without-payment-io";
        }
        internal string ObserveFiscal(Context actor, Proof<FiscalReceipt> proof)
        {
            Current(actor); var body = proof.Body; Diagnostic(actor, body.Equipment, body.DeviceEpoch);
            Require(Verified(fiscalKey, proof) && body.Purpose == "fiscal-status" && body.Context == actor &&
                body.Outcome is "unknown" or "pending" or "declined" or "confirmed" &&
                body.ObservedAt <= now && body.ObservedAt > now - 300 && body.Sequence > 0, "fiscal evidence denied");
            using var tx = db.BeginTransaction(); string state; int attempt; long sequence; string? receipt;
            using (var command = Command("SELECT state,attempt,last_sequence,receipt_hash FROM k06_fiscal WHERE tenant=$t AND request=$r AND device=$d AND equipment=$a AND epoch=$e AND payload_hash=$h", tx,
                ("$t", actor.Tenant), ("$r", body.Request), ("$d", actor.Device), ("$a", body.Equipment), ("$e", body.DeviceEpoch), ("$h", body.PayloadHash)))
            using (var reader = command.ExecuteReader())
            {
                Require(reader.Read(), "foreign fiscal receipt"); state = reader.GetString(0); attempt = reader.GetInt32(1);
                sequence = reader.GetInt64(2); receipt = reader.IsDBNull(3) ? null : reader.GetString(3);
            }
            Require(body.Attempt == attempt, "stale fiscal attempt"); string hash = Hash(body);
            if (receipt == hash) { tx.Rollback(); return "duplicate"; }
            Require(body.Sequence > sequence && (state != "confirmed" || body.Outcome == "confirmed") &&
                (state != "declined" || body.Outcome == "declined"), "fiscal regression denied");
            ExecuteTx("UPDATE k06_fiscal SET state=$s,last_sequence=$q,receipt_hash=$h,receipt_json=$j,receipt_signature=$p WHERE tenant=$t AND request=$r", tx,
                ("$s", body.Outcome), ("$q", body.Sequence), ("$h", hash), ("$j", JsonSerializer.Serialize(body)),
                ("$p", proof.Signature), ("$t", actor.Tenant), ("$r", body.Request));
            tx.Commit(); return body.Outcome;
        }
        internal string PlanRetry(Context actor, string request)
        {
            Current(actor); string equipment, payloadHash, hash; long epoch, sequence; int attempt; FiscalReceipt receipt; byte[] signature;
            using var tx = db.BeginTransaction();
            using (var command = Command("SELECT equipment,epoch,payload_hash,attempt,last_sequence,receipt_hash,receipt_json,receipt_signature FROM k06_fiscal WHERE tenant=$t AND request=$r AND state='declined' AND retry_used=0", tx,
                ("$t", actor.Tenant), ("$r", request)))
            using (var reader = command.ExecuteReader())
            {
                Require(reader.Read() && !reader.IsDBNull(5) && !reader.IsDBNull(6) && !reader.IsDBNull(7), "verified decline proof absent");
                equipment = reader.GetString(0); epoch = reader.GetInt64(1); payloadHash = reader.GetString(2);
                attempt = reader.GetInt32(3); sequence = reader.GetInt64(4); hash = reader.GetString(5);
                receipt = JsonSerializer.Deserialize<FiscalReceipt>(reader.GetString(6))!; signature = (byte[])reader[7];
            }
            Require(receipt.Context == actor && receipt.Purpose == "fiscal-status" && receipt.Request == request &&
                receipt.Equipment == equipment && receipt.DeviceEpoch == epoch && receipt.PayloadHash == payloadHash &&
                receipt.Attempt == attempt && receipt.Sequence == sequence && receipt.Outcome == "declined" &&
                receipt.ObservedAt <= now && receipt.ObservedAt > now - 300 && Hash(receipt) == hash &&
                Verified(fiscalKey, new Proof<FiscalReceipt>(receipt, signature)), "persisted fiscal proof invalid");
            Require(Convert.ToInt64(ScalarTx("SELECT COUNT(*) FROM k06_pair WHERE tenant=$t AND equipment=$a AND device=$d AND epoch=$e AND scope='diagnostic_only' AND state='paired'", tx,
                ("$t", actor.Tenant), ("$a", equipment), ("$d", actor.Device), ("$e", epoch))) == 1, "fiscal pairing revoked");
            Require(ExecuteTx("UPDATE k06_fiscal SET state='unknown',attempt=attempt+1,retry_used=1,last_sequence=0,receipt_hash=NULL,receipt_json=NULL,receipt_signature=NULL WHERE tenant=$t AND request=$r AND state='declined' AND receipt_hash=$h AND retry_used=0", tx,
                ("$t", actor.Tenant), ("$r", request), ("$h", hash)) == 1, "uncertain confirmed or repeated fiscal retry denied");
            tx.Commit();
            return "retry-plan-only-no-payment-io";
        }
    }

    internal static void Run(SqliteConnection db, Action<bool, string> check)
    {
        void Check(bool value, string label) => check(value, "06 source/device: " + label);
        long now = DateTimeOffset.UtcNow.ToUnixTimeSeconds();
        using var sourceSigner = ECDsa.Create(ECCurve.NamedCurves.nistP256);
        using var ownerSigner = ECDsa.Create(ECCurve.NamedCurves.nistP256);
        using var fiscalSigner = ECDsa.Create(ECCurve.NamedCurves.nistP256);
        using var foreignSigner = ECDsa.Create(ECCurve.NamedCurves.nistP256);
        using var sourceKey = PublicKey(sourceSigner);
        using var ownerKey = PublicKey(ownerSigner);
        using var fiscalKey = PublicKey(fiscalSigner);
        var actor = new Context("synthetic-tenant", "kuyumcu", "synthetic-owner", "synthetic-windows", 1);
        var route = new Route("own_erp", "kuyumcu_erp", "windows", "private_local", "kodpazar");
        var web = new Route("web", "kodpazar_stock", "web", "integration_projection", "kodpazar");
        var external = new Route("external_erp", "source_erp", "external", "integration_projection", "kodpazar");
        Check(RouteAllowed(route), "own ERP path declares the Windows stock authority");
        Check(RouteAllowed(web), "web integration path declares KodPazar stock authority");
        Check(RouteAllowed(external), "external ERP path retains source stock authority");
        Check(!RouteAllowed(web with { Scope = "private_local" }) && !RouteAllowed(web with { Client = "windows" }), "web path cannot become sector ERP or private storage");
        Check(!RouteAllowed(route with { Via = "direct" }) && !RouteAllowed(external with { StockWriter = "kuyumcu_erp" }), "Hub bypass and two stock owners denied");
        var grant = new SourceGrant("source-read", actor, "jewelry", "source-fixture", "Synthetic source export", "v1",
            "file_migration", "private_local", "read_only", now + 300);
        var permit = Sign(sourceSigner, grant);
        var store = new Store(db, actor, sourceKey, ownerKey, fiscalKey, now); store.Initialize(grant);
        store.Authorize(actor, route, permit);
        Check(true, "signed read-only source grant binds local owner device and version");
        Check(Denied(() => store.Authorize(actor, route, Sign(foreignSigner, grant))), "foreign source issuer denied");
        Check(Denied(() => store.Authorize(actor, route, permit with { Body = grant with { Version = "v2" } })), "tampered source grant denied");
        foreach (var (label, bad) in new[] {
            ("tenant", grant with { Context = actor with { Tenant = "foreign" } }), ("app", grant with { Context = actor with { App = "pazardayiz" } }),
            ("actor", grant with { Context = actor with { Actor = "admin" } }), ("device", grant with { Context = actor with { Device = "foreign-device" } }),
            ("epoch", grant with { Context = actor with { Epoch = 2 } }), ("sector", grant with { Sector = "other" }), ("expiry", grant with { Expires = now }),
            ("write access", grant with { Access = "write" }), ("sync capability", grant with { Capability = "api_sync" }), ("private scope", grant with { Scope = "hub_private_copy" }) })
            Check(Denied(() => store.Authorize(actor, route, Sign(sourceSigner, bad))), "signed source mismatch denied " + label);
        Check(Denied(() => store.Authorize(actor, web, permit)) && Denied(() => store.Authorize(actor, external, permit)), "private migration requires the authorized local ERP executor");
        foreach (var mode in new[] { "api_migration", "database_migration" })
        { store.Authorize(actor, route, Sign(sourceSigner, grant with { Capability = mode })); Check(true, "separate capability contract accepted " + mode); }

        var mapping = new Mapping("map1", "legacy_id", "caption", "qty", "unit", "private_memo", "archive_ref");
        SortedDictionary<string, string> Raw(string id, string quantity, string unit = "g", string name = "Synthetic item") => new(StringComparer.Ordinal)
        { ["legacy_id"] = id, ["caption"] = name, ["qty"] = quantity, ["unit"] = unit,
          ["private_memo"] = "SYNTHETIC-PRIVATE-MEMO", ["archive_ref"] = "legacy-doc-1" };
        var input = new Input("batch-one", mapping, [Raw("old-1", "1.25000000"), Raw("old-2", "0.75000000"), Raw("old-3", "2", "adet")]);
        var preview = store.Preview(actor, route, permit, input);
        Check(preview.Total == 3 && preview.Accepted == 3 && preview.Quarantined == 0, "preview reconciles every source row before import");
        Check(preview.Totals == "{\"adet\":\"2.00000000\",\"g\":\"2.00000000\"}", "preview totals keep count and mass units separate");
        Check(Convert.ToInt64(store.Scalar("SELECT COUNT(*) FROM k06_history")) == 0, "preview creates no historical or business posting");
        Check(store.Preview(actor, route, permit, input).Digest == preview.Digest, "same batch and mapping preview is idempotent");
        Check(Denied(() => store.Preview(actor, route, permit, input with { Mapping = mapping with { Revision = "map2" } })), "mapping revision invalidates existing batch approval scope");
        Check(Denied(() => store.Preview(actor, route, permit, input with { Rows = [Raw("old-1", "5")] })), "changed source payload cannot reuse a preview identity");
        Check(Denied(() => store.Preview(actor, route, permit, input with { Batch = "bad-map", Mapping = mapping with { Quantity = "caption" } })), "ambiguous field mapping denied");
        var secret = Raw("secret-1", "1"); secret["api_key"] = "SYNTHETIC-NOT-A-SECRET";
        Check(Denied(() => store.Preview(actor, route, permit, new("secret-batch", mapping, [secret]))), "unmapped secret column rejected without copying");
        var missing = Raw("missing-1", "1"); missing.Remove("unit");
        Check(Denied(() => store.Preview(actor, route, permit, new("missing-batch", mapping, [missing]))), "missing source column cannot be silently skipped");
        Check(Denied(() => store.Preview(actor, route, permit, new("large-batch", mapping, Enumerable.Range(0, 33).Select(i => Raw("large-" + i, "1")).ToArray()))), "bounded batch rejects oversized source input");
        Check(Denied(() => store.Preview(actor, route, permit, input with { Batch = "batch-newline\n" })), "trailing newline cannot bypass a whole batch identifier match");
        var newlineId = store.Preview(actor, route, permit, new("bad-newline", mapping, [Raw("source-1\n", "1")]));
        Check(newlineId.Total == 1 && newlineId.Quarantined == 1, "trailing newline source identifier is counted and quarantined");
        foreach (var bad in new[] { Raw("negative", "-1"), Raw("exponent", "1e3"), Raw("fraction", "1.5", "adet"), Raw("formula", "1", "g", "-1+2"),
            Raw("html", "1", "g", "<script>"), Raw("blank", "1", "g", ""), Raw("unit", "1", "TRY"), Raw("overflow", "10000000000000000") })
        {
            var rejectedPreview = store.Preview(actor, route, permit, new("bad-" + bad["legacy_id"], mapping, [bad]));
            Check(rejectedPreview.Total == 1 && rejectedPreview.Accepted == 0 && rejectedPreview.Quarantined == 1,
                "invalid source row quarantined " + bad["legacy_id"]);
        }
        var duplicate = store.Preview(actor, route, permit, new("duplicate-row", mapping, [Raw("same-id", "1"), Raw("same-id", "2")]));
        Check(duplicate.Total == 2 && duplicate.Quarantined == 1 && duplicate.Accepted == 1, "duplicate source ID counted and quarantined without silent loss");
        Proof<Approval> ApproveFor(Preview value, string purpose = "approve-import") => Sign(ownerSigner, new Approval(purpose, actor, value.Batch, value.Digest, now + 300));
        Check(Denied(() => store.Approve(actor, route, permit, ApproveFor(duplicate))), "quarantined batch cannot be approved");
        Check(Denied(() => store.Apply(actor, route, permit, input.Batch, 1)), "history import requires durable owner approval");
        var approval = ApproveFor(preview);
        Check(Denied(() => store.Approve(actor, route, permit, Sign(foreignSigner, approval.Body))), "foreign owner approval signature denied");
        Check(Denied(() => store.Approve(actor, route, permit, Sign(ownerSigner, approval.Body with { Digest = "changed" }))), "owner approval binds exact preview digest");
        Check(Denied(() => store.Approve(actor, route, permit, Sign(ownerSigner, approval.Body with { Expires = now }))), "expired owner approval denied");
        store.Approve(actor, route, permit, approval);
        string stageJson = Convert.ToString(store.Scalar("SELECT row_json FROM k06_stage WHERE batch='batch-one' AND seq=1"))!;
        var stageRow = JsonSerializer.Deserialize<Row>(stageJson)!;
        var changedRow = stageRow with { Name = "Tampered synthetic name" };
        store.Execute("UPDATE k06_stage SET row_json=$j,row_hash=$h WHERE batch='batch-one' AND seq=1",
            ("$j", JsonSerializer.Serialize(changedRow)), ("$h", Hash(changedRow)));
        Check(Denied(() => store.Apply(actor, route, permit, input.Batch, 1)), "row and row-hash replacement cannot bypass the signed preview manifest");
        store.Execute("UPDATE k06_stage SET row_json=$j,row_hash=$h WHERE batch='batch-one' AND seq=1", ("$j", stageJson), ("$h", Hash(stageRow)));
        store.Execute("UPDATE k06_profile SET source='source-other'");
        Check(Denied(() => store.Apply(actor, route, Sign(sourceSigner, grant with { Source = "source-other" }), input.Batch, 1)),
            "new valid source grant cannot reuse another source preview or approval");
        store.Execute("UPDATE k06_profile SET source='source-fixture'");
        Check(Denied(() => store.Apply(actor, route, Sign(sourceSigner, grant with { Capability = "api_migration" }), input.Batch, 1)),
            "changed capability requires a fresh matching preview and approval");
        Check(store.Apply(actor, route, permit, input.Batch, 1) == "importing" && Convert.ToInt64(store.Scalar("SELECT COUNT(*) FROM k06_history")) == 1,
            "first page commits history and checkpoint atomically");
        bool interrupted = false;
        try { store.Apply(actor, route, permit, input.Batch, 2, failAfter: 1); }
        catch (SimulatedInterruption) { interrupted = true; }
        Check(interrupted && Convert.ToInt64(store.Scalar("SELECT COUNT(*) FROM k06_history")) == 1 &&
            Convert.ToInt64(store.Scalar("SELECT checkpoint FROM k06_batch WHERE id='batch-one'")) == 1,
            "interrupted page rolls back inserted history and checkpoint together");
        using (var reopened = new SqliteConnection(db.ConnectionString))
        {
            reopened.Open(); var resumed = new Store(reopened, actor, sourceKey, ownerKey, fiscalKey, now);
            Check(resumed.Apply(actor, route, permit, input.Batch, 2) == "complete", "reopened encrypted database resumes committed checkpoint");
            Check(resumed.Apply(actor, route, permit, input.Batch, 2) == "duplicate", "completed import replay creates no duplicate records");
        }
        Check(Convert.ToInt64(store.Scalar("SELECT COUNT(*) FROM k06_history")) == 3 && store.Reconcile(actor, input.Batch).Length == 64,
            "historical counts and exact per-unit totals reconcile");
        bool immutable = false;
        try { store.Execute("UPDATE k06_history SET row_json='changed'"); }
        catch (SqliteException) { immutable = true; }
        Check(immutable, "historical source records reject SQL mutation");
        var conflicting = store.Preview(actor, route, permit, new("conflicting-history", mapping, [Raw("old-1", "9")]));
        store.Approve(actor, route, permit, ApproveFor(conflicting));
        Check(Denied(() => store.Apply(actor, route, permit, conflicting.Batch, 1)) && Convert.ToInt64(store.Scalar("SELECT COUNT(*) FROM k06_history")) == 3,
            "immutable source identity rejects changed history across batches");
        string projection = store.HubStatus(actor, input.Batch);
        using (var projectionJson = JsonDocument.Parse(projection))
            Check(projectionJson.RootElement.EnumerateObject().Select(x => x.Name).Order().SequenceEqual(new[] { "accepted", "app", "batch", "quarantined", "state", "total" }) &&
                !projection.Contains("PRIVATE") && !projection.Contains("legacy-doc") && !projection.Contains("old-1"),
                "Hub status projection excludes private notes historical documents and source identities");
        Check(Denied(() => store.Get(actor with { Tenant = "foreign" }, input.Batch)) && Denied(() => store.HubStatus(actor with { Actor = "marketplace-admin" }, input.Batch)),
            "foreign tenant and marketplace admin cannot read local migration data");
        store.Execute("UPDATE k06_profile SET version='v2'");
        Check(Denied(() => store.Apply(actor, route, permit, input.Batch, 1)), "source version change invalidates prior authorization and approval");
        store.Execute("UPDATE k06_profile SET version='v1',epoch=2");
        Check(Denied(() => store.Get(actor, input.Batch)), "local profile revocation invalidates prior device context");
        store.Execute("UPDATE k06_profile SET epoch=1"); // Fixture reset, not a revocation-recovery implementation.

        Check(store.CanWrite("source_erp", 1) && !store.CanWrite("kuyumcu_erp", 1), "migration begins with one explicit stock writer");
        var premature = new Cutover("cutover", actor, input.Batch, "unverified", "source_erp", "kuyumcu_erp", now + 300);
        Check(Denied(() => store.CutOver(actor, Sign(ownerSigner, premature))), "owner approval alone cannot bypass reconciliation");
        store.Freeze(actor, ApproveFor(preview, "freeze-source"));
        Check(!store.CanWrite("source_erp", 1) && !store.CanWrite("kuyumcu_erp", 1), "controlled freeze blocks both writers before transfer");
        var close = new SourceClose("source-closed", actor.Tenant, grant.Source, 1, input.Batch, preview.Digest, 3, preview.Totals, 0);
        Check(Denied(() => store.AcceptClose(actor, Sign(foreignSigner, close))), "foreign source-close signature denied");
        Check(Denied(() => store.AcceptClose(actor, Sign(sourceSigner, close with { OpenEffects = 1 }))), "unreconciled remote effects block cutover");
        Check(Denied(() => store.AcceptClose(actor, Sign(sourceSigner, close with { LastSequence = 2 }))), "incomplete source cursor blocks cutover");
        Check(Denied(() => store.AcceptClose(actor, Sign(sourceSigner, close with { Totals = "{}" }))), "source unit balance mismatch blocks cutover");
        string receiptHash = store.AcceptClose(actor, Sign(sourceSigner, close));
        var cutover = Sign(ownerSigner, premature with { Receipt = receiptHash });
        Check(store.CutOver(actor, cutover) == "transferred" && store.CanWrite("kuyumcu_erp", 2) && !store.CanWrite("source_erp", 1),
            "signed reconciled handover atomically changes the sole writer and epoch");
        Check(store.CutOver(actor, cutover) == "duplicate" && !store.CanWrite("kuyumcu_erp", 1), "cutover replay is idempotent and stale writer epoch denied");

        var pair = new PairGrant("pair-diagnostic", actor, "fiscal-fixture", "fiscal", "diagnostic_only", 1, "nonce-one", now + 300);
        Check(Denied(() => store.Diagnostic(actor, pair.Equipment, 1)), "unpaired local device cannot run a diagnostic");
        Check(Denied(() => store.Pair(actor, route, Sign(foreignSigner, pair))), "local device pairing requires the owner signature");
        Check(Denied(() => store.Pair(actor, web, Sign(ownerSigner, pair))), "web integration cannot acquire local fiscal hardware scope");
        Check(Denied(() => store.Pair(actor, route, Sign(ownerSigner, pair with { Scope = "charge" }))), "diagnostic consent cannot authorize payment execution");
        store.Pair(actor, route, Sign(ownerSigner, pair));
        Check(store.Diagnostic(actor, pair.Equipment, 1) == "synthetic-ready-no-device-io", "signed local diagnostic binding is explicit and isolated");
        Check(Denied(() => store.Diagnostic(actor with { Device = "foreign-device" }, pair.Equipment, 1)) &&
            Denied(() => store.Diagnostic(actor, pair.Equipment, 2)), "foreign device and stale pairing epoch denied");
        string fiscalHash = Hash(new { amount = "125.00", currency = "TRY", operation = "synthetic-test" });
        Check(store.BeginFiscal(actor, pair.Equipment, 1, "request-one", fiscalHash) == "recorded-without-payment-io", "fiscal request starts durably unknown without payment I/O");
        Check(store.BeginFiscal(actor, pair.Equipment, 1, "request-one", fiscalHash) == "duplicate", "same fiscal request and payload is idempotent");
        Check(Denied(() => store.BeginFiscal(actor, pair.Equipment, 1, "request-one", Hash("different"))), "changed fiscal request payload denied");
        Check(Denied(() => store.BeginFiscal(actor, pair.Equipment, 1, "request-newline", fiscalHash + "\n")), "fiscal payload digest rejects a trailing newline");
        Check(Denied(() => store.PlanRetry(actor, "request-one")), "unknown fiscal result cannot be retried");
        store.Execute("UPDATE k06_fiscal SET state='declined',receipt_hash='unverified' WHERE request='request-one'");
        Check(Denied(() => store.PlanRetry(actor, "request-one")), "persisted decline flag without signed evidence cannot unlock retry");
        store.Execute("UPDATE k06_fiscal SET state='unknown',receipt_hash=NULL WHERE request='request-one'");
        var status = new FiscalReceipt("fiscal-status", actor, pair.Equipment, 1, "request-one", fiscalHash, 1, 1, "declined", now);
        Check(Denied(() => store.ObserveFiscal(actor, Sign(foreignSigner, status))) && Denied(() => store.PlanRetry(actor, "request-one")),
            "untrusted decline cannot unlock a retry");
        Check(Denied(() => store.ObserveFiscal(actor, Sign(fiscalSigner, status with { PayloadHash = Hash("other") }))), "fiscal receipt binds the original payload");
        Check(store.ObserveFiscal(actor, Sign(fiscalSigner, status with { Outcome = "pending" })) == "pending" &&
            Denied(() => store.PlanRetry(actor, "request-one")), "authoritative pending still blocks another charge");
        status = status with { Sequence = 2 };
        Check(store.ObserveFiscal(actor, Sign(fiscalSigner, status)) == "declined", "trusted scoped decline resolves the first attempt");
        Check(store.ObserveFiscal(actor, Sign(fiscalSigner, status)) == "duplicate", "repeated fiscal query retains one receipt");
        store.Execute("UPDATE k06_fiscal SET receipt_signature=$s WHERE request='request-one'", ("$s", new byte[] { 1, 2, 3 }));
        Check(Denied(() => store.PlanRetry(actor, "request-one")), "tampered persisted decline signature cannot unlock retry");
        status = status with { Sequence = 3 };
        Check(store.ObserveFiscal(actor, Sign(fiscalSigner, status)) == "declined", "fresh trusted query persists verifiable decline proof");
        Check(store.PlanRetry(actor, "request-one") == "retry-plan-only-no-payment-io", "verified decline permits one durable retry plan");
        using (var reopened = new SqliteConnection(db.ConnectionString))
        {
            reopened.Open(); var resumed = new Store(reopened, actor, sourceKey, ownerKey, fiscalKey, now);
            Check(Denied(() => resumed.PlanRetry(actor, "request-one")), "reopened local database preserves unknown state and used retry");
            Check(Denied(() => resumed.ObserveFiscal(actor, Sign(fiscalSigner, status))), "first-attempt decline cannot resolve a later attempt");
        }
        status = status with { Attempt = 2, Sequence = 1, Outcome = "confirmed" };
        Check(store.ObserveFiscal(actor, Sign(fiscalSigner, status)) == "confirmed" && Denied(() => store.PlanRetry(actor, "request-one")),
            "confirmed second attempt blocks repeated payment");
        Check(Denied(() => store.ObserveFiscal(actor, Sign(fiscalSigner, status with { Sequence = 2, Outcome = "declined" }))), "terminal confirmation cannot regress into a retryable decline");
        Check(store.ObserveFiscal(actor, Sign(fiscalSigner, status)) == "duplicate" && Denied(() => store.PlanRetry(actor, "request-one")),
            "status requery cannot reset the durable retry limit");
        store.Revoke(actor, pair.Equipment);
        Check(Denied(() => store.Diagnostic(actor, pair.Equipment, 1)) && Denied(() => store.BeginFiscal(actor, pair.Equipment, 1, "request-two", fiscalHash)),
            "local revocation immediately blocks diagnostic and fiscal commands");
        Check(Denied(() => store.Pair(actor, route, Sign(ownerSigner, pair))), "replayed pairing consent cannot resurrect a revoked device");
        Check(Convert.ToInt64(store.Scalar("SELECT remaining FROM stock")) == 0 && Convert.ToInt64(store.Scalar("SELECT COUNT(*) FROM events")) == 1 &&
            Convert.ToInt64(store.Scalar("SELECT COUNT(*) FROM k06_history")) == 3, "history and fiscal proof leave original stock and business journal unchanged");
        Console.WriteLine("06 source/device proof: synthetic local SQLCipher contracts only; no real migration source, hardware, provider or production acceptance.");
    }
}
