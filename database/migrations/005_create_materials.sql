-- ============================================================
-- 005_create_materials.sql
-- 部材マスタ：部材種類・総在庫数・デフォルト単価
-- ※ total_stock の増減は material_stocks に履歴を記録してから更新する
-- ============================================================

CREATE TABLE materials (
    id                      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '部材ID',
    name                    VARCHAR(200)    NOT NULL                COMMENT '部材名（例: 支柱（1.8m））',
    code                    VARCHAR(50)     NULL                    COMMENT '部材コード（社内管理コード）',
    category                VARCHAR(100)    NULL                    COMMENT 'カテゴリ（例: 支柱/踏板/クランプ）',
    unit                    VARCHAR(20)     NOT NULL DEFAULT '本'   COMMENT '単位（本/枚/個/セット等）',
    total_stock             INT UNSIGNED    NOT NULL DEFAULT 0      COMMENT '総在庫数（全保有数）',
    default_price_per_day   DECIMAL(10,0)   NOT NULL DEFAULT 0      COMMENT 'デフォルト日額単価（顧客別単価未設定時に適用、単位：円）',
    is_active               TINYINT(1)      NOT NULL DEFAULT 1      COMMENT '有効フラグ（0=廃止/論理削除）',
    note                    TEXT            NULL                    COMMENT '備考',
    created_at              DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP                                 COMMENT '登録日時',
    updated_at              DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP    COMMENT '更新日時',
    PRIMARY KEY (id),
    UNIQUE KEY uq_code (code),
    INDEX idx_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='部材マスタ';
