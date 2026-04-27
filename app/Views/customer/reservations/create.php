<?php
/** Customer 予約申請(STEP4: 現場情報入力 + 確認送信) */
declare(strict_types=1);
/** @var array $draft */
/** @var array $sites */
/** @var string|null $error */
?>
<!DOCTYPE html>
<html lang="ja"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>予約申請 | 足場レンタル管理システム</title>
<style>
*,*::before,*::after{box-sizing:border-box}
body{font-family:"Noto Sans JP",sans-serif;background:#f3f4f6;margin:0;color:#1f2937}
header{background:#2563EB;color:#fff;padding:16px 24px;display:flex;justify-content:space-between;align-items:center}
header h1{margin:0;font-size:18px}header a{color:#fff;text-decoration:none;font-size:14px}
main{max-width:720px;margin:24px auto;padding:0 16px}
.card{background:#fff;padding:24px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px}
h2{margin:0 0 12px;font-size:16px}
.alert{padding:10px;border-radius:6px;background:#fef2f2;color:#DC2626;margin-bottom:16px;font-size:14px}
label{display:block;margin-bottom:14px;font-size:14px}
label>span{display:block;margin-bottom:4px;font-weight:600}
input,select,textarea{width:100%;padding:10px;border:1px solid #d1d5db;border-radius:6px;font-size:14px}
.checkbox{display:flex;gap:8px;align-items:flex-start;background:#fef3c7;padding:12px;border-radius:6px}
.checkbox input{width:auto}
.actions{display:flex;justify-content:space-between;gap:8px;margin-top:8px}
button,.back-btn{padding:12px 24px;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block}
button{background:#16A34A;color:#fff;border:0}button:hover{background:#15803d}
.back-btn{background:#e5e7eb;color:#1f2937}
.summary{font-size:13px;color:#6b7280}
fieldset{border:1px solid #e5e7eb;border-radius:6px;padding:12px;margin-top:8px;display:none}
fieldset[data-show="1"]{display:block}
</style></head><body>
<?php require APP_PATH . '/Views/partials/customer_toolbar.php'; ?>
<header><h1>予約申請</h1></header>
<main>
  <div class="card">
    <h2>申請内容の確認</h2>
    <p class="summary">
      期間: <?= e($draft['start_date']) ?> 〜 <?= e($draft['end_date']) ?><br>
      部材: <?= count((array) $draft['items']) ?>種類<br>
      運搬費: ¥<?= number_format((int) ($draft['transport_fee'] ?? 0)) ?>
    </p>
  </div>

  <?php if (!empty($error)): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>

  <form method="POST" action="/reservations">
    <?= csrf_field() ?>

    <div class="card">
      <h2>現場情報</h2>
      <label><span>現場の選択</span>
        <select name="site_id" id="site_select" onchange="document.getElementById('new_site').dataset.show=this.value==='new'?'1':'0'">
          <option value="">— 選択してください —</option>
          <?php foreach ($sites as $s): ?>
            <option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?> (<?= e($s['address'] ?? '') ?>)</option>
          <?php endforeach; ?>
          <option value="new">＋ 新しい現場を入力</option>
        </select>
      </label>

      <fieldset id="new_site">
        <legend>新しい現場の情報</legend>
        <label><span>現場名 *</span><input type="text" name="new_site_name"></label>
        <label><span>郵便番号</span>
          <span style="display:flex; gap:6px; align-items:center;">
            <input type="text" name="new_site_postal" id="postal-code"
                   placeholder="123-4567 (7桁入力で住所自動補完)"
                   inputmode="numeric" maxlength="8" style="flex:1;">
            <button type="button" id="postal-lookup-btn"
                    style="padding:8px 14px; background:#2563EB; color:#fff; border:0; border-radius:6px; font-size:13px; cursor:pointer; white-space:nowrap;">
              住所検索
            </button>
          </span>
          <span id="postal-msg" style="display:block; font-size:12px; margin-top:4px; min-height:1em;"></span>
        </label>
        <label><span>住所</span><input type="text" name="new_site_address" id="address-line"></label>
        <label><span>現場担当者氏名</span><input type="text" name="new_site_contact_name"></label>
        <label><span>現場担当者電話</span><input type="text" name="new_site_contact_phone"></label>
      </fieldset>

      <script>
      (function () {
        const $postal  = document.getElementById('postal-code');
        const $address = document.getElementById('address-line');
        const $msg     = document.getElementById('postal-msg');
        const $btn     = document.getElementById('postal-lookup-btn');

        function setMsg(text, color) {
          $msg.textContent = text;
          $msg.style.color = color || '#6b7280';
        }

        async function lookup() {
          const raw = ($postal.value || '').replace(/[^0-9]/g, '');
          if (raw.length !== 7) {
            setMsg('郵便番号は7桁で入力してください(例: 1000001 または 100-0001)', '#DC2626');
            return;
          }
          setMsg('検索中…', '#6b7280');
          $btn.disabled = true;
          try {
            // サーバ経由で zipcloud を呼ぶ(CORS / ネットワーク制限の影響を避けるため)
            const res = await fetch('/api/postal?zipcode=' + raw, {
              headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            });
            const json = await res.json();
            if (!json.success) {
              setMsg(json.message || '住所が見つかりませんでした', '#DC2626');
              return;
            }
            $address.value = json.address;
            $address.focus();          // 番地等を続けて入力できるようカーソル移動
            $postal.value = raw.slice(0, 3) + '-' + raw.slice(3);
            setMsg('✓ 住所を補完しました。番地・建物名は手で追記してください', '#16A34A');
          } catch (e) {
            setMsg('住所検索に失敗しました: ' + (e.message || '通信エラー'), '#DC2626');
          } finally {
            $btn.disabled = false;
          }
        }

        // 7桁入力で自動検索 + ボタン押下でも検索可
        $postal.addEventListener('input', () => {
          const digits = ($postal.value || '').replace(/[^0-9]/g, '');
          if (digits.length === 7) lookup();
        });
        $btn.addEventListener('click', lookup);
        $postal.addEventListener('keydown', (e) => {
          if (e.key === 'Enter') { e.preventDefault(); lookup(); }
        });
      })();
      </script>
    </div>

    <div class="card">
      <h2>備考(任意)</h2>
      <label><span>申請メモ(社内スタッフへの連絡事項など)</span>
        <textarea name="note" rows="3"></textarea>
      </label>
    </div>

    <div class="card">
      <label class="checkbox">
        <input type="checkbox" name="confirm" value="1" required>
        <span>上記の内容で予約申請を行います。承認まで在庫は仮確保されます。</span>
      </label>
    </div>

    <div class="actions">
      <a href="/quotes/create/step3" class="back-btn">← 料金確認に戻る</a>
      <button type="submit">予約を申請する</button>
    </div>
  </form>
</main>
</body></html>
