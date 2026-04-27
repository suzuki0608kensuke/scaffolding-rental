-- 026: 自社マスタ(請求書発行者・振込先情報など。常に1レコードのみ)
-- ※ クライアント文字コードを必ず utf8mb4 に固定(latin1 送信による二重エンコード防止)
SET NAMES utf8mb4;

CREATE TABLE company_settings (
    id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name                     VARCHAR(200)    NOT NULL                COMMENT '自社名(請求書の発行者名)',
    name_kana                VARCHAR(200)    NULL                    COMMENT '自社名カナ',
    postal_code              VARCHAR(8)      NULL,
    address                  VARCHAR(500)    NULL,
    phone                    VARCHAR(20)     NULL,
    fax                      VARCHAR(20)     NULL,
    email                    VARCHAR(255)    NULL,
    representative_name      VARCHAR(100)    NULL                    COMMENT '代表者氏名',
    tax_registration_number  VARCHAR(20)     NULL                    COMMENT '適格請求書発行事業者番号 (T+13桁)',
    bank_name                VARCHAR(100)    NULL                    COMMENT '振込先銀行名',
    bank_branch              VARCHAR(100)    NULL                    COMMENT '支店名',
    bank_account_type        ENUM('普通','当座','貯蓄') NULL DEFAULT '普通',
    bank_account_number      VARCHAR(20)     NULL                    COMMENT '口座番号',
    bank_account_holder      VARCHAR(100)    NULL                    COMMENT '口座名義',
    note                     TEXT            NULL                    COMMENT '備考(請求書フッター等)',
    created_at               DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at               DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='自社マスタ(常に1レコード)';

-- 初期レコード(編集してください)
INSERT INTO company_settings (id, name, name_kana, postal_code, address, phone, email, representative_name, note)
VALUES (1, '足場レンタル株式会社', 'アシバレンタル カブシキガイシャ', '100-0001', '東京都千代田区...',
        '03-0000-0000', 'info@example.jp', '山田 太郎',
        '振込先・適格請求書番号は管理画面から設定してください');
