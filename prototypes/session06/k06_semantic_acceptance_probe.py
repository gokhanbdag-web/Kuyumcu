#!/usr/bin/env python3
"""K06 design-level semantic ownership matrix checks; never runtime acceptance."""
from __future__ import annotations

import json
from pathlib import Path

MODEL = json.loads(Path("contracts/physical-model-v0.2.json").read_text(encoding="utf-8"))
SPEC = json.loads(Path("contracts/openapi-v1.json").read_text(encoding="utf-8"))
MATRIX = json.loads(Path("contracts/06-SEMANTIC-ACCEPTANCE.json").read_text(encoding="utf-8"))
METHODS = {"get", "post", "put", "patch", "delete", "head", "options", "trace"}

assert MATRIX["version"] == "1.0.0"
profiles = MATRIX["profiles"]
required_profile_fields = {"owner", "actor", "scope", "invariants", "failure"}
for name, profile in profiles.items():
    assert required_profile_fields <= profile.keys(), (name, profile.keys())
    assert isinstance(profile["invariants"], list) and len(profile["invariants"]) >= 3, name
    assert all(isinstance(item, str) and len(item) >= 20 for item in profile["invariants"]), name
    assert isinstance(profile["failure"], str) and len(profile["failure"]) >= 30, name

table_profiles = MATRIX["table_profiles"]
model_tables = MODEL["tables"]
assert len(model_tables) == MODEL["metrics"]["tables"] == 179
assert set(table_profiles) == set(model_tables), {
    "missing": sorted(set(model_tables) - set(table_profiles)),
    "unknown": sorted(set(table_profiles) - set(model_tables)),
}
for table, profile_name in table_profiles.items():
    assert profile_name in profiles, (table, profile_name)
    domain = model_tables[table]["domain"]
    assert profiles[profile_name]["owner"] == domain, (table, domain, profile_name)
    cols = {column["n"]: column for column in model_tables[table]["cols"]}
    assert len(cols) == len(model_tables[table]["cols"]), ("duplicate column", table)
    assert all(key in cols and not cols[key]["null"] for key in model_tables[table]["keys"]), table
    assert all(column in cols for unique in model_tables[table]["u"] for column in unique), ("unique column", table)
    assert all(column in cols for index in model_tables[table]["idx"] for column in index), ("index column", table)
    assert all(isinstance(check, str) and check.strip() for check in model_tables[table]["checks"]), ("empty check", table)
    for fk in model_tables[table]["fk"]:
        target = model_tables[fk["target"]]
        assert len(fk["l"]) == len(fk["r"]) > 0, ("foreign-key arity", table, fk)
        assert all(column in cols for column in fk["l"]), ("foreign-key source column", table, fk)
        assert fk["r"] in [target["keys"], *target["u"]], (table, fk)
        target_cols = {column["n"]: column for column in target["cols"]}
        assert all(column in target_cols for column in fk["r"]), ("foreign-key target column", table, fk)
        assert all(cols[left]["t"] == target_cols[right]["t"] for left, right in zip(fk["l"], fk["r"])), (table, fk)

# High-consequence cross-domain invariants are asserted against the actual model,
# not merely named in the semantic matrix.
commission = model_tables["commission"]
assert any(
    fk["l"] == ["tenant_id", "order_line_id", "order_id", "target_app_id", "source_category_id", "tariff_version", "currency"]
    and fk["target"] == "order_line_tariff_snapshot"
    and fk["r"] == ["tenant_id", "order_line_id", "order_id", "target_app_id", "source_category_id", "tariff_version", "currency"]
    for fk in commission["fk"]
)
assert ["tenant_id", "order_line_id"] in commission["u"]
support = model_tables["support_message"]
support_cols = {column["n"]: column for column in support["cols"]}
assert "sender_ref" not in support_cols
assert all(name in support_cols for name in ("sender_customer_id", "sender_tenant_id", "sender_staff_id", "sender_admin_id"))
assert all(any(fk["l"] == left and fk["target"] == target and fk["r"] == right for fk in support["fk"])
           for left, target, right in [
               (["sender_customer_id"], "customer", ["id"]),
               (["sender_tenant_id", "sender_staff_id"], "staff", ["tenant_id", "id"]),
               (["sender_admin_id"], "platform_admin", ["id"]),
               (["ticket_id", "sender_customer_id"], "support_ticket", ["id", "customer_id"]),
               (["ticket_id", "sender_tenant_id"], "support_ticket", ["id", "tenant_id"]),
           ])
