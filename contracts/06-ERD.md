# 06/60 — Mantıksal ERD ve veri sözlüğü v0.1
> **02.01.2027 güncel aday v0.3.7:** 179 tablo/1.238 kolon/386 FK/115 unique/468 index/71 CHECK; OpenAPI 118 operation/115 path/130 schema. A01–A13 K06 sonlu tasarım/prototip kabul kararı [final architecture acceptance](06-FINAL-ARCHITECTURE-ACCEPTANCE.md) içindedir. Bu ERD v0.1 tarihsel mantıksal taslaktır; güncel fiziksel sütun envanteri [physical model](physical-model-v0.2.json), sahiplik/operasyon izi [I02 semantic trace](06-I02-SEMANTIC-TRACE.md) içindedir. Aşağıdaki 177 tablo/v0.3.4 atıfları daha eski inceleme tarihlerini kaydeder; güncel sayım değildir.
> 31.12.2026 güncel fiziksel aday v0.3.4: **177 tablo/1.225 kolon/382 FK/114 unique/465 index/69 CHECK; OpenAPI 116 operation/113 path/125 schema**. Bu ERD v0.1 mantıksal tarihsel taslaktır; 177 fiziksel tablonun tam insan semantik incelemesi değildir. Güncel fiziksel modeldeki 177 tablo ve riskleri [I02 trace](06-I02-SEMANTIC-TRACE.md), müşteri/satıcı/destek sahiplik sınırları [v0.3.4 ownership](06-OWNERSHIP-SEMANTICS.md), açık kabul koşulları [v0.3.4 reconciliation](06-V028-RECONCILIATION.md) içindedir. [Kaynak, veri geçişi ve yerel donanım sözleşmesi](06-SOURCE-MIGRATION-HARDWARE.md).

İnceleme adayı; DDL/migrasyon değil. 143 mantıksal varlık; uygulama migrasyonlarında fiziki alan tipleri, nullable, FK/index ve partition/retention tabloları tek tek doğrulanacak.

## Ortak tip ve sınırlar
Kimlikler UUID (DB BINARY(16), API canonical UUID); global katalog/kimlik id, tenant-owned PK (tenant_id,id) ve bütün child FK aynı tenant ile; tenant_id actor context'ten. branch/warehouse same-tenant FK, status flags version BIGINT UNSIGNED optimistic. UTC DATETIME(6), currency ISO4217, metal/unit enum versioned (g, has_g, ct, adet, TL/FX); quantity decimal(24,8), money decimal(24,4), purity decimal(8,4), rate decimal(24,8), intermediate arbitrary precision; no float. Sensitive data encrypted at rest with envelope keys, access scope. Event/journal posted immutable, reversal new record. PII lifecycle separate policy, legal retention verified, never erase posted ledger. Index tenant+branch+status+time and tenant+product+warehouse; global public offer index allowed only projection. All IDs/FKs explicit, logical cross-schema/service refs cannot bypass authorization: authority validates owner; no admin access to ERP or cross-service DB credentials. Where conditional uniqueness needed use explicit claim table, not unsupported partial indexes. Provider secret absent from all Kuyumcu tables. Support/backup separate trust root, logical ops listed for mapping but not shared schema credentials.

