<?php
/**
 * Admin / AuthController — 管理画面のログイン・ログアウト
 *
 * 役割: 画面 A-01 (BD-2025-001 §5.2)
 *   - GET  /admin/login   ログインフォーム表示
 *   - POST /admin/login   認証処理(role IN staff,admin のみ通す)
 *   - POST /admin/logout  セッション破棄
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Models\User;

class AuthController extends Controller
{
    private const ALLOWED_ROLES = ['staff', 'admin'];

    public function showLogin(): void
    {
        if (Auth::isLoggedIn() && in_array(Auth::getUser()['role'] ?? '', self::ALLOWED_ROLES, true)) {
            $this->redirect('/admin');
        }

        $this->view('admin/auth/login', [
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

        if (!in_array($user['role'] ?? '', self::ALLOWED_ROLES, true)) {
            $this->loginError('管理画面へのログイン権限がありません。', $email);
        }

        User::updateLastLogin((int) $user['id']);
        Auth::login($user);

        $intended = Session::getFlash('intended_url', '/admin');
        $this->redirect(is_string($intended) && $intended !== '' ? $intended : '/admin');
    }

    public function logout(): void
    {
        $this->verifyCsrf();
        Auth::logout('/admin/login');
    }

    private function loginError(string $message, string $email): never
    {
        Session::flash('error', $message);
        Session::flash('email', $email);
        $this->redirect('/admin/login');
    }
}
