# 06/60 — teknik mimari sözleşmesi v0.1 (inceleme adayı)
Durum: tasarım, üretim değil. 05 kullanıcı görsel onayı alındı. 06 gerçek prototip ve teknik kabul açık. 07 öncesi üretim kodu/migrasyon yok.
## Sorumluluk
- Aynı MariaDB 10.11.19 InnoDB instance içinde ayrı şema ve DB hesabı: identity, catalog, erp, commerce, ops. Inventory Authority, erp içindeki fiziksel kayıt ve tahsislerin tek yazarı; commerce/POS/Hub istekleri dar yetkili domain port üzerinden. Kendi pazaryeri direkt. ERP hizmeti ayrı private role; platform admin/commerce hesabında ERP tablolarına SELECT/WRITE/backup erişimi yok. Merkezi stok hareketi ve outbox aynı InnoDB transaction; commerce availability türevdir. Schema ayrılığı tek başına güvenlik değildir: yetki, servis/işlem bağlamı ve negatif test zorunlu.
- PHP 8.5 domain/application/infrastructure modülleri; marketplace/customer web ve platform admin ayrı giriş/session/audience. WPF .NET10 MVVM, SQLite şifreli yerel event journal + snapshot + ayrık lease; Windows internetle ilk cihaz kaydı, bundan sonra yalnız geçerli tahsisli yayınlı satış offline. EXE/MSI kendinden yeterli x64, native WPF, webview yok; ayrı runtime/DB/manuel API key yok.
- Ortak katalog merkezi ve sürümlü. Mülkiyet, ayar/metal/taş ve satışa uygunluk ERP otoritesi; platforma yalnız gerekli yayın projeksiyonu. Zorunlu yayın hukuki kabul öncesi canlıya alınmaz. Aynı fiziksel seri için bağımsız kanal stok yazarı yok.
- Kendi platform online order/payment/commission/settlement ledger commerce; fiziksel/harici ledger ERP ve platform komisyonu 0. Platform cüzdanı, kendi altını veya tüketiciden maden alımı yok. Satıcı web/mobil ERP yok. KodPazar yalnız harici sağlayıcı vekili ve vault; mevcut KI/UH/UX sözleşmesi korunur, yeni Hub/adapter yok.
## Veri akışı
```mermaid
flowchart LR
  W[Windows ERP/POS + encrypted SQLite] --> A[ERP API / identity]
  C[Müşteri web ve mobil] --> M[Commerce API]
  S[Platform admin] --> M
  A --> I[Inventory Authority]
  M --> I
  I --> E[(ERP + inventory + outbox)]
  I --> P[Public offer/stock projection]
  P --> M
  M --> O[(Commerce orders and ledger)]
  M --> Pay[Yetkili ödeme/kargo]
  A --> H[Kuyumcu service gateway]
  H --> K[KodPazar Hub]
  K --> X[Harici provider]
  K --> H
  H --> I
  W -. yerel onay .-> R[Bağımsız destek]
  E -. ayrı yedek .-> B[Immutable offsite backup]
  O -. ayrı yedek .-> B
```
Sınırlar: API user/device/tenant context server-derived; external event doğrulanmış binding + allocation; no direct SQL across projects; ayrı destek/update/recovery trust roots. Queue DB outbox + SKIP LOCKED (engine smoke gerekli), claim lease + fenced token, durable inbox; Redis opsiyonel. Worker crash retry, idempotency + dedup; UI event yalnız commit sonrası, SSE read-only projection, polling fallback. Search/index/media derived, tenant export scoped. S3-compatible depolama ve arama seçimi henüz kesin değil; kullanıcı sunucu kapasitesi ve yük ölçümü. 
## İşlem sınırları
T1: authority row lock -> validate eligibility/tenant/branch -> reserve/consume -> append movement/version/outbox -> commit.
T2: commerce checkout durable pending -> authority reservation -> provider payment intent (transaction dışı) -> verified payment webhook -> finalize reservation -> order/ledger; distributed saga, never hold DB lock while networking. Payment uncertain => reservation quarantined; reconciliation; release only authoritative no-capture/cancel outcome. Compensation refund or stock reversal with audit, no silent delete.
T3: external allocation -> publish quantity <= grant -> provider event -> verified inbox -> authority consumes allocation once -> ERP transaction -> ack; uncertain remote close retains grant.
T4: offline journal+stock token local atomic commit -> sync -> server dedup + validate lease/version/seq/amount -> apply or quarantine -> signed/authorized ack -> local checkpoint, no destructive overwrite.
## Kabul
Aday sözleşmeler: 06-ERD.md, 06-FINANCE.md, 06-STOCK.md, 06-SECURITY-DR.md, 06-API.md, openapi-v1.json. K01–K14, F01–F27 ve 95 gereksinim kaynak belgeleri bağlayıcıdır; bu detaylar kapsamı daraltmaz. 50k işletme/1m müşteri/5m ürün/25k ziyaretçi/500 ödeme/1m fiyat güncellemesi hedef, ölçülmedi. 06 prototip ayrıdır; gerçek Windows/kurulum ve gerçek MariaDB yarış kanıtı, teknik kabul ve kullanıcı değerlendirmesi olmadan 07 yok. Üretim migrasyonları 07, auth 08–10, API 12, stok 21–22, Windows 27–38, Hub gerçek bağlantı 51.
