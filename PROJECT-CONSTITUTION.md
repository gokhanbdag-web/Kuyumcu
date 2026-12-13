# Proje anayasası v1 — kullanıcı kararları

## Güncel kaynak istemcisi kararı — 13.12.2026

Ortak Master v1.6 §§14–16 (blob `744d773df594cc4bf4267a53b4ebaeb5c97d5843`) tarihsel yalnız kendi Windows ERP kaynağı sınırlamasını günceller. Üç yol: ücretsiz kendi sektör ERP/POS, ücretsiz KodPazar web/SaaS entegrasyonu, yetkili harici ERP üzerinden KodPazar bağlantısı. Masaüstü kurmak katılımın zorunlu teknik önkoşulu değildir; tam sektör ERP'sinin web/mobil kopyası açılmaz. Tek stok yazarı seçilen yola göre kendi ERP, devam eden harici ERP veya yetkili KodPazar stok yönetimidir. Kaynak devri açık onay, mutabakat ve kontrollü cutover ister. Bağımsız DB/özel ERP sınırları, tek Hub, D19/yayın ve hukuk kapıları, ücretsiz temel hizmetler ve fiziksel/harici satışta sıfır komisyon korunur. Eski metinler tarihsel bağlamıyla aşağıda saklanmıştır; çelişen kaynak kısıtında bu güncel karar uygulanır. Ayrıntı: [06 kaynak, veri geçişi ve yerel donanım sözleşmesi](contracts/06-SOURCE-MIGRATION-HARDWARE.md).

- K01: Ürün sahibi bağımsız kuyumcu; platform aracı. Kendi altın/gümüş stoku ve tüketiciden maden alımı yok.
- K02: ERP/POS, lisans, abonelik, mağaza, listeleme, temel entegrasyon ve güncelleme ücretsiz; sınırsız şube/personel/ürün hedefi. Altyapı maliyeti kapsam kısıtı olarak kullanılmayacak.
- K03: Yalnız kendi pazaryerimizde gerçekleşen doğrulanmış siparişlerden komisyon; fiziki ve harici kanal satışından sıfır komisyon. Özel ERP verileri pazaryeri yöneticisine kapalı.
- K04: ERP pazaryerinden bağımsız perakende satış yazılımı olarak kullanılamaz. Satışa uygun ürün, aktif POS stoğuna alınmadan önce merkezi yayını tamamlar. Taslak/karantina, emanet, tamir, hurda/hammadde ayrı ve satış dışı. Satışa hazır ürün için sadece fiziki satış seçeneği yok. Harici kanallar yasaklanmaz. Veri dışa aktarımı korunur. Modelin hukuki uygunluğu doğrulanmadan canlıya geçilmez.
- K05: Tek ortak stok, çevrimdışı güvenli tahsis; sahte/çifte satış yok. Kur yükselirse otomatik fiyat artışı; düşüşte manuel karar. Satıcı fiyatı bağımsız belirler.
- K06: Mağaza adı açık; yıldızlama, şehir/ilçe/mahalle bazlı kuyumcu rehberi/keşif ve harici satış yönlendirmesi yok. Yasal satıcı bilgileri korunur. Mağazadan teslim yalnız platformda ödenmiş siparişle.
- K07: Web satıcı Partner/ERP paneli yok. Tüm firma yönetimi ve online satıcı işlemleri gerçek Windows ERP/POS'ta. Müşteri hesabı, açık mağaza vitrini, başvuru/indirme ve süper admin web'de.
- K08: PHP 8.5 / AlmaLinux / CyberPanel / OpenLiteSpeed / MariaDB 10.11.19 InnoDB; Redis zorunlu değil. C# .NET 10 LTS WPF, gömülü SQLite, kendinden yeterli imzalı EXE, otomatik güvenli bağlantı ve güncelleme. PostgreSQL yok.
- K09: Zarif özgün marka ve yoğun işlevli profesyonel masaüstü; onaylı tasarım, modüler kod, güvenlik ilk günden. Rakip arayüzü/kodu kopyalanmaz. BiSarraf ve diğer rakiplerin beyan ettiği ilgili işlevler (çalışırlıkları bağımsız doğrulanmasa da) asgari hedef; fazlası için özellik matrisi.
- K10: Mesaj, içerik, dosya, teklif, görsel ve API'de platform dışı satış yönlendirmesi denetimi; yasal bilgi ve meşru destek istisnası, itiraz ve mahremiyet.
- K11: Tekil ihlal geri dönülemez kayıp yaratmamalı. Bağımsız değiştirilemez yedek, güvenilir kaynak arşivi, yerel kurtarma ve tatbikat zorunlu. Mutlak güvenlik garantisi verilmez.
- K12: Uzaktan destek kullanıcı başlatmalı/onaylamalı, geçici, en az yetki, ayrı güven alanı ve acil kesme. Arka kapı, toplu komut, gizli erişim yasak.
- K13: 60 sabit oturum; önce şartname/tasarım, sonra Core ve Windows, pazaryeri, entegrasyon, bağımsız kabul. Test edilmeden tamamlandı yok. Değişiklik ancak açık kullanıcı kararı ve DECISIONS güncellemesiyle.

