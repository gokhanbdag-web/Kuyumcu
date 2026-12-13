"""Session 06 candidate protocol only: no real source adapter, Hub or domain posting.

The grant is loaded from a trusted fixture registry, never supplied by a caller.
HMAC keys are generated at runtime by the probe; production signer/key custody and
cross-runtime interoperability remain separate acceptance gates.
"""
from __future__ import annotations

import hashlib
import hmac
import json
import re
from decimal import Decimal

SOURCE_KINDS = frozenset({"own_erp", "web_integration", "external_erp"})
CAPABILITIES = frozenset({"file_once", "api_once", "api_continuous", "db_once"})
STOCK_WRITERS = {"own_erp": "kuyumcu_erp", "web_integration": "kodpazar_stock", "external_erp": "source_erp"}
SCOPE_FIELDS = frozenset({"tenant", "app", "sector", "target", "store", "actor", "source_kind",
                          "source_ref", "source_version", "grant_version", "device_id", "device_epoch"})
REQUEST_FIELDS = SCOPE_FIELDS | {"route", "capability", "consent_ref"}
ROW_FIELDS = frozenset({"source_id", "kind", "quantity", "unit", "amount", "currency"})
IDENTIFIER = re.compile(r"[A-Za-z0-9][A-Za-z0-9_.:-]{0,79}\Z")
SECRET_FIELD = re.compile(r"password|parola|sifre|şifre|secret|token|api[_-]?key|access[_-]?key|cvv|pan\b|card[_-]?number", re.I)
HEX_DIGEST = re.compile(r"[0-9a-f]{64}\Z")
PLAN_FIELDS = frozenset({"contract_version", "admission", "mapping", "mapping_version", "source_digest", "source_rows", "rows", "quarantine", "quantity_totals", "amount_totals", "destination", "historical_effects"})
NORMALIZED_FIELDS = frozenset({"row_no", "source_id", "kind", "unit", "quantity_minor", "amount_minor", "currency", "record_digest"})
QUARANTINE_REASONS = frozenset({"UNMAPPED_OR_MISSING_FIELD", "SECRET_FIELD", "UNSAFE_OR_INVALID_FIELD", "SOURCE_ID_OR_ENTITY", "DUPLICATE_SOURCE_ID", "UNIT_OR_CURRENCY_UNSUPPORTED", "EXACT_DECIMAL_REQUIRED", "INDIVISIBLE_UNIT", "HISTORICAL_SALE_QUANTITY"})


class Rejected(ValueError):
    """A bounded rejection code; never include source contents or credentials."""


def canonical(value: object) -> bytes:
    try:
        return json.dumps(value, ensure_ascii=False, sort_keys=True, separators=(",", ":"), allow_nan=False).encode("utf-8")
    except (TypeError, ValueError, OverflowError, UnicodeError, RecursionError):
        raise Rejected("SOURCE_ENCODING") from None


def digest(value: object) -> str:
    return hashlib.sha256(canonical(value)).hexdigest()


def positive_version(value: object) -> bool:
    return type(value) is int and 0 < value <= 2**63 - 1


def admit(request: dict, grant: dict, now: int, *, target: str = "kuyumcu", sector: str = "jewelry") -> dict:
    """Validate a request against a trusted, versioned, currently active grant."""
    if not isinstance(request, dict) or set(request) != REQUEST_FIELDS:
        raise Rejected("REQUEST_FIELDS")
    if not isinstance(grant, dict) or grant.get("active") is not True or type(now) is not int or type(grant.get("expires_at")) is not int or now >= grant["expires_at"]:
        raise Rejected("GRANT_INACTIVE_OR_EXPIRED")
    if request["route"] != "kodpazar" or request["target"] != target or request["sector"] != sector:
        raise Rejected("ROUTE_TARGET_SECTOR")
    if not isinstance(request["source_kind"], str) or not isinstance(request["capability"], str) or request["source_kind"] not in SOURCE_KINDS or request["capability"] not in CAPABILITIES:
        raise Rejected("UNSUPPORTED_CAPABILITY")
    if request["capability"] not in grant.get("capabilities", ()):
        raise Rejected("CAPABILITY_NOT_GRANTED")
    for field in SCOPE_FIELDS - {"grant_version", "device_id", "device_epoch"}:
        if not isinstance(request[field], str) or not IDENTIFIER.fullmatch(request[field]):
            raise Rejected("SCOPE_VALUE")
    if not positive_version(request["grant_version"]):
        raise Rejected("GRANT_VERSION")
    if request["source_kind"] == "own_erp":
        if not isinstance(request["device_id"], str) or not IDENTIFIER.fullmatch(request["device_id"]) or not positive_version(request["device_epoch"]):
            raise Rejected("DEVICE_BINDING_REQUIRED")
    elif request["device_id"] is not None or request["device_epoch"] is not None:
        raise Rejected("UNEXPECTED_DEVICE_AUTHORITY")
    trusted_scope = grant.get("scope", {})
    if set(trusted_scope) != SCOPE_FIELDS or any(request[k] != trusted_scope[k] for k in SCOPE_FIELDS):
        raise Rejected("SCOPE_OR_VERSION_MISMATCH")
    if not isinstance(request["consent_ref"], str) or not IDENTIFIER.fullmatch(request["consent_ref"]) or request["consent_ref"] != grant.get("consent_ref"):
        raise Rejected("OWNER_CONSENT_REQUIRED")
    # A source choice is not a write-authority transfer. Return its expected role;
    # the persisted authority registry must still authorize each actual write.
    return {**request, "expected_writer": STOCK_WRITERS[request["source_kind"]]}


