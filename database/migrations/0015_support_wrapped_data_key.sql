ALTER TABLE __PREFIX___commerce.support_message
    ADD COLUMN wrapped_key MEDIUMBLOB NULL AFTER key_ref;
