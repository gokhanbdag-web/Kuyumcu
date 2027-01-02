# Kalıcı belge indeksi

## Güncel K06/60 kabul kayıtları · 02.01.2027
- [K06 final architecture acceptance](contracts/06-FINAL-ARCHITECTURE-ACCEPTANCE.md) — A01–A13 disposition, 179-table/118-operation semantic mapping, Push/PR exact-head CI.
- [K06 final design review](contracts/06-DESIGN-FINAL.md) — v0.3.7 finite architecture decision.
- [K06 open-gap matrix](contracts/06-ACCEPTANCE-GAPS.md) — K06 scope closure vs later implementation/security/DR owners.
- [I02 semantic trace](contracts/06-I02-SEMANTIC-TRACE.md) — table-by-table and operation-by-operation trace.
- [Project status](PROJECT-STATUS.md) and [session handoff](SESSION-HANDOFF.md) — current candidate and repository integration gate.

Earlier dated entries below are historical snapshots; use the current acceptance document for the latest disposition.


## 13.12.2026 — K06/60 devam, Master v1.8 / v0.2.7 remote-based proof
Yetkili PR1 preparation/master-specification, başlangıç 28ed973a499f45577e4fc3b8038b1194d896108c; main 8ef00fdd47d46a920fb432485ee8370636359144 sabit. Üç ortak docs head af69cc34/7499c19a/bc2e0019, eşit Master 5e64c6f47b4c22ee9421e1a937b37620a8221287 ve plan a006f53dd510c330bc1173154c3f90a0e9b6cf5e. Önceki dört ham log exact-source 4/4: Push spec49158314503/151220983379, PR spec49158318355/151220996201 (event SHA 2d4747fa… actual 28ed973), teknik Push49158314489/151220983405 MariaDB389 ve /151220983724 Windows405 çıktı/143 farklı; 532 farklı, 794 teknik çıktı, iki spec98 tekrar. Önceki 01–05 kabul korunur.
A01–A13 [finite review v0.2.7](https://github.com/gokhanbdag-web/Kuyumcu/blob/preparation/master-specification/contracts/06-FINITE-DESIGN-REVIEW-V027.md), [I02 current inventory](https://github.com/gokhanbdag-web/Kuyumcu/blob/preparation/master-specification/contracts/06-I02-current-inventory.json). 86 kaynak blob, 174 tablo/1184 kolon/362 FK/96 unique/447 indeks/60 CHECK, 115 API/114 schema aynen. Fiziksel import_source_identity PK mağaza kapsamı eksik; import_row CHECK quarantine ile target ve belirsiz result vocabulary'yi tam engellemiyor; tam model/API uzlaştırması açık. Yeni 10 MariaDB fixture assertion, aynı source version upgrade/approval/stale grant, replay, checkpoint, quarantine fault-injection apply/reconcile/cutover ve etkisizlik. Önceki testler korunur, test-only stage param default 0; model/DDL/OpenAPI/workflow değişmez. Cutover negatifinde freeze henüz yok, quarantine tek engel kanıtı değil. Actual new CI pending, no local execution claimed. Tariff current-policy/quote/immutable snapshot, signed close and latest fiscal proof consumption by operation/attempt, typed API and full model/native reconciliation remain open; I02 full semantic audit separate. No K07, no production/provider/device/legal/pilot acceptance. 36-file old tree 6fc98a56… 404, scratch unavailable, search found memory notes only; no fabricated/recovered bytes or merge. Retain old manifest SHA256 d2cf08a15bfada89a732c7213e1bcd98f599527333f90351abbdf1bd64f973f2.
Core PR8 15e248b5da0f86579faf9fea6392888fa0676f64 12/36 (Push6/18 PR6/18 metadata; 24 fail). B01 test fixture omitted required description SQLSTATE1364 job151225004398; repair only authorized next Core turn, C15-A accepted at 285e3b0 remains. Hub PR9 19d61eb3 0/8; Pazardayız d58eccf5f75dbdfe7fe0b39ad4465a13f169ec02 4/4 exact logs verified, both spec jobs 10+11+10 P07 tests and AC06 regressions, AC07 still open. 25 historical +1/852 new =26/877, 851 new remaining; 867 historical, common plan unchanged. No changes to 60/95, K/F/KI/UH/UX/G/HD, free policy, Zümrüt, or legal gates.
Next ONLY KodPazar C15-B: verify live Master v1.8, exact-head, repair B01 required description using schema-aware fixture, preserve all six new checks and old tests, then B01–08 finite scope and own 36/36 logs; no C15-C acceptance before B gates, no Hub writes/implementation. Then Pazardayız P07 open and then K06 open. Only respective authorized branch, no main merge/deploy/force/other repo write. New own head and CI status in PR1, no previous success inherited.

> Earlier records below are historical; current PR1 exact-source evidence controls.
İlk okuma: AGENTS, PROJECT-CONSTITUTION, DECISIONS, PROJECT-STATUS, SESSION-HANDOFF, DEVELOPMENT-PLAN. İlerleme için gerçek Git/CI üstün; belge tarihsel kanıtı açıkça işaretler.

- [ACCEPTANCE-CRITERIA.md](ACCEPTANCE-CRITERIA.md)
- [AGENTS.md](AGENTS.md)
- [ANTI-BYPASS.md](ANTI-BYPASS.md)
- [API.md](API.md)
- [ARCHITECTURE.md](ARCHITECTURE.md)
- [BUSINESS-MODEL.md](BUSINESS-MODEL.md)
- [CHANGELOG.md](CHANGELOG.md)
- [COMPETITOR-ANALYSIS.md](COMPETITOR-ANALYSIS.md)
- [DATA-ISOLATION.md](DATA-ISOLATION.md)
- [DATABASE.md](DATABASE.md)
- [DECISIONS.md](DECISIONS.md)
- [DESIGN-SYSTEM.md](DESIGN-SYSTEM.md)
- [DESKTOP-SPECIFICATION.md](DESKTOP-SPECIFICATION.md)
- [DEVELOPMENT-PLAN.md](DEVELOPMENT-PLAN.md)
- [DISASTER-RECOVERY.md](DISASTER-RECOVERY.md)
- [DOCUMENT-INDEX.md](DOCUMENT-INDEX.md)
- [ERP-SPECIFICATION.md](ERP-SPECIFICATION.md)
- [FEATURES.md](FEATURES.md)
- [FINANCIAL-RULES.md](FINANCIAL-RULES.md)
- [JEWELRY-WORKFLOWS.md](JEWELRY-WORKFLOWS.md)
- [MARKETPLACE-SPECIFICATION.md](MARKETPLACE-SPECIFICATION.md)
- [PERFORMANCE.md](PERFORMANCE.md)
- [PRICING-ENGINE.md](PRICING-ENGINE.md)
- [PROJECT-CONSTITUTION.md](PROJECT-CONSTITUTION.md)
- [PROJECT-STATUS.md](PROJECT-STATUS.md)
- [README.md](README.md)
- [RELEASE-CHECKLIST.md](RELEASE-CHECKLIST.md)
- [REMOTE-SUPPORT.md](REMOTE-SUPPORT.md)
- [SCREEN-INVENTORY.md](SCREEN-INVENTORY.md)
- [SECTOR-VALIDATION.md](SECTOR-VALIDATION.md)
- [SECURITY.md](SECURITY.md)
- [SESSION-HANDOFF.md](SESSION-HANDOFF.md)
- [SPECIFICATION-AUDIT.md](SPECIFICATION-AUDIT.md)
- [SYNC-PROTOCOL.md](SYNC-PROTOCOL.md)
- [TECHNOLOGY-STACK.md](TECHNOLOGY-STACK.md)
- [TEST-PLAN.md](TEST-PLAN.md)
- [TEST-RESULTS.md](TEST-RESULTS.md)
- [THREAT-MODEL.md](THREAT-MODEL.md)

02 kaynak ve kabul zinciri: COMPETITOR-ANALYSIS → JEWELRY-WORKFLOWS → FEATURES / TEST-PLAN → SECTOR-VALIDATION. 01 denetim SPECIFICATION-AUDIT. 03–06 tasarım ve mimari onayları henüz yok.

- [COMPETITIVE-PARITY.md](COMPETITIVE-PARITY.md) — P01–P25 kaynak, C01–C30 gereksinim ve kabul, rekabetçi kapsam.

- [SECTOR-EVIDENCE.md](SECTOR-EVIDENCE.md) — ikinci tur kaynak, D01–D10 kabul.
- [SECTOR-REVIEW-FORM.md](SECTOR-REVIEW-FORM.md) — doldurulmamış gerçek sektör doğrulama tutanağı.

- [KODPAZAR-INTEGRATION.md](KODPAZAR-INTEGRATION.md) — ortak entegrasyon motoru, KI01–KI10, KodPazar UH01–UH16.

Güncel devir için MASTER-PROMPT.md ve SESSION-HANDOFF.md; 02 yeni kapsam kabulü ve CI, 03 görsel seçimi.

12 Aralık 2026 güncel karar: ilgili rakip beyanları bağlayıcı rekabetçi kapsam; 02 için rakip işlem/uzman kanıtı zorunlu değil. Kendi ürünümüzün gerçek testleri, pilot ve nihai kabul korunur. 95 madde ve 60 oturum sabit.

## Güncel 03 kabul ve 04 geçiş kararı
2026-12-12 — kullanıcı A/Zümrüt kimliğini nihai seçti ve sıradaki oturuma geçişe onay verdi. KÇ monogramı, çarşı kemeri, mat altın, Playfair Display başlık ve Inter arayüz/veri; ana #182823, vurgu #B49A64, zemin #F6F3EC, metin #2B2B2B, ikincil #6B4F3B, yumuşak yeşil #DDE7DF. Onaylı hero: solda kapalı çarşı, ortada marka, sağda yeşil kadife üzerinde yüzük/kolye; mevcut kırpım aynen referans, kullanıcı ek görsel istemedi. Marka panosu ve hero konsept referansı, gerçek web/ERP uygulaması değildir. Panodaki örnek mobil ERP veya fiziksel mağaza tabelası ticari/mimari kapsam onayı değildir; satıcı yönetimi yalnız Windows ve platform aracı. 03 görsel kabul tamam; resmi kapanış bu commit head Push/PR CI 2/2 ile; 04 müşteri web desktop/mobil görsel kabulü ayrı ve açık. 60 plan ve tüm kapsam/gerçek test/pilot koşulları korunur.


Kütüphane /Kuyumcu-04-Musteri-Ekranlari.pdf (26 sayfa; SHA-256 debb211f20e7d2a02458d919d534d2051a6642a51901174a4ea1214ab841c3dc), /Kuyumcu-04-Ekran-Durumlari.pdf (26 sayfa; SHA-256 e9d9059a0d717b590c9e7d91e0061258189d840f1a4621dadfda89af5038e462). PDF'ler GitHub binary olarak yüklenmedi. Durum panelleri normal ekranlara ait örnek tasarım bileşenleri; her işlem alt adımının çalışan prototipi veya gerçek test değildir.

## Güncel 04 görsel paket ve geçiş protokolü
04/60 — 26 müşteri ekran grubu WEB01–WEB26 için masaüstü 1180px ve mobil 390px görsel tasarım, ayrıca ekran başına yükleniyor/boş/hata/bağlantı yok/işlem kapalı ortak durum paneli; 104 ayrı yerel Chromium görüntüsü, 52 PDF sayfası. A/Zümrüt, orijinal hero bytes ve KÇ referansı korunur. Ürün/kur/satıcı/işlem örnekleri sentetiktir. HTML yalnız yerel görsel üretim, depoda veya canlıda üretim kodu yok. Playfair Display onaylı font şartı değişmez; yerel önizlemede font bulunmadığından Noto Serif fallback, Inter mevcut. Nihai font ve gerçek erişilebilirlik/runtime doğrulaması açık. Tarihsel durum: 04 görsel paketi ilk sunulduğunda onay açıktı; güncel 05 geçiş kararı aşağıdadır. 60 plan, 95 rekabetçi madde, K01–K14, F01–F27, KI01–KI10/UH01–UH16/UX01–UX08, tüm pilot/gerçek kabul koşulları korunur. Her oturum raporu sonunda güncel head, gerçek Push/PR 2/2 kontrolü, başarısızsa düzelt/yeniden doğrula, yalnız açık yetkili merge, kalıcı hafıza ve sıradaki tam promptu içeren geçiş butonu zorunlu. Main merge/dağıtım yok, KodPazar salt okunur.


Kütüphane /Kuyumcu-05-Windows-ERP-POS.pdf — 54 sayfa, SHA-256 4938d47899f8aaa7d1f7585a496e4d39742d3a38c1ee541ea445b38803b124e5; /Kuyumcu-05-Super-Yonetim.pdf — 14 sayfa, SHA-256 824dede738f905c4003c6bedd09b811258739be2492aa4aec8e55c60b245d987. PDF maketleri GitHub binary değil, kalıcı kütüphane referansı.

## Güncel 04 kabul / 05 tasarım ve devam kararı
2026-12-12 — 04/60 WEB01–WEB26 masaüstü/mobil görsel paketinin kullanıcı nihai onayı alındı; önceki kesin head ae36182d82ddbd2ef1c11b64ed4746eccf27a280 Push/PR CI 2/2 doğrulandı. 04 resmi kapanış kaydı bu değişiklikle işlenir. 05/60 Windows ve platform süper yönetimi tasarım incelemesi açık: WIN01–WIN53 ve ADM01–ADM13, 66 ayrı ekran grubu statik vektör PDF maketi, iki dizin sayfasıyla 68 sayfa. Tüm sayfalar yerel PDF renderer ile açıldı ve genel görsel dizilim incelendi. İşlem alt durumlarının tamamı, gerçek WPF/EXE/MSI, gerçek DPI/klavye/erişilebilirlik, sağlayıcı, güvenlik, finansal ve runtime kabulü henüz test edilmedi. Örnek değerler sentetiktir; gerçek işletme/sağlayıcı bağlantısı yok. A/Zümrüt onaylı renkleri ve orijinal KÇ referansı kullanıldı; orijinal hero değiştirilmedi (SHA-256 902a0d1d396d92bfe8579832e56aa988ec0015896302672847c8ff8f7a102bf6). PDF yerel Noto Sans/Serif geçici fontlarıdır; Playfair Display ve Inter nihai şartı değişmez. Satıcı yönetimi sadece gerçek Windows; platform admin yalnız online ve asgari teknik projeksiyon; fiziki özel veri yok. Hub yalnız KodPazar penceresinde geliştirilir; kendi pazar KodPazar üzerinden otomatik, sağlayıcı sırları vault, yetkisiz capability görünmez. Tarihsel 05 paket sunumunda nihai onay bekleniyordu; güncel 06 geçiş kararı aşağıdadır. 60 plan ve K01–K14/F01–F27/95 madde/KI01–KI10/UH01–UH16/UX01–UX08 ile bütün kendi ürün test/pilot koşulları korunur. Her oturum gerçek head Push/PR 2/2, kalıcı hafıza ve tam promptlu geçiş butonu; yalnız açık yetkili birleştirme; main merge/dağıtım yok, üretim 07 öncesi yok, KodPazar'a müdahale yok.


## 06 teknik sözleşme dizini
- [Mimari](contracts/06-ARCHITECTURE.md)
- [ERD ve veri sözlüğü](contracts/06-ERD.md)
- [Finans ve ledger](contracts/06-FINANCE.md)
- [Stok ve offline](contracts/06-STOCK.md)
- [Kimlik, tehdit, destek, DR](contracts/06-SECURITY-DR.md)
- [API tasarım açıklaması](contracts/06-API.md)
- [OpenAPI 3.1](contracts/openapi-v1.json)
- [İzole prototip ve kanıt kapsamı](prototypes/session06/README.md)

## Güncel 05 kabul / 06 teknik çalışma
2026-12-12 — 05/60 WIN01–WIN53 ve ADM01–ADM13 nihai görsel kullanıcı onayı alındı; önceki head 14df2191cd8e6cee07d277ac2f48e994b1e6370e Push/PR CI 2/2 gerçek job doğrulandı. 05 kapanışı bu commit ve güncel dokümantasyon CI ile kaydedilir. 06/60 açık: contracts/06-ARCHITECTURE.md, 06-ERD.md (143 mantıksal varlık), 06-FINANCE.md, 06-STOCK.md (ST01–ST12), 06-SECURITY-DR.md (T01–T15), 06-API.md, openapi-v1.json (93 operation, 91 path, 91 schema) inceleme adayı. Ayrı push-only izole Windows ve MariaDB prototip workflow hazırlanır; gerçek sonuçlar bu commit'in Actions job/step/log kanıtından okunur. Yerel ortam Linux, Windows çalıştırılmadı. Üretim kodu, gerçek EXE/MSI imzası veya kurulum, gerçek cihaz, provider, tüm ERD fiziki alan/FK doğrulaması, tam OpenAPI domain kontratları, güvenlik/DR gerçek kanıtı ve kullanıcı mimari kabulü henüz yok. Windows probe yalnız XAML render, self-contained .NET10, DPAPI ve SQLCipher/işlem aday testi; MariaDB probe izole yarış ve kısıt testi. Başarılı CI tek başına 06 kapatmaz. Ana teknoloji, 60 oturum, 95 madde, K01–K14/F01–F27/KI01–KI10/UH01–UH16/UX01–UX08, onaylı Zümrüt, bütün gerçek ürün/pilot/kabul koşulları aynen. KodPazar salt okunur; ikinci Hub/adapter yok. Satıcı web/mobil ERP yok. 07 üretimi 06 kabulü olmadan başlatma; main merge/dağıtım yok. Her oturum sonu güncel gerçek CI ve eksiksiz promptlu geçiş butonu.

- [EKOSİSTEM-01 — ortak karar](ECOSYSTEM-DECISION.md)

## EKOSİSTEM-01 — son bağlayıcı kullanıcı kararı
[Ortak mimari kararı](ECOSYSTEM-DECISION.md) ve Library /KODPAZAR-EKOSISTEM-ORTAK-KARAR.md önce okunur. ERP/POS ve web pazaryerleri bağımsız; KodPazar Core/Universal Hub kendi ve harici bütün pazaryeri senkronizasyonunun tek vekili. Kendi kanal otomatik app/sector/tenant/mağaza binding, harici kanal isteğe bağlı dinamik credential/OAuth; pazaryerleri birbirine bağlanmaz. ERP özel iş mantığı/tek stok otoritesi ve verileri korunur. Önceki doğrudan rota, sadece harici vekil veya tek ortak iş Core'u yorumları geçersiz. Hub kesintisinde güvenli yerel ERP, online yeni stok onayı/senkronizasyon fail-safe/pending; doğrudan bypass yok. K14/F27/KI/UH/UX kapsamı korunur, çelişen eski rota düzeltildi; KodPazar ve Pazardayız kendi sohbetlerinde uyarlanacak, burada yazılmadı. 01–05 tamam, 06 açık; yeni rota contract ve gerçek E2E kanıtı olmadan 07 yok. 60 plan, tüm özellikler, 95 kabul, tasarım, ücretsiz iş modeli, özel veri, pilot ve testler korunur. Main merge/dağıtım yok. Her devamda ortak kararı uygula, kullanıcıya yeniden açıklatma.

- [SEO, Merchant Center ve organik büyüme](SEO-GROWTH-SPECIFICATION.md)

## 13 Aralık 2026 — G01–G12 organik büyüme kapsamı
[SEO, Merchant Center ve organik büyüme şartnamesi](SEO-GROWTH-SPECIFICATION.md) bağlayıcı F12/F16/F17/F27 alt kapsamdır. Google Merchant API, teknik SEO, otomatik sitemap, yapılandırılmış veri, gerçek fiyat geçmişi, fiyat/stok alarmı, paylaşılabilir fırsat kartları, organik trafik ve SEO sağlık paneli, içerik/GEO. EKOSİSTEM-01: Google sağlayıcı API adaptörleri yalnız KodPazar; web SEO ve kamuya açık ticaret verisi Kuyumcu. 95 rekabetçi madde, F01–F27, K01–K14, KI/UH/UX, 60 oturum ve onaylı Zümrüt korunur. G01–G12 PLANLANDI; 06 teknik tasarım uyarlaması açık. Üretim, main merge, dağıtım ve diğer repo değişikliği yok.

- [Fiziksel model v0.2](contracts/06-PHYSICAL-MODEL.md)
- [Makine okunur fiziksel model](contracts/physical-model-v0.2.json)

## 13 Aralık 2026 — 06 fiziksel model / API v0.2
Önceki head 229188b61cfd7f084166544455b5131bfaffd5a8 gerçek Push 49031489476, PR 49031494063, Windows ve MariaDB 49031489551 4/4 job success. EKOSİSTEM-01 ve G01–G12 korunur. contracts/physical-model-v0.2.json: 160 tablo (önceki 143 + 17), 1035 kolon, 312 FK, 56 explicit unique, 17 explicit check, 399 explicit secondary index; prototypes/session06/physical-schema.sql yalnız geçici CI fixture, üretim migrasyonu değil. OpenAPI v0.2: 113 operation (önceki 93 dahil, iki eski rota deprecated), 110 path, 111 schema; own/external channel route, reservation, history/alert/share, SEO/sitemap/Merchant/organic/consent. Yeni gerçek schema/negative/restore ve Windows imzalı lease/tamper/şifreli backup testleri Actions'da bu head üzerinden doğrulanacak. Bunlar sentetik izole teknik prototip; actual Hub/Google/production provider, signed EXE/MSI installer, full offline clock/revoke, full domain state/ledger, independent remote support, distributed recovery and timed RPO/RTO, exact legal/retention/accessibility/scale proof açık. 06 kapanmaz, 07 başlamaz. K01–K14/F01–F27/95/KI01–KI10/UH01–UH16/UX01–UX08/G01–G12, 60 plan ve Zümrüt kimliği korunur. Yalnız Kuyumcu; KodPazar/Pazardayız yazma, main merge/dağıtım yok.

- [06 teknik kabul boşlukları](contracts/06-ACCEPTANCE-GAPS.md)

## 13 Aralık 2026 — 06/60 v0.2.1 teknik kabul çalışması
01–05 kabul tamam; 06 açık, 07 üretim yok. Önceki 53e0f74c87be27b12cace47eddb93d0a18e3d26f head: Push/PR 2/2, MariaDB 17/17, Windows 22/22 gerçek çalışma kontrolleri; MSI adımı 15 dakikalık job sınırına ulaşıp cancelled (49035620438 / 150829658853), hangi komutun takıldığı kesin değil. a627d5e721fb3f267158bc4c55372dc7f8890911 ile etkileşimsiz geçici LocalMachine CI sertifikası, aşama logları, bounded subprocess ve kurulu/reinstalled çalıştırma eklendi. Gerçek sonuç yeni exact head CI logundan okunur. Fiziksel model v0.2.1 adayı: 160 tablo, 1035 kolon, 319 FK, 64 unique, 24 explicit CHECK, 406 explicit index; PHC password hash 255, bileşik kanal/lease/serial/ledger unit/offer history FK. 113 API operasyon/111 schema korunur. İzole MariaDB ledger ve negatif FK/rol testleri, sentetik support consent/recovery sequence fixtures eklendi; çalıştırılmadan başarılı sayılmaz. Ayrıntı contracts/06-ACCEPTANCE-GAPS.md. Gerçek Hub/Google, üretim imzası/cihaz, tam offline revoke/clock, per-domain semantik, tam ledger, bağımsız destek ve immutable offsite/PITR/RPO/RTO kanıtları açık; gerekli 06 kabulü olmadan 07 yok. EKOSİSTEM-01 kendi/harici ERP entegrasyonu sadece KodPazar, pazaryerleri birbirine bağlanmaz. G01–G12, K01–K14, F01–F27, 95, KI01–10/UH01–16/UX01–08, 60 plan, Zümrüt, ücretsiz ERP/POS ve özel veri sınırları aynen korunur. KodPazar/Pazardayız yazma yok; force/main merge/deploy yok. Her devamda kesin head, gerçek CI ve tam promptlu buton.
- [06 backup and key custody](contracts/06-BACKUP-KEY-CUSTODY.md)


## 13 Aralık 2026 — 06/60 v0.2.3 kabul çalışması
Başlangıç 08a27b22fa1feb53fe0ea778a9000bc1660e398b gerçek 4/4, Windows 111 PASS/45 farklı, Linux/MariaDB/TLS 76 PASS, toplam 187/121. Önceki MSI, ledger reversal, PITR ve TLS korunur. Fiziksel aday 160 tablo, 1048 kolon, 332 FK, 79 unique, 419 indeks, 34 check. 113 OpenAPI/111 schema korunur; GrantClose signed context/epoch/hash ve provider verified connection scope, return caps açıklaştırıldı. Yeni fixture scoped payment/refund, partial cap concurrency, atomic offline close/cursor/receipt/outbox ve encrypted backup envelope/tamper. contracts/06-BACKUP-KEY-CUSTODY.md bağımsız compliance retention ve anahtar yönetimi tasarımını belirler; gerçek offsite/KMS/retention/production RPO/RTO doğrulanmış değil. Gerçek CI yeni head logundan okunur. 06 açık: nihai semantik review, gerçek Hub/Google/production/pilot kabulünün ilgili planlı oturumlara ayrılması ve teknik kabul kararı. 01–05 tamam; 07 başlamadı. EKOSİSTEM-01/G01–G12/K01–14/F01–27/95/KI01–10/UH01–16/UX01–08, Zümrüt ve sabit 60 korunur. Bütün ERP pazaryeri sync sadece KodPazar, pazaryerleri birbirine bağlanmaz. Diğer repo, force push, main merge, deploy ve ara indirilebilir MSI yok.

## 06 kaynak, geçiş ve donanım adayı

- [06 kaynak, veri geçişi ve yerel donanım sözleşmesi](contracts/06-SOURCE-MIGRATION-HARDWARE.md): Master v1.6 §§13–16; eski kaynak kısıtı açıklaması, mevcut fiziksel model boşlukları, ayrı aday JSON sözleşmesi ve izole fixture/kabul sınırı. Bu eklemeden sonra 56 Markdown vardır; 60 ana oturum ve tüm ID envanteri değişmez.


## Güncel 06 kaynak uzlaştırması

- [CI kök nedeni, gerçek kanıt sınırı ve gönderilmemiş adayın birleşim handoff'u](contracts/06-RECONCILIATION-HANDOFF.md). Yeni kendi-head CI tamamlanmadan başarı veya 06 kabulü verilmez.
