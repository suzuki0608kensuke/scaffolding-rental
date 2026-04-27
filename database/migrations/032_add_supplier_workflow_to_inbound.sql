-- ============================================================
-- 032_add_supplier_workflow_to_inbound.sql
--   仕入先側ワークフロー(受注/対応中/出荷)を inbound_records に追加
--
--   仕入先目線の3段階:
--     received    : 受注(自社から発注された直後の初期状態)
--     in_progress : 対応中(仕入先が出荷準備を開始)
--     shipped     : 出荷済(=仕入先目線「納品完了」案件終了)
--
--   ※ 自社側の status (ordered/received/cancelled) とは独立。
--      仕入先が「出荷」した後でも、自社の入荷確認が完了するまで
--      在庫加算は行わない。
-- ============================================================

SET NAMES utf8mb4;

ALTER TABLE inbound_records
  ADD COLUMN supplier_workflow_status
      ENUM('received','in_progress','shipped') NOT NULL DEFAULT 'received'
      COMMENT '仕入先側ワークフロー(受注/対応中/出荷)' AFTER status,
  ADD COLUMN in_progress_at DATETIME NULL
      COMMENT '仕入先が「対応中」に遷移した日時' AFTER supplier_workflow_status,
  ADD COLUMN shipped_at DATETIME NULL
      COMMENT '仕入先が「出荷」に遷移した日時(納品完了)' AFTER in_progress_at,
  ADD INDEX idx_supplier_workflow (supplier_workflow_status);

-- 既存データは status から推定して初期化
UPDATE inbound_records
   SET supplier_workflow_status = 'shipped',
       shipped_at = COALESCE(confirmed_at, received_at)
 WHERE status = 'received';
