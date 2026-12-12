# Kalıcı belge indeksi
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
04/60 — 26 müşteri ekran grubu WEB01–WEB26 için masaüstü 1180px ve mobil 390px görsel tasarım, ayrıca ekran başına yükleniyor/boş/hata/bağlantı yok/işlem kapalı ortak durum paneli; 104 ayrı yerel Chromium görüntüsü, 52 PDF sayfası. A/Zümrüt, orijinal hero bytes ve KÇ referansı korunur. Ürün/kur/satıcı/işlem örnekleri sentetiktir. HTML yalnız yerel görsel üretim, depoda veya canlıda üretim kodu yok. Playfair Display onaylı font şartı değişmez; yerel önizlemede font bulunmadığından Noto Serif fallback, Inter mevcut. Nihai font ve gerçek erişilebilirlik/runtime doğrulaması açık. Kullanıcı henüz 04 nihai görsel onayı vermedi; 04 açık, 05 başlamaz. 60 plan, 95 rekabetçi madde, K01–K14, F01–F27, KI01–KI10/UH01–UH16/UX01–UX08, tüm pilot/gerçek kabul koşulları korunur. Her oturum raporu sonunda güncel head, gerçek Push/PR 2/2 kontrolü, başarısızsa düzelt/yeniden doğrula, yalnız açık yetkili merge, kalıcı hafıza ve sıradaki tam promptu içeren geçiş butonu zorunlu. Main merge/dağıtım yok, KodPazar salt okunur.
