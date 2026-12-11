<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\RestockOrder;
use App\Models\SerialNumber;
use App\Models\Supplier;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $totalProducts = Product::count();
        $totalSuppliers = Supplier::count();
        $lowStockCount = Product::lowStock()->count();

        $pendingRestocks = RestockOrder::where('status', RestockOrder::STATUS_PENDING)->count();
        $pendingShipmentOrders = Order::where('order_status', Order::STATUS_READY_TO_SHIP)->count();
        $techQueueOrders = Order::whereIn('order_status', [
            Order::STATUS_PAID,
            Order::STATUS_ASSEMBLING,
            Order::STATUS_TESTING,
        ])->count();

        $openTickets = ($user->isAdmin() || $user->isTech())
            ? DB::table('support_tickets')
                ->whereIn('status', ['Open', 'Diagnosing', 'WaitingForParts'])
                ->count()
            : 0;

        $totalRevenue = null;
        $inventoryValuation = null;
        $procurementOutflow = null;

        if ($user->canViewFinancials()) {
            $totalRevenue = (float) Order::where('order_status', '!=', Order::STATUS_CANCELLED)
                ->sum('total_selling_amount');

            $inventoryValuation = (float) SerialNumber::where('status', SerialNumber::STATUS_IN_STOCK)
                ->sum('batch_cost');

            $procurementOutflow = (float) RestockOrder::where('status', RestockOrder::STATUS_COMPLETED)
                ->sum('total_amount');
        }

        return view('erp.dashboard', compact(
            'user',
            'totalProducts',
            'totalSuppliers',
            'lowStockCount',
            'pendingRestocks',
            'pendingShipmentOrders',
            'techQueueOrders',
            'openTickets',
            'totalRevenue',
            'inventoryValuation',
            'procurementOutflow'
        ));
    }
}
