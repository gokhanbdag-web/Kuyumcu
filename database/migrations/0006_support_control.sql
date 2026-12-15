-- Independent support authority; disabled by default, epoch prevents resurrection.
CREATE TABLE __PREFIX___ops.support_control (
 id TINYINT UNSIGNED PRIMARY KEY,
 enabled TINYINT UNSIGNED NOT NULL,
 epoch BIGINT UNSIGNED NOT NULL,
 CHECK (id=1), CHECK (enabled IN (0,1))
) ENGINE=InnoDB;
INSERT INTO __PREFIX___ops.support_control (id,enabled,epoch) VALUES (1,0,1);
ALTER TABLE __PREFIX___ops.support_request ADD COLUMN control_epoch BIGINT UNSIGNED NOT NULL DEFAULT 0;
