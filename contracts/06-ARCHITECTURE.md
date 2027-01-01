> **01.01.2027 current K06 candidate v0.3.7:** 179 tables / 1,238 columns / 386 FK / 115 unique / 71 CHECK / 468 indexes; OpenAPI 118 operations / 115 paths / 130 schemas. PR #19 includes buyer support creation, KMS envelope keys, legal-hold lifecycle, bounded retention redaction and a new admin-entitled support transcript reader. The reader locks ticket/message rows against retention, writes one audit event per message before decrypting/returning plaintext, uses the message-bound KMS EncryptionContext and exposes redacted markers only. It is read-only; export is not implemented. Implementation SHA `df0f16e996799767580f3fe8d09fba1bd420aaa7` passed exact-head Push and PR CI: PHP/MariaDB 523 PASS, Hub-contract 29 PASS and Specification 101 PASS per event. All expected and actual checkout SHAs matched. This documentation-only follow-up is subject to its own exact-head checks; no source code changed after the passing implementation run. Real AWS/IAM/key lifecycle, legal approval, A09, full runtime authorization, production ledger, real provider/device, independent security and measured DR remain open. K06 remains OPEN; K07 has not started. Historical notes below are dated context.

---
> **01.01.2027 current design candidate:** v0.3.6 is 179 tables / 1,238 columns / 386 FK / 115 unique / 71 CHECK / 468 indexes and 117 OpenAPI operations / 114 paths / 127 schemas. PR #19 contains a 29-profile semantic ownership matrix, buyer support creation + bounded retention redaction, and an admin-entitled support legal-hold lifecycle. The legal-hold endpoint stores only reason digests, records placed/released events, enforces action-specific admin permissions and serializes retention against hold state. Current v0.3.6 source HEAD `51c843cb802eb1d0df8ebdf3b1bcd7a2f3cfada0` Push 3/3 + PR 3/3 passed. Six raw logs checked out the exact SHA; expected/actual matched. KMS SigV4/envelope tests passed; no fatal/uncaught/assertion/Actions errors. AWS KMS SigV4 envelope data-key support is implemented; local-test remains CI-only. Live AWS account/IAM role/key policy, rotation/deletion/CloudTrail/backup purge, transcript read/export/access audit, complete runtime state-transition review, production financial posting and A09 remain open; this is not final architecture acceptance. Historical notes below are retained as dated context.

# 06/60 — teknik mimari sözleşmesi v0.1 (inceleme adayı)
> 30.12.2026: Bu v0.1 belge mantıksal mimari temelidir; güncel fiziksel model/OpenAPI aday sürümü v0.3.6'tir (179 tablo, 1.238 kolon, 386 FK, 115 unique, 71 CHECK, 468 index; 117 operation/114 path/127 schema). Üretim kodu veya K06 nihai kabulü değildir. Güncel semantik uzlaştırma ve açık kapılar: [06-V028-RECONCILIATION.md](06-V028-RECONCILIATION.md); müşteri/satıcı/destek sahipliği: [06-OWNERSHIP-SEMANTICS.md](06-OWNERSHIP-SEMANTICS.md). K06 açık, K07 başlamadı.

