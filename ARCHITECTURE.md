# Mimari taslak — 06/60 kabul bekliyor
Modüler monorepo: server/ (PHP domain/application/infrastructure), marketplace/, admin/, desktop/ (ERP ve POS), device-sdk/, installer/, updater/, contracts/, database/, tests/, docs/. Ortak domain sözleşmeleri; ayrı web giriş noktaları. Merkezi MariaDB doğrulanmış kayıt kaynağı. Windows doğrudan DB'ye bağlanmaz; HTTPS API, kullanıcı ve cihaz doğrulaması; embedded SQLite yerel önbellek/işlem günlüğü.
Özel ERP ve marketplace ayrı schema/servis/veritabanı rolleri; sadece teklif kimliği, yayın durumu, satılabilir miktar, fiyat, gerekli ürün alanı ortak projeksiyon. Stok değişiklikleri ve outbox aynı transaction; arama/önbellek türetilmiş. Ödeme ve komisyon sadece platform order ledger ile. Finansal kritik işlerde kesin ondalık, sürümlü kurallar.
Stok tahsisi offline cihazlar için ayrık; online kapasiteden atomik düşülür; yetki süresi bitince çevrimdışı satış kapanır. Yeniden bağlanma mutabakatı olmadan rezervasyon tekrar online açılmaz. Merkezi iptalin offline istemciye anında ulaşamayacağı kabul edilir.
Destek ve güncelleme imza güven kökleri pazaryeri dışında. Güvenli kurtarma, bağımsız yedek, telemetride veri minimizasyonu. Detaylı ERD, OpenAPI makine sözleşmesi, Windows/kurulum ve eşzamanlı stok prototipi 06/60 kapanış öncesi gerçek kanıtla. Altyapı ölçek hedefi: 50k firma, 1m müşteri, 5m ürün, 25k eşzamanlı ziyaret, 500 ödeme, 1m teklif fiyat güncelleme; test edilmemiş hedef.

## Evrensel entegrasyon merkezi
KODPAZAR-INTEGRATION KI01–KI10: Windows ↔ yetkili ERP API ↔ KodPazar gateway ↔ kendi veya harici bağımsız pazaryeri. Ayrı DB ve güven sınırları; Kuyumcu authoritative stok ve domain, KodPazar provider projection/worker. Harici kanal tahsisleri doğrulanmadan geri açılmaz. Merkezi UI yalnız yetkili entegrasyon verisi; özel ERP erişimi yok. 06'da kontrat prototipi ve KodPazar UH01–UH16 ile uyum; doğrudan SQL yok.

## 06/60 teknik sözleşme adayı
contracts/06-ARCHITECTURE.md. Önceki gereksinimler aynen yürürlükte. 06 aday tasarım ve izole prototip kanıtı; gerçek Windows çalıştırma/kurulum, MariaDB yarış, mimari inceleme ve kullanıcı kabulü açık. Üretim 07 öncesi yok; gerçek sağlayıcı, pilot, pentest ve nihai test şartları korunur.

## EKOSİSTEM-01 — güncel rota
[Bağlayıcı ortak karar](ECOSYSTEM-DECISION.md) tüm çelişkili eski yönlendirme hükümlerinden üstündür. Kendi ve harici pazaryeri ERP senkronizasyonu yalnız KodPazar üzerinden; bağımsız ERP iş hizmetleri ve web pazaryeri korunur. Gerçek yeni rota henüz doğrulanmadı.
