<?php
/** Admin 入荷詳細 */
declare(strict_types=1);
/** @var array $record */
/** @var array $items */
/** @var string|null $success */
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>入荷詳細 <?= e($record['inbound_no']) ?> | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#1f2937;color:#fff;padding:16px 24px;display:flex;justify-content:space-between;align-items:center}
header h1{margin:0;font-size:18px}
main{max-width:1000px;margin:24px auto;padding:0 16px}
.success{background:#dcfce7;color:#166534;padding:12px;border-radius:6px;margin-bottom:16px}
.card{background:#fff;padding:20px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px}
h2{margin:0 0 12px;font-size:16px}
.kv{display:grid;grid-template-columns:140px 1fr;gap:8px 16px;font-size:14px}
.kv dt{color:#6b7280}
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{padding:10px 12px;text-align:left;border-bottom:1px solid #e5e7eb}
th{background:#f9fafb;font-weight:600;font-size:13px}
td.num,th.num{text-align:right;font-variant-numeric:tabular-nums}
.totals{display:flex;justify-content:flex-end;align-items:center;gap:14px;padding:14px;background:#f9fafb;border-radius:8px;margin-top:14px}
.totals .total{font-size:24px;font-weight:800;color:#0f766e}

/* ─── 明細セルの色分け(視認性UP) ─── */
.code-tag{display:inline-block;padding:4px 10px;border-radius:6px;
  background:#eff6ff;color:#1e40af;font-family:'SF Mono',Consolas,monospace;
  font-size:12px;font-weight:700;border:1px solid #bfdbfe}
.qty-badge{display:inline-flex;align-items:baseline;gap:4px;padding:4px 10px;border-radius:8px;
  background:#dcfce7;color:#15803d;font-weight:800;font-size:14px;
  font-variant-numeric:tabular-nums;border:1px solid #86efac}
.qty-badge .unit{font-size:11px;color:#16a34a;font-weight:600}
.unit-price{display:inline-block;padding:3px 9px;border-radius:6px;
  background:#fef3c7;color:#92400e;font-weight:700;font-size:13px;
  font-variant-numeric:tabular-nums;border:1px solid #fde68a}
.subtotal{display:inline-block;padding:5px 12px;border-radius:8px;
  background:linear-gradient(135deg,#fce7f3,#fbcfe8);color:#9d174d;
  font-weight:900;font-size:15px;font-variant-numeric:tabular-nums;
  border:1px solid #f9a8d4;box-shadow:0 1px 3px rgba(244,114,182,.2)}
.material-name{font-weight:700;color:#1f2937}
tbody tr:hover td{background:#fafbfc}
</style></head><body>
<?php require APP_PATH . '/Views/partials/admin_toolbar.php'; ?>
<header><h1>📥 入荷詳細 <?= e($record['inbound_no']) ?></h1></header>
<main>
  <?php if (!empty($success)): ?><div class="success"><?= e($success) ?></div><?php endif; ?>

  <?php if (!empty($record['supplier_id'])): ?>
  <div style="background:#ecfdf5;border-left:4px solid #0f766e;padding:10px 14px;
              border-radius:6px;margin-bottom:14px;font-size:13px;color:#065f46;">
    🏢 この発注は仕入先「<strong><?= e($record['supplier_name'] ?? '') ?></strong>」の専用ポータルにも表示されています。
    入荷確認後、仕入先側で請求書を発行できます。
  </div>
  <?php endif; ?>

  <?php
  $isLocked = (int)($record['is_locked'] ?? 0) === 1;
  $myRole   = $_SESSION['user']['role'] ?? '';  // staff/admin
  ?>
  <?php if ($isLocked): ?>
    <div style="display:flex;align-items:center;gap:14px;padding:16px 20px;
                background:linear-gradient(135deg,#fef3c7,#fde68a);
                border:2px solid #f59e0b;border-radius:12px;margin-bottom:14px;
                box-shadow:0 4px 12px rgba(245,158,11,.15);flex-wrap:wrap;">
      <div style="font-size:36px;line-height:1;">🔒</div>
      <div style="flex:1;color:#78350f;font-size:13px;line-height:1.6;">
        <div style="font-size:16px;color:#92400e;font-weight:800;">この案件はロック中です</div>
        <div>金額・状態・明細の変更操作はできません(誤操作防止)。</div>
        <small style="font-size:11px;color:#a16207;display:block;margin-top:4px;">
          ロック日時: <?= e($record['locked_at']) ?>
          <?php if (!empty($record['locked_by_name'])): ?>
            / 実施: <?= e($record['locked_by_name']) ?>
          <?php else: ?>
            / 自動(出荷完了トリガー)
          <?php endif; ?>
          <?php if (!empty($record['locked_reason'])): ?>
            <br>📝 <?= e($record['locked_reason']) ?>
          <?php endif; ?>
        </small>
      </div>
      <?php if ($myRole === 'admin'): ?>
        <button type="button" onclick="cmOpen('unlock-modal')"
                style="background:#fff;color:#92400e;border:2px solid #f59e0b;
                       padding:12px 20px;border-radius:10px;font-weight:800;font-size:13px;
                       cursor:pointer;font-family:inherit;white-space:nowrap;">
          🔓 ロックを解除する(admin)
        </button>
      <?php else: ?>
        <span style="color:#a16207;font-size:11px;font-weight:700;
                     background:rgba(255,255,255,.6);padding:6px 12px;border-radius:8px;">
          🛡 解除は admin のみ可能
        </span>
      <?php endif; ?>
    </div>

    <!-- 解除モーダル(admin のみ) -->
    <?php if ($myRole === 'admin'): ?>
    <div id="unlock-modal" class="cm-overlay">
      <div class="cm-modal">
        <div class="cm-header amber"><span>🔓</span><span>案件ロックの解除</span></div>
        <form method="POST" action="/admin/inbound/<?= (int)$record['id'] ?>/unlock">
          <?= csrf_field() ?>
          <div class="cm-body">
            <div class="cm-warning danger">
              <strong>⚠ 注意:</strong> ロック解除後は、仕入先側で再びステータス変更や金額・明細の修正が可能になります。
              修正完了後は速やかに再ロックすることを推奨します。
            </div>
            <label class="cm-input-label">解除理由 <span style="color:#dc2626;">*</span></label>
            <textarea name="reason" rows="3" required maxlength="200" class="cm-input"
              placeholder="例: 数量を1件修正するため一時解除(2026-04-26 田中)"></textarea>
            <small style="font-size:11px;color:#94a3b8;">※ 操作ログに記録されます。</small>
          </div>
          <div class="cm-footer">
            <button type="button" class="btn-cm-cancel" onclick="cmClose('unlock-modal')">キャンセル</button>
            <button type="submit" class="btn-cm amber">🔓 解除を実行</button>
          </div>
        </form>
      </div>
    </div>
    <?php endif; ?>
  <?php elseif ($myRole === 'admin' && $record['status'] !== 'cancelled'): ?>
    <!-- 未ロック時: admin が手動ロックできる(目立たない位置) -->
    <div style="text-align:right;margin-bottom:8px;">
      <button type="button" onclick="cmOpen('inb-lock-modal')"
              style="background:#fff;color:#475569;border:1px solid #cbd5e1;
                     padding:6px 14px;border-radius:6px;font-size:12px;
                     font-weight:600;cursor:pointer;font-family:inherit;">
        🔒 案件をロック
      </button>
    </div>
  <?php endif; ?>

  <?php
  $statusLabel = [
      'ordered'   => ['発注済(入荷待ち)', '#fef3c7', '#92400e'],
      'received'  => ['入荷確認済',         '#dcfce7', '#166534'],
      'cancelled' => ['取消',               '#e5e7eb', '#6b7280'],
  ];
  $st = $statusLabel[$record['status']] ?? ['?', '#e5e7eb', '#6b7280'];
  ?>

  <!-- ステータスバナー -->
  <div style="background:<?= e($st[1]) ?>;color:<?= e($st[2]) ?>;padding:18px 24px;border-radius:12px;margin-bottom:16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
    <div>
      <div style="font-size:12px;font-weight:700;letter-spacing:.05em;opacity:.8;">現在の状態</div>
      <div style="font-size:22px;font-weight:800;margin-top:2px;"><?= e($st[0]) ?></div>
    </div>
    <?php if ($record['status'] === 'ordered'): ?>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <button type="button" onclick="cmOpen('inb-confirm-modal')"
                style="background:#16A34A;color:#fff;border:0;padding:14px 28px;border-radius:10px;font-weight:700;font-size:15px;cursor:pointer;box-shadow:0 4px 10px rgba(22,163,74,.3);font-family:inherit;">
          ✅ 入荷を確認する(在庫加算)
        </button>
        <button type="button" onclick="cmOpen('inb-cancel-modal')"
                style="background:#fff;color:#DC2626;border:1px solid #fca5a5;padding:14px 22px;border-radius:10px;font-weight:700;font-size:14px;cursor:pointer;font-family:inherit;">
          ✗ 発注を取消
        </button>
      </div>
    <?php elseif ($record['status'] === 'received'): ?>
      <div style="font-size:13px;text-align:right;">
        確認日時: <strong><?= e($record['confirmed_at'] ?? '—') ?></strong><br>
        確認者: <strong><?= e($record['confirmer_name'] ?? '—') ?></strong>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>基本情報</h2>
    <dl class="kv">
      <dt>発注番号</dt><dd><strong><?= e($record['inbound_no']) ?></strong></dd>
      <dt>発注/予定日</dt><dd><?= e(substr((string)$record['received_at'], 0, 10)) ?></dd>
      <?php if ($record['status'] === 'received' && !empty($record['confirmed_at'])): ?>
        <dt>入荷確認日時</dt><dd><strong style="color:#16a34a;"><?= e($record['confirmed_at']) ?></strong></dd>
      <?php endif; ?>
      <dt>仕入先</dt><dd><?= e($record['supplier_name'] ?? '(未指定)') ?>
        <?php if (!empty($record['supplier_contact'])): ?>(担当: <?= e($record['supplier_contact']) ?>)<?php endif; ?></dd>
      <dt>受領担当者</dt><dd><?= e($record['receiver_name'] ?? '—') ?></dd>
      <dt>備考</dt><dd><?= nl2br(e((string)($record['note'] ?? '—'))) ?></dd>
    </dl>
  </div>
  <div class="card">
    <h2>入荷明細(<?= count($items) ?> 件)</h2>
    <table>
      <thead><tr>
        <th>部材コード</th><th>部材名</th>
        <th class="num">数量</th>
        <th class="num">単価</th>
        <th class="num">小計</th>
        <th>備考</th>
      </tr></thead>
      <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><span class="code-tag"><?= e($it['material_code'] ?? '—') ?></span></td>
          <td><span class="material-name"><?= e($it['material_name']) ?></span></td>
          <td class="num">
            <span class="qty-badge"><?= (int)$it['quantity'] ?><span class="unit"><?= e($it['unit']) ?></span></span>
          </td>
          <td class="num"><span class="unit-price">¥<?= number_format((int)$it['unit_price']) ?></span></td>
          <td class="num"><span class="subtotal">¥<?= number_format((int)$it['amount']) ?></span></td>
          <td style="color:#64748b;font-size:13px;"><?= e($it['note'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div class="totals">
      <span>合計金額(税抜)</span>
      <span class="total">¥<?= number_format((int)$record['total_amount']) ?></span>
    </div>
  </div>
</main>

<?php require APP_PATH . '/Views/partials/confirm_modal_styles.php'; ?>

<!-- ============ 入荷確認モーダル ============ -->
<div id="inb-confirm-modal" class="cm-overlay">
  <div class="cm-modal">
    <div class="cm-header green"><span>✅</span><span>入荷を確認しますか?</span></div>
    <form method="POST" action="/admin/inbound/<?= (int)$record['id'] ?>/confirm">
      <?= csrf_field() ?>
      <div class="cm-body">
        <div class="cm-summary">
          発注「<strong><?= e($record['inbound_no']) ?></strong>」の入荷を確認します。<br>
          各部材の<strong>在庫が自動的に加算</strong>され、確認日時と担当者が記録されます。
        </div>
        <div class="cm-info">
          <div class="cm-info-row">
            <span class="k">仕入先</span>
            <span class="v"><strong><?= e($record['supplier_name'] ?? '(未指定)') ?></strong></span>
          </div>
          <div class="cm-info-row">
            <span class="k">明細数</span>
            <span class="v"><?= count($items) ?> 種 / 合計 <strong><?= number_format(array_sum(array_map(fn($i)=>(int)$i['quantity'],$items))) ?></strong> 点</span>
          </div>
          <div class="cm-info-row">
            <span class="k">合計金額</span>
            <span class="v"><strong>¥<?= number_format((int)$record['total_amount']) ?></strong>(税抜)</span>
          </div>
        </div>
        <div class="cm-warning warn">
          ⚠ 在庫加算は<strong>取り消せません</strong>。商品が実際に到着し、検品が完了したことを確認してから実行してください。
        </div>
      </div>
      <div class="cm-footer">
        <button type="button" class="btn-cm-cancel" onclick="cmClose('inb-confirm-modal')">← キャンセル</button>
        <button type="submit" class="btn-cm success">✓ 入荷を確定する</button>
      </div>
    </form>
  </div>
</div>

<!-- ============ 発注取消モーダル ============ -->
<div id="inb-cancel-modal" class="cm-overlay">
  <div class="cm-modal">
    <div class="cm-header red"><span>✗</span><span>発注を取消しますか?</span></div>
    <form method="POST" action="/admin/inbound/<?= (int)$record['id'] ?>/cancel">
      <?= csrf_field() ?>
      <div class="cm-body">
        <div class="cm-summary">
          発注「<strong><?= e($record['inbound_no']) ?></strong>」を<strong>取消</strong>します。<br>
          仕入先側にも取消が反映されます(在庫変動はありません)。
        </div>
        <div class="cm-info">
          <div class="cm-info-row">
            <span class="k">仕入先</span>
            <span class="v"><?= e($record['supplier_name'] ?? '(未指定)') ?></span>
          </div>
          <div class="cm-info-row">
            <span class="k">合計金額</span>
            <span class="v">¥<?= number_format((int)$record['total_amount']) ?></span>
          </div>
        </div>
        <div class="cm-warning danger">
          ⚠ 取消は<strong>元に戻せません</strong>。修正したい場合は新しい発注を作成してください。
        </div>
      </div>
      <div class="cm-footer">
        <button type="button" class="btn-cm-cancel" onclick="cmClose('inb-cancel-modal')">← キャンセル</button>
        <button type="submit" class="btn-cm danger">✗ 取消を実行</button>
      </div>
    </form>
  </div>
</div>

<!-- ============ 手動ロックモーダル ============ -->
<?php if ($myRole === 'admin' && !$isLocked && $record['status'] !== 'cancelled'): ?>
<div id="inb-lock-modal" class="cm-overlay">
  <div class="cm-modal">
    <div class="cm-header amber"><span>🔒</span><span>案件をロックしますか?</span></div>
    <form method="POST" action="/admin/inbound/<?= (int)$record['id'] ?>/lock">
      <?= csrf_field() ?>
      <div class="cm-body">
        <div class="cm-summary">
          この案件を<strong>ロック</strong>します。仕入先側・自社スタッフ側で金額・状態の変更ができなくなります(誤操作防止)。
        </div>
        <label class="cm-input-label">ロック理由(任意)</label>
        <textarea name="reason" rows="2" maxlength="200" class="cm-input"
          placeholder="例: 金額確定済み、修正禁止"></textarea>
        <div class="cm-warning info" style="margin-top:10px;">
          💡 ロック解除は admin のみ可能です。
        </div>
      </div>
      <div class="cm-footer">
        <button type="button" class="btn-cm-cancel" onclick="cmClose('inb-lock-modal')">← キャンセル</button>
        <button type="submit" class="btn-cm amber">🔒 ロックする</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

</body></html>
