# 002/852 — I02 K06 item-level trace and candidate decision v0.3.6
02 Jan 2027 current candidate v0.3.7: **179 tables / 1,238 columns / 386 FK / 115 unique / 71 CHECK / 468 indexes; OpenAPI 118 operations / 115 paths / 130 schemas**. The table/operation inventory below is retained as the trace source. The finite K06 semantic design review is now complete on PR #19 and is summarized in [06-FINAL-ARCHITECTURE-ACCEPTANCE.md](06-FINAL-ARCHITECTURE-ACCEPTANCE.md): 29 invariant profiles, exact 179/179 table mapping, exact 118/118 operation contract mapping, and A01–A13 design/prototype dispositions. This is not a claim that every route has a production handler or that every later domain implementation is complete. Runtime proofs stay with their owning implementation sessions. The historical generated-inventory wording from earlier candidate notes is superseded. All FK type/arity/unique-target and same-tenant column pairs are checked in the model; exact-engine MariaDB DDL and regression CI are separate evidence. Historical origin: v0.2.5 baseline 163 tables and five additive candidate tables.

## API operation semantic trace — principal-bound selectors (31.12.2026)

The original 117-operation trace was a structural inventory; the current v0.3.7 candidate contains 118 operations and the final K06 design/security contract review is recorded in the final acceptance document. This contract-level review does not substitute for later runtime handler tests. A separate API contract audit identified 16 deliberately anonymous operations (nine login/MFA/refresh operations and seven public read operations); all other operations must carry an explicit security scheme and `x-required-permission`. The anonymous set is allow-listed in `prototypes/session06/api_scope_contract_probe.py`; an accidental new anonymous route fails Specification CI.

Eight request operations accept client-selected object identifiers that must be treated only as lookup selectors, never as authority:
- `POST /staff/devices`: branch must be re-derived against staff tenant/membership; enrollment grant and new-key possession must be current and one-use.
- `POST /staff/roles/assign`: grantor and target staff/branch must share tenant; role.assign, role ceiling, target scope and version are revalidated; self-escalation and grants above the grantor's authority are denied.
- `POST /staff/stock/counts` and `POST /staff/sales`: warehouse, unit and party selectors are rebound to the authenticated staff tenant, branch and current warehouse assignment; stock writer/payment/ledger authority is checked server-side.
- `POST /staff/sync/batches`: device selector must equal the authenticated registered device, with current epoch, proof, cursor and replay state.
- `POST /staff/diagnostics` and `POST /staff/support/requests`: device and consent references must match the authenticated staff/device, purpose, requested scope, expiry and revocation state; assets must be redacted and same-device.
- `POST /buyer/support/requests`: optional order_id must resolve to an order owned by the authenticated buyer. Buyer/customer/tenant ownership identifiers are not accepted in the request body.

The OpenAPI operations now carry `x-scope-binding` declarations listing selectors, server-side revalidation requirements, deny conditions and fail-closed behavior. Specification CI checks these declarations, explicit anonymous routes, buyer support idempotency and the role-assignment privilege ceiling. This is a contract guardrail only: it does not implement handlers or prove runtime authorization. Auth login/MFA `device_id` fields are likewise untrusted selectors and must be bound to the issued challenge and registered device record; they cannot establish device identity by themselves.

Remaining production implementation proof belongs to the numbered runtime sessions: real handler-level tenant/branch/warehouse/role/device/consent binding, concurrency-safe role version and idempotency, denial audit, and negative integration tests against live service repositories. The K06 finite design review is complete on PR #19 candidate; this is not production route activation and does not start K07 before normal PR/Main integration.

