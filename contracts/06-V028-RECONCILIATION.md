# K06/60 — v0.3.4 semantic reconciliation (01.01.2027)

Current Main baseline: `d63492f77d0d08fe5ed1cc720a338d7aefa76e68`; model/OpenAPI v0.3.4: **177 tables / 1,225 columns / 382 FK / 114 unique / 69 CHECK / 465 indexes; 116 operations / 113 paths / 125 schemas**. PR #18 typed support sender is merged and exact-head Push 5/5 + PR 3/3 + Main 5/5 passed. Current K06 follow-up branch `session/k06-final-semantic-review` adds 29 semantic invariant profiles, explicit mapping of all 177 tables and 116 API operations, and a Specification CI probe. New branch CI is pending. This does not close runtime handler, full domain state-transition or external-provider/device/DR gates. K06 open; K07 not started.

---

# K06/60 — v0.3.3 semantik uzlaştırma ve açık kabul matrisi

Tarih: 31 Aralık 2026 (UTC)  
Durum: **K06 açık · teknik uygulama ve otomatik doğrulama sürüyor · K07 başlamadı**  
Amaç: Main'deki v0.2.8 tasarım adayını kaynak dosyaları, MariaDB şeması, OpenAPI ve mevcut testlerle tek bir güncel envantere bağlamak. PR #17 source HEAD `683d4756f7cc74131749ac0a105af305e6dad468` Push+PR 8/8 başarılıdır; merge commit `3757888a456b4c27145300a6bc0ea23fc229444b` Main CI 5/5 başarılıdır. Beş Main ham logunda exact checkout SHA eşleşmesi doğrulandı. Buyer support modeli ve tek yönlü redaction trigger'ı Main'e alınmıştır. Bu belge üretim migrasyonu, canlı API veya nihai kabul değildir.


## 31.12.2026 — buyer support content model

- Candidate route POST /buyer/support/requests is buyer-authenticated and permission-gated; the API body does not accept customer_id or tenant_id. Customer scope must be derived from the authenticated buyer, and an optional order_id must be checked against that buyer.
- New support_message table stores envelope ciphertext only (MEDIUMBLOB), 12-byte nonce, 16-byte authentication tag, opaque key reference, typed sender, ticket FK, retention_until and redacted_at. It deliberately has no plaintext body column.
- MariaDB ownership probe checks valid encrypted-envelope storage, rejects untyped senders, empty ciphertext and missing/foreign ticket references, proves one-way ciphertext redaction, and rejects restoration of redacted content. The merged v0.3.3 Main exact-head MariaDB probe completed successfully.
- This is schema/contract/probe coverage, not a deployed route handler or cryptographic service. A BEFORE UPDATE trigger permits only one-way redaction and freezes envelope metadata. TLS, actual AEAD encryption/decryption, KMS/key lifecycle, privileged expiry/redaction worker, access audit, transcript read/export, deletion and legal-hold policy remain technical implementation gates. No fixed legal retention duration is approved by the fixture's sample timestamps.
- User review remains reserved for full project completion; it is not an intermediate PR or technical-stage gate.

## 1. Güncel teknik kaynak ve sayımlar

