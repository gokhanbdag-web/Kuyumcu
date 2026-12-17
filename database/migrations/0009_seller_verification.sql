-- K11: fail-closed branch/activity verification. No seeded legal policy or approval.
ALTER TABLE `__PREFIX___identity`.`seller_application`
 ADD COLUMN activity_snapshot VARCHAR(191) NULL,
 ADD COLUMN policy_snapshot BIGINT UNSIGNED NULL,
 ADD COLUMN policy_ref BINARY(16) NULL,
 ADD COLUMN submitted_by BINARY(16) NULL,
 ADD COLUMN reviewed_by BINARY(16) NULL,
 ADD COLUMN reviewed_at DATETIME(6) NULL,
 ADD UNIQUE KEY uq_k11_application_branch (tenant_id,branch_id,id),
 ADD CONSTRAINT fk_k11_submitter FOREIGN KEY (tenant_id,submitted_by) REFERENCES `__PREFIX___identity`.`staff` (tenant_id,id) ON DELETE RESTRICT,
 ADD CONSTRAINT fk_k11_reviewer FOREIGN KEY (reviewed_by) REFERENCES `__PREFIX___identity`.`platform_admin` (id) ON DELETE RESTRICT;
ALTER TABLE `__PREFIX___identity`.`verification_document`
 ADD UNIQUE KEY uq_k11_document_type (tenant_id,application_id,type),
 ADD UNIQUE KEY uq_k11_protected_object (tenant_id,protected_object_id);
CREATE TABLE `__PREFIX___identity`.`seller_verification_policy` (
 activity VARCHAR(191) NOT NULL,
 version BIGINT UNSIGNED NOT NULL,
 authorization_required TINYINT UNSIGNED NOT NULL,
 approval_ref BINARY(16) NOT NULL,
 status ENUM('active','retired') NOT NULL DEFAULT 'retired',
 PRIMARY KEY (activity,version),
 CHECK (authorization_required IN (0,1)),
 CHECK (activity IN ('gold_retail','silver_only','manufacturing_wholesale')),
 CHECK (activity <> 'gold_retail' OR authorization_required=1)
) ENGINE=InnoDB;
CREATE TABLE `__PREFIX___identity`.`seller_branch_state` (
 tenant_id BINARY(16) NOT NULL,
 branch_id BINARY(16) NOT NULL,
 active_application BINARY(16) NULL,
 pending_application BINARY(16) NULL,
 PRIMARY KEY (tenant_id,branch_id),
 CONSTRAINT fk_k11_state_branch FOREIGN KEY (tenant_id,branch_id) REFERENCES `__PREFIX___identity`.`branch` (tenant_id,id) ON DELETE RESTRICT,
 CONSTRAINT fk_k11_active_branch FOREIGN KEY (tenant_id,branch_id,active_application) REFERENCES `__PREFIX___identity`.`seller_application` (tenant_id,branch_id,id) ON DELETE RESTRICT,
 CONSTRAINT fk_k11_pending_branch FOREIGN KEY (tenant_id,branch_id,pending_application) REFERENCES `__PREFIX___identity`.`seller_application` (tenant_id,branch_id,id) ON DELETE RESTRICT,
 CHECK (active_application IS NULL OR pending_application IS NULL OR active_application <> pending_application)
) ENGINE=InnoDB;
CREATE TABLE `__PREFIX___identity`.`seller_protected_evidence` (
 tenant_id BINARY(16) NOT NULL,
 object_id BINARY(16) NOT NULL,
 ciphertext MEDIUMBLOB NOT NULL,
 PRIMARY KEY (tenant_id,object_id),
 CONSTRAINT fk_k11_protected_document FOREIGN KEY (tenant_id,object_id) REFERENCES `__PREFIX___identity`.`verification_document` (tenant_id,protected_object_id) ON DELETE RESTRICT,
 CHECK (OCTET_LENGTH(ciphertext) BETWEEN 41 AND 1048616)
) ENGINE=InnoDB;
CREATE TABLE `__PREFIX___identity`.`seller_verification_audit` (
 id BINARY(16) NOT NULL,
 tenant_id BINARY(16) NOT NULL,
 branch_id BINARY(16) NOT NULL,
 application_id BINARY(16) NOT NULL,
 actor_realm ENUM('staff','admin') NOT NULL,
 actor_id BINARY(16) NOT NULL,
 action ENUM('submitted','approved','rejected','revoked','superseded','evidence_read') NOT NULL,
 at DATETIME(6) NOT NULL,
 PRIMARY KEY (id),
 KEY k11_audit_application (tenant_id,application_id,at),
 CONSTRAINT fk_k11_audit_application FOREIGN KEY (tenant_id,branch_id,application_id) REFERENCES `__PREFIX___identity`.`seller_application` (tenant_id,branch_id,id) ON DELETE RESTRICT
) ENGINE=InnoDB;
