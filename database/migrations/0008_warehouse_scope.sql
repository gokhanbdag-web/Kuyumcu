-- K10: explicit warehouse membership, bound to the same tenant and branch.
ALTER TABLE `__PREFIX___identity`.`warehouse` ADD UNIQUE KEY `uq_k10_warehouse_branch` (`tenant_id`,`branch_id`,`id`);
CREATE TABLE `__PREFIX___identity`.`staff_warehouse` (
 tenant_id BINARY(16) NOT NULL,
 staff_id BINARY(16) NOT NULL,
 branch_id BINARY(16) NOT NULL,
 warehouse_id BINARY(16) NOT NULL,
 status ENUM('active','disabled') NOT NULL DEFAULT 'disabled',
 PRIMARY KEY (tenant_id,staff_id,branch_id,warehouse_id),
 KEY k10_warehouse (tenant_id,branch_id,warehouse_id),
 CONSTRAINT fk_k10_staff_branch FOREIGN KEY (tenant_id,staff_id,branch_id) REFERENCES `__PREFIX___identity`.`staff_branch` (tenant_id,staff_id,branch_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
 CONSTRAINT fk_k10_warehouse_branch FOREIGN KEY (tenant_id,branch_id,warehouse_id) REFERENCES `__PREFIX___identity`.`warehouse` (tenant_id,branch_id,id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB;