## İlişki özeti
```mermaid
erDiagram
 TENANT ||--o{ BRANCH : owns
 BRANCH ||--o{ WAREHOUSE : contains
 TENANT ||--o{ STAFF : employs
 TENANT ||--o{ DEVICE : registers
 CANONICAL_PRODUCT ||--o{ CANONICAL_VARIANT : has
 CANONICAL_VARIANT ||--o{ PRODUCT : referenced
 PRODUCT ||--o{ INVENTORY_UNIT : owns
 PRODUCT ||--o{ STOCK_BUCKET : counted
 STOCK_BUCKET ||--o{ STOCK_ALLOCATION : grants
 STOCK_ALLOCATION ||--o{ RESERVATION : secures
 INVENTORY_UNIT ||--o| SERIAL_CLAIM : claimed
 PRODUCT ||--o{ PUBLICATION : publishes
 PUBLICATION ||--o| OFFER : projects
 CUSTOMER ||--o{ CART : owns
 CART ||--o{ CART_LINE : contains
 CUSTOMER ||--o{ CART_LINE : owns
 OFFER ||--o{ CART_LINE : selected
 CUSTOMER ||--o{ PRICE_ALERT : owns
 OFFER ||--o{ PRICE_ALERT : watched
 PRICE_ALERT ||--o{ ALERT_DELIVERY : queues
 CUSTOMER ||--o{ ALERT_DELIVERY : scope
 TENANT ||--o{ ALERT_DELIVERY : seller_scope
 CUSTOMER ||--o{ SUPPORT_TICKET : requests
 TENANT ||--o{ SUPPORT_TICKET : business_scope
 TENANT ||--o{ SUPPORT_GRANT : authorizes
 DEVICE ||--o{ SUPPORT_GRANT : bound
 CHECKOUT ||--o{ ORDER_HEADER : splits
 ORDER_HEADER ||--o{ ORDER_LINE : includes
 ORDER_LINE }o--|| RESERVATION : uses
 CHECKOUT ||--o{ PAYMENT_INTENT : pays
 BUSINESS_TX ||--o{ JOURNAL : posts
 JOURNAL ||--o{ JOURNAL_LINE : balances
 ORDER_HEADER ||--o{ COMMERCE_JOURNAL : posts
 COMMERCE_JOURNAL ||--o{ COMMERCE_JOURNAL_LINE : balances
 ORDER_HEADER ||--o{ SHIPMENT : ships
 ORDER_HEADER ||--o{ RETURN_CASE : returns
 INTEGRATION_BINDING ||--o{ INTEGRATION_CONNECTION : binds
 INTEGRATION_CONNECTION ||--o{ EXTERNAL_ORDER_REF : observes
```

## identity — İşletme/kimlik/izin
| Varlık | Anahtar ve temel alanlar | İlişki / kısıt |
|---|---|---|
| tenant | id; legal_name; status; policy_version | platform onboarding; status index |
| branch | tenant_id,id; name; activity; status | tenant; UNIQUE tenant/name |
| warehouse | tenant_id,id; branch_id; code; status | branch composite; unique branch/code |
| staff | tenant_id,id; login_normalized; password_hash; status; auth_epoch | tenant; unique tenant/login |
| staff_branch | tenant_id,staff_id,branch_id; status | staff + branch composite |
| role | tenant_id,id; code; version | tenant; unique tenant/code |
| permission | id; code; resource; action | global permission; unique code |
| role_permission | tenant_id,role_id,permission_id; scope_kind | role + permission |
| staff_role | tenant_id,staff_id,role_id,branch_id; valid_until | staff + role + branch |
| device | tenant_id,id; branch_id; public_key; fingerprint_hash; status; epoch | branch; unique tenant/key |
| staff_session | tenant_id,id; staff_id; device_id; refresh_hash; expires_at; revoked_at | staff/device; unique refresh hash |
| mfa_factor | tenant_id,id; staff_id; type; protected_secret_or_pubkey; state | staff; secret access restricted |
| seller_application | tenant_id,id; branch_id; status; submitted_at | tenant/branch; status index |
| verification_document | tenant_id,id; application_id; type; protected_object_id; valid_until; decision | application; validity index |
| customer | id; login_normalized; password_hash; status | global customer identity; distinct login |
| customer_session | id; customer_id; refresh_hash; expires_at | customer; unique refresh hash |
| customer_mfa | id; customer_id; type; protected_secret_or_pubkey; status | customer |
| platform_admin | id; login_normalized; password_hash; status; auth_epoch | global admin; independent identity |
| admin_session | id; admin_id; refresh_hash; expires_at; revoked_at | platform_admin |
| admin_mfa | id; admin_id; type; protected_secret_or_pubkey; status | platform_admin |
| admin_role | id; code; permission_version | separate admin roles |
| admin_role_member | admin_id,role_id | platform_admin/admin_role |
| admin_role_permission | role_id,permission_id | admin_role/permission; no private ERP scope |

