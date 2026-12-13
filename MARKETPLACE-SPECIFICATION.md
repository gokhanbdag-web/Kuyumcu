# Pazaryeri

## Güncel kaynak istemcisi kararı — 13.12.2026

Ortak Master v1.6 §§14–16 (blob `744d773df594cc4bf4267a53b4ebaeb5c97d5843`) tarihsel yalnız kendi Windows ERP kaynağı sınırlamasını günceller. Üç yol: ücretsiz kendi sektör ERP/POS, ücretsiz KodPazar web/SaaS entegrasyonu, yetkili harici ERP üzerinden KodPazar bağlantısı. Masaüstü kurmak katılımın zorunlu teknik önkoşulu değildir; tam sektör ERP'sinin web/mobil kopyası açılmaz. Tek stok yazarı seçilen yola göre kendi ERP, devam eden harici ERP veya yetkili KodPazar stok yönetimidir. Kaynak devri açık onay, mutabakat ve kontrollü cutover ister. Bağımsız DB/özel ERP sınırları, tek Hub, D19/yayın ve hukuk kapıları, ücretsiz temel hizmetler ve fiziksel/harici satışta sıfır komisyon korunur. Eski metinler tarihsel bağlamıyla aşağıda saklanmıştır; çelişen kaynak kısıtında bu güncel karar uygulanır. Ayrıntı: [06 kaynak, veri geçişi ve yerel donanım sözleşmesi](contracts/06-SOURCE-MIGRATION-HARDWARE.md).

Premium mobil/masaüstü müşteri arayüzü: ana sayfa, dinamik içerik/menü, canlı fiyat, hesaplayıcı, altın/gümüş yatırım, takı, mücevher/pırlanta, düğün, saat ve izinli maden/taş, filtre (ayar/gramaj/milyem/sertifika/işçilik), aynı katalog teklif karşılaştırması, fiyat/gr, ürün detay, foto/video, beden/ölçü rehberi, gerçek yorum/soru-cevap, favori/takip/fiyat/stok bildirimi, hediye seçenekleri, mağaza vitrini (adı açık, doğrulanmış). Şehir/ilçe/mahalle rehberi/harita/yol tarifi/WhatsApp/harici satış URL yok. Yasal kimlik ve iletişim alanı açık.
Sepet çok satıcı, güvenli fiyat snapshot ve stok rezervasyonu, ödeme, sipariş, iptal/iade/kısmi, uyuşmazlık, müşteri desteği, sigortalı değer beyanlı kargo, teslim kodu, platformda ödenmiş mağazadan teslim. Kategoriye özel yasal iade/taksit kuralları. Lisanslı sağlayıcı alt üye işyeri, 3DS, havale sağlayıcı üzerinden, webhook imzası, mutabakat, ters ibraz, hakediş, ayrı komisyon KDV. Kart verisi tutulmaz.
Müşteri hesabı; satıcı tüm işlemleri Windows'ta yapar. Sistem içi mesaj ve süreli özel tekliften sipariş, anti-bypass. Admin: başvuru, katalog, online stok, sipariş/ödeme/komisyon, kargo/uyuşmazlık, kampanya/SEO/CMS, destek denetim, cihaz/sürüm sağlık, rol ve güvenlik. Fiziki işlem ayrıntısı yok.
B2B ayrı doğrulanmış işletme/toptancı katalog, teklif, min sipariş, has karşılık, sipariş ve uygun komisyon; platform cüzdanı yok. Mobil müşteri uygulamaları, AI içerik önerisi (saflık/sertifika uydurmaz), CRM bildirim, SEO/GEO canlı kur ve bilgi sayfaları, izinli kampanya.

## 02 ayrıntıları
Ziynet/sikke ve eski/yeni tarih, nominal/ölçülen ağırlık, rafineri/sertifika ayrımı filtre ve katalogda. Korumalı satış fiyatını canlı gösterge fiyatıyla karıştırma. Onaylı müşteri sadakat ve kampanya, izinli bildirim, özel teklif. Fiziki sadakat ve işlem verisi pazaryerine aktarılmaz. BiKuyum/SurplusGold kamu beyanlarından işlev referansı; müşteri/satış hacmi veya başarı iddiası yok.

## Rekabetçi parite kapsamı
C16–C19,C21,C25,C28: ortak stok ve zorunlu yayın, yatırım ve ikinci el uygun ürün, sertifika/gerçek durum, doğrulanmış vitrinde kampanya/banner, fiyat karşılaştırma, kayıtlı arama ve bildirim, B2B talep/teklif/kısmi çoklu satıcı karşılama, atomik fiyat/miktar kilidi, teslim kodu, uyuşmazlık ve online finansal mutabakat. Müşteri mobil uygulaması, ERP satıcı web paneli yok; dış mağaza kurucusu ve döviz işlemi yeni kapsam sayılır. Yasal satıcı bilgisi ve tüketici hakları korunur. Platform dışında ödeme yönlendirmesi yok.

## 02 ikinci tur
D01,D02,D04: satıcı ve ilgili şube/faaliyet/yasal ürün uygunluğu doğrulanır; eksik veya geçersiz gerekli belgede ilgili yayın durur. Müşteri satış ve garanti belgesi, ölçü/tadilat ve satış sonrası iş akışı. Özel sipariş fiyat kilidi ve kapora yalnız uygun lisanslı ödeme ve açık sözleşme ile; dış ödeme/iletişim yönlendirmesi yok. Fiziki veriler özel.

Pazaryeri ERP mağaza/ürün/stok/fiyat/sipariş/iade senkronizasyonu KodPazar üzerinden; müşterinin web işlemleri bağımsız pazaryerinde, hiçbir pazaryeri başka kanalın adaptörü değildir.

## EKOSİSTEM-01 — güncel rota
[Bağlayıcı ortak karar](ECOSYSTEM-DECISION.md) tüm çelişkili eski yönlendirme hükümlerinden üstündür. Kendi ve harici pazaryeri ERP senkronizasyonu yalnız KodPazar üzerinden; bağımsız ERP iş hizmetleri ve web pazaryeri korunur. Gerçek yeni rota henüz doğrulanmadı.

## 13 Aralık 2026 — G01–G12 organik büyüme kapsamı
[SEO, Merchant Center ve organik büyüme şartnamesi](SEO-GROWTH-SPECIFICATION.md) bağlayıcı F12/F16/F17/F27 alt kapsamdır. Google Merchant API, teknik SEO, otomatik sitemap, yapılandırılmış veri, gerçek fiyat geçmişi, fiyat/stok alarmı, paylaşılabilir fırsat kartları, organik trafik ve SEO sağlık paneli, içerik/GEO. EKOSİSTEM-01: Google sağlayıcı API adaptörleri yalnız KodPazar; web SEO ve kamuya açık ticaret verisi Kuyumcu. 95 rekabetçi madde, F01–F27, K01–K14, KI/UH/UX, 60 oturum ve onaylı Zümrüt korunur. G01–G12 PLANLANDI; 06 teknik tasarım uyarlaması açık. Üretim, main merge, dağıtım ve diğer repo değişikliği yok.
