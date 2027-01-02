#!/usr/bin/env python3
"""Static API scope-binding contract checks; not runtime authorization evidence."""
from __future__ import annotations

import json
from pathlib import Path

SPEC = json.loads(Path("contracts/openapi-v1.json").read_text(encoding="utf-8"))
METHODS = {"get", "post", "put", "patch", "delete", "head", "options", "trace"}

EXPECTED_PUBLIC = {
    ("post", "/auth/buyer/login"),
    ("post", "/auth/staff/login"),
    ("post", "/auth/admin/login"),
    ("post", "/auth/buyer/mfa"),
    ("post", "/auth/staff/mfa"),
    ("post", "/auth/admin/mfa"),
    ("post", "/auth/buyer/refresh"),
    ("post", "/auth/staff/refresh"),
    ("post", "/auth/admin/refresh"),
    ("get", "/public/categories"),
    ("get", "/public/variants"),
    ("get", "/public/offers"),
    ("get", "/public/offers/{id}"),
    ("get", "/public/rates"),
    ("get", "/public/offers/{id}/price-history"),
    ("get", "/public/offers/{id}/share-card"),
}

EXPECTED_BINDINGS = {
    "/staff/devices": {"branch_id"},
    "/staff/roles/assign": {"staff_id", "branch_id", "role_ids"},
    "/staff/stock/counts": {"warehouse_id", "lines[].unit_id"},
    "/staff/sales": {"warehouse_id", "lines[].unit_id", "party_id"},
    "/staff/sync/batches": {"device_id"},
    "/staff/diagnostics": {"device_id", "consent_ref", "redacted_asset_ref"},
    "/staff/support/requests": {"device_id", "consent_ref"},
    "/staff/media": {"branch_id"},
    "/buyer/support/requests": {"order_id"},
}

operations = {}
for path, path_item in SPEC["paths"].items():
    for method, operation in path_item.items():
        if method not in METHODS:
            continue
        key = (method, path)
        assert key not in operations, f"duplicate operation: {key}"
        operations[key] = operation
        security = operation.get("security")
        assert isinstance(security, list), f"security must be explicit: {key}"
        assert "x-required-permission" in operation, f"permission missing: {key}"
        if security:
            assert len(security) == 1 and len(security[0]) == 1, f"ambiguous security: {key}"
            scheme = next(iter(security[0]))
            assert scheme in SPEC["components"]["securitySchemes"], (key, scheme)
        else:
            assert key in EXPECTED_PUBLIC, f"unexpected anonymous operation: {key}"

assert {key for key, op in operations.items() if not op["security"]} == EXPECTED_PUBLIC
assert len(EXPECTED_PUBLIC) == 16

# Every business mutation is retry-safe by contract; auth challenges use their own
# single-use challenge/refresh semantics and are the only mutation exception.
mutations = 0
for (method, path), operation in operations.items():
    if method not in {"post", "put", "patch", "delete"} or path.startswith("/auth/"):
        continue
    mutations += 1
    headers = [
        parameter for parameter in operation.get("parameters", [])
        if parameter.get("in") == "header" and parameter.get("name", "").lower() == "idempotency-key"
    ]
    assert len(headers) == 1 and headers[0].get("required") is True, (method, path)
    schema = headers[0].get("schema", {})
    assert schema.get("type") == "string" and schema.get("minLength", 0) >= 8
    assert schema.get("maxLength", 10**9) <= 128
assert mutations == 79, mutations

for path, expected_selectors in EXPECTED_BINDINGS.items():
    operation = SPEC["paths"][path]["post"]
    binding = operation.get("x-scope-binding")
    assert binding, f"scope-binding contract missing: {path}"
    assert set(binding.get("selectors", [])) == expected_selectors, (path, binding)
    assert binding.get("failure_mode") == "deny", path
    assert binding.get("must_revalidate_against"), path
    assert binding.get("deny_if"), path

# Client-supplied owner identifiers must never become authoritative request data.
for (method, path), operation in operations.items():
    body = operation.get("requestBody", {}).get("content", {}).get("application/json", {}).get("schema", {})
    ref = body.get("$ref")
    if not ref or not ref.startswith("#/components/schemas/"):
        continue
    name = ref.rsplit("/", 1)[-1]
    schema = SPEC["components"]["schemas"][name]
    properties = schema.get("properties", {})
    assert not ({"tenant_id", "customer_id"} & set(properties)), (path, name)
buyer = SPEC["components"]["schemas"]["BuyerSupportCreateRequest"]["properties"]
assert not ({"tenant_id", "customer_id", "buyer_id", "seller_id"} & set(buyer))
buyer_op = SPEC["paths"]["/buyer/support/requests"]["post"]
assert buyer_op["security"] == [{"buyer": []}]
assert buyer_op["x-required-permission"] == "support.create"
assert any(p["name"] == "Idempotency-Key" and p["in"] == "header" and p["required"] for p in buyer_op["parameters"])

# Role assignment is a privileged operation, not a generic staff self-service action.
role_op = SPEC["paths"]["/staff/roles/assign"]["post"]
assert role_op["x-required-permission"] == "role.assign"
role_binding = role_op["x-scope-binding"]
assert any("role ceiling" in rule for rule in role_binding["must_revalidate_against"])
assert any("self-escalation" in rule for rule in role_binding["deny_if"])

print(f"API scope contract verified: {len(operations)} operations; {len(EXPECTED_PUBLIC)} explicit anonymous auth/public operations; {len(EXPECTED_BINDINGS)} selector-binding contracts; {mutations} idempotent business mutations.")
print("This is static contract verification only; it does not prove a live API handler or runtime authorization.")
