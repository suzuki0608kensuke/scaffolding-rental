-- ============================================================
-- 017_create_operation_logs.sql
-- 操作ログ：監査ログ（INSERTのみ・UPDATE/DELETE禁止）
-- ※ PHPアプリのDB接続ユーザーには本テーブルへの DELETE/UPDATE 権限を付与しないこと
-- ============================================================

CREATE TABLE operation_logs (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ログID',
    user_id         BIGINT UNSIGNED NULL                    COMMENT '操作ユーザーID（FK: users.id、NULL=システム自動処理）',
    action          VARCHAR(100)    NOT NULL                COMMENT '操作種別（例: reservation.approve / quote.issue）',
    target_table    VARCHAR(100)    NULL                    COMMENT '対象テーブル名（例: reservations）',
    target_id       BIGINT UNSIGNED NULL                    COMMENT '対象レコードID',
    before_data     JSON            NULL                    COMMENT '変更前データ（JSON）',
    after_data      JSON            NULL                    COMMENT '変更後データ（JSON）',
    ip_address      VARCHAR(45)     NULL                    COMMENT 'IPアドレス（IPv6対応のため45文字）',
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '記録日時（このテーブルはUPDATE/DELETE禁止）',
    PRIMARY KEY (id),
    INDEX idx_user_id    (user_id),
    INDEX idx_action     (action),
    INDEX idx_target     (target_table, target_id),
    INDEX idx_created_at (created_at),
    CONSTRAINT fk_operation_logs_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='操作ログ（監査用、INSERTのみ）';