def exact_minor(raw: object, precision: int, *, integer: bool = False) -> int:
    if type(precision) is not int or not 0 < precision <= 8 or not isinstance(raw, str) or not re.fullmatch(r"(?:0|[1-9][0-9]{0,11})(?:\.[0-9]{1," + str(precision) + r"})?", raw):
        raise Rejected("EXACT_DECIMAL_REQUIRED")
    value = Decimal(raw)
    if integer and value != value.to_integral_value():
        raise Rejected("INDIVISIBLE_UNIT")
    return int(value * (10**precision))


def make_plan(request: dict, grant: dict, now: int, rows: list, mapping: dict, mapping_version: int) -> dict:
    admission = admit(request, grant, now)
    if request["source_kind"] != "own_erp":
        raise Rejected("PRIVATE_IMPORT_REQUIRES_OWN_ERP")
    if request["capability"] == "api_continuous":
        raise Rejected("CONTINUOUS_IS_NOT_ONE_OFF_IMPORT")
    if not positive_version(mapping_version) or not isinstance(mapping, dict) or set(mapping) != ROW_FIELDS:
        raise Rejected("MAPPING_FIELDS_OR_VERSION")
    if any(not isinstance(v, str) or not IDENTIFIER.fullmatch(v) or SECRET_FIELD.search(v) for v in mapping.values()) or len(set(mapping.values())) != len(ROW_FIELDS):
        raise Rejected("MAPPING_MUST_BE_EXPLICIT_AND_UNIQUE")
    if not isinstance(rows, list) or not 1 <= len(rows) <= 100:
        raise Rejected("SOURCE_ROW_BOUND")
    raw_bytes = canonical(rows)
    if len(raw_bytes) > 65536:
        raise Rejected("SOURCE_BYTE_BOUND")
    normalized, quarantine, seen = [], [], set()
    quantity_totals, amount_totals = {}, {}
    for number, raw in enumerate(rows, 1):
        try:
            if not isinstance(raw, dict) or set(raw) != set(mapping.values()):
                raise Rejected("UNMAPPED_OR_MISSING_FIELD")
            if any(SECRET_FIELD.search(k) for k in raw):
                raise Rejected("SECRET_FIELD")
            row = {field: raw[source] for field, source in mapping.items()}
            if any(not isinstance(v, str) or not v or len(v) > 250 or re.match(r"\s*[=+@-]", v) or "<" in v or ">" in v or "\0" in v for v in row.values()):
                raise Rejected("UNSAFE_OR_INVALID_FIELD")
            if not IDENTIFIER.fullmatch(row["source_id"]) or row["kind"] not in {"stock", "history_sale"}:
                raise Rejected("SOURCE_ID_OR_ENTITY")
            identity = (row["kind"], row["source_id"])
            if identity in seen:
                raise Rejected("DUPLICATE_SOURCE_ID")
            seen.add(identity)
            if row["unit"] not in {"g", "piece"} or row["currency"] not in {"TRY", "USD", "EUR"}:
                raise Rejected("UNIT_OR_CURRENCY_UNSUPPORTED")
            quantity = exact_minor(row["quantity"], 8, integer=row["unit"] == "piece")
            amount = exact_minor(row["amount"], 4)
            if row["kind"] == "history_sale" and quantity == 0:
                raise Rejected("HISTORICAL_SALE_QUANTITY")
            record = {"row_no": number, "source_id": row["source_id"], "kind": row["kind"], "unit": row["unit"],
                      "quantity_minor": quantity, "amount_minor": amount, "currency": row["currency"]}
            record["record_digest"] = digest({k: v for k, v in record.items() if k != "row_no"})
            normalized.append(record)
            quantity_totals[row["unit"]] = quantity_totals.get(row["unit"], 0) + quantity
            amount_totals[row["currency"]] = amount_totals.get(row["currency"], 0) + amount
        except Rejected as error:
            quarantine.append({"row_no": number, "reason": str(error)})
    return {"contract_version": 1, "admission": admission, "mapping": dict(mapping), "mapping_version": mapping_version,
            "source_digest": hashlib.sha256(raw_bytes).hexdigest(), "source_rows": len(rows), "rows": normalized,
            "quarantine": quarantine, "quantity_totals": quantity_totals, "amount_totals": amount_totals,
            "destination": "local_private_erp", "historical_effects": {"new_order": 0, "commission": 0, "fiscal_document": 0, "stock_movement": 0}}


