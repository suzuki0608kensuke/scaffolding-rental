<?php
/**
 * Customer / HomeController — 顧客ポータルのトップページ(C-03 相当)
 *
 *   GET /  未ログインなら案内ページ、顧客ログイン中ならダッシュボード
 */

declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Models\Reservation;

class HomeController extends Controller
{
    public function index(): void
    {
        $user = Auth::isLoggedIn() ? Auth::getUser() : null;

        // 未ログインまたは顧客以外 → ゲスト向けランディング
        if ($user === null || ($user['role'] ?? '') !== 'customer') {
            $this->view('customer/home/guest', [
                'pageTitle' => 'ホーム',
                'dbStatus'  => $this->probeDatabase(),
                'isDev'     => ($_ENV['APP_ENV'] ?? 'local') !== 'production',
            ], 'customer');
            return;
        }

        // ログイン済み顧客 → ダッシュボード
        $customerId = (int) $user['customer_id'];
        $stats = [
            'pending'  => $this->countReservations($customerId, 'pending'),
            'approved' => $this->countReservations($customerId, 'approved'),
            'lending'  => $this->countReservations($customerId, 'lending'),
            'all'      => $this->countReservations($customerId, null),
        ];
        $recent = array_slice(Reservation::findByCustomer($customerId), 0, 5);

        $this->view('customer/home/dashboard', [
            'pageTitle' => 'ホーム',
            'activeNav' => 'home',
            'user'      => $user,
            'stats'     => $stats,
            'recent'    => $recent,
        ], 'customer');
    }

    private function countReservations(int $customerId, ?string $status): int
    {
        $sql = 'SELECT COUNT(*) AS c FROM reservations WHERE customer_id = ?';
        $params = [$customerId];
        if ($status !== null) {
            $sql .= ' AND status = ?';
            $params[] = $status;
        }
        $row = Database::getInstance()->fetch($sql, $params);
        return (int) ($row['c'] ?? 0);
    }

    private function probeDatabase(): array
    {
        try {
            $row = Database::getInstance()->fetch('SELECT VERSION() AS v');
            return ['ok' => true, 'version' => (string) ($row['v'] ?? ''), 'error' => ''];
        } catch (\Throwable $e) {
            return ['ok' => false, 'version' => '', 'error' => $e->getMessage()];
        }
    }
}