- K14: KodPazar evrensel entegrasyon merkezi; kendi ve harici tüm kanal entegrasyonları yalnız Windows yönetimi ve merkezi KodPazar servisleriyle. Ayrı üyelik zorunlu değil, ücretsiz model korunur; Kuyumcu fiziksel stok ve iş verisinin tek otoritesi, ayrı tenant/app/DB/sırlar. İç operasyon KodPazar kesintisinde güvenli ayrılmış stokla sürer; harici satış komisyonu sıfır. KODPAZAR-INTEGRATION.md ve KodPazar UH01–UH16. Yeni sağlayıcı ve yasal izinler ayrı doğrulanır.

K14 açıklaması (yeni numara değil): kendi sektör pazaryerine doğrudan otomatik bağlantı, KodPazar yalnız harici entegrasyon vekili. Ayrı KodPazar üyeliği/API anahtarı/panel yok. Yetkili işletme ilk kullanımda otomatik bağlanır. Sektör ve yetki bazlı dinamik modül/UI/API; server-side deny, özel veri ve sırlar korunur. UX01–UX08 kabulü. Gelecek sektörlerin kendi ERP ve pazaryeri modeli ortak hedef; yeni projelerin hukuki ve ticari kabulü ayrı.

## 12 Aralık 2026 — güncel bağlayıcı karar
2026-12-12 — bağlayıcı kullanıcı kararı: Rakiplerin beyan ettiği ilgili, proje anayasasıyla uyumlu işlevler, gerçekten çalışıp çalışmadıklarından bağımsız olarak Kuyumcu rekabetçi gereksinimidir. Rakip demo/uzman kanıtı 02 kapanış şartı değildir; kaynak beyanı gerçek işlem kanıtı olarak etiketlenmez. Kendi ürünümüzün gerçek testleri, hukuk/sağlayıcı/cihaz doğrulaması, 59 pilot ve 60 nihai kabul aynen zorunlu. W01–W21, B01–B26, C01–C30, D01–D10, V01–V08 (95 madde), K01–K14, F01–F27, KI01–KI10, UH01–UH16, UX01–UX08 ve 60 oturum korunur. Kuyumcu penceresi yalnız Kuyumcu yazar; KodPazar/Hub/SDK/adapter geliştirmesi yalnız ayrı KodPazar penceresinde, burada salt okunur. 02 kapsam kabulü tamam; resmi kapanış bu değişikliğin head Push/PR CI 2/2 sonucuna bağlı; 03 marka görsel onayı bekler.

## EKOSİSTEM-01 — güncel rota
[Bağlayıcı ortak karar](ECOSYSTEM-DECISION.md) tüm çelişkili eski yönlendirme hükümlerinden üstündür. Kendi ve harici pazaryeri ERP senkronizasyonu yalnız KodPazar üzerinden; bağımsız ERP iş hizmetleri ve web pazaryeri korunur. Gerçek yeni rota henüz doğrulanmadı.

## K07/K14 kaynak kapsamı açıklaması — Master v1.6

K07'nin Windows sektör ERP şartı kendi ERP/POS ürününün hedef platformudur; bütün pazaryeri katılım yollarını Windows kurulumuna zorlamaz. K14/KI01/KI06'daki kendi ERP örnekleri artık üç kaynaktan biridir. K04'ün satışa uygun stok/yayın, hukuk ve arşiv/veri çıkışı hükümleri korunur; kaynak bağımsız satıcı politikası mevcut 15/60 kapsamında doğrulanır. K01–K14 yeniden numaralanmaz; 60 ana oturum, 95 gereksinim ve onaylı A/Zümrüt değişmez. 163 ana/867 toplam tahmini program ayrı ortak plandır. Bu karar kaydı üretim veya 06 kabulü değildir.
