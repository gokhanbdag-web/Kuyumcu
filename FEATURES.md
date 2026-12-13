# Özellik kabul matrisi — başlangıç
Durumlar: PLANLANDI / GELİŞTİRİLİYOR / TEST BEKLİYOR / DOĞRULANDI. Şu anda hiçbir üretim işlevi doğrulanmadı. Alt gereksinimler bağlı şartnamelerde, oturum bazlı izlenebilir ID ile genişletilecek; tamamlandı demek için gerçek test kanıtı.
| ID | Alan | Oturum | Durum |
|---|---|---|---|
| F01 | Kimlik, rol, şube, cihaz, doğrulama | 07–12 | PLANLANDI |
| F02 | Katalog, varyasyon, sertifika, medya, zorunlu yayın | 13–15 | PLANLANDI |
| F03 | Admin, CMS, queue, audit, gözlem | 16,39 | PLANLANDI |
| F04 | Has/milyem/ayar/karat, işçilik, ondalık | 17–18 | PLANLANDI |
| F05 | Canlı kur, yükseliş koruması | 19–20 | PLANLANDI |
| F06 | Ortak stok, transfer, sayım, atomik tahsis | 21–22 | PLANLANDI |
| F07 | Cari/emanet/kasa/banka/masraf | 23–24 | PLANLANDI |
| F08 | Hurda/takas/rafineri/atölye | 25 | PLANLANDI |
| F09 | Has ve TL rapor, özel veri izolasyonu | 26 | PLANLANDI |
| F10 | Windows ERP/POS, offline ve cihazlar | 27–37 | PLANLANDI |
| F11 | İmzalı EXE, updater, destek ve teşhis | 38 | PLANLANDI |
| F12 | Premium web, arama, ürün, vitrin, müşteri | 39–42 | PLANLANDI |
| F13 | Sepet, checkout, ödeme, hakediş | 43–44 | PLANLANDI |
| F14 | Sipariş, kargo, teslim, iade ve uyuşmazlık | 45–46 | PLANLANDI |
| F15 | Anti-bypass, mesaj ve teklif | 47 | PLANLANDI |
| F16 | Kampanya, SEO/GEO, bildirim | 48 | PLANLANDI |
| F17 | Import/export, e-belge, harici SDK | 49–51 | PLANLANDI |
| F18 | B2B, AI, eğitim, müşteri mobil | 52–54 | PLANLANDI |
| F19 | Güvenlik, performans, görsel, pilot, dağıtık kurtarma | 55–60 | PLANLANDI |
Ayrıntı: ERP-SPECIFICATION, MARKETPLACE-SPECIFICATION, DESKTOP-SPECIFICATION, SECURITY, SYNC-PROTOCOL, DATA-ISOLATION, ANTI-BYPASS, DISASTER-RECOVERY. İptal edilenler: web Partner, yıldızlama, lokasyon keşfi, bağımsız ERP satış, PostgreSQL, Redis zorunluluğu.

## 02 izlenebilir alt kapsam (tamamı PLANLANDI)
| ID | Ayrıntı | Oturum | Durum |
|---|---|---|---|
| F20 | Sarrafiye tür/tarih/nominal ağırlık; taş/net gram | 13,17,30 | PLANLANDI |
| F21 | Has/ziynet dahil karma ödeme ve tek işlemde takas | 23,25,33 | PLANLANDI |
| F22 | Sayım onaylı açılış, çok birimli kapanış | 22,24,31,34 | PLANLANDI |
| F23 | Reçete, yarı mamul, fason ve rafineri farkı | 25,35 | PLANLANDI |
| F24 | Banka hareketi eşleştirme ve e-belge onayı | 24,34,50 | PLANLANDI |
| F25 | Sadakat, izinli bildirim ve özel personel prim raporu | 26,34,48 | PLANLANDI |
| F26 | TV/müşteri fiyat ekranı, RFID, cihaz matrisi | 19,32,37 | PLANLANDI |
B01–B26 parite: COMPETITOR-ANALYSIS. W01–W21 ve V01–V08: JEWELRY-WORKFLOWS. Dış doğrulama: SECTOR-VALIDATION. Bu ekler mevcut 60 oturumda; hiçbir üretim işlevi tamamlandı değil.

## Genişletilmiş rekabetçi parite
COMPETITIVE-PARITY.md içindeki C01–C30, P01–P25 kaynak ve oturum eşleştirmeleri bu matrisin ayrılmaz parçasıdır; tümü PLANLANDI. F01–F26 ve B01–B26 korunur. Özellik satırı yalnız belgelenmiş gereksinimdir, üretim kanıtı değildir. 54 parite denetimi, 59 pilot, 60 nihai kapı. Ücretsiz ERP'de ücretli özellik kilidi yok; anayasa ile çatışan rakip erişim biçimleri eklenmez.

## İkinci tur ayrıntı
D01–D10 (SECTOR-EVIDENCE.md) planlanmış alt kabul maddeleridir. Şube/faaliyet bazlı belge, satış sonrası ölçü/garanti, hurda özeti, has kapora, banka-belge gruplama, kanal marj/eşleştirme, geçiş, eğitim, izinli CRM ve iş organizasyonu. Tümü PLANLANDI; 02 kapsam kabulü tamam; resmi kapanış head CI; kendi ürün testleri ve pilot açık.