## catalog — Merkezi katalog
| Varlık | Anahtar ve temel alanlar | İlişki / kısıt |
|---|---|---|
| category | id; parent_id; code; name; version; state | self parent; unique code |
| attribute | id; code; datatype; unit; version | unique code |
| attribute_value | id; attribute_id; code; display | attribute; unique attribute/code |
| category_attribute | category_id,attribute_id; required; order_no | category/attribute |
| metal | id; code; unit | unique code |
| purity | id; metal_id; karat_theoretical; commercial_milyem | metal; unique metal/milyem |
| canonical_product | id; category_id; sku; brand; state; version | category; unique SKU |
| canonical_variant | id; product_id; variant_key; version | canonical_product; unique product/variant |
| variant_attribute | variant_id,attribute_id; value_id or typed_value | variant/attribute/value; value matches attribute |
| sarrafiye_spec | id; variant_id; family; type; nominal_mass; purity_id; mint_year_rule | canonical_variant/purity; unique family/type |
| media_asset | id; owner_kind; owner_ref; object_key; digest; moderation_state | scoped owner; unique object key |
| certificate_type | id; issuer_code; scheme; required_fields_version | unique issuer/scheme |

## erp — Özel ERP / stok otoritesi
| Varlık | Anahtar ve temel alanlar | İlişki / kısıt |
|---|---|---|
| product | tenant_id,id; variant_id; local_sku; owner_kind; eligibility; version | catalog variant by ID; unique tenant/local_sku |
| product_certificate | tenant_id,id; product_id; type_id; number; secure_asset_ref | product/type; unique tenant/type/number |
| product_measurement | tenant_id,id; product_id; gross_g; gemstone_ct; other_g; net_g; purity_id; actual_milyem; measured_at | product/purity; immutable measurement revision |
| product_media | tenant_id,product_id,media_id; sort_no | product/authorized media |
| publication | tenant_id,id; product_id; offer_id; state; version; last_ack | product; unique product/offer |
| inventory_unit | tenant_id,id; product_id; warehouse_id; lot_id; serial; state; quantity; version | product/warehouse/lot; unique tenant/serial if nonnull |
| inventory_lot | tenant_id,id; product_id; supplier_party_id; lot_code; received_at | product/private_party; unique tenant/lot_code |
| stock_bucket | tenant_id,id; product_id; warehouse_id; physical_qty; reserved_qty; offline_qty; external_qty; other_qty; version | product/warehouse; unique tenant/product/warehouse; nonnegative and sum<=physical |
| stock_movement | tenant_id,id; unit_id; bucket_id; source_tx_id; type; qty_delta; version; at | inventory unit/bucket; immutable; unique source/line |
| stock_allocation | tenant_id,id; bucket_id; unit_id nullable; kind; grantee_id; qty_granted; qty_consumed; state; version; expires_at | bucket/unit; unique active serial claim via serial_claim |
| serial_claim | tenant_id,unit_id; allocation_id; version | inventory_unit/allocation; one active claim per serial |
| reservation | tenant_id,id; allocation_id; order_ref; quantity; state; version; expires_at | allocation; unique order_ref/line |
| transfer | tenant_id,id; from_warehouse_id; to_warehouse_id; state; version | two warehouses same tenant |
| transfer_line | tenant_id,id; transfer_id; unit_id; qty; received_qty | transfer/unit; positive qty |
| count_session | tenant_id,id; warehouse_id; type; state; approved_by; version | warehouse/staff; open/close state |
| count_line | tenant_id,id; count_id; unit_id; expected_qty; counted_qty; reason | count_session/unit; unique count/unit |
| private_party | tenant_id,id; kind; protected_name; consent_ref; state | tenant; private access |
| business_tx | tenant_id,id; branch_id; actor_id; channel; kind; status; rule_version; reversed_tx_id; idempotency_ref | branch/staff; immutable posted; reversal self FK |
| business_line | tenant_id,id; tx_id; product_id; qty; measurement_id; rate_id; unit_amount; currency | business_tx/product/measurement/rate |
| payment_leg | tenant_id,id; tx_id; method; unit_code; qty; reference; direction | business_tx; no PAN |
| ledger_account | tenant_id,id; branch_id; party_id nullable; account_type; unit_code; status | branch/party; unique scoped account |
| journal | tenant_id,id; tx_id; unit_code; posted_at; reversal_of; rule_version | business_tx; one journal/unit/revision |
| journal_line | tenant_id,id; journal_id; account_id; debit; credit; unit_code | journal/account; one positive side; balance each unit |
| cash_shift | tenant_id,id; branch_id; staff_id; opened_at; state; close_count_id | branch/staff/count_session |
| cash_shift_balance | tenant_id,shift_id,unit_code; opening; expected; counted; variance | cash_shift; unit separately |
| bank_connection_ref | tenant_id,id; provider_connection_ref; masked_label; status | opaque Hub ref; no secrets |
| bank_entry | tenant_id,id; bank_connection_id; provider_event_id; unit; amount; booked_at | connection; unique provider event |
| bank_match | tenant_id,id; bank_entry_id; tx_id; status; approved_by | bank_entry/business_tx/staff |
| fiscal_document | tenant_id,id; tx_id; type; provider_ref; state; tax_rule_version; digest | tx; unique provider ref / doc revision |
| custody | tenant_id,id; owner_party_id; unit_ref; measurement_id; state; received_at | private_party; not saleable stock |
| custody_movement | tenant_id,id; custody_id; kind; quantity; actor_id; receipt_ref | custody/staff; immutable movement |
| refinery_batch | tenant_id,id; party_id; input_has; expected_has; returned_has; approved_diff; state | private_party; explicit variance |
| refinery_line | tenant_id,id; batch_id; lot_id; qty; purity; net_has | refinery_batch/inventory_lot |
| recipe | tenant_id,id; product_id; revision; state | product; unique product/revision |
| recipe_line | tenant_id,id; recipe_id; material_product_id; qty; unit_code | recipe/product |
| work_order | tenant_id,id; recipe_id nullable; custody_id nullable; party_id; state; version | recipe/custody/private_party |
| work_step | tenant_id,id; work_order_id; sequence; department; accepted_by; state | work_order/staff; unique order/sequence |
| work_material | tenant_id,id; work_step_id; lot_id; input_qty; return_qty; scrap_qty; approved_diff | step/lot; separate units |
| quality_case | tenant_id,id; work_order_id; step_id; state; reason; decision | work_order/work_step |
| staff_incentive | tenant_id,id; staff_id; tx_id; rule_version; amount; unit | staff/business_tx |
| loyalty_event | tenant_id,id; party_id; tx_id; points_delta; consent_ref | private_party/business_tx; private |
| deposit | tenant_id,id; party_id; work_order_id; unit; amount; rate_id; state; contract_ref | private_party/work_order/rate |
| rate_snapshot | tenant_id,id; source_ref; metal_id; bid; ask; currency; source_at; captured_at; quality | metal; immutable |
| price_rule | tenant_id,id; product_id; channel; version; formula_type; parameters; state | product; unique scope/version |
| price_state | tenant_id,product_id,channel; rule_id; high_water; baseline; price; version; rate_id | product/price_rule/rate_snapshot |
| integration_binding | tenant_id,id; app_id; hub_tenant_ref; state; policy_version | unique tenant/app; opaque reference |
| integration_connection | tenant_id,id; binding_id; provider_code; hub_connection_ref; status; capability_version | binding; unique binding/provider/connection ref |
| external_mapping | tenant_id,id; connection_id; product_id; remote_sku; remote_listing_ref; version | connection/product; unique connection/remote_sku |
| external_order_ref | tenant_id,id; connection_id; external_order_id; external_line_id; allocation_id; tx_id; state | connection/allocation/tx; unique connection/order/line |
| import_batch | tenant_id,id; source_digest; mapping_version; state; approved_by | staff; unique import scope/digest |
| import_row | tenant_id,id; batch_id; row_no; source_key; result; target_ref | import_batch; unique batch/row |
| equipment | tenant_id,id; branch_id; type; config_version; calibration_at; status | branch; no raw secret |
| training_session | tenant_id,id; staff_id; sandbox_ref; state | staff; physically separate training DB |

