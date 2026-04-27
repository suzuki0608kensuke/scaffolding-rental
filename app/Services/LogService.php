<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Request;
use App\Models\OperationLog;

/**
 * LogService — operation_logs への書き込みエントリ
 *
 * 使用例:
 *   $log = new LogService();
 *   $log->record('reservation.approve', 'reservations', $id, before: $before, after: $after);
 */
class LogService
{
    public function record(
        string $action,
        ?string $targetTable = null,
        ?int $targetId = null,
        ?array $before = null,
        ?array $after = null
    ): void {
        $user = Auth::isLoggedIn() ? Auth::getUser() : null;
        OperationLog::insert(
            $user !== null ? (int) $user['id'] : null,
            $action,
            $targetTable,
            $targetId,
            $before,
            $after,
            Request::ip()
        );
    }
}
