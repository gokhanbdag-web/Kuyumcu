-- Trusted expert credential registration is separate from runtime consent.
ALTER TABLE __PREFIX___ops.support_expert ADD COLUMN webauthn_credential BLOB NULL;
ALTER TABLE __PREFIX___ops.support_expert ADD COLUMN webauthn_counter BIGINT UNSIGNED NOT NULL DEFAULT 0;
