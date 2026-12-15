-- Preserve the legacy grant audit and bind the new request audit to its own parent.
CREATE TABLE __PREFIX___ops.support_request_audit (
 id BINARY(16) PRIMARY KEY,
 request_id BINARY(16) NOT NULL,
 action ENUM('requested','approved','connected','revoked') NOT NULL,
 time DATETIME(6) NOT NULL,
 digest BINARY(32) NOT NULL,
 UNIQUE KEY (request_id,action),
 FOREIGN KEY (request_id) REFERENCES __PREFIX___ops.support_request(id)
) ENGINE=InnoDB;