## commerce — Online ve kamuya açık projeksiyon
| Varlık | Anahtar ve temel alanlar | İlişki / kısıt |
|---|---|---|
| seller_public | tenant_id,id; legal_public_ref; display_name; verified; state | approved public identity projection |
| offer | tenant_id,id; seller_id; variant_id; public_product_ref; price; currency; version; state | seller_public/catalog; unique seller/product; no cost |
| offer_stock | tenant_id,offer_id; quantity; authority_version; updated_at | offer; projection only |
| offer_media | tenant_id,offer_id,media_id; sort_no | offer/approved media |
| cart | id; customer_id; state; version | customer |
| cart_line | id; cart_id; customer_id; tenant_id; offer_id; quantity; offer_version | composite cart/customer owner FK + seller tenant/offer FK; unique cart/tenant/offer; cart can span sellers |
| checkout | id; cart_id; customer_id; state; idempotency_ref; expires_at | cart/customer |
| customer_address | id; customer_id; protected_address; state | customer; fulfillment-only exposure |
| order_header | tenant_id,id; checkout_id; customer_id; address_ref; state; currency; version | checkout/customer; split per seller |
| order_line | tenant_id,id; order_id; offer_id; reservation_ref; price_snapshot; qty; tax_rule_version | order_header/offer; immutable captured snapshot |
| payment_intent | id; checkout_id; provider_ref; amount; currency; state; version | checkout; unique provider ref |
| payment_event | id; intent_id; provider_event_id; digest; state; received_at | intent; unique provider/event |
| payment_allocation | tenant_id,id; order_id; intent_id; amount; currency | order/intent; sum <= confirmed capture |
| commerce_journal | tenant_id,id; order_id; unit_code; reversal_ref; posted_at | order; immutable |
| commerce_journal_line | tenant_id,id; journal_id; account_code; debit; credit; currency | journal; per unit balance |
| commission_rule | id; version; rate; effective_at; status | rate undecided by user; no default active |
| commission | tenant_id,id; order_id; rule_id; basis; amount; currency; state | order/rule; unique order/rule/revision |
| settlement | tenant_id,id; provider_ref; currency; amount; state; reconciled_at | verified online only; unique provider ref |
| settlement_line | tenant_id,id; settlement_id; order_id; commission_id; net_amount | settlement/order/commission |
| shipment | tenant_id,id; order_id; provider_ref; declared_value; state | order; unique tracking ref scoped |
| delivery_token | tenant_id,id; shipment_id; hash; expires_at; consumed_at | shipment; one use |
| return_case | tenant_id,id; order_id; state; reason; version | order; no stock restore by refund alone |
| return_line | tenant_id,id; case_id; order_line_id; qty; inspection; restock_decision | case/order_line |
| refund | tenant_id,id; return_id; intent_id; provider_ref; amount; state | return/payment; unique provider refund |
| dispute | tenant_id,id; order_id; state; assigned_admin_id | order/admin; audit |
| thread | tenant_id,id; customer_id; order_id nullable; state | customer/seller; scoped |
| message | tenant_id,id; thread_id; sender_ref; body_ref; moderation_state | thread; access by participants |
| moderation_case | tenant_id,id; entity_type; entity_ref; reason; decision; appeal_state | authorized ref; legal exceptions |
| special_offer | tenant_id,id; thread_id; offer_id; price; expiry; state | thread/offer; leads to platform checkout |
| review | tenant_id,id; order_line_id; customer_id; rating; content_ref; state | verified product review only; no seller stars |
| question | tenant_id,id; offer_id; customer_id; state; answer_ref | offer/customer |
| favorite | customer_id,tenant_id,offer_id; created_at | customer/offer |
| notification_preference | customer_id,channel,topic; enabled; consent_version | customer |
| notification | id; customer_id; type; payload_ref; state | customer; minimal payload |
| campaign | tenant_id,id; kind; version; start_at; end_at; status | seller/platform scope explicit |
| cms_page | id; slug; locale; version; state; content_ref | unique slug/locale/version |
| cms_menu_item | id; parent_id; page_id; order_no; state | self/page |
| b2b_request | tenant_id,id; variant_id; unit; requested_qty; remaining_qty; state; version | verified tenant/catalog |
| b2b_quote | tenant_id,id; request_ref; offer_id; quantity; price; expires_at; state | seller offer; request identity scoped |
| b2b_award | tenant_id,id; request_ref; quote_ref; reservation_ref; qty; state | atomic remaining; multiple winners within qty |
| warranty_case | tenant_id,id; order_line_id; certificate_ref; kind; state | order_line; aftersales |
| support_ticket | id; customer_id nullable; tenant_id nullable; purpose; state; protected_ref | customer-only, tenant-only or joint; both NULL denied; not remote session |