- Fiziksel model: contracts/physical-model-v0.2.json, aday v0.3.3. **177 tablo, 1.222 kolon, 377 FK, 112 unique, 69 CHECK, 462 ikincil indeks.**
- OpenAPI: contracts/openapi-v1.json. **116 HTTP operation, 113 path, 125 schema, 116 benzersiz operationId.** Yerel $ref taramasında çözümsüz referans yok. K06 tasarım şemaları henüz mevcut çalışan route'lara bağlanmış üretim endpoint'i değildir.
- Statik model denetimi: sayımlar JSON metrics ile birebir eşleşti. 177 tablonun her birinde PK/unique/index kolonları mevcut; 377 FK'nın yerel ve hedef kolonları mevcut; her FK hedefi PK veya unique anahtara eşleşiyor. Yeni semantic_trace_probe.py, 177 fiziksel tablo adını ve 116 OpenAPI method/path/operationId üçlüsünü I02 trace ile birebir eşleştirir; bu yapısal kapsam kontrolüdür, iş alanı semantik kabulü değildir.
- MariaDB v0.2.8 Main kanıtı: run 52791673560 (Windows + MariaDB), 52791673513 (Hub contract + migration), 52791673692 (specification). Beş Main işi de bf594543abacee958a51378fcb1cd0d6ae541ca6 üzerinde başarılı; beş ham logda gerçek checkout SHA bu merge SHA ile eşleşti. MariaDB job'unda 176 tablo/1.204 kolon/372 FK/107 unique/63 CHECK/456 index sayımları ve 52 adet v0.2.8 davranış kontrolü geçti. Windows 471, Hub contract 29, migration 488, specification 98 PASS satırı kaydedildi. PASS satırı sayıları benzersiz işlev sayısı değildir.
- v0.2.9–v0.3.3 değişiklikleri eski v0.2.8 Main kanıtının parçası değildir. Güncel v0.3.3 PR #17 source HEAD `683d4756f7cc74131749ac0a105af305e6dad468` için Push+PR 8/8, merge commit `3757888a456b4c27145300a6bc0ea23fc229444b` için Main 5/5 iş başarılıdır; beş Main ham logu exact checkout SHA eşleşmesini doğrular. PR #17 merged. CI başarısı K06 mimari kabulü veya üretim hazır oluşu değildir.

## 2. I02 ve belge tutarsızlıkları

PR öncesinde 06-I02-SEMANTIC-TRACE.md içinde 168 tablo satırı vardı. Güncel modeldeki aşağıdaki dokuz tablo o eski trace'te eksikti; bu PR'da dokuz satır eklendi ve mevcut trace 177 tabloya tamamlandı:

| Eksik tablo | Sorumluluk | Kalan semantik inceleme |
|---|---|---|
| equipment_profile_evidence | Ekipman/firmware/driver/OS/protokol profili ve geçerlilik kanıtı | Üretici, gerçek cihaz, imza, sürücü ve izin zinciri |
| fiscal_operation_context | İşlem, şube, cihaz, ekipman profili, mali belge ve tutar bağlamı | Gerçek mali sağlayıcı, idempotency ve unknown/reconcile yaşam döngüsü |
| fiscal_inquiry_evidence | Orijinal işlem için sorgu sonucu kanıtı | Sağlayıcı imzası, güvenilir zaman ve gerçek cihaz sorgusu |
| fiscal_retry_authorization | Yalnız kesin başarısızlık için süreli tekrar izni | Yetkili imza, güncel izin ve üretim one-use yürütümü |
| import_grant_scope | Kaynak veri grubu başına ayrı read/export/import/sync hakları | Hak-yöntem ilişkisi, iptal ve güncel grant yeniden doğrulaması |
| import_row_receipt | Satır, sıra, kaynak/onay/sonuç digest alındısı | Satır + identity + checkpoint ile aynı transaction ve replay |
| fiscal_retry_consumption | İşlem/deneme başına kalıcı tek kullanımlık tüketim | Gerçek cihaz ve sağlayıcı durumuyla crash/retry mutabakatı |
| order_line_tariff_posting | Değişmez sipariş satırı tarife snapshot'ını journal ve outbox'a bağlama | Gerçek order/intent/line scope, ledger, vergi ve iade ters kaydı |
| support_message | Şifreli destek mesajı zarfı, typed sender, ticket FK ve retention/redaction | Gerçek AEAD, KMS, erişim audit'i, retention worker ve key destruction |

