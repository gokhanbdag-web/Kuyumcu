# 02/60 — ikinci tur kaynak ve iş akışı kanıtı
İnceleme: 2026-12-12. Kaynak düzeyi: resmi mesleki/mevzuat rehberi, üretici yayınladığı ekran açıklaması, eğitim kataloğu/başlığı, üretici işlev beyanı. Erişim durumu aşağıda. Video oynatımı, interaktif demo işlemi veya uzman görüşmesi yapılmadı. Resmi mesleki kaynak bir yazılım kabulü veya hukuki görüş yerine geçmez.

| ID | Kaynak / konum | Kanıt düzeyi ve sonuç | Bağlantı |
|---|---|---|---|
| E01 | BiSarraf resmi site, sistem turu ve demo/SSS | BEYAN: parçalı ödeme, varyant, personel raporu, offline; demo için ad ve telefonla kayıt gerekli; hesap oluşturulmadı | https://bisarraf.com/ |
| E02 | Sarraf.io resmi site, Gerçek ekranlar ve Pazaryerlerine tek panelden açılın | EKRAN AÇIKLAMASI: örnek verili yedi ekran; kasa birim ayrımı, ödeyen/satıcı bazlı banka-belge seçimi. Harici pazaryerleri açıkça yol haritası/önizleme; aktif kabul edilmez | https://sarraf.io/ |
| E03 | ADK resmi ürün sayfası, nasıl çalışır/hurda/ekranlar | BEYAN ve EKRAN AÇIKLAMASI: hurda kesinti, tamir teslim gram farkı, kapora has karşılığı ve fiyat sabitleme, yerel çalışma, izinli bildirim | https://adkyazilim.com/urunler/kuyumcu-programi |
| E04 | Diamags resmi ana sayfa, eğitim kataloğu/SSS | KATALOG ve BEYAN: tedarikçi girişi, e-belge bağlantısı, barkod, kullanıcı/admin eğitim başlıkları; kanala özel marj/yuvarlama, yalnız değişen ürün aktarımı ve kod eşleştirme | https://diamags.com/ |
| E05 | Diamags entegrasyon sayfası | BEYAN: entegrasyon sayfası erişilebilir; gerçek sağlayıcı işlemi denenmedi | https://diamags.com/pazaryeri-entegrasyonu |
| E06 | M&L eğitim kataloğu | ARAMA ÖZETİ: değerli taş stokları eğitim başlığı görüldü; tam katalog açılmadı, kapsam çıkarımı yapılmadı | https://mlakademi.com/training_videos.html |
| E07 | M&L Akademi video kaydı | BAŞLIK/AÇIKLAMA: stoktan işçilik girişi; video izlenmedi, ayrıntılı uygulama çıkarımı yok | https://www.youtube.com/watch?v=Xy0uVHQsF74 |
| E08 | M&L resmi program listesi | BEYAN: pırlanta üretimi ve sertifika, üretim reçetesi/hammadde ve rapor | https://www.mlakdeniz.com/programlar |
| E09 | MYK 21UY0441-4, 26.05.2021 rev00; İTO PDF s. basılı 8–13,16–17; PDF dizini 9,14,15,18,19 | RESMİ MESLEKİ REFERANS: mağaza organizasyonu, takı alım satımı, satış sonrası belge, taş sertifikası, ölçü/tadilat. PDF metni ve sayfa 15 görüntüsü incelendi | https://www.ito.org.tr/documents/21uy0441-4-rev-00-kuyumcu-perakende.pdf |
| E10 | MYK ilanı | RESMİ: ulusal yeterliliğin sektör komitesi ve yönetim kurulu onayı | https://www.myk.gov.tr/tr/haberler/meslek-standartlar-dairesi-bakanl/kuyumcu-perakende-seviye-4-ulusal-yeterlilii-yaynland |
| E11 | Ticaret Bakanlığı sektörel ticaret SSS, kuyum soruları 1–10 | RESMİ REHBER: işlenmiş altın perakendesi için yetki belgesi, şube ayrı; yalnız imalat/toptan ve yalnız perakende gümüş için bu yönetmelik bakımından istisna; KTBS başvurusu. Canlı öncesi güncel mevzuat ve hukuk onayı gerekir | https://risk.ticaret.gov.tr/ic-ticaret/sikca-sorulan-sorular/sektorel-ticaret |
| E12 | Terminal Gold ana sayfa | BEYAN: RFID, seri, stok durumları ve hızlı satış; eğitim ve yardım merkezi beyanı, oturum açılmış eğitim yok | https://terminal.gold/ |

