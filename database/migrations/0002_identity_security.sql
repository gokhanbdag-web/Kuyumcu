-- K09: existing credential and session tables retained, separate security state.
ALTER TABLE __PREFIX___identity.customer ADD COLUMN auth_epoch BIGINT UNSIGNED NOT NULL DEFAULT 1;
ALTER TABLE __PREFIX___identity.mfa_factor ADD COLUMN last_counter BIGINT NOT NULL DEFAULT -1;
ALTER TABLE __PREFIX___identity.customer_mfa ADD COLUMN last_counter BIGINT NOT NULL DEFAULT -1;
ALTER TABLE __PREFIX___identity.admin_mfa ADD COLUMN last_counter BIGINT NOT NULL DEFAULT -1;
CREATE TABLE __PREFIX___identity.auth_attempt (
 scope_hash BINARY(32) PRIMARY KEY,
 attempts INT UNSIGNED NOT NULL,
 window_start BIGINT NOT NULL
) ENGINE=InnoDB;
CREATE TABLE __PREFIX___identity.login_challenge (
 token_hash BINARY(32) PRIMARY KEY,
 realm ENUM('staff','customer','admin') NOT NULL,
 account_id BINARY(16) NOT NULL,
 tenant_id BINARY(16) NULL,
 account_epoch BIGINT UNSIGNED NOT NULL,
 device_id BINARY(16) NULL,
 device_epoch BIGINT UNSIGNED NULL,
 expires_at BIGINT NOT NULL,
 attempts INT UNSIGNED NOT NULL DEFAULT 0,
 consumed_at BIGINT NULL,
 INDEX (expires_at)
) ENGINE=InnoDB;
CREATE TABLE __PREFIX___identity.verified_session (
 token_hash BINARY(32) PRIMARY KEY,
 realm ENUM('staff','customer','admin') NOT NULL,
 account_id BINARY(16) NOT NULL,
 tenant_id BINARY(16) NULL,
 account_epoch BIGINT UNSIGNED NOT NULL,
 device_id BINARY(16) NULL,
 device_epoch BIGINT UNSIGNED NULL,
 expires_at BIGINT NOT NULL,
 revoked_at BIGINT NULL,
 INDEX (realm,account_id),
 INDEX (expires_at)
) ENGINE=InnoDB;
-- Support credential state lives in the separately provisioned ops trust domain.
CREATE TABLE __PREFIX___ops.support_expert (
 id BINARY(16) PRIMARY KEY,
 public_key BINARY(32) NOT NULL UNIQUE,
 epoch BIGINT UNSIGNED NOT NULL,
 status ENUM('active','disabled') NOT NULL
) ENGINE=InnoDB;
CREATE TABLE __PREFIX___ops.support_request (
 id BINARY(16) PRIMARY KEY,
 tenant_id BINARY(16) NOT NULL,
 device_id BINARY(16) NOT NULL,
 requester_id BINARY(16) NOT NULL,
 expert_id BINARY(16) NOT NULL,
 expert_epoch BIGINT UNSIGNED NOT NULL,
 scope ENUM('redacted_diagnostics','view_only') NOT NULL,
 consent_nonce BINARY(32) NOT NULL,
 expires_at BIGINT NOT NULL,
 approved_at BIGINT NULL,
 revoked_at BIGINT NULL,
 proof_used_at BIGINT NULL,
 INDEX (tenant_id,device_id),
 FOREIGN KEY (expert_id) REFERENCES __PREFIX___ops.support_expert(id)
) ENGINE=InnoDB;
CREATE TABLE __PREFIX___ops.support_session (
 token_hash BINARY(32) PRIMARY KEY,
 request_id BINARY(16) NOT NULL UNIQUE,
 expires_at BIGINT NOT NULL,
 FOREIGN KEY (request_id) REFERENCES __PREFIX___ops.support_request(id)
) ENGINE=InnoDB;
