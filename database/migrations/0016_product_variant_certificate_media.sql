CREATE TABLE __PREFIX___catalog.hub_catalog_identity_map (
    app_id BIGINT UNSIGNED NOT NULL,
    entity_kind ENUM('category','attribute','option') NOT NULL,
    remote_id BIGINT UNSIGNED NOT NULL,
    owner_remote_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    local_id BINARY(16) NOT NULL,
    central_id BINARY(16) NULL,
    snapshot_token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    source_revision BIGINT UNSIGNED NOT NULL,
    scope_revision BIGINT UNSIGNED NULL,
    state ENUM('active','structural','withdrawn') NOT NULL,
    PRIMARY KEY (app_id,entity_kind,remote_id,owner_remote_id),
    UNIQUE KEY u0 (app_id,entity_kind,local_id),
    KEY i0 (app_id,snapshot_token),
    KEY i1 (app_id,entity_kind,state),
    CONSTRAINT fk_hub_catalog_identity_map_0
        FOREIGN KEY (app_id,snapshot_token)
        REFERENCES __PREFIX___catalog.hub_catalog_snapshot (app_id,token)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT ck_hub_catalog_identity_map_0
        CHECK (remote_id > 0 AND (entity_kind <> 'option' OR owner_remote_id > 0)),
    CONSTRAINT ck_hub_catalog_identity_map_1
        CHECK ((entity_kind = 'category' AND central_id IS NOT NULL) OR
               (entity_kind <> 'category' AND central_id IS NULL)),
    CONSTRAINT ck_hub_catalog_identity_map_2
        CHECK (source_revision > 0 AND (scope_revision IS NULL OR scope_revision > 0)),
    CONSTRAINT ck_hub_catalog_identity_map_3
        CHECK ((entity_kind = 'category' AND state IN ('active','structural','withdrawn')) OR
               (entity_kind <> 'category' AND state IN ('active','withdrawn')))
) ENGINE=InnoDB;

ALTER TABLE __PREFIX___catalog.canonical_product
    ADD COLUMN display_name VARCHAR(191) NULL AFTER sku;