06-I02-current-inventory.json önceki 174 tablo / 1.184 kolon / 362 FK / 96 unique / 60 CHECK / 447 index ve 115/114 API envanterini taşıyordu. Bu, v0.2.8/v0.2.9 için güncel değildir. 06-ERD.md, 06-API.md, 06-ACCEPTANCE-GAPS.md ve 06-SOURCE-MIGRATION-HARDWARE.md içindeki bazı üst açıklamalar da eski 163 tablo ve 114 şema sayılarını güncelmiş gibi sunuyordu. Bu PR'da güncel sürüm notları ve dokuz I02 satırı eşleştirildi. Son denetimde 177 model tablosunun 177'si I02 tablosunda, 116 OpenAPI operation'ın 116'sı route trace'inde yer aldı; eksik/fazla tablo veya route yok. Bu yapısal iz, satırların tam iş kuralı semantik kabulü değildir. Tarihsel bölümler tarihsel olarak kalır.

## 3. v0.2.9 düzeltmesi — kaynak hakkı ile bağlantı yöntemi

Kaynak grant'inde capability (file_once/api_once/db_once/api_continuous) ile import_grant_scope.right_name (source_read/source_export/source_import/source_sync) ayrı kavramlardır. Önceki modelde source_sync değerinin yalnız api_continuous ile kullanılacağı tasarım metninde belirtilmişti; fakat kalıcı import_grant_scope satırı ile grant capability arasında bu ilişkiyi denetleyen bir DB kuralı yoktu ve v0.2.8 probe bu tabloyu sınamıyordu.

v0.2.9 adayında:
1. source_sync INSERT/UPDATE yalnız referans grant api_continuous ise kabul edilir.
2. Grant üzerinde api_continuous → başka capability düşürmesi, source_sync scope kaydı dururken reddedilir.
3. source_read gibi bağımsız haklar capability ile eş anlamlı sayılmaz.
4. MariaDB exact-engine probe; file_once reddi, api_continuous kabulü, downgrade reddi ve sonradan scope yükseltme reddini sınar.

Bu trigger'lar yalnız tasarım CI fixture'ıdır. Üretimde aynı kurallar güvenilir servis katmanında da uygulanmalı; actor/tenant/store/connection/capability/consent/expiry/revoke her işlemde güncel kaynaktan doğrulanmalıdır. Trigger testi tek başına gerçek Hub delegation veya üretim yetkilendirmesi değildir.

## 4. Diğer önemli açık semantik alanlar

- **İmzalı tarife ile DB posting bağı:** v0.2.8 probe imzalı quote alanlarını Python fixture'ında doğrular; ardından MariaDB prosedürüne distribution/schema/tariff/policy/request digest parametrelerini geçirip sabit fixture order/line/intent üzerinde transaction sınar. Bu, gerçek servis sözleşmesinin bütün signed claim alanlarını gerçek order/line/intent/currency/basis ile tek bir üretim doğrulayıcıda bağladığını kanıtlamaz.
- **Kaynak aktarımı:** Python contract ve ayrı MariaDB source-migration fixture'ı üç katılım yolunu, private import sınırını ve cutover fencing'i ayrı ayrı sınar. Ortak sürümlü gerçek wire format, C#/PHP cross-runtime imza, gerçek source reader, gerçek kaynak freeze/final delta ve işletme mutabakatı açık.
- **API:** Buyer support create route'u 116. candidate operation olarak eklendi; handler henüz yoktur. 10 K06-prefixed tasarım şeması da canlı route implementation değildir. Tam operation-by-operation semantic trace ve gerçek K12/K49–51 uygulaması teknik olarak sürer.
- **Mali cihaz:** Ekipman profili ve retry fixture'ı gerçek cihaz/firmware/driver, üretici izni, GİB/mali mevzuat veya gerçek sağlayıcı sonucunu doğrulamaz.
- **Offline close:** Disposable P-256 anahtar ve sentetik journal ile test; gerçek cihaz reboot/clock, üretim key lifecycle ve gerçek offline tahsis mutabakatı değildir.
- **Destek:** Loopback TLS/consent fixture'ı bağımsız destek kimliği, gerçek uzak destek altyapısı veya pentest değildir.
- **DR:** MariaDB PITR fixture'ı ve şifreli envelope testi bağımsız immutable off-site sağlayıcı, ayrı key custody, kayıp anahtar tatbikatı veya ölçülmüş üretim RPO/RTO değildir.
- **Tarife:** Gerçek Kuyumcu komisyon oranı onaylanmadı. Pazardayız için belirlenen tavan Kuyumcu'ya aktarılmaz. Gerçek sağlayıcı, vergi ve yuvarlama politikası ayrıca onaylanır.
- **A09 mimari kararı:** Kullanıcı incelemesi yalnızca bütün proje tamamlandığında yapılır; ara PR/modül/teknik aşamada kullanıcıdan inceleme veya onay beklenmez. K06 teknik kapıları tamamlanmadan K07 başlamaz.

