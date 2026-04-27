<?php
/** PDF テンプレート(見積書 / 請求書共通) */
declare(strict_types=1);
/** @var array $quote        quotes 行 */
/** @var array $items        quote_items 行 */
/** @var array $reservation  reservations + customers JOIN 結果 */

$isInvoice = ($quote['type'] === 'invoice');
$title = $isInvoice ? '請 求 書' : '御 見 積 書';
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8">
<title><?= e($title) ?> <?= e($quote['document_no']) ?></title>
<style>
body{font-family:sans-serif;font-size:11pt;color:#000;margin:0}
.title{font-size:24pt;text-align:center;letter-spacing:8pt;margin:0 0 16pt;border-bottom:2px solid #000;padding-bottom:8pt}
.docno{text-align:right;font-size:10pt;margin-bottom:24pt}
.meta{width:100%;margin-bottom:16pt}
.meta td{padding:4pt 0;vertical-align:top}
.customer{font-size:14pt;font-weight:bold;border-bottom:1px solid #000;padding-bottom:4pt}
table.items{width:100%;border-collapse:collapse;margin:12pt 0}
table.items th,table.items td{border:1px solid #333;padding:6pt;text-align:left;font-size:10pt}
table.items th{background:#eee}
table.items .num{text-align:right}
.summary{width:50%;margin-left:auto;margin-top:12pt}
.summary td{padding:4pt 8pt;font-size:11pt}
.summary tr.total td{font-size:14pt;font-weight:bold;border-top:2px solid #000;padding-top:8pt}
.note{margin-top:24pt;font-size:10pt;border-top:1px solid #ccc;padding-top:8pt;color:#333}
.footer{margin-top:32pt;font-size:10pt;text-align:right}
</style></head><body>
<p class="docno">書類番号: <?= e($quote['document_no']) ?> / 発行日: <?= e($quote['issued_date']) ?></p>
<h1 class="title"><?= e($title) ?></h1>

<table class="meta"><tr>
  <td style="width:60%;">
    <p class="customer"><?= e($reservation['company_name']) ?> 御中</p>
    <p>件名: <?= e($reservation['site_name'] ?? '足場レンタル') ?>(<?= e($reservation['reservation_no']) ?>)</p>
    <p>貸出期間: <?= e($reservation['start_date']) ?> 〜 <?= e($reservation['end_date']) ?></p>
  </td>
  <td>
    <p>足場レンタル株式会社<br>〒100-0001 東京都千代田区...<br>TEL: 03-0000-0000</p>
  </td>
</tr></table>

<p style="font-size:14pt;font-weight:bold;">合計金額(税込): ¥<?= number_format((int) $quote['total_amount']) ?></p>

<table class="items">
  <thead><tr>
    <th>品目</th><th class="num">数量</th><th>単位</th>
    <th class="num">単価/日</th><th class="num">日数</th><th class="num">金額</th>
  </tr></thead>
  <tbody>
  <?php foreach ($items as $it): ?>
    <tr>
      <td><?= e($it['item_name']) ?></td>
      <td class="num"><?= (int) $it['quantity'] ?></td>
      <td><?= e($it['unit'] ?? '') ?></td>
      <td class="num">¥<?= number_format((int) $it['price_per_day']) ?></td>
      <td class="num"><?= (int) $it['days'] ?></td>
      <td class="num">¥<?= number_format((int) $it['amount']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<table class="summary">
  <tr><td>小計</td><td class="num">¥<?= number_format((int) $quote['subtotal']) ?></td></tr>
  <tr><td>運搬費</td><td class="num">¥<?= number_format((int) $quote['transport_fee']) ?></td></tr>
  <?php if ((int) $quote['extra_charge'] > 0): ?>
    <tr><td>追加料金</td><td class="num">¥<?= number_format((int) $quote['extra_charge']) ?></td></tr>
  <?php endif; ?>
  <tr><td>消費税(<?= e((string) $quote['tax_rate']) ?>%)</td><td class="num">¥<?= number_format((int) $quote['tax_amount']) ?></td></tr>
  <tr class="total"><td>合計(税込)</td><td class="num">¥<?= number_format((int) $quote['total_amount']) ?></td></tr>
</table>

<?php if (!empty($quote['note'])): ?>
<p class="note">備考: <?= nl2br(e((string) $quote['note'])) ?></p>
<?php endif; ?>
<?php if (!$isInvoice && !empty($quote['valid_until'])): ?>
<p class="footer">本見積書の有効期限: <?= e($quote['valid_until']) ?></p>
<?php endif; ?>
</body></html>
