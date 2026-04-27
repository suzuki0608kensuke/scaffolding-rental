-- ============================================================
-- 031_create_password_reset_requests.sql
--   仕入先(将来は顧客も)からのパスワードリセット申請を記録
--   仕入先がフォームから email を送信 → 自社管理者が確認 → リセット実行
--
--   status:
--     pending    : 受付済み(未対応)
--     fulfilled  : 管理者が新パスワードを発行済み
--     cancelled  : 申請取消(誤申請など)
--     expired    : 24時間経過(管理者がバッチで掃除する想定)
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE password_reset_requests (
    id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    email               VARCHAR(255)    NOT NULL                COMMENT '入力されたメール(対応する user が存在しない場合もある)',
    user_id             BIGINT UNSIGNED NULL                    COMMENT 'マッチした users.id(NULL=未マッチ)',
    supplier_id         BIGINT UNSIGNED NULL                    COMMENT '仕入先ID(参照表示用)',
    requested_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    requester_ip        VARCHAR(45)     NULL,
    requester_message   TEXT            NULL                    COMMENT '仕入先からの伝達事項',
    status              ENUM('pending','fulfilled','cancelled','expired') NOT NULL DEFAULT 'pending',
    fulfilled_at        DATETIME        NULL,
    fulfilled_by        BIGINT UNSIGNED NULL                    COMMENT '対応した管理者(users.id)',
    note                TEXT            NULL                    COMMENT '管理者メモ',
    PRIMARY KEY (id),
    INDEX idx_email     (email),
    INDEX idx_status    (status),
    INDEX idx_user_id   (user_id),
    INDEX idx_supplier_id (supplier_id),
    CONSTRAINT fk_pr_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_pr_supplier
        FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_pr_fulfilled_by
        FOREIGN KEY (fulfilled_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='パスワードリセット申請(仕入先・顧客)';
