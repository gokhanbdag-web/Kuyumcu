"""Bounded Session 06 contract and actual isolated MariaDB transaction proof.

No source connection, production migration, live stock mutation or provider call.
The HMAC owner receipt is verified in the trusted fixture controller before SQL
staging; production identity/key custody and C# wire interoperability remain open.
"""
from __future__ import annotations

import argparse
from concurrent.futures import ThreadPoolExecutor
from copy import deepcopy
import hashlib
import json
import os
from pathlib import Path
import re
import secrets
import subprocess

from source_migration_contract import (
    CAPABILITIES, REQUEST_FIELDS, ROW_FIELDS, SCOPE_FIELDS, STOCK_WRITERS,
    Rejected, admit, approve, canonical, digest, exact_minor, make_plan,
    public_progress, validate_plan, verify_approval,
)

ROOT = Path(__file__).resolve().parents[2]
NOW = 1_000
CHECKS: dict[str, list[str]] = {"contract": [], "mariadb": []}


def ck(condition: bool, label: str, group: str = "contract") -> None:
    if not condition or label in CHECKS[group]:
        raise AssertionError(label)
    CHECKS[group].append(label)
    print(f"PASS SM-{group.upper()} {label}", flush=True)


def denied(action, label: str, *codes: str) -> None:
    try:
        action()
    except Rejected as error:
        ck(str(error) in codes, label)
    else:
        raise AssertionError("expected rejection: " + label)


def changed(value: dict, **updates) -> dict:
    return {**deepcopy(value), **updates}


def fixture(kind: str = "own_erp", capability: str = "file_once") -> tuple[dict, dict]:
    request = {
        "tenant": "tenant-a", "app": "kuyumcu-client", "sector": "jewelry", "target": "kuyumcu",
        "store": "store-a", "actor": "owner-a", "source_kind": kind, "source_ref": "source-a",
        "source_version": "v1", "grant_version": 1, "device_id": "device-a" if kind == "own_erp" else None,
        "device_epoch": 1 if kind == "own_erp" else None, "route": "kodpazar", "capability": capability,
        "consent_ref": "consent-a",
    }
    grant = {"scope": {k: request[k] for k in SCOPE_FIELDS}, "active": True, "expires_at": NOW + 100,
             "capabilities": set(CAPABILITIES), "consent_ref": "consent-a"}
    return request, grant


MAPPING = {k: "src_" + k for k in sorted(ROW_FIELDS)}


def source_row(source_id: str = "sale-1", kind: str = "history_sale", quantity: str = "1.25", amount: str = "123.4567", unit: str = "g", currency: str = "TRY") -> dict:
    values = {"source_id": source_id, "kind": kind, "quantity": quantity, "amount": amount, "unit": unit, "currency": currency}
    return {MAPPING[k]: v for k, v in values.items()}


