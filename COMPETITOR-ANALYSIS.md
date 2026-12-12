# 02/60 — rakip ve sektörel ihtiyaç araştırması
Tarih: 2026-12-12. Yöntem: üreticilerin erişilebilir ürün ve özellik sayfalarının karşılaştırılması; resmi kurumların alan bilgisi ayrı tutuldu. Aşağıdaki özellikler sağlayıcı beyanlarıdır; oturum açılmış demo, satın alınmış ürün, gerçek kasa işlemi, bağımsız güvenlik testi veya trafik/satış doğrulaması yapılmadı. “Belirtilmedi” yok anlamına gelmez. Rakibin kodu, tasarımı veya kullanıcı verisi kopyalanmaz.

## Kaynaklar ve bulgular
| ID | Kaynak | Kamuya açık işlev alanları | Proje karşılığı |
|---|---|---|---|
| R01 | [BiSarraf](https://bisarraf.com/) | Ayrıntılı parite için B01–B26 aşağıda | 10–54 |
| R02 | [BiKuyum](https://bikuyum.com/) ve [güvenlik](https://bikuyum.com/guvenli-alisveris) | Bağımsız mağaza teklifleri, ikinci el/yatırımlık ürün, doğrulama ve teslim güvencesi beyanı | 41–46 |
| R03 | [SurplusGold](https://surplusgold.com.tr/) | Dikey pazar, satıcı paketleri, gram/ayar/işçilikle kura bağlı ürün girişi anlatımı; gerçek aktif hacim kanıtlanmadı | 18–20,30,41 |
| R04 | [ADK](https://adkyazilim.com/urunler/kuyumcu-programi) | Windows, has makası, eritme/rafineri, tamir, vitrin sayımı, ortak bilgisayar verisi, yerel yedek ve geçiş | 17–25,27–38,49 |
| R05 | [Diamags](https://diamags.com/kuyumcu-programi) | Kişiselleştirilebilir TV fiyat ekranı, barkod ve müşteri ekranı, hurda, şube, harici kanal aktarımı | 19,25,32–37,51 |
| R06 | [Terminal Gold](https://terminal.gold/) | Aynı işlemde alış/satış, farklı birimler, banka eşleştirme, RFID/seri, özel matrah/e-belge ve kayıt kontrolü beyanı | 21–25,33–37,50 |
| R07 | [Hasfiyat](https://hasfiyat.com/) | Banka PDF/Excel eşleştirme, stok-cari ortak kayıt, kimlik OCR, düzeltme kayıtları, belge akışı | 23–24,34,49–50 |
| R08 | [CARVELL](https://carvell.com.tr/) | Tek işlemden stok/cari/kasa/rapor, çok kalemli alış-satış, barkod ve kur | 21–26,33–34 |
| R09 | [M&L](https://www.mlakdeniz.com/kuyumcu-programlari-karsilastirma) | Kendi ürün ailesinde üretim reçetesi, taş/sertifika, RFID ve personel hakediş; diğer markalara ait karşılaştırma ikincil beyan | 25–26,35,37 |
| R10 | [MYK perakende kuyumcu](https://www.myk.gov.tr/tr/haberler/meslek-standartlar-dairesi-bakanl/kuyumcu-perakende-seviye-4-ulusal-yeterlilii-yaynland) | Mesleki yeterlilik için resmi referans; ERP sertifikası değildir | 02,59 |
| R11 | [Darphane](https://www.darphane.gov.tr/cumhuriyet-altini-uretimi) | Ziynet ve sikke farklı ürün aileleri; 22 ayar, 10 nominal tür | 13,17,30 |
| R12 | [TCMB](https://www.tcmb.gov.tr/wps/wcm/connect/TR/TCMB%20TR/Main%20Menu/Temel%20Faaliyetler/Doviz%20Efektif/Doviz%20ve%20Efektif%20Piyasalari/Gosterge%20Niteligindeki%20Kurlar) | İş günü günlük gösterge döviz kuru, anlık fiziki maden alış/satış değil | 19 |

## BiSarraf ayrıntılı işlev paritesi
Kaynak R01: kamuya açık ana sayfa, modül listesi, sistem turu, finansal kontrol, paket özellikleri ve SSS. Aşağıdaki başlıklar özgün gereksinimlere dönüştürülmüştür. Hepsi PLANLANDI; gerçekleştirim kanıtı yok. Kabul sütunu örnek asgari testtir.
| ID | İhtiyaç | Oturum | Kabul örneği |
|---|---|---|---|
| B01 | Modül erişimi, yönetici dashboard | 28 | Rol bazlı hızlı geçiş ve doğru özet |
| B02 | Barkod ve ölçü/taş/renk varyantı | 14,30,37 | Her varyant farklı stok; etiket taraması |
| B03 | Barkodlu/barkodsuz hızlı satış | 33 | Ziynet seçimi ve tekil barkod aynı sepet |
| B04 | Nakit, kart, has ve ziynetle parçalı ödeme | 23,33 | Birim bazlı ödeme mutabakatı |
| B05 | Cari ekstre, müşteri sadakati | 23,34,48 | İzinli sadakat hareketi ve ekstre |
| B06 | Tamir/servis fotoğrafı ve durum takibi | 25,35 | Emanet ürün yayınlanmaz; teslim kaydı |
| B07 | Has, nakit, banka kasaları | 24,34 | Her birim ayrı kapanır |
| B08 | Şube stok/hasılat ve transfer | 22,26,31 | Transit stok iki yerde sayılmaz |
| B09 | Ayarlı/has gram ve adet stok | 17,21 | Net gram ve gerçek milyem |
| B10 | Kasa masrafı/personel ödemeleri | 24,34 | Gider ve ters kayıt dengesi |
| B11 | Canlı altın, gümüş, döviz | 19,32 | Kaynak, zaman, stale kontrolü |
| B12 | Borç, alacak, emanet | 23,34 | Ayrı birim ve mülkiyet |
| B13 | Sınırsız şube ve kullanıcı | 10,29,31 | Lisans kotası yok, rol sınırı var |
| B14 | XML ve pazaryeri | 49,51 | Şema, stok, retry ve dedup |
| B15 | Has/milyem farkı | 17,22 | Sayım sapması ve onay |
| B16 | Has ciro ve TL/has kâr | 26 | İşlem anı ve yeniden değerleme ayrı |
| B17 | Karat, taş rengi/netliği, sertifika | 14,17,30 | Taş kütlesi metalden ayrılır |
| B18 | Etiket tasarımı/basımı | 37 | Uyumlu cihazda ölçülü çıktı |
| B19 | İndirim/düzeltme/silme yetkileri ve kayıt | 09,16,33 | Yetkisiz işlem reddi, ters kayıt |
| B20 | Toptancı has ve nakit hesabı | 23,34 | Hasla borç kapama |
| B21 | Açılış sayımı, onaylı açılış, gün sonu | 22,24,31,34 | Sayım farkında yetkili onayı |
| B22 | Hurda, rafineri, fire | 25,35 | Beklenen/ölçülen has mutabakatı |
| B23 | İşçilik ve fiyatlandırma | 18,20,32 | İşçilik saflığı değiştirmez |
| B24 | Sipariş/kargo ve kişiselleşen vitrin | 30,41,45 | Online stok ve sipariş tek kayıt |
| B25 | Yedek, offline, bulut senkron, destek | 36,38,60 | İmzalı EXE, tahsis ve restore |
| B26 | E-belge, Excel, rapor, mobil erişim | 26,49–50,54 | İşlev paritesi; satıcı yönetimi sadece Windows |

Mobil/web satıcı yönetimi BiSarraf'ta beyan edilir; bizim onaylı Windows-only kuralı nedeniyle bu erişim biçimini kopyalamayız. Müşteri mobil uygulaması 54/60. Kur sağlayıcısı adı veya reklamda belirtilen müşteri sayısı ticari kullanım/başarı kanıtı değildir. Kamu sayfası işlevlerinin tüm dahili alt ayrıntıları doğrulanmış değildir.

## Farklılaşma ve sektör genişletmeleri
R04–R09 sayesinde detaylandırılan ihtiyaçlar: tek işlemde alış/satış/takas ve çok birimli tahsilat; ayrı eski/yeni tarih sarrafiye; yerel şube yetkili sayım açılışı; TV/müşteri fiyat ekranı; ürün reçetesi/yarı mamul/fason mutabakatı; banka hareketi güvenli içe aktarım/eşleştirme; etiket/RFID/seri; personele ait prim/hakediş özel ERP alanında; sadakat ve izinli işlem bildirimleri. Hiçbiri fiziki satış komisyonu veya admin erişimi yaratmaz. Harici banka/e-belge/OCR kimlik gibi eklerin gerçek sağlayıcı/hukuk onayı gerekir.
Kendi üstünlük hedefimiz: ücretsiz gerçek Windows, zorunlu ortak yayın, artış korumalı online fiyat, özel ERP izolasyonu, güvenli destek ve dağıtık kurtarma. Üstünlük henüz gerçekleşmiş ürün iddiası değildir.
02 kapsam kabulü: ilgili rakip beyanları bağlayıcı; demo/uzman kanıtı kapanış şartı değil. Bkz. SECTOR-VALIDATION.md. 54/60 parite kanıtları ve 59/60 pilot sonuçları gereklidir.

## 12 Aralık genişletilmiş inceleme
COMPETITIVE-PARITY.md: P01–P25 kamuya açık rakip/çözüm referansı ve C01–C30 kabul grubu, önceki B01–B26'nın üstüne eklendi. Sarraf.io kendi Sarraf Çarşı entegrasyonunu anlatıyor; sarrafcarsi.com bu incelemede "Çok Yakında" gösteriyor; aktif pazaryeri olarak doğrulanmadı. Sarraf Piyasa B2B kısmi teklif ve fiyat kilidi ile ayrı rakip. BiKuyum bağımsız mağaza listesi sunuyor. SurplusGold açık sayfa B2C/B2B iddiaları ve paket içeriyor; sayaç değerleri gerçek hacim kanıtı değil. Üretim ve mevzuat odaklı rakipler ayrı grupta. Kamu araştırması tüm özel fonksiyonları veya Türkiye'deki tüm firmaları kapsama garantisi vermez. 02 rakip demo/uzman kapısı kaldırıldı.

## 02 ikinci tur kanıt
SECTOR-EVIDENCE.md E01–E12, D01–D10. Resmi MYK ve Ticaret Bakanlığı metinleri ile perakende, belge, şube yetki ve satış sonrası iş akışları ayrıştırıldı. BiSarraf kayıt gerektiren demo, M&L erişilemeyen eğitim kataloğu ve Sarraf.io harici entegrasyon yol haritası ayrı kayıt. Kamu kaynaklarının işlev beyanı bağımsız çalışırlık kanıtı değildir.

12 Aralık 2026 güncel karar: ilgili rakip beyanları bağlayıcı rekabetçi kapsam; 02 için rakip işlem/uzman kanıtı zorunlu değil. Kendi ürünümüzün gerçek testleri, pilot ve nihai kabul korunur. 95 madde ve 60 oturum sabit.
