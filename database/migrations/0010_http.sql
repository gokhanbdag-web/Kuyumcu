CREATE TABLE `__PREFIX___ops`.http_limit (
 scope_hash BINARY(32) PRIMARY KEY, slot BIGINT UNSIGNED NOT NULL, hits INT UNSIGNED NOT NULL
) ENGINE=InnoDB;
CREATE TABLE `__PREFIX___ops`.http_source (
 source_id BINARY(16) PRIMARY KEY, tenant_id BINARY(16) NOT NULL, verify_key BINARY(32) NOT NULL UNIQUE,
 active TINYINT NOT NULL DEFAULT 0, FOREIGN KEY (tenant_id) REFERENCES `__PREFIX___identity`.tenant(id)
) ENGINE=InnoDB;
CREATE TABLE `__PREFIX___ops`.http_inbox (
 source_id BINARY(16) NOT NULL, event_id BINARY(16) NOT NULL, tenant_id BINARY(16) NOT NULL,
 digest BINARY(32) NOT NULL, received_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 PRIMARY KEY(source_id,event_id), FOREIGN KEY(source_id) REFERENCES `__PREFIX___ops`.http_source(source_id)
) ENGINE=InnoDB;
CREATE TABLE `__PREFIX___ops`.http_outbox (
 source_id BINARY(16) NOT NULL, event_id BINARY(16) NOT NULL, created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 PRIMARY KEY(source_id,event_id), FOREIGN KEY(source_id,event_id) REFERENCES `__PREFIX___ops`.http_inbox(source_id,event_id)
) ENGINE=InnoDB;