def validate_plan(plan: dict) -> None:
    """Recheck persisted plans before signing or projecting; never trust a JSON cast."""
    if not isinstance(plan, dict) or set(plan) != PLAN_FIELDS or type(plan["contract_version"]) is not int or plan["contract_version"] != 1:
        raise Rejected("PLAN_FIELDS_OR_VERSION")
    if type(plan["source_rows"]) is not int or not 1 <= plan["source_rows"] <= 100 or not isinstance(plan["rows"], list) or not isinstance(plan["quarantine"], list):
        raise Rejected("PLAN_ROW_BOUND")
    admission = plan["admission"]
    if not isinstance(admission, dict) or set(admission) != REQUEST_FIELDS | {"expected_writer"}:
        raise Rejected("PLAN_ADMISSION")
    request = {k: admission[k] for k in REQUEST_FIELDS}
    # This validates the shape, not source authorization. verify_approval separately
    # loads the actual current grant; callers must never treat this as a grant.
    shape_grant = {"active": True, "expires_at": 1, "scope": {k: request[k] for k in SCOPE_FIELDS}, "capabilities": CAPABILITIES, "consent_ref": request["consent_ref"]}
    if admit(request, shape_grant, 0) != admission or request["capability"] == "api_continuous" or request["source_kind"] != "own_erp":
        raise Rejected("PLAN_ADMISSION")
    mapping = plan["mapping"]
    if not positive_version(plan["mapping_version"]) or not isinstance(mapping, dict) or set(mapping) != ROW_FIELDS or any(not isinstance(v, str) or not IDENTIFIER.fullmatch(v) or SECRET_FIELD.search(v) for v in mapping.values()) or len(set(mapping.values())) != len(ROW_FIELDS):
        raise Rejected("PLAN_MAPPING")
    if not isinstance(plan["source_digest"], str) or not HEX_DIGEST.fullmatch(plan["source_digest"]) or plan["destination"] != "local_private_erp":
        raise Rejected("PLAN_DESTINATION_OR_DIGEST")
    effects = plan["historical_effects"]
    if not isinstance(effects, dict) or set(effects) != {"new_order", "commission", "fiscal_document", "stock_movement"} or any(type(v) is not int or v != 0 for v in effects.values()):
        raise Rejected("HISTORICAL_SIDE_EFFECT")
    numbers, identities, quantities, amounts = set(), set(), {}, {}
    for row in plan["rows"]:
        if not isinstance(row, dict) or set(row) != NORMALIZED_FIELDS:
            raise Rejected("NORMALIZED_ROW_FIELDS")
        if type(row["row_no"]) is not int or not 1 <= row["row_no"] <= plan["source_rows"] or row["row_no"] in numbers:
            raise Rejected("NORMALIZED_ROW_NUMBER")
        if not all(isinstance(row[k], str) for k in ("source_id", "kind", "unit", "currency", "record_digest")) or not IDENTIFIER.fullmatch(row["source_id"]) or row["kind"] not in {"stock", "history_sale"} or row["unit"] not in {"g", "piece"} or row["currency"] not in {"TRY", "USD", "EUR"}:
            raise Rejected("NORMALIZED_ROW_SCOPE")
        identity = (row["kind"], row["source_id"])
        if identity in identities or type(row["quantity_minor"]) is not int or not 0 <= row["quantity_minor"] < 10**20 or type(row["amount_minor"]) is not int or not 0 <= row["amount_minor"] < 10**16:
            raise Rejected("NORMALIZED_ROW_VALUE")
        if row["unit"] == "piece" and row["quantity_minor"] % 10**8 or row["kind"] == "history_sale" and row["quantity_minor"] == 0:
            raise Rejected("NORMALIZED_ROW_UNIT")
        expected = digest({k: v for k, v in row.items() if k not in {"row_no", "record_digest"}})
        if not HEX_DIGEST.fullmatch(row["record_digest"]) or not hmac.compare_digest(row["record_digest"], expected):
            raise Rejected("NORMALIZED_ROW_DIGEST")
        numbers.add(row["row_no"])
        identities.add(identity)
        quantities[row["unit"]] = quantities.get(row["unit"], 0) + row["quantity_minor"]
        amounts[row["currency"]] = amounts.get(row["currency"], 0) + row["amount_minor"]
    for item in plan["quarantine"]:
        if not isinstance(item, dict) or set(item) != {"row_no", "reason"} or type(item["row_no"]) is not int or not 1 <= item["row_no"] <= plan["source_rows"] or item["row_no"] in numbers or not isinstance(item["reason"], str) or item["reason"] not in QUARANTINE_REASONS:
            raise Rejected("QUARANTINE_RECORD")
        numbers.add(item["row_no"])
    if numbers != set(range(1, plan["source_rows"] + 1)):
        raise Rejected("PLAN_MISSING_ROW")
    for key, expected in (("quantity_totals", quantities), ("amount_totals", amounts)):
        actual = plan[key]
        if not isinstance(actual, dict) or any(type(v) is not int for v in actual.values()) or actual != expected:
            raise Rejected("PLAN_RECONCILIATION")


