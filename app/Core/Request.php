<?php
/**
 * Request — HTTP リクエスト入力の安全な取得
 *
 * 設計方針: PD-2025-001 §1.2
 *   - $_GET / $_POST / $_FILES / php://input への直接アクセスを集約
 *   - 文字列値は自動 trim(全角空白は対象外。必要なら Service 側で個別処理)
 *
 * 使用例:
 *   $start = Request::get('start');                  // GET ?start=...
 *   $token = Request::post('csrf_token');            // POST フォーム値
 *   $body  = Request::json();                        // Ajax JSON ボディを連想配列に
 *   if (Request::isMethod('POST')) { ... }
 *
 * 出力エスケープは View の責務(htmlspecialchars)。本クラスでは行わない。
 */

declare(strict_types=1);

namespace App\Core;

class Request
{
    /** GET パラメータを取得。 */
    public static function get(string $key, mixed $default = null): mixed
    {
        return self::clean($_GET[$key] ?? $default);
    }

    /** POST パラメータを取得。 */
    public static function post(string $key, mixed $default = null): mixed
    {
        return self::clean($_POST[$key] ?? $default);
    }

    /** POST → GET の順で探して返す。フォームと URL パラメータを区別しない場面用。 */
    public static function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $_POST)) {
            return self::clean($_POST[$key]);
        }
        if (array_key_exists($key, $_GET)) {
            return self::clean($_GET[$key]);
        }
        return $default;
    }

    /** GET と POST をマージした全入力(POST が GET を上書き)。 */
    public static function all(): array
    {
        return self::cleanArray(array_merge($_GET, $_POST));
    }

    /** $_FILES 配列の指定キー。アップロード未指定なら null。 */
    public static function file(string $key): ?array
    {
        return $_FILES[$key] ?? null;
    }

    /**
     * Ajax 等の JSON リクエストボディを連想配列で返す。
     * Content-Type に関わらず php://input を読み JSON として解釈する。
     */
    public static function json(): array
    {
        $body = file_get_contents('php://input');
        if ($body === false || $body === '') {
            return [];
        }
        $data = json_decode($body, true);
        return is_array($data) ? $data : [];
    }

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function isMethod(string $method): bool
    {
        return self::method() === strtoupper($method);
    }

    /** XMLHttpRequest からのリクエストか(jQuery / fetch+ヘッダ送信時)。 */
    public static function isAjax(): bool
    {
        return strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
    }

    /** クライアント IP(operation_logs / sessions に記録する用途)。 */
    public static function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /** クエリストリングを除いたリクエストパス。 */
    public static function uri(): string
    {
        $raw = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($raw, PHP_URL_PATH);
        return is_string($path) && $path !== '' ? $path : '/';
    }

    /** User-Agent 文字列。なければ空文字。 */
    public static function userAgent(): string
    {
        return (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    }

    // -----------------------------------------------------------------
    // 内部: 値クリーニング(文字列の前後空白だけ除去。型は変えない)
    // -----------------------------------------------------------------

    private static function clean(mixed $value): mixed
    {
        if (is_string($value)) {
            return trim($value);
        }
        if (is_array($value)) {
            return self::cleanArray($value);
        }
        return $value;
    }

    private static function cleanArray(array $arr): array
    {
        return array_map([self::class, 'clean'], $arr);
    }
}