## Evrensel entegrasyon hedefi
F27 — KodPazar bağlantısı, yetkili otomatik provisioning, dinamik provider capability, kendi ve harici kanal stok tahsisi ve ücretsiz Windows yönetimi. PLANLANDI; KI01–KI10, UH01–UH16, oturum 06/12/15/21–22/27–38/51/56/57/59/60. Gerçek bağlantı ve sağlayıcı modülleri doğrulanmadı.

F27 alt kabul genişletmesi: UX01–UX08 sektör bazlı capability, gömülü onboarding, dinamik panel/form/API yetkisi, KodPazar üzerinden otomatik kendi pazaryeri, provider secret write-only. PLANLANDI, gerçek entegrasyon yok.

12 Aralık 2026 güncel karar: ilgili rakip beyanları bağlayıcı rekabetçi kapsam; 02 için rakip işlem/uzman kanıtı zorunlu değil. Kendi ürünümüzün gerçek testleri, pilot ve nihai kabul korunur. 95 madde ve 60 oturum sabit.

## EKOSİSTEM-01 — güncel rota
[Bağlayıcı ortak karar](ECOSYSTEM-DECISION.md) tüm çelişkili eski yönlendirme hükümlerinden üstündür. Kendi ve harici pazaryeri ERP senkronizasyonu yalnız KodPazar üzerinden; bağımsız ERP iş hizmetleri ve web pazaryeri korunur. Gerçek yeni rota henüz doğrulanmadı.

## 13 Aralık 2026 — G01–G12 organik büyüme kapsamı
[SEO, Merchant Center ve organik büyüme şartnamesi](SEO-GROWTH-SPECIFICATION.md) bağlayıcı F12/F16/F17/F27 alt kapsamdır. Google Merchant API, teknik SEO, otomatik sitemap, yapılandırılmış veri, gerçek fiyat geçmişi, fiyat/stok alarmı, paylaşılabilir fırsat kartları, organik trafik ve SEO sağlık paneli, içerik/GEO. EKOSİSTEM-01: Google sağlayıcı API adaptörleri yalnız KodPazar; web SEO ve kamuya açık ticaret verisi Kuyumcu. 95 rekabetçi madde, F01–F27, K01–K14, KI/UH/UX, 60 oturum ve onaylı Zümrüt korunur. G01–G12 PLANLANDI; 06 teknik tasarım uyarlaması açık. Üretim, main merge, dağıtım ve diğer repo değişikliği yok.

## 13.12.2026 — 06 teknik dilimde Master v1.6 alt kapsamı

F01–F27 ve 95 rekabetçi gereksinim korunur. ERP, dışa/içe aktarma, cihaz, güvenlik ve F27 entegrasyon alt kapsamı [06 kaynak, veri geçişi ve yerel donanım sözleşmesi](contracts/06-SOURCE-MIGRATION-HARDWARE.md) ile üç kaynak yolu, dört bağımsız kaynak capability, imzalı önizleme/onay, private ERP staging, source identity/checkpoint/karantina, kontrollü tek-yazarlı cutover ve yerel mali sorgu/tekrar güvenliğine bağlandı. Kendi ERP kurma şartı pazaryerine katılımın genel şartı olmaktan §14 ile çıkar; tam sektör web/mobil ERP yasağı korunur. Ana model/API sayıları değişmez. Yeni izole Python/MariaDB/Windows fixture kodu üretim migration engine veya gerçek sağlayıcı/cihaz desteği değildir. 06 açık, 07 başlamadı; gerçek sonuçlar TEST-RESULTS içindedir.

## 13.12.2026 — 06 kod diliminin gerçek CI kanıtı

Kod SHA [`0e405cd55a41d961becb6db47b6c5d3999df3939`](https://github.com/gokhanbdag-web/Kuyumcu/commit/0e405cd55a41d961becb6db47b6c5d3999df3939) için actual checkout doğrulanmış Push/PR specification ve MariaDB/Windows teknik CI **4/4** geçti. MariaDB 321 farklı PASS (154 baseline +98 contract +69 DB uzantısı), Windows 405 çıktı/143 farklı kontrol; toplam teknik 726/464. Ayrıntılı run/job/checkout ve kaynak hash kanıtı [TEST-RESULTS](TEST-RESULTS.md) içindedir. Python private import own_erp sınırı ve schema satır sonu regresyonu, özel veri/karantina/checkpoint/tek-yazar ve yerel unknown/query/retry teknik kontrolleriyle birlikte doğrulandı.

Mevcut F01–F27 ve 95 gereksinim daraltılmadı; ana physical-model/OpenAPI byte içeriği değişmedi. Üç kaynak yolu ve dört capability sözleşmesi, ayrı sentetik fixture kapsamındadır; tam reader/adaptör, gerçek stok cutover/cihaz/sağlayıcı/üretim/pilot desteği kabul edilmedi. Tam ERD/API, tam imzalı kategori admission/quote/snapshot ve bunların eşzamanlı transaction kabulü ile ilgili dış kabul kapıları açık: 06 kapanmadı, 07 başlamadı. Geçen migration/checkpoint/cutover yarış kontrolleri kategori transaction kabulünün yerine geçmez. Sonraki yalnız bellek commit'inin kendi exact SHA/CI kanıtı PR #1 son kanıt bölümünden ayrıca doğrulanır. Sonraki proje Core 15/15; 163/867 korunur.
