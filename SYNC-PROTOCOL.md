# Senkronizasyon ve yayın sözleşmesi taslağı
Sunucu kayıt kaynağı; her cihazın UUID, tenant/branch, monoton sıra, unique event id, base version, schema version, timestamp, payload hash ve authenticated signature/proof. Transactional outbox/inbox ve dedup; retry/backoff, idempotent ack, cursor, karantina; para/stokta last-write-wins yok. Yerel append-only operasyon günlüğü, ayrı snapshot ve yedek.
Online stok = uygun fiziksel miktar - online rezervasyon - çevrimdışı tahsis - diğer ayrılan miktar. Atomik tahsis; aynı tekil seri birden fazla cihaza verilmez. Online sipariş ile fiziki satış yarışında bir işlem kazanır. Offline hak kısa süreli; yalnız önceden yayınlı tahsisli ürün; taslak yeni ürün yayınlanmaz. Sunucu yetki iptalinin offline gecikmesi, lease süresi ve yeniden bağlantıda çakışma politikası test edilir; tahsis otomatik tekrar satışa açılmadan mutabakat. İzinli kanallarda fiyat snapshot ve güvenli stale-data kontrol.
Yayın state machine: draft -> validation -> published/active -> suspended/withdrawn; aktive olmadan POS satışı yok; satış dışı emanet/tamir/hammadde ayrı. Yayın kaldırma, stok ve POS yetkisi transaction. Müşteri hakları ve geçmiş kayıt erişimi korunur.
Kurtarma modu: normal sync durur, yerel kayıtlar korunur; güvenilir ayrı imzalı kurtarma bildirisi, doğrulanmış temiz sunucu, kayıp event karşılaştırma, duplicate/conflict karantina, tenant izolasyonu; ödeme/stock mutabakatı öncesi satış açılmaz.

## Dış kanallar
Ayrık external channel allocation, total allocations <= available physical stock; provider projection tek otorite değil. Versioned allocation ve sipariş/line/event id, atomik tüketim, dedup ve cancellation/return mutabakatı. Kesintide dış tahsis kilitli kalır; remote listing kapanma teyidi ve bekleyen sipariş mutabakatı olmadan geri açma yok. İç işlemler sadece ayrılmış stokla sürer. KodPazar mevcut stock motorunun çift düşüm yaratmaması UH07–UH08 kabul şartı.

## 06/60 teknik sözleşme adayı
contracts/06-STOCK.md. Önceki gereksinimler aynen yürürlükte. 06 aday tasarım ve izole prototip kanıtı; gerçek Windows çalıştırma/kurulum, MariaDB yarış, mimari inceleme ve kullanıcı kabulü açık. Üretim 07 öncesi yok; gerçek sağlayıcı, pilot, pentest ve nihai test şartları korunur.

## EKOSİSTEM-01 — güncel rota
[Bağlayıcı ortak karar](ECOSYSTEM-DECISION.md) tüm çelişkili eski yönlendirme hükümlerinden üstündür. Kendi ve harici pazaryeri ERP senkronizasyonu yalnız KodPazar üzerinden; bağımsız ERP iş hizmetleri ve web pazaryeri korunur. Gerçek yeni rota henüz doğrulanmadı.