## 5. Customer / seller / support ownership — v0.3.0

The earlier v0.2.9 classification is now resolved structurally in this candidate, without treating tenant_id as the owner of every object:

- cart is customer-owned globally. cart_line.customer_id is tied to its parent cart by composite FK; cart_line.tenant_id remains the seller tenant of the offer. A single cart can span sellers; duplicate offer lines in one cart are denied.
- price_alert is customer-owned and watches one seller tenant's offer. alert_delivery carries immutable customer+tenant scope and references the parent through a composite FK. Delivery workers still revalidate consent, parent state and destination on every retry.
- support_ticket allows customer-only, tenant-only or joint ownership; both NULL is rejected. Current OpenAPI has a staff/device support request but no buyer-facing support request route. Tenant/customer values must be server-derived.
- support_grant now has a composite FK to the exact (tenant_id,device_id) binding; cross-tenant device grants fail.

New disposable MariaDB regression file prototypes/session06/ownership_scope_probe.py covers positive multi-seller cart and all three support ownership shapes, plus wrong-cart-owner, duplicate-line, wrong alert customer/tenant and wrong support device tenant and wrong diagnostics device tenant negatives. The v0.3.1 model adds a composite FK for diagnostics_event(tenant_ref,device_ref) → device(tenant_id,id). The v0.3.2 model also binds tariff posting request_digest to the same order line's quote_digest evidence; MariaDB negatives reject missing evidence and digest mismatch. v0.3.3 adds snapshot-bound commission accrual and irreversible support-message redaction constraints. These are design-fixture proofs, not production auth/service or migration.

Current candidate counts: **177 tables / 1,222 columns / 377 FK / 112 unique / 69 CHECK / 462 indexes**. OpenAPI has **116 operations / 113 paths / 125 schemas**. The buyer support route handler, actual AEAD/KMS/retention implementation and production quote-to-ledger service remain open. K06 remains open pending complete domain-semantic and technical evidence; user review is reserved for whole-project completion, not an intermediate architecture gate.

## 6. K06 acceptance gate

İkinci semantik taramada 121 tabloda tenant_id bulundu. Tenant içeren hedef ve kaynak tablolar arasındaki bütün 372 FK içinde aynı tenant kolonunun taşınmadığı bir FK bulunmadı. Ancak tenant_id taşıyan üç tablonun PK'si yalnız global id: cart_line, support_ticket ve price_alert. Bunların otomatik olarak tenant-owned kabul edilmesi doğru olmayabilir; müşteri sahipli global nesneler olabilirler. Fakat bu ayrım açıkça sözleşmeye bağlanmalıdır:

- cart_line: customer-owned cart içinde farklı seller tenant offer'ları bulunabilir. Cart/customer sahipliği, line tenant_id ve offer tenant eşleşmesi aynı transaction'da doğrulanmalı; tenant_id'nin sadece seller scope mu yoksa sahip tenant mı olduğu netleştirilmeli.
- price_alert / alert_delivery: alert customer-owned global ID ile tenant offer'ına bağlanıyor; delivery queue tenant_id taşımıyor ve yalnız alert_id ile bağlanıyor. Worker her retry'da alert'ten tenant/customer/offer scope'unu yeniden türetmeli. Eğer alert tenant-owned ise composite tenant FK ve tenant-scoped delivery key gerekir.
- support_ticket: tenant_id ve customer_id nullable. Global customer support, tenant support ve anonymous ticket senaryolarının izin verilen kombinasyonları; erişim ve retention kuralları açık olmalı.

