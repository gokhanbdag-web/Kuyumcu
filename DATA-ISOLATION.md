# Veri izolasyonu
Ayrı ERP özel ve marketplace veri alanları, servis kimlikleri, minimum DB izinleri, endpoint authorization, tenant/branch filtreleri, cache key/queue namespace, medya ve rapor erişimi. Fiziki satış, müşteri, maliyet, ciro, kasa/cari/emanet/atölye ve personel ayrıntısı süper admin ekranı/API/export/log/arama/telemetriye girmez. Marketplace yalnız satılabilir stok, yayın, gerekli ürün özellikleri, online fiyat ve kendi sipariş/hakedişini görür.
Ayrıcalıklı altyapı erişimi teknik zorunlulukta sınırlı, denetimli, yetkili ve gerekçeli; admin UI erişimiyle aynı değildir. KVKK saklama/silme, veri dışa aktarımı, destek onayı, şifreleme ve backup ayrımı. Fiziki satışlar üzerinde komisyon tetiklenemez; sadece doğrulanmış marketplace order_id ve sağlayıcı ödeme kaydı. Test: çapraz firma/şube/rol, IDOR, cache, worker, arama, log/export, destek, restore.

## 02 ek denetim
Özel banka hareketleri, kimlik/emanet/tamir kayıtları, müşteri sadakat geçmişi, personel primleri, üretim reçetesi, tedarikçi ve rafineri hesapları özel ERP'de kalır. Fiziki satışı online satış olarak etiketlemek istemci tercihi değildir; platform komisyonu sunucu order/payment kanıtı gerektirir. Teknik destek export ve telemetri bu ayrımı ihlal edemez.

## KodPazar güven sınırı
App/tenant/connection kapsamı ve ayrı DB, servis kimliği, kullanıcı delegasyonu. Dış siparişin ifası için asgari gerekli alan; fiziksel müşteri/cari/kasa/banka/emanet/maliyet ve özel işlem raporları KodPazar'a veya marketplace admin'e aktarılmaz. KodPazar merkezi ekranı yalnız açıkça yetkilendirilmiş entegrasyon verisi. Provider sırları sadece KodPazar vault, Kuyumcu log/DB/SQLite/export yok. KI01–KI10.
