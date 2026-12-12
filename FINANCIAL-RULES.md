# Finansal hesaplama sözleşmesi taslağı
Net metal = brüt - taş ve metal dışı ağırlık (birimler açık); has = net gram × doğrulanmış milyem / 1000. Teorik ayar ile ticari saflık ayrı; 14K teorik 583,333… ve yaygın 585 aynı şey değildir. İşçilik milyemi saflığı değiştirmez. Örnek 10g, 916 milyem, 50 işçilik milyemi, varsayımsal has 6000 TL/gr: has 9,16g, maden 54960 TL, işçilik 3000 TL, toplam 57960 TL (ek/vergi hariç).
İşçilik: milyem, TL/gr, sabit TL, baz değer yüzdesi, has gram, döviz, karma ve yetkili kurallı kategori/üretici şablonu (keyfi kod yok). Taş/sertifika/ambalaj/kargo/vergi ayrı. Maliyet bazlı markup ve satış marjı ayrımı. Satış tutarı üzerinden oran r için net hedef/(1-r) yalnız doğru tanımlı kesintilerde; vergi ve ödeme ayrı doğrulanır.
TL, döviz, metal cari ayrı birimler; kur kaynağı/zamanı, satış anı snapshot, alış/satış makası, fire ve saflık. Çift taraflı kayıt, reversals, tutarlı yuvarlama; PHP/C# ortak golden vectors ve sınır testleri. Fiziki/harici satışta platform komisyonu daima 0; online ödeme sağlayıcı mutabakatı olmadan hakediş yok. Vergi ve ürün/taksit/cayma kuralları uzman doğrulaması bekler.

## 02 örnekleri ve sınırlar
JEWELRY-WORKFLOWS V01–V08: karat kütlesi dönüşümü (1 ct = 0,2 g), nominal sarrafiye ile ölçülen gram ayrı, alış/satış/takas kalemleri ve has/ziynet ödeme ayrı kayıt, rafineri farkı gerekçeli, birim bazlı borç bakiyeleri. Has bazlı ciro, gerçekleşmiş kâr, yeniden değerleme ve personel primleri ayrı rapor. Özel matrah ve belge türü sabit varsayılmaz; yürürlükteki mevzuat, mali müşavir ve gerçek entegratör 50/60 öncesi doğrulanır. Sentetik hesap örneği test sonucu değildir.

## D03–D05
Hurda alımında gerçek net metal/has ile ticari kesinti ve ödenecek değer ayrı, müşteriye hesap özeti. Sipariş kapora TL veya has eşdeğeri zaman damgalı kur ve sözleşmeye göre; has eşdeğeri otomatik mülkiyet devri veya platform saklama değildir. Banka hareketi-belge gruplama ve mükerrer engelleme, belirsiz eşleşme onayı. Yasal belge/vergiler uzman ve entegratör doğrulamasına tabi.

## 06/60 teknik sözleşme adayı
contracts/06-FINANCE.md. Önceki gereksinimler aynen yürürlükte. 06 aday tasarım ve izole prototip kanıtı; gerçek Windows çalıştırma/kurulum, MariaDB yarış, mimari inceleme ve kullanıcı kabulü açık. Üretim 07 öncesi yok; gerçek sağlayıcı, pilot, pentest ve nihai test şartları korunur.
