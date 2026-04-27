<?php
/**
 * 共通: 確認モーダル用スタイル
 *   各画面の <head> 内 or <body> 内 で require して使う。
 *   モーダル本体はページ側で構築し、以下の class を使う:
 *     .cm-overlay  (display:none; .show で表示)
 *     .cm-modal
 *     .cm-header.{green|red|amber|blue|purple}
 *     .cm-body / .cm-summary / .cm-info / .cm-warning.{info|warn|success}
 *     .cm-footer / .btn-cm-cancel / .btn-cm.{primary|danger|amber|success}
 */
?>
<style>
.cm-overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.65);z-index:1000;
  align-items:center;justify-content:center;padding:16px;animation:cmFade .15s ease-out;
  font-family:"Noto Sans JP",sans-serif}
.cm-overlay.show{display:flex}
@keyframes cmFade{from{opacity:0}to{opacity:1}}
.cm-modal{background:#fff;border-radius:16px;box-shadow:0 24px 60px rgba(0,0,0,.35);
  max-width:540px;width:100%;max-height:90vh;overflow:hidden;
  display:flex;flex-direction:column;animation:cmSlide .25s cubic-bezier(.4,0,.2,1)}
@keyframes cmSlide{from{transform:translateY(20px) scale(.95);opacity:0}
  to{transform:translateY(0) scale(1);opacity:1}}
.cm-header{padding:20px 24px;color:#fff;font-size:18px;font-weight:800;
  display:flex;align-items:center;gap:10px}
.cm-header.green {background:linear-gradient(135deg,#34d399,#059669)}
.cm-header.red   {background:linear-gradient(135deg,#f87171,#dc2626)}
.cm-header.amber {background:linear-gradient(135deg,#fbbf24,#f59e0b)}
.cm-header.blue  {background:linear-gradient(135deg,#60a5fa,#2563eb)}
.cm-header.purple{background:linear-gradient(135deg,#c084fc,#9333ea)}
.cm-header span:first-child{font-size:24px;line-height:1}
.cm-body{padding:22px 24px;overflow-y:auto;flex:1;color:#0f172a;font-size:14px;line-height:1.6}
.cm-summary{font-size:15px;color:#0f172a;margin-bottom:16px;line-height:1.6}
.cm-info{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:14px 16px;
  margin-bottom:16px}
.cm-info-row{display:flex;justify-content:space-between;align-items:center;padding:6px 0;
  font-size:14px;border-bottom:1px solid #e2e8f0}
.cm-info-row:last-child{border-bottom:0}
.cm-info-row .k{color:#64748b;font-weight:600}
.cm-info-row .v{color:#0f172a}
.cm-warning{padding:12px 14px;border-radius:8px;font-size:13px;line-height:1.6;margin-bottom:6px}
.cm-warning.info   {background:#eff6ff;color:#1e3a8a;border-left:4px solid #2563eb}
.cm-warning.success{background:#f0fdf4;color:#166534;border-left:4px solid #16a34a}
.cm-warning.warn   {background:#fffbeb;color:#78350f;border-left:4px solid #f59e0b}
.cm-warning.danger {background:#fef2f2;color:#991b1b;border-left:4px solid #dc2626}
.cm-input{width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;
  font-size:13px;font-family:inherit;resize:vertical}
.cm-input-label{display:block;font-size:13px;font-weight:700;color:#374151;margin-bottom:6px}
.cm-footer{padding:16px 24px;border-top:1px solid #e5e7eb;display:flex;
  justify-content:space-between;gap:10px;background:#fafbfc}
.btn-cm{padding:14px 22px;border-radius:10px;font-size:14px;font-weight:800;
  cursor:pointer;border:0;font-family:inherit;transition:transform .12s, box-shadow .12s;flex:1}
.btn-cm:hover{transform:translateY(-1px)}
.btn-cm-cancel{background:#fff;color:#475569;border:1px solid #cbd5e1;padding:14px 22px;
  border-radius:10px;font-weight:700;cursor:pointer;font-family:inherit;font-size:14px;flex:0 0 auto}
.btn-cm-cancel:hover{background:#f1f5f9}
.btn-cm.success{background:linear-gradient(135deg,#34d399,#059669);color:#fff;
  box-shadow:0 4px 12px rgba(5,150,105,.3)}
.btn-cm.danger {background:linear-gradient(135deg,#f87171,#dc2626);color:#fff;
  box-shadow:0 4px 12px rgba(220,38,38,.3)}
.btn-cm.amber  {background:linear-gradient(135deg,#fbbf24,#f59e0b);color:#fff;
  box-shadow:0 4px 12px rgba(245,158,11,.3)}
.btn-cm.primary{background:linear-gradient(135deg,#60a5fa,#2563eb);color:#fff;
  box-shadow:0 4px 12px rgba(37,99,235,.3)}
.btn-cm.purple {background:linear-gradient(135deg,#c084fc,#9333ea);color:#fff;
  box-shadow:0 4px 12px rgba(147,51,234,.3)}
</style>
<script>
// 共通モーダル制御(window.cmOpen / cmClose)
(function(){
  if (window.cmOpen) return; // 二重定義防止
  window.cmOpen  = function(id){
    const m = document.getElementById(id);
    if (!m) return;
    m.classList.add('show');
    document.body.style.overflow = 'hidden';
    // overlay 自体のクリックで閉じる
    m.onclick = function(e){ if (e.target === m) cmClose(id); };
    // Confirm ボタンに focus(あれば)
    const btn = m.querySelector('.btn-cm:not(.btn-cm-cancel)');
    if (btn) btn.focus();
  };
  window.cmClose = function(id){
    const m = document.getElementById(id);
    if (!m) return;
    m.classList.remove('show');
    document.body.style.overflow = '';
  };
  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape') {
      document.querySelectorAll('.cm-overlay.show').forEach(m => cmClose(m.id));
    }
  });
})();
</script>
