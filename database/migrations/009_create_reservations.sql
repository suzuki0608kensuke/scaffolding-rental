-- ============================================================
-- 009_create_reservations.sql
-- 予約（案件）★ 在庫管理の中心テーブル
-- ※ 在庫計算: status IN (pending,approved,lending) かつ
--    end_date >= 対象開始日 AND start_date <= 対象終了日 で重複検出
-- ※ 承認処理は SELECT FOR UPDATE でロックを取得し競合を防止する
-- ============================================================

CREATE TABLE reservations (
    id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '予約ID',
    reservation_no      VARCHAR(20)     NOT NULL                COMMENT '予約番号（例: R-2025-00001）',
    customer_id         BIGINT UNSIGNED NOT NULL                COMMENT '顧客ID（FK: customers.id）',
    site_id             BIGINT UNSIGNED NULL                    COMMENT '現場ID（FK: sites.id、NULL=未設定）',
    requested_by        BIGINT UNSIGNED NOT NULL                COMMENT '申請ユーザーID（FK: users.id）',
    approved_by         BIGINT UNSIGNED NULL                    COMMENT '承認ユーザーID（FK: users.id、NULL=未承認）',
    status              ENUM('pending','approved','rejected','lending','returned','cancelled')
                                        NOT NULL DEFAULT 'pending'
                                                                COMMENT 'ステータス',
    start_date          DATE            NOT NULL                COMMENT '貸出開始日（在庫計算の期間開始）',
    end_date            DATE            NOT NULL                COMMENT '貸出終了日（在庫計算の期間終了）',
    actual_start_date   DATE            NULL                    COMMENT '実貸出開始日（搬出時に確定）',
    actual_end_date     DATE            NULL                    COMMENT '実返却日（返却時に確定）',
    transport_fee       DECIMAL(12,0)   NOT NULL DEFAULT 0      COMMENT '運搬費（手動入力、単位：円）',
    note                TEXT            NULL                    COMMENT '顧客備考（申請時に顧客が入力）',
    staff_note          TEXT            NULL                    COMMENT '社内メモ（顧客には非表示）',
    rejected_reason     TEXT            NULL                    COMMENT '却下理由（顧客通知に使用）',
    created_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP                                 COMMENT '登録日時',
    updated_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP    COMMENT '更新日時',
    PRIMARY KEY (id),
    UNIQUE KEY uq_reservation_no (reservation_no),
    INDEX idx_customer_id     (customer_id),
    INDEX idx_status          (status),
    INDEX idx_dates           (start_date, end_date),
    INDEX idx_status_dates    (status, start_date, end_date),
    INDEX idx_site_id         (site_id),
    INDEX idx_requested_by    (requested_by),
    INDEX idx_approved_by     (approved_by),
    CONSTRAINT fk_reservations_customer
        FOREIGN KEY (customer_id) REFERENCES customers(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_reservations_site
        FOREIGN KEY (site_id) REFERENCES sites(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_reservations_requested_by
        FOREIGN KEY (requested_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_reservations_approved_by
        FOREIGN KEY (approved_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='予約（案件）';
