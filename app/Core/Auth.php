<?php
/**
 * Auth — 認証・認可
 *
 * 設計方針: PD-2025-001 §2.2
 *   - ログイン状態の確認 / ロール制御 / ログイン・ログアウト処理
 *   - 全 Controller の先頭で requireRole() を呼び、URL 直叩きも遮断する
 */

declare(strict_types=1);

namespace App\Core;

class Auth
{
    public static function isLoggedIn(): bool
    {
        return Session::has('user');
    }

    /**
     * @return array{id:int, name:string, email:string, role:string, customer_id:?int, supplier_id:?int}|null
     */
    public static function getUser(): ?array
    {
        return Session::get('user');
    }

    /** 仕入先ロールでログインしている場合の suppliers.id。それ以外は null。 */
    public static function supplierId(): ?int
    {
        $u = self::getUser();
        if ($u === null || ($u['role'] ?? '') !== 'supplier') return null;
        $sid = $u['supplier_id'] ?? null;
        return $sid !== null ? (int) $sid : null;
    }

    /**
     * 未ログインならログインページへリダイレクトして終了する。
     * リダイレクト先省略時は URI から自動振り分け:
     *   /admin/...    → /admin/login
     *   /supplier/... → /supplier/login
     *   その他         → /login
     */
    public static function requireLogin(?string $redirect = null): void
    {
        if (self::isLoggedIn()) {
            return;
        }

        if ($redirect === null) {
            $uri = $_SERVER['REQUEST_URI'] ?? '/';
            if (str_starts_with($uri, '/admin')) {
                $redirect = '/admin/login';
            } elseif (str_starts_with($uri, '/supplier')) {
                $redirect = '/supplier/login';
            } else {
                $redirect = '/login';
            }
        }

        Session::flash('intended_url', $_SERVER['REQUEST_URI'] ?? '/');
        header('Location: ' . $redirect);
        exit;
    }

    /**
     * 指定ロール以外なら 403 を返して終了する。内部で requireLogin も実行。
     * @param string|string[] $roles 'customer' | 'staff' | 'admin'
     */
    public static function requireRole(string|array $roles): void
    {
        self::requireLogin();

        $user = self::getUser();
        $allowed = (array) $roles;

        if (!in_array($user['role'] ?? '', $allowed, true)) {
            http_response_code(403);
            require APP_PATH . '/Views/errors/403.php';
            exit;
        }
    }

    /**
     * ログイン成功時の処理。session_regenerate_id でセッション固定攻撃を防ぐ。
     * password_hash 列は念のため除去してから格納する。
     */
    public static function login(array $user): void
    {
        unset($user['password_hash']);
        Session::regenerate();
        Session::set('user', $user);
    }

    /** セッション破棄 → 指定 URL(既定 /login)へリダイレクト。 */
    public static function logout(string $redirect = '/login'): void
    {
        Session::destroy();
        header('Location: ' . $redirect);
        exit;
    }
}
