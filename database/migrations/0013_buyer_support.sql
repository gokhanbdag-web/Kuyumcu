-- K06 buyer support: encrypted first-message envelope and typed sender ownership.
ALTER TABLE __PREFIX___commerce.support_ticket
 ADD UNIQUE KEY uq_support_ticket_id_customer (id,customer_id),
 ADD UNIQUE KEY uq_support_ticket_id_tenant (id,tenant_id),
 ADD CONSTRAINT fk_support_ticket_customer FOREIGN KEY (customer_id) REFERENCES __PREFIX___identity.customer(id),
 ADD CONSTRAINT fk_support_ticket_tenant FOREIGN KEY (tenant_id) REFERENCES __PREFIX___identity.tenant(id),
 ADD CONSTRAINT ck_support_ticket_owner CHECK (customer_id IS NOT NULL OR tenant_id IS NOT NULL);
CREATE TABLE __PREFIX___commerce.support_message (
 id BINARY(16) NOT NULL,
 ticket_id BINARY(16) NOT NULL,
 sender_kind VARCHAR(32) NOT NULL,
 sender_customer_id BINARY(16) NULL,
 sender_tenant_id BINARY(16) NULL,
 sender_staff_id BINARY(16) NULL,
 sender_admin_id BINARY(16) NULL,
 ciphertext MEDIUMBLOB NULL,
 nonce BINARY(12) NOT NULL,
 auth_tag BINARY(16) NOT NULL,
 key_ref BINARY(16) NOT NULL,
 created_at DATETIME(6) NOT NULL,
 retention_until DATETIME(6) NOT NULL,
 redacted_at DATETIME(6) NULL,
 PRIMARY KEY (id),
 KEY i_support_message_ticket_time (ticket_id,created_at),
 KEY i_support_message_retention (retention_until),
 KEY i_support_message_sender_customer (sender_customer_id),
 KEY i_support_message_sender_staff (sender_tenant_id,sender_staff_id),
 KEY i_support_message_sender_admin (sender_admin_id),
 CONSTRAINT fk_support_message_ticket FOREIGN KEY (ticket_id) REFERENCES __PREFIX___commerce.support_ticket(id),
 CONSTRAINT fk_support_message_customer FOREIGN KEY (sender_customer_id) REFERENCES __PREFIX___identity.customer(id),
 CONSTRAINT fk_support_message_staff FOREIGN KEY (sender_tenant_id,sender_staff_id) REFERENCES __PREFIX___identity.staff(tenant_id,id),
 CONSTRAINT fk_support_message_admin FOREIGN KEY (sender_admin_id) REFERENCES __PREFIX___identity.platform_admin(id),
 CONSTRAINT fk_support_message_buyer_owner FOREIGN KEY (ticket_id,sender_customer_id) REFERENCES __PREFIX___commerce.support_ticket(id,customer_id),
 CONSTRAINT fk_support_message_staff_owner FOREIGN KEY (ticket_id,sender_tenant_id) REFERENCES __PREFIX___commerce.support_ticket(id,tenant_id),
 CONSTRAINT ck_support_message_sender CHECK (
  (sender_kind='buyer' AND sender_customer_id IS NOT NULL AND sender_tenant_id IS NULL AND sender_staff_id IS NULL AND sender_admin_id IS NULL) OR
  (sender_kind='seller' AND sender_customer_id IS NULL AND sender_tenant_id IS NOT NULL AND sender_staff_id IS NOT NULL AND sender_admin_id IS NULL) OR
  (sender_kind='support' AND sender_customer_id IS NULL AND (
   (sender_tenant_id IS NOT NULL AND sender_staff_id IS NOT NULL AND sender_admin_id IS NULL) OR
   (sender_tenant_id IS NULL AND sender_staff_id IS NULL AND sender_admin_id IS NOT NULL)
  ))
 ),
 CONSTRAINT ck_support_message_ciphertext CHECK (
  (redacted_at IS NULL AND ciphertext IS NOT NULL AND OCTET_LENGTH(ciphertext)>0) OR
  (redacted_at IS NOT NULL AND ciphertext IS NULL)
 ),
 CONSTRAINT ck_support_message_retention CHECK (retention_until>created_at),
 CONSTRAINT ck_support_message_redaction CHECK (redacted_at IS NULL OR redacted_at>=created_at)
) ENGINE=InnoDB;