## Table-by-table (179 tables)
| Table | Domain | PK | cols/FK/unique/check/index | Gate / implementation | Remaining semantic risk or change |
|---|---|---|---|---|---|
| tenant | identity | id | 4/0/0/0/1 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| branch | identity | tenant_id, id | 5/1/1/0/2 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| warehouse | identity | tenant_id, id | 5/2/1/0/3 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| staff | identity | tenant_id, id | 6/1/1/0/2 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| staff_branch | identity | tenant_id, staff_id, branch_id | 4/3/0/0/4 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| role | identity | tenant_id, id | 4/1/1/0/1 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| permission | identity | id | 4/0/1/0/0 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| role_permission | identity | tenant_id, role_id, permission_id | 4/3/0/0/3 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| staff_role | identity | tenant_id, staff_id, role_id, branch_id | 5/4/0/0/4 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| device | identity | tenant_id, id | 7/2/1/0/3 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| staff_session | identity | tenant_id, id | 7/3/1/0/3 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| mfa_factor | identity | tenant_id, id | 6/2/0/0/3 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| seller_application | identity | tenant_id, id | 5/2/0/0/3 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| verification_document | identity | tenant_id, id | 7/2/0/0/2 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| customer | identity | id | 4/0/1/0/1 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| customer_session | identity | id | 4/1/1/0/1 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| customer_mfa | identity | id | 5/1/0/0/2 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| platform_admin | identity | id | 5/0/1/0/1 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| admin_session | identity | id | 5/1/1/0/1 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| admin_mfa | identity | id | 5/1/0/0/2 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| admin_role | identity | id | 3/0/1/0/0 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| admin_role_member | identity | admin_id, role_id | 2/2/0/0/2 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| admin_role_permission | identity | role_id, permission_id | 2/2/0/0/2 | A01/A06 / K07–12 | principal lifecycle, role, tenant and revocation; structural only |
| category | catalog | id | 6/1/1/0/2 | A01/A10 / K13–15 | canonical projection, hierarchy and publish policy; structural only |
| attribute | catalog | id | 5/0/1/0/0 | A01/A10 / K13–15 | canonical projection, hierarchy and publish policy; structural only |
| attribute_value | catalog | id | 4/1/1/0/1 | A01/A10 / K13–15 | canonical projection, hierarchy and publish policy; structural only |
| category_attribute | catalog | category_id, attribute_id | 4/2/0/0/2 | A01/A10 / K13–15 | canonical projection, hierarchy and publish policy; structural only |
| metal | catalog | id | 3/0/1/0/0 | A01/A10 / K13–15 | canonical projection, hierarchy and publish policy; structural only |
| purity | catalog | id | 4/1/1/0/1 | A01/A10 / K13–15 | canonical projection, hierarchy and publish policy; structural only |
| canonical_product | catalog | id | 6/1/1/0/2 | A01/A10 / K13–15 | canonical projection, hierarchy and publish policy; structural only |
| canonical_variant | catalog | id | 4/1/1/0/1 | A01/A10 / K13–15 | canonical projection, hierarchy and publish policy; structural only |
| variant_attribute | catalog | variant_id, attribute_id | 4/3/0/1/3 | A01/A10 / K13–15 | canonical projection, hierarchy and publish policy; structural only |
| sarrafiye_spec | catalog | id | 7/2/1/0/2 | A01/A10 / K13–15 | canonical projection, hierarchy and publish policy; structural only |
| media_asset | catalog | id | 6/0/1/0/0 | A01/A10 / K13–15 | canonical projection, hierarchy and publish policy; structural only |
| certificate_type | catalog | id | 4/0/1/0/0 | A01/A10 / K13–15 | canonical projection, hierarchy and publish policy; structural only |
| product | erp | tenant_id, id | 7/2/1/0/2 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| product_certificate | erp | tenant_id, id | 6/3/1/0/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| product_measurement | erp | tenant_id, id | 10/3/0/1/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| product_media | erp | tenant_id, product_id, media_id | 4/3/0/0/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| publication | erp | tenant_id, id | 7/2/1/0/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| inventory_unit | erp | tenant_id, id | 9/4/1/1/5 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| inventory_lot | erp | tenant_id, id | 6/3/1/0/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| stock_bucket | erp | tenant_id, id | 10/3/1/2/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| stock_movement | erp | tenant_id, id | 9/4/0/1/4 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| stock_allocation | erp | tenant_id, id | 11/3/2/2/4 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| serial_claim | erp | tenant_id, unit_id | 4/4/0/0/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| reservation | erp | tenant_id, id | 8/2/0/1/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| transfer | erp | tenant_id, id | 6/3/0/0/4 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| transfer_line | erp | tenant_id, id | 6/3/0/1/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| count_session | erp | tenant_id, id | 7/3/0/0/4 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| count_line | erp | tenant_id, id | 7/3/1/0/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| private_party | erp | tenant_id, id | 6/1/0/0/2 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| business_tx | erp | tenant_id, id | 10/4/1/0/5 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| business_line | erp | tenant_id, id | 9/5/0/0/5 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| payment_leg | erp | tenant_id, id | 8/2/0/1/2 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| ledger_account | erp | tenant_id, id | 7/3/1/0/4 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| journal | erp | tenant_id, id | 7/3/2/0/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| journal_line | erp | tenant_id, id | 7/5/0/1/5 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| cash_shift | erp | tenant_id, id | 7/4/0/0/5 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| cash_shift_balance | erp | tenant_id, shift_id, unit_code | 7/2/0/0/2 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| bank_connection_ref | erp | tenant_id, id | 5/1/0/0/2 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| bank_entry | erp | tenant_id, id | 7/2/1/0/2 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| bank_match | erp | tenant_id, id | 6/4/0/0/5 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| fiscal_document | erp | tenant_id, id | 8/2/0/0/3 | A01/A03/A04 / K17–38/K49–51 | A12: unknown outcome and one-use retry evidence |
| custody | erp | tenant_id, id | 7/3/0/0/4 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| custody_movement | erp | tenant_id, id | 7/3/0/0/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| refinery_batch | erp | tenant_id, id | 8/2/0/0/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| refinery_line | erp | tenant_id, id | 7/3/0/0/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| recipe | erp | tenant_id, id | 5/2/1/0/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| recipe_line | erp | tenant_id, id | 6/3/0/0/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| work_order | erp | tenant_id, id | 7/4/0/0/5 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| work_step | erp | tenant_id, id | 7/3/1/0/4 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| work_material | erp | tenant_id, id | 8/3/0/0/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| quality_case | erp | tenant_id, id | 7/3/0/0/4 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| staff_incentive | erp | tenant_id, id | 7/3/0/0/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| loyalty_event | erp | tenant_id, id | 6/3/0/0/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| deposit | erp | tenant_id, id | 9/4/0/0/5 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| rate_snapshot | erp | tenant_id, id | 10/2/0/1/2 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| price_rule | erp | tenant_id, id | 8/2/2/0/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| price_state | erp | tenant_id, product_id, channel | 9/5/0/1/5 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| integration_binding | erp | tenant_id, id | 6/1/2/0/2 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| integration_connection | erp | tenant_id, id | 7/2/2/0/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| external_mapping | erp | tenant_id, id | 7/3/1/0/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| external_order_ref | erp | tenant_id, id | 8/4/1/0/5 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| import_batch | erp | tenant_id, id | 6/2/1/0/3 | A01/A03/A04 / K17–38/K49–51 | A11: manifest approval and grant context; runtime revalidation |
| import_row | erp | tenant_id, id | 7/2/1/1/2 | A01/A03/A04 / K17–38/K49–51 | A11: nullable quarantine fixed; checkpoint and typed target reconciliation remain |
| equipment | erp | tenant_id, id | 7/2/0/0/3 | A01/A03/A04 / K17–38/K49–51 | A12: device/firmware/driver/protocol permissions and evidence |
| training_session | erp | tenant_id, id | 5/2/0/0/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| seller_public | commerce | tenant_id, id | 6/1/0/0/2 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| offer | commerce | tenant_id, id | 9/3/2/1/4 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| offer_stock | commerce | tenant_id, offer_id | 5/2/0/1/1 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| offer_media | commerce | tenant_id, offer_id, media_id | 4/3/0/0/3 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| cart | commerce | id | 4/1/1/0/2 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| cart_line | commerce | id | 7/4/0/1/3 | A01/A02/A03 / K39–48/K51 | customer_id duplicates authenticated cart owner; composite cart/customer FK; seller tenant+offer FK; one line per cart/tenant/offer |
| checkout | commerce | id | 6/3/2/0/4 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| customer_address | commerce | id | 4/1/1/0/2 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| order_header | commerce | tenant_id, id | 8/6/1/0/7 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| order_line | commerce | tenant_id, id | 8/3/1/1/3 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| payment_intent | commerce | id | 9/1/4/1/2 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| payment_event | commerce | id | 8/2/1/0/3 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| payment_allocation | commerce | tenant_id, id | 7/5/1/1/5 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| commerce_journal | commerce | tenant_id, id | 6/3/0/0/3 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| commerce_journal_line | commerce | tenant_id, id | 7/2/0/1/2 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| commission_rule | commerce | id | 5/0/0/0/1 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| commission | commerce | tenant_id, id | 12/4/2/2/5 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| settlement | commerce | tenant_id, id | 9/1/1/0/2 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| settlement_line | commerce | tenant_id, id | 6/5/0/0/5 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| shipment | commerce | tenant_id, id | 6/2/0/0/3 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| delivery_token | commerce | tenant_id, id | 6/2/0/0/2 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| return_case | commerce | tenant_id, id | 6/2/1/0/3 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| return_line | commerce | tenant_id, id | 8/5/1/1/5 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| refund | commerce | tenant_id, id | 12/6/2/1/7 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| dispute | commerce | tenant_id, id | 5/3/0/0/4 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| thread | commerce | tenant_id, id | 5/3/0/0/4 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| message | commerce | tenant_id, id | 6/2/0/0/2 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| moderation_case | commerce | tenant_id, id | 7/1/0/0/1 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| special_offer | commerce | tenant_id, id | 7/3/0/0/4 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| review | commerce | tenant_id, id | 7/3/0/1/4 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| question | commerce | tenant_id, id | 6/3/0/0/4 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| favorite | commerce | customer_id, tenant_id, offer_id | 4/3/0/0/3 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| notification_preference | commerce | customer_id, channel, topic | 5/1/0/0/1 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| notification | commerce | id | 5/1/0/0/2 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| campaign | commerce | tenant_id, id | 7/1/0/0/2 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| cms_page | commerce | id | 6/0/1/0/1 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| cms_menu_item | commerce | id | 5/2/0/0/3 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| b2b_request | commerce | tenant_id, id | 8/2/0/1/3 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| b2b_quote | commerce | tenant_id, id | 8/2/0/0/3 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| b2b_award | commerce | tenant_id, id | 7/1/0/0/2 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| warranty_case | commerce | tenant_id, id | 6/2/0/0/3 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| support_ticket | commerce | id | 6/2/1/0/3 | A01/A02/A03 / K39–48/K51 | customer-only, tenant-only or joint support scope; anonymous/unscoped ticket denied; buyer request now has buyer-authenticated route |
| support_message | commerce | id | 15/6/0/5/5 | A01/A02/A03 / K39–48/K51 | typed sender columns: buyer customer, seller/support staff (tenant+staff), platform support admin; composite ticket-owner/tenant FKs, exact-kind CHECK, immutable sender identity during one-way redaction; disposable MariaDB negative probes; runtime permission/session/audit still open |
| support_legal_hold | ops | id | 5/2/1/0/1 | A06/A07 / K38/K55–60 | one active legal hold per support ticket; admin principal and ticket FKs; runtime service requires action-specific entitlement |
| support_legal_hold_event | ops | id | 7/2/0/1/2 | A06/A07 / K38/K55–60 | placed/released digest-only history; INSERT-only runtime account; ticket and admin ownership FKs |
| idempotency_record | ops | scope_hash, key | 6/0/0/0/1 | A06/A07/A08 / K16/K36/K38/K55–60 | audit, least privilege, retention, recovery and evidence; structural only |
| outbox_event | ops | id | 7/0/1/0/0 | A06/A07/A08 / K16/K36/K38/K55–60 | audit, least privilege, retention, recovery and evidence; structural only |
| inbox_event | ops | source, scope_ref, event_id | 6/0/0/0/1 | A06/A07/A08 / K16/K36/K38/K55–60 | audit, least privilege, retention, recovery and evidence; structural only |
| queue_job | ops | id | 7/1/0/0/2 | A06/A07/A08 / K16/K36/K38/K55–60 | audit, least privilege, retention, recovery and evidence; structural only |
| sync_device_cursor | ops | tenant_id, device_id | 5/2/0/0/1 | A06/A07/A08 / K16/K36/K38/K55–60 | audit, least privilege, retention, recovery and evidence; structural only |
| sync_event | ops | tenant_id, device_id, seq | 8/2/1/0/3 | A06/A07/A08 / K16/K36/K38/K55–60 | audit, least privilege, retention, recovery and evidence; structural only |
| audit_event | ops | id | 8/0/0/0/0 | A06/A07/A08 / K16/K36/K38/K55–60 | audit, least privilege, retention, recovery and evidence; structural only |
| release_manifest | ops | id | 6/0/0/0/1 | A06/A07/A08 / K16/K36/K38/K55–60 | audit, least privilege, retention, recovery and evidence; structural only |
| diagnostics_event | ops | id | 6/1/0/0/1 | A06/A07/A08 / K16/K36/K38/K55–60 | tenant_ref + device_ref must resolve to the same registered device; consent, redacted payload and expiry still require service verification |
| backup_manifest | ops | id | 7/0/0/0/1 | A06/A07/A08 / K16/K36/K38/K55–60 | audit, least privilege, retention, recovery and evidence; structural only |
| recovery_case | ops | id | 6/0/0/0/1 | A06/A07/A08 / K16/K36/K38/K55–60 | audit, least privilege, retention, recovery and evidence; structural only |
| support_grant | ops | id | 7/1/0/0/2 | A06/A08 / K38/K56 | composite tenant_ref/device_ref FK binds grant to a device in the same tenant |
| support_audit | ops | id | 5/1/0/0/1 | A06/A07/A08 / K16/K36/K38/K55–60 | audit, least privilege, retention, recovery and evidence; structural only |
| public_offer_price_event | commerce | tenant_id, id | 9/4/1/2/5 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| price_alert | commerce | id | 10/3/0/1/7 | A01/A02/A03 / K39–48/K51 | customer-owned alert scoped to seller tenant+offer; composite unique parent scope for delivery FK |
| alert_delivery | commerce | id | 9/1/1/0/2 | A01/A02/A03 / K39–48/K51 | customer_id+tenant_id copied from parent; composite FK prevents cross-customer or cross-seller delivery |
| public_share_snapshot | commerce | tenant_id, id | 10/2/0/0/2 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| seo_page_policy | commerce | id | 9/0/0/0/1 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| url_redirect | commerce | id | 5/0/0/1/0 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| sitemap_manifest | commerce | id | 4/0/0/0/1 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| sitemap_segment | commerce | id | 7/1/0/1/1 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| merchant_projection_status | commerce | tenant_id, id | 10/2/1/0/3 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| organic_metric_daily | commerce | id | 13/0/1/0/0 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| seo_health_issue | commerce | id | 7/0/0/0/1 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| analytics_consent | commerce | id | 6/1/0/0/1 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| analytics_event | commerce | id | 9/1/0/0/2 | A01/A02/A03 / K39–48/K51 | own-order/customer/settlement scopes and transaction; structural only |
| channel_route | erp | tenant_id, id | 11/5/1/1/6 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| channel_event_receipt | erp | tenant_id, id | 10/2/1/0/3 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| offline_lease | erp | tenant_id, id | 10/4/1/2/5 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| lease_close_receipt | erp | tenant_id, id | 7/2/1/0/2 | A01/A03/A04 / K17–38/K49–51 | domain invariants, exact units, offline authority and transaction; structural only |
| category_target_projection | catalog | target_app_id, central_category_id | 8/2/1/3/3 | A01/A10 / K13–15 | A10: signed projection and ancestor/cycle validity |
| category_tariff_version | commerce | target_app_id, central_category_id, tariff_version | 10/1/0/4/1 | A01/A02/A03 / K39–48/K51 | A03/A10: current interval overlap/withdrawal and trust |
| order_line_tariff_snapshot | commerce | tenant_id, order_line_id | 15/3/3/2/3 | A01/A02/A03 / K39–48/K51 | A03: immutable write service, signed quote linkage and currency validation |
| import_source_instance | erp | tenant_id, id | 6/1/1/1/2 | A01/A03/A04 / K17–38/K49–51 | A10/11: source identity; verified registry permission remains |
| import_source_grant | erp | tenant_id, id, revision | 10/3/1/3/3 | A01/A03/A04 / K17–38/K49–51 | A10/11: scoped grant revision; verified principal/revocation runtime |
| import_batch_context | erp | tenant_id, batch_id | 11/2/0/1/1 | A01/A03/A04 / K17–38/K49–51 | A11: approval digest and checkpoint; atomic writer/cutover |
| import_source_identity | erp | tenant_id, source_instance_id, data_group, source_key | 7/2/1/0/1 | A01/A03/A04 / K17–38/K49–51 | A11: immutable source identity; transactional same-digest replay |
| order_line_tariff_evidence | commerce | tenant_id, order_line_id | 10/4/2/1/3 | A01/A02/A03 / K39–48/K51 | snapshot/order/payment allocation; quote digest is uniquely bound to this line for posting |

