-- 024: 仕入先 × 部材 マッピング(誰がどの部材をいくらで扱うか)
-- 1部材につき複数の仕入先を登録でき、価格・納期・推奨フラグで比較できる。
CREATE TABLE supplier_materials (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID',
    supplier_id     BIGINT UNSIGNED NOT NULL                COMMENT '仕入先ID',
    material_id     BIGINT UNSIGNED NOT NULL                COMMENT '部材ID',
    supplier_code   VARCHAR(50)     NULL                    COMMENT '仕入先側の商品コード',
    unit_price      DECIMAL(10,0)   NOT NULL DEFAULT 0      COMMENT '仕入単価(円)',
    lead_time_days  INT UNSIGNED    NULL                    COMMENT '納期日数',
    min_order_qty   INT UNSIGNED    NULL                    COMMENT '最小発注数量',
    is_preferred    TINYINT(1)      NOT NULL DEFAULT 0      COMMENT '推奨(主仕入先)フラグ',
    note            TEXT            NULL                    COMMENT '備考',
    last_ordered_at DATETIME        NULL                    COMMENT '最終発注日時(参考)',
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_supplier_material (supplier_id, material_id),
    INDEX idx_material_priority (material_id, is_preferred DESC, unit_price ASC),
    INDEX idx_supplier (supplier_id),
    CONSTRAINT fk_sm_supplier
        FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_sm_material
        FOREIGN KEY (material_id) REFERENCES materials(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='仕入先×部材マッピング';
