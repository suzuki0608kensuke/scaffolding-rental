-- ============================================================
-- 016_create_quote_items.sql
-- 見積・請求明細：品目・数量・単価・割引適用内容
-- ============================================================

CREATE TABLE quote_items (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '明細ID',
    quote_id        BIGINT UNSIGNED NOT NULL                COMMENT '書類ID（FK: quotes.id）',
    material_id     BIGINT UNSIGNED NULL                    COMMENT '部材ID（FK: materials.id、NULL=雑費等の非部材項目）',
    item_name       VARCHAR(200)    NOT NULL                COMMENT '品目名（部材名のスナップショット、または雑費名）',
    quantity        INT UNSIGNED    NOT NULL                COMMENT '数量',
    unit            VARCHAR(20)     NULL                    COMMENT '単位',
    price_per_day   DECIMAL(10,0)   NOT NULL DEFAULT 0      COMMENT '日額単価（単位：円）',
    days            INT UNSIGNED    NOT NULL DEFAULT 1      COMMENT '日数',
    discount_rate   DECIMAL(5,2)    NOT NULL DEFAULT 0.00   COMMENT '割引率（%、マイナスは割増）',
    amount          DECIMAL(12,0)   NOT NULL DEFAULT 0      COMMENT '小計（quantity × price_per_day × days × (1 - discount_rate/100)、単位：円）',
    sort_order      INT UNSIGNED    NOT NULL DEFAULT 0      COMMENT '表示順',
    note            TEXT            NULL                    COMMENT '備考（割引適用ルール名など）',
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '登録日時',
    PRIMARY KEY (id),
    INDEX idx_quote_id    (quote_id),
    INDEX idx_material_id (material_id),
    CONSTRAINT fk_quote_items_quote
        FOREIGN KEY (quote_id) REFERENCES quotes(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_quote_items_material
        FOREIGN KEY (material_id) REFERENCES materials(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='見積・請求明細';
