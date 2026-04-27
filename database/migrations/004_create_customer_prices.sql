-- ============================================================
-- 004_create_customer_prices.sql
-- 顧客別単価：顧客×部材ごとの個別レンタル単価
-- ※ materials テーブル（005）への FK を含むため、外部キーチェックを一時無効化
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE customer_prices (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '顧客別単価ID',
    customer_id     BIGINT UNSIGNED NOT NULL                COMMENT '顧客ID（FK: customers.id）',
    material_id     BIGINT UNSIGNED NOT NULL                COMMENT '部材ID（FK: materials.id）',
    price_per_day   DECIMAL(10,0)   NOT NULL                COMMENT '日額単価（単位：円）',
    valid_from      DATE            NULL                    COMMENT '適用開始日（NULL=制限なし）',
    valid_until     DATE            NULL                    COMMENT '適用終了日（NULL=制限なし）',
    note            TEXT            NULL                    COMMENT '備考',
    is_active       TINYINT(1)      NOT NULL DEFAULT 1      COMMENT '有効フラグ',
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP                                 COMMENT '登録日時',
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP    COMMENT '更新日時',
    PRIMARY KEY (id),
    INDEX idx_customer_id          (customer_id),
    INDEX idx_material_id          (material_id),
    INDEX idx_customer_material    (customer_id, material_id),
    CONSTRAINT fk_customer_prices_customer
        FOREIGN KEY (customer_id) REFERENCES customers(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_customer_prices_material
        FOREIGN KEY (material_id) REFERENCES materials(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='顧客別単価';

SET FOREIGN_KEY_CHECKS = 1;
