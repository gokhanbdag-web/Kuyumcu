ALTER TABLE __PREFIX___commerce.support_message
    ADD COLUMN wrapped_key MEDIUMBLOB NULL AFTER key_ref,
    ADD CONSTRAINT ck_support_message_wrapped_key_size
        CHECK (wrapped_key IS NULL OR OCTET_LENGTH(wrapped_key)<=8192);
