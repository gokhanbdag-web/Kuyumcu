# Kuyumculuk iş akışları ve kabul senaryoları — 02/60
Kamu kaynakları R01–R12, COMPETITOR-ANALYSIS. Aşağıdakiler özgün yazılım gereksinimi ve sentetik örnektir; kendi yazılımımızın gerçek test ve 59 pilot doğrulamasını bekler; rakip demo/uzman doğrulaması 02 için zorunlu değil. Fiyatlar örnek, piyasa verisi değil. Özel işlem ayrıntıları ERP alanından çıkmaz.

| ID | İş akışı / beklenen davranış | Oturum |
|---|---|---|
| W01 | Açılış: önceki kapanış, yetkili şube/kasa, fiziki sayım, fark gerekçesi ve yönetici onayı; fark düzeltilmeden normal satış açılmaz. Acil istisna ancak onaylı politika, audit. | 22,24,31 |
| W02 | Toptancıdan ürün: mülkiyet, fatura/cari birimi, lot/seri, ayar/milyem, brüt/taş/net ağırlık, alış işçiliği, etiketi; foto/katalog uygunluğu sonrası otomatik yayın ve aktif POS. Eksik ürün taslakta. | 14,15,21,30 |
| W03 | Sarrafiye: ziynet ve sikke, tür/nominal ağırlık, yeni/eski tarih, adet, gerçek ölçüm/tolerans, alış-satış makası ayrı. Sikke ve ziynet aynı SKU olmaz; rafineri külçesi ayrı ürün. | 13,17,30 |
| W04 | Takı/taş: tekil stok, taş ağırlığı karat/gram, sertifika ve saflık ayrı. İşçilik milyemi satış hesabıdır, gerçek has değildir; kaplama/taş bilgisi doğru. | 17,18,30 |
| W05 | POS: yayınlı uygun ürün seç, bağımsız satıcı fiyatı, yetkili indirim, stok atomik, karma ödeme; stok/cari/kasa/rapor aynı işleme bağlı. Platform yalnız stok projeksiyonu görür; komisyon 0. | 21,24,33 |
| W06 | Hurda alış/takas: ayrı alış ve satış kalemi, tartım/ayar/has, kesinti/fire nedeni, has/ziynet/TL ödeme ve net kalan, tek işlem kimliği; her iki yön doğru ledger; hurda otomatik yayımlanmaz. | 23,25,33 |
| W07 | Cari: TL, döviz, has altın, has gümüş ayrı; kısmi kapama ve birimler arası dönüşüm yetkili kur snapshot ile; bakiyeler kör netleştirilmez. | 23,34 |
| W08 | Emanet: sahibi, teslim alındığı andaki ürün foto/ölçüm, miktar, hareket, makbuz, kısmi iade ve teslim yetkisi. Satışa açık stok değil. | 23,34 |
| W09 | Rafineri: hurda lotu, beklenen has, dış işlem teslimi, ölçülen has, fire/fark, hizmet bedeli, cari ve stok mutabakatı; fark onayı. | 25,35 |
| W10 | Atölye: tamir veya üretim emri, müşteri emanet ayrı; reçete, hammadde/yarı mamul, taş ve fason teslim, fire, dönüş, maliyet, teslim belgesi. Yeni mamul onay/yayın sonrası POS. | 25,35 |
| W11 | Şubeler arası transfer: çıkış, transit, kabul, miktar/fark; online uygunluk anında güncellenir; aynı seri iki şubede yok. | 22,31 |
| W12 | Kasa/banka: çoklu kasa, nakit/döviz/has; banka dosyası/izinli API hareket eşleştirme önerisi, çift kayıt engeli, manuel onay; hatalı kayıt ters işlem. | 24,34,50 |
| W13 | Gün sonu: fiziki sayım, kasa birim bazlı, cari ve stok mutabakatı, personel performansı/prim, has/TL rapor; platform raporuna yalnız online işlemler. | 24,26,34 |
| W14 | Online: yayınlı ürün rezervasyonu, fiyat snapshot, ödeme sağlayıcı doğrulama, sipariş, paket, teslim/iade, komisyon, hakediş; fiziki POS ile yarışta tek kazanım. | 43–46 |
| W15 | Offline: yalnız önceden yayınlı, ayrı tahsisli ve geçerli süreli yetki; yeni ürün taslak; bağlantı sonrası idempotent olay/mutabakat. Tahsis onaysız yeniden satılmaz. | 36 |
| W16 | Veri aktarım: kaynak dosya, mapping, dry-run, duplikasyon, cari açılış ve gram/has toplamı, onay, geri alınabilir batch; eski barkod korunur. | 49 |
| W17 | Kur ekranı: gerçek kaynak, alış/satış ve zaman, TV/müşteri ekranı; gösterge ile ürünün korumalı satış fiyatı farklı olabilir; manuel düşürme yeni referans. | 19,20,32,37 |
| W18 | Destek/kurtarma: yerel izin, süreli destek, şüpheli sync durdurma, temiz sunucu, doğrulanmış kayıtlar, ödeme/stok mutabakatı. | 36,38,56,60 |
| W19 | E-belge: uygun belge türü, ürün vergi matrahı ve işçilik, onaylı entegratör, mükerrer belge önleme, iptal/iade ve arşiv; fiziksel belge içeriği özel. | 50 |
| W20 | Müşteri sadakati, özel teklif ve sipariş bildirimi: izin/tercih, kanal ayrımı, iletişim filtreleri ve veri minimizasyonu. | 34,42,47,48 |
| W21 | Cihaz: terazi ölçüm birimi ve kalibrasyon durumu, etiket/seri, RFID sayım, fiş, müşteri ekranı; manuel giriş ve cihaz kesintisi güvenli. | 37,59 |

