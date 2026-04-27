-- ============================================================
-- 003_create_users.sql
-- ユーザー（認証）：customer/staff/admin の3ロール
-- ※ パスワードは平文保存禁止。PHP の password_hash(PASSWORD_BCRYPT) で保存
-- ============================================================

CREATE TABLE users (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ユーザーID',
    customer_id     BIGINT UNSIGNED NULL                    COMMENT '顧客ID（NULL=社内ユーザー、FK: customers.id）',
    name            VARCHAR(100)    NOT NULL                COMMENT '氏名',
    email           VARCHAR(255)    NOT NULL                COMMENT 'メールアドレス（ログインID兼用）',
    password_hash   VARCHAR(255)    NOT NULL                COMMENT 'パスワードハッシュ（password_hash(PASSWORD_BCRYPT)）',
    role            ENUM('customer','staff','admin') NOT NULL DEFAULT 'customer' COMMENT 'ロール',
    is_active       TINYINT(1)      NOT NULL DEFAULT 1      COMMENT '有効フラグ（0=ログイン停止）',
    last_login_at   DATETIME        NULL                    COMMENT '最終ログイン日時',
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP                                 COMMENT '登録日時',
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP    COMMENT '更新日時',
    PRIMARY KEY (id),
    UNIQUE KEY uq_email (email),
    INDEX idx_customer_id (customer_id),
    INDEX idx_role        (role),
    CONSTRAINT fk_users_customer
        FOREIGN KEY (customer_id) REFERENCES customers(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='ユーザー（認証）';
