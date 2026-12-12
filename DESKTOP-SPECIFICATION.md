# Windows şartnamesi
Gerçek WPF/XAML masaüstü ERP/POS; webview sarmalayıcı değil. MVVM ve modüler ekranlar, klavye kısayolları, yoğun tablolarda sanallaştırma, Türkçe, DPI/multi-monitor/erişilebilirlik. Aynı imzalı self-contained x64 paket, .NET ve SQLite dahil; ilk çalıştırmada şifreli yerel DB; ekstra indirme/port/API anahtarı/DB şifresi yok. Kullanıcı giriş ve cihaz kaydı, rol/şube seçimi; ilk internet zorunlu. API endpoint güvenilir yapılandırmada, sır gömülmez.
Otomatik güncelleme ayrı imza anahtarı, signed manifest/hash, rollback ve aktif işlem sırasında kesinti yok; imzalı asgari sürüm politikası. Windows güvenli sır depolama, encryption key lifecycle ve yerel yedek. Çevrimdışı süreli yetki ve tahsis; yeni yayın yok, taslak mümkün. Cihaz iptalinde online yetki kapanır, offline risk süreli sınırlanır.
Güvenli destek: ERP içi teşhis, kullanıcı onaylı yalnız ERP ekranı varsayılan, ayrı açık onayla geçici masaüstü; ayrı destek güven alanı, süreli oturum, görünür, yerel kesme. Genel kabuk, kalıcı agent arka kapısı, toplu komut veya yönetici yükseltme yok. Bilinen ve denetlenmiş protokol seçimi 06.
Gerçek Windows CI build, kurulum/upgrade/uninstall/reinstall/offline test; gerçek cihaz ve mali cihaz onayı 37/50/59. Windows ve PHP golden vectors eşit.

## KodPazar
Windows'ta Entegrasyonlar: capability keşif, dinamik ve maskeli sağlayıcı kimlik formu, OAuth izin akışı, bağlantı test/durum/iptal, mapping, ürün ve sipariş/kargo/iade, kuyruk/uyarı ve mutabakat. KodPazar paneline gitmek veya ikinci uygulama kurmak yok. Sağlayıcı sırları SQLite, log ve export'ta kalıcı olmaz. Gerçek servis API'si 06/12/51; UI tasarımı 05 ve 27–38.

## Sektör bazlı dinamik entegrasyon ekranı
UX01–UX08: yetkili capability listesi, güvenli sürümlü form metadata; yemek/uygunsuz modül görünmez ve backend reddeder. Kendi pazar bağlantısı otomatik, KodPazar üyelik/anahtar alanı yok; harici provider key/OAuth yalnız yetkili kullanıcı. Standart yeni modül mevcut renderer ile keşfedilir; yeni şema/renderer için imzalı sürüm gerekebilir. Gizli anahtar tekrar gösterilmez; uzaktan çalıştırılabilir UI kodu kabul edilmez.