## Operation-by-operation (all 119 candidate operations)
| Method and path | ID | Security / permission | Request → response | Gate / review |
|---|---|---|---|---|
| POST /auth/buyer/login | buyerLogin | public/auth bootstrap / login | Login → Challenge | A02 K07–12/39–48; auth/public projection boundary |
| POST /auth/staff/login | staffLogin | public/auth bootstrap / login | Login → Challenge | A02 K07–12/39–48; auth/public projection boundary |
| POST /auth/admin/login | adminLogin | public/auth bootstrap / login | Login → Challenge | A02 K07–12/39–48; auth/public projection boundary |
| POST /auth/buyer/mfa | buyerMfa | public/auth bootstrap / challenge | Mfa → Session | A02 K07–12/39–48; auth/public projection boundary |
| POST /auth/staff/mfa | staffMfa | public/auth bootstrap / challenge | Mfa → Session | A02 K07–12/39–48; auth/public projection boundary |
| POST /auth/admin/mfa | adminMfa | public/auth bootstrap / challenge | Mfa → Session | A02 K07–12/39–48; auth/public projection boundary |
| POST /auth/buyer/refresh | buyerRefresh | public/auth bootstrap / refresh | Refresh → Session | A02 K07–12/39–48; auth/public projection boundary |
| POST /auth/staff/refresh | staffRefresh | public/auth bootstrap / refresh | Refresh → Session | A02 K07–12/39–48; auth/public projection boundary |
| POST /auth/admin/refresh | adminRefresh | public/auth bootstrap / refresh | Refresh → Session | A02 K07–12/39–48; auth/public projection boundary |
| POST /staff/devices | registerDevice | staff / device.enroll.bootstrap | DeviceRegister → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/devices/{id}/revoke | revokeDevice | staff / device.revoke | Approval → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| GET /staff/branches | listBranches | staff / branch.read | — → inline | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/branches | createBranch | staff / branch.write | BranchCreate → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/personnel | inviteStaff | staff / staff.invite | StaffCreate → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/roles/assign | assignRole | staff / role.assign | RoleAssignment → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /seller-applications | applySeller | buyer / seller.apply | SellerApply → Receipt | A02 K07–12/39–48; auth/public projection boundary |
| POST /admin/seller-applications/decision | verifySeller | admin / seller.verify | VerifySeller → Receipt | A02 K16/39–48; admin/private data boundary |
| GET /public/categories | categories | public/auth bootstrap / public.read | — → inline | A02 K07–12/39–48; auth/public projection boundary |
| GET /public/variants | variants | public/auth bootstrap / public.read | — → inline | A02 K07–12/39–48; auth/public projection boundary |
| GET /public/offers | offers | public/auth bootstrap / public.read | — → inline | A02 K07–12/39–48; auth/public projection boundary |
| GET /public/offers/{id} | offerDetail | public/auth bootstrap / public.read | — → Offer | A02 K07–12/39–48; auth/public projection boundary |
| GET /public/rates | rates | public/auth bootstrap / public.read | — → inline | A02 K07–12/39–48; auth/public projection boundary |
| GET /staff/products | staffProducts | staff / product.read | — → inline | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/products | createProduct | staff / product.write | ProductCreate → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/media | uploadStaffProductMedia | staff / media.write | application/octet-stream → MediaAssetReceipt | A02 K12/17–38; device proof, branch scope, tenant-private storage, MIME sniffing, 20 MiB bound and idempotent replay |
| POST /staff/publications | publishProduct | staff / publication.write | Publish → PublicationState | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/publications/{id}/suspend | suspendPublication | staff / publication.write | Approval → PublicationState | A02 K12/17–38; actor/tenant/device/permission |
| GET /staff/stock | stockBuckets | staff / stock.read | — → inline | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/stock/grants | allocateStock | staff / stock.allocate | Grant → GrantResult | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/stock/grants/close | closeGrant | staff / stock.reconcile | GrantClose → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/stock/transfers | transferStock | staff / stock.transfer | StockTransfer → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/stock/counts | createCount | staff / stock.count | Count → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/stock/counts/approve | approveCount | staff / stock.approve | Approval → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/sales | physicalSale | staff / sale.post | PhysicalSale → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/scrap-purchases | scrapPurchase | staff / scrap.post | ScrapPurchase → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/transactions/{id}/reverse | reverseTransaction | staff / ledger.reverse | Approval → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| GET /staff/journals | listPrivateJournals | staff / ledger.read | — → inline | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/parties | createParty | staff / party.write | PartyCreate → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| GET /staff/parties/{id}/balances | partyBalances | staff / balance.read | — → inline | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/cash-entries | cashEntry | staff / cash.post | CashEntry → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/custodies | openCustody | staff / custody.write | Custody → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/custodies/return | returnCustody | staff / custody.return | CustodyReturn → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/refinery/batches | refineryBatch | staff / refinery.write | Refinery → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/refinery/return | refineryReturn | staff / refinery.reconcile | RefineryReturn → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/work-orders | createWorkOrder | staff / work.write | WorkOrder → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/work-orders/steps | completeWorkStep | staff / work.complete | WorkStep → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/deposits | createDeposit | staff / deposit.write | Deposit → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/prices/manual | manualPrice | staff / price.manual | PriceChange → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /buyer/cart/lines | cartAdd | buyer / cart.write | CartLine → Receipt | A02 K39–48; ownership/consent |
| POST /buyer/checkout | checkout | buyer / checkout.write | Checkout → CheckoutResult | A02 K39–48; ownership/consent |
| POST /buyer/payments | startPayment | buyer / payment.initiate | PaymentStart → PaymentResult | A02 K39–48; ownership/consent |
| GET /buyer/orders | listOrders | buyer / order.own | — → inline | A02 K39–48; ownership/consent |
| GET /buyer/orders/{id} | getOrder | buyer / order.own | — → Order | A02 K39–48; ownership/consent |
| POST /buyer/returns | requestReturn | buyer / return.own | ReturnRequest → Receipt | A02 K39–48; ownership/consent |
| POST /staff/returns/decision | sellerReturnDecision | staff / online.return | ReturnDecision → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/shipments | createShipment | staff / online.shipment | Shipment → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/delivery/confirm | confirmDelivery | staff / online.delivery | Delivery → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /buyer/messages | buyerMessage | buyer / message.own | Message → Receipt | A02 K39–48; ownership/consent |
| POST /staff/messages | staffMessage | staff / online.message | Message → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/special-offers | specialOffer | staff / online.offer | SpecialOffer → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /buyer/reviews | reviewProduct | buyer / review.own | Review → Receipt | A02 K39–48; ownership/consent |
| POST /buyer/questions | askQuestion | buyer / question.own | Question → Receipt | A02 K39–48; ownership/consent |
| POST /buyer/preferences | setPreferences | buyer / preference.own | Preference → Receipt | A02 K39–48; ownership/consent |
| POST /buyer/disputes | openDispute | buyer / dispute.own | Dispute → Receipt | A02 K39–48; ownership/consent |
| POST /buyer/warranty | warrantyRequest | buyer / warranty.own | Warranty → Receipt | A02 K39–48; ownership/consent |
| POST /staff/b2b/requests | b2bRequest | staff / b2b.request | B2BRequest → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/b2b/quotes | b2bQuote | staff / b2b.quote | B2BQuote → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/b2b/awards | b2bAward | staff / b2b.award | B2BAward → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /webhooks/payments | paymentWebhook | providerSignature / provider.payment | ProviderEvent → Receipt | A02 K44–51; provider signature and replay |
| POST /webhooks/shipping | shippingWebhook | providerSignature / provider.shipping | ProviderEvent → Receipt | A02 K44–51; provider signature and replay |
| POST /staff/sync/batches | syncBatch | staff / sync.write | SyncBatch → SyncAck | A02 K12/17–38; actor/tenant/device/permission |
| GET /staff/sync/cursor | syncCursor | staff / sync.read | — → SyncAck | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/imports/dry-run | importDryRun | staff / import.preview | ImportDryRun → Receipt | A11 K49; bind exact manifest/grant/approval |
| POST /staff/imports/approve | approveImport | staff / import.apply | Approval → Receipt | A11 K49; bind exact manifest/grant/approval |
| POST /staff/exports | exportPrivate | staff / export.private | Export → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| GET /staff/integrations/capabilities | capabilityDiscovery | staff / integration.discover | — → inline | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/integrations/binding | bindBusiness | staff / integration.bind | HubBind → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/integrations/connections | connectProvider | staff / integration.manage | HubConnection → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/integrations/connections/{id}/revoke | revokeConnection | staff / integration.revoke | Approval → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/integrations/mappings | mapProduct | staff / integration.map | HubMapping → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/integrations/projection | sendProjection | staff / integration.publish | HubProjection → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /internal/hub/events | receiveHubEvent | service / hub.events | HubEvent → Receipt | A02/A10 K51; verified service scope/replay |
| POST /staff/diagnostics | submitDiagnostics | staff / diagnostics.consent | Diagnostics → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /buyer/support/requests | createBuyerSupportRequest | buyer / support.create | BuyerSupportCreateRequest → Receipt | A02 K39–48; buyer-derived customer scope and encrypted initial content |
| POST /admin/support/legal-holds | manageSupportLegalHold | admin / support.legal_hold.{action} | SupportLegalHoldCommand → SupportLegalHoldReceipt | A06 K38; current admin realm, action-specific entitlement, ticket lock, digest-only legal basis and idempotent audit |
| POST /staff/support/requests | startSupport | staff / support.local_request | SupportRequest → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /support/grants/revoke | revokeSupport | support / support.revoke | SupportRevoke → Receipt | A06 K38; consent and revoke |
| GET /staff/releases/current | releaseManifest | staff / release.read | — → Release | A02 K12/17–38; actor/tenant/device/permission |
| GET /admin/orders | adminOnlineOrders | admin / online.orders | — → inline | A02 K16/39–48; admin/private data boundary |
| GET /admin/commissions | adminCommission | admin / online.commission | — → inline | A02 K16/39–48; admin/private data boundary |
| GET /admin/settlements | adminSettlement | admin / online.settlement | — → inline | A02 K16/39–48; admin/private data boundary |
| POST /admin/moderation | moderateContent | admin / moderation.decide | Moderate → Receipt | A02 K16/39–48; admin/private data boundary |
| POST /admin/cms/pages | updateCms | admin / cms.write | Cms → Receipt | A02 K16/39–48; admin/private data boundary |
| GET /admin/device-health | adminDeviceHealth | admin / diagnostics.minimal | — → inline | A02 K16/39–48; admin/private data boundary |
| GET /admin/audit | adminAudit | admin / audit.online | — → inline | A02 K16/39–48; admin/private data boundary |
| GET /admin/jobs | adminJobs | admin / ops.queue.minimal | — → inline | A02 K16/39–48; admin/private data boundary |
| GET /staff/integrations/routes | listChannelRoutes | staff / integration.discover | — → inline | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/integrations/routes/auto-bind | autoBindOwnChannel | staff / integration.bind | HubBind → ChannelRoute | A02 K12/17–38; actor/tenant/device/permission |
| POST /staff/integrations/channel-projection | sendChannelProjection | staff / integration.publish | ChannelProjection → Receipt | A02 K12/17–38; actor/tenant/device/permission |
| POST /internal/hub/channel-events | receiveChannelEvent | service / hub.events | ChannelEvent → Receipt | A02/A10 K51; verified service scope/replay |
| POST /internal/hub/reservations | reserveViaHub | service / hub.reserve | ChannelReservation → ChannelReservationResult | A02/A10 K51; verified service scope/replay |
| POST /internal/hub/reservations/transition | transitionViaHub | service / hub.reserve | ChannelReservationTransition → Receipt | A02/A10 K51; verified service scope/replay |
| GET /public/offers/{id}/price-history | offerPriceHistory | public/auth bootstrap / public.read | — → PriceHistory | A02 K07–12/39–48; auth/public projection boundary |
| GET /public/offers/{id}/share-card | offerShareCard | public/auth bootstrap / public.read | — → ShareCard | A02 K07–12/39–48; auth/public projection boundary |
| GET /buyer/price-alerts | listPriceAlerts | buyer / alert.own | — → inline | A02 K39–48; ownership/consent |
| POST /buyer/price-alerts | createPriceAlert | buyer / alert.own | AlertCreate → Alert | A02 K39–48; ownership/consent |
| PATCH /buyer/price-alerts/{id} | updatePriceAlert | buyer / alert.own | AlertUpdate → Alert | A02 K39–48; ownership/consent |
| POST /buyer/analytics-consent | setAnalyticsConsent | buyer / consent.own | AnalyticsConsent → Receipt | A02 K39–48; ownership/consent |
| GET /admin/seo/issues | listSeoIssues | admin / seo.read | — → inline | A02 K16/39–48; admin/private data boundary |
| POST /admin/seo/policy | updateSeoPolicy | admin / seo.write | SeoPolicy → Receipt | A02 K16/39–48; admin/private data boundary |
| GET /admin/seo/sitemap | sitemapStatus | admin / seo.read | — → SitemapState | A02 K16/39–48; admin/private data boundary |
| GET /admin/merchant/products | merchantProductStatus | admin / merchant.read | — → inline | A02 K16/39–48; admin/private data boundary |
| GET /admin/analytics/organic | organicMetrics | admin / analytics.online | — → inline | A02 K16/39–48; admin/private data boundary |
| POST /admin/seo/jobs | requestSeoJob | admin / seo.manage | SeoJob → Receipt | A02 K16/39–48; admin/private data boundary |
| POST /internal/hub/merchant-status | receiveMerchantStatus | service / hub.merchant | MerchantStatus → Receipt | A02/A10 K51; verified service scope/replay |
| POST /internal/hub/merchant-projection | merchantProjectionAck | service / hub.merchant | MerchantProjection → Receipt | A02/A10 K51; verified service scope/replay |
| POST /internal/hub/catalog-projections | receiveCategoryTariffProjection | service / hub.catalog.projection | inline/union → Receipt | A03/A10 K44/51; signed scope and immutable evidence |
| GET /admin/commission-snapshots | adminOrderLineTariffSnapshots | admin / online.commission | — → inline | A03/A10 K44/51; signed scope and immutable evidence |
| GET /admin/support/tickets/{id}/messages | readSupportTranscript | admin / support.transcript.read | — → SupportTranscript | A06 K38; current admin entitlement, required case-reason digest, per-message audit before KMS decrypt, retention lock and redacted marker |

