<?php
/**
 * ダッシュボードのレイアウト切替バー(3パターン)
 *   呼び出し元から $dashLayout('a'|'b'|'c') が渡る前提
 */
declare(strict_types=1);
/** @var string $dashLayout */
$dashLayout = $dashLayout ?? 'a';
?>
<style>
.layout-switcher{
  position:fixed;bottom:16px;right:16px;z-index:100;
  background:#fff;border-radius:14px;box-shadow:0 8px 28px rgba(0,0,0,.15);
  padding:10px 14px;display:flex;gap:6px;align-items:center;
  border:1px solid #e2e8f0;font-family:"Noto Sans JP",sans-serif;
}
.layout-switcher .label{font-size:11px;color:#64748b;font-weight:700;letter-spacing:.05em;margin-right:6px}
.layout-switcher a{
  display:inline-flex;flex-direction:column;align-items:center;gap:2px;padding:6px 12px;
  border-radius:8px;text-decoration:none;color:#475569;font-size:11px;font-weight:700;
  background:#f8fafc;border:1px solid #e2e8f0;transition:all .12s;line-height:1.2;
  min-width:56px;
}
.layout-switcher a:hover{background:#e0f2fe;border-color:#7dd3fc;color:#0369a1;text-decoration:none}
.layout-switcher a.active{background:#1f2937;color:#fff;border-color:#1f2937}
.layout-switcher a .ico{font-size:16px;line-height:1}
@media(max-width:640px){
  .layout-switcher{bottom:8px;right:8px;padding:8px 10px;flex-wrap:wrap;max-width:calc(100% - 16px)}
  .layout-switcher .label{display:none}
  .layout-switcher a{padding:5px 9px;font-size:10px;min-width:48px}
}
</style>
<div class="layout-switcher" role="navigation" aria-label="ダッシュボードレイアウト切替">
  <span class="label">🎨 表示:</span>
  <a href="?layout=a" class="<?= $dashLayout === 'a' ? 'active' : '' ?>" title="標準カードレイアウト">
    <span class="ico">📊</span>標準
  </a>
  <a href="?layout=b" class="<?= $dashLayout === 'b' ? 'active' : '' ?>" title="情報密度高めのコンパクト表示">
    <span class="ico">📋</span>コンパクト
  </a>
  <a href="?layout=c" class="<?= $dashLayout === 'c' ? 'active' : '' ?>" title="大きな数字でひと目で把握">
    <span class="ico">🖼</span>ビジュアル
  </a>
</div>
