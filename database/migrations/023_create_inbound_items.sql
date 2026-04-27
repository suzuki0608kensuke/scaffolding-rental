-- 023: 入荷明細(仕入伝票明細)
CREATE TABLE inbound_items (
    id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '入荷明細ID',
    inbound_record_id   BIGINT UNSIGNED NOT NULL                COMMENT '入荷記録ID',
    material_id         BIGINT UNSIGNED NOT NULL                COMMENT '部材ID',
    quantity            INT UNSIGNED    NOT NULL                COMMENT '入荷数量',
    unit_price          DECIMAL(10,0)   NOT NULL DEFAULT 0      COMMENT '仕入単価',
    amount              DECIMAL(12,0)   NOT NULL DEFAULT 0      COMMENT '小計(quantity * unit_price)',
    note                TEXT            NULL                    COMMENT '備考',
    created_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_inbound_record_id (inbound_record_id),
    INDEX idx_material_id       (material_id),
    CONSTRAINT fk_inbound_items_record
        FOREIGN KEY (inbound_record_id) REFERENCES inbound_records(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_inbound_items_material
        FOREIGN KEY (material_id) REFERENCES materials(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='入荷明細';
