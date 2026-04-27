<?php
/**
 * Supplier / AuthController — 仕入先ポータルのログイン・ログアウト
 *
 *   GET  /supplier/login   ログインフォーム
 *   POST /supplier/login   認証(role=supplier かつ supplier_id 必須)
 *   POST /supplier/logout  セッション破棄 → /supplier/login
 */

declare(strict_types=1);

namespace App\Controllers\Supplier;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Models\PasswordResetRequest;
use App\Models\User;

class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::isLoggedIn() && (Auth::getUser()['role'] ?? '') === 'supplier') {
            $this->redirect('/supplier');
        }
        $this->view('supplier/auth/login', [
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
        if (($user['role'] ?? '') !== 'supplier' || empty($user['supplier_id'])) {
            $this->loginError('仕入先ポータルへのログイン権限がありません。', $email);
        }

        User::updateLastLogin((int) $user['id']);
        Auth::login($user);

        $intended = Session::getFlash('intended_url', '/supplier');
        $this->redirect(is_string($intended) && $intended !== '' ? $intended : '/supplier');
    }

    public function logout(): void
    {
        $this->verifyCsrf();
        Auth::logout('/supplier/login');
    }

    /** GET /supplier/forgot-password — パスワード再発行申請フォーム */
    public function showForgot(): void
    {
        $this->view('supplier/auth/forgot', [
            'error'   => Session::getFlash('error'),
            'success' => Session::getFlash('success'),
            'email'   => (string) Session::getFlash('email', ''),
        ]);
    }

    /** POST /supplier/forgot-password — 申請を受付 */
    public function submitForgot(): void
    {
        $this->verifyCsrf();
        $email   = trim((string) Request::post('email', ''));
        $message = trim((string) Request::post('message', ''));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', '正しいメールアドレスを入力してください。');
            Session::flash('email', $email);
            $this->redirect('/supplier/forgot-password');
        }

        // 連打抑制(同一メール 5 分)
        if (PasswordResetRequest::hasRecentPending($email, 5)) {
            // セキュリティ上は成功と同じ画面に倒す
            Session::flash('success', 'パスワード再発行のご依頼を受け付けました。担当者からご連絡いたします。');
            $this->redirect('/supplier/forgot-password');
        }

        // メールから user/supplier を解決(存在しなくても申請は受け付ける = 列挙攻撃防止)
        $user = User::findByEmail($email);
        $userId = $user !== null ? (int) $user['id'] : null;
        $supplierId = ($user !== null && ($user['role'] ?? '') === 'supplier' && !empty($user['supplier_id']))
            ? (int) $user['supplier_id'] : null;

        PasswordResetRequest::create(
            $email,
            $userId,
            $supplierId,
            $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            $message !== '' ? $message : null
        );

        Session::flash('success', 'パスワード再発行のご依頼を受け付けました。担当者からご連絡いたします(通常 1営業日以内)。');
        $this->redirect('/supplier/forgot-password');
    }

    private function loginError(string $message, string $email): never
    {
        Session::flash('error', $message);
        Session::flash('email', $email);
        $this->redirect('/supplier/login');
    }
}
