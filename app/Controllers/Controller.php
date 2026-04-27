<?php
/**
 * Controller — 基底クラス
 *
 * 全 Controller がこのクラスを継承し、view / redirect / json / verifyCsrf を共通利用する。
 * ビジネスロジックはここに書かない(Service へ集約。設計 §1.1)。
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Session;

abstract class Controller
{
    /**
     * View ファイルをレンダリングして出力する。
     *
     * @param string      $path   'customer/auth/login' のような相対パス(.php は付けない)
     * @param array       $data   View 内で参照する変数(キー名がそのまま変数名になる)
     * @param string|null $layout 'customer' / 'admin' のレイアウト名。null なら直出力
     */
    protected function view(string $path, array $data = [], ?string $layout = null): void
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require VIEW_PATH . '/' . $path . '.php';
        $content = ob_get_clean();

        if ($layout !== null) {
            require VIEW_PATH . '/layouts/' . $layout . '.php';
            return;
        }
        echo $content;
    }

    /** 別 URL へリダイレクトして処理を終了する。 */
    protected function redirect(string $url, int $status = 302): never
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Location: ' . $url);
        }
        exit;
    }

    /** Referer または fallback へリダイレクト。 */
    protected function back(string $fallback = '/'): never
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? $fallback;
        $this->redirect(is_string($referer) ? $referer : $fallback);
    }

    /** JSON レスポンスを返して終了する(Ajax API 用)。 */
    protected function json(mixed $data, int $status = 200): never
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /** Ajax 用の構造化エラーレスポンス。 */
    protected function jsonError(string $message, int $status = 400): never
    {
        $this->json(['success' => false, 'message' => $message], $status);
    }

    /**
     * POST フォームの CSRF トークンを検証する。
     * 失敗時は 403 を返して終了する(設計 §5.2)。
     */
    protected function verifyCsrf(): void
    {
        $token = Request::post('csrf_token');
        if (!Session::verifyCsrfToken(is_string($token) ? $token : null)) {
            http_response_code(403);
            require APP_PATH . '/Views/errors/403.php';
            exit;
        }
    }
}
