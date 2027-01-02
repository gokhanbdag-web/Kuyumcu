-- Isolated session 06 design fixture only.
CREATE DATABASE `k06_identity` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE `k06_catalog` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE `k06_erp` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE `k06_commerce` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE `k06_ops` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE `k06_identity`.`tenant` (
  `id` BINARY(16) NOT NULL,
  `legal_name` VARCHAR(191) NOT NULL,
  `status` VARCHAR(191) NOT NULL,
  `policy_version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`status`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`branch` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `name` VARCHAR(191) NOT NULL,
  `activity` VARCHAR(191) NOT NULL,
  `status` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`name`),
  KEY `i0` (`tenant_id`,`status`),
  KEY `i1` (`tenant_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`warehouse` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `branch_id` BINARY(16) NOT NULL,
  `code` VARCHAR(191) NOT NULL,
  `status` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`branch_id`,`code`),
  KEY `i0` (`tenant_id`,`status`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`branch_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`staff` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `login_normalized` VARCHAR(191) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `status` VARCHAR(191) NOT NULL,
  `auth_epoch` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`login_normalized`),
  KEY `i0` (`tenant_id`,`status`),
  KEY `i1` (`tenant_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`staff_branch` (
  `tenant_id` BINARY(16) NOT NULL,
  `staff_id` BINARY(16) NOT NULL,
  `branch_id` BINARY(16) NOT NULL,
  `status` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`staff_id`,`branch_id`),
  KEY `i0` (`tenant_id`,`status`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`staff_id`),
  KEY `i3` (`tenant_id`,`branch_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`role` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `code` VARCHAR(191) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`code`),
  KEY `i0` (`tenant_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`permission` (
  `id` BINARY(16) NOT NULL,
  `code` VARCHAR(191) NOT NULL,
  `resource` VARCHAR(191) NOT NULL,
  `action` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`code`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`role_permission` (
  `tenant_id` BINARY(16) NOT NULL,
  `role_id` BINARY(16) NOT NULL,
  `permission_id` BINARY(16) NOT NULL,
  `scope_kind` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`role_id`,`permission_id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`role_id`),
  KEY `i2` (`permission_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`staff_role` (
  `tenant_id` BINARY(16) NOT NULL,
  `staff_id` BINARY(16) NOT NULL,
  `role_id` BINARY(16) NOT NULL,
  `branch_id` BINARY(16) NOT NULL,
  `valid_until` DATETIME(6) NOT NULL,
  PRIMARY KEY (`tenant_id`,`staff_id`,`role_id`,`branch_id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`staff_id`),
  KEY `i2` (`tenant_id`,`role_id`),
  KEY `i3` (`tenant_id`,`branch_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`device` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `branch_id` BINARY(16) NOT NULL,
  `public_key` VARCHAR(1024) NOT NULL,
  `fingerprint_hash` BINARY(32) NOT NULL,
  `status` VARCHAR(191) NOT NULL,
  `epoch` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`fingerprint_hash`),
  KEY `i0` (`tenant_id`,`status`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`branch_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`staff_session` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `staff_id` BINARY(16) NOT NULL,
  `device_id` BINARY(16) NOT NULL,
  `refresh_hash` BINARY(32) NOT NULL,
  `expires_at` DATETIME(6) NOT NULL,
  `revoked_at` DATETIME(6) NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`refresh_hash`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`staff_id`),
  KEY `i2` (`tenant_id`,`device_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`mfa_factor` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `staff_id` BINARY(16) NOT NULL,
  `type` VARCHAR(191) NOT NULL,
  `protected_secret_or_pubkey` BLOB NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`staff_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`seller_application` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `branch_id` BINARY(16) NOT NULL,
  `status` VARCHAR(191) NOT NULL,
  `submitted_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`status`,`submitted_at`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`branch_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`verification_document` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `application_id` BINARY(16) NOT NULL,
  `type` VARCHAR(191) NOT NULL,
  `protected_object_id` BINARY(16) NOT NULL,
  `valid_until` DATETIME(6) NOT NULL,
  `decision` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`application_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`customer` (
  `id` BINARY(16) NOT NULL,
  `login_normalized` VARCHAR(191) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `status` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`login_normalized`),
  KEY `i0` (`status`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`customer_session` (
  `id` BINARY(16) NOT NULL,
  `customer_id` BINARY(16) NOT NULL,
  `refresh_hash` BINARY(32) NOT NULL,
  `expires_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`refresh_hash`),
  KEY `i0` (`customer_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`customer_mfa` (
  `id` BINARY(16) NOT NULL,
  `customer_id` BINARY(16) NOT NULL,
  `type` VARCHAR(191) NOT NULL,
  `protected_secret_or_pubkey` BLOB NOT NULL,
  `status` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`status`),
  KEY `i1` (`customer_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`platform_admin` (
  `id` BINARY(16) NOT NULL,
  `login_normalized` VARCHAR(191) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `status` VARCHAR(191) NOT NULL,
  `auth_epoch` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`login_normalized`),
  KEY `i0` (`status`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`admin_session` (
  `id` BINARY(16) NOT NULL,
  `admin_id` BINARY(16) NOT NULL,
  `refresh_hash` BINARY(32) NOT NULL,
  `expires_at` DATETIME(6) NOT NULL,
  `revoked_at` DATETIME(6) NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`refresh_hash`),
  KEY `i0` (`admin_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`admin_mfa` (
  `id` BINARY(16) NOT NULL,
  `admin_id` BINARY(16) NOT NULL,
  `type` VARCHAR(191) NOT NULL,
  `protected_secret_or_pubkey` BLOB NOT NULL,
  `status` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`status`),
  KEY `i1` (`admin_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`admin_role` (
  `id` BINARY(16) NOT NULL,
  `code` VARCHAR(191) NOT NULL,
  `permission_version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`code`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`admin_role_member` (
  `admin_id` BINARY(16) NOT NULL,
  `role_id` BINARY(16) NOT NULL,
  PRIMARY KEY (`admin_id`,`role_id`),
  KEY `i0` (`admin_id`),
  KEY `i1` (`role_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_identity`.`admin_role_permission` (
  `role_id` BINARY(16) NOT NULL,
  `permission_id` BINARY(16) NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `i0` (`role_id`),
  KEY `i1` (`permission_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_catalog`.`category` (
  `id` BINARY(16) NOT NULL,
  `parent_id` BINARY(16) NULL,
  `code` VARCHAR(191) NOT NULL,
  `name` VARCHAR(191) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`code`),
  KEY `i0` (`state`),
  KEY `i1` (`parent_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_catalog`.`attribute` (
  `id` BINARY(16) NOT NULL,
  `code` VARCHAR(191) NOT NULL,
  `datatype` VARCHAR(191) NOT NULL,
  `unit` VARCHAR(191) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`code`)
) ENGINE=InnoDB;
CREATE TABLE `k06_catalog`.`attribute_value` (
  `id` BINARY(16) NOT NULL,
  `attribute_id` BINARY(16) NOT NULL,
  `code` VARCHAR(191) NOT NULL,
  `display` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`attribute_id`,`code`),
  KEY `i0` (`attribute_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_catalog`.`category_attribute` (
  `category_id` BINARY(16) NOT NULL,
  `attribute_id` BINARY(16) NOT NULL,
  `required` TINYINT UNSIGNED NOT NULL,
  `order_no` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`category_id`,`attribute_id`),
  KEY `i0` (`category_id`),
  KEY `i1` (`attribute_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_catalog`.`metal` (
  `id` BINARY(16) NOT NULL,
  `code` VARCHAR(191) NOT NULL,
  `unit` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`code`)
) ENGINE=InnoDB;
CREATE TABLE `k06_catalog`.`purity` (
  `id` BINARY(16) NOT NULL,
  `metal_id` BINARY(16) NOT NULL,
  `karat_theoretical` DECIMAL(8,4) NOT NULL,
  `commercial_milyem` DECIMAL(8,4) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`metal_id`,`commercial_milyem`),
  KEY `i0` (`metal_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_catalog`.`canonical_product` (
  `id` BINARY(16) NOT NULL,
  `category_id` BINARY(16) NOT NULL,
  `sku` VARCHAR(191) NOT NULL,
  `brand` VARCHAR(191) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`sku`),
  KEY `i0` (`state`),
  KEY `i1` (`category_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_catalog`.`canonical_variant` (
  `id` BINARY(16) NOT NULL,
  `product_id` BINARY(16) NOT NULL,
  `variant_key` VARCHAR(191) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`product_id`,`variant_key`),
  KEY `i0` (`product_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_catalog`.`variant_attribute` (
  `variant_id` BINARY(16) NOT NULL,
  `attribute_id` BINARY(16) NOT NULL,
  `value_id` BINARY(16) NULL,
  `typed_value` JSON NULL,
  PRIMARY KEY (`variant_id`,`attribute_id`),
  KEY `i0` (`variant_id`),
  KEY `i1` (`attribute_id`),
  KEY `i2` (`value_id`),
  CONSTRAINT `ck_variant_attribute_0` CHECK ((value_id IS NULL) <> (typed_value IS NULL))
) ENGINE=InnoDB;
CREATE TABLE `k06_catalog`.`sarrafiye_spec` (
  `id` BINARY(16) NOT NULL,
  `variant_id` BINARY(16) NOT NULL,
  `family` VARCHAR(191) NOT NULL,
  `type` VARCHAR(191) NOT NULL,
  `nominal_mass` DECIMAL(24,8) NOT NULL,
  `purity_id` BINARY(16) NOT NULL,
  `mint_year_rule` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`family`,`type`),
  KEY `i0` (`variant_id`),
  KEY `i1` (`purity_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_catalog`.`media_asset` (
  `id` BINARY(16) NOT NULL,
  `owner_kind` VARCHAR(191) NOT NULL,
  `owner_ref` BINARY(16) NOT NULL,
  `object_key` VARCHAR(512) NOT NULL,
  `digest` BINARY(32) NOT NULL,
  `moderation_state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`object_key`)
) ENGINE=InnoDB;
CREATE TABLE `k06_catalog`.`certificate_type` (
  `id` BINARY(16) NOT NULL,
  `issuer_code` VARCHAR(191) NOT NULL,
  `scheme` VARCHAR(191) NOT NULL,
  `required_fields_version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`issuer_code`,`scheme`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`product` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `variant_id` BINARY(16) NOT NULL,
  `local_sku` VARCHAR(191) NOT NULL,
  `owner_kind` VARCHAR(191) NOT NULL,
  `eligibility` VARCHAR(191) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`local_sku`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`variant_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`product_certificate` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `product_id` BINARY(16) NOT NULL,
  `type_id` BINARY(16) NOT NULL,
  `number` VARCHAR(191) NOT NULL,
  `secure_asset_ref` BINARY(16) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`type_id`,`number`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`product_id`),
  KEY `i2` (`type_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`product_measurement` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `product_id` BINARY(16) NOT NULL,
  `gross_g` DECIMAL(24,8) NOT NULL,
  `gemstone_ct` DECIMAL(24,8) NOT NULL,
  `other_g` DECIMAL(24,8) NOT NULL,
  `net_g` DECIMAL(24,8) NOT NULL,
  `purity_id` BINARY(16) NOT NULL,
  `actual_milyem` DECIMAL(8,4) NOT NULL,
  `measured_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`product_id`),
  KEY `i2` (`purity_id`),
  CONSTRAINT `ck_product_measurement_0` CHECK (gross_g >= 0 AND gemstone_ct >= 0 AND other_g >= 0 AND net_g >= 0 AND actual_milyem BETWEEN 0 AND 1000 AND net_g = gross_g - gemstone_ct * 0.2 - other_g)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`product_media` (
  `tenant_id` BINARY(16) NOT NULL,
  `product_id` BINARY(16) NOT NULL,
  `media_id` BINARY(16) NOT NULL,
  `sort_no` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`product_id`,`media_id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`product_id`),
  KEY `i2` (`media_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`publication` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `product_id` BINARY(16) NOT NULL,
  `offer_id` BINARY(16) NULL,
  `state` VARCHAR(191) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  `last_ack` DATETIME(6) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`product_id`,`offer_id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`product_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`inventory_unit` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `product_id` BINARY(16) NOT NULL,
  `warehouse_id` BINARY(16) NOT NULL,
  `lot_id` BINARY(16) NULL,
  `serial` VARCHAR(191) NULL,
  `state` VARCHAR(191) NOT NULL,
  `quantity` DECIMAL(24,8) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`serial`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`product_id`),
  KEY `i3` (`tenant_id`,`warehouse_id`),
  KEY `i4` (`tenant_id`,`lot_id`),
  CONSTRAINT `ck_inventory_unit_0` CHECK (quantity > 0)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`inventory_lot` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `product_id` BINARY(16) NOT NULL,
  `supplier_party_id` BINARY(16) NULL,
  `lot_code` VARCHAR(191) NOT NULL,
  `received_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`lot_code`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`product_id`),
  KEY `i2` (`tenant_id`,`supplier_party_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`stock_bucket` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `product_id` BINARY(16) NOT NULL,
  `warehouse_id` BINARY(16) NOT NULL,
  `physical_qty` DECIMAL(24,8) NOT NULL,
  `reserved_qty` DECIMAL(24,8) NOT NULL,
  `offline_qty` DECIMAL(24,8) NOT NULL,
  `external_qty` DECIMAL(24,8) NOT NULL,
  `other_qty` DECIMAL(24,8) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`product_id`,`warehouse_id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`product_id`),
  KEY `i2` (`tenant_id`,`warehouse_id`),
  CONSTRAINT `ck_stock_bucket_0` CHECK (physical_qty >= 0 AND reserved_qty >= 0 AND offline_qty >= 0 AND external_qty >= 0 AND other_qty >= 0 AND reserved_qty + offline_qty + external_qty + other_qty <= physical_qty),
  CONSTRAINT `ck_stock_bucket_1` CHECK (version > 0)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`stock_movement` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `unit_id` BINARY(16) NULL,
  `bucket_id` BINARY(16) NOT NULL,
  `source_tx_id` BINARY(16) NOT NULL,
  `type` VARCHAR(191) NOT NULL,
  `qty_delta` DECIMAL(24,8) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  `at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`unit_id`),
  KEY `i2` (`tenant_id`,`bucket_id`),
  KEY `i3` (`tenant_id`,`source_tx_id`),
  CONSTRAINT `ck_stock_movement_0` CHECK (qty_delta <> 0)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`stock_allocation` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `bucket_id` BINARY(16) NOT NULL,
  `unit_id` BINARY(16) NULL,
  `kind` VARCHAR(191) NOT NULL,
  `grantee_id` BINARY(16) NOT NULL,
  `qty_granted` DECIMAL(24,8) NOT NULL,
  `qty_consumed` DECIMAL(24,8) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  `expires_at` DATETIME(6) NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`id`,`grantee_id`),
  UNIQUE KEY `u1` (`tenant_id`,`id`,`unit_id`),
  KEY `i0` (`tenant_id`,`state`,`expires_at`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`bucket_id`),
  KEY `i3` (`tenant_id`,`unit_id`),
  CONSTRAINT `ck_stock_allocation_0` CHECK (qty_granted > 0 AND qty_consumed >= 0 AND qty_consumed <= qty_granted),
  CONSTRAINT `ck_stock_allocation_1` CHECK (kind IN ('online','offline','external','other'))
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`serial_claim` (
  `tenant_id` BINARY(16) NOT NULL,
  `unit_id` BINARY(16) NOT NULL,
  `allocation_id` BINARY(16) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`unit_id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`allocation_id`),
  KEY `i2` (`tenant_id`,`allocation_id`,`unit_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`reservation` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `allocation_id` BINARY(16) NOT NULL,
  `order_ref` BINARY(16) NOT NULL,
  `quantity` DECIMAL(24,8) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  `expires_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`,`expires_at`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`allocation_id`),
  CONSTRAINT `ck_reservation_0` CHECK (quantity > 0)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`transfer` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `from_warehouse_id` BINARY(16) NOT NULL,
  `to_warehouse_id` BINARY(16) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`from_warehouse_id`),
  KEY `i3` (`tenant_id`,`to_warehouse_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`transfer_line` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `transfer_id` BINARY(16) NOT NULL,
  `unit_id` BINARY(16) NOT NULL,
  `qty` DECIMAL(24,8) NOT NULL,
  `received_qty` DECIMAL(24,8) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`transfer_id`),
  KEY `i2` (`tenant_id`,`unit_id`),
  CONSTRAINT `ck_transfer_line_0` CHECK (qty > 0 AND received_qty >= 0 AND received_qty <= qty)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`count_session` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `warehouse_id` BINARY(16) NOT NULL,
  `type` VARCHAR(191) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `approved_by` BINARY(16) NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`warehouse_id`),
  KEY `i3` (`tenant_id`,`approved_by`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`count_line` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `count_id` BINARY(16) NOT NULL,
  `unit_id` BINARY(16) NOT NULL,
  `expected_qty` DECIMAL(24,8) NOT NULL,
  `counted_qty` DECIMAL(24,8) NOT NULL,
  `reason` VARCHAR(1024) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`count_id`,`unit_id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`count_id`),
  KEY `i2` (`tenant_id`,`unit_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`private_party` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `kind` VARCHAR(191) NOT NULL,
  `protected_name` BLOB NOT NULL,
  `consent_ref` BINARY(16) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`business_tx` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `branch_id` BINARY(16) NOT NULL,
  `actor_id` BINARY(16) NOT NULL,
  `channel` VARCHAR(191) NOT NULL,
  `kind` VARCHAR(191) NOT NULL,
  `status` VARCHAR(191) NOT NULL,
  `rule_version` BIGINT UNSIGNED NOT NULL,
  `reversed_tx_id` BINARY(16) NULL,
  `idempotency_ref` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`idempotency_ref`),
  KEY `i0` (`tenant_id`,`status`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`branch_id`),
  KEY `i3` (`tenant_id`,`actor_id`),
  KEY `i4` (`tenant_id`,`reversed_tx_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`business_line` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `tx_id` BINARY(16) NOT NULL,
  `product_id` BINARY(16) NOT NULL,
  `qty` DECIMAL(24,8) NOT NULL,
  `measurement_id` BINARY(16) NULL,
  `rate_id` BINARY(16) NULL,
  `unit_amount` DECIMAL(24,4) NOT NULL,
  `currency` CHAR(3) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`tx_id`),
  KEY `i2` (`tenant_id`,`product_id`),
  KEY `i3` (`tenant_id`,`measurement_id`),
  KEY `i4` (`tenant_id`,`rate_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`payment_leg` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `tx_id` BINARY(16) NOT NULL,
  `method` VARCHAR(191) NOT NULL,
  `unit_code` VARCHAR(191) NOT NULL,
  `qty` DECIMAL(24,8) NOT NULL,
  `reference` VARCHAR(191) NOT NULL,
  `direction` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`tx_id`),
  CONSTRAINT `ck_payment_leg_0` CHECK (qty > 0)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`ledger_account` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `branch_id` BINARY(16) NOT NULL,
  `party_id` BINARY(16) NULL,
  `account_type` VARCHAR(191) NOT NULL,
  `unit_code` VARCHAR(191) NOT NULL,
  `status` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`id`,`unit_code`),
  KEY `i0` (`tenant_id`,`status`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`branch_id`),
  KEY `i3` (`tenant_id`,`party_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`journal` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `tx_id` BINARY(16) NOT NULL,
  `unit_code` VARCHAR(191) NOT NULL,
  `posted_at` DATETIME(6) NOT NULL,
  `reversal_of` BINARY(16) NULL,
  `rule_version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`id`,`unit_code`),
  UNIQUE KEY `u1` (`tenant_id`,`tx_id`,`unit_code`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`tx_id`),
  KEY `i2` (`tenant_id`,`reversal_of`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`journal_line` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `journal_id` BINARY(16) NOT NULL,
  `account_id` BINARY(16) NOT NULL,
  `debit` DECIMAL(24,8) NOT NULL,
  `credit` DECIMAL(24,8) NOT NULL,
  `unit_code` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`journal_id`),
  KEY `i2` (`tenant_id`,`account_id`),
  KEY `i3` (`tenant_id`,`journal_id`,`unit_code`),
  KEY `i4` (`tenant_id`,`account_id`,`unit_code`),
  CONSTRAINT `ck_journal_line_0` CHECK ((debit > 0 AND credit = 0) OR (credit > 0 AND debit = 0))
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`cash_shift` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `branch_id` BINARY(16) NOT NULL,
  `staff_id` BINARY(16) NOT NULL,
  `opened_at` DATETIME(6) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `close_count_id` BINARY(16) NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`,`opened_at`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`branch_id`),
  KEY `i3` (`tenant_id`,`staff_id`),
  KEY `i4` (`tenant_id`,`close_count_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`cash_shift_balance` (
  `tenant_id` BINARY(16) NOT NULL,
  `shift_id` BINARY(16) NOT NULL,
  `unit_code` VARCHAR(191) NOT NULL,
  `opening` DECIMAL(24,8) NOT NULL,
  `expected` DECIMAL(24,8) NOT NULL,
  `counted` DECIMAL(24,8) NOT NULL,
  `variance` DECIMAL(24,8) NOT NULL,
  PRIMARY KEY (`tenant_id`,`shift_id`,`unit_code`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`shift_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`bank_connection_ref` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `provider_connection_ref` VARCHAR(191) NOT NULL,
  `masked_label` VARCHAR(191) NOT NULL,
  `status` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`status`),
  KEY `i1` (`tenant_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`bank_entry` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `bank_connection_id` BINARY(16) NOT NULL,
  `provider_event_id` VARCHAR(191) NOT NULL,
  `unit` VARCHAR(191) NOT NULL,
  `amount` DECIMAL(24,4) NOT NULL,
  `booked_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`bank_connection_id`,`provider_event_id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`bank_connection_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`bank_match` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `bank_entry_id` BINARY(16) NOT NULL,
  `tx_id` BINARY(16) NOT NULL,
  `status` VARCHAR(191) NOT NULL,
  `approved_by` BINARY(16) NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`status`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`bank_entry_id`),
  KEY `i3` (`tenant_id`,`tx_id`),
  KEY `i4` (`tenant_id`,`approved_by`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`fiscal_document` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `tx_id` BINARY(16) NOT NULL,
  `type` VARCHAR(191) NOT NULL,
  `provider_ref` VARCHAR(191) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `tax_rule_version` BIGINT UNSIGNED NOT NULL,
  `digest` BINARY(32) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`tx_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`custody` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `owner_party_id` BINARY(16) NOT NULL,
  `unit_ref` BINARY(16) NOT NULL,
  `measurement_id` BINARY(16) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `received_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`,`received_at`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`owner_party_id`),
  KEY `i3` (`tenant_id`,`measurement_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`custody_movement` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `custody_id` BINARY(16) NOT NULL,
  `kind` VARCHAR(191) NOT NULL,
  `quantity` DECIMAL(24,8) NOT NULL,
  `actor_id` BINARY(16) NOT NULL,
  `receipt_ref` BINARY(16) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`custody_id`),
  KEY `i2` (`tenant_id`,`actor_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`refinery_batch` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `party_id` BINARY(16) NOT NULL,
  `input_has` DECIMAL(24,8) NOT NULL,
  `expected_has` DECIMAL(24,8) NOT NULL,
  `returned_has` DECIMAL(24,8) NOT NULL,
  `approved_diff` DECIMAL(24,8) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`party_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`refinery_line` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `batch_id` BINARY(16) NOT NULL,
  `lot_id` BINARY(16) NULL,
  `qty` DECIMAL(24,8) NOT NULL,
  `purity` DECIMAL(8,4) NOT NULL,
  `net_has` DECIMAL(24,8) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`batch_id`),
  KEY `i2` (`tenant_id`,`lot_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`recipe` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `product_id` BINARY(16) NOT NULL,
  `revision` BIGINT UNSIGNED NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`product_id`,`revision`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`product_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`recipe_line` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `recipe_id` BINARY(16) NOT NULL,
  `material_product_id` BINARY(16) NOT NULL,
  `qty` DECIMAL(24,8) NOT NULL,
  `unit_code` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`recipe_id`),
  KEY `i2` (`tenant_id`,`material_product_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`work_order` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `recipe_id` BINARY(16) NULL,
  `custody_id` BINARY(16) NULL,
  `party_id` BINARY(16) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`recipe_id`),
  KEY `i3` (`tenant_id`,`custody_id`),
  KEY `i4` (`tenant_id`,`party_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`work_step` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `work_order_id` BINARY(16) NOT NULL,
  `sequence` BIGINT UNSIGNED NOT NULL,
  `department` VARCHAR(191) NOT NULL,
  `accepted_by` BINARY(16) NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`work_order_id`,`sequence`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`work_order_id`),
  KEY `i3` (`tenant_id`,`accepted_by`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`work_material` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `work_step_id` BINARY(16) NOT NULL,
  `lot_id` BINARY(16) NULL,
  `input_qty` DECIMAL(24,8) NOT NULL,
  `return_qty` DECIMAL(24,8) NOT NULL,
  `scrap_qty` DECIMAL(24,8) NOT NULL,
  `approved_diff` DECIMAL(24,8) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`work_step_id`),
  KEY `i2` (`tenant_id`,`lot_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`quality_case` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `work_order_id` BINARY(16) NOT NULL,
  `step_id` BINARY(16) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `reason` VARCHAR(1024) NOT NULL,
  `decision` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`work_order_id`),
  KEY `i3` (`tenant_id`,`step_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`staff_incentive` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `staff_id` BINARY(16) NOT NULL,
  `tx_id` BINARY(16) NOT NULL,
  `rule_version` BIGINT UNSIGNED NOT NULL,
  `amount` DECIMAL(24,4) NOT NULL,
  `unit` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`staff_id`),
  KEY `i2` (`tenant_id`,`tx_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`loyalty_event` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `party_id` BINARY(16) NOT NULL,
  `tx_id` BINARY(16) NOT NULL,
  `points_delta` BIGINT NOT NULL,
  `consent_ref` BINARY(16) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`party_id`),
  KEY `i2` (`tenant_id`,`tx_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`deposit` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `party_id` BINARY(16) NOT NULL,
  `work_order_id` BINARY(16) NOT NULL,
  `unit` VARCHAR(191) NOT NULL,
  `amount` DECIMAL(24,4) NOT NULL,
  `rate_id` BINARY(16) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `contract_ref` BINARY(16) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`party_id`),
  KEY `i3` (`tenant_id`,`work_order_id`),
  KEY `i4` (`tenant_id`,`rate_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`rate_snapshot` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `source_ref` VARCHAR(191) NOT NULL,
  `metal_id` BINARY(16) NOT NULL,
  `bid` DECIMAL(24,8) NOT NULL,
  `ask` DECIMAL(24,8) NOT NULL,
  `currency` CHAR(3) NOT NULL,
  `source_at` DATETIME(6) NOT NULL,
  `captured_at` DATETIME(6) NOT NULL,
  `quality` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`metal_id`),
  CONSTRAINT `ck_rate_snapshot_0` CHECK (bid > 0 AND ask >= bid)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`price_rule` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `product_id` BINARY(16) NOT NULL,
  `channel` VARCHAR(191) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  `formula_type` VARCHAR(191) NOT NULL,
  `parameters` JSON NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`product_id`,`channel`,`version`),
  UNIQUE KEY `u1` (`tenant_id`,`id`,`product_id`,`channel`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`product_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`price_state` (
  `tenant_id` BINARY(16) NOT NULL,
  `product_id` BINARY(16) NOT NULL,
  `channel` VARCHAR(191) NOT NULL,
  `rule_id` BINARY(16) NOT NULL,
  `high_water` DECIMAL(24,8) NOT NULL,
  `baseline` DECIMAL(24,8) NOT NULL,
  `price` DECIMAL(24,4) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  `rate_id` BINARY(16) NOT NULL,
  PRIMARY KEY (`tenant_id`,`product_id`,`channel`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`product_id`),
  KEY `i2` (`tenant_id`,`rule_id`),
  KEY `i3` (`tenant_id`,`rate_id`),
  KEY `i4` (`tenant_id`,`rule_id`,`product_id`,`channel`),
  CONSTRAINT `ck_price_state_0` CHECK (price >= 0 AND high_water >= 0 AND baseline >= 0)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`integration_binding` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `app_id` BINARY(16) NOT NULL,
  `hub_tenant_ref` VARCHAR(191) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `policy_version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`app_id`),
  UNIQUE KEY `u1` (`tenant_id`,`id`,`app_id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`integration_connection` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `binding_id` BINARY(16) NOT NULL,
  `provider_code` VARCHAR(191) NOT NULL,
  `hub_connection_ref` VARCHAR(191) NOT NULL,
  `status` VARCHAR(191) NOT NULL,
  `capability_version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`binding_id`,`provider_code`,`hub_connection_ref`),
  UNIQUE KEY `u1` (`tenant_id`,`binding_id`,`id`),
  KEY `i0` (`tenant_id`,`status`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`binding_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`external_mapping` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `connection_id` BINARY(16) NOT NULL,
  `product_id` BINARY(16) NOT NULL,
  `remote_sku` VARCHAR(191) NOT NULL,
  `remote_listing_ref` VARCHAR(191) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`connection_id`,`remote_sku`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`connection_id`),
  KEY `i2` (`tenant_id`,`product_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`external_order_ref` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `connection_id` BINARY(16) NOT NULL,
  `external_order_id` VARCHAR(191) NOT NULL,
  `external_line_id` VARCHAR(191) NOT NULL,
  `allocation_id` BINARY(16) NOT NULL,
  `tx_id` BINARY(16) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`connection_id`,`external_order_id`,`external_line_id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`connection_id`),
  KEY `i3` (`tenant_id`,`allocation_id`),
  KEY `i4` (`tenant_id`,`tx_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`import_batch` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `source_digest` BINARY(32) NOT NULL,
  `mapping_version` BIGINT UNSIGNED NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `approved_by` BINARY(16) NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`source_digest`,`mapping_version`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`approved_by`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`import_row` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `batch_id` BINARY(16) NOT NULL,
  `row_no` BIGINT UNSIGNED NOT NULL,
  `source_key` VARCHAR(191) NOT NULL,
  `result` VARCHAR(191) NOT NULL,
  `target_ref` BINARY(16) NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`batch_id`,`row_no`),
  UNIQUE KEY `u1` (`tenant_id`,`batch_id`,`id`),
  UNIQUE KEY `u2` (`tenant_id`,`batch_id`,`id`,`source_key`,`target_ref`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`batch_id`),
  CONSTRAINT `ck_import_row_0` CHECK ((BINARY result IN ('accepted','applied','duplicate') AND target_ref IS NOT NULL) OR (BINARY result IN ('quarantine','conflict','missing','unavailable') AND target_ref IS NULL))
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`equipment` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `branch_id` BINARY(16) NOT NULL,
  `type` VARCHAR(191) NOT NULL,
  `config_version` BIGINT UNSIGNED NOT NULL,
  `calibration_at` DATETIME(6) NOT NULL,
  `status` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`status`,`calibration_at`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`branch_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`training_session` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `staff_id` BINARY(16) NOT NULL,
  `sandbox_ref` BINARY(16) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`staff_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`seller_public` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `legal_public_ref` BINARY(16) NOT NULL,
  `display_name` VARCHAR(191) NOT NULL,
  `verified` TINYINT UNSIGNED NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`offer` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `seller_id` BINARY(16) NOT NULL,
  `variant_id` BINARY(16) NOT NULL,
  `public_product_ref` BINARY(16) NOT NULL,
  `price` DECIMAL(24,4) NOT NULL,
  `currency` CHAR(3) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`seller_id`,`public_product_ref`),
  UNIQUE KEY `u1` (`tenant_id`,`id`,`variant_id`,`currency`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`seller_id`),
  KEY `i3` (`variant_id`),
  CONSTRAINT `ck_offer_0` CHECK (price >= 0)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`offer_stock` (
  `tenant_id` BINARY(16) NOT NULL,
  `offer_id` BINARY(16) NOT NULL,
  `quantity` DECIMAL(24,8) NOT NULL,
  `authority_version` BIGINT UNSIGNED NOT NULL,
  `updated_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`tenant_id`,`offer_id`),
  KEY `i0` (`tenant_id`),
  CONSTRAINT `ck_offer_stock_0` CHECK (quantity >= 0)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`offer_media` (
  `tenant_id` BINARY(16) NOT NULL,
  `offer_id` BINARY(16) NOT NULL,
  `media_id` BINARY(16) NOT NULL,
  `sort_no` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`offer_id`,`media_id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`offer_id`),
  KEY `i2` (`media_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`cart` (
  `id` BINARY(16) NOT NULL,
  `customer_id` BINARY(16) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`id`,`customer_id`),
  KEY `i0` (`state`),
  KEY `i1` (`customer_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`cart_line` (
  `id` BINARY(16) NOT NULL,
  `cart_id` BINARY(16) NOT NULL,
  `customer_id` BINARY(16) NOT NULL,
  `tenant_id` BINARY(16) NOT NULL,
  `offer_id` BINARY(16) NOT NULL,
  `quantity` DECIMAL(24,8) NOT NULL,
  `offer_version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`cart_id`,`tenant_id`,`offer_id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`cart_id`,`customer_id`),
  KEY `i2` (`tenant_id`,`offer_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`checkout` (
  `id` BINARY(16) NOT NULL,
  `cart_id` BINARY(16) NOT NULL,
  `customer_id` BINARY(16) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `idempotency_ref` VARCHAR(191) NOT NULL,
  `expires_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`id`,`customer_id`),
  UNIQUE KEY `u1` (`customer_id`,`idempotency_ref`),
  KEY `i0` (`state`,`expires_at`),
  KEY `i1` (`cart_id`),
  KEY `i2` (`customer_id`),
  KEY `i3` (`cart_id`,`customer_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`customer_address` (
  `id` BINARY(16) NOT NULL,
  `customer_id` BINARY(16) NOT NULL,
  `protected_address` BLOB NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`id`,`customer_id`),
  KEY `i0` (`state`),
  KEY `i1` (`customer_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`order_header` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `checkout_id` BINARY(16) NOT NULL,
  `customer_id` BINARY(16) NOT NULL,
  `address_ref` BINARY(16) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `currency` CHAR(3) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`id`,`checkout_id`,`currency`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`checkout_id`),
  KEY `i3` (`customer_id`),
  KEY `i4` (`address_ref`),
  KEY `i5` (`checkout_id`,`customer_id`),
  KEY `i6` (`address_ref`,`customer_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`order_line` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `order_id` BINARY(16) NOT NULL,
  `offer_id` BINARY(16) NOT NULL,
  `reservation_ref` BINARY(16) NOT NULL,
  `price_snapshot` DECIMAL(24,4) NOT NULL,
  `qty` DECIMAL(24,8) NOT NULL,
  `tax_rule_version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`id`,`order_id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`order_id`),
  KEY `i2` (`tenant_id`,`offer_id`),
  CONSTRAINT `ck_order_line_0` CHECK (qty > 0 AND price_snapshot >= 0)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`payment_intent` (
  `id` BINARY(16) NOT NULL,
  `checkout_id` BINARY(16) NOT NULL,
  `provider_ref` VARCHAR(191) NOT NULL,
  `amount` DECIMAL(24,4) NOT NULL,
  `currency` CHAR(3) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  `provider_code` VARCHAR(64) NOT NULL,
  `connection_ref` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`provider_code`,`connection_ref`,`provider_ref`),
  UNIQUE KEY `u1` (`id`,`provider_code`,`connection_ref`),
  UNIQUE KEY `u2` (`id`,`checkout_id`,`currency`),
  UNIQUE KEY `u3` (`id`,`currency`),
  KEY `i0` (`state`),
  KEY `i1` (`checkout_id`),
  CONSTRAINT `ck_payment_intent_0` CHECK (amount > 0)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`payment_event` (
  `id` BINARY(16) NOT NULL,
  `intent_id` BINARY(16) NOT NULL,
  `provider_event_id` VARCHAR(191) NOT NULL,
  `digest` BINARY(32) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `received_at` DATETIME(6) NOT NULL,
  `provider_code` VARCHAR(64) NOT NULL,
  `connection_ref` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`provider_code`,`connection_ref`,`provider_event_id`),
  KEY `i0` (`state`,`received_at`),
  KEY `i1` (`intent_id`),
  KEY `i2` (`intent_id`,`provider_code`,`connection_ref`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`payment_allocation` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `order_id` BINARY(16) NOT NULL,
  `intent_id` BINARY(16) NOT NULL,
  `amount` DECIMAL(24,4) NOT NULL,
  `currency` CHAR(3) NOT NULL,
  `checkout_id` BINARY(16) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`order_id`,`intent_id`,`currency`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`order_id`),
  KEY `i2` (`intent_id`),
  KEY `i3` (`tenant_id`,`order_id`,`checkout_id`,`currency`),
  KEY `i4` (`intent_id`,`checkout_id`,`currency`),
  CONSTRAINT `ck_payment_allocation_0` CHECK (amount > 0)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`commerce_journal` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `order_id` BINARY(16) NOT NULL,
  `unit_code` VARCHAR(191) NOT NULL,
  `reversal_ref` BINARY(16) NULL,
  `posted_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`id`,`order_id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`order_id`),
  KEY `i2` (`tenant_id`,`reversal_ref`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`commerce_journal_line` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `journal_id` BINARY(16) NOT NULL,
  `account_code` VARCHAR(191) NOT NULL,
  `debit` DECIMAL(24,8) NOT NULL,
  `credit` DECIMAL(24,8) NOT NULL,
  `currency` CHAR(3) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`journal_id`),
  CONSTRAINT `ck_commerce_journal_line_0` CHECK ((debit > 0 AND credit = 0) OR (credit > 0 AND debit = 0))
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`commission_rule` (
  `id` BINARY(16) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  `rate` DECIMAL(24,8) NOT NULL,
  `effective_at` DATETIME(6) NOT NULL,
  `status` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`status`,`effective_at`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`commission` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `order_id` BINARY(16) NOT NULL,
  `rule_id` BINARY(16) NULL,
  `order_line_id` BINARY(16) NULL,
  `target_app_id` BINARY(16) NULL,
  `source_category_id` BINARY(16) NULL,
  `tariff_version` BIGINT UNSIGNED NULL,
  `basis` DECIMAL(24,4) NOT NULL,
  `amount` DECIMAL(24,4) NOT NULL,
  `currency` CHAR(3) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`id`,`order_id`),
  UNIQUE KEY `u1` (`tenant_id`,`order_line_id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`order_id`),
  KEY `i3` (`rule_id`),
  KEY `i4` (`tenant_id`,`order_line_id`,`order_id`,`target_app_id`,`source_category_id`,`tariff_version`,`currency`),
  CONSTRAINT `ck_commission_0` CHECK (basis >= 0 AND amount >= 0 AND amount <= basis),
  CONSTRAINT `ck_commission_1` CHECK ((rule_id IS NOT NULL AND order_line_id IS NULL AND target_app_id IS NULL AND source_category_id IS NULL AND tariff_version IS NULL) OR (rule_id IS NULL AND order_line_id IS NOT NULL AND target_app_id IS NOT NULL AND source_category_id IS NOT NULL AND tariff_version IS NOT NULL))
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`settlement` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `provider_ref` VARCHAR(191) NOT NULL,
  `currency` CHAR(3) NOT NULL,
  `amount` DECIMAL(24,4) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `reconciled_at` DATETIME(6) NULL,
  `provider_code` VARCHAR(64) NOT NULL,
  `connection_ref` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`provider_code`,`connection_ref`,`provider_ref`),
  KEY `i0` (`tenant_id`,`state`,`reconciled_at`),
  KEY `i1` (`tenant_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`settlement_line` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `settlement_id` BINARY(16) NOT NULL,
  `order_id` BINARY(16) NOT NULL,
  `commission_id` BINARY(16) NOT NULL,
  `net_amount` DECIMAL(24,4) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`settlement_id`),
  KEY `i2` (`tenant_id`,`order_id`),
  KEY `i3` (`tenant_id`,`commission_id`),
  KEY `i4` (`tenant_id`,`commission_id`,`order_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`shipment` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `order_id` BINARY(16) NOT NULL,
  `provider_ref` VARCHAR(191) NOT NULL,
  `declared_value` DECIMAL(24,4) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`order_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`delivery_token` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `shipment_id` BINARY(16) NOT NULL,
  `hash` BINARY(32) NOT NULL,
  `expires_at` DATETIME(6) NOT NULL,
  `consumed_at` DATETIME(6) NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`shipment_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`return_case` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `order_id` BINARY(16) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `reason` VARCHAR(1024) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`id`,`order_id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`order_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`return_line` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `case_id` BINARY(16) NOT NULL,
  `order_line_id` BINARY(16) NOT NULL,
  `qty` DECIMAL(24,8) NOT NULL,
  `inspection` VARCHAR(191) NOT NULL,
  `restock_decision` VARCHAR(191) NOT NULL,
  `order_id` BINARY(16) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`case_id`,`order_line_id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`case_id`),
  KEY `i2` (`tenant_id`,`order_line_id`),
  KEY `i3` (`tenant_id`,`case_id`,`order_id`),
  KEY `i4` (`tenant_id`,`order_line_id`,`order_id`),
  CONSTRAINT `ck_return_line_0` CHECK (qty > 0)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`refund` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `return_id` BINARY(16) NOT NULL,
  `intent_id` BINARY(16) NOT NULL,
  `provider_ref` VARCHAR(191) NULL,
  `amount` DECIMAL(24,4) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `provider_code` VARCHAR(64) NOT NULL,
  `connection_ref` VARCHAR(191) NOT NULL,
  `order_id` BINARY(16) NOT NULL,
  `currency` CHAR(3) NOT NULL,
  `idempotency_ref` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`provider_code`,`connection_ref`,`provider_ref`),
  UNIQUE KEY `u1` (`tenant_id`,`idempotency_ref`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`return_id`),
  KEY `i3` (`intent_id`),
  KEY `i4` (`tenant_id`,`return_id`,`order_id`),
  KEY `i5` (`tenant_id`,`order_id`,`intent_id`,`currency`),
  KEY `i6` (`intent_id`,`provider_code`,`connection_ref`),
  CONSTRAINT `ck_refund_0` CHECK (amount > 0)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`dispute` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `order_id` BINARY(16) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `assigned_admin_id` BINARY(16) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`order_id`),
  KEY `i3` (`assigned_admin_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`thread` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `customer_id` BINARY(16) NOT NULL,
  `order_id` BINARY(16) NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`customer_id`),
  KEY `i3` (`tenant_id`,`order_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`message` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `thread_id` BINARY(16) NOT NULL,
  `sender_ref` BINARY(16) NOT NULL,
  `body_ref` BINARY(16) NOT NULL,
  `moderation_state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`thread_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`moderation_case` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `entity_type` VARCHAR(191) NOT NULL,
  `entity_ref` BINARY(16) NOT NULL,
  `reason` VARCHAR(1024) NOT NULL,
  `decision` VARCHAR(191) NOT NULL,
  `appeal_state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`special_offer` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `thread_id` BINARY(16) NOT NULL,
  `offer_id` BINARY(16) NOT NULL,
  `price` DECIMAL(24,4) NOT NULL,
  `expiry` DATETIME(6) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`thread_id`),
  KEY `i3` (`tenant_id`,`offer_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`review` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `order_line_id` BINARY(16) NOT NULL,
  `customer_id` BINARY(16) NOT NULL,
  `rating` BIGINT UNSIGNED NOT NULL,
  `content_ref` BINARY(16) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`order_line_id`),
  KEY `i3` (`customer_id`),
  CONSTRAINT `ck_review_0` CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`question` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `offer_id` BINARY(16) NOT NULL,
  `customer_id` BINARY(16) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `answer_ref` BINARY(16) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`offer_id`),
  KEY `i3` (`customer_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`favorite` (
  `customer_id` BINARY(16) NOT NULL,
  `tenant_id` BINARY(16) NOT NULL,
  `offer_id` BINARY(16) NOT NULL,
  `created_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`customer_id`,`tenant_id`,`offer_id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`customer_id`),
  KEY `i2` (`tenant_id`,`offer_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`notification_preference` (
  `customer_id` BINARY(16) NOT NULL,
  `channel` VARCHAR(191) NOT NULL,
  `topic` VARCHAR(191) NOT NULL,
  `enabled` TINYINT UNSIGNED NOT NULL,
  `consent_version` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`customer_id`,`channel`,`topic`),
  KEY `i0` (`customer_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`notification` (
  `id` BINARY(16) NOT NULL,
  `customer_id` BINARY(16) NOT NULL,
  `type` VARCHAR(191) NOT NULL,
  `payload_ref` BINARY(16) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`state`),
  KEY `i1` (`customer_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`campaign` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `kind` VARCHAR(191) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  `start_at` DATETIME(6) NOT NULL,
  `end_at` DATETIME(6) NOT NULL,
  `status` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`status`,`start_at`),
  KEY `i1` (`tenant_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`cms_page` (
  `id` BINARY(16) NOT NULL,
  `slug` VARCHAR(191) NOT NULL,
  `locale` VARCHAR(191) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `content_ref` BINARY(16) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`slug`,`locale`,`version`),
  KEY `i0` (`state`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`cms_menu_item` (
  `id` BINARY(16) NOT NULL,
  `parent_id` BINARY(16) NULL,
  `page_id` BINARY(16) NOT NULL,
  `order_no` BIGINT UNSIGNED NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`state`),
  KEY `i1` (`parent_id`),
  KEY `i2` (`page_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`b2b_request` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `variant_id` BINARY(16) NOT NULL,
  `unit` VARCHAR(191) NOT NULL,
  `requested_qty` DECIMAL(24,8) NOT NULL,
  `remaining_qty` DECIMAL(24,8) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`variant_id`),
  CONSTRAINT `ck_b2b_request_0` CHECK (remaining_qty >= 0 AND remaining_qty <= requested_qty)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`b2b_quote` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `request_ref` BINARY(16) NOT NULL,
  `offer_id` BINARY(16) NOT NULL,
  `quantity` DECIMAL(24,8) NOT NULL,
  `price` DECIMAL(24,4) NOT NULL,
  `expires_at` DATETIME(6) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`,`expires_at`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`offer_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`b2b_award` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `request_ref` BINARY(16) NOT NULL,
  `quote_ref` BINARY(16) NOT NULL,
  `reservation_ref` BINARY(16) NOT NULL,
  `qty` DECIMAL(24,8) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`warranty_case` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `order_line_id` BINARY(16) NOT NULL,
  `certificate_ref` BINARY(16) NOT NULL,
  `kind` VARCHAR(191) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`order_line_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`support_ticket` (
  `id` BINARY(16) NOT NULL,
  `customer_id` BINARY(16) NULL,
  `tenant_id` BINARY(16) NULL,
  `purpose` VARCHAR(191) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `protected_ref` BINARY(16) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`id`,`customer_id`),
  UNIQUE KEY `u1` (`id`,`tenant_id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`customer_id`),
  KEY `i2` (`tenant_id`),
  CONSTRAINT `ck_support_ticket_0` CHECK (customer_id IS NOT NULL OR tenant_id IS NOT NULL)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`support_message` (
  `id` BINARY(16) NOT NULL,
  `ticket_id` BINARY(16) NOT NULL,
  `sender_kind` VARCHAR(32) NOT NULL,
  `sender_customer_id` BINARY(16) NULL,
  `sender_tenant_id` BINARY(16) NULL,
  `sender_staff_id` BINARY(16) NULL,
  `sender_admin_id` BINARY(16) NULL,
  `ciphertext` MEDIUMBLOB NULL,
  `nonce` BINARY(12) NOT NULL,
  `auth_tag` BINARY(16) NOT NULL,
  `key_ref` BINARY(16) NOT NULL,
  `wrapped_key` MEDIUMBLOB NULL,
  `created_at` DATETIME(6) NOT NULL,
  `retention_until` DATETIME(6) NOT NULL,
  `redacted_at` DATETIME(6) NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`ticket_id`,`created_at`),
  KEY `i1` (`retention_until`),
  KEY `i2` (`sender_customer_id`),
  KEY `i3` (`sender_tenant_id`,`sender_staff_id`),
  KEY `i4` (`sender_admin_id`),
  CONSTRAINT `ck_support_message_0` CHECK ((sender_kind='buyer' AND sender_customer_id IS NOT NULL AND sender_tenant_id IS NULL AND sender_staff_id IS NULL AND sender_admin_id IS NULL) OR (sender_kind='seller' AND sender_customer_id IS NULL AND sender_tenant_id IS NOT NULL AND sender_staff_id IS NOT NULL AND sender_admin_id IS NULL) OR (sender_kind='support' AND sender_customer_id IS NULL AND ((sender_tenant_id IS NOT NULL AND sender_staff_id IS NOT NULL AND sender_admin_id IS NULL) OR (sender_tenant_id IS NULL AND sender_staff_id IS NULL AND sender_admin_id IS NOT NULL)))),
  CONSTRAINT `ck_support_message_1` CHECK ((redacted_at IS NULL AND ciphertext IS NOT NULL AND OCTET_LENGTH(ciphertext) > 0) OR (redacted_at IS NOT NULL AND ciphertext IS NULL)),
  CONSTRAINT `ck_support_message_2` CHECK (retention_until > created_at),
  CONSTRAINT `ck_support_message_3` CHECK (redacted_at IS NULL OR redacted_at >= created_at),
  CONSTRAINT `ck_support_message_4` CHECK (wrapped_key IS NULL OR OCTET_LENGTH(wrapped_key) <= 8192)
) ENGINE=InnoDB;
CREATE TABLE `k06_ops`.`idempotency_record` (
  `scope_hash` BINARY(32) NOT NULL,
  `key` VARCHAR(191) NOT NULL,
  `request_hash` BINARY(32) NOT NULL,
  `result_ref` BINARY(16) NULL,
  `state` VARCHAR(191) NOT NULL,
  `expires_at` DATETIME(6) NULL,
  PRIMARY KEY (`scope_hash`,`key`),
  KEY `i0` (`state`,`expires_at`)
) ENGINE=InnoDB;
CREATE TABLE `k06_ops`.`outbox_event` (
  `id` BINARY(16) NOT NULL,
  `scope_ref` VARCHAR(191) NOT NULL,
  `aggregate_ref` BINARY(16) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  `type` VARCHAR(191) NOT NULL,
  `payload_ref` BINARY(16) NOT NULL,
  `created_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`scope_ref`,`aggregate_ref`,`version`,`type`)
) ENGINE=InnoDB;
CREATE TABLE `k06_ops`.`inbox_event` (
  `source` VARCHAR(191) NOT NULL,
  `scope_ref` VARCHAR(191) NOT NULL,
  `event_id` VARCHAR(191) NOT NULL,
  `payload_hash` BINARY(32) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `processed_at` DATETIME(6) NULL,
  PRIMARY KEY (`source`,`scope_ref`,`event_id`),
  KEY `i0` (`state`,`processed_at`)
) ENGINE=InnoDB;
CREATE TABLE `k06_ops`.`queue_job` (
  `id` BINARY(16) NOT NULL,
  `event_id` BINARY(16) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `lease_until` DATETIME(6) NULL,
  `fence` BIGINT UNSIGNED NOT NULL,
  `attempts` BIGINT UNSIGNED NOT NULL,
  `next_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`state`,`next_at`),
  KEY `i1` (`event_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_ops`.`sync_device_cursor` (
  `tenant_id` BINARY(16) NOT NULL,
  `device_id` BINARY(16) NOT NULL,
  `last_contiguous_seq` BIGINT UNSIGNED NOT NULL,
  `epoch` BIGINT UNSIGNED NOT NULL,
  `last_hash` BINARY(32) NOT NULL,
  PRIMARY KEY (`tenant_id`,`device_id`),
  KEY `i0` (`tenant_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_ops`.`sync_event` (
  `tenant_id` BINARY(16) NOT NULL,
  `device_id` BINARY(16) NOT NULL,
  `seq` BIGINT UNSIGNED NOT NULL,
  `event_id` BINARY(16) NOT NULL,
  `hash` BINARY(32) NOT NULL,
  `prev_hash` BINARY(32) NOT NULL,
  `schema_version` BIGINT UNSIGNED NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`device_id`,`seq`),
  UNIQUE KEY `u0` (`tenant_id`,`device_id`,`event_id`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`device_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_ops`.`audit_event` (
  `id` BINARY(16) NOT NULL,
  `scope_ref` BINARY(16) NOT NULL,
  `actor_ref` BINARY(16) NOT NULL,
  `action` VARCHAR(191) NOT NULL,
  `result` VARCHAR(191) NOT NULL,
  `correlation` BINARY(16) NOT NULL,
  `digest` BINARY(32) NOT NULL,
  `at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_ops`.`release_manifest` (
  `id` BINARY(16) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  `platform` VARCHAR(191) NOT NULL,
  `artifact_digest` BINARY(32) NOT NULL,
  `signature_ref` BINARY(16) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`state`)
) ENGINE=InnoDB;
CREATE TABLE `k06_ops`.`diagnostics_event` (
  `id` BINARY(16) NOT NULL,
  `tenant_ref` BINARY(16) NOT NULL,
  `device_ref` BINARY(16) NOT NULL,
  `redacted_payload_ref` VARCHAR(191) NOT NULL,
  `consent_ref` BINARY(16) NOT NULL,
  `expires_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`tenant_ref`,`device_ref`),
  CONSTRAINT `fk_diagnostics_event_0` FOREIGN KEY (`tenant_ref`,`device_ref`) REFERENCES `k06_identity`.`device` (`tenant_id`,`id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_ops`.`backup_manifest` (
  `id` BINARY(16) NOT NULL,
  `scope_ref` BINARY(16) NOT NULL,
  `snapshot_ref` BINARY(16) NOT NULL,
  `binlog_pos` VARCHAR(191) NOT NULL,
  `checksum` BINARY(32) NOT NULL,
  `key_version` VARCHAR(191) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`state`)
) ENGINE=InnoDB;
CREATE TABLE `k06_ops`.`recovery_case` (
  `id` BINARY(16) NOT NULL,
  `epoch` BIGINT UNSIGNED NOT NULL,
  `manifest_ref` BINARY(16) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `approved_by` BINARY(16) NULL,
  `reconciliation_ref` BINARY(16) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`state`)
) ENGINE=InnoDB;
CREATE TABLE `k06_ops`.`support_grant` (
  `id` BINARY(16) NOT NULL,
  `tenant_ref` BINARY(16) NOT NULL,
  `device_ref` BINARY(16) NOT NULL,
  `expert_ref` VARCHAR(191) NOT NULL,
  `scope` VARCHAR(191) NOT NULL,
  `expires_at` DATETIME(6) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`state`,`expires_at`),
  KEY `i1` (`tenant_ref`,`device_ref`)
) ENGINE=InnoDB;
CREATE TABLE `k06_ops`.`support_audit` (
  `id` BINARY(16) NOT NULL,
  `grant_id` BINARY(16) NOT NULL,
  `action` VARCHAR(191) NOT NULL,
  `time` DATETIME(6) NOT NULL,
  `digest` BINARY(32) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`grant_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`public_offer_price_event` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `offer_id` BINARY(16) NOT NULL,
  `variant_id` BINARY(16) NOT NULL,
  `currency` CHAR(3) NOT NULL,
  `price` DECIMAL(24,4) NOT NULL,
  `offer_version` BIGINT UNSIGNED NOT NULL,
  `source` VARCHAR(191) NOT NULL,
  `published_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`offer_id`,`offer_version`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`offer_id`),
  KEY `i2` (`variant_id`),
  KEY `i3` (`tenant_id`,`offer_id`,`published_at`),
  KEY `i4` (`tenant_id`,`offer_id`,`variant_id`,`currency`),
  CONSTRAINT `ck_public_offer_price_event_0` CHECK (price >= 0),
  CONSTRAINT `ck_public_offer_price_event_1` CHECK (offer_version > 0)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`price_alert` (
  `id` BINARY(16) NOT NULL,
  `customer_id` BINARY(16) NOT NULL,
  `tenant_id` BINARY(16) NOT NULL,
  `offer_id` BINARY(16) NOT NULL,
  `currency` CHAR(3) NOT NULL,
  `kind` VARCHAR(191) NOT NULL,
  `target_price` DECIMAL(24,4) NULL,
  `state` VARCHAR(191) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u2` (`customer_id`,`tenant_id`,`id`),
  KEY `i0` (`tenant_id`,`state`,`created_at`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`customer_id`),
  KEY `i3` (`tenant_id`,`offer_id`),
  KEY `i4` (`customer_id`,`state`),
  KEY `i5` (`tenant_id`,`offer_id`,`state`),
  CONSTRAINT `ck_price_alert_0` CHECK (target_price IS NULL OR target_price >= 0),
  CONSTRAINT `ck_price_alert_1` CHECK ((kind = 'stock' AND target_price IS NULL) OR (kind = 'price' AND target_price IS NOT NULL))
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`alert_delivery` (
  `id` BINARY(16) NOT NULL,
  `customer_id` BINARY(16) NOT NULL,
  `tenant_id` BINARY(16) NOT NULL,
  `alert_id` BINARY(16) NOT NULL,
  `event_id` BINARY(16) NOT NULL,
  `channel` VARCHAR(191) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `attempts` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`customer_id`,`tenant_id`,`alert_id`,`event_id`,`channel`),
  KEY `i0` (`state`,`created_at`),
  KEY `i1` (`customer_id`,`tenant_id`,`alert_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`public_share_snapshot` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `offer_id` BINARY(16) NOT NULL,
  `offer_version` BIGINT UNSIGNED NOT NULL,
  `public_url` VARCHAR(1024) NOT NULL,
  `image_ref` BINARY(16) NOT NULL,
  `price` DECIMAL(24,4) NOT NULL,
  `currency` CHAR(3) NOT NULL,
  `expires_at` DATETIME(6) NOT NULL,
  `created_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`offer_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`seo_page_policy` (
  `id` BINARY(16) NOT NULL,
  `public_url` VARCHAR(1024) NOT NULL,
  `canonical_url` VARCHAR(1024) NOT NULL,
  `entity_ref` BINARY(16) NOT NULL,
  `title` VARCHAR(1024) NOT NULL,
  `description` VARCHAR(1024) NOT NULL,
  `indexable` TINYINT UNSIGNED NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  `updated_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`indexable`,`updated_at`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`url_redirect` (
  `id` BINARY(16) NOT NULL,
  `public_url` VARCHAR(1024) NOT NULL,
  `canonical_url` VARCHAR(1024) NOT NULL,
  `status_code` BIGINT UNSIGNED NOT NULL,
  `updated_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `ck_url_redirect_0` CHECK (status_code = 301)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`sitemap_manifest` (
  `id` BINARY(16) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `published_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`state`,`published_at`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`sitemap_segment` (
  `id` BINARY(16) NOT NULL,
  `manifest_id` BINARY(16) NOT NULL,
  `object_key` VARCHAR(1024) NOT NULL,
  `url_count` BIGINT UNSIGNED NOT NULL,
  `byte_count` BIGINT UNSIGNED NOT NULL,
  `digest` BINARY(32) NOT NULL,
  `updated_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`manifest_id`),
  CONSTRAINT `ck_sitemap_segment_0` CHECK (url_count <= 50000 AND byte_count <= 52428800)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`merchant_projection_status` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `offer_id` BINARY(16) NOT NULL,
  `offer_version` BIGINT UNSIGNED NOT NULL,
  `connection_ref` BINARY(16) NOT NULL,
  `destination` VARCHAR(191) NOT NULL,
  `country` CHAR(2) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `reason` VARCHAR(1024) NOT NULL,
  `updated_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`offer_id`,`connection_ref`,`destination`,`country`),
  KEY `i0` (`tenant_id`,`state`,`updated_at`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`offer_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`organic_metric_daily` (
  `id` BINARY(16) NOT NULL,
  `metric_date` DATE NOT NULL,
  `source` VARCHAR(191) NOT NULL,
  `dimension_hash` BINARY(32) NOT NULL,
  `dimensions` JSON NOT NULL,
  `clicks` BIGINT UNSIGNED NOT NULL,
  `impressions` BIGINT UNSIGNED NOT NULL,
  `sessions` BIGINT UNSIGNED NOT NULL,
  `purchases` BIGINT UNSIGNED NOT NULL,
  `revenue` DECIMAL(24,4) NOT NULL,
  `currency` CHAR(3) NOT NULL,
  `coverage` VARCHAR(191) NOT NULL,
  `updated_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`metric_date`,`source`,`dimension_hash`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`seo_health_issue` (
  `id` BINARY(16) NOT NULL,
  `public_url` VARCHAR(1024) NOT NULL,
  `code` VARCHAR(191) NOT NULL,
  `severity` VARCHAR(191) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `observed_at` DATETIME(6) NOT NULL,
  `resolved_at` DATETIME(6) NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`state`,`observed_at`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`analytics_consent` (
  `id` BINARY(16) NOT NULL,
  `customer_id` BINARY(16) NULL,
  `subject_hash` BINARY(32) NOT NULL,
  `consent_version` VARCHAR(191) NOT NULL,
  `enabled` TINYINT UNSIGNED NOT NULL,
  `recorded_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`customer_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`analytics_event` (
  `id` BINARY(16) NOT NULL,
  `event_type` VARCHAR(191) NOT NULL,
  `subject_hash` BINARY(32) NOT NULL,
  `consent_id` BINARY(16) NOT NULL,
  `order_ref` BINARY(16) NULL,
  `source` VARCHAR(191) NOT NULL,
  `occurred_at` DATETIME(6) NOT NULL,
  `amount` DECIMAL(24,4) NULL,
  `currency` CHAR(3) NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`consent_id`),
  KEY `i1` (`event_type`,`occurred_at`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`channel_route` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `binding_id` BINARY(16) NOT NULL,
  `connection_id` BINARY(16) NOT NULL,
  `app_id` BINARY(16) NOT NULL,
  `channel_code` VARCHAR(191) NOT NULL,
  `sector_code` VARCHAR(191) NOT NULL,
  `shop_ref` VARCHAR(191) NOT NULL,
  `kind` VARCHAR(191) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `policy_version` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`connection_id`,`channel_code`,`shop_ref`),
  KEY `i0` (`tenant_id`,`state`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`binding_id`),
  KEY `i3` (`tenant_id`,`connection_id`),
  KEY `i4` (`tenant_id`,`binding_id`,`app_id`),
  KEY `i5` (`tenant_id`,`binding_id`,`connection_id`),
  CONSTRAINT `ck_channel_route_0` CHECK (kind IN ('first_party','external'))
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`channel_event_receipt` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `route_id` BINARY(16) NOT NULL,
  `event_id` VARCHAR(191) NOT NULL,
  `external_order_id` VARCHAR(191) NOT NULL,
  `external_line_id` VARCHAR(191) NOT NULL,
  `payload_hash` BINARY(32) NOT NULL,
  `version` BIGINT UNSIGNED NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `received_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`route_id`,`event_id`),
  KEY `i0` (`tenant_id`,`state`,`received_at`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`route_id`)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`offline_lease` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `allocation_id` BINARY(16) NOT NULL,
  `device_id` BINARY(16) NOT NULL,
  `epoch` BIGINT UNSIGNED NOT NULL,
  `valid_from` DATETIME(6) NOT NULL,
  `expires_at` DATETIME(6) NOT NULL,
  `token_digest` BINARY(32) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `last_seq` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`allocation_id`),
  KEY `i0` (`tenant_id`,`state`,`expires_at`),
  KEY `i1` (`tenant_id`),
  KEY `i2` (`tenant_id`,`device_id`),
  KEY `i3` (`tenant_id`,`device_id`,`state`),
  KEY `i4` (`tenant_id`,`allocation_id`,`device_id`),
  CONSTRAINT `ck_offline_lease_0` CHECK (expires_at > valid_from),
  CONSTRAINT `ck_offline_lease_1` CHECK (epoch > 0)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`lease_close_receipt` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `lease_id` BINARY(16) NOT NULL,
  `last_seq` BIGINT UNSIGNED NOT NULL,
  `payload_hash` BINARY(32) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  `received_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`lease_id`),
  KEY `i0` (`tenant_id`,`state`,`received_at`),
  KEY `i1` (`tenant_id`)
) ENGINE=InnoDB;
ALTER TABLE `k06_identity`.`branch` ADD CONSTRAINT `fk_branch_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`warehouse` ADD CONSTRAINT `fk_warehouse_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`warehouse` ADD CONSTRAINT `fk_warehouse_1` FOREIGN KEY (`tenant_id`,`branch_id`) REFERENCES `k06_identity`.`branch` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`staff` ADD CONSTRAINT `fk_staff_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`staff_branch` ADD CONSTRAINT `fk_staff_branch_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`staff_branch` ADD CONSTRAINT `fk_staff_branch_1` FOREIGN KEY (`tenant_id`,`staff_id`) REFERENCES `k06_identity`.`staff` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`staff_branch` ADD CONSTRAINT `fk_staff_branch_2` FOREIGN KEY (`tenant_id`,`branch_id`) REFERENCES `k06_identity`.`branch` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`role` ADD CONSTRAINT `fk_role_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`role_permission` ADD CONSTRAINT `fk_role_permission_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`role_permission` ADD CONSTRAINT `fk_role_permission_1` FOREIGN KEY (`tenant_id`,`role_id`) REFERENCES `k06_identity`.`role` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`role_permission` ADD CONSTRAINT `fk_role_permission_2` FOREIGN KEY (`permission_id`) REFERENCES `k06_identity`.`permission` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`staff_role` ADD CONSTRAINT `fk_staff_role_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`staff_role` ADD CONSTRAINT `fk_staff_role_1` FOREIGN KEY (`tenant_id`,`staff_id`) REFERENCES `k06_identity`.`staff` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`staff_role` ADD CONSTRAINT `fk_staff_role_2` FOREIGN KEY (`tenant_id`,`role_id`) REFERENCES `k06_identity`.`role` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`staff_role` ADD CONSTRAINT `fk_staff_role_3` FOREIGN KEY (`tenant_id`,`branch_id`) REFERENCES `k06_identity`.`branch` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`device` ADD CONSTRAINT `fk_device_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`device` ADD CONSTRAINT `fk_device_1` FOREIGN KEY (`tenant_id`,`branch_id`) REFERENCES `k06_identity`.`branch` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`staff_session` ADD CONSTRAINT `fk_staff_session_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`staff_session` ADD CONSTRAINT `fk_staff_session_1` FOREIGN KEY (`tenant_id`,`staff_id`) REFERENCES `k06_identity`.`staff` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`staff_session` ADD CONSTRAINT `fk_staff_session_2` FOREIGN KEY (`tenant_id`,`device_id`) REFERENCES `k06_identity`.`device` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`mfa_factor` ADD CONSTRAINT `fk_mfa_factor_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`mfa_factor` ADD CONSTRAINT `fk_mfa_factor_1` FOREIGN KEY (`tenant_id`,`staff_id`) REFERENCES `k06_identity`.`staff` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`seller_application` ADD CONSTRAINT `fk_seller_application_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`seller_application` ADD CONSTRAINT `fk_seller_application_1` FOREIGN KEY (`tenant_id`,`branch_id`) REFERENCES `k06_identity`.`branch` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`verification_document` ADD CONSTRAINT `fk_verification_document_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`verification_document` ADD CONSTRAINT `fk_verification_document_1` FOREIGN KEY (`tenant_id`,`application_id`) REFERENCES `k06_identity`.`seller_application` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`customer_session` ADD CONSTRAINT `fk_customer_session_0` FOREIGN KEY (`customer_id`) REFERENCES `k06_identity`.`customer` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`customer_mfa` ADD CONSTRAINT `fk_customer_mfa_0` FOREIGN KEY (`customer_id`) REFERENCES `k06_identity`.`customer` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`admin_session` ADD CONSTRAINT `fk_admin_session_0` FOREIGN KEY (`admin_id`) REFERENCES `k06_identity`.`platform_admin` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`admin_mfa` ADD CONSTRAINT `fk_admin_mfa_0` FOREIGN KEY (`admin_id`) REFERENCES `k06_identity`.`platform_admin` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`admin_role_member` ADD CONSTRAINT `fk_admin_role_member_0` FOREIGN KEY (`admin_id`) REFERENCES `k06_identity`.`platform_admin` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`admin_role_member` ADD CONSTRAINT `fk_admin_role_member_1` FOREIGN KEY (`role_id`) REFERENCES `k06_identity`.`admin_role` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`admin_role_permission` ADD CONSTRAINT `fk_admin_role_permission_0` FOREIGN KEY (`role_id`) REFERENCES `k06_identity`.`admin_role` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_identity`.`admin_role_permission` ADD CONSTRAINT `fk_admin_role_permission_1` FOREIGN KEY (`permission_id`) REFERENCES `k06_identity`.`permission` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_catalog`.`category` ADD CONSTRAINT `fk_category_0` FOREIGN KEY (`parent_id`) REFERENCES `k06_catalog`.`category` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_catalog`.`attribute_value` ADD CONSTRAINT `fk_attribute_value_0` FOREIGN KEY (`attribute_id`) REFERENCES `k06_catalog`.`attribute` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_catalog`.`category_attribute` ADD CONSTRAINT `fk_category_attribute_0` FOREIGN KEY (`category_id`) REFERENCES `k06_catalog`.`category` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_catalog`.`category_attribute` ADD CONSTRAINT `fk_category_attribute_1` FOREIGN KEY (`attribute_id`) REFERENCES `k06_catalog`.`attribute` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_catalog`.`purity` ADD CONSTRAINT `fk_purity_0` FOREIGN KEY (`metal_id`) REFERENCES `k06_catalog`.`metal` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_catalog`.`canonical_product` ADD CONSTRAINT `fk_canonical_product_0` FOREIGN KEY (`category_id`) REFERENCES `k06_catalog`.`category` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_catalog`.`canonical_variant` ADD CONSTRAINT `fk_canonical_variant_0` FOREIGN KEY (`product_id`) REFERENCES `k06_catalog`.`canonical_product` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_catalog`.`variant_attribute` ADD CONSTRAINT `fk_variant_attribute_0` FOREIGN KEY (`variant_id`) REFERENCES `k06_catalog`.`canonical_variant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_catalog`.`variant_attribute` ADD CONSTRAINT `fk_variant_attribute_1` FOREIGN KEY (`attribute_id`) REFERENCES `k06_catalog`.`attribute` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_catalog`.`variant_attribute` ADD CONSTRAINT `fk_variant_attribute_2` FOREIGN KEY (`value_id`) REFERENCES `k06_catalog`.`attribute_value` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_catalog`.`sarrafiye_spec` ADD CONSTRAINT `fk_sarrafiye_spec_0` FOREIGN KEY (`variant_id`) REFERENCES `k06_catalog`.`canonical_variant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_catalog`.`sarrafiye_spec` ADD CONSTRAINT `fk_sarrafiye_spec_1` FOREIGN KEY (`purity_id`) REFERENCES `k06_catalog`.`purity` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`product` ADD CONSTRAINT `fk_product_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`product` ADD CONSTRAINT `fk_product_1` FOREIGN KEY (`variant_id`) REFERENCES `k06_catalog`.`canonical_variant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`product_certificate` ADD CONSTRAINT `fk_product_certificate_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`product_certificate` ADD CONSTRAINT `fk_product_certificate_1` FOREIGN KEY (`tenant_id`,`product_id`) REFERENCES `k06_erp`.`product` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`product_certificate` ADD CONSTRAINT `fk_product_certificate_2` FOREIGN KEY (`type_id`) REFERENCES `k06_catalog`.`certificate_type` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`product_measurement` ADD CONSTRAINT `fk_product_measurement_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`product_measurement` ADD CONSTRAINT `fk_product_measurement_1` FOREIGN KEY (`tenant_id`,`product_id`) REFERENCES `k06_erp`.`product` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`product_measurement` ADD CONSTRAINT `fk_product_measurement_2` FOREIGN KEY (`purity_id`) REFERENCES `k06_catalog`.`purity` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`product_media` ADD CONSTRAINT `fk_product_media_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`product_media` ADD CONSTRAINT `fk_product_media_1` FOREIGN KEY (`tenant_id`,`product_id`) REFERENCES `k06_erp`.`product` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`product_media` ADD CONSTRAINT `fk_product_media_2` FOREIGN KEY (`media_id`) REFERENCES `k06_catalog`.`media_asset` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`publication` ADD CONSTRAINT `fk_publication_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`publication` ADD CONSTRAINT `fk_publication_1` FOREIGN KEY (`tenant_id`,`product_id`) REFERENCES `k06_erp`.`product` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`inventory_unit` ADD CONSTRAINT `fk_inventory_unit_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`inventory_unit` ADD CONSTRAINT `fk_inventory_unit_1` FOREIGN KEY (`tenant_id`,`product_id`) REFERENCES `k06_erp`.`product` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`inventory_unit` ADD CONSTRAINT `fk_inventory_unit_2` FOREIGN KEY (`tenant_id`,`warehouse_id`) REFERENCES `k06_identity`.`warehouse` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`inventory_unit` ADD CONSTRAINT `fk_inventory_unit_3` FOREIGN KEY (`tenant_id`,`lot_id`) REFERENCES `k06_erp`.`inventory_lot` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`inventory_lot` ADD CONSTRAINT `fk_inventory_lot_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`inventory_lot` ADD CONSTRAINT `fk_inventory_lot_1` FOREIGN KEY (`tenant_id`,`product_id`) REFERENCES `k06_erp`.`product` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`inventory_lot` ADD CONSTRAINT `fk_inventory_lot_2` FOREIGN KEY (`tenant_id`,`supplier_party_id`) REFERENCES `k06_erp`.`private_party` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`stock_bucket` ADD CONSTRAINT `fk_stock_bucket_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`stock_bucket` ADD CONSTRAINT `fk_stock_bucket_1` FOREIGN KEY (`tenant_id`,`product_id`) REFERENCES `k06_erp`.`product` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`stock_bucket` ADD CONSTRAINT `fk_stock_bucket_2` FOREIGN KEY (`tenant_id`,`warehouse_id`) REFERENCES `k06_identity`.`warehouse` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`stock_movement` ADD CONSTRAINT `fk_stock_movement_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`stock_movement` ADD CONSTRAINT `fk_stock_movement_1` FOREIGN KEY (`tenant_id`,`unit_id`) REFERENCES `k06_erp`.`inventory_unit` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`stock_movement` ADD CONSTRAINT `fk_stock_movement_2` FOREIGN KEY (`tenant_id`,`bucket_id`) REFERENCES `k06_erp`.`stock_bucket` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`stock_movement` ADD CONSTRAINT `fk_stock_movement_3` FOREIGN KEY (`tenant_id`,`source_tx_id`) REFERENCES `k06_erp`.`business_tx` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`stock_allocation` ADD CONSTRAINT `fk_stock_allocation_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`stock_allocation` ADD CONSTRAINT `fk_stock_allocation_1` FOREIGN KEY (`tenant_id`,`bucket_id`) REFERENCES `k06_erp`.`stock_bucket` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`stock_allocation` ADD CONSTRAINT `fk_stock_allocation_2` FOREIGN KEY (`tenant_id`,`unit_id`) REFERENCES `k06_erp`.`inventory_unit` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`serial_claim` ADD CONSTRAINT `fk_serial_claim_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`serial_claim` ADD CONSTRAINT `fk_serial_claim_1` FOREIGN KEY (`tenant_id`,`unit_id`) REFERENCES `k06_erp`.`inventory_unit` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`serial_claim` ADD CONSTRAINT `fk_serial_claim_2` FOREIGN KEY (`tenant_id`,`allocation_id`) REFERENCES `k06_erp`.`stock_allocation` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`serial_claim` ADD CONSTRAINT `fk_serial_claim_3` FOREIGN KEY (`tenant_id`,`allocation_id`,`unit_id`) REFERENCES `k06_erp`.`stock_allocation` (`tenant_id`,`id`,`unit_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`reservation` ADD CONSTRAINT `fk_reservation_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`reservation` ADD CONSTRAINT `fk_reservation_1` FOREIGN KEY (`tenant_id`,`allocation_id`) REFERENCES `k06_erp`.`stock_allocation` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`transfer` ADD CONSTRAINT `fk_transfer_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`transfer` ADD CONSTRAINT `fk_transfer_1` FOREIGN KEY (`tenant_id`,`from_warehouse_id`) REFERENCES `k06_identity`.`warehouse` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`transfer` ADD CONSTRAINT `fk_transfer_2` FOREIGN KEY (`tenant_id`,`to_warehouse_id`) REFERENCES `k06_identity`.`warehouse` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`transfer_line` ADD CONSTRAINT `fk_transfer_line_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`transfer_line` ADD CONSTRAINT `fk_transfer_line_1` FOREIGN KEY (`tenant_id`,`transfer_id`) REFERENCES `k06_erp`.`transfer` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`transfer_line` ADD CONSTRAINT `fk_transfer_line_2` FOREIGN KEY (`tenant_id`,`unit_id`) REFERENCES `k06_erp`.`inventory_unit` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`count_session` ADD CONSTRAINT `fk_count_session_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`count_session` ADD CONSTRAINT `fk_count_session_1` FOREIGN KEY (`tenant_id`,`warehouse_id`) REFERENCES `k06_identity`.`warehouse` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`count_session` ADD CONSTRAINT `fk_count_session_2` FOREIGN KEY (`tenant_id`,`approved_by`) REFERENCES `k06_identity`.`staff` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`count_line` ADD CONSTRAINT `fk_count_line_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`count_line` ADD CONSTRAINT `fk_count_line_1` FOREIGN KEY (`tenant_id`,`count_id`) REFERENCES `k06_erp`.`count_session` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`count_line` ADD CONSTRAINT `fk_count_line_2` FOREIGN KEY (`tenant_id`,`unit_id`) REFERENCES `k06_erp`.`inventory_unit` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`private_party` ADD CONSTRAINT `fk_private_party_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`business_tx` ADD CONSTRAINT `fk_business_tx_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`business_tx` ADD CONSTRAINT `fk_business_tx_1` FOREIGN KEY (`tenant_id`,`branch_id`) REFERENCES `k06_identity`.`branch` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`business_tx` ADD CONSTRAINT `fk_business_tx_2` FOREIGN KEY (`tenant_id`,`actor_id`) REFERENCES `k06_identity`.`staff` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`business_tx` ADD CONSTRAINT `fk_business_tx_3` FOREIGN KEY (`tenant_id`,`reversed_tx_id`) REFERENCES `k06_erp`.`business_tx` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`business_line` ADD CONSTRAINT `fk_business_line_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`business_line` ADD CONSTRAINT `fk_business_line_1` FOREIGN KEY (`tenant_id`,`tx_id`) REFERENCES `k06_erp`.`business_tx` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`business_line` ADD CONSTRAINT `fk_business_line_2` FOREIGN KEY (`tenant_id`,`product_id`) REFERENCES `k06_erp`.`product` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`business_line` ADD CONSTRAINT `fk_business_line_3` FOREIGN KEY (`tenant_id`,`measurement_id`) REFERENCES `k06_erp`.`product_measurement` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`business_line` ADD CONSTRAINT `fk_business_line_4` FOREIGN KEY (`tenant_id`,`rate_id`) REFERENCES `k06_erp`.`rate_snapshot` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`payment_leg` ADD CONSTRAINT `fk_payment_leg_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`payment_leg` ADD CONSTRAINT `fk_payment_leg_1` FOREIGN KEY (`tenant_id`,`tx_id`) REFERENCES `k06_erp`.`business_tx` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`ledger_account` ADD CONSTRAINT `fk_ledger_account_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`ledger_account` ADD CONSTRAINT `fk_ledger_account_1` FOREIGN KEY (`tenant_id`,`branch_id`) REFERENCES `k06_identity`.`branch` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`ledger_account` ADD CONSTRAINT `fk_ledger_account_2` FOREIGN KEY (`tenant_id`,`party_id`) REFERENCES `k06_erp`.`private_party` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`journal` ADD CONSTRAINT `fk_journal_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`journal` ADD CONSTRAINT `fk_journal_1` FOREIGN KEY (`tenant_id`,`tx_id`) REFERENCES `k06_erp`.`business_tx` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`journal` ADD CONSTRAINT `fk_journal_2` FOREIGN KEY (`tenant_id`,`reversal_of`) REFERENCES `k06_erp`.`journal` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`journal_line` ADD CONSTRAINT `fk_journal_line_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`journal_line` ADD CONSTRAINT `fk_journal_line_1` FOREIGN KEY (`tenant_id`,`journal_id`) REFERENCES `k06_erp`.`journal` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`journal_line` ADD CONSTRAINT `fk_journal_line_2` FOREIGN KEY (`tenant_id`,`account_id`) REFERENCES `k06_erp`.`ledger_account` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`journal_line` ADD CONSTRAINT `fk_journal_line_3` FOREIGN KEY (`tenant_id`,`journal_id`,`unit_code`) REFERENCES `k06_erp`.`journal` (`tenant_id`,`id`,`unit_code`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`journal_line` ADD CONSTRAINT `fk_journal_line_4` FOREIGN KEY (`tenant_id`,`account_id`,`unit_code`) REFERENCES `k06_erp`.`ledger_account` (`tenant_id`,`id`,`unit_code`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`cash_shift` ADD CONSTRAINT `fk_cash_shift_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`cash_shift` ADD CONSTRAINT `fk_cash_shift_1` FOREIGN KEY (`tenant_id`,`branch_id`) REFERENCES `k06_identity`.`branch` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`cash_shift` ADD CONSTRAINT `fk_cash_shift_2` FOREIGN KEY (`tenant_id`,`staff_id`) REFERENCES `k06_identity`.`staff` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`cash_shift` ADD CONSTRAINT `fk_cash_shift_3` FOREIGN KEY (`tenant_id`,`close_count_id`) REFERENCES `k06_erp`.`count_session` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`cash_shift_balance` ADD CONSTRAINT `fk_cash_shift_balance_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`cash_shift_balance` ADD CONSTRAINT `fk_cash_shift_balance_1` FOREIGN KEY (`tenant_id`,`shift_id`) REFERENCES `k06_erp`.`cash_shift` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`bank_connection_ref` ADD CONSTRAINT `fk_bank_connection_ref_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`bank_entry` ADD CONSTRAINT `fk_bank_entry_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`bank_entry` ADD CONSTRAINT `fk_bank_entry_1` FOREIGN KEY (`tenant_id`,`bank_connection_id`) REFERENCES `k06_erp`.`bank_connection_ref` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`bank_match` ADD CONSTRAINT `fk_bank_match_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`bank_match` ADD CONSTRAINT `fk_bank_match_1` FOREIGN KEY (`tenant_id`,`bank_entry_id`) REFERENCES `k06_erp`.`bank_entry` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`bank_match` ADD CONSTRAINT `fk_bank_match_2` FOREIGN KEY (`tenant_id`,`tx_id`) REFERENCES `k06_erp`.`business_tx` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`bank_match` ADD CONSTRAINT `fk_bank_match_3` FOREIGN KEY (`tenant_id`,`approved_by`) REFERENCES `k06_identity`.`staff` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`fiscal_document` ADD CONSTRAINT `fk_fiscal_document_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`fiscal_document` ADD CONSTRAINT `fk_fiscal_document_1` FOREIGN KEY (`tenant_id`,`tx_id`) REFERENCES `k06_erp`.`business_tx` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`custody` ADD CONSTRAINT `fk_custody_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`custody` ADD CONSTRAINT `fk_custody_1` FOREIGN KEY (`tenant_id`,`owner_party_id`) REFERENCES `k06_erp`.`private_party` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`custody` ADD CONSTRAINT `fk_custody_2` FOREIGN KEY (`tenant_id`,`measurement_id`) REFERENCES `k06_erp`.`product_measurement` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`custody_movement` ADD CONSTRAINT `fk_custody_movement_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`custody_movement` ADD CONSTRAINT `fk_custody_movement_1` FOREIGN KEY (`tenant_id`,`custody_id`) REFERENCES `k06_erp`.`custody` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`custody_movement` ADD CONSTRAINT `fk_custody_movement_2` FOREIGN KEY (`tenant_id`,`actor_id`) REFERENCES `k06_identity`.`staff` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`refinery_batch` ADD CONSTRAINT `fk_refinery_batch_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`refinery_batch` ADD CONSTRAINT `fk_refinery_batch_1` FOREIGN KEY (`tenant_id`,`party_id`) REFERENCES `k06_erp`.`private_party` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`refinery_line` ADD CONSTRAINT `fk_refinery_line_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`refinery_line` ADD CONSTRAINT `fk_refinery_line_1` FOREIGN KEY (`tenant_id`,`batch_id`) REFERENCES `k06_erp`.`refinery_batch` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`refinery_line` ADD CONSTRAINT `fk_refinery_line_2` FOREIGN KEY (`tenant_id`,`lot_id`) REFERENCES `k06_erp`.`inventory_lot` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`recipe` ADD CONSTRAINT `fk_recipe_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`recipe` ADD CONSTRAINT `fk_recipe_1` FOREIGN KEY (`tenant_id`,`product_id`) REFERENCES `k06_erp`.`product` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`recipe_line` ADD CONSTRAINT `fk_recipe_line_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`recipe_line` ADD CONSTRAINT `fk_recipe_line_1` FOREIGN KEY (`tenant_id`,`recipe_id`) REFERENCES `k06_erp`.`recipe` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`recipe_line` ADD CONSTRAINT `fk_recipe_line_2` FOREIGN KEY (`tenant_id`,`material_product_id`) REFERENCES `k06_erp`.`product` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`work_order` ADD CONSTRAINT `fk_work_order_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`work_order` ADD CONSTRAINT `fk_work_order_1` FOREIGN KEY (`tenant_id`,`recipe_id`) REFERENCES `k06_erp`.`recipe` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`work_order` ADD CONSTRAINT `fk_work_order_2` FOREIGN KEY (`tenant_id`,`custody_id`) REFERENCES `k06_erp`.`custody` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`work_order` ADD CONSTRAINT `fk_work_order_3` FOREIGN KEY (`tenant_id`,`party_id`) REFERENCES `k06_erp`.`private_party` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`work_step` ADD CONSTRAINT `fk_work_step_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`work_step` ADD CONSTRAINT `fk_work_step_1` FOREIGN KEY (`tenant_id`,`work_order_id`) REFERENCES `k06_erp`.`work_order` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`work_step` ADD CONSTRAINT `fk_work_step_2` FOREIGN KEY (`tenant_id`,`accepted_by`) REFERENCES `k06_identity`.`staff` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`work_material` ADD CONSTRAINT `fk_work_material_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`work_material` ADD CONSTRAINT `fk_work_material_1` FOREIGN KEY (`tenant_id`,`work_step_id`) REFERENCES `k06_erp`.`work_step` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`work_material` ADD CONSTRAINT `fk_work_material_2` FOREIGN KEY (`tenant_id`,`lot_id`) REFERENCES `k06_erp`.`inventory_lot` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`quality_case` ADD CONSTRAINT `fk_quality_case_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`quality_case` ADD CONSTRAINT `fk_quality_case_1` FOREIGN KEY (`tenant_id`,`work_order_id`) REFERENCES `k06_erp`.`work_order` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`quality_case` ADD CONSTRAINT `fk_quality_case_2` FOREIGN KEY (`tenant_id`,`step_id`) REFERENCES `k06_erp`.`work_step` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`staff_incentive` ADD CONSTRAINT `fk_staff_incentive_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`staff_incentive` ADD CONSTRAINT `fk_staff_incentive_1` FOREIGN KEY (`tenant_id`,`staff_id`) REFERENCES `k06_identity`.`staff` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`staff_incentive` ADD CONSTRAINT `fk_staff_incentive_2` FOREIGN KEY (`tenant_id`,`tx_id`) REFERENCES `k06_erp`.`business_tx` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`loyalty_event` ADD CONSTRAINT `fk_loyalty_event_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`loyalty_event` ADD CONSTRAINT `fk_loyalty_event_1` FOREIGN KEY (`tenant_id`,`party_id`) REFERENCES `k06_erp`.`private_party` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`loyalty_event` ADD CONSTRAINT `fk_loyalty_event_2` FOREIGN KEY (`tenant_id`,`tx_id`) REFERENCES `k06_erp`.`business_tx` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`deposit` ADD CONSTRAINT `fk_deposit_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`deposit` ADD CONSTRAINT `fk_deposit_1` FOREIGN KEY (`tenant_id`,`party_id`) REFERENCES `k06_erp`.`private_party` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`deposit` ADD CONSTRAINT `fk_deposit_2` FOREIGN KEY (`tenant_id`,`work_order_id`) REFERENCES `k06_erp`.`work_order` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`deposit` ADD CONSTRAINT `fk_deposit_3` FOREIGN KEY (`tenant_id`,`rate_id`) REFERENCES `k06_erp`.`rate_snapshot` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`rate_snapshot` ADD CONSTRAINT `fk_rate_snapshot_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`rate_snapshot` ADD CONSTRAINT `fk_rate_snapshot_1` FOREIGN KEY (`metal_id`) REFERENCES `k06_catalog`.`metal` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`price_rule` ADD CONSTRAINT `fk_price_rule_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`price_rule` ADD CONSTRAINT `fk_price_rule_1` FOREIGN KEY (`tenant_id`,`product_id`) REFERENCES `k06_erp`.`product` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`price_state` ADD CONSTRAINT `fk_price_state_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`price_state` ADD CONSTRAINT `fk_price_state_1` FOREIGN KEY (`tenant_id`,`product_id`) REFERENCES `k06_erp`.`product` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`price_state` ADD CONSTRAINT `fk_price_state_2` FOREIGN KEY (`tenant_id`,`rule_id`) REFERENCES `k06_erp`.`price_rule` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`price_state` ADD CONSTRAINT `fk_price_state_3` FOREIGN KEY (`tenant_id`,`rate_id`) REFERENCES `k06_erp`.`rate_snapshot` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`price_state` ADD CONSTRAINT `fk_price_state_4` FOREIGN KEY (`tenant_id`,`rule_id`,`product_id`,`channel`) REFERENCES `k06_erp`.`price_rule` (`tenant_id`,`id`,`product_id`,`channel`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`integration_binding` ADD CONSTRAINT `fk_integration_binding_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`integration_connection` ADD CONSTRAINT `fk_integration_connection_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`integration_connection` ADD CONSTRAINT `fk_integration_connection_1` FOREIGN KEY (`tenant_id`,`binding_id`) REFERENCES `k06_erp`.`integration_binding` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`external_mapping` ADD CONSTRAINT `fk_external_mapping_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`external_mapping` ADD CONSTRAINT `fk_external_mapping_1` FOREIGN KEY (`tenant_id`,`connection_id`) REFERENCES `k06_erp`.`integration_connection` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`external_mapping` ADD CONSTRAINT `fk_external_mapping_2` FOREIGN KEY (`tenant_id`,`product_id`) REFERENCES `k06_erp`.`product` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`external_order_ref` ADD CONSTRAINT `fk_external_order_ref_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`external_order_ref` ADD CONSTRAINT `fk_external_order_ref_1` FOREIGN KEY (`tenant_id`,`connection_id`) REFERENCES `k06_erp`.`integration_connection` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`external_order_ref` ADD CONSTRAINT `fk_external_order_ref_2` FOREIGN KEY (`tenant_id`,`allocation_id`) REFERENCES `k06_erp`.`stock_allocation` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`external_order_ref` ADD CONSTRAINT `fk_external_order_ref_3` FOREIGN KEY (`tenant_id`,`tx_id`) REFERENCES `k06_erp`.`business_tx` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`import_batch` ADD CONSTRAINT `fk_import_batch_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`import_batch` ADD CONSTRAINT `fk_import_batch_1` FOREIGN KEY (`tenant_id`,`approved_by`) REFERENCES `k06_identity`.`staff` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`equipment` ADD CONSTRAINT `fk_equipment_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`equipment` ADD CONSTRAINT `fk_equipment_1` FOREIGN KEY (`tenant_id`,`branch_id`) REFERENCES `k06_identity`.`branch` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`training_session` ADD CONSTRAINT `fk_training_session_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`training_session` ADD CONSTRAINT `fk_training_session_1` FOREIGN KEY (`tenant_id`,`staff_id`) REFERENCES `k06_identity`.`staff` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`seller_public` ADD CONSTRAINT `fk_seller_public_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`offer` ADD CONSTRAINT `fk_offer_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`offer` ADD CONSTRAINT `fk_offer_1` FOREIGN KEY (`tenant_id`,`seller_id`) REFERENCES `k06_commerce`.`seller_public` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`offer` ADD CONSTRAINT `fk_offer_2` FOREIGN KEY (`variant_id`) REFERENCES `k06_catalog`.`canonical_variant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`offer_stock` ADD CONSTRAINT `fk_offer_stock_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`offer_stock` ADD CONSTRAINT `fk_offer_stock_1` FOREIGN KEY (`tenant_id`,`offer_id`) REFERENCES `k06_commerce`.`offer` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`offer_media` ADD CONSTRAINT `fk_offer_media_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`offer_media` ADD CONSTRAINT `fk_offer_media_1` FOREIGN KEY (`tenant_id`,`offer_id`) REFERENCES `k06_commerce`.`offer` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`offer_media` ADD CONSTRAINT `fk_offer_media_2` FOREIGN KEY (`media_id`) REFERENCES `k06_catalog`.`media_asset` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`cart` ADD CONSTRAINT `fk_cart_0` FOREIGN KEY (`customer_id`) REFERENCES `k06_identity`.`customer` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`cart_line` ADD CONSTRAINT `fk_cart_line_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`cart_line` ADD CONSTRAINT `fk_cart_line_1` FOREIGN KEY (`cart_id`,`customer_id`) REFERENCES `k06_commerce`.`cart` (`id`,`customer_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`cart_line` ADD CONSTRAINT `fk_cart_line_2` FOREIGN KEY (`tenant_id`,`offer_id`) REFERENCES `k06_commerce`.`offer` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`checkout` ADD CONSTRAINT `fk_checkout_0` FOREIGN KEY (`cart_id`) REFERENCES `k06_commerce`.`cart` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`checkout` ADD CONSTRAINT `fk_checkout_1` FOREIGN KEY (`customer_id`) REFERENCES `k06_identity`.`customer` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`checkout` ADD CONSTRAINT `fk_checkout_2` FOREIGN KEY (`cart_id`,`customer_id`) REFERENCES `k06_commerce`.`cart` (`id`,`customer_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`customer_address` ADD CONSTRAINT `fk_customer_address_0` FOREIGN KEY (`customer_id`) REFERENCES `k06_identity`.`customer` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`order_header` ADD CONSTRAINT `fk_order_header_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`order_header` ADD CONSTRAINT `fk_order_header_1` FOREIGN KEY (`checkout_id`) REFERENCES `k06_commerce`.`checkout` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`order_header` ADD CONSTRAINT `fk_order_header_2` FOREIGN KEY (`customer_id`) REFERENCES `k06_identity`.`customer` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`order_header` ADD CONSTRAINT `fk_order_header_3` FOREIGN KEY (`address_ref`) REFERENCES `k06_commerce`.`customer_address` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`order_header` ADD CONSTRAINT `fk_order_header_4` FOREIGN KEY (`checkout_id`,`customer_id`) REFERENCES `k06_commerce`.`checkout` (`id`,`customer_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`order_header` ADD CONSTRAINT `fk_order_header_5` FOREIGN KEY (`address_ref`,`customer_id`) REFERENCES `k06_commerce`.`customer_address` (`id`,`customer_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`order_line` ADD CONSTRAINT `fk_order_line_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`order_line` ADD CONSTRAINT `fk_order_line_1` FOREIGN KEY (`tenant_id`,`order_id`) REFERENCES `k06_commerce`.`order_header` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`order_line` ADD CONSTRAINT `fk_order_line_2` FOREIGN KEY (`tenant_id`,`offer_id`) REFERENCES `k06_commerce`.`offer` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`payment_intent` ADD CONSTRAINT `fk_payment_intent_0` FOREIGN KEY (`checkout_id`) REFERENCES `k06_commerce`.`checkout` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`payment_event` ADD CONSTRAINT `fk_payment_event_0` FOREIGN KEY (`intent_id`) REFERENCES `k06_commerce`.`payment_intent` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`payment_event` ADD CONSTRAINT `fk_payment_event_1` FOREIGN KEY (`intent_id`,`provider_code`,`connection_ref`) REFERENCES `k06_commerce`.`payment_intent` (`id`,`provider_code`,`connection_ref`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`payment_allocation` ADD CONSTRAINT `fk_payment_allocation_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`payment_allocation` ADD CONSTRAINT `fk_payment_allocation_1` FOREIGN KEY (`tenant_id`,`order_id`) REFERENCES `k06_commerce`.`order_header` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`payment_allocation` ADD CONSTRAINT `fk_payment_allocation_2` FOREIGN KEY (`intent_id`) REFERENCES `k06_commerce`.`payment_intent` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`payment_allocation` ADD CONSTRAINT `fk_payment_allocation_3` FOREIGN KEY (`tenant_id`,`order_id`,`checkout_id`,`currency`) REFERENCES `k06_commerce`.`order_header` (`tenant_id`,`id`,`checkout_id`,`currency`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`payment_allocation` ADD CONSTRAINT `fk_payment_allocation_4` FOREIGN KEY (`intent_id`,`checkout_id`,`currency`) REFERENCES `k06_commerce`.`payment_intent` (`id`,`checkout_id`,`currency`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`commerce_journal_line` ADD CONSTRAINT `fk_commerce_journal_line_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`commerce_journal_line` ADD CONSTRAINT `fk_commerce_journal_line_1` FOREIGN KEY (`tenant_id`,`journal_id`) REFERENCES `k06_commerce`.`commerce_journal` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`commission` ADD CONSTRAINT `fk_commission_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`commission` ADD CONSTRAINT `fk_commission_1` FOREIGN KEY (`tenant_id`,`order_id`) REFERENCES `k06_commerce`.`order_header` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`commission` ADD CONSTRAINT `fk_commission_2` FOREIGN KEY (`rule_id`) REFERENCES `k06_commerce`.`commission_rule` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`settlement` ADD CONSTRAINT `fk_settlement_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`settlement_line` ADD CONSTRAINT `fk_settlement_line_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`settlement_line` ADD CONSTRAINT `fk_settlement_line_1` FOREIGN KEY (`tenant_id`,`settlement_id`) REFERENCES `k06_commerce`.`settlement` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`settlement_line` ADD CONSTRAINT `fk_settlement_line_2` FOREIGN KEY (`tenant_id`,`order_id`) REFERENCES `k06_commerce`.`order_header` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`settlement_line` ADD CONSTRAINT `fk_settlement_line_3` FOREIGN KEY (`tenant_id`,`commission_id`) REFERENCES `k06_commerce`.`commission` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`settlement_line` ADD CONSTRAINT `fk_settlement_line_4` FOREIGN KEY (`tenant_id`,`commission_id`,`order_id`) REFERENCES `k06_commerce`.`commission` (`tenant_id`,`id`,`order_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`shipment` ADD CONSTRAINT `fk_shipment_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`shipment` ADD CONSTRAINT `fk_shipment_1` FOREIGN KEY (`tenant_id`,`order_id`) REFERENCES `k06_commerce`.`order_header` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`delivery_token` ADD CONSTRAINT `fk_delivery_token_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`delivery_token` ADD CONSTRAINT `fk_delivery_token_1` FOREIGN KEY (`tenant_id`,`shipment_id`) REFERENCES `k06_commerce`.`shipment` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`return_case` ADD CONSTRAINT `fk_return_case_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`return_case` ADD CONSTRAINT `fk_return_case_1` FOREIGN KEY (`tenant_id`,`order_id`) REFERENCES `k06_commerce`.`order_header` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`return_line` ADD CONSTRAINT `fk_return_line_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`return_line` ADD CONSTRAINT `fk_return_line_1` FOREIGN KEY (`tenant_id`,`case_id`) REFERENCES `k06_commerce`.`return_case` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`return_line` ADD CONSTRAINT `fk_return_line_2` FOREIGN KEY (`tenant_id`,`order_line_id`) REFERENCES `k06_commerce`.`order_line` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`return_line` ADD CONSTRAINT `fk_return_line_3` FOREIGN KEY (`tenant_id`,`case_id`,`order_id`) REFERENCES `k06_commerce`.`return_case` (`tenant_id`,`id`,`order_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`return_line` ADD CONSTRAINT `fk_return_line_4` FOREIGN KEY (`tenant_id`,`order_line_id`,`order_id`) REFERENCES `k06_commerce`.`order_line` (`tenant_id`,`id`,`order_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`refund` ADD CONSTRAINT `fk_refund_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`refund` ADD CONSTRAINT `fk_refund_1` FOREIGN KEY (`tenant_id`,`return_id`) REFERENCES `k06_commerce`.`return_case` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`refund` ADD CONSTRAINT `fk_refund_2` FOREIGN KEY (`intent_id`) REFERENCES `k06_commerce`.`payment_intent` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`refund` ADD CONSTRAINT `fk_refund_3` FOREIGN KEY (`tenant_id`,`return_id`,`order_id`) REFERENCES `k06_commerce`.`return_case` (`tenant_id`,`id`,`order_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`refund` ADD CONSTRAINT `fk_refund_4` FOREIGN KEY (`tenant_id`,`order_id`,`intent_id`,`currency`) REFERENCES `k06_commerce`.`payment_allocation` (`tenant_id`,`order_id`,`intent_id`,`currency`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`refund` ADD CONSTRAINT `fk_refund_5` FOREIGN KEY (`intent_id`,`provider_code`,`connection_ref`) REFERENCES `k06_commerce`.`payment_intent` (`id`,`provider_code`,`connection_ref`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`dispute` ADD CONSTRAINT `fk_dispute_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`dispute` ADD CONSTRAINT `fk_dispute_1` FOREIGN KEY (`tenant_id`,`order_id`) REFERENCES `k06_commerce`.`order_header` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`dispute` ADD CONSTRAINT `fk_dispute_2` FOREIGN KEY (`assigned_admin_id`) REFERENCES `k06_identity`.`platform_admin` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`thread` ADD CONSTRAINT `fk_thread_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`thread` ADD CONSTRAINT `fk_thread_1` FOREIGN KEY (`customer_id`) REFERENCES `k06_identity`.`customer` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`thread` ADD CONSTRAINT `fk_thread_2` FOREIGN KEY (`tenant_id`,`order_id`) REFERENCES `k06_commerce`.`order_header` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`message` ADD CONSTRAINT `fk_message_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`message` ADD CONSTRAINT `fk_message_1` FOREIGN KEY (`tenant_id`,`thread_id`) REFERENCES `k06_commerce`.`thread` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`moderation_case` ADD CONSTRAINT `fk_moderation_case_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`special_offer` ADD CONSTRAINT `fk_special_offer_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`special_offer` ADD CONSTRAINT `fk_special_offer_1` FOREIGN KEY (`tenant_id`,`thread_id`) REFERENCES `k06_commerce`.`thread` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`special_offer` ADD CONSTRAINT `fk_special_offer_2` FOREIGN KEY (`tenant_id`,`offer_id`) REFERENCES `k06_commerce`.`offer` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`review` ADD CONSTRAINT `fk_review_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`review` ADD CONSTRAINT `fk_review_1` FOREIGN KEY (`tenant_id`,`order_line_id`) REFERENCES `k06_commerce`.`order_line` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`review` ADD CONSTRAINT `fk_review_2` FOREIGN KEY (`customer_id`) REFERENCES `k06_identity`.`customer` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`question` ADD CONSTRAINT `fk_question_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`question` ADD CONSTRAINT `fk_question_1` FOREIGN KEY (`tenant_id`,`offer_id`) REFERENCES `k06_commerce`.`offer` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`question` ADD CONSTRAINT `fk_question_2` FOREIGN KEY (`customer_id`) REFERENCES `k06_identity`.`customer` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`favorite` ADD CONSTRAINT `fk_favorite_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`favorite` ADD CONSTRAINT `fk_favorite_1` FOREIGN KEY (`customer_id`) REFERENCES `k06_identity`.`customer` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`favorite` ADD CONSTRAINT `fk_favorite_2` FOREIGN KEY (`tenant_id`,`offer_id`) REFERENCES `k06_commerce`.`offer` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`notification_preference` ADD CONSTRAINT `fk_notification_preference_0` FOREIGN KEY (`customer_id`) REFERENCES `k06_identity`.`customer` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`notification` ADD CONSTRAINT `fk_notification_0` FOREIGN KEY (`customer_id`) REFERENCES `k06_identity`.`customer` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`campaign` ADD CONSTRAINT `fk_campaign_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`cms_menu_item` ADD CONSTRAINT `fk_cms_menu_item_0` FOREIGN KEY (`parent_id`) REFERENCES `k06_commerce`.`cms_menu_item` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`cms_menu_item` ADD CONSTRAINT `fk_cms_menu_item_1` FOREIGN KEY (`page_id`) REFERENCES `k06_commerce`.`cms_page` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`b2b_request` ADD CONSTRAINT `fk_b2b_request_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`b2b_request` ADD CONSTRAINT `fk_b2b_request_1` FOREIGN KEY (`variant_id`) REFERENCES `k06_catalog`.`canonical_variant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`b2b_quote` ADD CONSTRAINT `fk_b2b_quote_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`b2b_quote` ADD CONSTRAINT `fk_b2b_quote_1` FOREIGN KEY (`tenant_id`,`offer_id`) REFERENCES `k06_commerce`.`offer` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`b2b_award` ADD CONSTRAINT `fk_b2b_award_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`warranty_case` ADD CONSTRAINT `fk_warranty_case_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`warranty_case` ADD CONSTRAINT `fk_warranty_case_1` FOREIGN KEY (`tenant_id`,`order_line_id`) REFERENCES `k06_commerce`.`order_line` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`support_ticket` ADD CONSTRAINT `fk_support_ticket_0` FOREIGN KEY (`customer_id`) REFERENCES `k06_identity`.`customer` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`support_ticket` ADD CONSTRAINT `fk_support_ticket_1` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`support_message` ADD CONSTRAINT `fk_support_message_0` FOREIGN KEY (`ticket_id`) REFERENCES `k06_commerce`.`support_ticket` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`support_message` ADD CONSTRAINT `fk_support_message_1` FOREIGN KEY (`sender_customer_id`) REFERENCES `k06_identity`.`customer` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`support_message` ADD CONSTRAINT `fk_support_message_2` FOREIGN KEY (`sender_tenant_id`,`sender_staff_id`) REFERENCES `k06_identity`.`staff` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`support_message` ADD CONSTRAINT `fk_support_message_3` FOREIGN KEY (`sender_admin_id`) REFERENCES `k06_identity`.`platform_admin` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`support_message` ADD CONSTRAINT `fk_support_message_4` FOREIGN KEY (`ticket_id`,`sender_customer_id`) REFERENCES `k06_commerce`.`support_ticket` (`id`,`customer_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`support_message` ADD CONSTRAINT `fk_support_message_5` FOREIGN KEY (`ticket_id`,`sender_tenant_id`) REFERENCES `k06_commerce`.`support_ticket` (`id`,`tenant_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_ops`.`queue_job` ADD CONSTRAINT `fk_queue_job_0` FOREIGN KEY (`event_id`) REFERENCES `k06_ops`.`outbox_event` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_ops`.`sync_device_cursor` ADD CONSTRAINT `fk_sync_device_cursor_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_ops`.`sync_device_cursor` ADD CONSTRAINT `fk_sync_device_cursor_1` FOREIGN KEY (`tenant_id`,`device_id`) REFERENCES `k06_identity`.`device` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_ops`.`sync_event` ADD CONSTRAINT `fk_sync_event_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_ops`.`sync_event` ADD CONSTRAINT `fk_sync_event_1` FOREIGN KEY (`tenant_id`,`device_id`) REFERENCES `k06_identity`.`device` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_ops`.`support_audit` ADD CONSTRAINT `fk_support_audit_0` FOREIGN KEY (`grant_id`) REFERENCES `k06_ops`.`support_grant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`public_offer_price_event` ADD CONSTRAINT `fk_public_offer_price_event_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`public_offer_price_event` ADD CONSTRAINT `fk_public_offer_price_event_1` FOREIGN KEY (`tenant_id`,`offer_id`) REFERENCES `k06_commerce`.`offer` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`public_offer_price_event` ADD CONSTRAINT `fk_public_offer_price_event_2` FOREIGN KEY (`variant_id`) REFERENCES `k06_catalog`.`canonical_variant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`public_offer_price_event` ADD CONSTRAINT `fk_public_offer_price_event_3` FOREIGN KEY (`tenant_id`,`offer_id`,`variant_id`,`currency`) REFERENCES `k06_commerce`.`offer` (`tenant_id`,`id`,`variant_id`,`currency`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`price_alert` ADD CONSTRAINT `fk_price_alert_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`price_alert` ADD CONSTRAINT `fk_price_alert_1` FOREIGN KEY (`customer_id`) REFERENCES `k06_identity`.`customer` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`price_alert` ADD CONSTRAINT `fk_price_alert_2` FOREIGN KEY (`tenant_id`,`offer_id`) REFERENCES `k06_commerce`.`offer` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_ops`.`support_grant` ADD CONSTRAINT `fk_support_grant_0` FOREIGN KEY (`tenant_ref`,`device_ref`) REFERENCES `k06_identity`.`device` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`alert_delivery` ADD CONSTRAINT `fk_alert_delivery_0` FOREIGN KEY (`customer_id`,`tenant_id`,`alert_id`) REFERENCES `k06_commerce`.`price_alert` (`customer_id`,`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`public_share_snapshot` ADD CONSTRAINT `fk_public_share_snapshot_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`public_share_snapshot` ADD CONSTRAINT `fk_public_share_snapshot_1` FOREIGN KEY (`tenant_id`,`offer_id`) REFERENCES `k06_commerce`.`offer` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`sitemap_segment` ADD CONSTRAINT `fk_sitemap_segment_0` FOREIGN KEY (`manifest_id`) REFERENCES `k06_commerce`.`sitemap_manifest` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`merchant_projection_status` ADD CONSTRAINT `fk_merchant_projection_status_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`merchant_projection_status` ADD CONSTRAINT `fk_merchant_projection_status_1` FOREIGN KEY (`tenant_id`,`offer_id`) REFERENCES `k06_commerce`.`offer` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`analytics_consent` ADD CONSTRAINT `fk_analytics_consent_0` FOREIGN KEY (`customer_id`) REFERENCES `k06_identity`.`customer` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`analytics_event` ADD CONSTRAINT `fk_analytics_event_0` FOREIGN KEY (`consent_id`) REFERENCES `k06_commerce`.`analytics_consent` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`channel_route` ADD CONSTRAINT `fk_channel_route_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`channel_route` ADD CONSTRAINT `fk_channel_route_1` FOREIGN KEY (`tenant_id`,`binding_id`) REFERENCES `k06_erp`.`integration_binding` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`channel_route` ADD CONSTRAINT `fk_channel_route_2` FOREIGN KEY (`tenant_id`,`connection_id`) REFERENCES `k06_erp`.`integration_connection` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`channel_route` ADD CONSTRAINT `fk_channel_route_3` FOREIGN KEY (`tenant_id`,`binding_id`,`app_id`) REFERENCES `k06_erp`.`integration_binding` (`tenant_id`,`id`,`app_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`channel_route` ADD CONSTRAINT `fk_channel_route_4` FOREIGN KEY (`tenant_id`,`binding_id`,`connection_id`) REFERENCES `k06_erp`.`integration_connection` (`tenant_id`,`binding_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`channel_event_receipt` ADD CONSTRAINT `fk_channel_event_receipt_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`channel_event_receipt` ADD CONSTRAINT `fk_channel_event_receipt_1` FOREIGN KEY (`tenant_id`,`route_id`) REFERENCES `k06_erp`.`channel_route` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`offline_lease` ADD CONSTRAINT `fk_offline_lease_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`offline_lease` ADD CONSTRAINT `fk_offline_lease_1` FOREIGN KEY (`tenant_id`,`allocation_id`) REFERENCES `k06_erp`.`stock_allocation` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`offline_lease` ADD CONSTRAINT `fk_offline_lease_2` FOREIGN KEY (`tenant_id`,`device_id`) REFERENCES `k06_identity`.`device` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`offline_lease` ADD CONSTRAINT `fk_offline_lease_3` FOREIGN KEY (`tenant_id`,`allocation_id`,`device_id`) REFERENCES `k06_erp`.`stock_allocation` (`tenant_id`,`id`,`grantee_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`lease_close_receipt` ADD CONSTRAINT `fk_lease_close_receipt_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`lease_close_receipt` ADD CONSTRAINT `fk_lease_close_receipt_1` FOREIGN KEY (`tenant_id`,`lease_id`) REFERENCES `k06_erp`.`offline_lease` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

-- EKOSISTEM-02: additional isolated design tables (not a production migration).
CREATE TABLE `k06_catalog`.`category_target_projection` (
  `target_app_id` BINARY(16) NOT NULL,
  `central_category_id` BINARY(16) NOT NULL,
  `parent_central_id` BINARY(16) NULL,
  `local_category_id` BINARY(16) NOT NULL,
  `distribution_version` BIGINT UNSIGNED NOT NULL,
  `schema_version` BIGINT UNSIGNED NOT NULL,
  `digest` BINARY(32) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`target_app_id`,`central_category_id`),
  UNIQUE KEY `u0` (`target_app_id`,`local_category_id`),
  KEY `i0` (`target_app_id`,`parent_central_id`),
  KEY `i1` (`local_category_id`),
  KEY `i2` (`target_app_id`,`state`),
  CONSTRAINT `ck_category_target_projection_0` CHECK (distribution_version > 0 AND schema_version > 0),
  CONSTRAINT `ck_category_target_projection_1` CHECK (state IN ('active','withdrawn','pending')),
  CONSTRAINT `ck_category_target_projection_2` CHECK (parent_central_id IS NULL OR parent_central_id <> central_category_id)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`category_tariff_version` (
  `target_app_id` BINARY(16) NOT NULL,
  `central_category_id` BINARY(16) NOT NULL,
  `tariff_version` BIGINT UNSIGNED NOT NULL,
  `rate` DECIMAL(24,8) NOT NULL,
  `effective_from` DATETIME(6) NOT NULL,
  `effective_to` DATETIME(6) NULL,
  `allow_inherit` TINYINT UNSIGNED NOT NULL,
  `tax_rule_version` BIGINT UNSIGNED NOT NULL,
  `rounding_version` BIGINT UNSIGNED NOT NULL,
  `evidence_digest` BINARY(32) NOT NULL,
  PRIMARY KEY (`target_app_id`,`central_category_id`,`tariff_version`),
  KEY `i0` (`target_app_id`,`central_category_id`,`effective_from`),
  CONSTRAINT `ck_category_tariff_version_0` CHECK (tariff_version > 0 AND tax_rule_version > 0 AND rounding_version > 0),
  CONSTRAINT `ck_category_tariff_version_1` CHECK (rate >= 0 AND rate <= 1),
  CONSTRAINT `ck_category_tariff_version_2` CHECK (effective_to IS NULL OR effective_to > effective_from),
  CONSTRAINT `ck_category_tariff_version_3` CHECK (allow_inherit IN (0,1))
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`order_line_tariff_snapshot` (
  `tenant_id` BINARY(16) NOT NULL,
  `order_line_id` BINARY(16) NOT NULL,
  `order_id` BINARY(16) NOT NULL,
  `target_app_id` BINARY(16) NOT NULL,
  `central_category_id` BINARY(16) NOT NULL,
  `source_category_id` BINARY(16) NOT NULL,
  `tariff_version` BIGINT UNSIGNED NOT NULL,
  `basis` DECIMAL(24,4) NOT NULL,
  `rate` DECIMAL(24,8) NOT NULL,
  `commission_amount` DECIMAL(24,4) NOT NULL,
  `commission_tax` DECIMAL(24,4) NOT NULL,
  `currency` CHAR(3) NOT NULL,
  `tax_rule_version` BIGINT UNSIGNED NOT NULL,
  `rounding_version` BIGINT UNSIGNED NOT NULL,
  `selected_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`tenant_id`,`order_line_id`),
  UNIQUE KEY `u0` (`tenant_id`,`order_line_id`,`currency`),
  UNIQUE KEY `u1` (`tenant_id`,`order_line_id`,`order_id`),
  UNIQUE KEY `u2` (`tenant_id`,`order_line_id`,`order_id`,`target_app_id`,`source_category_id`,`tariff_version`,`currency`),
  KEY `i0` (`tenant_id`,`order_line_id`,`order_id`),
  KEY `i1` (`target_app_id`,`central_category_id`),
  KEY `i2` (`target_app_id`,`source_category_id`,`tariff_version`),
  CONSTRAINT `ck_order_line_tariff_snapshot_0` CHECK (basis >= 0 AND rate >= 0 AND rate <= 1 AND commission_amount >= 0 AND commission_amount <= basis AND commission_tax >= 0),
  CONSTRAINT `ck_order_line_tariff_snapshot_1` CHECK (tariff_version > 0 AND tax_rule_version > 0 AND rounding_version > 0)
) ENGINE=InnoDB;
ALTER TABLE `k06_catalog`.`category_target_projection` ADD CONSTRAINT `fk_category_target_projection_0` FOREIGN KEY (`local_category_id`) REFERENCES `k06_catalog`.`category` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_catalog`.`category_target_projection` ADD CONSTRAINT `fk_category_target_projection_1` FOREIGN KEY (`target_app_id`,`parent_central_id`) REFERENCES `k06_catalog`.`category_target_projection` (`target_app_id`,`central_category_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`category_tariff_version` ADD CONSTRAINT `fk_category_tariff_version_0` FOREIGN KEY (`target_app_id`,`central_category_id`) REFERENCES `k06_catalog`.`category_target_projection` (`target_app_id`,`central_category_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

-- 002/852 additive candidate v0.2.5: design fixtures only.
CREATE TABLE `k06_erp`.`import_source_instance` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `provider_key` VARCHAR(191) NOT NULL,
  `source_instance_ref` VARCHAR(191) NOT NULL,
  `source_version` VARCHAR(191) NOT NULL,
  `source_kind` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`provider_key`,`source_instance_ref`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`source_kind`),
  CONSTRAINT `ck_import_source_instance_0` CHECK (source_kind IN ('own_erp','web_integration','external_erp'))
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`import_source_grant` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `revision` BIGINT UNSIGNED NOT NULL,
  `source_instance_id` BINARY(16) NOT NULL,
  `actor_id` BINARY(16) NOT NULL,
  `capability` VARCHAR(191) NOT NULL,
  `context_digest` BINARY(32) NOT NULL,
  `consent_digest` BINARY(32) NOT NULL,
  `expires_at` DATETIME(6) NOT NULL,
  `revoked` TINYINT UNSIGNED NOT NULL,
  `store_id` BINARY(16) NOT NULL,
  `source_version` VARCHAR(191) NOT NULL,
  `connection_id` BINARY(16) NULL,
  PRIMARY KEY (`tenant_id`,`id`,`revision`),
  UNIQUE KEY `u0` (`tenant_id`,`id`,`revision`,`source_instance_id`),
  UNIQUE KEY `u1` (`tenant_id`,`id`,`revision`,`source_instance_id`,`store_id`,`source_version`),
  KEY `i0` (`tenant_id`),
  KEY `i1` (`tenant_id`,`source_instance_id`),
  KEY `i2` (`tenant_id`,`actor_id`),
  KEY `i3` (`tenant_id`,`store_id`),
  KEY `i4` (`tenant_id`,`connection_id`),
  CONSTRAINT `ck_import_source_grant_0` CHECK (revision > 0),
  CONSTRAINT `ck_import_source_grant_1` CHECK (capability IN ('file_once','api_once','db_once','api_continuous')),
  CONSTRAINT `ck_import_source_grant_2` CHECK (revoked IN (0,1)),
  CONSTRAINT `ck_import_source_grant_3` CHECK (CHAR_LENGTH(source_version) > 0),
  CONSTRAINT `ck_import_source_grant_4` CHECK (capability NOT IN ('api_once','api_continuous') OR connection_id IS NOT NULL)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`import_batch_context` (
  `tenant_id` BINARY(16) NOT NULL,
  `batch_id` BINARY(16) NOT NULL,
  `source_instance_id` BINARY(16) NOT NULL,
  `grant_id` BINARY(16) NOT NULL,
  `grant_revision` BIGINT UNSIGNED NOT NULL,
  `data_group` VARCHAR(191) NOT NULL,
  `manifest_digest` BINARY(32) NOT NULL,
  `preview_digest` BINARY(32) NOT NULL,
  `approval_digest` BINARY(32) NULL,
  `expected_authority_epoch` BIGINT UNSIGNED NOT NULL,
  `checkpoint` BIGINT UNSIGNED NOT NULL,
  `store_id` BINARY(16) NOT NULL,
  `source_version` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`batch_id`),
  UNIQUE KEY `u0` (`tenant_id`,`batch_id`,`store_id`,`source_instance_id`,`data_group`),
  KEY `i0` (`tenant_id`,`grant_id`,`grant_revision`,`source_instance_id`),
  KEY `i1` (`tenant_id`,`grant_id`,`grant_revision`,`source_instance_id`,`store_id`,`source_version`),
  KEY `i2` (`tenant_id`,`store_id`),
  CONSTRAINT `ck_import_batch_context_0` CHECK (grant_revision > 0 AND expected_authority_epoch > 0)
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`import_source_identity` (
  `tenant_id` BINARY(16) NOT NULL,
  `source_instance_id` BINARY(16) NOT NULL,
  `data_group` VARCHAR(191) NOT NULL,
  `source_key` VARCHAR(191) NOT NULL,
  `record_digest` BINARY(32) NOT NULL,
  `first_row_id` BINARY(16) NOT NULL,
  `target_ref` BINARY(16) NOT NULL,
  `store_id` BINARY(16) NOT NULL,
  `first_batch_id` BINARY(16) NOT NULL,
  PRIMARY KEY (`tenant_id`,`store_id`,`source_instance_id`,`data_group`,`source_key`),
  UNIQUE KEY `u0` (`tenant_id`,`first_row_id`),
  KEY `i0` (`tenant_id`,`first_row_id`),
  KEY `i1` (`tenant_id`,`first_batch_id`,`first_row_id`,`source_key`,`target_ref`),
  KEY `i2` (`tenant_id`,`first_batch_id`,`store_id`,`source_instance_id`,`data_group`)
) ENGINE=InnoDB;
CREATE TABLE `k06_commerce`.`order_line_tariff_evidence` (
  `tenant_id` BINARY(16) NOT NULL,
  `order_line_id` BINARY(16) NOT NULL,
  `order_id` BINARY(16) NOT NULL,
  `intent_id` BINARY(16) NOT NULL,
  `currency` CHAR(3) NOT NULL,
  `quote_digest` BINARY(32) NOT NULL,
  `admission_digest` BINARY(32) NOT NULL,
  `policy_digest` BINARY(32) NOT NULL,
  `admission_event` VARCHAR(191) NOT NULL,
  `authority_epoch` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tenant_id`,`order_line_id`),
  UNIQUE KEY `u0` (`tenant_id`,`quote_digest`),
  UNIQUE KEY `u1` (`tenant_id`,`order_line_id`,`quote_digest`),
  KEY `i0` (`tenant_id`,`order_line_id`,`order_id`),
  KEY `i1` (`tenant_id`,`order_id`,`intent_id`,`currency`),
  CONSTRAINT `ck_order_line_tariff_evidence_0` CHECK (authority_epoch > 0)
) ENGINE=InnoDB;
ALTER TABLE `k06_erp`.`import_source_instance` ADD CONSTRAINT `fk_import_source_instance_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`order_line_tariff_evidence` ADD CONSTRAINT `fk_order_line_tariff_evidence_0` FOREIGN KEY (`tenant_id`,`order_line_id`) REFERENCES `k06_commerce`.`order_line_tariff_snapshot` (`tenant_id`,`order_line_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`order_line_tariff_evidence` ADD CONSTRAINT `fk_order_line_tariff_evidence_1` FOREIGN KEY (`tenant_id`,`order_line_id`,`order_id`) REFERENCES `k06_commerce`.`order_line` (`tenant_id`,`id`,`order_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`order_line_tariff_evidence` ADD CONSTRAINT `fk_order_line_tariff_evidence_2` FOREIGN KEY (`tenant_id`,`order_id`,`intent_id`,`currency`) REFERENCES `k06_commerce`.`payment_allocation` (`tenant_id`,`order_id`,`intent_id`,`currency`) ON DELETE RESTRICT ON UPDATE RESTRICT;

-- v0.2.6 candidate design fixture.
ALTER TABLE `k06_identity`.`device` ADD UNIQUE KEY `u1` (`tenant_id`,`id`,`branch_id`);
ALTER TABLE `k06_erp`.`equipment` ADD UNIQUE KEY `u0` (`tenant_id`,`id`,`branch_id`);
ALTER TABLE `k06_erp`.`business_tx` ADD UNIQUE KEY `u1` (`tenant_id`,`id`,`branch_id`);
ALTER TABLE `k06_erp`.`fiscal_document` ADD UNIQUE KEY `u0` (`tenant_id`,`id`,`tx_id`);
CREATE TABLE `k06_erp`.`equipment_profile_evidence` (
  `tenant_id` BINARY(16) NOT NULL,
  `equipment_id` BINARY(16) NOT NULL,
  `revision` BIGINT UNSIGNED NOT NULL,
  `manufacturer` VARCHAR(191) NOT NULL,
  `model` VARCHAR(191) NOT NULL,
  `firmware` VARCHAR(191) NOT NULL,
  `driver` VARCHAR(191) NOT NULL,
  `os_version` VARCHAR(191) NOT NULL,
  `transport` VARCHAR(191) NOT NULL,
  `protocol_version` VARCHAR(191) NOT NULL,
  `package_digest` BINARY(32) NOT NULL,
  `permission_digest` BINARY(32) NOT NULL,
  `test_digest` BINARY(32) NOT NULL,
  `observed_at` DATETIME(6) NOT NULL,
  `valid_until` DATETIME(6) NOT NULL,
  `status` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`equipment_id`,`revision`),
  KEY `i0` (`tenant_id`,`equipment_id`,`status`),
  CONSTRAINT `ck_equipment_profile_evidence_0` CHECK (revision > 0),
  CONSTRAINT `ck_equipment_profile_evidence_1` CHECK (valid_until > observed_at),
  CONSTRAINT `ck_equipment_profile_evidence_2` CHECK (status IN ('candidate','verified','revoked'))
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`fiscal_operation_context` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `tx_id` BINARY(16) NOT NULL,
  `branch_id` BINARY(16) NOT NULL,
  `device_id` BINARY(16) NOT NULL,
  `equipment_id` BINARY(16) NOT NULL,
  `profile_revision` BIGINT UNSIGNED NOT NULL,
  `document_id` BINARY(16) NOT NULL,
  `provider_operation_ref` VARCHAR(191) NOT NULL,
  `amount` DECIMAL(24,4) NOT NULL,
  `currency` CHAR(3) NOT NULL,
  `request_digest` BINARY(32) NOT NULL,
  `state` VARCHAR(191) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`equipment_id`,`provider_operation_ref`),
  UNIQUE KEY `u1` (`tenant_id`,`id`,`device_id`,`equipment_id`,`amount`,`currency`),
  KEY `i0` (`tenant_id`,`tx_id`,`branch_id`),
  KEY `i1` (`tenant_id`,`device_id`,`branch_id`),
  KEY `i2` (`tenant_id`,`equipment_id`,`branch_id`),
  KEY `i3` (`tenant_id`,`equipment_id`,`profile_revision`),
  KEY `i4` (`tenant_id`,`document_id`,`tx_id`),
  CONSTRAINT `ck_fiscal_operation_context_0` CHECK (amount > 0),
  CONSTRAINT `ck_fiscal_operation_context_1` CHECK (profile_revision > 0),
  CONSTRAINT `ck_fiscal_operation_context_2` CHECK (state IN ('pending','unknown','succeeded','definitive_failure','reconcile'))
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`fiscal_inquiry_evidence` (
  `tenant_id` BINARY(16) NOT NULL,
  `id` BINARY(16) NOT NULL,
  `operation_id` BINARY(16) NOT NULL,
  `device_id` BINARY(16) NOT NULL,
  `equipment_id` BINARY(16) NOT NULL,
  `amount` DECIMAL(24,4) NOT NULL,
  `currency` CHAR(3) NOT NULL,
  `outcome` VARCHAR(191) NOT NULL,
  `evidence_digest` BINARY(32) NOT NULL,
  `observed_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`tenant_id`,`id`),
  UNIQUE KEY `u0` (`tenant_id`,`id`,`operation_id`,`outcome`),
  UNIQUE KEY `u1` (`tenant_id`,`operation_id`,`evidence_digest`),
  KEY `i0` (`tenant_id`,`operation_id`,`device_id`,`equipment_id`,`amount`,`currency`),
  CONSTRAINT `ck_fiscal_inquiry_evidence_0` CHECK (outcome IN ('pending','unknown','succeeded','definitive_failure'))
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`fiscal_retry_authorization` (
  `tenant_id` BINARY(16) NOT NULL,
  `inquiry_id` BINARY(16) NOT NULL,
  `operation_id` BINARY(16) NOT NULL,
  `outcome` VARCHAR(191) NOT NULL,
  `actor_id` BINARY(16) NOT NULL,
  `authorization_digest` BINARY(32) NOT NULL,
  `expires_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`tenant_id`,`inquiry_id`),
  UNIQUE KEY `u0` (`tenant_id`,`authorization_digest`),
  UNIQUE KEY `u1` (`tenant_id`,`inquiry_id`,`operation_id`,`authorization_digest`),
  KEY `i0` (`tenant_id`,`inquiry_id`,`operation_id`,`outcome`),
  KEY `i1` (`tenant_id`,`actor_id`),
  CONSTRAINT `ck_fiscal_retry_authorization_0` CHECK (outcome = 'definitive_failure')
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`import_grant_scope` (
  `tenant_id` BINARY(16) NOT NULL,
  `grant_id` BINARY(16) NOT NULL,
  `revision` BIGINT UNSIGNED NOT NULL,
  `data_group` VARCHAR(191) NOT NULL,
  `right_name` VARCHAR(191) NOT NULL,
  `scope_digest` BINARY(32) NOT NULL,
  PRIMARY KEY (`tenant_id`,`grant_id`,`revision`,`data_group`,`right_name`),
  KEY `i0` (`tenant_id`,`grant_id`,`revision`),
  CONSTRAINT `ck_import_grant_scope_0` CHECK (right_name IN ('source_read','source_export','source_import','source_sync'))
) ENGINE=InnoDB;
CREATE TABLE `k06_erp`.`import_row_receipt` (
  `tenant_id` BINARY(16) NOT NULL,
  `batch_id` BINARY(16) NOT NULL,
  `row_id` BINARY(16) NOT NULL,
  `sequence` BIGINT UNSIGNED NOT NULL,
  `row_digest` BINARY(32) NOT NULL,
  `approval_digest` BINARY(32) NOT NULL,
  `result_digest` BINARY(32) NOT NULL,
  PRIMARY KEY (`tenant_id`,`batch_id`,`row_id`),
  UNIQUE KEY `u0` (`tenant_id`,`batch_id`,`sequence`),
  KEY `i0` (`tenant_id`,`batch_id`),
  CONSTRAINT `ck_import_row_receipt_0` CHECK (sequence > 0)
) ENGINE=InnoDB;
ALTER TABLE `k06_erp`.`equipment_profile_evidence` ADD CONSTRAINT `fk_equipment_profile_evidence_0` FOREIGN KEY (`tenant_id`,`equipment_id`) REFERENCES `k06_erp`.`equipment` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`fiscal_operation_context` ADD CONSTRAINT `fk_fiscal_operation_context_0` FOREIGN KEY (`tenant_id`,`tx_id`,`branch_id`) REFERENCES `k06_erp`.`business_tx` (`tenant_id`,`id`,`branch_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`fiscal_operation_context` ADD CONSTRAINT `fk_fiscal_operation_context_1` FOREIGN KEY (`tenant_id`,`device_id`,`branch_id`) REFERENCES `k06_identity`.`device` (`tenant_id`,`id`,`branch_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`fiscal_operation_context` ADD CONSTRAINT `fk_fiscal_operation_context_2` FOREIGN KEY (`tenant_id`,`equipment_id`,`branch_id`) REFERENCES `k06_erp`.`equipment` (`tenant_id`,`id`,`branch_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`fiscal_operation_context` ADD CONSTRAINT `fk_fiscal_operation_context_3` FOREIGN KEY (`tenant_id`,`equipment_id`,`profile_revision`) REFERENCES `k06_erp`.`equipment_profile_evidence` (`tenant_id`,`equipment_id`,`revision`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`fiscal_operation_context` ADD CONSTRAINT `fk_fiscal_operation_context_4` FOREIGN KEY (`tenant_id`,`document_id`,`tx_id`) REFERENCES `k06_erp`.`fiscal_document` (`tenant_id`,`id`,`tx_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`fiscal_inquiry_evidence` ADD CONSTRAINT `fk_fiscal_inquiry_evidence_0` FOREIGN KEY (`tenant_id`,`operation_id`,`device_id`,`equipment_id`,`amount`,`currency`) REFERENCES `k06_erp`.`fiscal_operation_context` (`tenant_id`,`id`,`device_id`,`equipment_id`,`amount`,`currency`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`import_grant_scope` ADD CONSTRAINT `fk_import_grant_scope_0` FOREIGN KEY (`tenant_id`,`grant_id`,`revision`) REFERENCES `k06_erp`.`import_source_grant` (`tenant_id`,`id`,`revision`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`import_row_receipt` ADD CONSTRAINT `fk_import_row_receipt_0` FOREIGN KEY (`tenant_id`,`batch_id`,`row_id`) REFERENCES `k06_erp`.`import_row` (`tenant_id`,`batch_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`import_row_receipt` ADD CONSTRAINT `fk_import_row_receipt_1` FOREIGN KEY (`tenant_id`,`batch_id`) REFERENCES `k06_erp`.`import_batch_context` (`tenant_id`,`batch_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`order_line_tariff_evidence` ADD KEY `i2` (`tenant_id`,`order_line_id`,`currency`), ADD CONSTRAINT `fk_order_line_tariff_evidence_3` FOREIGN KEY (`tenant_id`,`order_line_id`,`currency`) REFERENCES `k06_commerce`.`order_line_tariff_snapshot` (`tenant_id`,`order_line_id`,`currency`) ON DELETE RESTRICT ON UPDATE RESTRICT;

CREATE TABLE `k06_erp`.`fiscal_retry_consumption` (
  `tenant_id` BINARY(16) NOT NULL,
  `operation_id` BINARY(16) NOT NULL,
  `attempt_no` BIGINT UNSIGNED NOT NULL,
  `inquiry_id` BINARY(16) NOT NULL,
  `authorization_digest` BINARY(32) NOT NULL,
  `request_digest` BINARY(32) NOT NULL,
  `consumed_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`tenant_id`,`operation_id`,`attempt_no`),
  UNIQUE KEY `u0` (`tenant_id`,`inquiry_id`),
  UNIQUE KEY `u1` (`tenant_id`,`request_digest`),
  KEY `i0` (`tenant_id`,`inquiry_id`,`operation_id`,`authorization_digest`),
  CONSTRAINT `ck_fiscal_retry_consumption_0` CHECK (attempt_no > 0)
) ENGINE=InnoDB;

CREATE TABLE `k06_commerce`.`order_line_tariff_posting` (
  `tenant_id` BINARY(16) NOT NULL,
  `order_line_id` BINARY(16) NOT NULL,
  `order_id` BINARY(16) NOT NULL,
  `journal_id` BINARY(16) NOT NULL,
  `outbox_id` BINARY(16) NOT NULL,
  `request_digest` BINARY(32) NOT NULL,
  PRIMARY KEY (`tenant_id`,`order_line_id`),
  UNIQUE KEY `u0` (`tenant_id`,`journal_id`),
  UNIQUE KEY `u1` (`outbox_id`),
  UNIQUE KEY `u2` (`tenant_id`,`request_digest`),
  KEY `i0` (`tenant_id`,`journal_id`,`order_id`),
  KEY `i1` (`tenant_id`,`order_line_id`,`order_id`),
  KEY `i2` (`tenant_id`,`order_line_id`,`request_digest`)
) ENGINE=InnoDB;

ALTER TABLE `k06_erp`.`import_row` ADD CONSTRAINT `fk_import_row_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`import_row` ADD CONSTRAINT `fk_import_row_1` FOREIGN KEY (`tenant_id`,`batch_id`) REFERENCES `k06_erp`.`import_batch` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`import_source_grant` ADD CONSTRAINT `fk_import_source_grant_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`import_source_grant` ADD CONSTRAINT `fk_import_source_grant_1` FOREIGN KEY (`tenant_id`,`source_instance_id`) REFERENCES `k06_erp`.`import_source_instance` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`import_source_grant` ADD CONSTRAINT `fk_import_source_grant_2` FOREIGN KEY (`tenant_id`,`actor_id`) REFERENCES `k06_identity`.`staff` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`import_source_grant` ADD CONSTRAINT `fk_import_source_grant_3` FOREIGN KEY (`tenant_id`,`store_id`) REFERENCES `k06_identity`.`branch` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`import_source_grant` ADD CONSTRAINT `fk_import_source_grant_4` FOREIGN KEY (`tenant_id`,`connection_id`) REFERENCES `k06_erp`.`integration_connection` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`import_batch_context` ADD CONSTRAINT `fk_import_batch_context_0` FOREIGN KEY (`tenant_id`,`batch_id`) REFERENCES `k06_erp`.`import_batch` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`import_batch_context` ADD CONSTRAINT `fk_import_batch_context_1` FOREIGN KEY (`tenant_id`,`grant_id`,`grant_revision`,`source_instance_id`,`store_id`,`source_version`) REFERENCES `k06_erp`.`import_source_grant` (`tenant_id`,`id`,`revision`,`source_instance_id`,`store_id`,`source_version`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`import_batch_context` ADD CONSTRAINT `fk_import_batch_context_2` FOREIGN KEY (`tenant_id`,`store_id`) REFERENCES `k06_identity`.`branch` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`import_source_identity` ADD CONSTRAINT `fk_import_source_identity_0` FOREIGN KEY (`tenant_id`,`source_instance_id`) REFERENCES `k06_erp`.`import_source_instance` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`import_source_identity` ADD CONSTRAINT `fk_import_source_identity_1` FOREIGN KEY (`tenant_id`,`first_batch_id`,`first_row_id`,`source_key`,`target_ref`) REFERENCES `k06_erp`.`import_row` (`tenant_id`,`batch_id`,`id`,`source_key`,`target_ref`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`import_source_identity` ADD CONSTRAINT `fk_import_source_identity_2` FOREIGN KEY (`tenant_id`,`store_id`) REFERENCES `k06_identity`.`branch` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`import_source_identity` ADD CONSTRAINT `fk_import_source_identity_3` FOREIGN KEY (`tenant_id`,`first_batch_id`,`store_id`,`source_instance_id`,`data_group`) REFERENCES `k06_erp`.`import_batch_context` (`tenant_id`,`batch_id`,`store_id`,`source_instance_id`,`data_group`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`fiscal_retry_authorization` ADD CONSTRAINT `fk_fiscal_retry_authorization_0` FOREIGN KEY (`tenant_id`,`inquiry_id`,`operation_id`,`outcome`) REFERENCES `k06_erp`.`fiscal_inquiry_evidence` (`tenant_id`,`id`,`operation_id`,`outcome`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`fiscal_retry_authorization` ADD CONSTRAINT `fk_fiscal_retry_authorization_1` FOREIGN KEY (`tenant_id`,`actor_id`) REFERENCES `k06_identity`.`staff` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`fiscal_retry_consumption` ADD CONSTRAINT `fk_fiscal_retry_consumption_0` FOREIGN KEY (`tenant_id`,`inquiry_id`,`operation_id`,`authorization_digest`) REFERENCES `k06_erp`.`fiscal_retry_authorization` (`tenant_id`,`inquiry_id`,`operation_id`,`authorization_digest`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_erp`.`fiscal_retry_consumption` ADD CONSTRAINT `fk_fiscal_retry_consumption_1` FOREIGN KEY (`tenant_id`,`operation_id`) REFERENCES `k06_erp`.`fiscal_operation_context` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`commerce_journal` ADD CONSTRAINT `fk_commerce_journal_0` FOREIGN KEY (`tenant_id`) REFERENCES `k06_identity`.`tenant` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`commerce_journal` ADD CONSTRAINT `fk_commerce_journal_1` FOREIGN KEY (`tenant_id`,`order_id`) REFERENCES `k06_commerce`.`order_header` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`commerce_journal` ADD CONSTRAINT `fk_commerce_journal_2` FOREIGN KEY (`tenant_id`,`reversal_ref`) REFERENCES `k06_commerce`.`commerce_journal` (`tenant_id`,`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`order_line_tariff_snapshot` ADD CONSTRAINT `fk_order_line_tariff_snapshot_0` FOREIGN KEY (`tenant_id`,`order_line_id`,`order_id`) REFERENCES `k06_commerce`.`order_line` (`tenant_id`,`id`,`order_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`order_line_tariff_snapshot` ADD CONSTRAINT `fk_order_line_tariff_snapshot_1` FOREIGN KEY (`target_app_id`,`central_category_id`) REFERENCES `k06_catalog`.`category_target_projection` (`target_app_id`,`central_category_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`order_line_tariff_snapshot` ADD CONSTRAINT `fk_order_line_tariff_snapshot_2` FOREIGN KEY (`target_app_id`,`source_category_id`,`tariff_version`) REFERENCES `k06_commerce`.`category_tariff_version` (`target_app_id`,`central_category_id`,`tariff_version`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`order_line_tariff_posting` ADD CONSTRAINT `fk_order_line_tariff_posting_0` FOREIGN KEY (`tenant_id`,`order_line_id`,`order_id`) REFERENCES `k06_commerce`.`order_line_tariff_snapshot` (`tenant_id`,`order_line_id`,`order_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`order_line_tariff_posting` ADD CONSTRAINT `fk_order_line_tariff_posting_1` FOREIGN KEY (`tenant_id`,`journal_id`,`order_id`) REFERENCES `k06_commerce`.`commerce_journal` (`tenant_id`,`id`,`order_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`order_line_tariff_posting` ADD CONSTRAINT `fk_order_line_tariff_posting_2` FOREIGN KEY (`outbox_id`) REFERENCES `k06_ops`.`outbox_event` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`order_line_tariff_posting` ADD CONSTRAINT `fk_order_line_tariff_posting_3` FOREIGN KEY (`tenant_id`,`order_line_id`,`request_digest`) REFERENCES `k06_commerce`.`order_line_tariff_evidence` (`tenant_id`,`order_line_id`,`quote_digest`) ON DELETE RESTRICT ON UPDATE RESTRICT;
ALTER TABLE `k06_commerce`.`commission` ADD CONSTRAINT `fk_commission_3` FOREIGN KEY (`tenant_id`,`order_line_id`,`order_id`,`target_app_id`,`source_category_id`,`tariff_version`,`currency`) REFERENCES `k06_commerce`.`order_line_tariff_snapshot` (`tenant_id`,`order_line_id`,`order_id`,`target_app_id`,`source_category_id`,`tariff_version`,`currency`) ON DELETE RESTRICT ON UPDATE RESTRICT;

-- K06 v0.2.9: source_sync is a right, not a synonym for an API method.
DELIMITER //
CREATE TRIGGER k06_erp.bi_import_grant_scope_source_sync BEFORE INSERT ON k06_erp.import_grant_scope FOR EACH ROW
BEGIN
  DECLARE v_capability VARCHAR(191);
  SET v_capability = (SELECT g.capability FROM k06_erp.import_source_grant g WHERE g.tenant_id=NEW.tenant_id AND g.id=NEW.grant_id AND g.revision=NEW.revision LIMIT 1);
  IF NEW.right_name='source_sync' AND NOT (v_capability <=> 'api_continuous') THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='source_sync requires api_continuous'; END IF;
END//
CREATE TRIGGER k06_erp.bu_import_grant_scope_source_sync BEFORE UPDATE ON k06_erp.import_grant_scope FOR EACH ROW
BEGIN
  DECLARE v_capability VARCHAR(191);
  SET v_capability = (SELECT g.capability FROM k06_erp.import_source_grant g WHERE g.tenant_id=NEW.tenant_id AND g.id=NEW.grant_id AND g.revision=NEW.revision LIMIT 1);
  IF NEW.right_name='source_sync' AND NOT (v_capability <=> 'api_continuous') THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='source_sync requires api_continuous'; END IF;
END//
CREATE TRIGGER k06_erp.bu_import_source_grant_source_sync BEFORE UPDATE ON k06_erp.import_source_grant FOR EACH ROW
BEGIN
  IF NOT (NEW.capability <=> 'api_continuous') AND EXISTS (SELECT 1 FROM k06_erp.import_grant_scope s WHERE s.tenant_id=OLD.tenant_id AND s.grant_id=OLD.id AND s.revision=OLD.revision AND s.right_name='source_sync') THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='cannot downgrade grant while source_sync exists'; END IF;
END//
DELIMITER ;


-- New commission accruals must originate from the immutable own-order tariff snapshot.
-- commission_rule remains historical/read-only; it is not a posting authority.
DELIMITER //
CREATE TRIGGER k06_commerce.bi_commission_snapshot_only BEFORE INSERT ON k06_commerce.commission FOR EACH ROW
BEGIN
  IF NEW.rule_id IS NOT NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='legacy commission_rule cannot create new accruals'; END IF;
  IF NEW.order_line_id IS NULL OR NEW.target_app_id IS NULL OR NEW.source_category_id IS NULL OR NEW.tariff_version IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='commission requires immutable tariff snapshot'; END IF;
  IF NOT EXISTS (SELECT 1 FROM k06_commerce.order_line_tariff_snapshot s WHERE s.tenant_id=NEW.tenant_id AND s.order_line_id=NEW.order_line_id AND s.order_id=NEW.order_id AND s.target_app_id=NEW.target_app_id AND s.source_category_id=NEW.source_category_id AND s.tariff_version=NEW.tariff_version AND s.currency=NEW.currency) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='commission snapshot scope missing'; END IF;
  IF NEW.basis<>(SELECT s.basis FROM k06_commerce.order_line_tariff_snapshot s WHERE s.tenant_id=NEW.tenant_id AND s.order_line_id=NEW.order_line_id) OR NEW.amount<>(SELECT s.commission_amount FROM k06_commerce.order_line_tariff_snapshot s WHERE s.tenant_id=NEW.tenant_id AND s.order_line_id=NEW.order_line_id) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='commission basis and amount must equal immutable snapshot'; END IF;
END//
CREATE TRIGGER k06_commerce.bu_commission_snapshot_immutable BEFORE UPDATE ON k06_commerce.commission FOR EACH ROW
BEGIN
  IF NOT (NEW.tenant_id <=> OLD.tenant_id) OR NOT (NEW.id <=> OLD.id) OR NOT (NEW.order_id <=> OLD.order_id) OR NOT (NEW.rule_id <=> OLD.rule_id) OR NOT (NEW.order_line_id <=> OLD.order_line_id) OR NOT (NEW.target_app_id <=> OLD.target_app_id) OR NOT (NEW.source_category_id <=> OLD.source_category_id) OR NOT (NEW.tariff_version <=> OLD.tariff_version) OR NOT (NEW.basis <=> OLD.basis) OR NOT (NEW.amount <=> OLD.amount) OR NOT (NEW.currency <=> OLD.currency) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='commission provenance and amounts are immutable'; END IF;
END//
CREATE TRIGGER k06_commerce.bu_support_message_redaction BEFORE UPDATE ON k06_commerce.support_message FOR EACH ROW
BEGIN
  IF OLD.redacted_at IS NOT NULL OR OLD.ciphertext IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='support message already redacted'; END IF;
  IF NOT (NEW.id <=> OLD.id AND NEW.ticket_id <=> OLD.ticket_id AND NEW.sender_kind <=> OLD.sender_kind AND NEW.sender_customer_id <=> OLD.sender_customer_id AND NEW.sender_tenant_id <=> OLD.sender_tenant_id AND NEW.sender_staff_id <=> OLD.sender_staff_id AND NEW.sender_admin_id <=> OLD.sender_admin_id AND NEW.nonce <=> OLD.nonce AND NEW.auth_tag <=> OLD.auth_tag AND NEW.key_ref <=> OLD.key_ref AND NEW.created_at <=> OLD.created_at AND NEW.retention_until <=> OLD.retention_until) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='support message envelope metadata is immutable'; END IF;
  IF NEW.ciphertext IS NOT NULL OR NEW.redacted_at IS NULL OR NEW.redacted_at < OLD.created_at THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='support message update must be one-way redaction'; END IF;
END//
DELIMITER ;


-- K06 v0.3.6 legal-hold records; release history remains after active hold deletion.
CREATE TABLE `k06_ops`.`support_legal_hold` (
  `id` BINARY(16) NOT NULL,
  `ticket_id` BINARY(16) NOT NULL,
  `actor_admin_id` BINARY(16) NOT NULL,
  `reason_digest` BINARY(32) NOT NULL,
  `placed_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `u0` (`ticket_id`),
  KEY `i0` (`actor_admin_id`,`placed_at`)
) ENGINE=InnoDB;
CREATE TABLE `k06_ops`.`support_legal_hold_event` (
  `id` BINARY(16) NOT NULL,
  `hold_id` BINARY(16) NOT NULL,
  `ticket_id` BINARY(16) NOT NULL,
  `actor_admin_id` BINARY(16) NOT NULL,
  `action` VARCHAR(32) NOT NULL,
  `reason_digest` BINARY(32) NOT NULL,
  `created_at` DATETIME(6) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `i0` (`ticket_id`,`created_at`),
  KEY `i1` (`actor_admin_id`,`created_at`),
  CONSTRAINT `ck_support_legal_hold_event_0` CHECK (action IN ('placed','released'))
) ENGINE=InnoDB;


ALTER TABLE `k06_ops`.`support_legal_hold`
  ADD CONSTRAINT `fk_support_legal_hold_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `k06_commerce`.`support_ticket` (`id`),
  ADD CONSTRAINT `fk_support_legal_hold_actor` FOREIGN KEY (`actor_admin_id`) REFERENCES `k06_identity`.`platform_admin` (`id`);
ALTER TABLE `k06_ops`.`support_legal_hold_event`
  ADD CONSTRAINT `fk_support_legal_hold_event_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `k06_commerce`.`support_ticket` (`id`),
  ADD CONSTRAINT `fk_support_legal_hold_event_actor` FOREIGN KEY (`actor_admin_id`) REFERENCES `k06_identity`.`platform_admin` (`id`);
