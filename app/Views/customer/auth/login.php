<?php
/** Customer ログイン画面 (C-01) */
declare(strict_types=1);

/** @var string|null $error */
/** @var string $email */
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>顧客ログイン | 足場レンタル管理システム</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            font-family: "Noto Sans JP", sans-serif;
            background: #f3f4f6;
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #1f2937;
            padding: 16px;
        }
        .card {
            background: #fff;
            padding: 32px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            width: 100%;
            max-width: 400px;
        }
        h1 {
            color: #2563EB;
            margin: 0 0 24px;
            font-size: 22px;
            text-align: center;
        }
        .alert {
            padding: 12px;
            border-radius: 6px;
            background: #fef2f2;
            color: #DC2626;
            margin-bottom: 16px;
            font-size: 14px;
        }
        label { display: block; margin-bottom: 16px; font-size: 14px; }
        label > span { display: block; margin-bottom: 4px; font-weight: 600; }
        input[type=email], input[type=password] {
            width: 100%;
            padding: 10px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 16px;
        }
        input:focus { outline: 2px solid #2563EB; outline-offset: -2px; }
        button {
            width: 100%;
            padding: 12px;
            background: #2563EB;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 8px;
        }
        button:hover { background: #1d4ed8; }
        .hint { text-align: center; color: #6b7280; font-size: 13px; margin: 16px 0 0; }
        .hint a { color: #2563EB; }
    </style>
</head>
<body>
    <main class="card">
        <h1>顧客ログイン</h1>

        <?php if (!empty($error)): ?>
            <div class="alert" role="alert" aria-live="polite"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="/login" novalidate>
            <?= csrf_field() ?>
            <label>
                <span>メールアドレス</span>
                <input type="email" name="email" value="<?= e($email ?? '') ?>" required autofocus autocomplete="username">
            </label>
            <label>
                <span>パスワード</span>
                <input type="password" name="password" required autocomplete="current-password">
            </label>
            <button type="submit">ログイン</button>
        </form>

        <p class="hint">管理者の方は <a href="/admin/login">こちら</a> からログイン</p>
    </main>
</body>
</html>
