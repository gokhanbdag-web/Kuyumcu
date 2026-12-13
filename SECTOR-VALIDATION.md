# 02/60 rekabetçi kapsam kabulü ve isteğe bağlı dış doğrulama protokolü
Durum: kapsam kabulü tamam, resmi kapanış head CI koşuluna bağlı. İnternet araştırması tamamlanan bölüm, izinli gerçek demo veya uzman görüşmesi gerçekleşmedi. Kullanıcı hesabı oluşturulmadı, rakiple iletişime geçilmedi, gerçek müşteri kaydı alınmadı. Gerçek sektör onayı uydurulmaz.

## Yöntem
İsteğe bağlı rakip demo/uzman incelemesinde W01–W21 senaryoları kullanılabilir; 02 için zorunlu değildir. Önerilen örneklem (nihai pilot yerine geçmez): perakende sarrafiye, takı/pırlanta, hurda/rafineri ve çok şubeli işletme; bir mali müşavirden belge/özel matrah doğrulaması. Kişi/işletme ticari verisi public GitHub'a yazılmaz. Demo için izinli sentetik veri kullanılır; rakip kodu ve UI kopyalanmaz.
Her senaryo için tarih, kaynak türü, anonim rol, girdi (sentetik veya anonimleştirilmiş), beklenen hesap, gözlenen davranış, fark, kabul/ret, karar sahibi, özel kanıt referansı (sır yok). Özellik yalnız beyan ise BEYAN; demo gözlemi varsa GÖZLENDİ; uzman doğruladıysa UZMAN ONAYI. Bunlar üretim testi değildir.

## Kontrol soruları
1. Açılış/kapanış: hangi stok ve kasa birimleri sayılır, onay kimde, fark nasıl ele alınır?
2. Ürün: ziynet/sikke/eski-yeni/rafineri ayrımı, net gram, taş, ayar ve gerçek milyem, lot/seri, tolerans, alış/satış işçiliği.
3. Has ve fiyat: satıcı referans kaynağı, alış-satış makası, yüzde/milyem/gram işçilik ve marj, yuvarlama, hafta sonu.
4. Satış/takas: karma ödeme (has/ziynet/TL/döviz/kart), kısmi veresiye, iade, belge; online fiyat koruması.
5. Cari/emanet: birim ayrı bakiyeler, borç kapatma, fiziksel sahiplik, teslim yetkisi.
6. Rafineri/atölye: reçete, fason, fire, has farkı, müşteri tamiri, iş emri.
7. Şube/POS: transfer, offline, son ürün yarışları, cihaz modelleri, kesintide güvenli davranış.
8. Banka/e-belge: hareket eşleştirme, özel matrah, entegratör, muhasebe, veri koruma.
9. Pazaryeri: zorunlu yayın ve gerçek stok uygunluğu, ürün fotoğrafı, teslim/komisyon; hukuki uygunluk açık.
10. Veri aktarımı, rapor, izinli destek ve felaket kurtarma; gerçek kasa/müşteri kaydı paylaşımı zorunlu değil.

02 kapısı: rakip kaynak matrisi + ilgili beyanların bağlayıcı kapsam kabulü + gereksinimlerin mevcut oturumlara eşleştirilmesi + head Push/PR CI. Gerçek rakip demo/uzman kanıtı zorunlu değil. 03 görsel kabulü ayrı; 60 sabit.

## 12 Aralık ikinci tur
SECTOR-EVIDENCE E01–E12 kamu kaynakları, D01–D10 kabul senaryoları; SECTOR-REVIEW-FORM boş tutanak. Resmi MYK yeterliliği, yetki belgesi SSS, erişilebilir rakip ekran açıklaması/eğitim başlıkları okundu. Gerçek demo/uzman görüşmesi yapılmadı. Formun anonim rol ve kanıt alanlarını izinli görüşme/demo sonrası doldur. Bu ikinci tur tarihsel kayıttır; güncel 02 kapısı yukarıda. D01–D10 ilgili W/C kapsamına bağlanır. Kullanıcı adına üçüncü taraf hesap/başvuru yapılmaz.

## 12 Aralık 2026 — güncel bağlayıcı karar
2026-12-12 — bağlayıcı kullanıcı kararı: Rakiplerin beyan ettiği ilgili, proje anayasasıyla uyumlu işlevler, gerçekten çalışıp çalışmadıklarından bağımsız olarak Kuyumcu rekabetçi gereksinimidir. Rakip demo/uzman kanıtı 02 kapanış şartı değildir; kaynak beyanı gerçek işlem kanıtı olarak etiketlenmez. Kendi ürünümüzün gerçek testleri, hukuk/sağlayıcı/cihaz doğrulaması, 59 pilot ve 60 nihai kabul aynen zorunlu. W01–W21, B01–B26, C01–C30, D01–D10, V01–V08 (95 madde), K01–K14, F01–F27, KI01–KI10, UH01–UH16, UX01–UX08 ve 60 oturum korunur. Kuyumcu penceresi yalnız Kuyumcu yazar; KodPazar/Hub/SDK/adapter geliştirmesi yalnız ayrı KodPazar penceresinde, burada salt okunur. 02 kapsam kabulü tamam; resmi kapanış bu değişikliğin head Push/PR CI 2/2 sonucuna bağlı; 03 marka görsel onayı bekler.