def approve(plan: dict, owner: str, signer_key: bytes) -> dict:
    validate_plan(plan)
    if not isinstance(signer_key, bytes) or len(signer_key) < 32:
        raise Rejected("SIGNER_KEY")
    if not plan["rows"] or plan["quarantine"] or len(plan["rows"]) != plan["source_rows"]:
        raise Rejected("QUARANTINE_OR_INCOMPLETE_RECONCILIATION")
    if owner != plan["admission"]["actor"]:
        raise Rejected("OWNER_APPROVAL_SCOPE")
    body = {"plan_digest": digest(plan), "owner": owner, "contract_version": 1}
    return {**body, "signature": hmac.new(signer_key, canonical(body), hashlib.sha256).hexdigest()}


def verify_approval(plan: dict, receipt: dict, request: dict, grant: dict, now: int, signer_key: bytes) -> None:
    validate_plan(plan)
    current = admit(request, grant, now)
    if current != plan.get("admission") or plan.get("destination") != "local_private_erp":
        raise Rejected("PREVIEW_CONTEXT_CHANGED")
    if not isinstance(receipt, dict) or set(receipt) != {"plan_digest", "owner", "contract_version", "signature"}:
        raise Rejected("APPROVAL_FIELDS")
    if type(receipt["contract_version"]) is not int or receipt["contract_version"] != 1 or not isinstance(receipt["signature"], str) or not HEX_DIGEST.fullmatch(receipt["signature"]):
        raise Rejected("APPROVAL_TYPED_SIGNATURE")
    expected = approve(plan, current["actor"], signer_key)
    if any(receipt[k] != expected[k] for k in ("plan_digest", "owner", "contract_version")) or not isinstance(receipt["signature"], str) or not hmac.compare_digest(receipt["signature"], expected["signature"]):
        raise Rejected("APPROVAL_SIGNATURE_OR_DIGEST")


def public_progress(plan: dict, processed: int, state: str) -> dict:
    """An allowlisted aggregate, not a serializer for private source records."""
    validate_plan(plan)
    if type(processed) is not int or not 0 <= processed <= plan["source_rows"] or not isinstance(state, str) or state not in {"preview", "paused", "complete", "cancelled"}:
        raise Rejected("PROGRESS_STATE")
    if state == "complete" and (processed != plan["source_rows"] or plan["quarantine"]):
        raise Rejected("PROGRESS_NOT_RECONCILED")
    return {"contract_version": 1, "state": state, "source_rows": plan["source_rows"], "processed_rows": processed,
            "quarantine_rows": len(plan["quarantine"])}