## v0.2.8 additions — eight rows appended 30 Dec 2026

| equipment_profile_evidence | erp | tenant_id, equipment_id, revision | 16/1/0/3/1 | A12 / K36–38, K50–51 | hardware/firmware/driver attestation, current trust and real device/provider acceptance |
| fiscal_operation_context | erp | tenant_id, id | 13/5/2/3/5 | A12 / K36–38, K50–51 | operation state, idempotency and provider reconciliation |
| fiscal_inquiry_evidence | erp | tenant_id, id | 10/1/2/1/1 | A12 / K36–38, K50–51 | signed latest definitive response and trusted time |
| fiscal_retry_authorization | erp | tenant_id, inquiry_id | 7/2/2/1/2 | A12 / K36–38, K50–51 | actor authorization digest, expiry, revocation and current inquiry |
| import_grant_scope | erp | tenant_id, grant_id, revision, data_group, right_name | 6/1/0/1/1 | A10/A11 / K06, K07–12 | v0.2.9 source_sync-to-api_continuous fixture rule; production grant resolver remains open |
| import_row_receipt | erp | tenant_id, batch_id, row_id | 7/2/1/1/1 | A10/A11 / K06, K07–12 | receipt atomicity with row, identity, approval and checkpoint |
| fiscal_retry_consumption | erp | tenant_id, operation_id, attempt_no | 7/2/2/1/1 | A12 / K36–38, K50–51 | one-use transaction tested with fixture; real external effect remains open |
| order_line_tariff_posting | commerce | tenant_id, order_line_id | 6/4/3/0/3 | A03 / K20–24, K44, K51 | snapshot/journal/outbox plus mandatory same-line quote_digest FK to evidence; service signature/current-policy transaction remains open |

