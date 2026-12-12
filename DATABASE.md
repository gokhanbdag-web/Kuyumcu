# Veritabanı taslağı
MariaDB 10.11 InnoDB, utf8mb4, UTC zaman ve TL/metal birimi açık. Ayrı mantıksal veri alanları: identity (tenant, branch, staff, device, roles), catalog (category, attribute, metal, purity, canonical_product), private_erp (inventory_unit, movement, purchase, physical_sale, journal, customer, custody, workshop, refinery), commerce (offer, available_stock, reservation, order, payment, commission, settlement, shipment, dispute, moderation), ops (outbox, job, audit).
Tenant bileşik unique/FK ve her sorguda yetki; admin yalnız commerce projeksiyonu. Şema ve izinler migrasyonla; salt-okunur denetim, özel veri export ayrı rol. Örnek hassasiyet adayları: gram ve has DECIMAL(24,8), para DECIMAL(24,4) ara değer ve para birimi son yuvarlama, milyem DECIMAL(8,4); pilot ve ortak testlerle kesinleşecek. SQLite'ta sabit ölçek tamsayı/metin ondalık; binary float yok.
Atomik satır kilidi/koşullu update, benzersiz idempotency, immutable ledger reversal, version, index ve outbox. Sıfırdan kurulum/migration/restore ve isolation testleri. Fiziki satışın miktar değişimi projeksiyon dışında ERP içinde kalır.

## 02 kavramsal genişletme
Sarrafiye type/family/year, nominal ve measured mass, gemstone mass, lot/serial; özel ERP purchase/sale bundle ve settlement legs, custody ownership, refinery batch, manufacturing recipe/WIP/fason, bank import matching and approval, opening/closing count approval, staff incentive ve loyalty private ledger. Model adaylarıdır; ERD 06/60, migrasyon 07/60 sonrası. Mülkiyet ve satış uygunluğu ayrı; platforma sadece yayın projeksiyonu.

## 06/60 teknik sözleşme adayı
contracts/06-ERD.md. Önceki gereksinimler aynen yürürlükte. 06 aday tasarım ve izole prototip kanıtı; gerçek Windows çalıştırma/kurulum, MariaDB yarış, mimari inceleme ve kullanıcı kabulü açık. Üretim 07 öncesi yok; gerçek sağlayıcı, pilot, pentest ve nihai test şartları korunur.
