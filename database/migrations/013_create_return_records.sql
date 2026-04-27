-- ============================================================
-- 013_create_return_records.sql
-- 返却記録：返却日・追加料金（損傷・紛失）
-- ============================================================

CREATE TABLE return_records (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '返却記録ID',
    reservation_id    BIGINT UNSIGNED NOT NULL                COMMENT '予約ID（FK: reservations.id）',
    return_no         VARCHAR(20)     NOT NULL                COMMENT '返却番号（例: RT-2025-00001）',
    returned_at       DATETIME        NOT NULL                COMMENT '実返却日時',
    received_by       BIGINT UNSIGNED NOT NULL                COMMENT '受領担当者ユーザーID（FK: users.id）',
    extra_charge      DECIMAL(12,0)   NOT NULL DEFAULT 0      COMMENT '追加料金合計（損傷・紛失等、単位：円）',
    damage_note       TEXT            NULL                    COMMENT '損傷・紛失内容の説明',
    note              TEXT            NULL                    COMMENT '備考',
    created_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP                                 COMMENT '登録日時',
    updated_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP    COMMENT '更新日時',
    PRIMARY KEY (id),
    UNIQUE KEY uq_return_no        (return_no),
    UNIQUE KEY uq_reservation_id   (reservation_id),
    INDEX idx_returned_at  (returned_at),
    INDEX idx_received_by  (received_by),
    CONSTRAINT fk_return_records_reservation
        FOREIGN KEY (reservation_id) REFERENCES reservations(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_return_records_user
        FOREIGN KEY (received_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='返却記録';
