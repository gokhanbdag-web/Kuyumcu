# Profesyonel kuyumcu ERP/POS

## Güncel kaynak istemcisi kararı — 13.12.2026

Ortak Master v1.6 §§14–16 (blob `744d773df594cc4bf4267a53b4ebaeb5c97d5843`) tarihsel yalnız kendi Windows ERP kaynağı sınırlamasını günceller. Üç yol: ücretsiz kendi sektör ERP/POS, ücretsiz KodPazar web/SaaS entegrasyonu, yetkili harici ERP üzerinden KodPazar bağlantısı. Masaüstü kurmak katılımın zorunlu teknik önkoşulu değildir; tam sektör ERP'sinin web/mobil kopyası açılmaz. Tek stok yazarı seçilen yola göre kendi ERP, devam eden harici ERP veya yetkili KodPazar stok yönetimidir. Kaynak devri açık onay, mutabakat ve kontrollü cutover ister. Bağımsız DB/özel ERP sınırları, tek Hub, D19/yayın ve hukuk kapıları, ücretsiz temel hizmetler ve fiziksel/harici satışta sıfır komisyon korunur. Eski metinler tarihsel bağlamıyla aşağıda saklanmıştır; çelişen kaynak kısıtında bu güncel karar uygulanır. Ayrıntı: [06 kaynak, veri geçişi ve yerel donanım sözleşmesi](contracts/06-SOURCE-MIGRATION-HARDWARE.md).

Tek yönetim merkezi Windows; web satıcı paneli yok. Ücretsiz ve sınırsız işletme/şube/personel/ürün hedefi.
- Ürün kartı: ayar, gerçek milyem, net/brüt/has, taş karat, sertifika, renk, rafineri, seri, barkod, foto/video, ölçü, varyasyon, alış maliyeti, işçilik, fiyat. Merkezi katalog ve otomatik yayın zorunlu. Satış dışı kayıtlar ayrı.
- Envanter: adet/gram/has/karat, tekil ürün, vitrin/kasa/depo/şube, sayım (gün başı onay, gün sonu fark), transfer, rezervasyon, stok yaşı, değerleme, has farkı, negatif stok yok.
- Tezgâh: barkodlu/barkodsuz sarrafiye, hızlı satış, iskonto yetkisi, satış/alış/takas, hurda ve fire, veresiye/karma ödeme, fiş/fatura, iade, kasa ve personel, gün sonu. Fiziki satış ve özel müşteri verisi admin'e kapalı.
- Finans: TL/has altın/ayar bazlı altın/has gümüş/USD/EUR cari, emanet, tedarikçi/toptancı, tahsilat, borç kapama, kasa/banka, masraf, transfer, mutabakat, ekstre, denetlenebilir ters kayıt, has ve TL kâr/zarar, satış/personel raporu, Excel/PDF. Emanet kaydı platform saklaması değildir.
- İmalat/atölye: ürün fotoğrafı, iş emri, tamir, teslim tarihi, maden çıkış/dönüş, fire, taş değişimi, ölçü, maliyet, rafineri ve hurda, durum bildirimi.
- Donanım: etiket tasarımı, barkod/QR, yazıcı, USB/RS232 hassas terazi, müşteri ekranı, fiş/A4, POS cihazı, RFID hedefi, uygun model matrisi.
- Online: ürün yayını, teklif, mesaj, sipariş, kargo, iptal/iade, kampanya, hakediş, vitrin; yalnız Windows. Online ve fiziki raporlar ayrı.
- İçe/dışa aktarım Excel/CSV/XML, barkod/seri korunması, cari/stok açılış bakiyesi, dry-run ve mutabakat. E-belge/muhasebe, KodPazar/harici pazar entegrasyonları; özel müşteri ve maliyet verisi sızmaz.
- Offline, yedek, eğitim, teknik teşhis, erişim rolleri; bağımsız destek. BiSarraf işlev paritesi COMPETITOR-ANALYSIS; gerçek pilot kabul zorunlu.

## 02 ayrıntıları
B01–B26 parite ve W01–W21 iş akışları zorunlu izlenebilir alt kapsam. Açılış sayımı ve yönetici onayı, eski/yeni tarih ve ziynet/sikke ayrımı, karma alış/satış/takas aynı işlemde ayrı kalem, has/ziynet ile ödeme, gerçek müşteri emanet mülkiyeti, reçete/yarı mamul/fason ve rafineri ölçülen has farkı, banka dosyası/API eşleştirme önerisi ve denetimli onay, personel prim/hakediş ve izinli müşteri sadakati. TV/müşteri ekranı, mağaza etiketleri ve RFID uyumlu cihaz doğrulaması. Tüm fiziki veriler özel; yayınlanabilir perakende ürün zorunlu yayın; satış dışı malzemeler ayrı. Rakip erişim şekli kopyalanmaz; yalnız Windows.

## Rekabetçi parite kapsamı
COMPETITIVE-PARITY C01–C15,C20–C24,C26,C29: çoklu vezne ve klavye/dokunmatik POS, eksi/artı milyem, taş/model denkliği, barkodlu tabla ve iki taraflı aşama teslimi, kalite/yeniden işleme ve ölçülen fire, üretim darboğaz/süre, kısmi sevkiyat ve ihracat belge takibi, RFID/QR, özelleştirilebilir garanti/etiket, banka güvenli eşleştirme, NFC/OCR kimlik ve risk kayıtları yalnız yasal ve sağlayıcı doğrulamasıyla, yetkili muhasebeci Windows/export, kur arşivi/alarmlar, stok yaşlandırma/minimum, CRM ve izinli sadakat. AI gerçek ürünü yanıltıcı değiştirmez. Fiziki satış komisyonu sıfır; ticari veri admin'e kapalı; ücretsiz modül kilidi yok. Her ilgili işlev test kanıtıyla kabul edilir.

## 02 ikinci tur
D02–D05,D07–D10: garanti ve ölçü/tadilat/teslim, hurda hesap özeti (taş/kesinti/has), özel sipariş kapora ve fiyat kilidi, banka hareketlerinden yetkili belge taslağı, veri geçişi, eğitim alanı, izinli CRM ve açılış/kalite görevleri. Fiziki veriler özel; garanti belgeleri müşteriye güvenli erişilebilir. İmalat ve satış dışı malzemeler ayrı. Mali cihaz ve yasal belge kuralları 50/60 öncesi doğrulanır.

## Harici kanal entegrasyon merkezi
KODPAZAR-INTEGRATION KI01–KI10. Tüm bağlantı, mapping, ürün/fiyat/stok, sipariş/kargo/fatura, soru-cevap, iptal/iade ve kanal raporu Windows ERP'de, capability bazlı. Ek KodPazar kullanıcı hesabı veya ücret yok; dış satış komisyonu sıfır. KodPazar worker masaüstü kapalıyken çalışır. Fiziki stok tek otorite Kuyumcu; yalnız ayrık harici tahsis, özel ERP verisi aktarılmaz.

Pazaryeri ERP mağaza/ürün/stok/fiyat/sipariş/iade senkronizasyonu KodPazar üzerinden; müşterinin web işlemleri bağımsız pazaryerinde, hiçbir pazaryeri başka kanalın adaptörü değildir.

## EKOSİSTEM-01 — güncel rota
[Bağlayıcı ortak karar](ECOSYSTEM-DECISION.md) tüm çelişkili eski yönlendirme hükümlerinden üstündür. Kendi ve harici pazaryeri ERP senkronizasyonu yalnız KodPazar üzerinden; bağımsız ERP iş hizmetleri ve web pazaryeri korunur. Gerçek yeni rota henüz doğrulanmadı.
