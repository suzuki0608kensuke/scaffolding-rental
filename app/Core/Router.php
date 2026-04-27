<?php
/**
 * Router — URL ルーティング
 *
 * 役割(設計方針: PD-2025-001 §1.2):
 *   - URL と HTTP メソッドから Controller@action または callable を決定する
 *   - {param} 形式の URL パラメータをハンドラに渡す
 *   - マッチするルートが無ければ 404 を返す
 *
 * 使用例(config/routes.php):
 *   $r->get('/login',                       'Customer\AuthController@showLogin');
 *   $r->post('/login',                      'Customer\AuthController@login');
 *   $r->get('/reservations/{id}',           'Customer\ReservationController@show');
 *   $r->post('/admin/reservations/{id}/approve', 'Admin\ReservationController@approve');
 *   $r->get('/healthcheck', function (): void { echo 'OK'; });
 *
 * ハンドラ表記:
 *   - 'Customer\AuthController@showLogin' → App\Controllers\Customer\AuthController を
 *     new し、showLogin($id, ...) を呼ぶ
 *   - クロージャ等 callable はそのまま invoke
 *
 * メソッドオーバーライド:
 *   HTML フォームは GET/POST のみ送れるため、POST + _method=PUT/DELETE/PATCH を解釈する
 *   (App::run() 側で実施)。
 */

declare(strict_types=1);

namespace App\Core;

use Throwable;

class Router
{
    /** @var array<int, array{method: string, regex: string, names: string[], handler: string|callable}> */
    private array $routes = [];

    public function get(string $path, string|callable $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, string|callable $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function put(string $path, string|callable $handler): void
    {
        $this->add('PUT', $path, $handler);
    }

    public function delete(string $path, string|callable $handler): void
    {
        $this->add('DELETE', $path, $handler);
    }

    public function patch(string $path, string|callable $handler): void
    {
        $this->add('PATCH', $path, $handler);
    }

    /**
     * 指定された method/uri に合うルートを探して実行する。
     * 該当なしなら 404 ページを返す。
     */
    public function dispatch(string $method, string $uri): void
    {
        $method = strtoupper($method);
        $uri = $this->normalizeUri($uri);

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['regex'], $uri, $matches) !== 1) {
                continue;
            }
            // $matches[0] はマッチ全体、[1..] が ([^/]+) の捕獲群
            $params = array_slice($matches, 1);
            // URL デコード(例: %20 → 半角スペース)
            $params = array_map(rawurldecode(...), $params);
            $this->invoke($route['handler'], $params);
            return;
        }

        $this->renderNotFound($method, $uri);
    }

    private function add(string $method, string $path, string|callable $handler): void
    {
        $compiled = $this->compile($path);
        $this->routes[] = [
            'method'  => $method,
            'regex'   => $compiled['regex'],
            'names'   => $compiled['names'],
            'handler' => $handler,
        ];
    }

    /**
     * '/reservations/{id}' のような URL パターンを
     * 正規表現と {name} の出現順リストに変換する。
     *
     * @return array{regex: string, names: string[]}
     */
    private function compile(string $path): array
    {
        $names = [];
        // {name} を一旦プレースホルダに置換しつつ名前を収集
        $sentinel = "\x00PARAM\x00";
        $tokenized = preg_replace_callback(
            '#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#',
            function (array $m) use (&$names, $sentinel): string {
                $names[] = $m[1];
                return $sentinel;
            },
            $path
        ) ?? $path;

        // 残りのリテラル部を preg_quote、その後プレースホルダを捕獲群へ
        $parts = explode($sentinel, $tokenized);
        $quoted = array_map(static fn(string $p): string => preg_quote($p, '#'), $parts);
        $regex = '#^' . implode('([^/]+)', $quoted) . '$#';

        return ['regex' => $regex, 'names' => $names];
    }

    /** ハンドラを呼び出す。文字列 'Class@method' は new して実行、callable は invoke。 */
    private function invoke(string|callable $handler, array $params): void
    {
        if (is_callable($handler)) {
            $reflection = is_array($handler)
                ? new \ReflectionMethod($handler[0], $handler[1])
                : new \ReflectionFunction($handler);
            $handler(...$this->castParams($reflection, $params));
            return;
        }

        if (!str_contains($handler, '@')) {
            throw new \RuntimeException("ルートハンドラの形式が不正です: {$handler}");
        }

        [$class, $method] = explode('@', $handler, 2);
        $class = str_replace('/', '\\', $class);
        if (!str_starts_with($class, 'App\\')) {
            $class = 'App\\Controllers\\' . $class;
        }

        if (!class_exists($class)) {
            throw new \RuntimeException("コントローラが見つかりません: {$class}");
        }
        $instance = new $class();
        if (!method_exists($instance, $method)) {
            throw new \RuntimeException("アクションが見つかりません: {$class}::{$method}");
        }
        $instance->{$method}(...$this->castParams(new \ReflectionMethod($instance, $method), $params));
    }

    /**
     * URL パラメータ(常に string)を、メソッド宣言の型に合わせてキャストする。
     * 例: '/reservations/{id}' で id を int 型として宣言しているなら (int) にキャスト。
     */
    private function castParams(\ReflectionFunctionAbstract $ref, array $params): array
    {
        $expected = $ref->getParameters();
        foreach ($params as $i => $value) {
            if (!isset($expected[$i])) {
                continue;
            }
            $type = $expected[$i]->getType();
            if (!$type instanceof \ReflectionNamedType) {
                continue;
            }
            $params[$i] = match ($type->getName()) {
                'int'   => (int) $value,
                'float' => (float) $value,
                'bool'  => filter_var($value, FILTER_VALIDATE_BOOLEAN),
                default => (string) $value, // string 等はそのまま
            };
        }
        return $params;
    }

    /** 末尾スラッシュを正規化(ルート '/' は除く)。 */
    private function normalizeUri(string $uri): string
    {
        if ($uri === '' || $uri === '/') {
            return '/';
        }
        return rtrim($uri, '/');
    }

    private function renderNotFound(string $method, string $uri): void
    {
        if (!headers_sent()) {
            http_response_code(404);
            header('Content-Type: text/html; charset=utf-8');
        }
        $safeUri = htmlspecialchars($uri, ENT_QUOTES, 'UTF-8');
        $safeMethod = htmlspecialchars($method, ENT_QUOTES, 'UTF-8');
        echo <<<HTML
<!DOCTYPE html>
<html lang="ja"><head><meta charset="UTF-8"><title>404 Not Found</title>
<style>body{font-family:"Noto Sans JP",sans-serif;max-width:640px;margin:80px auto;padding:0 16px;color:#1f2937}h1{color:#DC2626}code{background:#f3f4f6;padding:2px 6px;border-radius:4px}</style>
</head><body>
<h1>404 Not Found</h1>
<p>該当するページが見つかりません: <code>{$safeMethod} {$safeUri}</code></p>
</body></html>
HTML;
    }
}
