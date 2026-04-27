-- ============================================================
-- 011_create_lending_records.sql
-- 貸出記録：実際の搬出日・担当者を記録（予約と1:1）
-- ============================================================

CREATE TABLE lending_records (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '貸出記録ID',
    reservation_id    BIGINT UNSIGNED NOT NULL                COMMENT '予約ID（FK: reservations.id）',
    lending_no        VARCHAR(20)     NOT NULL                COMMENT '貸出番号（例: L-2025-00001）',
    lent_at           DATETIME        NOT NULL                COMMENT '実搬出日時',
    lent_by           BIGINT UNSIGNED NOT NULL                COMMENT '搬出担当者ユーザーID（FK: users.id）',
    receiver_name     VARCHAR(100)    NULL                    COMMENT '受領者氏名（顧客側の受け取り担当）',
    vehicle_no        VARCHAR(50)     NULL                    COMMENT '搬送車両番号',
    note              TEXT            NULL                    COMMENT '備考',
    created_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP                                 COMMENT '登録日時',
    updated_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP    COMMENT '更新日時',
    PRIMARY KEY (id),
    UNIQUE KEY uq_lending_no       (lending_no),
    UNIQUE KEY uq_reservation_id   (reservation_id),
    INDEX idx_lent_at  (lent_at),
    INDEX idx_lent_by  (lent_by),
    CONSTRAINT fk_lending_records_reservation
        FOREIGN KEY (reservation_id) REFERENCES reservations(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_lending_records_user
        FOREIGN KEY (lent_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='貸出記録';