## ops — Operasyon / güvenlik
| Varlık | Anahtar ve temel alanlar | İlişki / kısıt |
|---|---|---|
| idempotency_record | scope_hash,key; request_hash; result_ref; state; expires_at | unique scope/key; financial durable tx ref not TTL-only |
| outbox_event | id; scope_ref; aggregate_ref; version; type; payload_ref; created_at | transactional; unique aggregate/version/type |
| inbox_event | source,scope_ref,event_id; payload_hash; state; processed_at | dedup; conflicting hash quarantine |
| queue_job | id; event_id; state; lease_until; fence; attempts; next_at | outbox/inbox; due index |
| sync_device_cursor | tenant_id,device_id; last_contiguous_seq; epoch; last_hash | device; atomic update |
| sync_event | tenant_id,device_id,seq; event_id; hash; prev_hash; schema_version; state | cursor; unique tenant/device/event |
| audit_event | id; scope_ref; actor_ref; action; result; correlation; digest; at | append-only audit; sensitive payload excluded |
| release_manifest | id; version; platform; artifact_digest; signature_ref; state | separate signing authority |
| diagnostics_event | id; tenant_ref; device_ref; redacted_payload_ref; consent_ref; expires_at | composite FK (tenant_ref,device_ref) → device(tenant_id,id); same-tenant device binding |
| backup_manifest | id; scope_ref; snapshot_ref; binlog_pos; checksum; key_version; state | independent backup identity |
| recovery_case | id; epoch; manifest_ref; state; approved_by; reconciliation_ref | independent recovery authority |
| support_grant | id; tenant_ref; device_ref; expert_ref; scope; expires_at; state | composite tenant/device FK; independent support service; not marketplace credential |
| support_audit | id; grant_id; action; time; digest | independent support_grant; no raw secrets |
| price_alert | id; customer_id; tenant_id; offer_id; currency; kind; target_price; state; version | customer-owned alert scoped to seller offer; customer/tenant composite parent identity |
| alert_delivery | id; customer_id; tenant_id; alert_id; event_id; channel; state; attempts; created_at | composite customer/tenant/alert FK; retries revalidate parent, consent and destination |

