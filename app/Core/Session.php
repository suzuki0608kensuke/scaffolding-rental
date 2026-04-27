<?php
/**
 * Session — セッション管理
 *
 * 役割(設計方針: PD-2025-001 §1.2, §5.1〜5.2 / DB-2025-001 sessions テーブル):
 *   - PHP セッションを DB(`sessions` テーブル)に保存するカスタムハンドラを登録
 *   - get/set/has/delete/regenerate/destroy など基本操作
 *   - CSRF トークンの発行・検証(hash_equals でタイミング攻撃対策)
 *   - フラッシュメッセージ(リダイレクト後 1 回のみ取得できる一時値)
 *
 * 起動はレイジー: 最初の get/set 等で session_start を行う(/healthcheck 等で
 * 不要な DB 書き込みを避けるため)。
 */

declare(strict_types=1);

namespace App\Core;

use SessionHandlerInterface;

class Session
{
    private static bool $started = false;

    public static function get(string $key, mixed $default = null): mixed
    {
        self::ensureStarted();
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        self::ensureStarted();
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        self::ensureStarted();
        return isset($_SESSION[$key]);
    }

    public static function delete(string $key): void
    {
        self::ensureStarted();
        unset($_SESSION[$key]);
    }

    /** ログイン成功時にセッション ID を再生成する(セッション固定攻撃対策)。 */
    public static function regenerate(): void
    {
        self::ensureStarted();
        session_regenerate_id(true);
    }

    /** セッションを完全に破棄する(ログアウト処理から呼ぶ)。 */
    public static function destroy(): void
    {
        self::ensureStarted();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
        self::$started = false;
    }

    // -----------------------------------------------------------------
    // CSRF トークン
    // -----------------------------------------------------------------

    /** 現在のセッションの CSRF トークン。未生成なら新規発行。 */
    public static function getCsrfToken(): string
    {
        self::ensureStarted();
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    /** トークン検証。hash_equals でタイミング攻撃を防ぐ。 */
    public static function verifyCsrfToken(?string $token): bool
    {
        return $token !== null && hash_equals(self::getCsrfToken(), $token);
    }

    // -----------------------------------------------------------------
    // フラッシュメッセージ(次のリクエストで 1 回だけ取り出せる値)
    // -----------------------------------------------------------------

    public static function flash(string $key, mixed $value): void
    {
        self::ensureStarted();
        $_SESSION['_flash'][$key] = $value;
    }

    public static function getFlash(string $key, mixed $default = null): mixed
    {
        self::ensureStarted();
        $value = $_SESSION['_flash'][$key] ?? $default;
        unset($_SESSION['_flash'][$key]);
        return $value;
    }

    // -----------------------------------------------------------------
    // 内部: セッション起動・DB ハンドラ登録
    // -----------------------------------------------------------------

    private static function ensureStarted(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }
        self::configure();
        self::registerHandler();
        session_start();
        self::$started = true;
    }

    private static function configure(): void
    {
        ini_set('session.use_only_cookies', '1');     // URL ベースの sid を禁止
        ini_set('session.use_strict_mode', '1');      // 不正な sid をサーバ側で拒否
        ini_set('session.cookie_httponly', '1');      // JS から Cookie 参照不可
        ini_set('session.cookie_samesite', 'Lax');    // CSRF 防御の追加層
        // HTTPS 環境では cookie_secure=1 にしたいが、ローカル Docker(HTTP)では不可。
        // 本番デプロイ時に APP_ENV=production で切替える想定。
        if (($_ENV['APP_ENV'] ?? 'local') === 'production') {
            ini_set('session.cookie_secure', '1');
        }
    }

    private static function registerHandler(): void
    {
        $handler = new class implements SessionHandlerInterface {
            public function open(string $path, string $name): bool
            {
                return true;
            }

            public function close(): bool
            {
                return true;
            }

            public function read(string $id): string
            {
                $row = Database::getInstance()->fetch(
                    'SELECT data FROM sessions WHERE id = ? AND expires_at > NOW()',
                    [$id]
                );
                return $row ? (string) $row['data'] : '';
            }

            public function write(string $id, string $data): bool
            {
                $lifetime  = (int) (ini_get('session.gc_maxlifetime') ?: 1440);
                $expiresAt = date('Y-m-d H:i:s', time() + $lifetime);
                $userId    = $_SESSION['user']['id'] ?? null;
                $ip        = $_SERVER['REMOTE_ADDR'] ?? null;

                Database::getInstance()->execute(
                    'INSERT INTO sessions (id, user_id, data, ip_address, expires_at)
                     VALUES (?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE
                        user_id    = VALUES(user_id),
                        data       = VALUES(data),
                        ip_address = VALUES(ip_address),
                        expires_at = VALUES(expires_at)',
                    [$id, $userId, $data, $ip, $expiresAt]
                );
                return true;
            }

            public function destroy(string $id): bool
            {
                Database::getInstance()->execute(
                    'DELETE FROM sessions WHERE id = ?',
                    [$id]
                );
                return true;
            }

            public function gc(int $maxLifetime): int|false
            {
                $stmt = Database::getInstance()->query(
                    'DELETE FROM sessions WHERE expires_at < NOW()'
                );
                return $stmt->rowCount();
            }
        };

        session_set_save_handler($handler, true);
    }
}
