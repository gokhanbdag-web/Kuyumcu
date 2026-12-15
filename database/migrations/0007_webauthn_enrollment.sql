-- Privileged registration grants are not writable by login or support runtimes.
CREATE TABLE __PREFIX___identity.admin_webauthn_grant (
 token_hash BINARY(32) PRIMARY KEY,
 challenge BINARY(32) NOT NULL UNIQUE,
 account_id BINARY(16) NOT NULL,
 account_epoch BIGINT UNSIGNED NOT NULL,
 expires_at BIGINT NOT NULL,
 used_at BIGINT NULL,
 INDEX (account_id)
) ENGINE=InnoDB;
CREATE TABLE __PREFIX___ops.support_webauthn_grant (
 token_hash BINARY(32) PRIMARY KEY,
 challenge BINARY(32) NOT NULL UNIQUE,
 expert_id BINARY(16) NOT NULL,
 public_key BINARY(32) NOT NULL,
 expires_at BIGINT NOT NULL,
 used_at BIGINT NULL,
 INDEX (expert_id)
) ENGINE=InnoDB;
