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
