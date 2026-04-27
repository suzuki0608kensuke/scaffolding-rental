-- 028: 仕入先請求書(仕入先から自社が受領する請求)
CREATE TABLE supplier_invoices (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    supplier_id     BIGINT UNSIGNED NOT NULL                COMMENT '仕入先ID',
    invoice_no      VARCHAR(50)     NULL                    COMMENT '仕入先側の請求書番号',
    issued_date     DATE            NOT NULL                COMMENT '請求書発行日',
    due_date        DATE            NOT NULL                COMMENT '支払期日(自社の payment 条件で算出)',
    subtotal        DECIMAL(12,0)   NOT NULL DEFAULT 0      COMMENT '小計(税抜)',
    tax_rate        DECIMAL(5,2)    NOT NULL DEFAULT 10.00,
    tax_amount      DECIMAL(12,0)   NOT NULL DEFAULT 0,
    total_amount    DECIMAL(12,0)   NOT NULL DEFAULT 0      COMMENT '合計(税込)',
    status          ENUM('issued','paid','cancelled') NOT NULL DEFAULT 'issued'
                    COMMENT 'issued=未払い / paid=支払済 / cancelled=取消',
    paid_at         DATETIME        NULL                    COMMENT '支払日時',
    paid_by         BIGINT UNSIGNED NULL                    COMMENT '支払処理担当者',
    payment_method  ENUM('per_transaction','closing_date') NULL
                    COMMENT '実際に使用した支払方法',
    note            TEXT            NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_supplier_id (supplier_id),
    INDEX idx_status      (status),
    INDEX idx_due_date    (due_date),
    CONSTRAINT fk_supinv_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_supinv_paidby   FOREIGN KEY (paid_by)     REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='仕入先請求書(自社が受領)';