Bu üçü yapısal FK hatası olarak raporlanmadı; K06 semantik sahiplik kararı olarak açık bırakıldı. [06-ARCHITECTURE.md](06-ARCHITECTURE.md) içindeki tenant-owned PK kuralıyla çelişki olup olmadığı kullanıcı kabulinden önce kapatılmalı.

## 7. Önceki v0.2.9 exact-head CI kanıtı (tarihsel)

PR #17 head: 53cfb327fdac3844649649c3c6330492549bd98c. Push ve PR olaylarındaki sekiz işin tamamı başarılı; her ham günlükte checkout SHA bu head ile eşleşti. Toplam 2.164 PASS satırı (benzersiz test sayısı değildir); fatal PHP, uncaught exception, assertion veya non-zero exit işareti yok.

| Olay | Workflow / job | Run | Job ID | PASS satırı |
|---|---|---:|---:|---:|
| Push | Specification | 52796033238 | 163421260312 | 98 |
| Push | Hub contract | 52796033243 | 163421260715 | 29 |
| Push | Migration | 52796033243 | 163421261138 | 488 |
| Push | MariaDB / v0.2.9 source-scope | 52796033187 | 163421260902 | 463 |
| Push | Windows | 52796033187 | 163421261218 | 471 |
| PR | Specification | 52796042829 | 163421286597 | 98 |
| PR | Hub contract | 52796042887 | 163421287388 | 29 |
| PR | Migration | 52796042887 | 163421286736 | 488 |

MariaDB ham logu source-scope ve ownership/redaction fixture kontrollerini doğrular. Windows probe 471 PASS satırıyla başarılıdır. PR #17 merged; merge commit `3757888a456b4c27145300a6bc0ea23fc229444b` Main CI 5/5 başarılıdır ve beş ham log exact checkout SHA eşleşmesini doğrular. CI başarısı K06 mimari kabulü veya üretim hazır oluşu değildir.

## 8. K06 kabul kapısı


K06'nın kapanması için birlikte gerekli olanlar:
1. 177 fiziksel tablonun ve 116 API operation'ın alan/owner/tenant/transaction/retention semantik incelemesi; I02 tablo/route yapısal izleri tamdır, iş kuralı semantiği ayrıca tamamlanmalıdır.
2. ERD, OpenAPI, DDL ve fixture arasındaki sürüm/sayı/alan eşitliği.
3. A01–A13, kaynak geçişi, tarife/ledger, offline/device/fiscal, destek, güvenlik ve kurtarma invariants için açık sahip ve sonraki gerçek kanıt oturumu.
4. v0.3.3 exact-head Push+PR 8/8 ve Main 5/5 CI ham logları ile checkout SHA doğrulaması tamamlandı; sonraki her kaynak değişikliği kendi exact-head CI kanıtını gerektirir.
5. Teknik kanıt kapıları tamamlanır; kullanıcı incelemesi yalnızca bütün proje tamamlandığında yapılır, ara teknik aşamada onay kapısı oluşturulmaz.

K07–K60'ın gerçek üretim/pilot kanıtları kendi numaralı oturumlarında kalır. Bu tasarım PR'ı onları tamamlandı saymaz. Main merge, deploy, canlı provider/cihaz/katalog aktivasyonu veya production DB değişikliği bu PR'ın yetkisi değildir.


## 5. v0.3.3 — legacy commission source closed

The previous `commission_rule` table was globally scoped and had no binding to target/category tariff snapshots. It is now historical/read-only for new accrual purposes. The `commission` row can be created only with a composite reference to the exact immutable `order_line_tariff_snapshot`, binding tenant/order/line/target/source category/version/currency. A MariaDB trigger rejects new legacy-rule accruals; another prevents mutation of financial provenance and amounts while allowing lifecycle-state changes. The probe includes valid binding, wrong-category and wrong-currency denial, legacy-rule denial, immutable amount denial and permitted state progression. No commission rate is approved. This closes the schema-level design ambiguity, not the production ledger service.
