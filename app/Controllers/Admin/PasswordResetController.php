<?php
/**
 * Admin / PasswordResetController — 仕入先からのパスワードリセット申請を管理
 *
 *   GET  /admin/password-resets              一覧(pending を上に)
 *   POST /admin/password-resets/{id}/fulfill 新パスワード発行 → 仕入先へ電話/メール連絡
 *   POST /admin/password-resets/{id}/cancel  申請を取消(誤申請等)
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Services\LogService;

class PasswordResetController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['staff', 'admin']);
        // ページ表示時に 24h 超過の pending を expired へ自動遷移
        PasswordResetRequest::expireOld();

        $status = (string) Request::get('status', 'pending');
        $valid = ['pending', 'fulfilled', 'cancelled', 'expired', ''];
        if (!in_array($status, $valid, true)) $status = 'pending';

        $this->view('admin/password_resets/index', [
            'requests'    => PasswordResetRequest::findRecent($status !== '' ? $status : null, 200),
            'status'      => $status,
            'newPassword' => Session::getFlash('new_password'),
            'success'     => Session::getFlash('success'),
            'error'       => Session::getFlash('error'),
        ]);
    }

    /** POST /admin/password-resets/{id}/fulfill */
    public function fulfill(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();

        $req = PasswordResetRequest::findById($id);
        if ($req === null) {
            Session::flash('error', '対象の申請が見つかりません。');
            $this->redirect('/admin/password-resets');
        }
        if ($req['status'] !== 'pending') {
            Session::flash('error', '対応可能な申請ではありません(現状: ' . $req['status'] . ')。');
            $this->redirect('/admin/password-resets');
        }
        if (empty($req['user_id'])) {
            Session::flash('error', 'この申請にはマッチするユーザーが存在しません。仕入先マスタからユーザーをまず作成してください。');
            $this->redirect('/admin/password-resets');
        }

        $user = User::findById((int) $req['user_id']);
        if ($user === null) {
            Session::flash('error', '対象ユーザーが既に削除されています。');
            $this->redirect('/admin/password-resets');
        }

        $newPw = self::randomPassword(12);
        User::resetPassword((int) $user['id'], $newPw);
        // 念のため有効化
        User::setActive((int) $user['id'], true);

        $note = trim((string) Request::post('note', ''));
        PasswordResetRequest::markFulfilled($id, (int) Auth::getUser()['id'], $note !== '' ? $note : null);

        (new LogService())->record('password_reset.fulfill', 'password_reset_requests', $id, $req,
            ['user_id' => (int) $user['id']]);

        Session::flash('success', "「{$user['email']}」のパスワードを再発行しました。下記を仕入先にお伝えください。");
        Session::flash('new_password', ['email' => $user['email'], 'password' => $newPw]);
        $this->redirect('/admin/password-resets');
    }

    /** POST /admin/password-resets/{id}/cancel */
    public function cancel(int $id): void
    {
        Auth::requireRole(['staff', 'admin']);
        $this->verifyCsrf();

        $req = PasswordResetRequest::findById($id);
        if ($req === null) {
            Session::flash('error', '対象の申請が見つかりません。');
            $this->redirect('/admin/password-resets');
        }
        if ($req['status'] !== 'pending') {
            Session::flash('error', '対応可能な申請ではありません。');
            $this->redirect('/admin/password-resets');
        }
        $note = trim((string) Request::post('note', ''));
        PasswordResetRequest::markCancelled($id, (int) Auth::getUser()['id'], $note !== '' ? $note : null);
        (new LogService())->record('password_reset.cancel', 'password_reset_requests', $id, $req, null);
        Session::flash('success', '申請を取消しました。');
        $this->redirect('/admin/password-resets');
    }

    private static function randomPassword(int $len): string
    {
        $alphabet = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $max = strlen($alphabet) - 1;
        $out = '';
        for ($i = 0; $i < $len; $i++) $out .= $alphabet[random_int(0, $max)];
        return $out;
    }
}
