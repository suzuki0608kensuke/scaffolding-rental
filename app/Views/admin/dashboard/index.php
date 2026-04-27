<?php
/**
 * Admin ダッシュボード ハブ
 *   $dashLayout = 'a'(標準) | 'b'(コンパクト) | 'c'(ビジュアル)
 *   ?layout=a|b|c で切替 → 1年 cookie に記憶
 *
 *   ※ Controller::view() の $layout 引数との衝突を避けるため $dashLayout を使う
 */
declare(strict_types=1);
/** @var array $user */
/** @var array $stats */
/** @var array $pending */
/** @var array $lending */
/** @var string $dashLayout */

$layoutFile = match ($dashLayout ?? 'a') {
    'b' => 'layout_b',
    'c' => 'layout_c',
    default => 'layout_a',
};
require __DIR__ . '/' . $layoutFile . '.php';
