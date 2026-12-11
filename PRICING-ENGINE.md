# Fiyatlandırma
Her satıcının bağımsız işçilik/marj/minimum fiyat, referans alış/satış kuru, fiyat güncelleme eşiği, kategori/ürün kuralı. Otomatik yeniden hesaplama yalnız yükseliş yönünde: aktif fiyat max(önceki korumalı fiyat, geçerli yeni formül sonucu); eski zirve altındaki geri yükseliş yeniden eklenmez. Manuel düşürme yetkili işlem olarak yeni referans başlatır. Değişiklik geçmişi, minimum net marj, komisyon, geçerli vergi, sipariş fiyat snapshot; fiyat sabitleme süreli, ödeme öncesi stok/kur yeniden doğrulanır.
TCMB gösterge döviz kurları iş günü 15:30 günlük ilan edilir; canlı fiziki altın/gümüş alış-satışı değildir. Kaynak: https://www.tcmb.gov.tr/wps/wcm/connect/TR/TCMB%20TR/Main%20Menu/Temel%20Faaliyetler/Doviz%20Efektif/Doviz%20ve%20Efektif%20Piyasalari/Gosterge%20Niteligindeki%20Kurlar
Kaynak adapter, birim/saﬂık, timestamp, outlier, freshness, yedek sağlayıcı, piyasa kapalı kuralları ve geçersiz veride satış durdurma. Ticari kullanım hakkı ve gerçek fiyat kaynağı doğrulanır; sahte canlı fiyat yok. Kupon minimum kârı ihlal etmez. Fiyat rekabeti satıcıya ait.

## 02 veri ve ekran ayrımı
Kaynak R12 resmi TCMB gösterge kuru iş günü günlüktür; anlık maden kaynağı seçimi 19/60. Sarrafiye türü ve tarihi, metal saflığı, alış/satış makası ve fiyat referansı ayrı. Mağaza TV/müşteri fiyat ekranı gerçek alış/satış referansını ve zamanını gösterir; korumalı ürün satış fiyatıyla karıştırılmaz. V06 düşüş/geri yükseliş örneği zorunlu test. Otomatik düşürme yok.

## Kanal ve kapora
D04,D06: sözleşmeli özel sipariş kaporası ve fiyat kilidi tarihli kur ve ayrı ödeme hareketi; kalan tutar ve iptal/iade mutabakatı. Harici kanalda izinli bağımsız marj/yuvarlama, SKU/barkod mapping ve değişiklik bazlı gönderim; kendi pazaryerinde otomatik düşüş yok. Kanal bağımsız fiyat ve satış koruması çelişirse mevcut anayasa üstün.
