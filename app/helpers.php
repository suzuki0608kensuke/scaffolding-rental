<?php
/**
 * グローバルヘルパー関数
 *
 * View テンプレート内から短く呼べるよう、関数として提供する。
 * App::registerAutoloader() の後で require される。
 */

declare(strict_types=1);

if (!function_exists('e')) {
    /**
     * HTML エスケープ。View 内で <?= e($var) ?> として使う。
     * 全 View の出力は必ずこの関数を通す(設計 §5.3)。
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('csrf_field')) {
    /**
     * フォーム内に埋め込む CSRF トークン input 要素。
     * 使用例: <form method="POST" action="/login"><?= csrf_field() ?> ...
     */
    function csrf_field(): string
    {
        $token = \App\Core\Session::getCsrfToken();
        return '<input type="hidden" name="csrf_token" value="' . e($token) . '">';
    }
}

if (!function_exists('old')) {
    /**
     * バリデーションエラー後にフォームへ入力値を復元するためのヘルパー。
     *
     * Controller 側で `Session::flash('_old_input', Request::all());` を呼ぶこと。
     * View 内で <input value="<?= e(old('email')) ?>"> のように使う。
     */
    function old(string $key, mixed $default = ''): mixed
    {
        static $cached = null;
        if ($cached === null) {
            $value = \App\Core\Session::getFlash('_old_input', []);
            $cached = is_array($value) ? $value : [];
        }
        return $cached[$key] ?? $default;
    }
}

if (!function_exists('material_thumb')) {
    /**
     * 部材のサムネイル HTML を返す。
     *  - image_path がある: <img> タグを返す
     *  - 無い: カテゴリに応じた絵文字プレースホルダ
     *
     * 使用例: <?= material_thumb($row['image_path'], $row['category'], 60) ?>
     */
    function material_thumb(?string $imagePath, ?string $category = null, int $size = 50): string
    {
        $sizeAttr = 'width:' . $size . 'px;height:' . $size . 'px;';
        if ($imagePath !== null && $imagePath !== '') {
            return '<img class="mat-thumb" src="/' . e(ltrim($imagePath, '/')) . '" alt="" loading="lazy" style="' . $sizeAttr . '">';
        }
        $emojis = [
            '支柱'             => '🪧',
            'ブラケット'        => '🔧',
            '手摺'             => '🛡',
            '踏板'             => '🟫',
            '幅木'             => '📏',
            '構造材'           => '🏗',
            'ジャッキ・ベース' => '⚙',
            'アダプター'       => '🔌',
            '階段'             => '🪜',
            '安全用品'         => '⚠',
        ];
        $emoji = $emojis[$category ?? ''] ?? '📦';
        $fontSize = (int) round($size * 0.5);
        return '<div class="mat-thumb mat-thumb-placeholder" style="' . $sizeAttr
            . 'font-size:' . $fontSize . 'px;">' . $emoji . '</div>';
    }
}