## Yerel SQLite
Tek tenant+device profili, SQLCipher aday şifreleme (gerçek proof ayrı). local_meta(schema_version,tenant,device,epoch); local_catalog, local_product, local_price_snapshot, local_stock_grant, local_serial_claim, local_operation, local_journal/local_journal_line, local_custody, local_outbox, local_ack, local_conflict, local_snapshot_manifest, local_user_policy; scoped PK, sequence unique, immutable event hash chain, encrypted backups; amounts canonical fixed-scale decimal text or checked bounded int, no REAL arithmetic. Device key OS-protected, no provider credential. Snapshot private customer fields minimized and only role scope. Sync apply/ack transaction; no live MariaDB direct connect.
## Tamamlama
This model maps core domains and WIN/WEB/ADM inventory; physical DDL, complete per-column constraints and workload sizing, legal field retention, transaction lock order/index execution plans, recovery/test evidence remain before relevant production acceptance. 06 review must check every F/W/C/D requirement including distinct B2B, training, CMS, notification, private ERP. No schema deployed.

## 13 Aralık 2026 — 06 fiziksel model / API v0.2
Önceki head 229188b61cfd7f084166544455b5131bfaffd5a8 gerçek Push 49031489476, PR 49031494063, Windows ve MariaDB 49031489551 4/4 job success. EKOSİSTEM-01 ve G01–G12 korunur. contracts/physical-model-v0.2.json: 160 tablo (önceki 143 + 17), 1035 kolon, 312 FK, 56 explicit unique, 17 explicit check, 399 explicit secondary index; prototypes/session06/physical-schema.sql yalnız geçici CI fixture, üretim migrasyonu değil. OpenAPI v0.2: 113 operation (önceki 93 dahil, iki eski rota deprecated), 110 path, 111 schema; own/external channel route, reservation, history/alert/share, SEO/sitemap/Merchant/organic/consent. Yeni gerçek schema/negative/restore ve Windows imzalı lease/tamper/şifreli backup testleri Actions'da bu head üzerinden doğrulanacak. Bunlar sentetik izole teknik prototip; actual Hub/Google/production provider, signed EXE/MSI installer, full offline clock/revoke, full domain state/ledger, independent remote support, distributed recovery and timed RPO/RTO, exact legal/retention/accessibility/scale proof açık. 06 kapanmaz, 07 başlamaz. K01–K14/F01–F27/95/KI01–KI10/UH01–UH16/UX01–UX08/G01–G12, 60 plan ve Zümrüt kimliği korunur. Yalnız Kuyumcu; KodPazar/Pazardayız yazma, main merge/dağıtım yok.


