<?php
/** 403 Forbidden ビュー(Auth::requireRole から require される) */
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>403 Forbidden</title>
    <style>
        body { font-family: "Noto Sans JP", sans-serif; max-width: 640px; margin: 80px auto; padding: 0 16px; color: #1f2937; }
        h1 { color: #DC2626; }
        a { color: #2563EB; }
    </style>
</head>
<body>
    <h1>403 Forbidden</h1>
    <p>このページを表示する権限がありません。</p>
    <p><a href="/">トップに戻る</a></p>
</body>
</html>
