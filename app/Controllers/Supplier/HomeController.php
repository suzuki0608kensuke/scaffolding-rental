<?php
/**
 * Supplier / HomeController — 仕入先ポータル ダッシュボード
 *   GET /supplier
 */

declare(strict_types=1);

namespace App\Controllers\Supplier;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Models\InboundRecord;
use App\Models\Supplier;
use App\Models\SupplierInvoice;

class HomeController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('supplier');
        $sid = (int) Auth::supplierId();

        $supplier      = Supplier::findById($sid);
        $orderCounts   = InboundRecord::countByStatusForSupplier($sid);
        $invoiceCounts = SupplierInvoice::countByStatusForSupplier($sid);
        $recentOrders  = InboundRecord::findRecentBySupplier($sid, null, 5);
        $recentInvoices= SupplierInvoice::findRecentBySupplier($sid, null, 5);

        $this->view('supplier/home/index', [
            'supplier'       => $supplier,
            'orderCounts'    => $orderCounts,
            'invoiceCounts'  => $invoiceCounts,
            'recentOrders'   => $recentOrders,
            'recentInvoices' => $recentInvoices,
        ]);
    }
}
