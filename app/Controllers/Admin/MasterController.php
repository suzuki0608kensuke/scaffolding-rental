<?php
/**
 * Admin / MasterController — マスタ管理ハブ画面
 *
 *   GET /admin/masters
 *
 * 目的:
 *   - 部材マスタ / 仕入先マスタ / 自社マスタ を 1 つの入口に集約し
 *     リテラシーの低いユーザーが誤って触らないよう注意喚起と説明を表示する
 *   - 各マスタは独立した編集権限が必要(取扱注意 ⚠️)
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;

class MasterController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['staff', 'admin']);
        $db = Database::getInstance();

        // 件数を取得して各マスタカードに表示
        $matCount      = (int) ($db->fetch('SELECT COUNT(*) AS c FROM materials WHERE is_active=1')['c']      ?? 0);
        $matInactive   = (int) ($db->fetch('SELECT COUNT(*) AS c FROM materials WHERE is_active=0')['c']      ?? 0);
        $supCount      = (int) ($db->fetch('SELECT COUNT(*) AS c FROM suppliers WHERE is_active=1')['c']     ?? 0);
        $supInactive   = (int) ($db->fetch('SELECT COUNT(*) AS c FROM suppliers WHERE is_active=0')['c']    ?? 0);
        $custCount     = (int) ($db->fetch('SELECT COUNT(*) AS c FROM customers WHERE is_active=1')['c']    ?? 0);
        $custInactive  = (int) ($db->fetch('SELECT COUNT(*) AS c FROM customers WHERE is_active=0')['c']   ?? 0);
        $companySet    = (int) ($db->fetch('SELECT COUNT(*) AS c FROM company_settings')['c']                ?? 0);

        $this->view('admin/masters/index', [
            'matCount'     => $matCount,
            'matInactive'  => $matInactive,
            'supCount'     => $supCount,
            'supInactive'  => $supInactive,
            'custCount'    => $custCount,
            'custInactive' => $custInactive,
            'companySet'   => $companySet,
        ]);
    }
}