## EKOSİSTEM-02 — 06/60 v0.2.4 candidate / 13.12.2026
| Yeni varlık | Kimlik / ilişki |
|---|---|
| category_target_projection | PK target_app_id+central_category_id; same-target parent FK, local_category FK, distribution/schema version + digest/state |
| category_tariff_version | PK target_app_id+central_category_id+tariff_version; projection FK, rate fraction, effective interval, inherit, tax/rounding/evidence |
| order_line_tariff_snapshot | PK tenant_id+order_line_id, same tenant/order/line FK, own-target category + source tariff FK, basis/rate/amount/tax/currency/time/version |

Projection parent same target; cycle and full hierarchy/schema validation at admission; target scope derived from trusted binding, not client. Snapshot immutable and survives withdrawal; legacy commission_rule/commission retained as historical/aggregate design, no double posting. Order-line source must be same category or explicitly inherited ancestor; active version selection serialized, overlaps reject. Actual production schema and full domain review open.
Ortak master v1.2 §12 blob f8c96db97489ddc4803a58886624aa5b8fe52715 bağlayıcı. KodPazar merkezi taxonomy ve target+category tarife yönetim otoritesi; Kuyumcu kendi canonical ürün/varyant ve own-order komisyon/hakediş ledger otoritesi. Kategori seçimi many-to-many, satıcı satış yetkisi değil. Harici mapping korunur. Pazardayız %8 tavanı Kuyumcu'ya uygulanmaz, gerçek oran onaylanmadı. 60/95, Zümrüt, EKOSİSTEM-01, K/F/KI/UH/UX/G korunur. Core bitmeden Hub geliştirmesi yok; yalnız tasarım ve izole fixture.


