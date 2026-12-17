-- Challenge and access grants are bound to the original branch and Ed25519 key.
ALTER TABLE __PREFIX___identity.login_challenge
 ADD COLUMN bound_branch BINARY(16) NULL,
 ADD COLUMN device_key_hash BINARY(32) NULL;
ALTER TABLE __PREFIX___identity.verified_session
 ADD COLUMN bound_branch BINARY(16) NULL,
 ADD COLUMN device_key_hash BINARY(32) NULL;
-- Each generation references its own access digest and the original family lock.
-- Existing rows without these references cannot be exchanged for an access token.
ALTER TABLE __PREFIX___identity.staff_session
 ADD COLUMN access_hash BINARY(32) NULL UNIQUE,
 ADD COLUMN family_hash BINARY(32) NULL,
 ADD FOREIGN KEY (access_hash) REFERENCES __PREFIX___identity.verified_session(token_hash),
 ADD FOREIGN KEY (family_hash) REFERENCES __PREFIX___identity.verified_session(token_hash),
 ADD CHECK ((access_hash IS NULL) = (family_hash IS NULL));
ALTER TABLE __PREFIX___identity.customer_session
 ADD COLUMN revoked_at DATETIME(6) NULL,
 ADD COLUMN access_hash BINARY(32) NULL UNIQUE,
 ADD COLUMN family_hash BINARY(32) NULL,
 ADD FOREIGN KEY (access_hash) REFERENCES __PREFIX___identity.verified_session(token_hash),
 ADD FOREIGN KEY (family_hash) REFERENCES __PREFIX___identity.verified_session(token_hash),
 ADD CHECK ((access_hash IS NULL) = (family_hash IS NULL));
ALTER TABLE __PREFIX___identity.admin_session
 ADD COLUMN access_hash BINARY(32) NULL UNIQUE,
 ADD COLUMN family_hash BINARY(32) NULL,
 ADD FOREIGN KEY (access_hash) REFERENCES __PREFIX___identity.verified_session(token_hash),
 ADD FOREIGN KEY (family_hash) REFERENCES __PREFIX___identity.verified_session(token_hash),
 ADD CHECK ((access_hash IS NULL) = (family_hash IS NULL));
