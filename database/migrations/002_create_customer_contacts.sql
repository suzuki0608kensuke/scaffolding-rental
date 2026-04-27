-- ============================================================
-- 002_create_customer_contacts.sql
-- 顧客担当者：1社に複数の担当者を管理
-- ============================================================

CREATE TABLE customer_contacts (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '担当者ID',
    customer_id     BIGINT UNSIGNED NOT NULL                COMMENT '顧客ID（FK: customers.id）',
    name            VARCHAR(100)    NOT NULL                COMMENT '担当者氏名',
    name_kana       VARCHAR(100)    NULL                    COMMENT '担当者氏名カナ',
    position        VARCHAR(100)    NULL                    COMMENT '役職',
    phone           VARCHAR(20)     NULL                    COMMENT '電話番号',
    mobile          VARCHAR(20)     NULL                    COMMENT '携帯電話番号',
    email           VARCHAR(255)    NULL                    COMMENT 'メールアドレス',
    is_primary      TINYINT(1)      NOT NULL DEFAULT 0      COMMENT '主担当フラグ（1=主担当）',
    note            TEXT            NULL                    COMMENT '備考',
    is_active       TINYINT(1)      NOT NULL DEFAULT 1      COMMENT '有効フラグ（0=無効/論理削除）',
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP                                 COMMENT '登録日時',
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP    COMMENT '更新日時',
    PRIMARY KEY (id),
    INDEX idx_customer_id (customer_id),
    INDEX idx_is_primary  (customer_id, is_primary),
    CONSTRAINT fk_customer_contacts_customer
        FOREIGN KEY (customer_id) REFERENCES customers(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='顧客担当者';
