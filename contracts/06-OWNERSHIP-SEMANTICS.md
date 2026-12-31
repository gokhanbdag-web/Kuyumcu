# K06 customer, seller and support ownership semantics — v0.3.3 candidate

Status: technical design candidate only. K06 remains open; this document does not authorize K07, production migration or live support activation.

## 1. Cart ownership

- The cart is a global customer-owned object. Its owner is the authenticated buyer principal; clients do not submit or choose customer_id.
- A cart may contain offers from multiple seller tenants. Therefore cart_line.tenant_id is the offer/seller tenant, not the cart owner tenant.
- cart_line.customer_id is a denormalized owner key copied from the parent cart by the service. Composite FK (cart_id, customer_id) → cart(id, customer_id) prevents attaching a line to a cart under another customer identity.
- Composite FK (tenant_id, offer_id) → offer(tenant_id,id) binds each line to the actual seller offer. Unique (cart_id,tenant_id,offer_id) allows at most one line for the same seller offer in a cart; quantity updates are versioned, not duplicate rows.
- The buyer service must still derive the cart from the authenticated buyer and enforce ownership on every read/update/delete. A database FK cannot prove who made the request.

## 2. Price-alert ownership and delivery

- price_alert is customer-owned, not a seller-owned alert. customer_id is derived from the buyer principal. tenant_id and offer_id identify the seller-owned offer being watched.
- alert_delivery is a worker queue child. Its customer_id and tenant_id are immutable denormalized scope copied from the parent alert.
- Composite FK (customer_id,tenant_id,alert_id) → price_alert(customer_id,tenant_id,id) blocks queue rows that substitute another customer or seller tenant. Every delivery/retry must load the parent and re-check active state, consent, destination and current customer/offer binding; queue columns are not authorization.
- The globally unique alert ID remains a locator only, never proof of ownership. API queries remain customer-scoped.

## 3. Support ownership

- A support ticket may be customer-only (platform/customer support), tenant-only (business/device support), or jointly customer+tenant scoped.
- Both owner columns NULL is prohibited. No anonymous/unscoped support ticket is allowed.
- Existing POST /staff/support/requests is staff/device initiated: tenant scope must be derived from the authenticated staff session and verified device binding. tenant_id from request JSON is never accepted.
- Buyer-facing support creation is now represented by POST /buyer/support/requests under buyer authentication and support.create permission. Customer-only ticket storage alone still does not prove that the route handler is implemented.
- Customer scope must be derived from buyer identity, never request body. Joint scope requires an explicit verified relationship and consent.
- `support_message` persists only envelope ciphertext (`MEDIUMBLOB`), 12-byte nonce, 16-byte authentication tag and opaque key reference; it has no plaintext body column. Sender identity is typed: buyer customer, seller/support staff (tenant+staff), or platform support admin; composite FKs bind buyer/customer and tenant/staff to the ticket owner/tenant. A CHECK enforces exact sender-kind cardinality. Runtime session and permission checks remain required.\n- Each message carries `retention_until` and nullable `redacted_at`. The MariaDB BEFORE UPDATE guard permits only one-way redaction: ciphertext becomes NULL, redacted_at is set, and envelope identity/metadata cannot change; a redacted message cannot be restored. Expiry worker must perform this transition and destroy/retire the corresponding envelope key under auditable, least-privilege policy. Metadata retention and legal holds must be handled separately.\n- The create route derives customer identity from the buyer session, rejects caller-supplied tenant/customer IDs, and checks optional order ownership. Subject and initial message are encrypted together before persistence. TLS, envelope encryption, key custody, worker execution, transcript reads/exports and deletion evidence remain implementation gates.



## 3.1 Typed support-message sender binding — K06 schema implementation (31.12.2026)

The current `sender_kind + sender_ref` pair is rejected as an adequate identity relation: `sender_ref` is polymorphic and cannot prove that the referenced principal exists, belongs to the ticket, or is authorized to speak. Do not activate the buyer support route or accept persisted messages under this shape.

The replacement candidate uses nullable, typed identity columns on `support_message` and removes `sender_ref`:

- `sender_customer_id` references `identity.customer(id)`; the composite `(ticket_id,sender_customer_id)` must reference `support_ticket(id,customer_id)`. This makes a buyer message possible only as the customer who owns that ticket.
- `sender_tenant_id,sender_staff_id` form a composite FK to `identity.staff(tenant_id,id)`; `(ticket_id,sender_tenant_id)` references `support_ticket(id,tenant_id)`. This is the seller/staff actor shape and binds the actor to the ticket's tenant. It can also represent a tenant-scoped support operator only when runtime authorization grants that role.
- `sender_admin_id` references `identity.platform_admin(id)`; this is the platform support actor shape and is the only typed sender shape that may answer a customer-only ticket without a tenant.
- A single CHECK enforces exact cardinality and kind mapping: buyer = customer only; seller = tenant+staff only; support = exactly one of tenant+staff or platform admin. Mixed, missing, or contradictory actor shapes are rejected.
- Add unique candidate keys `support_ticket(id,customer_id)` and `support_ticket(id,tenant_id)` for the composite ownership FKs. Nullable ticket owner values intentionally make the corresponding composite FK inapplicable for the other ticket scope.
- Freeze every typed sender column in the existing redaction trigger alongside ticket/envelope metadata. Redaction remains one-way and cannot rewrite authorship.

