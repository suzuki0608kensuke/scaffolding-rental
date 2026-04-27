-- ============================================================
-- 008_create_sites.sql
-- 現場マスタ：工事現場の名称・住所
-- ============================================================

CREATE TABLE sites (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '現場ID',
    customer_id     BIGINT UNSIGNED NOT NULL                COMMENT '顧客ID（FK: customers.id）',
    name            VARCHAR(200)    NOT NULL                COMMENT '現場名',
    postal_code     VARCHAR(8)      NULL                    COMMENT '郵便番号',
    address         VARCHAR(500)    NULL                    COMMENT '住所',
    contact_name    VARCHAR(100)    NULL                    COMMENT '現場担当者氏名',
    contact_phone   VARCHAR(20)     NULL                    COMMENT '現場担当者電話番号',
    note            TEXT            NULL                    COMMENT '備考（搬入経路、注意事項など）',
    is_active       TINYINT(1)      NOT NULL DEFAULT 1      COMMENT '有効フラグ',
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP                                 COMMENT '登録日時',
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP    COMMENT '更新日時',
    PRIMARY KEY (id),
    INDEX idx_customer_id (customer_id),
    INDEX idx_name        (name),
    CONSTRAINT fk_sites_customer
        FOREIGN KEY (customer_id) REFERENCES customers(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='現場マスタ';
