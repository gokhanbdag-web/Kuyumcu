# Özellik kabul matrisi — başlangıç
Durumlar: PLANLANDI / GELİŞTİRİLİYOR / TEST BEKLİYOR / DOĞRULANDI. Şu anda hiçbir üretim işlevi doğrulanmadı. Alt gereksinimler bağlı şartnamelerde, oturum bazlı izlenebilir ID ile genişletilecek; tamamlandı demek için gerçek test kanıtı.
| ID | Alan | Oturum | Durum |
|---|---|---|---|
| F01 | Kimlik, rol, şube, cihaz, doğrulama | 07–12 | PLANLANDI |
| F02 | Katalog, varyasyon, sertifika, medya, zorunlu yayın | 13–15 | PLANLANDI |
| F03 | Admin, CMS, queue, audit, gözlem | 16,39 | PLANLANDI |
| F04 | Has/milyem/ayar/karat, işçilik, ondalık | 17–18 | PLANLANDI |
| F05 | Canlı kur, yükseliş koruması | 19–20 | PLANLANDI |
| F06 | Ortak stok, transfer, sayım, atomik tahsis | 21–22 | PLANLANDI |
| F07 | Cari/emanet/kasa/banka/masraf | 23–24 | PLANLANDI |
| F08 | Hurda/takas/rafineri/atölye | 25 | PLANLANDI |
| F09 | Has ve TL rapor, özel veri izolasyonu | 26 | PLANLANDI |
| F10 | Windows ERP/POS, offline ve cihazlar | 27–37 | PLANLANDI |
| F11 | İmzalı EXE, updater, destek ve teşhis | 38 | PLANLANDI |
| F12 | Premium web, arama, ürün, vitrin, müşteri | 39–42 | PLANLANDI |
| F13 | Sepet, checkout, ödeme, hakediş | 43–44 | PLANLANDI |
| F14 | Sipariş, kargo, teslim, iade ve uyuşmazlık | 45–46 | PLANLANDI |
| F15 | Anti-bypass, mesaj ve teklif | 47 | PLANLANDI |
| F16 | Kampanya, SEO/GEO, bildirim | 48 | PLANLANDI |
| F17 | Import/export, e-belge, harici SDK | 49–51 | PLANLANDI |
| F18 | B2B, AI, eğitim, müşteri mobil | 52–54 | PLANLANDI |
| F19 | Güvenlik, performans, görsel, pilot, dağıtık kurtarma | 55–60 | PLANLANDI |
Ayrıntı: ERP-SPECIFICATION, MARKETPLACE-SPECIFICATION, DESKTOP-SPECIFICATION, SECURITY, SYNC-PROTOCOL, DATA-ISOLATION, ANTI-BYPASS, DISASTER-RECOVERY. İptal edilenler: web Partner, yıldızlama, lokasyon keşfi, bağımsız ERP satış, PostgreSQL, Redis zorunluluğu.