Durum: tasarım, üretim değil. 05 kullanıcı görsel onayı alındı. 06 gerçek prototip ve teknik kabul açık. 07 öncesi üretim kodu/migrasyon yok.
## Sorumluluk
- Aynı MariaDB 10.11.19 InnoDB instance içinde ayrı şema ve DB hesabı: identity, catalog, erp, commerce, ops. Inventory Authority, erp içindeki fiziksel kayıt ve tahsislerin tek yazarı; commerce/POS/Hub istekleri dar yetkili domain port üzerinden. Kendi pazaryeri de KodPazar aracılığıyla senkronize edilir. ERP hizmeti ayrı private role; platform admin/commerce hesabında ERP tablolarına SELECT/WRITE/backup erişimi yok. Merkezi stok hareketi ve outbox aynı InnoDB transaction; commerce availability türevdir. Schema ayrılığı tek başına güvenlik değildir: yetki, servis/işlem bağlamı ve negatif test zorunlu.
- PHP 8.5 domain/application/infrastructure modülleri; marketplace/customer web ve platform admin ayrı giriş/session/audience. WPF .NET10 MVVM, SQLite şifreli yerel event journal + snapshot + ayrık lease; Windows internetle ilk cihaz kaydı, bundan sonra yalnız geçerli tahsisli yayınlı satış offline. EXE/MSI kendinden yeterli x64, native WPF, webview yok; ayrı runtime/DB/manuel API key yok.
- Ortak katalog merkezi ve sürümlü. Mülkiyet, ayar/metal/taş ve satışa uygunluk ERP otoritesi; platforma yalnız gerekli yayın projeksiyonu. Zorunlu yayın hukuki kabul öncesi canlıya alınmaz. Aynı fiziksel seri için bağımsız kanal stok yazarı yok.
- Kendi platform online order/payment/commission/settlement ledger commerce; fiziksel/harici ledger ERP ve platform komisyonu 0. Platform cüzdanı, kendi altını veya tüketiciden maden alımı yok. Satıcı web/mobil ERP yok. KodPazar kendi ve harici pazaryerleri için tek entegrasyon vekili ve vault; mevcut KI/UH/UX sözleşmesi korunur, yeni Hub/adapter yok.
## Veri akışı
 ```mermaid
flowchart LR
 W[Windows ERP/POS + encrypted SQLite] <--> A[ERP API / Inventory Authority]
 A --> E[(ERP private DB + outbox)]
 A <--> H[KodPazar Core / Universal Hub]
 H <--> M[Kuyumcular Çarşısı web API]
 H <--> P[Pazardayız web API - only authorized app]
 H <--> X[External marketplaces]
 C[Customer web/mobile] --> M
 S[Marketplace admin] --> M
 M --> O[(Commerce orders and ledger)]
 M --> Pay[Authorized payment/shipping]
 W -. consent .-> R[Independent support]
 E -. backup .-> B[Independent immutable backup]
 O -. backup .-> B
```
Sınırlar: API user/device/tenant context server-derived; external event doğrulanmış binding + allocation; no direct SQL across projects; ayrı destek/update/recovery trust roots. Queue DB outbox + SKIP LOCKED (engine smoke gerekli), claim lease + fenced token, durable inbox; Redis opsiyonel. Worker crash retry, idempotency + dedup; UI event yalnız commit sonrası, SSE read-only projection, polling fallback. Search/index/media derived, tenant export scoped. S3-compatible depolama ve arama seçimi henüz kesin değil; kullanıcı sunucu kapasitesi ve yük ölçümü. 
## İşlem sınırları
T1: authority row lock -> validate eligibility/tenant/branch -> reserve/consume -> append movement/version/outbox -> commit.
T2: commerce checkout durable pending -> KodPazar scoped reservation request -> ERP authority reservation -> provider payment intent (transaction dışı) -> verified payment webhook -> finalize reservation -> order/ledger; distributed saga, never hold DB lock while networking. Payment uncertain => reservation quarantined; reconciliation; release only authoritative no-capture/cancel outcome. Compensation refund or stock reversal with audit, no silent delete.
T3: channel allocation (first-party or external) -> publish quantity <= grant -> channel event via KodPazar -> verified inbox -> authority consumes allocation once -> ERP transaction -> ack; uncertain remote close retains grant.
T4: offline journal+stock token local atomic commit -> sync -> server dedup + validate lease/version/seq/amount -> apply or quarantine -> signed/authorized ack -> local checkpoint, no destructive overwrite.
## Kabul
Aday sözleşmeler: 06-ERD.md, 06-FINANCE.md, 06-STOCK.md, 06-SECURITY-DR.md, 06-API.md, openapi-v1.json. K01–K14, F01–F27 ve 95 gereksinim kaynak belgeleri bağlayıcıdır; bu detaylar kapsamı daraltmaz. 50k işletme/1m müşteri/5m ürün/25k ziyaretçi/500 ödeme/1m fiyat güncellemesi hedef, ölçülmedi. 06 prototip ayrıdır; gerçek Windows/kurulum ve gerçek MariaDB yarış kanıtı, teknik kabul ve kullanıcı değerlendirmesi olmadan 07 yok. Üretim migrasyonları 07, auth 08–10, API 12, stok 21–22, Windows 27–38, Hub gerçek bağlantı 51.

## EKOSİSTEM-01 — güncel rota
[Bağlayıcı ortak karar](../ECOSYSTEM-DECISION.md) tüm çelişkili eski yönlendirme hükümlerinden üstündür. Kendi ve harici pazaryeri ERP senkronizasyonu yalnız KodPazar üzerinden; bağımsız ERP iş hizmetleri ve web pazaryeri korunur. Gerçek yeni rota henüz doğrulanmadı.


## EKOSİSTEM-02 — 06/60 v0.2.4 candidate / 13.12.2026
Central taxonomy distribution/tariff snapshots via sole Hub; independent local catalog projection in Kuyumcu, same-target parent and immutable order-line snapshot in commerce. No second admin mapping or tariff source, no shared DB. Own target withdrawal and stock authority independent; other channels never affected automatically. Ortak master v1.2 §12 blob f8c96db97489ddc4803a58886624aa5b8fe52715 bağlayıcı. KodPazar merkezi taxonomy ve target+category tarife yönetim otoritesi; Kuyumcu kendi canonical ürün/varyant ve own-order komisyon/hakediş ledger otoritesi. Kategori seçimi many-to-many, satıcı satış yetkisi değil. Harici mapping korunur. Pazardayız %8 tavanı Kuyumcu'ya uygulanmaz, gerçek oran onaylanmadı. 60/95, Zümrüt, EKOSİSTEM-01, K/F/KI/UH/UX/G korunur. Core bitmeden Hub geliştirmesi yok; yalnız tasarım ve izole fixture.

## 13.12.2026 — Master v1.6 kaynak/migration/donanım uyarlaması

Üç kaynak yolu için tek stok yazarı ve özel ERP alanı ayrıdır: kendi ERP'ye tam geçişte Kuyumcu, harici ERP ile devamda kaynak ERP, web entegrasyonunda yetkili KodPazar stok yönetimi. Yukarıdaki Windows/ERP okları kendi ERP yolunun teknik örneğidir; diğer yolları yasaklamaz. Marketplace kendi online commerce ledger otoritesini korur; tek Hub/binding ve ayrı veritabanı sınırları aynen. Private staging, imzalı preview, checkpoint ve cutover izole 06 adayıdır; gerçek Hub veya ortak migration engine uygulaması değildir.

Ayrıntı ve izlenebilirlik: [06 kaynak, veri geçişi ve donanım adayı](06-SOURCE-MIGRATION-HARDWARE.md).
