-- ============================================================
-- 018_create_sessions.sql
-- セッション管理：PHPセッションのDB管理
-- ※ ログイン成功時は session_regenerate_id(true) でIDを再生成（セッション固定攻撃対策）
-- ============================================================

CREATE TABLE sessions (
    id              VARCHAR(128)    NOT NULL                COMMENT 'セッションID（session_id()の値）',
    user_id         BIGINT UNSIGNED NULL                    COMMENT 'ユーザーID（FK: users.id、ログイン後に紐付け）',
    data            TEXT            NULL                    COMMENT 'セッションデータ（シリアライズしたセッション変数）',
    ip_address      VARCHAR(45)     NULL                    COMMENT 'IPアドレス（セッション固定攻撃対策用）',
    expires_at      DATETIME        NOT NULL                COMMENT '有効期限（GCで期限切れを削除）',
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP                                 COMMENT '作成日時',
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP    COMMENT '更新日時（アクセス毎に更新）',
    PRIMARY KEY (id),
    INDEX idx_user_id    (user_id),
    INDEX idx_expires_at (expires_at),
    CONSTRAINT fk_sessions_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='セッション管理';