These FKs prove principal existence and the ticket's stored owner/tenant relation; they do not prove that a staff member currently has seller/support permission, that a platform administrator's grant is active, or that a buyer session authenticated that customer. The service must resolve the current principal/session, status, membership, permission and ticket state inside the same transaction; deny mismatches and audit allow/deny decisions. Never infer runtime authorization from a database FK.

The v0.3.4 disposable design schema implements this relation; it is not a production migration. Negative fixtures cover cross-customer buyer, cross-tenant seller/staff, unknown customer/staff/admin, mixed actor columns, missing actor, and attempted sender mutation during redaction. Runtime authorization remains a separate gate.

## 4. Independent support grant and diagnostics binding

- support_grant is in the independent ops/support trust domain. tenant_ref and device_ref must resolve to the same device binding using composite FK to device(tenant_id,id).
- diagnostics_event has a composite FK from (tenant_ref,device_ref) to device(tenant_id,id). A tenant cannot attach redacted diagnostics to another tenant's device. This relation does not prove consent or payload redaction: the service must verify active consent, device proof, purpose, payload classification and expiry on every ingestion/read.

## 5. Signed tariff posting evidence

- order_line_tariff_posting.request_digest is bound by composite FK to order_line_tariff_evidence.quote_digest on the same tenant and order line. A posting without evidence or with a digest from another quote is rejected by MariaDB. This is a relational integrity guard, not proof that the signature, current policy, payment capture, tax or authority was verified by a trusted service.
- This DB relation does not authenticate the expert, establish consent, prove independent support transport or enable remote control. Those remain separate security/pilot gates.

## 5. MariaDB regression coverage

prototypes/session06/ownership_scope_probe.py runs against disposable MariaDB 10.11.19 after the physical schema fixture. It checks:
- one customer cart can contain offers from two seller tenants;
- a cart line cannot substitute another customer or duplicate the same seller offer;
- an alert delivery cannot change customer or seller tenant;
- anonymous/unscoped support tickets are rejected, while the three declared ownership shapes persist;\n- encrypted support messages accept typed sender and non-empty ciphertext, reject invalid sender/empty payload/orphan ticket;
- a support grant cannot bind a device from another tenant.

These are schema/fixture proofs only. They do not implement production repositories, auth/session policy, the buyer support route handler, real remote support or a live database migration.

## 6. Acceptance remains open

Automated full 177-table/116-operation semantic reconciliation, buyer support API/content implementation, support retention/export/deletion policy, production signed quote-to-ledger service boundary, real source/provider/device integration, independent security assessment, and immutable off-site DR remain open. User review is reserved for the point when the entire project is complete; it is not a gate for intermediate PRs, modules or technical stages. K06 is not accepted; K07 has not started.


## 7. OpenAPI owner-input and authorization audit

A static pass over contracts/openapi-v1.json found 116 operations with 116 unique operationId values. All 116 declare both security and x-required-permission. The 16 intentionally unauthenticated operations are the nine login/MFA/refresh entry points and seven public read endpoints. All request-body JSON schema references resolve. No request-body schema exposes tenant_id or customer_id as client-controlled input. device_id is present only in the authentication, device-sync, diagnostics and staff-support request shapes and must be verified against the authenticated session/device proof on the server.

The API now contains POST /buyer/support/requests under buyer authentication and support.create permission, alongside the staff-local request and support-grant revocation operations. The buyer request never accepts customer_id or tenant_id; the server derives the customer from the authenticated buyer and verifies any optional order_id belongs to that buyer. The request's subject and initial message are placed only in an encrypted message envelope.


## 8. Commission source and immutable accrual

- `commission_rule` is an unscoped legacy reference only. It is not a tariff authority, no default rate is enabled, and a new accrual may not be created from it.
- Each new `commission` row must reference the exact immutable `order_line_tariff_snapshot` using a composite key over tenant, order, order line, target application, source category, tariff version and currency. A unique (tenant_id, order_line_id) key prevents a second accrual for the same line. The insert guard also requires commission basis and amount to equal the snapshot's basis and commission_amount exactly. This prevents cross-tenant, cross-order, cross-category, stale-version and currency substitution.
- The database rejects new legacy-rule accruals and prevents later mutation of commission provenance, basis, amount or currency. Lifecycle state may advance without rewriting the financial facts.
- Historical legacy rows remain readable; this is not a data migration or a production ledger implementation. No rate is approved. Only verified own online order/payment is eligible; external provider fees remain private and carry zero platform commission.
