-- 022: 入荷記録(仕入伝票ヘッダ)
CREATE TABLE inbound_records (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '入荷記録ID',
    inbound_no      VARCHAR(20)     NOT NULL                COMMENT '入荷番号 IN-2025-00001',
    supplier_id     BIGINT UNSIGNED NULL                    COMMENT '仕入先ID(FK suppliers)',
    received_at     DATETIME        NOT NULL                COMMENT '入荷日時',
    received_by     BIGINT UNSIGNED NOT NULL                COMMENT '受領担当者(FK users)',
    total_amount    DECIMAL(12,0)   NOT NULL DEFAULT 0      COMMENT '合計金額(税抜)',
    note            TEXT            NULL                    COMMENT '備考',
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_inbound_no (inbound_no),
    INDEX idx_supplier_id (supplier_id),
    INDEX idx_received_at (received_at),
    CONSTRAINT fk_inbound_records_supplier
        FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_inbound_records_user
        FOREIGN KEY (received_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='入荷記録';
