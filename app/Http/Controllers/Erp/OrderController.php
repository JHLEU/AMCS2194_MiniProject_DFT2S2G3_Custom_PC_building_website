<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkoutService
    ) {}

    /**
     * Determine which order statuses a given staff user can view (including read-only history).
     *
     * @return list<string>
     */
    private function visibleStatusesFor(User $user): array
    {
        if ($user->isAdmin()) {
            return Order::STATUSES;
        }

        if ($user->isWarehouse()) {
            return [
                Order::STATUS_READY_TO_SHIP,
                Order::STATUS_SHIPPED,
                Order::STATUS_COMPLETED,
                Order::STATUS_CANCELLED,
            ];
        }

        if ($user->isTech()) {
            return [
                Order::STATUS_PAID,
                Order::STATUS_ASSEMBLING,
                Order::STATUS_TESTING,
                Order::STATUS_READY_TO_SHIP,
                Order::STATUS_SHIPPED,
                Order::STATUS_COMPLETED,
                Order::STATUS_CANCELLED,
            ];
        }

        return [];
    }

    /**
     * Determine which order statuses a given staff user can actively modify.
     *
     * @return list<string>
     */
    private function actionableStatusesFor(User $user): array
    {
        if ($user->isAdmin()) {
            return Order::STATUSES;
        }

        if ($user->isWarehouse()) {
            return [Order::STATUS_READY_TO_SHIP];
        }

        if ($user->isTech()) {
            return [
                Order::STATUS_PAID,
                Order::STATUS_ASSEMBLING,
                Order::STATUS_TESTING,
            ];
        }

        return [];
    }

    /**
     * Orders Queue & Operations overview.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $visibleStatuses = $this->visibleStatusesFor($user);
        $actionableStatuses = $this->actionableStatusesFor($user);

        $status = $request->query('status');
        if ($status && ! in_array($status, $visibleStatuses, true)) {
            $status = null;
        }
        $search = $request->query('search');

        $query = Order::whereIn('order_status', $visibleStatuses)
            ->filter($status, $search)
            ->with(['items.product', 'payment']);

        if (! $user->isAdmin() && ! empty($actionableStatuses)) {
            $placeholders = implode(',', array_fill(0, count($actionableStatuses), '?'));
            $query->orderByRaw("CASE WHEN order_status IN ({$placeholders}) THEN 0 ELSE 1 END", $actionableStatuses);
        }

        $orders = $query->latest()
            ->paginate(15)
            ->withQueryString();

        $metrics = [
            'total'         => Order::whereIn('order_status', $visibleStatuses)->count(),
            'paid'          => Order::where('order_status', Order::STATUS_PAID)->count(),
            'assembling'    => Order::where('order_status', Order::STATUS_ASSEMBLING)->count(),
            'testing'       => Order::where('order_status', Order::STATUS_TESTING)->count(),
            'ready_to_ship' => Order::where('order_status', Order::STATUS_READY_TO_SHIP)->count(),
            'shipped'       => Order::where('order_status', Order::STATUS_SHIPPED)->count(),
            'completed'     => Order::where('order_status', Order::STATUS_COMPLETED)->count(),
        ];

        if ($user->canViewFinancials()) {
            $metrics['revenue'] = (float) Order::where('order_status', '!=', Order::STATUS_CANCELLED)
                ->sum('total_selling_amount');
        }

        return view('erp.orders.index', [
            'orders'             => $orders,
            'metrics'            => $metrics,
            'visibleStatuses'    => $visibleStatuses,
            'actionableStatuses' => $actionableStatuses,
            'status'             => $status,
            'search'             => $search,
        ]);
    }

    /**
     * Order detail view with assigned serial numbers & lifecycle actions.
     */
    public function show(Order $order): View
    {
        $user = Auth::user();
        abort_unless(in_array($order->order_status, $this->visibleStatusesFor($user), true), 403);

        $order->load(['items.product', 'payment', 'serialNumbers.product', 'customer']);

        $canModify = in_array($order->order_status, $this->actionableStatusesFor($user), true)
            && ! in_array($order->order_status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true);

        return view('erp.orders.show', [
            'order'     => $order,
            'canModify' => $canModify,
        ]);
    }

    /**
     * Update order workflow status with strict role-based handoff enforcement.
     */
    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $user = Auth::user();
        $visibleStatuses = $this->visibleStatusesFor($user);
        abort_unless(in_array($order->order_status, $visibleStatuses, true), 403);

        $validated = $request->validate([
            'order_status'    => ['required', 'string', 'in:' . implode(',', Order::STATUSES)],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'carrier'         => ['nullable', 'string', 'max:50'],
        ]);

        $currentStatus = $order->order_status;
        $targetStatus = $validated['order_status'];

        if (! $order->requires_assembly && $targetStatus === Order::STATUS_ASSEMBLING) {
            abort(422, 'Hardware catalog component orders do not have a Bench Assembly stage.');
        }

        if ($user->isTech() && ! $user->isAdmin()) {
            $allowedTechTransitions = $order->requires_assembly
                ? [
                    Order::STATUS_PAID       => [Order::STATUS_ASSEMBLING, Order::STATUS_CANCELLED],
                    Order::STATUS_ASSEMBLING => [Order::STATUS_TESTING, Order::STATUS_CANCELLED],
                    Order::STATUS_TESTING    => [Order::STATUS_READY_TO_SHIP, Order::STATUS_ASSEMBLING, Order::STATUS_CANCELLED],
                ]
                : [
                    Order::STATUS_PAID    => [Order::STATUS_TESTING, Order::STATUS_CANCELLED],
                    Order::STATUS_TESTING => [Order::STATUS_READY_TO_SHIP, Order::STATUS_CANCELLED],
                ];
            $allowedTargets = $allowedTechTransitions[$currentStatus] ?? [];
            abort_unless(in_array($targetStatus, $allowedTargets, true), 403);
        } elseif ($user->isWarehouse() && ! $user->isAdmin()) {
            abort_unless($currentStatus === Order::STATUS_READY_TO_SHIP, 403);
            $allowedWarehouseTargets = $order->requires_assembly
                ? [
                    Order::STATUS_SHIPPED,
                    Order::STATUS_ASSEMBLING,
                    Order::STATUS_TESTING,
                    Order::STATUS_CANCELLED,
                ]
                : [
                    Order::STATUS_SHIPPED,
                    Order::STATUS_TESTING,
                    Order::STATUS_CANCELLED,
                ];
            abort_unless(in_array($targetStatus, $allowedWarehouseTargets, true), 403);

            if ($targetStatus === Order::STATUS_SHIPPED) {
                $validated = array_merge($validated, $request->validate([
                    'carrier'         => ['required', 'string', 'max:50'],
                    'tracking_number' => ['required', 'string', 'max:100'],
                ]));
            }
        } elseif ($user->isAdmin()) {
            if ($targetStatus === Order::STATUS_SHIPPED && ! $order->tracking_number) {
                $validated = array_merge($validated, $request->validate([
                    'carrier'         => ['required', 'string', 'max:50'],
                    'tracking_number' => ['required', 'string', 'max:100'],
                ]));
            }
        } else {
            abort(403);
        }

        $this->checkoutService->updateOrderStatus(
            $order,
            $targetStatus,
            $validated['tracking_number'] ?? null,
            $validated['carrier'] ?? null
        );

        if (in_array($targetStatus, [Order::STATUS_ASSEMBLING, Order::STATUS_TESTING], true)) {
            $order->update([
                'tracking_number' => null,
                'carrier'         => null,
            ]);
        }

        $redirectRoute = in_array($targetStatus, $visibleStatuses, true)
            ? route('erp.orders.show', $order)
            : route('erp.orders.index');

        return redirect($redirectRoute)
            ->with('success', "Order status successfully updated to {$targetStatus}!");
    }

    /**
     * Update order shipping tracking number & carrier (and dispatch Ready to Ship orders for Warehouse).
     */
    public function updateShipping(Request $request, Order $order): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || $user->isWarehouse()), 403);

        $validated = $request->validate([
            'tracking_number' => ['required', 'string', 'max:100'],
            'carrier'         => ['required', 'string', 'max:50'],
        ]);

        if ($user->isWarehouse() && ! $user->isAdmin()) {
            abort_unless($order->order_status === Order::STATUS_READY_TO_SHIP, 403);

            $this->checkoutService->updateOrderStatus(
                $order,
                Order::STATUS_SHIPPED,
                $validated['tracking_number'],
                $validated['carrier']
            );

            return redirect()->route('erp.orders.show', $order)
                ->with('success', 'Shipment assigned and order dispatched!');
        }

        $order->update([
            'tracking_number' => trim($validated['tracking_number']),
            'carrier'         => trim($validated['carrier']),
        ]);

        return redirect()->route('erp.orders.show', $order)
            ->with('success', 'Shipping carrier and tracking consignment updated!');
    }
}
