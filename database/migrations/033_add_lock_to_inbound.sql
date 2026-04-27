-- ============================================================
-- 033_add_lock_to_inbound.sql
--   案件ロック機構を inbound_records に追加
--
--   トリガー:
--     - 仕入先が「出荷完了」を実行 → 自動ロック
--     - admin が手動でロック/解除可能(staff/supplier は解除不可)
--
--   ロック中:
--     - 仕入先側ステータス変更不可(対応中に戻す等)
--     - 自社側 入荷確認は引き続き可能(在庫加算プロセス)
--     - admin が「解除」してから再編集する運用
--
--   目的: リテラシー低めスタッフの誤操作で金額・数量・状態が
--         意図せず変わるのを防止する。
-- ============================================================

SET NAMES utf8mb4;

ALTER TABLE inbound_records
  ADD COLUMN is_locked TINYINT(1) NOT NULL DEFAULT 0
      COMMENT '案件ロック(1=ロック中、誤操作防止)' AFTER shipped_at,
  ADD COLUMN locked_at DATETIME NULL
      COMMENT 'ロック日時' AFTER is_locked,
  ADD COLUMN locked_by BIGINT UNSIGNED NULL
      COMMENT 'ロック実施者(users.id) NULL=自動(出荷時)' AFTER locked_at,
  ADD COLUMN locked_reason VARCHAR(255) NULL
      COMMENT 'ロック理由(自動/手動入力)' AFTER locked_by,
  ADD INDEX idx_is_locked (is_locked),
  ADD CONSTRAINT fk_inbound_locked_by
      FOREIGN KEY (locked_by) REFERENCES users(id)
      ON UPDATE CASCADE ON DELETE SET NULL;

-- 既存の出荷済データはロック扱い(過去データ保護)
UPDATE inbound_records
   SET is_locked = 1,
       locked_at = COALESCE(shipped_at, confirmed_at, received_at),
       locked_reason = '初期データ移行(既存出荷済案件は自動ロック)'
 WHERE supplier_workflow_status = 'shipped';
