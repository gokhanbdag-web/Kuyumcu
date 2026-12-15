CREATE TABLE __PREFIX___identity.factor_enrollment_grant (
 token_hash BINARY(32) PRIMARY KEY,
 realm ENUM('staff','customer') NOT NULL,
 account_id BINARY(16) NOT NULL,
 tenant_id BINARY(16) NULL,
 account_epoch BIGINT UNSIGNED NOT NULL,
 expires_at BIGINT NOT NULL,
 used_at BIGINT NULL,
 INDEX (realm,account_id)
) ENGINE=InnoDB;