## 06/60 — EKOSİSTEM-02 tarife belirsizliği regresyonu / 13.12.2026
Exact predecessor 4617e34daf424a4f0fa738a73ff7e5234ea21e36: Push spec 49096185253, PR spec 49096190959, technical Push 49096185236 actual 4/4; MariaDB job 151023603170 145 PASS, Windows job 151023602922 111 PASS (tekrarlar dahil), toplam 256. Master v1.2 §12 doğrulandı. İzole quote fixture incelemesinde üst kategori tarifesi çakışma sayımı allow_inherit filtresiyle yapıldığından biri devralınabilir diğeri devralınamaz iki eşzamanlı tarife yanlışlıkla tek geçerli tarife gibi seçilebiliyordu. Önce tüm etkin üst tarife kayıtlarının tekilliği, sonra explicit inheritance kontrolü; iki yeni regresyon (çakışmada ret ve çakışma kaldırıldığında doğru seçim). Yeni exact-head CI beklenir. 163 tablo/1081 kolon/338 FK/80 unique/426 index/43 check, 115 API/114 schema değişmedi. Bu fixture tek seviyeli, gerçek imzalı dağıtım, çok seviyeli ancestor/cycle, eşzamanlı admission/quote/snapshot, gerçek ledger partial reversal ve stok withdrawal E2E henüz açık; kategori bağlantısı stok veya çapraz sektör yetkisi değildir. Kuyumcu oranı belirlenmedi; Pazardayız tavanı taşınmadı. 60/95/Zümrüt/K/F/KI/UH/UX/G ve EKOSİSTEM-01/02 korunur. AC06 açık, 07 yok; gerçek cihaz/reboot, uzak destek, immutable offsite/KMS ve ölçülen DR, domain review ve sonraki planlı sağlayıcı/pilot kapıları açık. Core bitmeden Hub yok. Sıradaki KodPazar Core 15/15. Main merge/deploy/diğer çalışma dallarına yazma yok.


## 06/60 — üçüncü tur: çok seviyeli tarife hiyerarşisi / 13.12.2026
Exact predecessor ddb0f6ab5654be31fc563865caf7d553eeb6c4aa: Push spec 49096572034, PR spec 49096576611, teknik Push 49096572045 gerçek 4/4. MariaDB 151024851650 147 PASS/147 farklı; Windows 151024851863 111 PASS/45 farklı; 258/192. Önceki üst tarife çakışma negatifleri, signed test MSI, SQLCipher, PITR ve backup/stock/refund testleri başarılı. İzole category_tariff_probe artık bütün own-target aktif üst yolu doğrular (doğrudan tarife dahil), en yakın geçerli tek tarife ve açık devralma, eksik/çakışan/izin vermeyen yakın tarife güvenli ret; daha uzak oranla yetki atlanmaz. 64 node fixture güvenlik sınırı üretim kategori limiti değildir; döngü ret, pending ancestor ret, interval sonu ve restore için 7 yeni gerçek MariaDB regresyonu eklendi. Tam şema/evidence imzası, concurrent admission/quote/snapshot ve DB transaction, gerçek ledger reversal/stock withdrawal E2E, dinamik signed close, gerçek reboot/uzak destek/immutable offsite/KMS/ölçülen DR henüz açık. 163/1081/338/80/426/43 ve 115 API/114 schema değişmedi; üretim oranı/Hub yok. AC06 açık, 07 yok; 60/95/Zümrüt, EKOSİSTEM-01/02 ve diğer bağlayıcı gereksinimler korunur. Yeni exact-head CI beklenir. Sıradaki KodPazar Core 15/15; Pazardayız v1.3 yerel 384 kontrolü henüz GitHub'a aktarılmadı, kendi sonraki turunda giderilecek. Main merge/deploy/diğer çalışma dallarına yazma yok.

## 13.12.2026 — Master v1.6 kaynak/migration/donanım uyarlaması

Mevcut fiziksel aday 163 tablo/1081 kolon/338 FK/80 unique/426 index/43 check ve OpenAPI 115/114 değişmez. `import_batch` source_digest/mapping_version/approved_by taşır fakat tam kaynak bağlamı, preview signature/hash, checkpoint, cutover epoch yoktur. `import_row.target_ref` NOT NULL olduğu için no-target quarantine mevcut modelle temsil edilemez; immutable kaynak instance+key/digest eşsizliği ve satır hata/dönüşüm izi ayrıca gerekir. `equipment` sürüm/izin/gerçek test matrisi; `fiscal_document` unknown/inquiry/retry/idempotency alanları eksiktir. Ayrı fixture tabloları bu fiziksel tasarım boşluklarını kapanmış göstermez; 06 domain review ve planlı model/migrasyon açık kalır.

Ayrıntı ve izlenebilirlik: [06 kaynak, veri geçişi ve donanım adayı](06-SOURCE-MIGRATION-HARDWARE.md).
