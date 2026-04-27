<?php
/**
 * App — アプリケーション起動クラス
 *
 * 役割:
 *   1. 主要パスの定数定義
 *   2. PSR-4 風オートローダーの登録(App\ → app/)
 *   3. .env ファイルの読込み($_ENV へ反映)
 *   4. エラー・例外ハンドラの設定
 *   5. run(): Router を組み立てて dispatch する
 *
 * 設計方針: PD-2025-001 §1.2, §2 を参照
 */

declare(strict_types=1);

namespace App\Core;

use Throwable;

class App
{
    public function __construct()
    {
        // PHP のタイムゾーンを固定(未設定だと UTC になり、MySQL(Asia/Tokyo)との 9 時間
        // ずれでセッション expires_at が即座に期限切れ判定されてしまうため)。
        date_default_timezone_set('Asia/Tokyo');

        $this->definePaths();
        $this->registerAutoloader();
        $this->loadComposerAutoload();
        $this->loadHelpers();
        $this->loadEnv();
        $this->registerErrorHandlers();
    }

    /** Composer autoload(vendor/autoload.php)があれば読み込む。 mPDF など。 */
    private function loadComposerAutoload(): void
    {
        $vendor = ROOT_PATH . '/vendor/autoload.php';
        if (is_file($vendor)) {
            require_once $vendor;
        }
    }

    /** グローバルヘルパー(e / csrf_field / old)を読み込む。 */
    private function loadHelpers(): void
    {
        require_once APP_PATH . '/helpers.php';
    }

    /**
     * 主要パスの定数を定義する。
     *
     * - APP_PATH    : app/    (PHP クラス本体)
     * - CONFIG_PATH : config/ (ルーティング・DB 接続設定)
     * - VIEW_PATH   : app/Views/
     * - STORAGE_PATH: storage/ (ログ等の書き込み先)
     */
    private function definePaths(): void
    {
        if (!defined('APP_PATH')) {
            define('APP_PATH', ROOT_PATH . '/app');
        }
        if (!defined('CONFIG_PATH')) {
            define('CONFIG_PATH', ROOT_PATH . '/config');
        }
        if (!defined('VIEW_PATH')) {
            define('VIEW_PATH', APP_PATH . '/Views');
        }
        if (!defined('STORAGE_PATH')) {
            define('STORAGE_PATH', ROOT_PATH . '/storage');
        }
    }

    /**
     * PSR-4 風オートローダーを登録する。
     *
     * クラスの完全修飾名 \App\Core\Database を
     * app/Core/Database.php として読み込む。
     *
     * 例:
     *   App\Core\Database               → app/Core/Database.php
     *   App\Controllers\Admin\AuthController → app/Controllers/Admin/AuthController.php
     *   App\Services\InventoryService   → app/Services/InventoryService.php
     */
    private function registerAutoloader(): void
    {
        spl_autoload_register(function (string $class): void {
            $prefix = 'App\\';
            if (!str_starts_with($class, $prefix)) {
                return;
            }
            $relative = substr($class, strlen($prefix));
            $path = APP_PATH . '/' . str_replace('\\', '/', $relative) . '.php';
            if (is_file($path)) {
                require $path;
            }
        });
    }

    /**
     * .env ファイルを読み込み $_ENV と getenv() へ反映する。
     *
     * 軽量な独自パーサ(Composer 依存なし)。書式:
     *   - KEY=VALUE 形式、1行1項目
     *   - 行頭 # はコメント
     *   - 値は両端のクォート(' or ")を1組まで除去
     */
    private function loadEnv(): void
    {
        $envFile = ROOT_PATH . '/.env';
        if (!is_file($envFile)) {
            return;
        }

        foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            if (!str_contains($trimmed, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $trimmed, 2);
            $key   = trim($key);
            $value = trim($value);

            // 両端のクォートを1組だけ剥がす
            if (strlen($value) >= 2) {
                $first = $value[0];
                $last  = $value[strlen($value) - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }

            $_ENV[$key]    = $value;
            $_SERVER[$key] = $value;
            putenv("$key=$value");
        }
    }

    /**
     * エラー・例外ハンドラを設定する。
     *
     * APP_ENV が production 以外:
     *   - 詳細を画面表示(開発・デバッグ用)
     * APP_ENV = production:
     *   - 画面には汎用 500 のみ表示
     *   - 詳細は storage/logs/error.log に記録
     */
    private function registerErrorHandlers(): void
    {
        error_reporting(E_ALL);
        $isProduction = ($_ENV['APP_ENV'] ?? 'local') === 'production';
        ini_set('display_errors', $isProduction ? '0' : '1');

        set_exception_handler(function (Throwable $e) use ($isProduction): void {
            $this->logError($e);

            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: text/html; charset=utf-8');
            }

            if ($isProduction) {
                echo '<h1>500 Internal Server Error</h1>'
                   . '<p>処理中にエラーが発生しました。しばらく後で再試行してください。</p>';
            } else {
                echo '<h1>Unhandled Exception</h1>'
                   . '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>';
            }
        });

        set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });
    }

    /**
     * エラー詳細をログに追記する(失敗しても処理は継続)。
     */
    private function logError(Throwable $e): void
    {
        $logDir = STORAGE_PATH . '/logs';
        if (!is_dir($logDir) && !@mkdir($logDir, 0775, true) && !is_dir($logDir)) {
            return;
        }
        $line = sprintf(
            "[%s] %s: %s in %s:%d\n%s\n\n",
            date('Y-m-d H:i:s'),
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString()
        );
        @file_put_contents($logDir . '/error.log', $line, FILE_APPEND | LOCK_EX);
    }

    /**
     * リクエスト処理を開始する。
     *
     * 1. Router を生成し config/routes.php からルート定義を流し込む
     * 2. リクエストの method / URI を抽出(POST + _method による override も解釈)
     * 3. Router::dispatch() に委譲
     */
    public function run(): void
    {
        // 全 HTML 応答に site.css を自動注入する出力バッファ。
        // JSON / PDF 等の <head> を持たない応答にはマッチしないため影響なし。
        ob_start(function (string $buffer): string {
            if (!str_contains($buffer, '</head>')) {
                return $buffer;
            }
            $link = '<link rel="stylesheet" href="/css/site.css"></head>';
            return preg_replace('#</head>#', $link, $buffer, 1) ?? $buffer;
        });

        $router = new Router();
        $register = require CONFIG_PATH . '/routes.php';
        $register($router);

        $router->dispatch($this->resolveMethod(), $this->resolveUri());
    }

    /**
     * HTTP メソッドを取得する。
     * HTML フォームは GET/POST しか送れないため、POST + _method=PUT/DELETE/PATCH を解釈する
     * (Laravel 等で一般的なパターン)。
     */
    private function resolveMethod(): string
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method === 'POST' && !empty($_POST['_method'])) {
            $override = strtoupper((string)$_POST['_method']);
            if (in_array($override, ['PUT', 'DELETE', 'PATCH'], true)) {
                $method = $override;
            }
        }
        return $method;
    }

    /**
     * リクエスト URI からクエリストリングを除いたパス部分を返す。
     * 例: '/admin/reservations/5?tab=items' → '/admin/reservations/5'
     */
    private function resolveUri(): string
    {
        $raw = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($raw, PHP_URL_PATH);
        return is_string($path) && $path !== '' ? $path : '/';
    }
}
