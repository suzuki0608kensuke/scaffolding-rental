-- 025: 入荷記録に「発注 → 入荷確認」の2段階ステータスを追加
--
-- ステータス遷移:
--   ordered    : 発注済み(仕入先に注文済、在庫は未加算)
--   received   : 入荷確認済み(在庫加算済)
--   cancelled  : 発注取消(在庫未加算)
ALTER TABLE inbound_records
  ADD COLUMN status ENUM('ordered','received','cancelled') NOT NULL DEFAULT 'ordered'
      COMMENT '発注/入荷状態' AFTER received_by,
  ADD COLUMN expected_arrival DATE NULL
      COMMENT '入荷予定日' AFTER status,
  ADD COLUMN confirmed_at DATETIME NULL
      COMMENT '実際に入荷確認した日時(在庫加算が行われた時刻)' AFTER expected_arrival,
  ADD COLUMN confirmed_by BIGINT UNSIGNED NULL
      COMMENT '入荷確認担当者(FK users)' AFTER confirmed_at,
  ADD INDEX idx_status (status);

-- 既存データは「入荷確認済み」扱い(過去のテストで在庫が既に加算されているため)
UPDATE inbound_records
   SET status = 'received',
       confirmed_at = received_at,
       confirmed_by = received_by
 WHERE status = 'ordered';
