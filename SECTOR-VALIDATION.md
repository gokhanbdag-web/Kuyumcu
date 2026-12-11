# 02/60 dış doğrulama ve demo kabul protokolü
Durum: AÇIK. İnternet araştırması tamamlanan bölüm, izinli gerçek demo veya uzman görüşmesi gerçekleşmedi. Kullanıcı hesabı oluşturulmadı, rakiple iletişime geçilmedi, gerçek müşteri kaydı alınmadı. Gerçek sektör onayı uydurulmaz.

## Yöntem
En az bir gerçek sektör uzmanı/kuyumcu veya izinli demo üzerinden W01–W21 senaryolarının doğrulanması. Önerilen örneklem (nihai pilot yerine geçmez): perakende sarrafiye, takı/pırlanta, hurda/rafineri ve çok şubeli işletme; bir mali müşavirden belge/özel matrah doğrulaması. Kişi/işletme ticari verisi public GitHub'a yazılmaz. Demo için izinli sentetik veri kullanılır; rakip kodu ve UI kopyalanmaz.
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

02 kapısı: rakip kaynak matrisi mevcut + izinli demo/uzman iş akışı kanıtı + farklılıkların şartnameye işlenmesi + head CI. Dış kanıt olmadan tamamlandı denmez. 03'e resmi geçiş yok; mevcut tasarım brief korunur. 60 oturum sabit, açık iş 02 numarası altında devam eder.

## 12 Aralık ikinci tur
SECTOR-EVIDENCE E01–E12 kamu kaynakları, D01–D10 kabul senaryoları; SECTOR-REVIEW-FORM boş tutanak. Resmi MYK yeterliliği, yetki belgesi SSS, erişilebilir rakip ekran açıklaması/eğitim başlıkları okundu. Gerçek demo/uzman görüşmesi yapılmadı. Formun anonim rol ve kanıt alanlarını izinli görüşme/demo sonrası doldur. Mevcut 02 kapısı değiştirilmedi. D01–D10 ilgili W/C kapsamına bağlanır. Kullanıcı adına üçüncü taraf hesap/başvuru yapılmaz.
