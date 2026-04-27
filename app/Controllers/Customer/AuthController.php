<?php
/**
 * Customer / AuthController — 顧客ポータルのログイン・ログアウト
 *
 * 役割: 画面 C-01 (BD-2025-001 §5.1)
 *   - GET  /login   ログインフォーム表示
 *   - POST /login   認証処理
 *   - POST /logout  セッション破棄
 *
 * セキュリティ:
 *   - CSRF: 全 POST で verifyCsrf()
 *   - 認証エラーメッセージは「メールor PW が正しくない」に統一(ユーザー存在の漏洩を防ぐ)
 *   - ログイン成功で session_regenerate_id(Auth::login 内)
 *   - ロールが customer 以外なら拒否
 */

declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Models\User;

class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::isLoggedIn() && (Auth::getUser()['role'] ?? '') === 'customer') {
            $this->redirect('/');
        }

        $this->view('customer/auth/login', [
            'error' => Session::getFlash('error'),
            'email' => (string) Session::getFlash('email', ''),
        ]);
    }

    public function login(): void
    {
        $this->verifyCsrf();

        $email    = (string) Request::post('email', '');
        $password = (string) Request::post('password', '');

        if ($email === '' || $password === '') {
            $this->loginError('メールアドレスとパスワードを入力してください。', $email);
        }

        $user = User::findByEmail($email);
        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            $this->loginError('メールアドレスまたはパスワードが正しくありません。', $email);
        }

        if (($user['role'] ?? '') !== 'customer') {
            $this->loginError('管理者の方は管理画面ログインをご利用ください。', $email);
        }

        User::updateLastLogin((int) $user['id']);
        Auth::login($user);

        $intended = Session::getFlash('intended_url', '/');
        $this->redirect(is_string($intended) && $intended !== '' ? $intended : '/');
    }

    public function logout(): void
    {
        $this->verifyCsrf();
        Auth::logout('/login');
    }

    /** flash にエラー/入力値を載せて /login へリダイレクト。 */
    private function loginError(string $message, string $email): never
    {
        Session::flash('error', $message);
        Session::flash('email', $email);
        $this->redirect('/login');
    }
}
