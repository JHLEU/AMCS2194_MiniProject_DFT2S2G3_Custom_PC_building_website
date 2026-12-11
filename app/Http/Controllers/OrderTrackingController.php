<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OrderTrackingController extends Controller
{
    /**
     * Public order tracking page by order number or customer phone.
     */
    public function track(Request $request): View
    {
        $query = trim((string) ($request->input('query') ?? $request->input('order_number') ?? ''));
        $trackedOrder = null;
        $searched = false;

        if ($query !== '') {
            $searched = true;
            $trackedOrder = Order::where('order_number', $query)
                ->with(['items.product', 'payment', 'serialNumbers'])
                ->first();

            if (! $trackedOrder) {
                // Try phone match only if query has at least 8 digits to prevent wildcard data leakage
                $cleanPhone = preg_replace('/[^\d]/', '', $query);
                if (strlen($cleanPhone) >= 8) {
                    $trackedOrder = Order::whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(customer_phone, ' ', ''), '-', ''), '+', ''), '(', '') = ?", [$cleanPhone])
                        ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(customer_phone, ' ', ''), '-', ''), '+', ''), '(', '') LIKE ?", ['%' . $cleanPhone])
                        ->latest()
                        ->with(['items.product', 'payment', 'serialNumbers'])
                        ->first();
                }
            }
        }

        // Ordered timeline steps (skip Bench Assembly for catalog component-only orders)
        $milestoneSteps = [
            Order::STATUS_PENDING => ['title' => 'Pending Payment', 'desc' => 'Order created and awaiting settlement.', 'icon' => '📝'],
            Order::STATUS_PAID    => ['title' => 'Payment Confirmed', 'desc' => 'Transaction verified. Hardware parts allocated.', 'icon' => '💳'],
        ];

        if (! $trackedOrder || $trackedOrder->requires_assembly) {
            $milestoneSteps[Order::STATUS_ASSEMBLING] = ['title' => 'Bench Assembly', 'desc' => 'Technician currently assembling chassis and cabling.', 'icon' => '🔧'];
            $milestoneSteps[Order::STATUS_TESTING] = ['title' => 'Testing & QC', 'desc' => 'BIOS tuning, thermal stress testing & benchmark run.', 'icon' => '⚡'];
        } else {
            $milestoneSteps[Order::STATUS_TESTING] = ['title' => 'Testing & QC', 'desc' => 'Component inspection & QC verification.', 'icon' => '⚡'];
        }

        $milestoneSteps[Order::STATUS_READY_TO_SHIP] = ['title' => 'Ready to Ship', 'desc' => 'QC passed. Staged for warehouse courier assignment.', 'icon' => '📦'];
        $milestoneSteps[Order::STATUS_SHIPPED] = ['title' => 'Dispatched', 'desc' => 'Packaged in shockproof carton and handed to courier.', 'icon' => '🚚'];
        $milestoneSteps[Order::STATUS_COMPLETED] = ['title' => 'Delivered', 'desc' => 'Handed over to customer / signed upon delivery.', 'icon' => '✔'];

        return view('orders.track', [
            'query'          => $query,
            'searched'       => $searched,
            'trackedOrder'   => $trackedOrder,
            'milestoneSteps' => $milestoneSteps,
        ]);
    }

    /**
     * Authenticated customer order history.
     */
    public function myOrders(Request $request): View
    {
        $user = Auth::user();

        $orders = Order::where(function ($q) use ($user) {
            $q->where('customer_id', $user->id)
              ->orWhere('customer_email', $user->email);
        })
        ->with(['items.product', 'payment'])
        ->latest()
        ->paginate(10);

        return view('orders.index', [
            'orders' => $orders,
        ]);
    }

    /**
     * Customer confirms delivery of a Shipped order, marking it Completed & activating warranties.
     */
    public function confirmReceived(Request $request, Order $order): RedirectResponse
    {
        $user = Auth::user();
        $ownsOrder = (int) $order->customer_id === (int) $user->id
            || ($order->customer_id === null && strcasecmp((string) $order->customer_email, (string) $user->email) === 0);

        abort_unless($ownsOrder, 403);

        if ($order->order_status !== Order::STATUS_SHIPPED) {
            return redirect()
                ->route('customer.orders')
                ->with('error', 'Only shipped orders can be marked as received.');
        }

        app(CheckoutService::class)->updateOrderStatus($order, Order::STATUS_COMPLETED);

        return redirect()
            ->route('customer.orders')
            ->with('success', "Order {$order->order_number} marked as delivered and warranties activated!");
    }
}