def run_contract() -> tuple[dict, dict, dict, bytes]:
    for kind in sorted(STOCK_WRITERS):
        for capability in sorted(CAPABILITIES):
            r, g = fixture(kind, capability)
            ck(admit(r, g, NOW)["expected_writer"] == STOCK_WRITERS[kind], f"three paths {kind} {capability}")
    request, grant = fixture()
    for field, value in (("tenant", "tenant-b"), ("store", "store-b"), ("actor", "owner-b"), ("app", "other-app"),
                         ("source_ref", "source-b"), ("source_version", "v2"), ("grant_version", 2),
                         ("device_id", "device-b"), ("device_epoch", 2)):
        denied(lambda f=field, v=value: admit(changed(request, **{f: v}), grant, NOW), "foreign or stale " + field, "SCOPE_OR_VERSION_MISMATCH")
    for field, value in (("target", "pazardayiz"), ("sector", "food"), ("route", "direct")):
        denied(lambda f=field, v=value: admit(changed(request, **{f: v}), grant, NOW), "forbidden " + field, "ROUTE_TARGET_SECTOR")
    for field, value in (("source_kind", []), ("capability", {})):
        denied(lambda f=field, v=value: admit(changed(request, **{f: v}), grant, NOW), "bounded malformed " + field, "UNSUPPORTED_CAPABILITY")
    denied(lambda: admit(changed(request, grant_version=True), grant, NOW), "boolean is not grant version", "GRANT_VERSION")
    denied(lambda: admit(changed(request, device_epoch=True), grant, NOW), "boolean is not device epoch", "DEVICE_BINDING_REQUIRED")
    denied(lambda: admit(changed(request, device_id=None), grant, NOW), "own ERP requires bound device", "DEVICE_BINDING_REQUIRED")
    denied(lambda: admit(changed(request, consent_ref="old-consent"), grant, NOW), "owner consent mismatch", "OWNER_CONSENT_REQUIRED")
    denied(lambda: admit(request, changed(grant, active=False), NOW), "revoked grant", "GRANT_INACTIVE_OR_EXPIRED")
    denied(lambda: admit(request, grant, grant["expires_at"]), "exclusive grant expiry", "GRANT_INACTIVE_OR_EXPIRED")
    denied(lambda: admit(request, changed(grant, capabilities={"db_once"}), NOW), "ungranted capability", "CAPABILITY_NOT_GRANTED")
    denied(lambda: admit(changed(request, private_erp=True), grant, NOW), "unmapped request permission", "REQUEST_FIELDS")
    for kind in ("web_integration", "external_erp"):
        r, g = fixture(kind)
        denied(lambda r=r, g=g: admit(changed(r, device_id="device-a", device_epoch=1), g, NOW), "no inferred private device authority " + kind, "UNEXPECTED_DEVICE_AUTHORITY")
        denied(lambda r=r, g=g: make_plan(r, g, NOW, [source_row()], MAPPING, 1), "private ERP import not granted by " + kind, "PRIVATE_IMPORT_REQUIRES_OWN_ERP")
    for raw in ("0.١", "1٢", "1e2", "NaN", "Infinity", "-1", "1,25", "01", "1.12345", 1.0, True):
        denied(lambda x=raw: exact_minor(x, 4), "exact ASCII decimal " + repr(raw), "EXACT_DECIMAL_REQUIRED")
    ck(exact_minor("999999999999.99999999", 8) == 99999999999999999999, "maximum bounded exact quantity")
    denied(lambda: exact_minor("1.1", 8, integer=True), "indivisible piece", "INDIVISIBLE_UNIT")
    denied(lambda: exact_minor("1", True), "precision type", "EXACT_DECIMAL_REQUIRED")
    rows = [source_row(), source_row("stock-1", "stock", "2", "0")]
    plan = make_plan(request, grant, NOW, rows, MAPPING, 1)
    key = secrets.token_bytes(32)
    receipt = approve(plan, "owner-a", key)
    verify_approval(plan, receipt, request, grant, NOW, key)
    ck(plan["quantity_totals"] == {"g": 325000000} and plan["amount_totals"] == {"TRY": 1234567}, "preview exact totals and matching owner receipt")
    ck(set(plan["historical_effects"].values()) == {0}, "historical imports have no new domain effects")
    mixed = make_plan(request, grant, NOW, rows + [source_row("piece-1", "stock", "2", "10", "piece", "USD")], MAPPING, 1)
    ck(mixed["quantity_totals"] == {"g": 325000000, "piece": 200000000} and mixed["amount_totals"] == {"TRY": 1234567, "USD": 100000}, "distinct unit currency reconciliation")
    denied(lambda: make_plan(request, grant, NOW, [], MAPPING, 1), "empty import denied", "SOURCE_ROW_BOUND")
    denied(lambda: make_plan(request, grant, NOW, rows * 51, MAPPING, 1), "bounded row count", "SOURCE_ROW_BOUND")
    denied(lambda: make_plan(request, grant, NOW, [{"oversize": "x" * 65537}], MAPPING, 1), "bounded byte count", "SOURCE_BYTE_BOUND")
    denied(lambda: make_plan(request, grant, NOW, [{"bad": float("nan")}], MAPPING, 1), "nonfinite input bounded rejection", "SOURCE_ENCODING")
    denied(lambda: make_plan(request, grant, NOW, [{"bad": object()}], MAPPING, 1), "unsupported input bounded rejection", "SOURCE_ENCODING")
    denied(lambda: make_plan(request, grant, NOW, rows, MAPPING, True), "mapping revision typed", "MAPPING_FIELDS_OR_VERSION")
    denied(lambda: make_plan(request, grant, NOW, rows, changed(MAPPING, amount=MAPPING["quantity"]), 1), "duplicate source mapping", "MAPPING_MUST_BE_EXPLICIT_AND_UNIQUE")
    denied(lambda: make_plan(request, grant, NOW, rows, changed(MAPPING, amount="api_key"), 1), "secret alias mapping", "MAPPING_MUST_BE_EXPLICIT_AND_UNIQUE")
    r, g = fixture(capability="api_continuous")
    denied(lambda: make_plan(r, g, NOW, rows, MAPPING, 1), "continuous binding is not one-off import", "CONTINUOUS_IS_NOT_ONE_OFF_IMPORT")
    malformed = [
        (changed(rows[0], extra="private"), "UNMAPPED_OR_MISSING_FIELD"),
        (source_row(source_id="=formula()"), "UNSAFE_OR_INVALID_FIELD"),
        (source_row(source_id="<img>"), "UNSAFE_OR_INVALID_FIELD"),
        (source_row(source_id="id\n"), "SOURCE_ID_OR_ENTITY"),
        (source_row(amount="-1"), "UNSAFE_OR_INVALID_FIELD"),
        (source_row(quantity="1.5", unit="piece"), "INDIVISIBLE_UNIT"),
        (source_row(unit="unknown"), "UNIT_OR_CURRENCY_UNSUPPORTED"),
        (source_row(currency="unknown"), "UNIT_OR_CURRENCY_UNSUPPORTED"),
        (source_row(quantity="0"), "HISTORICAL_SALE_QUANTITY"),
        (source_row(kind="new_order"), "SOURCE_ID_OR_ENTITY"),
        (source_row(amount="0.١"), "EXACT_DECIMAL_REQUIRED"),
        (None, "UNMAPPED_OR_MISSING_FIELD"),
    ]
    for index, (bad, reason) in enumerate(malformed, 1):
        quarantined = make_plan(request, grant, NOW, [bad], MAPPING, 1)
        ck(quarantined["rows"] == [] and quarantined["quarantine"] == [{"row_no": 1, "reason": reason}], f"quarantine complete row accounting {index:02}")
    duplicate = make_plan(request, grant, NOW, [rows[0], rows[0]], MAPPING, 1)
    ck(duplicate["source_rows"] == 2 and len(duplicate["rows"]) == 1 and duplicate["quarantine"][0]["reason"] == "DUPLICATE_SOURCE_ID", "duplicate source identity visible")
    denied(lambda: approve(duplicate, "owner-a", key), "quarantine cannot be owner approved", "QUARANTINE_OR_INCOMPLETE_RECONCILIATION")
    denied(lambda: approve(plan, "owner-b", key), "different owner cannot approve", "OWNER_APPROVAL_SCOPE")
    denied(lambda: approve(plan, "owner-a", b"short"), "short fixture signer key", "SIGNER_KEY")
    denied(lambda: verify_approval(plan, receipt, request, grant, NOW, secrets.token_bytes(32)), "untrusted signature key", "APPROVAL_SIGNATURE_OR_DIGEST")
    denied(lambda: verify_approval(plan, changed(receipt, contract_version=True), request, grant, NOW, key), "typed signed receipt version", "APPROVAL_TYPED_SIGNATURE")
    denied(lambda: verify_approval(plan, changed(receipt, signature="ş" * 64), request, grant, NOW, key), "non ASCII signature bounded rejection", "APPROVAL_TYPED_SIGNATURE")
    denied(lambda: verify_approval(plan, changed(receipt, owner="owner-b"), request, grant, NOW, key), "receipt owner bound", "APPROVAL_SIGNATURE_OR_DIGEST")
    denied(lambda: verify_approval(plan, receipt, request, changed(grant, active=False), NOW, key), "recheck revocation after preview", "GRANT_INACTIVE_OR_EXPIRED")
    denied(lambda: verify_approval(changed(plan, mapping_version=2), receipt, request, grant, NOW, key), "stale mapping approval", "APPROVAL_SIGNATURE_OR_DIGEST")
    denied(lambda: approve(changed(plan, historical_effects={**plan["historical_effects"], "commission": 1}), "owner-a", key), "plan cannot enable commission", "HISTORICAL_SIDE_EFFECT")
    denied(lambda: approve(changed(plan, amount_totals={"TRY": 0}), "owner-a", key), "persisted reconciliation tamper", "PLAN_RECONCILIATION")
    damaged = deepcopy(plan)
    damaged["rows"][0]["amount_minor"] += 1
    denied(lambda: approve(damaged, "owner-a", key), "persisted normalized row digest", "NORMALIZED_ROW_DIGEST")
    denied(lambda: approve({}, "owner-a", key), "malformed persisted plan bounded rejection", "PLAN_FIELDS_OR_VERSION")
    denied(lambda: approve(changed(plan, contract_version=True), "owner-a", key), "persisted version cannot be boolean", "PLAN_FIELDS_OR_VERSION")
    projection = public_progress(plan, 1, "paused")
    ck(set(projection) == {"contract_version", "state", "source_rows", "processed_rows", "quarantine_rows"} and "source-a" not in canonical(projection).decode(), "allowlisted progress excludes private rows and amounts")
    denied(lambda: public_progress(plan, 0, "complete"), "premature complete cannot be projected", "PROGRESS_NOT_RECONCILED")
    denied(lambda: public_progress(duplicate, 2, "complete"), "quarantine cannot be projected complete", "PROGRESS_NOT_RECONCILED")
    denied(lambda: public_progress(plan, 0, {}), "malformed progress bounded rejection", "PROGRESS_STATE")
    ck(public_progress(plan, 2, "complete")["processed_rows"] == 2, "complete projection requires row reconciliation")
    schema = json.loads((ROOT / "contracts/06-source-migration.schema.json").read_text())
    ck(set(schema["$defs"]["Admission"]["required"]) == REQUEST_FIELDS and schema["$defs"]["Admission"]["additionalProperties"] is False, "candidate schema exact admission inventory")
    identifier_patterns = [v["pattern"] for v in schema["$defs"]["Admission"]["properties"].values() if "pattern" in v]
    identifier_patterns += [v["pattern"] for v in schema["properties"]["mapping"]["properties"].values()]
    ck(identifier_patterns and all(re.search(pattern, "source-a") and not re.search(pattern, "source-a\n") for pattern in identifier_patterns), "schema identifiers reject final newline with search semantics")
    validate_plan(plan)
    return request, grant, plan, key