ALTER TABLE __PREFIX___catalog.canonical_variant
    ADD COLUMN hub_app_id BIGINT UNSIGNED NULL,
    ADD COLUMN hub_snapshot_token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD COLUMN hub_category_node_id BIGINT UNSIGNED NULL,
    ADD COLUMN hub_scope_revision BIGINT UNSIGNED NULL,
    ADD CONSTRAINT fk_canonical_variant_hub_snapshot
        FOREIGN KEY (hub_app_id,hub_snapshot_token)
        REFERENCES __PREFIX___catalog.hub_catalog_snapshot (app_id,token)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    ADD CONSTRAINT fk_canonical_variant_hub_node
        FOREIGN KEY (hub_app_id,hub_snapshot_token,hub_category_node_id)
        REFERENCES __PREFIX___catalog.hub_catalog_node (app_id,token,node_id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    ADD CONSTRAINT ck_canonical_variant_hub_binding
        CHECK (
            (hub_app_id IS NULL AND hub_snapshot_token IS NULL AND hub_category_node_id IS NULL AND hub_scope_revision IS NULL)
            OR
            (hub_app_id IS NOT NULL AND hub_snapshot_token IS NOT NULL AND hub_category_node_id IS NOT NULL
                AND hub_scope_revision IS NOT NULL AND hub_scope_revision > 0)
        );

CREATE TABLE __PREFIX___erp.tenant_media_asset (
    tenant_id BINARY(16) NOT NULL,
    id BINARY(16) NOT NULL,
    uploaded_by BINARY(16) NOT NULL,
    branch_id BINARY(16) NOT NULL,
    idempotency_key_hash BINARY(32) NOT NULL,
    request_hash BINARY(32) NOT NULL,
    asset_kind ENUM('product_image','certificate') NOT NULL,
    object_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    sha256 BINARY(32) NOT NULL,
    mime_type VARCHAR(64) CHARACTER SET ascii NOT NULL,
    byte_size INT UNSIGNED NOT NULL,
    access_state ENUM('private','pending_review') NOT NULL DEFAULT 'private',
    created_at DATETIME(6) NOT NULL,
    PRIMARY KEY (tenant_id,id),
    UNIQUE KEY u0 (tenant_id,object_key),
    UNIQUE KEY u1 (tenant_id,uploaded_by,branch_id,idempotency_key_hash),
    KEY i0 (tenant_id,asset_kind,access_state),
    CONSTRAINT fk_tenant_media_asset_0
        FOREIGN KEY (tenant_id) REFERENCES __PREFIX___identity.tenant (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_tenant_media_asset_1
        FOREIGN KEY (tenant_id,uploaded_by,branch_id)
        REFERENCES __PREFIX___identity.staff_branch (tenant_id,staff_id,branch_id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT ck_tenant_media_asset_0
        CHECK (byte_size > 0 AND byte_size <= 20971520),
    CONSTRAINT ck_tenant_media_asset_1
        CHECK (
            (asset_kind = 'product_image' AND mime_type IN ('image/jpeg','image/png','image/webp'))
            OR
            (asset_kind = 'certificate' AND mime_type = 'application/pdf')
        ),
    CONSTRAINT ck_tenant_media_asset_2
        CHECK ((asset_kind = 'certificate' AND access_state = 'private')
            OR (asset_kind = 'product_image' AND access_state IN ('private','pending_review')))
) ENGINE=InnoDB;

ALTER TABLE __PREFIX___erp.product
    ADD CONSTRAINT fk_product_variant
        FOREIGN KEY (variant_id) REFERENCES __PREFIX___catalog.canonical_variant (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT;

ALTER TABLE __PREFIX___erp.product_certificate
    ADD CONSTRAINT fk_product_certificate_product
        FOREIGN KEY (tenant_id,product_id) REFERENCES __PREFIX___erp.product (tenant_id,id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    ADD CONSTRAINT fk_product_certificate_type
        FOREIGN KEY (type_id) REFERENCES __PREFIX___catalog.certificate_type (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    ADD CONSTRAINT fk_product_certificate_asset
        FOREIGN KEY (tenant_id,secure_asset_ref) REFERENCES __PREFIX___erp.tenant_media_asset (tenant_id,id)
        ON DELETE RESTRICT ON UPDATE RESTRICT;

ALTER TABLE __PREFIX___erp.product_measurement
    ADD CONSTRAINT fk_product_measurement_product
        FOREIGN KEY (tenant_id,product_id) REFERENCES __PREFIX___erp.product (tenant_id,id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    ADD CONSTRAINT fk_product_measurement_purity
        FOREIGN KEY (purity_id) REFERENCES __PREFIX___catalog.purity (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT;

ALTER TABLE __PREFIX___erp.product_media
    ADD CONSTRAINT fk_product_media_product
        FOREIGN KEY (tenant_id,product_id) REFERENCES __PREFIX___erp.product (tenant_id,id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    ADD CONSTRAINT fk_product_media_asset
        FOREIGN KEY (tenant_id,media_id) REFERENCES __PREFIX___erp.tenant_media_asset (tenant_id,id)
        ON DELETE RESTRICT ON UPDATE RESTRICT;

-- Structural ancestors are retained in the target projection so the self-FK
-- can preserve the full hierarchy without making an unselected node active.
ALTER TABLE __PREFIX___catalog.category_target_projection
    DROP CONSTRAINT ck_category_target_projection_0,
    DROP CONSTRAINT ck_category_target_projection_1,
    ADD CONSTRAINT ck_category_target_projection_0
        CHECK (distribution_version > 0 AND schema_version >= 0 AND
            (state <> 'active' OR schema_version > 0)),
    ADD CONSTRAINT ck_category_target_projection_1
        CHECK (state IN ('active','structural','withdrawn','pending'));


-- Product creation is atomic with its idempotency receipt and tenant-owned rows.
CREATE TABLE __PREFIX___erp.product_request (
    tenant_id BINARY(16) NOT NULL,
    branch_id BINARY(16) NOT NULL,
    staff_id BINARY(16) NOT NULL,
    idempotency_key_hash BINARY(32) NOT NULL,
    request_hash BINARY(32) NOT NULL,
    state ENUM('processing','completed') NOT NULL,
    product_id BINARY(16) NULL,
    response_json JSON NULL,
    created_at DATETIME(6) NOT NULL,
    PRIMARY KEY (tenant_id,branch_id,staff_id,idempotency_key_hash),
    KEY i0 (tenant_id,product_id),
    KEY i1 (tenant_id,created_at),
    CONSTRAINT fk_product_request_0
        FOREIGN KEY (tenant_id,staff_id,branch_id)
        REFERENCES __PREFIX___identity.staff_branch (tenant_id,staff_id,branch_id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_product_request_1
        FOREIGN KEY (tenant_id,product_id)
        REFERENCES __PREFIX___erp.product (tenant_id,id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT ck_product_request_0 CHECK (
        (state='processing' AND product_id IS NULL AND response_json IS NULL)
        OR (state='completed' AND product_id IS NOT NULL AND response_json IS NOT NULL)
    )
) ENGINE=InnoDB;