## Candidate model decisions
import_row.target_ref nullable for explicit quarantine/conflict/missing/unavailable only. A successful row cannot be NULL. Source identity namespace is stable tenant+store+instance+data group+source key (version tracked on source profile; revisions must be reconciled, not used to invent duplicate identities). One data group per candidate batch for scoped reconciliation. Context records grant revision/instance and manifest/preview/approval digest; authority epoch/checkpoint stored, but actual digest verification, revoke races, monotonic checkpoint and same-transaction row/receipt/ledger/outbox remain domain services. File/read-only source permission is not channel admission. No source secrets stored. The v0.2.9 cross-table rule requires import_grant_scope.right_name='source_sync' to reference an api_continuous grant; the MariaDB fixture triggers and source_scope_rights_probe.py test INSERT/UPDATE and capability downgrade. Production trusted grant resolution remains open. order_line_tariff_evidence associates snapshot, same order line and actual order payment allocation by intent/currency; per-tenant quote digest cannot attach to another line. DB FK existence is not captured-payment proof: lock intent state, validate exact currency against snapshot, amount, current policy, signed evidence and historical immutability in K44/H05. No Kuyumcu rate approved, PZ cap not applied. Device/fiscal evidence mapping remains A12. The original 115 operations remain; buyer support creation is candidate operation 116. ImportDryRun and Approval still lack signed source/preview context; candidate replacement fields to be reviewed in K12/K49. No production route implementation is claimed. No real Hub E2E required for K06 design; K51 mandatory. 
## A01–A13 finite status
| Gate | Current evidence | Remaining design or later real implementation |
|---|---|---|
| A01 | item inventory, exact model constraints + additive candidate | complete per-domain semantics/query plans; K07/K55 |
| A02 | all 115 routes/permissions/request-response trace | endpoint-level state/permission review and schema alignment; K12/K51 |
| A03 | prior ledger reversal and new tariff evidence relation | signed quote/current policy/amount/currency/ledger atomicity; K44 |
| A04 | prior offline close/replay fixtures | final signed wire design, actual reboot/device K36/K59 |
| A05 | prior native MSI 4/4 logs | new exact-head job and design review; production signing K38/K60 |
| A06 | prior consent/mTLS fixture | independent transport/identity and real support K38/K56 |
| A07 | prior PITR/encrypted backup fixture | independent offsite/KMS/RPO-RTO K36/K57/K60 |
| A08 | G01–12 and route trace | real Google/SEO K48/K51/GO |
| A09 | design-only branch, no merge/deploy | final design review and K06 acceptance |
| A10 | three source paths, source grant model | complete source context and signed wire; H02–06/K51 |
| A11 | nullable quarantine + source instance/grant/context/identity candidate | typed target reconciliation, transaction and cutover proof; K49 |
| A12 | prior local device unknown-result fixture | physical model evidence and real permission/device HD/K37/K50 |
| A13 | previous exact-head CI; new CI not yet verified | 4/4 for new exact head |
I02 remains open: this inventory covers every table/operation but not every source file/requirement line; no final K06 acceptance. K07 not started.


