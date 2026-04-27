-- ============================================================
-- 014_create_return_items.sql
-- 返却明細：返却ごとの部材・数量・状態
-- ============================================================

CREATE TABLE return_items (
    id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '返却明細ID',
    return_record_id    BIGINT UNSIGNED NOT NULL                COMMENT '返却記録ID（FK: return_records.id）',
    material_id         BIGINT UNSIGNED NOT NULL                COMMENT '部材ID（FK: materials.id）',
    quantity            INT UNSIGNED    NOT NULL                COMMENT '返却数量',
    item_condition      ENUM('good','damaged','lost') NOT NULL DEFAULT 'good'
                                                                COMMENT '状態（good=良好/damaged=損傷/lost=紛失）',
    extra_charge        DECIMAL(12,0)   NOT NULL DEFAULT 0      COMMENT 'この明細に対する追加料金（単位：円）',
    note                TEXT            NULL                    COMMENT '備考（損傷部位、紛失状況など）',
    created_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '登録日時',
    PRIMARY KEY (id),
    INDEX idx_return_record_id (return_record_id),
    INDEX idx_material_id      (material_id),
    INDEX idx_condition        (item_condition),
    CONSTRAINT fk_return_items_return
        FOREIGN KEY (return_record_id) REFERENCES return_records(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_return_items_material
        FOREIGN KEY (material_id) REFERENCES materials(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='返却明細';
