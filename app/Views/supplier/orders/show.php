<?php
/** Supplier 受注詳細 */
declare(strict_types=1);
/** @var array $order */
/** @var array $items */
/** @var array $supplier */
/** @var string|null $success */
/** @var string|null $error */

$st = (string)$order['status'];
$wf = (string)($order['supplier_workflow_status'] ?? 'received');
$isCancelled = ($st === 'cancelled');

// ラベル(取消は別扱い、それ以外は workflow を見る)
if ($isCancelled) {
    $lbl = ['取消',       '#e5e7eb', '#6b7280'];
} elseif ($wf === 'shipped') {
    $lbl = ['納品完了',   '#dcfce7', '#166534'];
} elseif ($wf === 'in_progress') {
    $lbl = ['対応中',     '#dbeafe', '#1e40af'];
} else {
    $lbl = ['受注',       '#fef3c7', '#92400e'];
}

// 4 段階ステッパ用
$steps = [
    'received'    => ['📥', '受注'],
    'in_progress' => ['🛠', '対応中'],
    'shipped'     => ['🚚', '出荷'],
    'done'        => ['✅', '納品完了'],
];
$currentStep = $isCancelled ? -1
    : ($wf === 'shipped' ? 3 : ($wf === 'in_progress' ? 1 : 0));
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>受注詳細 <?= e($order['inbound_no']) ?> | 仕入先ポータル</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f0fdfa;margin:0;color:#1f2937}
header{background:#0f766e;color:#fff;padding:16px 24px}
header h1{margin:0;font-size:18px}
main{max-width:1000px;margin:24px auto;padding:0 16px}
.banner{background:<?= e($lbl[1]) ?>;color:<?= e($lbl[2]) ?>;padding:18px 24px;
  border-radius:12px;margin-bottom:16px;display:flex;justify-content:space-between;
  align-items:center;gap:14px;flex-wrap:wrap}
.banner .label{font-size:12px;font-weight:700;letter-spacing:.05em;opacity:.85}
.banner .status{font-size:22px;font-weight:800;margin-top:2px}
.card{background:#fff;padding:20px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05);
  margin-bottom:16px}
h2{margin:0 0 12px;font-size:16px;color:#0f766e}
.kv{display:grid;grid-template-columns:160px 1fr;gap:8px 16px;font-size:14px}
.kv dt{color:#6b7280}
.kv dd{margin:0}
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{padding:10px;text-align:left;border-bottom:1px solid #e5e7eb}
th{background:#f0fdfa;font-weight:700;color:#0f766e;font-size:13px}
.num-c{text-align:right;font-variant-numeric:tabular-nums}
.totals{display:flex;justify-content:flex-end;align-items:center;gap:16px;
  padding:14px;background:#f0fdfa;border-radius:8px;margin-top:14px}
.totals .total{font-size:24px;font-weight:800;color:#0f766e}

/* ─── 4段階ステッパ ─── */
.stepper{display:flex;justify-content:space-between;align-items:center;
  background:#fff;padding:24px 32px;border-radius:12px;
  box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px;gap:8px;flex-wrap:nowrap}
.step{display:flex;flex-direction:column;align-items:center;gap:6px;flex:0 0 auto;text-align:center;
  position:relative}
.step .circle{width:54px;height:54px;border-radius:50%;display:flex;align-items:center;
  justify-content:center;font-size:22px;background:#f1f5f9;color:#cbd5e1;
  border:3px solid #e2e8f0;transition:all .25s;font-weight:800}
.step .label{font-size:12px;color:#94a3b8;font-weight:700}
.step.done .circle{background:#dcfce7;color:#15803d;border-color:#86efac}
.step.done .label{color:#166534}
.step.current .circle{background:linear-gradient(135deg,#f0abfc,#d946ef);color:#fff;
  border-color:#a21caf;box-shadow:0 0 0 4px rgba(217,70,239,.2);
  animation:pulseStep 2s ease-in-out infinite}
.step.current .label{color:#a21caf;font-weight:800}
@keyframes pulseStep{0%,100%{box-shadow:0 0 0 4px rgba(217,70,239,.2)}
  50%{box-shadow:0 0 0 10px rgba(217,70,239,.05)}}
.step-line{flex:1;height:3px;background:#e2e8f0;margin-bottom:24px;border-radius:2px;
  position:relative;overflow:hidden}
.step-line.done{background:#86efac}
.step-cancelled{background:#fee2e2;color:#991b1b;padding:14px 20px;border-radius:10px;
  font-weight:800;text-align:center;font-size:14px;border:2px solid #fca5a5;margin-bottom:16px}

/* ─── アクションボタン ─── */
.actions-bar{background:#fff;padding:16px 20px;border-radius:10px;
  box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px;
  display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap}
.actions-bar .label{font-size:13px;color:#475569;font-weight:600}
.actions-bar .btns{display:flex;gap:10px;flex-wrap:wrap}
.btn-step{padding:14px 22px;border-radius:10px;font-weight:800;font-size:14px;
  cursor:pointer;border:0;font-family:inherit;display:inline-flex;align-items:center;gap:6px;
  transition:all .15s;box-shadow:0 4px 10px rgba(0,0,0,.1)}
.btn-step:hover{transform:translateY(-2px);box-shadow:0 8px 18px rgba(0,0,0,.15)}
.btn-progress{background:linear-gradient(135deg,#60a5fa,#2563eb);color:#fff}
.btn-ship{background:linear-gradient(135deg,#34d399,#059669);color:#fff;font-size:15px;padding:16px 28px}
.btn-ship-strong{background:linear-gradient(135deg,#fbbf24,#f59e0b);color:#fff;font-size:16px;padding:16px 32px;
  animation:glow 2.4s ease-in-out infinite}
@keyframes glow{0%,100%{box-shadow:0 4px 14px rgba(245,158,11,.4)}
  50%{box-shadow:0 6px 24px rgba(245,158,11,.7)}}
.done-msg{display:flex;align-items:center;gap:10px;color:#166534;font-weight:800;font-size:15px}
.done-msg .ico{font-size:28px}

/* ─── 案件ロック バナー ─── */
.locked-bar{display:flex;align-items:center;gap:14px;padding:16px 20px;
  background:linear-gradient(135deg,#fef3c7,#fde68a);border:2px solid #f59e0b;
  border-radius:12px;margin-bottom:16px;
  box-shadow:0 4px 12px rgba(245,158,11,.15)}
.locked-icon{font-size:36px;line-height:1}
.locked-text{display:flex;flex-direction:column;gap:2px;color:#78350f;font-size:13px;line-height:1.5}
.locked-text strong{font-size:16px;color:#92400e;font-weight:800}
.locked-text small{font-size:11px;color:#a16207;margin-top:4px}

/* ─── 操作ミスのリカバリ(undo)バー ─── */
.undo-bar{display:flex;align-items:center;gap:12px;padding:10px 16px;
  background:rgba(255,255,255,.7);border:1px dashed #cbd5e1;border-radius:10px;
  margin-bottom:16px;flex-wrap:wrap;justify-content:flex-end}
.undo-label{font-size:12px;color:#94a3b8;font-weight:600;flex:1}
.btn-undo{padding:8px 16px;border-radius:8px;font-size:12px;font-weight:700;
  cursor:pointer;border:1px solid #fcd34d;background:#fffbeb;color:#92400e;
  font-family:inherit;transition:all .15s}
.btn-undo:hover{background:#fef3c7;border-color:#f59e0b}
.undo-locked{font-size:12px;color:#94a3b8;background:#f1f5f9;
  padding:8px 14px;border-radius:8px;border:1px solid #e2e8f0}
.modal-header.revert{background:linear-gradient(135deg,#fbbf24,#f59e0b)}
.btn-modal.revert{background:linear-gradient(135deg,#fbbf24,#f59e0b);color:#fff;flex:1;
  box-shadow:0 4px 12px rgba(245,158,11,.3)}

/* ─── 確認モーダル ─── */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.65);z-index:1000;
  align-items:center;justify-content:center;padding:16px;
  animation:fadeIn .15s ease-out}
.modal-overlay.show{display:flex}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
.modal{background:#fff;border-radius:16px;box-shadow:0 24px 60px rgba(0,0,0,.35);
  max-width:540px;width:100%;max-height:90vh;overflow:hidden;
  display:flex;flex-direction:column;animation:slideUp .25s cubic-bezier(.4,0,.2,1)}
@keyframes slideUp{from{transform:translateY(30px) scale(.95);opacity:0}
  to{transform:translateY(0) scale(1);opacity:1}}
.modal-header{padding:20px 24px;color:#fff;font-size:18px;font-weight:800;
  display:flex;align-items:center;gap:10px}
.modal-header.progress{background:linear-gradient(135deg,#60a5fa,#2563eb)}
.modal-header.ship    {background:linear-gradient(135deg,#34d399,#059669)}
.modal-header.ship-strong{background:linear-gradient(135deg,#fbbf24,#f59e0b)}
.modal-header span:first-child{font-size:24px;line-height:1}
.modal-body{padding:22px 24px;overflow-y:auto;flex:1}
.modal-summary{font-size:15px;color:#0f172a;margin-bottom:16px;line-height:1.6}
.modal-info{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:14px 16px;
  margin-bottom:16px}
.modal-info-row{display:flex;justify-content:space-between;align-items:center;padding:6px 0;
  font-size:14px;border-bottom:1px solid #e2e8f0}
.modal-info-row:last-child{border-bottom:0}
.modal-info-row .k{color:#64748b;font-weight:600}
.modal-info-row .v{color:#0f172a}
.modal-warning{padding:12px 14px;border-radius:8px;font-size:13px;line-height:1.6}
.modal-warning.info{background:#eff6ff;color:#1e3a8a;border-left:4px solid #2563eb}
.modal-warning.success{background:#f0fdf4;color:#166534;border-left:4px solid #16a34a}
.modal-warning.warn{background:#fffbeb;color:#78350f;border-left:4px solid #f59e0b}
.modal-footer{padding:16px 24px;border-top:1px solid #e5e7eb;display:flex;
  justify-content:space-between;gap:10px;background:#fafbfc}
.btn-modal{padding:14px 22px;border-radius:10px;font-size:14px;font-weight:800;
  cursor:pointer;border:0;font-family:inherit;transition:transform .12s, box-shadow .12s}
.btn-modal:hover{transform:translateY(-1px)}
.btn-modal-cancel{background:#fff;color:#475569;border:1px solid #cbd5e1}
.btn-modal-cancel:hover{background:#f1f5f9}
.btn-modal.progress{background:linear-gradient(135deg,#60a5fa,#2563eb);color:#fff;flex:1;
  box-shadow:0 4px 12px rgba(37,99,235,.3)}
.btn-modal.ship    {background:linear-gradient(135deg,#34d399,#059669);color:#fff;flex:1;
  box-shadow:0 4px 12px rgba(5,150,105,.3)}
.btn-modal.ship-strong{background:linear-gradient(135deg,#fbbf24,#f59e0b);color:#fff;flex:1;
  box-shadow:0 4px 14px rgba(245,158,11,.4);font-size:15px}

/* 明細セルの色分け */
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
.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:6px}
.btn-primary{background:#0f766e;color:#fff;padding:14px 22px;border-radius:10px;
  font-weight:700;font-size:15px;text-decoration:none;border:0;cursor:pointer;display:inline-block}
.btn-primary:hover{background:#115e59;color:#fff;text-decoration:none}
.btn-back{background:#fff;color:#0f766e;border:1px solid #0f766e;padding:14px 22px;
  border-radius:10px;font-weight:600;font-size:14px;text-decoration:none;display:inline-block}
.note{background:#fffbeb;border-left:4px solid #f59e0b;padding:10px 14px;
  border-radius:6px;font-size:13px;color:#92400e;margin-top:10px}
</style></head><body>
<?php require APP_PATH . '/Views/partials/supplier_toolbar.php'; ?>
<header><h1>📥 受注詳細 <?= e($order['inbound_no']) ?></h1></header>
<main>
  <?php if (!empty($success)): ?>
    <div style="background:#dcfce7;color:#166534;padding:12px 16px;border-radius:8px;
                margin-bottom:14px;border-left:4px solid #16a34a;font-weight:600;">
      ✓ <?= e($success) ?>
    </div>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <div style="background:#fef2f2;color:#DC2626;padding:12px 16px;border-radius:8px;
                margin-bottom:14px;border-left:4px solid #DC2626;font-weight:600;">
      ⚠ <?= e($error) ?>
    </div>
  <?php endif; ?>

  <?php if ($isCancelled): ?>
    <div class="step-cancelled">✗ この受注は取消されました</div>
  <?php else: ?>
    <!-- 4 段階ステッパ -->
    <div class="stepper">
      <?php
      $stepKeys = ['received','in_progress','shipped','done'];
      $stepOrder = ['received'=>0, 'in_progress'=>1, 'shipped'=>2, 'done'=>3];
      foreach ($stepKeys as $i => $k):
        $isCurrent = ($i === $currentStep);
        $isDone    = ($i < $currentStep) || ($currentStep === 3);  // shipped=current=3 → all done
        $cls = $isCurrent ? 'current' : ($isDone ? 'done' : '');
      ?>
        <div class="step <?= $cls ?>">
          <div class="circle"><?= $steps[$k][0] ?></div>
          <div class="label"><?= e($steps[$k][1]) ?></div>
        </div>
        <?php if ($i < count($stepKeys) - 1): ?>
          <div class="step-line <?= ($i < $currentStep || $currentStep === 3) ? 'done' : '' ?>"></div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>

    <!-- アクションバー -->
    <div class="actions-bar">
      <div>
        <div class="label">次のアクション</div>
        <div style="font-size:18px;font-weight:800;margin-top:2px;color:<?= e($lbl[2]) ?>;">
          <?= e($lbl[0]) ?>
        </div>
      </div>
      <div class="btns">
        <?php if ($wf === 'received'): ?>
          <button type="button" class="btn-step btn-progress"
                  onclick="openConfirmModal('progress')">🛠 対応を開始する</button>
          <button type="button" class="btn-step btn-ship"
                  onclick="openConfirmModal('ship-skip')">🚚 出荷完了にする</button>
        <?php elseif ($wf === 'in_progress'): ?>
          <button type="button" class="btn-step btn-ship-strong"
                  onclick="openConfirmModal('ship')">🚚 出荷完了 → 納品完了にする</button>
        <?php else: /* shipped */ ?>
          <div class="done-msg">
            <span class="ico">🎉</span>
            <span>納品完了済み(出荷日: <?= e(substr((string)$order['shipped_at'], 0, 10)) ?>)</span>
          </div>
          <a class="btn-step btn-progress"
             href="/supplier/invoices/create?from_order=<?= (int)$order['id'] ?>">
            📃 請求書を作成
          </a>
        <?php endif; ?>
        <a class="btn-back" href="/supplier/orders">← 一覧</a>
      </div>
    </div>

    <!-- 案件ロック中の通知(出荷後は基本ロック中) -->
    <?php $isLocked = (int)($order['is_locked'] ?? 0) === 1; ?>
    <?php if ($isLocked): ?>
      <div class="locked-bar">
        <div class="locked-icon">🔒</div>
        <div class="locked-text">
          <strong>この案件はロック中です</strong>
          <span>金額・状態の変更はできません。修正が必要な場合はお取引先様(自社管理者)にロック解除をご依頼ください。</span>
          <small>ロック日時: <?= e($order['locked_at']) ?>
            <?php if (!empty($order['locked_reason'])): ?> / <?= e($order['locked_reason']) ?><?php endif; ?>
          </small>
        </div>
      </div>
    <?php endif; ?>

    <!-- 操作ミスのリカバリ(ロック中は表示しない) -->
    <?php if (!$isLocked && ($wf === 'in_progress' || $wf === 'shipped')): ?>
      <div class="undo-bar">
        <span class="undo-label">⚠ 操作を間違えた場合</span>
        <?php if ($wf === 'in_progress'): ?>
          <button type="button" class="btn-undo" onclick="openConfirmModal('revert-received')">
            🔙 「受注」に戻す
          </button>
        <?php else: /* shipped (= unlocked, rare case manually unlocked) */ ?>
          <?php $alreadyConfirmed = ($st === 'received'); ?>
          <?php if ($alreadyConfirmed): ?>
            <span class="undo-locked" title="既にお取引先様で入荷確認が完了しているため戻せません">
              🔒 既に先方で入荷確認済み(戻せません)
            </span>
          <?php else: ?>
            <button type="button" class="btn-undo" onclick="openConfirmModal('revert-progress')">
              🔙 「対応中」に戻す
            </button>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <!-- 隠しフォーム(モーダル経由で送信) -->
    <form id="action-form" method="POST" style="display:none;">
      <?= csrf_field() ?>
    </form>

    <!-- ============ 確認モーダル ============ -->
    <div class="modal-overlay" id="confirm-modal" onclick="if(event.target===this)closeConfirmModal()">
      <div class="modal" role="dialog" aria-modal="true" aria-labelledby="m-title">
        <div class="modal-header" id="m-header">
          <span id="m-icon">🛠</span>
          <span id="m-title">確認</span>
        </div>
        <div class="modal-body">
          <div class="modal-summary" id="m-summary"></div>

          <div class="modal-info">
            <div class="modal-info-row">
              <span class="k">受注番号</span>
              <span class="v"><strong><?= e($order['inbound_no']) ?></strong></span>
            </div>
            <div class="modal-info-row">
              <span class="k">合計数量</span>
              <span class="v">
                <?php $totalQty = array_sum(array_map(fn($it) => (int)$it['quantity'], $items)); ?>
                <strong><?= number_format($totalQty) ?></strong> 点
                (<?= count($items) ?> 種)
              </span>
            </div>
            <div class="modal-info-row">
              <span class="k">合計金額</span>
              <span class="v"><strong>¥<?= number_format((int)$order['total_amount']) ?></strong>(税抜)</span>
            </div>
          </div>

          <div class="modal-warning" id="m-warning"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn-modal btn-modal-cancel" onclick="closeConfirmModal()">
            ← キャンセル
          </button>
          <button type="button" class="btn-modal" id="m-confirm-btn" onclick="submitAction()">
            ✓ 実行する
          </button>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <div class="card">
    <h2>受注情報</h2>
    <dl class="kv">
      <dt>受注番号</dt><dd><strong><?= e($order['inbound_no']) ?></strong></dd>
      <dt>受注日</dt><dd><?= e(date('Y-m-d', strtotime((string)$order['received_at']))) ?></dd>
      <dt>納品希望日</dt><dd><?= e($order['expected_arrival'] ?? '—') ?></dd>
      <?php if (!empty($order['in_progress_at'])): ?>
        <dt>対応開始日時</dt><dd><?= e($order['in_progress_at']) ?></dd>
      <?php endif; ?>
      <?php if (!empty($order['shipped_at'])): ?>
        <dt>出荷日時</dt><dd><strong style="color:#15803d;"><?= e($order['shipped_at']) ?></strong></dd>
      <?php endif; ?>
      <?php if ($st === 'received'): ?>
        <dt>先方受領確認日時</dt><dd><?= e($order['confirmed_at'] ?? '—') ?></dd>
        <dt>先方確認担当者</dt><dd><?= e($order['confirmer_name'] ?? '—') ?></dd>
      <?php endif; ?>
      <dt>備考</dt><dd><?= nl2br(e((string)($order['note'] ?? '—'))) ?></dd>
    </dl>
  </div>

  <div class="card">
    <h2>受注明細(<?= count($items) ?>件)</h2>
    <table>
      <thead><tr>
        <th>商品コード</th><th>品名</th>
        <th class="num-c">数量</th><th>単位</th>
        <th class="num-c">単価</th><th class="num-c">小計</th>
      </tr></thead>
      <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><span class="code-tag"><?= e($it['material_code'] ?? '') ?></span></td>
          <td><span class="material-name"><?= e($it['material_name']) ?></span></td>
          <td class="num-c">
            <span class="qty-badge"><?= (int)$it['quantity'] ?><?php if (!empty($it['unit'])): ?><span class="unit"><?= e($it['unit']) ?></span><?php endif; ?></span>
          </td>
          <td><?= e($it['unit'] ?? '') ?></td>
          <td class="num-c"><span class="unit-price">¥<?= number_format((int)$it['unit_price']) ?></span></td>
          <td class="num-c"><span class="subtotal">¥<?= number_format((int)$it['amount']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div class="totals">
      <span>合計(税抜): <span class="total">¥<?= number_format((int)$order['total_amount']) ?></span></span>
    </div>
  </div>
</main>

<script>
(function(){
  const orderId = <?= (int)$order['id'] ?>;
  const modal = document.getElementById('confirm-modal');
  if (!modal) return;  // shipped/cancelled では存在しない

  const header = document.getElementById('m-header');
  const icon   = document.getElementById('m-icon');
  const title  = document.getElementById('m-title');
  const summary= document.getElementById('m-summary');
  const warn   = document.getElementById('m-warning');
  const btn    = document.getElementById('m-confirm-btn');
  const form   = document.getElementById('action-form');

  // 各アクションの設定
  const actions = {
    'progress': {
      headerCls: 'progress',
      icon:  '🛠',
      title: '対応を開始しますか?',
      summary: 'この受注の<strong>出荷準備を開始</strong>します。状態が「対応中」に変わり、お取引先様にも進捗が通知されます。',
      warningCls: 'info',
      warningText: '💡 対応中ステータスは仕入先側ポータル・自社管理側双方で確認できます。準備完了後、改めて「出荷完了」操作をしてください。',
      btnCls: 'progress',
      btnText: '🛠 対応を開始する',
      action: 'in-progress',
    },
    'ship-skip': {
      headerCls: 'ship',
      icon: '🚚',
      title: '対応中をスキップして出荷完了にしますか?',
      summary: '<strong>「対応中」を経由せず</strong>に出荷完了として記録します。すぐに発送できる場合にご利用ください。',
      warningCls: 'warn',
      warningText: '⚠ 出荷後は仕入先側のステータス変更ができなくなります(取消は先方のみ可)。',
      btnCls: 'ship',
      btnText: '🚚 出荷完了にする',
      action: 'ship',
    },
    'ship': {
      headerCls: 'ship-strong',
      icon: '🚚',
      title: '出荷完了として記録しますか?',
      summary: 'この受注を<strong>「納品完了」</strong>として記録します。これで<strong>仕入先側の対応は完了</strong>となり、案件終了となります。',
      warningCls: 'success',
      warningText: '✅ 出荷後は請求書を作成して送付できます。お取引先様の入荷確認をもって正式な納品完了となります。',
      btnCls: 'ship-strong',
      btnText: '🚚 出荷完了にする',
      action: 'ship',
    },
    'revert-received': {
      headerCls: 'revert',
      icon: '🔙',
      title: '「受注」状態に戻しますか?',
      summary: 'この受注を<strong>「対応中」から「受注」</strong>に戻します。誤って対応開始してしまった場合の取り消し操作です。',
      warningCls: 'warn',
      warningText: '⚠ 対応開始日時の記録はクリアされます。改めて「対応開始」操作が必要になります。',
      btnCls: 'revert',
      btnText: '🔙 受注に戻す',
      action: 'revert-to-received',
    },
    'revert-progress': {
      headerCls: 'revert',
      icon: '🔙',
      title: '「対応中」状態に戻しますか?',
      summary: 'この受注を<strong>「出荷」から「対応中」</strong>に戻します。出荷ボタンを誤って押してしまった場合の取り消し操作です。',
      warningCls: 'warn',
      warningText: '⚠ 出荷日時の記録はクリアされます。<br>※ お取引先様で既に入荷確認が完了している場合は戻せません(エラーになります)。',
      btnCls: 'revert',
      btnText: '🔙 対応中に戻す',
      action: 'revert-to-in-progress',
    },
  };

  window.openConfirmModal = function (key) {
    const cfg = actions[key];
    if (!cfg) return;
    header.className = 'modal-header ' + cfg.headerCls;
    icon.textContent = cfg.icon;
    title.textContent = cfg.title;
    summary.innerHTML = cfg.summary;
    warn.className = 'modal-warning ' + cfg.warningCls;
    warn.innerHTML = cfg.warningText;
    btn.className = 'btn-modal ' + cfg.btnCls;
    btn.textContent = '✓ ' + cfg.btnText;
    btn.dataset.action = cfg.action;

    modal.classList.add('show');
    document.body.style.overflow = 'hidden';
    btn.focus();
  };

  window.closeConfirmModal = function () {
    modal.classList.remove('show');
    document.body.style.overflow = '';
  };

  let submitting = false;
  window.submitAction = function () {
    if (submitting) return;
    submitting = true;
    btn.disabled = true;
    btn.textContent = '送信中...';
    form.action = '/supplier/orders/' + orderId + '/' + btn.dataset.action;
    form.submit();
  };

  // ESC で閉じる
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && modal.classList.contains('show')) closeConfirmModal();
  });
})();
</script>
</body></html>
