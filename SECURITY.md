# Güvenlik standardı
OWASP ASVS 5.0 (https://asvs.owasp.org/) ve NIST SSDF (https://csrc.nist.gov/pubs/sp/800/218/final) tabanlı kontrol matrisi; kritik finans ve admin için yüksek güvence. MFA, least privilege, tenant/device isolation, session rotation, CSRF/XSS/CSP/SQL injection, SSRF, file upload, malware, TLS, encryption at rest, secrets management, audit, rate limit/bot, dependency/SBOM/SAST/DAST/secret scanning, locked deps, reproducible signed release, protected CI. Kart verisi tutulmaz. İmzalama anahtarı web sunucusunda değil.
Uzaktan destek ayrı kimlik/cihaz ve güven alanı, FIDO2 hedefi, yerel kullanıcı onayı, tek kullanım/süreli (öneri 15 dk), görünür oturum, anlık iptal, ERP ekranı varsayılan; Windows tam erişimi ayrı onay ve güvenli sınırlar. Dosya/pano varsayılan kapalı, shell/PowerShell, unattended, toplu komut, kalıcı parola, otomatik admin yükseltme yok. Teşhis minimizasyonu, ayrı denetim, kill switch. Gerekirse yalnız sınırlı destekle başla; güvenilir denetlenmiş protokol doğrulanmadan genel masaüstü erişimi açılmaz.
Bağımsız pentest; sıfır bilinen kritik/yüksek açık kabul hedefi. Güvenlik garantisi yok. Gerçek operasyon sırları bu public depoda saklanmaz.

## Sistemler arası güven
KI01–KI10 ve UH01–UH16: ayrı app/tenant/connection, kısa ömürlü audience/issuer/scope token ve replay/rotate/revoke; ayrı güven alanı, vault, callback allowlist ve SSRF önleme, şifreli aktarım, sır redaction, minimum PII, audit. Compromised app/hub, çapraz tenant, provider key leak, restore ve bağlantı iptali negatif testleri. KodPazar uzaktan destek/güncelleme güven köküne erişemez.

## 06/60 teknik sözleşme adayı
contracts/06-SECURITY-DR.md. Önceki gereksinimler aynen yürürlükte. 06 aday tasarım ve izole prototip kanıtı; gerçek Windows çalıştırma/kurulum, MariaDB yarış, mimari inceleme ve kullanıcı kabulü açık. Üretim 07 öncesi yok; gerçek sağlayıcı, pilot, pentest ve nihai test şartları korunur.
