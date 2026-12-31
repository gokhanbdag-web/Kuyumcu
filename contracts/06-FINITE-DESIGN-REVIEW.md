## 31.12.2026 — v0.3.2 ownership and tariff evidence correction and exact-head evidence (candidate, not accepted)

Current physical model and OpenAPI both identify candidate **v0.3.2**: 176 tables / 1,207 columns / 375 FK / 110 unique / 64 CHECK / 459 indexes; 115 operations / 124 schemas. Specification CI now asserts that the model and OpenAPI version fields match and that all physical metrics match the audited counts.

PR #17 current HEAD: Push 5/5 jobs and PR 3/3 jobs succeeded. All eight raw job logs were inspected; each job's actual checkout SHA matched the expected PR head. The pull_request event SHA is a synthetic merge SHA and is not confused with the head checkout. Exact SHA and run IDs are recorded in the PR description. MariaDB ownership-scope probe passed its multi-seller cart, customer/tenant alert delivery, support-ticket owner-shape and support-grant/device binding checks. A further semantic pass found diagnostics_event could bind a tenant to another tenant's device; v0.3.1 added the composite diagnostics/device FK and negative regression. v0.3.2 adds a composite quote-digest FK from tariff posting to same-line signed evidence, with missing-evidence and digest-mismatch MariaDB negatives. The two negative mTLS handshakes were rejected as expected. Windows WPF/SQLite and isolated MSI probe succeeded. Workflow warnings (Node runtime deprecation, MariaDB runner configuration and .NET package pruning) were non-fatal. Expected SQL constraint errors in negative tests are deliberate and followed by PASS assertions; they are not unhandled job failures.

This proves the candidate fixture and CI only. PR #17 remains open/unmerged. No Main CI exists for this head. Full domain-semantic review, buyer support route/content and retention policy, signed quote-to-ledger service boundary, real source/provider/device, independent security assessment, immutable off-site DR and explicit user architecture acceptance remain open. **K06 open; K07 not started.**

[Current reconciliation](06-V028-RECONCILIATION.md) · [Current acceptance gaps](06-ACCEPTANCE-GAPS.md).

# K06 v0.2.6 finite design review — continuation of 002/852
Master v1.7; predecessor 20a8aa53d8a4566f7ce5b4741baaccaa253fe377; 174 tables, 1184 columns, 362 FK, 96 unique, 447 indexes, 60 checks; all 168 old entities retained; 115 operations/114 schemas unchanged. No production DDL or provider implementation.

## A12 — bounded device and fiscal design
equipment_profile_evidence: manufacturer/model/firmware/driver/OS/transport/protocol, package/permission/test digest and validity; candidate/revoked/expired not permission. fiscal_operation_context: same tenant+branch transaction/device/equipment, exact equipment profile, same transaction document, original provider operation, amount/currency/request digest. Inquiry bound to original operation/device/equipment/amount/currency. Retry authorization references definitive failure only, unique per inquiry. Authorization issuance is not execution: service must lock original operation, validate latest signed definitive failure, expiry, scope, current permission, no later success/unknown, one-use atomic consumption and receipt/outbox; distinct inquiry proofs must not permit parallel retries. Pending/unknown query original idempotency key, never charge again before verified definitive failure. Device provider permission and actual fiscal/partial tender reconciliation K37/K50/HD/59/60; local physical fiscal operations do not require Hub and must not bypass law.

## A10/A11 and A03
Three source paths own_erp/web_integration/external_erp, one stock writer per scope. Existing capability label represents access method (file_once/api_once/db_once/api_continuous), not grant rights; new import_grant_scope explicitly binds source_read/export/import/sync + data group to grant revision. Admission cannot authorize publication. Import receipt references same batch and row, unique sequence; service must lock batch/cursor and revalidate approved manifest+preview, grant revision/scope, source version/epoch, typed target, atomically record row+identity+receipt+checkpoint, no historical new sale/commission/fiscal/stock replay. Quarantine no invented target; cutover requires freeze/final delta, outstanding reconciliation, consent and atomic new sole writer epoch. K49/K51. Tariff evidence FK additionally binds exact snapshot currency; signed admission/current quote, inheritance and captured amount, historical immutable ledger reversal and outbox still service invariants K44/K51. No actual rate, PZ cap not applied.

## Existing API contract mapping
- importDryRun: source_instance, grant revision, data group, method/right, manifest digest, mapping version, expected authority epoch; preview digest result.
- approveImport: exact manifest/preview digest, verified actor/grant revision, epoch and explicit approval; generic reason alone insufficient.
- registerDevice/adminDeviceHealth: profile revision and evidence references; admin only redacted health, no raw fiscal data.
- Local fiscal operation/query/retry: local device service, not public seller API; same operation/device/profile/amount/currency, signed proof and one-use receipt.
- adminOrderLineTariffSnapshots: own online immutable snapshot and scoped evidence; private ERP and foreign targets denied.
Versioned extension design, existing OpenAPI unchanged; actual routes/SDK K12/K49/K50/K51 and Hub H02–06.

## A01–A13 finite design gates
| Gate | Candidate evidence | Remaining owner / limitation |
|---|---|---|
| A01 | existing 168 table trace plus six additions, checked FK types/tenant/unique targets | domain state/indices/query plans K07–55; actual new CI |
| A02 | existing all 115 operations traced + critical API mapping | real scope and verified wire K12/K51 |
| A03 | existing reversal/refund/tariff signed proofs; currency FK | locked current policy, exact capture and ledger/outbox K44 |
| A04 | previous stock race/offline close receipts | actual device/reboot/signed close K36/K59 |
| A05 | prior native signed test MSI/DPAPI/SQLCipher | new CI and production signing K38/K60 |
| A06 | prior loopback mTLS/consent proof | actual independent support K38/K56 |
| A07 | prior isolated PITR/restore and encrypted backup | actual offsite/KMS/DR K36/K57/K60 |
| A08 | G01–12 and API trace | actual Google/SEO K48/K51/GO |
| A09 | only design branch, no production | final architecture review and acceptance |
| A10 | separate method/right and three sources | H02–06/K51 actual verified principal |
| A11 | source/approval/receipt context and transaction design | K49 actual typed reader and atomic cutover |
| A12 | scoped device/fiscal evidence and new negative fixture | actual provider/permission/device/retry execution K37/K50/HD |
| A13 | prior 4/4, new exact head required | no pending accepted |
No running Hub prerequisite for K06 design; K51 actual E2E remains. I02 earlier table/operation trace retained; additions mapped here. Full file-level semantic audit and final architecture acceptance remain open; no production implementation or K07 until acceptance.

## I02 additions
- equipment_profile_evidence — A12, K37/K50/HD; 16 columns, 1 FK; verified service semantics later.
- fiscal_operation_context — A12, K37/K50/HD; 13 columns, 5 FK; verified service semantics later.
- fiscal_inquiry_evidence — A12, K37/K50/HD; 10 columns, 1 FK; verified service semantics later.
- fiscal_retry_authorization — A12, K37/K50/HD; 7 columns, 2 FK; verified service semantics later.
- import_grant_scope — A10/A11, K49/K51; 6 columns, 1 FK; verified service semantics later.
- import_row_receipt — A10/A11, K49/K51; 7 columns, 2 FK; verified service semantics later.
