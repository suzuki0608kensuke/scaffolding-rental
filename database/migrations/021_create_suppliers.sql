-- 021: 仕入先マスタ
CREATE TABLE suppliers (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '仕入先ID',
    name            VARCHAR(200)    NOT NULL                COMMENT '仕入先名',
    name_kana       VARCHAR(200)    NULL                    COMMENT '仕入先名カナ',
    postal_code     VARCHAR(8)      NULL                    COMMENT '郵便番号',
    address         VARCHAR(500)    NULL                    COMMENT '住所',
    phone           VARCHAR(20)     NULL                    COMMENT '電話番号',
    fax             VARCHAR(20)     NULL                    COMMENT 'FAX番号',
    email           VARCHAR(255)    NULL                    COMMENT 'メールアドレス',
    contact_name    VARCHAR(100)    NULL                    COMMENT '担当者氏名',
    payment_terms   VARCHAR(100)    NULL                    COMMENT '支払条件 (例: 月末締め翌月末払い)',
    note            TEXT            NULL                    COMMENT '備考',
    is_active       TINYINT(1)      NOT NULL DEFAULT 1      COMMENT '有効フラグ',
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_name      (name),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='仕入先マスタ';
