# Ekran envanteri — A/Zümrüt kimlik onaylı, ekran kabulü açık
Web müşteri: ana sayfa, kategori/arama/filtre, ürün detay/çoklu satıcı, mağaza vitrini, canlı kur/hesaplayıcı, sepet, checkout, ödeme sonucu, hesap, sipariş detay/takip/iade, favori, mesaj/teklif, yorum/soru, yardım/uyuşmazlık, yasal sayfalar; satıcı başvuru/indirme. Her biri loading/empty/error/offline/disabled ve mobil/desktop.
Windows: ilk açılış/kurulum, login/MFA/cihaz, işletme/şube, dashboard, ürün kartı/yayın, stok/sayım/transfer, has/milyem/işçilik, canlı kur, hızlı satış/POS, kasa/cari/banka/emanet, hurda/rafineri/atölye, personel, rapor, sipariş/kargo/iade, online mesaj/teklif/vitrin/reklam/hakediş, cihaz/etiket, import/export, yedek/sync, destek izin/güncelleme/ayarlar.
Admin: başvuru/doğrulama, online katalog/moderasyon, fiyat kaynağı, online satış ve finans, iadeler/uyuşmazlık, içerik/kampanya, kullanıcı/rol, sürüm/cihaz sağlık, destek talebi ve güvenlik (ERP özel verisi yok). 
Kritik akışlar: ürün girişi->yayın->POS, offline tahsis, checkout fiyat/stock, destek onay/iptal, kurtarma. Onay için gerçek tasarım artefaktı ve kullanıcı karar kaydı gereklidir.

## 02 tasarım brief ekleri
Windows: açılış sayım/onay, çok kalemli alış-satış/takas, sarrafiye tür/tarih seçici, has/ziynet karma ödeme, banka eşleştirme, üretim reçetesi/yarı mamul/fason, rafineri farkı, personel prim, sadakat, TV/müşteri fiyat ekranı, cihaz durum ve kalibrasyon, veri geçiş dry-run. Web: sarrafiye ayrım/filtre, sadakat, güvence, gerçek kur ile ürün fiyatı ayrımı. Admin: yalnız online veriler; fiziksel rapor ekranı yok. Görsel kabul henüz yok.

## İkinci tur ekran brief
D01–D10: başvuru/şube yetki belgesi ve durum; hurda ayrıntılı fiş, kapora/özel sipariş fiyat kilidi, garanti/ölçü/teslim; banka-belge grup/onay, veri eşleştirme raporu, eğitim/sentetik işlem modu, izinli müşteri bildirimi, açılış görevleri ve kalite kayıtları. Satıcı ekranları yalnız Windows; müşteri yasal belge/garanti web hesabında. Tasarım onayı henüz yok.

Windows entegrasyon ekranları: bağlantı/capability, maskeli key veya OAuth, durum, mapping ve ürün gönderim, kanal stok/fiyat, sipariş/kargo/fatura, soru-cevap, iade, hata/yeniden deneme/mutabakat. KODPAZAR-INTEGRATION. Satıcı web paneli yok.

## Güncel 03 kabul ve 04 geçiş kararı
2026-12-12 — kullanıcı A/Zümrüt kimliğini nihai seçti ve sıradaki oturuma geçişe onay verdi. KÇ monogramı, çarşı kemeri, mat altın, Playfair Display başlık ve Inter arayüz/veri; ana #182823, vurgu #B49A64, zemin #F6F3EC, metin #2B2B2B, ikincil #6B4F3B, yumuşak yeşil #DDE7DF. Onaylı hero: solda kapalı çarşı, ortada marka, sağda yeşil kadife üzerinde yüzük/kolye; mevcut kırpım aynen referans, kullanıcı ek görsel istemedi. Marka panosu ve hero konsept referansı, gerçek web/ERP uygulaması değildir. Panodaki örnek mobil ERP veya fiziksel mağaza tabelası ticari/mimari kapsam onayı değildir; satıcı yönetimi yalnız Windows ve platform aracı. 03 görsel kabul tamam; resmi kapanış bu commit head Push/PR CI 2/2 ile; 04 müşteri web desktop/mobil görsel kabulü ayrı ve açık. 60 plan ve tüm kapsam/gerçek test/pilot koşulları korunur.


## 04 tasarım paketi (nihai onay açık)
- WEB01: Ana sayfa — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB02: Kategori ve filtreler — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB03: Arama sonuçları — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB04: Ürün detay — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB05: Çoklu satıcı karşılaştırması — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB06: Mağaza vitrini — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB07: Canlı kur ve hesaplayıcı — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB08: Sepet — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB09: Ödeme ve teslimat — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB10: Ödeme sonucu — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB11: Giriş ve kayıt — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB12: Müşteri hesabı — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB13: Sipariş detayı — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB14: Teslimat ve takip — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB15: İptal ve iade — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB16: Favoriler ve bildirimler — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB17: Mesajlar — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB18: Özel teklif — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB19: Yorumlar ve sorular — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB20: Yardım merkezi — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB21: Uyuşmazlık merkezi — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB22: Yasal ve bilgi sayfaları — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB23: Kuyumcu başvurusu — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB24: Windows ERP indirme — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB25: B2B talep ve teklifler — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
- WEB26: Garanti ve satış sonrası — masaüstü/mobil normal ve beş durum paneli; görsel taslak.
Kütüphane /Kuyumcu-04-Musteri-Ekranlari.pdf (26 sayfa; SHA-256 debb211f20e7d2a02458d919d534d2051a6642a51901174a4ea1214ab841c3dc), /Kuyumcu-04-Ekran-Durumlari.pdf (26 sayfa; SHA-256 e9d9059a0d717b590c9e7d91e0061258189d840f1a4621dadfda89af5038e462). PDF'ler GitHub binary olarak yüklenmedi. Durum panelleri normal ekranlara ait örnek tasarım bileşenleri; her işlem alt adımının çalışan prototipi veya gerçek test değildir.

## Güncel 04 görsel paket ve geçiş protokolü
04/60 — 26 müşteri ekran grubu WEB01–WEB26 için masaüstü 1180px ve mobil 390px görsel tasarım, ayrıca ekran başına yükleniyor/boş/hata/bağlantı yok/işlem kapalı ortak durum paneli; 104 ayrı yerel Chromium görüntüsü, 52 PDF sayfası. A/Zümrüt, orijinal hero bytes ve KÇ referansı korunur. Ürün/kur/satıcı/işlem örnekleri sentetiktir. HTML yalnız yerel görsel üretim, depoda veya canlıda üretim kodu yok. Playfair Display onaylı font şartı değişmez; yerel önizlemede font bulunmadığından Noto Serif fallback, Inter mevcut. Nihai font ve gerçek erişilebilirlik/runtime doğrulaması açık. Kullanıcı henüz 04 nihai görsel onayı vermedi; 04 açık, 05 başlamaz. 60 plan, 95 rekabetçi madde, K01–K14, F01–F27, KI01–KI10/UH01–UH16/UX01–UX08, tüm pilot/gerçek kabul koşulları korunur. Her oturum raporu sonunda güncel head, gerçek Push/PR 2/2 kontrolü, başarısızsa düzelt/yeniden doğrula, yalnız açık yetkili merge, kalıcı hafıza ve sıradaki tam promptu içeren geçiş butonu zorunlu. Main merge/dağıtım yok, KodPazar salt okunur.