## v0.3.4 — commission source gap closed at schema/fixture level

The global `commission_rule` is explicitly legacy/read-only and cannot originate a new accrual. New `commission` rows must carry a composite reference to the exact `order_line_tariff_snapshot` (tenant, order, line, target, source category, tariff version and currency). MariaDB denies legacy-rule inserts and mismatched category/currency references; a second trigger prevents rewriting the commission's source, basis, amount or currency while allowing lifecycle-state progression. The exact-engine probe covers these positive and negative cases. This resolves the former unscoped-rule-to-ledger ambiguity in the design candidate; it does not approve a rate or claim a production posting service.


## K06 finite semantic ownership review — v0.3.4 (01.01.2027)

A new machine-readable semantic ownership catalogue, `contracts/06-SEMANTIC-ACCEPTANCE.json`, assigns all **177/177** physical tables to 29 domain invariant profiles and maps all **116/116** OpenAPI operations to actor, scope, idempotency, audit and fail-closed decision rules. The new `prototypes/session06/k06_semantic_acceptance_probe.py` validates exact table coverage, profile/domain ownership, PK/FK target/type integrity, operation coverage, schema references, owner-field non-delegation, and high-consequence commission snapshot, typed support sender/ticket ownership, import quarantine and device-support scope relations. It is added to Specification CI.

This closes a machine-checkable item-level design trace gap; it does **not** assert that a profile's runtime behavior is implemented or that the 177 tables/116 operations have independent domain-owner approval. A01/A02 design inventory is materially strengthened, but full domain review and runtime proof remain separately stated. No K07, production migration, route activation, deployment or user-review request.


## 02.01.2027 — I02 final finite design disposition

All 179 physical tables and all 118 API operations are mapped to their ownership/invariant profiles. The 29 profiles are reviewed against domain responsibility, actor, owner, scope, key/FK and fail-closed behavior. API selectors are not authorities; the 16 anonymous routes are explicit; business mutation idempotency requirements and permission metadata are guarded by Specification CI. A01/A02 trace is accepted at K06 design-contract level. The operation and table rows remain useful implementation trace for later sessions; they are not blanket claims of completed runtime handlers, live provider integration or legal/production acceptance. The definitive A01–A13 decision and exact-head CI evidence is [the K06 final architecture acceptance](06-FINAL-ARCHITECTURE-ACCEPTANCE.md).
