-- ============================================================
-- 006_create_material_stocks.sql
-- 在庫調整履歴：入庫・廃棄・紛失による在庫増減履歴
-- ※ materials.total_stock を更新する前に必ずこのテーブルへ INSERT すること
-- ============================================================

CREATE TABLE material_stocks (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '在庫調整ID',
    material_id     BIGINT UNSIGNED NOT NULL                COMMENT '部材ID（FK: materials.id）',
    change_type     ENUM('inbound','disposal','loss','adjustment') NOT NULL
                                                            COMMENT '変動種別（inbound=入庫/disposal=廃棄/loss=紛失/adjustment=棚卸調整）',
    quantity        INT             NOT NULL                COMMENT '増減数（プラス=増、マイナス=減）',
    stock_after     INT             NULL                    COMMENT '調整後の総在庫数（記録時点のスナップショット）',
    reason          VARCHAR(500)    NULL                    COMMENT '理由・補足',
    performed_by    BIGINT UNSIGNED NULL                    COMMENT '実施者ユーザーID（FK: users.id）',
    performed_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '実施日時',
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '登録日時',
    PRIMARY KEY (id),
    INDEX idx_material_id  (material_id),
    INDEX idx_change_type  (change_type),
    INDEX idx_performed_at (performed_at),
    CONSTRAINT fk_material_stocks_material
        FOREIGN KEY (material_id) REFERENCES materials(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_material_stocks_user
        FOREIGN KEY (performed_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='在庫調整履歴';
