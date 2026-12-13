-- Isolated Session 06 candidate. This database is NOT a production migration
-- and is deliberately separate from the unchanged 163-table physical model.
CREATE DATABASE k06_migration_probe CHARACTER SET utf8mb4 COLLATE utf8mb4_bin;
USE k06_migration_probe;
CREATE TABLE access_scope (
  login_name VARCHAR(80) PRIMARY KEY, tenant VARCHAR(80) NOT NULL,
  store VARCHAR(80) NOT NULL, actor VARCHAR(80) NOT NULL,
  app VARCHAR(80) NOT NULL, target VARCHAR(80) NOT NULL, sector VARCHAR(80) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE authority (
  tenant VARCHAR(80) NOT NULL, store VARCHAR(80) NOT NULL,
  source_ref VARCHAR(80) NOT NULL,
  writer ENUM('kuyumcu_erp','kodpazar_stock','source_erp') NOT NULL,
  revision BIGINT NOT NULL CHECK(revision>0), frozen BOOLEAN NOT NULL CHECK(frozen IN (0,1)),
  outstanding INT NOT NULL CHECK(outstanding>=0), live_writes INT NOT NULL DEFAULT 0 CHECK(live_writes>=0),
  PRIMARY KEY(tenant,store)
) ENGINE=InnoDB;
CREATE TABLE source_grant (
  tenant VARCHAR(80) NOT NULL, store VARCHAR(80) NOT NULL, source_ref VARCHAR(80) NOT NULL,
  app VARCHAR(80) NOT NULL, target VARCHAR(80) NOT NULL, sector VARCHAR(80) NOT NULL,
  source_kind ENUM('own_erp','web_integration','external_erp') NOT NULL,
  actor VARCHAR(80) NOT NULL, source_version VARCHAR(80) NOT NULL,
  grant_version BIGINT NOT NULL CHECK(grant_version>0), consent_ref VARCHAR(80) NOT NULL,
  capability ENUM('file_once','api_once','api_continuous','db_once') NOT NULL,
  expires_at DATETIME(6) NOT NULL, revoked BOOLEAN NOT NULL CHECK(revoked IN (0,1)),
  PRIMARY KEY(tenant,store,source_ref)
) ENGINE=InnoDB;
CREATE TABLE batch (
  tenant VARCHAR(80) NOT NULL, store VARCHAR(80) NOT NULL, batch_id VARCHAR(80) NOT NULL,
  source_ref VARCHAR(80) NOT NULL, source_version VARCHAR(80) NOT NULL,
  grant_version BIGINT NOT NULL CHECK(grant_version>0), consent_ref VARCHAR(80) NOT NULL,
  app VARCHAR(80) NOT NULL, target VARCHAR(80) NOT NULL, sector VARCHAR(80) NOT NULL,
  source_kind ENUM('own_erp','web_integration','external_erp') NOT NULL,
  actor VARCHAR(80) NOT NULL, capability ENUM('file_once','api_once','db_once') NOT NULL,
  source_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  mapping_version BIGINT NOT NULL CHECK(mapping_version>0),
  preview_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  approved_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin,
  manifest_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  expected_writer ENUM('kuyumcu_erp','kodpazar_stock','source_erp') NOT NULL,
  expected_revision BIGINT NOT NULL CHECK(expected_revision>0),
  state ENUM('preview','approved','paused','complete','cancelled') NOT NULL,
  total_rows INT NOT NULL CHECK(total_rows BETWEEN 1 AND 100),
  checkpoint INT NOT NULL DEFAULT 0 CHECK(checkpoint>=0 AND checkpoint<=total_rows),
  quarantine_rows INT NOT NULL CHECK(quarantine_rows>=0),
  quantity_minor DECIMAL(24,0) NOT NULL CHECK(quantity_minor>=0),
  amount_minor DECIMAL(20,0) NOT NULL CHECK(amount_minor>=0),
  unit ENUM('g','piece') NOT NULL, currency ENUM('TRY','USD','EUR') NOT NULL,
  reconciled_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin,
  PRIMARY KEY(tenant,store,batch_id),
  FOREIGN KEY(tenant,store,source_ref) REFERENCES source_grant(tenant,store,source_ref)
) ENGINE=InnoDB;
CREATE TABLE staged_row (
  tenant VARCHAR(80) NOT NULL, store VARCHAR(80) NOT NULL, batch_id VARCHAR(80) NOT NULL,
  row_no INT NOT NULL CHECK(row_no BETWEEN 1 AND 100),
  source_id VARCHAR(80) NOT NULL, kind ENUM('stock','history_sale') NOT NULL,
  record_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  unit ENUM('g','piece') NOT NULL, quantity_minor DECIMAL(24,0) NOT NULL CHECK(quantity_minor>=0),
  amount_minor DECIMAL(20,0) NOT NULL CHECK(amount_minor>=0), currency ENUM('TRY','USD','EUR') NOT NULL,
  row_json TEXT NOT NULL CHECK(JSON_VALID(row_json)),
  PRIMARY KEY(tenant,store,batch_id,row_no), UNIQUE(tenant,store,batch_id,kind,source_id),
  FOREIGN KEY(tenant,store,batch_id) REFERENCES batch(tenant,store,batch_id),
  CHECK(JSON_CONTAINS_PATH(row_json,'all','$.row_no','$.source_id','$.kind','$.record_digest','$.unit','$.quantity_minor','$.amount_minor','$.currency')=1),
  CHECK(JSON_LENGTH(row_json)=8),
  CHECK(JSON_UNQUOTE(JSON_EXTRACT(row_json,'$.row_no'))=row_no),
  CHECK(JSON_UNQUOTE(JSON_EXTRACT(row_json,'$.source_id'))=source_id),
  CHECK(JSON_UNQUOTE(JSON_EXTRACT(row_json,'$.kind'))=kind),
  CHECK(JSON_UNQUOTE(JSON_EXTRACT(row_json,'$.record_digest'))=record_digest),
  CHECK(JSON_UNQUOTE(JSON_EXTRACT(row_json,'$.unit'))=unit),
  CHECK(JSON_UNQUOTE(JSON_EXTRACT(row_json,'$.quantity_minor'))=quantity_minor),
  CHECK(JSON_UNQUOTE(JSON_EXTRACT(row_json,'$.amount_minor'))=amount_minor),
  CHECK(JSON_UNQUOTE(JSON_EXTRACT(row_json,'$.currency'))=currency)
) ENGINE=InnoDB;
CREATE TABLE imported_identity (
  tenant VARCHAR(80) NOT NULL, store VARCHAR(80) NOT NULL, source_ref VARCHAR(80) NOT NULL,
  kind ENUM('stock','history_sale') NOT NULL, source_id VARCHAR(80) NOT NULL,
  record_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  unit ENUM('g','piece') NOT NULL, quantity_minor DECIMAL(24,0) NOT NULL,
  amount_minor DECIMAL(20,0) NOT NULL, currency ENUM('TRY','USD','EUR') NOT NULL,
  PRIMARY KEY(tenant,store,source_ref,kind,source_id),
  FOREIGN KEY(tenant,store,source_ref) REFERENCES source_grant(tenant,store,source_ref)
) ENGINE=InnoDB;
CREATE TABLE row_receipt (
  tenant VARCHAR(80) NOT NULL, store VARCHAR(80) NOT NULL, batch_id VARCHAR(80) NOT NULL,
  row_no INT NOT NULL, record_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  action ENUM('inserted','replay') NOT NULL,
  PRIMARY KEY(tenant,store,batch_id,row_no),
  FOREIGN KEY(tenant,store,batch_id,row_no) REFERENCES staged_row(tenant,store,batch_id,row_no)
) ENGINE=InnoDB;
CREATE TABLE cutover_receipt (
  tenant VARCHAR(80) NOT NULL, store VARCHAR(80) NOT NULL, batch_id VARCHAR(80) NOT NULL,
  old_revision BIGINT NOT NULL, new_revision BIGINT NOT NULL,
  preview_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  PRIMARY KEY(tenant,store,batch_id), UNIQUE(tenant,store,old_revision),
  FOREIGN KEY(tenant,store,batch_id) REFERENCES batch(tenant,store,batch_id),
  CHECK(new_revision=old_revision+1)
) ENGINE=InnoDB;
DELIMITER //
CREATE TRIGGER stage_insert BEFORE INSERT ON staged_row FOR EACH ROW
BEGIN
 IF NOT EXISTS(SELECT 1 FROM batch WHERE tenant=NEW.tenant AND store=NEW.store AND batch_id=NEW.batch_id AND state='preview') THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='stage is sealed'; END IF;
END//
CREATE TRIGGER stage_update BEFORE UPDATE ON staged_row FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='stage is immutable'; END//
CREATE TRIGGER stage_delete BEFORE DELETE ON staged_row FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='stage is immutable'; END//
CREATE TRIGGER identity_update BEFORE UPDATE ON imported_identity FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='source identity is immutable'; END//
CREATE TRIGGER identity_delete BEFORE DELETE ON imported_identity FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='source identity is immutable'; END//
CREATE TRIGGER batch_context_update BEFORE UPDATE ON batch FOR EACH ROW
BEGIN
 IF OLD.state<>'preview' AND NOT (
  OLD.tenant<=>NEW.tenant AND OLD.store<=>NEW.store AND OLD.batch_id<=>NEW.batch_id AND OLD.source_ref<=>NEW.source_ref
  AND OLD.source_version<=>NEW.source_version AND OLD.grant_version<=>NEW.grant_version AND OLD.consent_ref<=>NEW.consent_ref
  AND OLD.app<=>NEW.app AND OLD.target<=>NEW.target AND OLD.sector<=>NEW.sector AND OLD.source_kind<=>NEW.source_kind
  AND OLD.actor<=>NEW.actor AND OLD.capability<=>NEW.capability AND OLD.source_digest<=>NEW.source_digest
  AND OLD.mapping_version<=>NEW.mapping_version AND OLD.preview_digest<=>NEW.preview_digest AND OLD.approved_digest<=>NEW.approved_digest
  AND OLD.manifest_digest<=>NEW.manifest_digest AND OLD.expected_writer<=>NEW.expected_writer AND OLD.expected_revision<=>NEW.expected_revision
  AND OLD.total_rows<=>NEW.total_rows AND OLD.quarantine_rows<=>NEW.quarantine_rows AND OLD.quantity_minor<=>NEW.quantity_minor
  AND OLD.amount_minor<=>NEW.amount_minor AND OLD.unit<=>NEW.unit AND OLD.currency<=>NEW.currency
 ) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='approved batch context is immutable'; END IF;
 IF OLD.state<>'preview' AND NEW.state='preview' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='cannot unseal preview'; END IF;
 IF NEW.checkpoint<OLD.checkpoint THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='checkpoint cannot rewind'; END IF;
END//
CREATE PROCEDURE assert_scope(IN p_tenant VARCHAR(80), IN p_store VARCHAR(80))
BEGIN
 IF NOT EXISTS(SELECT 1 FROM access_scope WHERE login_name=SUBSTRING_INDEX(USER(),'@',1) AND tenant=p_tenant AND store=p_store AND target='kuyumcu' AND sector='jewelry') THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='authenticated scope'; END IF;
END//
CREATE PROCEDURE assert_grant(IN p_tenant VARCHAR(80), IN p_store VARCHAR(80), IN p_batch VARCHAR(80))
BEGIN
 DECLARE v_source VARCHAR(80); DECLARE v_rev BIGINT; DECLARE v_revoked BOOLEAN; DECLARE v_expiry DATETIME(6);
 SELECT source_ref INTO v_source FROM batch WHERE tenant=p_tenant AND store=p_store AND batch_id=p_batch;
 SELECT grant_version,revoked,expires_at INTO v_rev,v_revoked,v_expiry FROM source_grant
   WHERE tenant=p_tenant AND store=p_store AND source_ref=v_source FOR UPDATE;
 IF v_rev IS NULL OR v_revoked<>0 OR v_expiry<=UTC_TIMESTAMP(6) OR NOT EXISTS(
  SELECT 1 FROM batch b JOIN source_grant g ON g.tenant=b.tenant AND g.store=b.store AND g.source_ref=b.source_ref
  JOIN access_scope a ON a.tenant=b.tenant AND a.store=b.store AND a.login_name=SUBSTRING_INDEX(USER(),'@',1)
  WHERE b.tenant=p_tenant AND b.store=p_store AND b.batch_id=p_batch
   AND b.grant_version=g.grant_version AND b.source_version=g.source_version AND b.consent_ref=g.consent_ref
   AND b.app=g.app AND b.target=g.target AND b.sector=g.sector AND b.source_kind=g.source_kind AND b.capability=g.capability
   AND b.actor=g.actor AND b.actor=a.actor AND b.app=a.app AND b.target=a.target AND b.sector=a.sector
 ) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='source grant changed'; END IF;
END//
CREATE PROCEDURE apply_next(IN p_tenant VARCHAR(80), IN p_store VARCHAR(80), IN p_batch VARCHAR(80),
  IN p_row INT, IN p_preview CHAR(64), IN p_fail BOOLEAN)
proc: BEGIN
 DECLARE v_revision BIGINT; DECLARE v_writer VARCHAR(80); DECLARE v_authority_source VARCHAR(80); DECLARE v_source VARCHAR(80);
 DECLARE v_checkpoint INT; DECLARE v_total INT; DECLARE v_expected BIGINT; DECLARE v_state VARCHAR(80);
 DECLARE v_expected_writer VARCHAR(80); DECLARE v_preview CHAR(64); DECLARE v_approved CHAR(64);
 DECLARE v_manifest CHAR(64); DECLARE v_actual_manifest CHAR(64); DECLARE v_rows INT; DECLARE v_quarantine INT;
 DECLARE v_source_id VARCHAR(80); DECLARE v_kind VARCHAR(80); DECLARE v_digest CHAR(64); DECLARE v_existing CHAR(64);
 DECLARE v_unit VARCHAR(80); DECLARE v_quantity DECIMAL(24,0); DECLARE v_amount DECIMAL(20,0); DECLARE v_currency VARCHAR(80);
 DECLARE v_action VARCHAR(10) DEFAULT 'inserted';
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 START TRANSACTION;
 CALL assert_scope(p_tenant,p_store);
 SELECT revision,writer,source_ref INTO v_revision,v_writer,v_authority_source FROM authority WHERE tenant=p_tenant AND store=p_store FOR UPDATE;
 SELECT source_ref,checkpoint,total_rows,expected_revision,state,expected_writer,preview_digest,approved_digest,manifest_digest,quarantine_rows
  INTO v_source,v_checkpoint,v_total,v_expected,v_state,v_expected_writer,v_preview,v_approved,v_manifest,v_quarantine
  FROM batch WHERE tenant=p_tenant AND store=p_store AND batch_id=p_batch FOR UPDATE;
 CALL assert_grant(p_tenant,p_store,p_batch);
 IF v_checkpoint IS NULL OR v_revision IS NULL OR v_revision<>v_expected OR v_writer<>v_expected_writer OR v_authority_source<>v_source OR v_state NOT IN ('approved','paused','complete')
   OR p_preview IS NULL OR v_approved IS NULL OR v_preview<>p_preview OR v_approved<>v_preview OR v_quarantine<>0 THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='batch context or approval'; END IF;
 SET SESSION group_concat_max_len=1048576;
 SELECT COUNT(*),SHA2(GROUP_CONCAT(row_json ORDER BY row_no SEPARATOR '\n'),256) INTO v_rows,v_actual_manifest
  FROM staged_row WHERE tenant=p_tenant AND store=p_store AND batch_id=p_batch;
 IF v_rows<>v_total OR v_actual_manifest IS NULL OR v_actual_manifest<>v_manifest THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='approved manifest'; END IF;
 IF p_row IS NULL OR p_row<1 OR p_row>v_total THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='row bound'; END IF;
 IF p_row<=v_checkpoint THEN
  IF NOT EXISTS(SELECT 1 FROM row_receipt r JOIN staged_row s ON s.tenant=r.tenant AND s.store=r.store AND s.batch_id=r.batch_id AND s.row_no=r.row_no AND s.record_digest=r.record_digest
    WHERE r.tenant=p_tenant AND r.store=p_store AND r.batch_id=p_batch AND r.row_no=p_row) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='checkpoint receipt'; END IF;
  COMMIT; LEAVE proc;
 END IF;
 IF p_row<>v_checkpoint+1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='checkpoint gap'; END IF;
 SELECT source_id,kind,record_digest,unit,quantity_minor,amount_minor,currency
  INTO v_source_id,v_kind,v_digest,v_unit,v_quantity,v_amount,v_currency
  FROM staged_row WHERE tenant=p_tenant AND store=p_store AND batch_id=p_batch AND row_no=p_row;
 SELECT record_digest INTO v_existing FROM imported_identity WHERE tenant=p_tenant AND store=p_store AND source_ref=v_source AND kind=v_kind AND source_id=v_source_id;
 IF v_existing IS NULL THEN
  INSERT INTO imported_identity VALUES(p_tenant,p_store,v_source,v_kind,v_source_id,v_digest,v_unit,v_quantity,v_amount,v_currency);
 ELSE
  IF v_existing<>v_digest OR NOT EXISTS(SELECT 1 FROM imported_identity WHERE tenant=p_tenant AND store=p_store AND source_ref=v_source
    AND kind=v_kind AND source_id=v_source_id AND unit=v_unit AND quantity_minor=v_quantity AND amount_minor=v_amount AND currency=v_currency) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='source identity conflict'; END IF;
  SET v_action='replay';
 END IF;
 IF p_fail=1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='injected interruption'; END IF;
 INSERT INTO row_receipt VALUES(p_tenant,p_store,p_batch,p_row,v_digest,v_action);
 UPDATE batch SET checkpoint=p_row,state=IF(p_row=total_rows,'complete','paused') WHERE tenant=p_tenant AND store=p_store AND batch_id=p_batch;
 COMMIT;
END//
CREATE PROCEDURE reconcile(IN p_tenant VARCHAR(80), IN p_store VARCHAR(80), IN p_batch VARCHAR(80), IN p_preview CHAR(64))
BEGIN
 DECLARE v_revision BIGINT; DECLARE v_writer VARCHAR(80); DECLARE v_source VARCHAR(80); DECLARE v_total INT; DECLARE v_checkpoint INT;
 DECLARE v_quantity DECIMAL(24,0); DECLARE v_amount DECIMAL(20,0); DECLARE v_unit VARCHAR(80); DECLARE v_currency VARCHAR(80);
 DECLARE v_count INT; DECLARE v_actual_quantity DECIMAL(24,0); DECLARE v_actual_amount DECIMAL(20,0);
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 START TRANSACTION; CALL assert_scope(p_tenant,p_store);
 SELECT revision,writer,source_ref INTO v_revision,v_writer,v_source FROM authority WHERE tenant=p_tenant AND store=p_store FOR UPDATE;
 SELECT total_rows,checkpoint,quantity_minor,amount_minor,unit,currency INTO v_total,v_checkpoint,v_quantity,v_amount,v_unit,v_currency
  FROM batch WHERE tenant=p_tenant AND store=p_store AND batch_id=p_batch AND state='complete' AND approved_digest=p_preview
  AND preview_digest=p_preview AND quarantine_rows=0 AND expected_revision=v_revision AND expected_writer=v_writer AND source_ref=v_source FOR UPDATE;
 CALL assert_grant(p_tenant,p_store,p_batch);
 IF v_total IS NULL OR v_total<>v_checkpoint THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='incomplete reconciliation'; END IF;
 SELECT COUNT(*),SUM(i.quantity_minor),SUM(i.amount_minor) INTO v_count,v_actual_quantity,v_actual_amount
  FROM staged_row s JOIN row_receipt r ON r.tenant=s.tenant AND r.store=s.store AND r.batch_id=s.batch_id AND r.row_no=s.row_no AND r.record_digest=s.record_digest
  JOIN imported_identity i ON i.tenant=s.tenant AND i.store=s.store AND i.source_ref=(SELECT source_ref FROM batch WHERE tenant=p_tenant AND store=p_store AND batch_id=p_batch)
   AND i.kind=s.kind AND i.source_id=s.source_id AND i.record_digest=s.record_digest
   AND i.unit=s.unit AND i.currency=s.currency AND i.quantity_minor=s.quantity_minor AND i.amount_minor=s.amount_minor
  WHERE s.tenant=p_tenant AND s.store=p_store AND s.batch_id=p_batch AND i.unit=v_unit AND i.currency=v_currency;
 IF v_count<>v_total OR v_actual_quantity<>v_quantity OR v_actual_amount<>v_amount THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='reconciliation mismatch'; END IF;
 UPDATE batch SET reconciled_digest=p_preview WHERE tenant=p_tenant AND store=p_store AND batch_id=p_batch;
 COMMIT;
END//
CREATE PROCEDURE freeze_writer(IN p_tenant VARCHAR(80),IN p_store VARCHAR(80),IN p_revision BIGINT)
BEGIN
 CALL assert_scope(p_tenant,p_store);
 UPDATE authority SET frozen=1 WHERE tenant=p_tenant AND store=p_store AND revision=p_revision AND frozen=0;
 IF ROW_COUNT()<>1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='freeze revision'; END IF;
END//
CREATE PROCEDURE cutover(IN p_tenant VARCHAR(80),IN p_store VARCHAR(80),IN p_batch VARCHAR(80),IN p_preview CHAR(64),IN p_new_source VARCHAR(80))
BEGIN
 DECLARE v_revision BIGINT; DECLARE v_writer VARCHAR(80); DECLARE v_source VARCHAR(80); DECLARE v_frozen BOOLEAN; DECLARE v_outstanding INT;
 DECLARE v_ok VARCHAR(80);
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 START TRANSACTION; CALL assert_scope(p_tenant,p_store);
 SELECT revision,writer,source_ref,frozen,outstanding INTO v_revision,v_writer,v_source,v_frozen,v_outstanding FROM authority WHERE tenant=p_tenant AND store=p_store FOR UPDATE;
 SELECT batch_id INTO v_ok FROM batch WHERE tenant=p_tenant AND store=p_store AND batch_id=p_batch AND checkpoint=total_rows AND state='complete'
  AND source_kind='own_erp' AND quarantine_rows=0 AND preview_digest=p_preview AND approved_digest=p_preview AND reconciled_digest=p_preview
  AND expected_writer=v_writer AND expected_revision=v_revision AND source_ref=v_source FOR UPDATE;
 CALL assert_grant(p_tenant,p_store,p_batch);
 IF v_ok IS NULL OR v_frozen IS NULL OR v_frozen<>1 OR v_outstanding<>0 OR p_new_source IS NULL OR p_new_source<>'kuyumcu-local' THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='cutover preconditions'; END IF;
 INSERT INTO cutover_receipt VALUES(p_tenant,p_store,p_batch,v_revision,v_revision+1,p_preview);
 UPDATE authority SET writer='kuyumcu_erp',source_ref=p_new_source,revision=revision+1,frozen=0 WHERE tenant=p_tenant AND store=p_store;
 COMMIT;
END//
CREATE PROCEDURE live_write(IN p_tenant VARCHAR(80),IN p_store VARCHAR(80),IN p_source VARCHAR(80),IN p_writer VARCHAR(80),IN p_revision BIGINT)
BEGIN
 CALL assert_scope(p_tenant,p_store);
 UPDATE authority SET live_writes=live_writes+1 WHERE tenant=p_tenant AND store=p_store AND source_ref=p_source AND writer=p_writer AND revision=p_revision AND frozen=0;
 IF ROW_COUNT()<>1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='single writer fence'; END IF;
END//
DELIMITER ;
-- This one-tenant aggregate is a narrow fixture, not a general RLS service.
CREATE SQL SECURITY DEFINER VIEW progress_a AS SELECT batch_id,state,total_rows,checkpoint,quarantine_rows FROM batch WHERE tenant='tenant-a' AND store='store-a';
CREATE USER 'k06_migration_a'@'localhost' IDENTIFIED BY '06-migration-only';
GRANT SELECT ON k06_migration_probe.progress_a TO 'k06_migration_a'@'localhost';
GRANT EXECUTE ON PROCEDURE k06_migration_probe.apply_next TO 'k06_migration_a'@'localhost';
GRANT EXECUTE ON PROCEDURE k06_migration_probe.reconcile TO 'k06_migration_a'@'localhost';
GRANT EXECUTE ON PROCEDURE k06_migration_probe.freeze_writer TO 'k06_migration_a'@'localhost';
GRANT EXECUTE ON PROCEDURE k06_migration_probe.cutover TO 'k06_migration_a'@'localhost';
GRANT EXECUTE ON PROCEDURE k06_migration_probe.live_write TO 'k06_migration_a'@'localhost';