## İşlevlere bağlanan yeni kabul ayrıntıları
Aşağıdaki maddeler yeni ürün iddiası değil, planlanmış özgün kabul ölçütüdür. C01–C30, B01–B26 ve W01–W21 korunur.
| ID | İhtiyaç ve beklenen test | Kaynak | Oturum |
|---|---|---|---|
| D01 | Şube/faaliyet türü bazında yetki belgesi kontrolü: işlenmiş altın perakendecisi, yalnız gümüş, yalnız imalat/toptan ayrımı; hukuk onaylı politika, belge yenileme/iptal, ilgili teklif yayını durur; yasal geçmiş erişimi korunur | E11 | 11,15,52,60 |
| D02 | Fiziki alım ve online müşteri satış sonrası ölçü, bakım, onarım, garanti ve ambalaj süreci; sertifika ile ürün bağlanır, tadilat emri ve teslim takip edilir | E09,E08 | 14,25,35,41,45,46 |
| D03 | Müşteriye hurda alım hesap özeti: ölçülen brüt, taş düşümü, saflık, kesinti gerekçesi, net has ve ödeme; kesinti gerçek saflığı değiştirmez | E03 | 17,25,33 |
| D04 | Kişiye özel sipariş kaporası: TL/has bakiyesi ve tarihli kur, sözleşmedeki fiyat kilidi, kalan tutar, iptal/iade; platform komisyonu yalnız platform siparişi | E03,E09 | 23,25,33,43–46 |
| D05 | Banka hareketlerini kişi/hesap ve belge türüne göre gruplayarak belge taslağı; belirsiz eşleşme insan onayı, mükerrer belge engeli; ayrı işlem ve belge kayıtları | E02 | 24,34,50 |
| D06 | Kanal bazlı bağımsız marj/yuvarlama, eski ilan barkod/SKU eşleştirme, yalnız değişen ürünlerin idempotent gönderimi; kendi pazarı artış koruması değişmez | E04,E05 | 20,49,51 |
| D07 | Veri geçişinde başlangıç bakiye, kategori/ayar/birim ve eski ürün kimlikleri; dry-run, eşleşme raporu, geri alma; kaynak izni | E01,E03,E04 | 49 |
| D08 | Eğitim merkezi görev bazlı modüller: ürün girişi, satış, stok, banka, etiket, e-belge ve yetki; sentetik eğitim alanı üretimden ayrılır, test siparişi gerçek yayına/satışa dönüşmez | E01,E04,E06,E07,E12 | 38,53 |
| D09 | Onaylı müşteri bakım ve sipariş bildirimleri; doğum günü/yıldönümü isteğe bağlı izin ve veri minimizasyonu, iptal edilebilir; fiziki CRM platform adminine kapalı | E03,E09 | 34,48 |
| D10 | Personel iş organizasyonu, mağaza açılış/kapanış görev listesi, kalite uygunsuzluğu ve çözüm kaydı; yazılım mesleki yeterlilik belgesi yerine geçmez | E09,E10 | 22,24,26,31,59 |

## Kanıt sınırı ve düzeltme
P03 Sarraf.io harici kanallarının mevcut olduğu varsayımı düzeltilir: resmi sayfa bu işlevleri yakın gelecek olarak sunar. P04 Sarraf Çarşı için önceki lansman belirsizliği korunur; bu tur tüketici sitesi yeniden test edilmedi. BiSarraf demo kayıt formu kişisel bilgi ister; kullanıcı adına kayıt yapılmadı. M&L tam eğitim kataloğu erişilemedi, Diamags tedarikçi blog yazısı açılamadı; erişilebilir katalog/metin ile yetinildi. Eğitim başlığı video izlenmiş anlamına gelmez.
Güncel kullanıcı kararı: rakip demo/uzman kanıtı isteğe bağlı; W/C/D kapsamı korunur ve kendi ürünümüz gerçek test/pilot ile doğrulanır. 02 kapsam kabulü + head CI sonrası 03 geçişi.

## 12 Aralık 2026 — güncel bağlayıcı karar
2026-12-12 — bağlayıcı kullanıcı kararı: Rakiplerin beyan ettiği ilgili, proje anayasasıyla uyumlu işlevler, gerçekten çalışıp çalışmadıklarından bağımsız olarak Kuyumcu rekabetçi gereksinimidir. Rakip demo/uzman kanıtı 02 kapanış şartı değildir; kaynak beyanı gerçek işlem kanıtı olarak etiketlenmez. Kendi ürünümüzün gerçek testleri, hukuk/sağlayıcı/cihaz doğrulaması, 59 pilot ve 60 nihai kabul aynen zorunlu. W01–W21, B01–B26, C01–C30, D01–D10, V01–V08 (95 madde), K01–K14, F01–F27, KI01–KI10, UH01–UH16, UX01–UX08 ve 60 oturum korunur. Kuyumcu penceresi yalnız Kuyumcu yazar; KodPazar/Hub/SDK/adapter geliştirmesi yalnız ayrı KodPazar penceresinde, burada salt okunur. 02 kapsam kabulü tamam; resmi kapanış bu değişikliğin head Push/PR CI 2/2 sonucuna bağlı; 03 marka görsel onayı bekler.
