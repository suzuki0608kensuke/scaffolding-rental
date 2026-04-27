<?php
/**
 * 足場レンタル管理システム — フロントコントローラー
 *
 * 全 HTTP リクエストの入口。Nginx の try_files により、
 * 実在しない URL はすべて本ファイルへ転送される。
 *
 * 役割:
 *   1. プロジェクトルートのパスを定義
 *   2. App クラス(オートローダー・エラーハンドラ・.env 読込)を起動
 *   3. App::run() でリクエスト処理を開始
 */

declare(strict_types=1);

// プロジェクトルートの絶対パス(public/ の親ディレクトリ)
define('ROOT_PATH', dirname(__DIR__));

// App クラスを直接 require(まだオートローダーが動いていないため)
require ROOT_PATH . '/app/Core/App.php';

// アプリケーション起動
(new App\Core\App())->run();
