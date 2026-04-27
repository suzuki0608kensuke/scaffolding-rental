-- ============================================================
-- 001_create_customers.sql
-- 顧客マスタ：顧客企業の基本情報・与信管理
-- ============================================================

CREATE TABLE customers (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '顧客ID',
    company_name    VARCHAR(200)    NOT NULL                COMMENT '会社名（取引上の正式名称）',
    company_kana    VARCHAR(200)    NULL                    COMMENT '会社名カナ（検索・並び替え用）',
    postal_code     VARCHAR(8)      NULL                    COMMENT '郵便番号（例: 123-4567）',
    address         VARCHAR(500)    NULL                    COMMENT '住所（都道府県〜番地）',
    phone           VARCHAR(20)     NULL                    COMMENT '電話番号',
    fax             VARCHAR(20)     NULL                    COMMENT 'FAX番号',
    email           VARCHAR(255)    NULL                    COMMENT '代表メール（請求書送付先など）',
    credit_limit    DECIMAL(12,0)   NULL DEFAULT NULL       COMMENT '与信限度額（NULL=与信管理なし、単位：円）',
    payment_terms   VARCHAR(100)    NULL                    COMMENT '支払条件（例: 月末締め翌月末払い）',
    note            TEXT            NULL                    COMMENT '備考（社内メモ）',
    is_active       TINYINT(1)      NOT NULL DEFAULT 1      COMMENT '有効フラグ（0=無効/論理削除）',
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP                                 COMMENT '登録日時',
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP    COMMENT '更新日時',
    PRIMARY KEY (id),
    INDEX idx_company_name (company_name),
    INDEX idx_company_kana (company_kana),
    INDEX idx_is_active    (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='顧客マスタ';
