-- ============================================================
-- 010_create_reservation_items.sql
-- 予約明細：予約ごとの部材・数量・単価明細（在庫引当の実体）
-- ※ price_per_day は見積時点の単価をスナップショット保存（マスタ単価変更の影響を受けない）
-- ※ 在庫計算: status IN (pending,approved,lending) の approved_quantity（なければ quantity）を合計
-- ============================================================

CREATE TABLE reservation_items (
    id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '明細ID',
    reservation_id      BIGINT UNSIGNED NOT NULL                COMMENT '予約ID（FK: reservations.id）',
    material_id         BIGINT UNSIGNED NOT NULL                COMMENT '部材ID（FK: materials.id）',
    quantity            INT UNSIGNED    NOT NULL                COMMENT '申請数量（顧客が申請した数量）',
    approved_quantity   INT UNSIGNED    NULL                    COMMENT '確定数量（承認時に確定、NULL=未確定）',
    price_per_day       DECIMAL(10,0)   NOT NULL                COMMENT '適用日額単価（見積作成時点のスナップショット）',
    created_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '登録日時',
    PRIMARY KEY (id),
    INDEX idx_reservation_id (reservation_id),
    INDEX idx_material_id    (material_id),
    CONSTRAINT fk_reservation_items_reservation
        FOREIGN KEY (reservation_id) REFERENCES reservations(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_reservation_items_material
        FOREIGN KEY (material_id) REFERENCES materials(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='予約明細';