assert any("sender_kind='buyer'" in check and "sender_admin_id IS NULL" in check for check in support["checks"])
assert next(column for column in support["cols"] if column["n"] == "ciphertext")["null"] is True
assert any("ciphertext IS NULL" in check and "redacted_at IS NOT NULL" in check for check in support["checks"])
assert "wrapped_key" in {column["n"] for column in support["cols"]}
assert any("wrapped_key IS NULL" in check and "OCTET_LENGTH(wrapped_key)" in check for check in support["checks"])
legal_hold = model_tables["support_legal_hold"]
assert ["ticket_id"] in legal_hold["u"]
assert any(fk["l"] == ["ticket_id"] and fk["target"] == "support_ticket" for fk in legal_hold["fk"])
assert any(fk["l"] == ["actor_admin_id"] and fk["target"] == "platform_admin" for fk in legal_hold["fk"])
hold_events = model_tables["support_legal_hold_event"]
assert any("action IN ('placed','released')" in check for check in hold_events["checks"])
assert any(fk["l"] == ["ticket_id"] and fk["target"] == "support_ticket" for fk in hold_events["fk"])
assert any(fk["l"] == ["actor_admin_id"] and fk["target"] == "platform_admin" for fk in hold_events["fk"])

assert next(column for column in model_tables["import_row"]["cols"] if column["n"] == "target_ref")["null"] is True
assert any(fk["l"] == ["tenant_ref", "device_ref"] and fk["target"] == "device" for fk in model_tables["diagnostics_event"]["fk"])
assert any(fk["l"] == ["tenant_ref", "device_ref"] and fk["target"] == "device" for fk in model_tables["support_grant"]["fk"])

operation_rules = MATRIX["operation_rules"]
operation_count = 0
operation_ids = set()
for path, path_item in SPEC["paths"].items():
    for method, operation in path_item.items():
        if method.lower() not in METHODS:
            continue
        operation_count += 1
        operation_id = operation["operationId"]
        assert operation_id not in operation_ids, operation_id
        operation_ids.add(operation_id)
        assert operation_id in operation_rules, ("unmapped operation", method, path, operation_id)
        rule = operation_rules[operation_id]
        assert rule["method"] == method.upper() and rule["path"] == path, (operation_id, rule["method"], rule["path"], method, path)
        assert rule["tags"] == operation.get("tags", []), (operation_id, rule["tags"], operation.get("tags", []))
        assert rule["summary"] == operation.get("summary", operation_id), operation_id
        if operation_id in {"createBuyerSupportRequest", "manageSupportLegalHold"}:
            assert rule["description"] == operation.get("description"), operation_id
            assert rule["response_statuses"] == sorted(operation.get("responses", {}).keys()), operation_id
        assert rule["permission"] == operation.get("x-required-permission"), operation_id
        assert rule["security"] == operation.get("security", []), operation_id
        assert rule["scope_binding"] == operation.get("x-scope-binding"), operation_id
        body_schema = operation.get("requestBody", {}).get("content", {}).get("application/json", {}).get("schema", {})
        expected_schema = body_schema.get("$ref", "").rsplit("/", 1)[-1] or None
        assert rule["request_schema"] == expected_schema, (operation_id, rule["request_schema"], expected_schema)
        assert rule["profile"] in profiles, (operation_id, rule["profile"])
        for field in ("actor", "scope", "idempotency", "audit", "failure"):
            assert isinstance(rule[field], str) and len(rule[field]) >= 20, (operation_id, field)
        assert operation.get("x-required-permission"), operation_id
        assert isinstance(operation.get("security"), list), operation_id
        assert operation.get("responses") and "200" in operation["responses"], operation_id
        for response in operation["responses"].values():
            schema = response.get("content", {}).get("application/json", {}).get("schema")
            if schema and "$ref" in schema:
                assert schema["$ref"].startswith("#/components/schemas/"), (operation_id, schema)
                name = schema["$ref"].rsplit("/", 1)[-1]
                assert name in SPEC["components"]["schemas"], (operation_id, name)
        body = operation.get("requestBody", {}).get("content", {}).get("application/json", {}).get("schema", {})
        if "$ref" in body:
            name = body["$ref"].rsplit("/", 1)[-1]
            assert name in SPEC["components"]["schemas"], (operation_id, name)
            properties = SPEC["components"]["schemas"][name].get("properties", {})
            assert not ({"tenant_id", "customer_id"} & set(properties)), (operation_id, name)
assert operation_count == 118 == len(operation_ids)
assert set(operation_rules) == operation_ids

print(f"PASS K06 semantic ownership matrix: {len(table_profiles)} physical tables / {len(profiles)} invariant profiles / {operation_count} OpenAPI operations.")
print("PASS critical relational semantics: commission snapshot, typed support sender/ticket ownership, import quarantine, diagnostics and support device scope.")
print("Design trace only: no live handler, provider, key custody, device, legal, DR or production acceptance is inferred.")