## Hesap örnekleri / doğrulama verisi (test taslağı)
- V01: 10 g net × 916/1000 = 9,16 g has; 50 milyem işçilik = 0,50 g has eşdeğer; 6000 TL/g has varsayımıyla 54.960 + 3.000 = 57.960 TL. Gerçek saflık 916 kalır.
- V02: 1 karat taş = 0,2 g; brüt 10,5 g ve 2,5 ct taş (başka metal dışı yok) -> 10 g metal. Taş ve metal değerleri ayrı.
- V03: Darphane nominal örnek: ziynet çeyrek 1,754 g, sikke çeyrek 1,804 g; ziynet birlik 7,016 g, sikke birlik 7,216 g, 916,6 milyem. Ürün grubu, nominal/ölçülen ağırlık ve basım yılı ayrı. Tam resmi katalog 13/60'da kaynaktan doğrulanır.
- V04: 12 g × 585/1000 = 7,02 g has; rafineriden 6,95 g has eşdeğer dönüş örneğinde 0,07 g fark ayrı kayda ve onaya gider; her fark otomatik fire sayılmaz.
- V05: örnek yeni ürün 60.000 TL, eski ürün alış 20.000 TL, kart 25.000 TL, nakit 15.000 TL -> kalan 0; alış ve satış ayrı kayıt, net ödeme 40.000 TL. Fiziki komisyon 0. Vergi/fiş yöntemi 50/60 hukuk/mali müşavir doğrulaması.
- V06: kur referansı 6000 -> 6200 -> 5900 -> 6100 -> 6300; aynı formülde korumalı satış fiyatı 6200 altındaki geri yükselişte artmaz. Manuel yeni referans ayrı.
- V07: satılabilir 2 tekil ürün, biri offline cihaz tahsisli, online kullanılabilir 1. Online ve fiziksel satış aynı son seri için eşzamanlı istekte yalnız biri başarılı; expiry sonrasında tahsis mutabakat olmadan geri açılmaz.
- V08: 5 g has borç ve 1000 TL borç iki ayrı bakiye; 2 g has ödeme sonrası 3 g has ve 1000 TL kalır. Kurla dönüştürme açık onay.
Bu örnekler belge incelemesidir; çalışan PHP/C# testlerinin sonucu değildir. 06 makine sözleşmesi, 17–26 golden vectors, 59 uzman mutabakatı.

12 Aralık 2026 güncel karar: ilgili rakip beyanları bağlayıcı rekabetçi kapsam; 02 için rakip işlem/uzman kanıtı zorunlu değil. Kendi ürünümüzün gerçek testleri, pilot ve nihai kabul korunur. 95 madde ve 60 oturum sabit.
