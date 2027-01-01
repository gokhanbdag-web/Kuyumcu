-- K06 support legal hold: active hold is a separate, narrowly writable record.
CREATE TABLE __PREFIX___ops.support_legal_hold (
 id BINARY(16) NOT NULL,
 ticket_id BINARY(16) NOT NULL,
 actor_admin_id BINARY(16) NOT NULL,
 reason_digest BINARY(32) NOT NULL,
 placed_at DATETIME(6) NOT NULL,
 PRIMARY KEY (id),
 UNIQUE KEY uq_support_legal_hold_ticket (ticket_id),
 KEY i_support_legal_hold_actor_time (actor_admin_id,placed_at),
 CONSTRAINT fk_support_legal_hold_ticket FOREIGN KEY (ticket_id) REFERENCES __PREFIX___commerce.support_ticket(id),
 CONSTRAINT fk_support_legal_hold_actor FOREIGN KEY (actor_admin_id) REFERENCES __PREFIX___identity.platform_admin(id)
) ENGINE=InnoDB;
CREATE TABLE __PREFIX___ops.support_legal_hold_event (
 id BINARY(16) NOT NULL,
 hold_id BINARY(16) NOT NULL,
 ticket_id BINARY(16) NOT NULL,
 actor_admin_id BINARY(16) NOT NULL,
 action VARCHAR(32) NOT NULL,
 reason_digest BINARY(32) NOT NULL,
 created_at DATETIME(6) NOT NULL,
 PRIMARY KEY (id),
 KEY i_support_legal_hold_event_ticket_time (ticket_id,created_at),
 KEY i_support_legal_hold_event_actor_time (actor_admin_id,created_at),
 CONSTRAINT fk_support_legal_hold_event_ticket FOREIGN KEY (ticket_id) REFERENCES __PREFIX___commerce.support_ticket(id),
 CONSTRAINT fk_support_legal_hold_event_actor FOREIGN KEY (actor_admin_id) REFERENCES __PREFIX___identity.platform_admin(id),
 CONSTRAINT ck_support_legal_hold_event_action CHECK (action IN ('placed','released'))
) ENGINE=InnoDB;
