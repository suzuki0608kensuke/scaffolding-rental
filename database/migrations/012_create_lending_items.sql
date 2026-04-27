-- ============================================================
-- 012_create_lending_items.sql
-- 貸出明細：貸出ごとの部材・実数量
-- ============================================================

CREATE TABLE lending_items (
    id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '貸出明細ID',
    lending_record_id   BIGINT UNSIGNED NOT NULL                COMMENT '貸出記録ID（FK: lending_records.id）',
    material_id         BIGINT UNSIGNED NOT NULL                COMMENT '部材ID（FK: materials.id）',
    quantity            INT UNSIGNED    NOT NULL                COMMENT '実貸出数量',
    note                TEXT            NULL                    COMMENT '備考（個体識別、状態など）',
    created_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '登録日時',
    PRIMARY KEY (id),
    INDEX idx_lending_record_id (lending_record_id),
    INDEX idx_material_id       (material_id),
    CONSTRAINT fk_lending_items_lending
        FOREIGN KEY (lending_record_id) REFERENCES lending_records(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_lending_items_material
        FOREIGN KEY (material_id) REFERENCES materials(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='貸出明細';
