CREATE TABLE __PREFIX___catalog.hub_catalog_state (
 app_id BIGINT UNSIGNED PRIMARY KEY,
 revision BIGINT UNSIGNED NOT NULL DEFAULT 0,
 token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
 phase ENUM('syncing','pending','ready','blocked') NOT NULL,
 touched_at DATETIME(6) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE __PREFIX___catalog.hub_catalog_snapshot (
 app_id BIGINT UNSIGNED NOT NULL,
 token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 revision BIGINT UNSIGNED NOT NULL,
 manifest JSON NOT NULL,
 imported_at DATETIME(6) NOT NULL,
 PRIMARY KEY (app_id,token)
) ENGINE=InnoDB;
CREATE TABLE __PREFIX___catalog.hub_catalog_node (
 app_id BIGINT UNSIGNED NOT NULL,
 token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 node_id BIGINT UNSIGNED NOT NULL,
 parent_id BIGINT UNSIGNED NULL,
 title VARCHAR(512) NOT NULL,
 release_id BIGINT UNSIGNED NOT NULL,
 selectable TINYINT UNSIGNED NOT NULL,
 scope_revision BIGINT UNSIGNED NULL,
 PRIMARY KEY(app_id,token,node_id),
 FOREIGN KEY(app_id,token) REFERENCES __PREFIX___catalog.hub_catalog_snapshot(app_id,token),
 FOREIGN KEY(app_id,token,parent_id) REFERENCES __PREFIX___catalog.hub_catalog_node(app_id,token,node_id)
) ENGINE=InnoDB;
CREATE TABLE __PREFIX___catalog.hub_catalog_field (
 app_id BIGINT UNSIGNED NOT NULL,
 token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 node_id BIGINT UNSIGNED NOT NULL,
 field_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(512) NOT NULL,
 kind ENUM('enum','text') NOT NULL,
 release_id BIGINT UNSIGNED NOT NULL,
 mandatory TINYINT UNSIGNED NOT NULL,
 variation TINYINT UNSIGNED NOT NULL,
 PRIMARY KEY(app_id,token,node_id,field_id),
 FOREIGN KEY(app_id,token,node_id) REFERENCES __PREFIX___catalog.hub_catalog_node(app_id,token,node_id)
) ENGINE=InnoDB;
CREATE TABLE __PREFIX___catalog.hub_catalog_option (
 app_id BIGINT UNSIGNED NOT NULL,
 token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 node_id BIGINT UNSIGNED NOT NULL,
 field_id BIGINT UNSIGNED NOT NULL,
 option_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(512) NOT NULL,
 release_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(app_id,token,node_id,field_id,option_id),
 FOREIGN KEY(app_id,token,node_id,field_id) REFERENCES __PREFIX___catalog.hub_catalog_field(app_id,token,node_id,field_id)
) ENGINE=InnoDB;