def run_mariadb(request: dict, grant: dict, plan: dict, key: bytes) -> None:
    service = os.environ["PROBE_CONTAINER"]
    database = "k06_migration_probe"

    def sql(query: str, *, success: bool = True, controller: bool = False, public: bool = False):
        user, password = ("root", "06-ci-only") if controller else ("probe_web", "fixture-only") if public else ("k06_migration_a", "06-migration-only")
        result = subprocess.run(["docker", "exec", "-i", service, "mariadb", "-u" + user, "-p" + password, "--batch", "--skip-column-names"], input=query, text=True, capture_output=True, timeout=90)
        if success and result.returncode:
            raise RuntimeError(result.stderr[-3000:])
        return result

    def value(query: str, *, controller: bool = True) -> str:
        return sql(query, controller=controller).stdout.strip()

    def dbck(condition: bool, label: str):
        ck(condition, label, "mariadb")

    def reject(query: str, label: str, codes: tuple[int, ...] = (1644,), *, controller: bool = False, public: bool = False):
        result = sql(query, success=False, controller=controller, public=public)
        dbck(result.returncode != 0 and any(f"ERROR {code} " in result.stderr for code in codes), label)

    def lit(text: str) -> str:
        return "CONVERT(UNHEX('" + text.encode("utf-8").hex() + "') USING utf8mb4)"

    def encoded(value):
        return "NULL" if value is None else str(value) if type(value) is int else lit(value)

    protected = ["k06_commerce.order_header", "k06_commerce.commission", "k06_commerce.order_line_tariff_snapshot", "k06_erp.stock_movement", "k06_erp.fiscal_document", "k06_erp.business_tx", "k06_erp.journal_line", "k06_ops.outbox_event"]
    before = {table: value("SELECT COUNT(*) FROM " + table) for table in protected}
    version = value("SELECT VERSION()")
    dbck(version.startswith("10.11.19-MariaDB"), "exact MariaDB 10.11.19 engine")
    sql((Path(__file__).with_suffix(".sql")).read_text(), controller=True)
    sql(f"""INSERT INTO {database}.access_scope VALUES('k06_migration_a','tenant-a','store-a','owner-a','kuyumcu-client','kuyumcu','jewelry');
INSERT INTO {database}.authority VALUES('tenant-a','store-a','source-a','source_erp',1,0,0,0),('tenant-b','store-b','source-b','source_erp',1,0,0,0);
INSERT INTO {database}.source_grant VALUES('tenant-a','store-a','source-a','kuyumcu-client','kuyumcu','jewelry','own_erp','owner-a','v1',1,'consent-a','file_once',UTC_TIMESTAMP(6)+INTERVAL 1 HOUR,0),
('tenant-b','store-b','source-b','kuyumcu-client','kuyumcu','jewelry','own_erp','owner-b','v1',1,'consent-b','file_once',UTC_TIMESTAMP(6)+INTERVAL 1 HOUR,0);""", controller=True)

    def stage(candidate: dict, batch_id: str, *, approved: bool = True, manifest: str | None = None, quantity_delta: int = 0, corrupt_material: bool = False, quarantine_rows: int = 0) -> str:
        owner_receipt = approve(candidate, request["actor"], key)
        verify_approval(candidate, owner_receipt, request, grant, NOW, key)
        a = candidate["admission"]
        material = deepcopy(candidate["rows"])
        if corrupt_material:
            # Deliberate trusted-controller/storage fault injection. The ordinary
            # contract rejects it; separately prove SQL replay cannot trust a hash
            # string while ignoring differing immutable material columns.
            material[0]["quantity_minor"] += 1
        manifest = manifest or hashlib.sha256(b"\n".join(canonical(row) for row in material)).hexdigest()
        # This SQL fixture intentionally permits one unit/currency per batch.
        # The pure candidate reconciles mixed batches by separate dimensions.
        assert len(candidate["quantity_totals"]) == len(candidate["amount_totals"]) == 1
        unit, quantity = next(iter(candidate["quantity_totals"].items()))
        currency, amount = next(iter(candidate["amount_totals"].items()))
        data = [a["tenant"], a["store"], batch_id, a["source_ref"], a["source_version"], a["grant_version"], a["consent_ref"],
                a["app"], a["target"], a["sector"], a["source_kind"], a["actor"], a["capability"], candidate["source_digest"], candidate["mapping_version"],
                owner_receipt["plan_digest"], None, manifest, "source_erp", 1, "preview", candidate["source_rows"], 0, quarantine_rows, quantity + quantity_delta, amount, unit, currency, None]
        sql(f"INSERT INTO {database}.batch VALUES(" + ",".join(map(encoded, data)) + ");", controller=True)
        for row in material:
            data = [a["tenant"], a["store"], batch_id, row["row_no"], row["source_id"], row["kind"], row["record_digest"], row["unit"], row["quantity_minor"], row["amount_minor"], row["currency"], canonical(row).decode()]
            sql(f"INSERT INTO {database}.staged_row VALUES(" + ",".join(map(encoded, data)) + ");", controller=True)
        if approved:
            sql(f"UPDATE {database}.batch SET state='approved',approved_digest=preview_digest WHERE batch_id={lit(batch_id)} AND tenant='tenant-a' AND store='store-a';", controller=True)
        return owner_receipt["plan_digest"]

    preview = stage(plan, "batch-main")

    def call(row: int, *, batch: str = "batch-main", token: str = preview, fail: bool = False, tenant: str = "tenant-a", store: str = "store-a") -> str:
        return f"CALL {database}.apply_next({lit(tenant)},{lit(store)},{lit(batch)},{row},{lit(token)},{int(fail)});"

    reconcile = f"CALL {database}.reconcile('tenant-a','store-a','batch-main',{lit(preview)});"
    cutover = f"CALL {database}.cutover('tenant-a','store-a','batch-main',{lit(preview)},'kuyumcu-local');"
    reject(call(1, tenant="tenant-b", store="store-b"), "authenticated account cannot change tenant")
    reject(call(1, store="store-b"), "authenticated account cannot change store")
    reject(call(1, token="0" * 64), "stale preview cannot apply")
    reject(call(2), "checkpoint cannot skip missing first row")
    reject(call(0), "out of bound checkpoint")
    sql(f"UPDATE {database}.authority SET source_ref='source-b' WHERE tenant='tenant-a';", controller=True)
    reject(call(1), "same writer revision cannot substitute source instance")
    sql(f"UPDATE {database}.authority SET source_ref='source-a' WHERE tenant='tenant-a';", controller=True)
    reject(reconcile, "incomplete batch cannot reconcile")
    reject(cutover, "incomplete batch cannot cut over")
    for column, replacement in (("revoked", "1"), ("grant_version", "2"), ("source_version", "'v2'"), ("target", "'other'"), ("sector", "'food'"), ("actor", "'owner-b'"), ("capability", "'db_once'"), ("expires_at", "UTC_TIMESTAMP(6)-INTERVAL 1 SECOND")):
        previous = value(f"SELECT {column} FROM {database}.source_grant WHERE tenant='tenant-a'")
        sql(f"UPDATE {database}.source_grant SET {column}={replacement} WHERE tenant='tenant-a';", controller=True)
        reject(call(1), "fresh grant recheck " + column)
        sql(f"UPDATE {database}.source_grant SET {column}={lit(previous)} WHERE tenant='tenant-a';", controller=True)
    reject(f"UPDATE {database}.batch SET source_ref='source-b' WHERE batch_id='batch-main';", "sealed approved source context", controller=True)
    reject(f"UPDATE {database}.batch SET state='preview' WHERE batch_id='batch-main';", "approved batch cannot unseal", controller=True)
    reject(f"UPDATE {database}.staged_row SET row_json=row_json WHERE batch_id='batch-main';", "approved staged payload immutable", controller=True)
    reject(f"DELETE FROM {database}.staged_row WHERE batch_id='batch-main';", "approved source rows cannot disappear", controller=True)
    reject(f"INSERT INTO {database}.staged_row SELECT tenant,store,batch_id,3,source_id,kind,record_digest,unit,quantity_minor,amount_minor,currency,row_json FROM {database}.staged_row WHERE batch_id='batch-main' LIMIT 1;", "approved preview cannot append hidden rows", controller=True)
    reject(call(1, fail=True), "injected interruption is explicit failure")
    dbck(value(f"SELECT CONCAT((SELECT COUNT(*) FROM {database}.imported_identity),':',(SELECT COUNT(*) FROM {database}.row_receipt),':',(SELECT checkpoint FROM {database}.batch WHERE batch_id='batch-main'))") == "0:0:0", "row identity receipt checkpoint roll back atomically")
    with ThreadPoolExecutor(max_workers=2) as pool:
        results = list(pool.map(lambda _: sql(call(1)), range(2)))
    dbck(all(result.returncode == 0 for result in results) and value(f"SELECT COUNT(*) FROM {database}.imported_identity") == "1" and value(f"SELECT checkpoint FROM {database}.batch WHERE batch_id='batch-main'") == "1", "concurrent duplicate row has one committed identity")
    reject(call(2, fail=True), "later interruption fails without rewinding prior checkpoint")
    dbck(value(f"SELECT CONCAT((SELECT COUNT(*) FROM {database}.imported_identity),':',(SELECT checkpoint FROM {database}.batch WHERE batch_id='batch-main'))") == "1:1", "earlier committed checkpoint survives later rollback")
    sql(call(2))
    dbck(value(f"SELECT CONCAT(state,':',checkpoint) FROM {database}.batch WHERE batch_id='batch-main'") == "complete:2", "new database connection resumes approved batch")
    sql(call(1))
    dbck(value(f"SELECT COUNT(*) FROM {database}.imported_identity") == "2", "completed row replay creates no copy")
    reject(f"UPDATE {database}.batch SET checkpoint=0 WHERE batch_id='batch-main';", "persisted checkpoint cannot rewind", controller=True)
    repeat_preview = stage(plan, "batch-repeat")
    sql(call(1, batch="batch-repeat", token=repeat_preview))
    sql(call(2, batch="batch-repeat", token=repeat_preview))
    dbck(value(f"SELECT COUNT(*) FROM {database}.row_receipt WHERE batch_id='batch-repeat' AND action='replay'") == "2" and value(f"SELECT COUNT(*) FROM {database}.imported_identity") == "2", "same source identity across batches remains one historical copy")
    # The new version changes admission and approval, never stable historical identity.
    # Temporarily model a legitimate grant upgrade in the disposable controller.
    old_request, old_grant = request, grant
    request = changed(request, source_version="v2", grant_version=2)
    grant = changed(grant, scope={k: request[k] for k in SCOPE_FIELDS})
    try:
        sql(f"UPDATE {database}.source_grant SET source_version='v2',grant_version=2 WHERE tenant='tenant-a' AND store='store-a' AND source_ref='source-a';", controller=True)
        reject(call(1), "K06 version upgrade rejects old approved batch even on replay")
        upgraded = make_plan(request, grant, NOW, [source_row(), source_row("stock-1", "stock", "2", "0")], MAPPING, 1)
        upgraded_preview = stage(upgraded, "batch-upgrade")
        dbck(upgraded_preview != preview and [r["record_digest"] for r in upgraded["rows"]] == [r["record_digest"] for r in plan["rows"]], "K06 new preview binds version without changing row identities")
        reject(call(1, batch="batch-upgrade", token=preview), "K06 old preview cannot authorize new version")
        sql(call(1, batch="batch-upgrade", token=upgraded_preview))
        sql(call(2, batch="batch-upgrade", token=upgraded_preview))
        dbck(value(f"SELECT COUNT(*) FROM {database}.row_receipt WHERE batch_id='batch-upgrade' AND action='replay'") == "2" and value(f"SELECT COUNT(*) FROM {database}.imported_identity") == "2", "K06 version upgrade replays history without new identity")
        dbck(value(f"SELECT CONCAT(state,':',checkpoint) FROM {database}.batch WHERE batch_id='batch-upgrade'") == "complete:2", "K06 upgraded batch checkpoint completes without duplicate effects")
    finally:
        request, grant = old_request, old_grant
        # Reset only the disposable fixture to preserve every pre-existing scenario.
        sql(f"UPDATE {database}.source_grant SET source_version='v1',grant_version=1 WHERE tenant='tenant-a' AND store='store-a' AND source_ref='source-a';", controller=True)
    reject(call(1, batch="batch-upgrade", token=upgraded_preview), "K06 noncurrent upgraded grant cannot replay after fixture reset")
    # Fault injection at trusted staging: syntactically approved rows cannot bypass a
    # nonzero unresolved quarantine count. Ordinary approve() still rejects quarantine.
    quarantine_preview = stage(plan, "batch-quarantine-block", quarantine_rows=1)
    reject(call(1, batch="batch-quarantine-block", token=quarantine_preview), "K06 approved state does not bypass unresolved quarantine")
    reject(f"CALL {database}.reconcile('tenant-a','store-a','batch-quarantine-block',{lit(quarantine_preview)});", "K06 unresolved quarantine cannot reconcile")
    reject(f"CALL {database}.cutover('tenant-a','store-a','batch-quarantine-block',{lit(quarantine_preview)},'kuyumcu-local');", "K06 unresolved quarantine cannot cut over")
    dbck(value(f"SELECT checkpoint FROM {database}.batch WHERE batch_id='batch-quarantine-block'") == "0" and value(f"SELECT COUNT(*) FROM {database}.row_receipt WHERE batch_id='batch-quarantine-block'") == "0" and value(f"SELECT COUNT(*) FROM {database}.imported_identity") == "2", "K06 quarantine failure leaves history receipts and checkpoint unchanged")
    corrupt_preview = stage(plan, "batch-material", quantity_delta=1, corrupt_material=True)
    reject(call(1, batch="batch-material", token=corrupt_preview), "same record digest cannot hide changed immutable quantity")
    dbck(value(f"SELECT checkpoint FROM {database}.batch WHERE batch_id='batch-material'") == "0", "material conflict preserves original imported value and checkpoint")
    conflicting = make_plan(request, grant, NOW, [source_row(amount="999")], MAPPING, 2)
    conflict_preview = stage(conflicting, "batch-conflict")
    reject(call(1, batch="batch-conflict", token=conflict_preview), "changed payload under same historical identity rejected")
    dbck(value(f"SELECT checkpoint FROM {database}.batch WHERE batch_id='batch-conflict'") == "0", "conflicting historical payload cannot advance checkpoint")
    wrong_manifest = stage(plan, "batch-manifest", manifest="0" * 64)
    reject(call(1, batch="batch-manifest", token=wrong_manifest), "approved row manifest must match actual staged content")
    unapproved = stage(plan, "batch-preview", approved=False)
    reject(call(1, batch="batch-preview", token=unapproved), "unsigned preview is not apply authority")
    cancelled = stage(plan, "batch-cancelled")
    sql(f"UPDATE {database}.batch SET state='cancelled' WHERE batch_id='batch-cancelled';", controller=True)
    reject(call(1, batch="batch-cancelled", token=cancelled), "cancelled batch cannot resume")
    wrong_total = stage(plan, "batch-totals", quantity_delta=1)
    sql(call(1, batch="batch-totals", token=wrong_total))
    sql(call(2, batch="batch-totals", token=wrong_total))
    reject(f"CALL {database}.reconcile('tenant-a','store-a','batch-totals',{lit(wrong_total)});", "count success does not replace quantity reconciliation")
    reject(f"UPDATE {database}.imported_identity SET amount_minor=0;", "historical imported values immutable", controller=True)
    reject(f"DELETE FROM {database}.imported_identity;", "historical imported identities cannot be removed", controller=True)
    for table in ("source_grant", "staged_row", "imported_identity", "batch"):
        reject(f"SELECT * FROM {database}.{table};", "limited executor cannot read raw " + table, (1142,))
    reject(f"INSERT INTO {database}.authority VALUES('evil','evil','evil','source_erp',1,0,0,0);", "limited executor cannot forge writer authority", (1142,))
    reject(f"SELECT * FROM {database}.imported_identity;", "public app cannot read private imported ERP", (1142,), public=True)
    reject(f"SELECT * FROM {database}.source_grant;", "public app cannot read source authorization", (1142,), public=True)
    projected = value(f"SELECT * FROM {database}.progress_a;", controller=False)
    dbck("1234567" not in projected and "source-a" not in projected and "sale-1" not in projected, "SQL public projection excludes source details and amounts")
    sql(f"CALL {database}.live_write('tenant-a','store-a','source-a','source_erp',1);")
    reject(f"CALL {database}.live_write('tenant-a','store-a','kuyumcu-local','kuyumcu_erp',1);", "destination cannot become writer before cutover")
    sql(reconcile)
    dbck(value(f"SELECT reconciled_digest FROM {database}.batch WHERE batch_id='batch-main'") == preview, "actual row receipts and dimensional totals reconcile")
    reject(cutover, "reconciliation alone cannot transfer unfrozen source")
    sql(f"CALL {database}.freeze_writer('tenant-a','store-a',1);")
    # Approved batch context is immutable: do not modify a sealed quarantine count.
    # The previously staged quarantined batch has the same verified grant and
    # authority. Simulate a faulty trusted checkpoint/reconcile marker only,
    # leaving the quarantine count unchanged and all triggers installed.
    reject(f"UPDATE {database}.batch SET quarantine_rows=1 WHERE batch_id='batch-main';", "K06 sealed quarantine count cannot be changed", controller=True)
    sql(f"UPDATE {database}.batch SET state='complete',checkpoint=total_rows,reconciled_digest=preview_digest WHERE batch_id='batch-quarantine-block';", controller=True)
    reject(f"CALL {database}.cutover('tenant-a','store-a','batch-quarantine-block',{lit(quarantine_preview)},'kuyumcu-local');", "K06 frozen complete markers cannot bypass unresolved quarantine")
    dbck(value(f"SELECT CONCAT(writer,':',revision,':',frozen) FROM {database}.authority WHERE tenant='tenant-a'") == "source_erp:1:1" and value(f"SELECT COUNT(*) FROM {database}.cutover_receipt") == "0", "K06 frozen quarantine failure preserves writer and receipt")
    reject(f"CALL {database}.live_write('tenant-a','store-a','source-a','source_erp',1);", "frozen source cannot issue live mutation")
    sql(f"UPDATE {database}.authority SET outstanding=1 WHERE tenant='tenant-a';", controller=True)
    reject(cutover, "outstanding remote effect blocks cutover")
    sql(f"UPDATE {database}.authority SET outstanding=0 WHERE tenant='tenant-a';", controller=True)
    sql(f"UPDATE {database}.source_grant SET revoked=1 WHERE tenant='tenant-a';", controller=True)
    reject(cutover, "revoked source consent blocks final cutover")
    sql(f"UPDATE {database}.source_grant SET revoked=0 WHERE tenant='tenant-a';", controller=True)
    with ThreadPoolExecutor(max_workers=2) as pool:
        results = list(pool.map(lambda _: sql(cutover, success=False), range(2)))
    dbck(sum(r.returncode == 0 for r in results) == 1 and all(r.returncode == 0 or "ERROR 1644 " in r.stderr for r in results), "two concurrent cutovers admit exactly one")
    dbck(value(f"SELECT CONCAT(writer,':',source_ref,':',revision,':',frozen) FROM {database}.authority WHERE tenant='tenant-a'") == "kuyumcu_erp:kuyumcu-local:2:0" and value(f"SELECT COUNT(*) FROM {database}.cutover_receipt") == "1", "writer epoch and cutover receipt commit together")
    reject(f"CALL {database}.live_write('tenant-a','store-a','source-a','source_erp',1);", "old writer epoch rejected after cutover")
    reject(call(1), "old import authority cannot resume after writer revision change")
    sql(f"CALL {database}.live_write('tenant-a','store-a','kuyumcu-local','kuyumcu_erp',2);")
    dbck(value(f"SELECT live_writes FROM {database}.authority WHERE tenant='tenant-a'") == "2", "only current writer passes fence before and after transfer")
    dbck(value(f"SELECT CONCAT(writer,':',revision,':',frozen,':',live_writes) FROM {database}.authority WHERE tenant='tenant-b'") == "source_erp:1:0:0", "another tenant writer remains unchanged")
    for table in protected:
        dbck(value("SELECT COUNT(*) FROM " + table) == before[table], "historical copy does not post to " + table)
    print("MariaDB private-copy/fencing fixture only; actual source freeze, final delta, signer service, full physical mapping and domain cutover remain open.")


if __name__ == "__main__":
    parser = argparse.ArgumentParser()
    parser.add_argument("--contract-only", action="store_true")
    args = parser.parse_args()
    request, grant, plan, key = run_contract()
    if not args.contract_only:
        run_mariadb(request, grant, plan, key)
    print(f"SOURCE MIGRATION RESULT: {len(CHECKS['contract'])} contract + {len(CHECKS['mariadb'])} MariaDB = {sum(map(len, CHECKS.values()))} distinct checks; isolated prototype, not production acceptance.")
