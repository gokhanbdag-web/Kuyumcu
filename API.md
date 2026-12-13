# API sözleşme taslağı
Sürümlü /api/v1; HTTPS, cihaz/user scoped kısa access token ve güvenli refresh rotation, MFA/role/tenant/branch authorization, request id, idempotency key, rate limit, schema validation, error contract, optimistic version. Hiçbir DB sırrı istemcide yok.
Alanlar: auth/device, catalog/media, private ERP inventory/physical-sale/ledger/workshop, marketplace offers/publication/reservation/orders/payments/settlements/messages/returns, sync batch/cursor/ack, update manifest, diagnostics. Admin private ERP endpoint'ine erişemez. Webhook signature, replay window, unique provider event, transactional outbox. İşlem ve fiyat kuralları versiyonlanır; ortak PHP/C# golden vectors.
Makine okunur OpenAPI, endpoint field schemas, permission matrix, error codes ve contract tests 06/12'de tamamlanır. Uzak destek genel komut endpoint'i değildir; ayrı güven alanı. Sözleşme uyumsuzluğu ve eski istemci fail-safe.

## KodPazar servis sınırı
KODPAZAR-INTEGRATION.md: ayrı app+tenant+connection binding, capability metadata, yetkili bağlantı ve credential write-only aktarımı, kısa ömürlü issuer/audience/scope, imzalı olay ve cursor/retry, kaynak ownership/version, idempotency ve callback. Mevcut KodPazar API'sinde bu genişletmeler doğrulanmadı; endpoint ve makine sözleşmesi 06/12'de tasarlanacak. Sağlayıcı sırrı Kuyumcu'da kalıcı olmaz.

UX01–UX08: server-to-server application registration, idempotent business binding, delegated user scope. Effective capabilities app/sector/tenant/user/module/connection/provider/mode kesişimi; API ve worker aynı policy. Versioned declarative metadata and client compatibility; revoke and cache invalidation; first-party marketplace integration route KodPazar üzerinden zorunlu. Endpoint henüz geliştirilmedi.

## 06/60 teknik sözleşme adayı
contracts/06-API.md ve contracts/openapi-v1.json. Önceki gereksinimler aynen yürürlükte. 06 aday tasarım ve izole prototip kanıtı; gerçek Windows çalıştırma/kurulum, MariaDB yarış, mimari inceleme ve kullanıcı kabulü açık. Üretim 07 öncesi yok; gerçek sağlayıcı, pilot, pentest ve nihai test şartları korunur.

## EKOSİSTEM-01 — güncel rota
[Bağlayıcı ortak karar](ECOSYSTEM-DECISION.md) tüm çelişkili eski yönlendirme hükümlerinden üstündür. Kendi ve harici pazaryeri ERP senkronizasyonu yalnız KodPazar üzerinden; bağımsız ERP iş hizmetleri ve web pazaryeri korunur. Gerçek yeni rota henüz doğrulanmadı.

G01–G12 aday model ve API ekleri SEO-GROWTH-SPECIFICATION.md 06 briefinde. 06 fiziksel ERD ve makine sözleşmesine işlenecek; mevcut model silinmez. Gerçek Google erişimi doğrulanmadı.

## 13 Aralık 2026 — G01–G12 organik büyüme kapsamı
[SEO, Merchant Center ve organik büyüme şartnamesi](SEO-GROWTH-SPECIFICATION.md) bağlayıcı F12/F16/F17/F27 alt kapsamdır. Google Merchant API, teknik SEO, otomatik sitemap, yapılandırılmış veri, gerçek fiyat geçmişi, fiyat/stok alarmı, paylaşılabilir fırsat kartları, organik trafik ve SEO sağlık paneli, içerik/GEO. EKOSİSTEM-01: Google sağlayıcı API adaptörleri yalnız KodPazar; web SEO ve kamuya açık ticaret verisi Kuyumcu. 95 rekabetçi madde, F01–F27, K01–K14, KI/UH/UX, 60 oturum ve onaylı Zümrüt korunur. G01–G12 PLANLANDI; 06 teknik tasarım uyarlaması açık. Üretim, main merge, dağıtım ve diğer repo değişikliği yok.

## 13 Aralık 2026 — 06 fiziksel model / API v0.2
Önceki head 229188b61cfd7f084166544455b5131bfaffd5a8 gerçek Push 49031489476, PR 49031494063, Windows ve MariaDB 49031489551 4/4 job success. EKOSİSTEM-01 ve G01–G12 korunur. contracts/physical-model-v0.2.json: 160 tablo (önceki 143 + 17), 1035 kolon, 312 FK, 56 explicit unique, 17 explicit check, 399 explicit secondary index; prototypes/session06/physical-schema.sql yalnız geçici CI fixture, üretim migrasyonu değil. OpenAPI v0.2: 113 operation (önceki 93 dahil, iki eski rota deprecated), 110 path, 111 schema; own/external channel route, reservation, history/alert/share, SEO/sitemap/Merchant/organic/consent. Yeni gerçek schema/negative/restore ve Windows imzalı lease/tamper/şifreli backup testleri Actions'da bu head üzerinden doğrulanacak. Bunlar sentetik izole teknik prototip; actual Hub/Google/production provider, signed EXE/MSI installer, full offline clock/revoke, full domain state/ledger, independent remote support, distributed recovery and timed RPO/RTO, exact legal/retention/accessibility/scale proof açık. 06 kapanmaz, 07 başlamaz. K01–K14/F01–F27/95/KI01–KI10/UH01–UH16/UX01–UX08/G01–G12, 60 plan ve Zümrüt kimliği korunur. Yalnız Kuyumcu; KodPazar/Pazardayız yazma, main merge/dağıtım yok.

## 13.12.2026 — Master v1.6 kaynak ve migration sınırı

[06 kaynak, veri geçişi ve yerel donanım sözleşmesi](contracts/06-SOURCE-MIGRATION-HARDWARE.md) bağlayıcı 06 aday sözleşmesidir. Kendi ERP, yetkili harici ERP veya KodPazar web kaynağı aynı tenant/stok kapsamına iki bağımsız yazar oluşturamaz; marketplace commerce order/ledger otoritesi ve özel ERP izolasyonu ayrı kalır. Dört kaynak capability bağımsız test edilir; imzalı önizleme aynı bağlam, kaynak sürümü, mapping revision ve digest ile onaylanır. Checkpoint/replay/karantina, exact birim mutabakatı, kaynak freeze/delta/cutover ve yerel mali unknown-query-retry durumu ayrı kabul ister.

Mevcut fiziksel aday **163/1081/338/80/426/43** (tablo/kolon/FK/unique/index/check) ve OpenAPI **115 operation/114 schema** korunur. `contracts/06-source-migration.schema.json` ayrı izole prototip sözleşmesidir; yeni production endpoint veya ana model migrasyonu değildir. Mevcut `import_batch/import_row/equipment/fiscal_document` tam migration ve cihaz kanıtını karşılamaz; eksik alanlar aday sözleşmedeki izlenebilirlik tablosunda açık tutulur. 06 açık, 07 yok; Core 15 nihai kabulü öncesi Hub uygulaması yok.
