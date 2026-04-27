-- 027: 仕入先に「支払方法」を構造化して追加
--   payment_method = 'per_transaction'  都度払い(請求受領後すぐ支払)
--                  = 'closing_date'      締め日払い(月次まとめ)
--   closing_day        : 締め日(1-31, 31=月末)
--   payment_offset_month: 1=翌月、2=翌々月
--   payment_day        : 支払日(1-31, 31=月末)
ALTER TABLE suppliers
  ADD COLUMN payment_method ENUM('per_transaction','closing_date') NOT NULL DEFAULT 'closing_date'
      COMMENT '支払方法' AFTER payment_terms,
  ADD COLUMN closing_day TINYINT UNSIGNED NULL
      COMMENT '締め日(1-31, 31=月末)' AFTER payment_method,
  ADD COLUMN payment_offset_month TINYINT UNSIGNED NULL DEFAULT 1
      COMMENT '支払月オフセット(1=翌月, 2=翌々月)' AFTER closing_day,
  ADD COLUMN payment_day TINYINT UNSIGNED NULL
      COMMENT '支払日(1-31, 31=月末)' AFTER payment_offset_month;

-- デフォルト: 締め日=31(月末)、翌月=1、支払日=31(月末)= 月末締め翌月末払い
UPDATE suppliers SET closing_day=31, payment_offset_month=1, payment_day=31
 WHERE closing_day IS NULL AND payment_method='closing_date';
