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
