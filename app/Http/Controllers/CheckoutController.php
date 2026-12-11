<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkoutService
    ) {}

    /**
     * Display the checkout review & payment gateway screen for the authenticated user's cart.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        $cartItems = $user->cartItems()->with('product')->orderBy('id')->get();

        // Allow direct authenticated product_ids query to populate empty cart
        if ($cartItems->isEmpty() && ($request->filled('product_ids') || $request->filled('products'))) {
            $raw = $request->filled('product_ids')
                ? $request->input('product_ids')
                : $request->input('products');
            $productIds = is_array($raw) ? $raw : explode(',', (string) $raw);
            $cleanIds = array_filter(array_map('intval', $productIds));
            $validIds = empty($cleanIds) ? [] : Product::whereIn('id', $cleanIds)->pluck('id')->all();

            if (! empty($validIds)) {
                CartItem::addProductsForUser($user->id, $validIds);
                $cartItems = $user->cartItems()->with('product')->orderBy('id')->get();
            }
        }

        $cartItems = $cartItems->filter(fn (CartItem $item) => $item->product !== null)->values();

        if ($cartItems->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Your shopping cart is empty. Please add components before checking out.');
        }

        $items = $cartItems->map(function (CartItem $cartItem) {
            $prod = $cartItem->product;
            $qty = max(1, (int) $cartItem->quantity);

            return [
                'product'    => $prod,
                'quantity'   => $qty,
                'unit_price' => (float) $prod->selling_price,
                'subtotal'   => (float) $prod->selling_price * $qty,
            ];
        });

        $totalAmount = $items->sum('subtotal');
        $requiresAssembly = $cartItems->contains(fn (CartItem $item) => (bool) $item->is_pc_build);

        $defaultCustomer = [
            'name'    => $user->name ?? $user->username ?? '',
            'phone'   => $user->phone ?? '',
            'email'   => $user->email ?? '',
            'address' => '',
        ];

        return view('checkout.index', [
            'items'            => $items,
            'totalAmount'      => $totalAmount,
            'requiresAssembly' => $requiresAssembly,
            'defaultCustomer'  => $defaultCustomer,
            'paymentMethods'  => [
                [
                    'id'          => Payment::METHOD_DUMMY_SANDBOX,
                    'name'        => 'Instant Sandbox (1-Click Test)',
                    'badge'       => 'Fastest Demo',
                    'badge_class' => 'badge-success',
                    'icon'        => '⚡',
                    'desc'        => 'Simulate instant verified transaction with zero credentials required.',
                    'enabled'     => true,
                ],
                [
                    'id'          => Payment::METHOD_DUMMY_CARD,
                    'name'        => 'Mock Credit / Debit Card',
                    'badge'       => 'Visa / Mastercard',
                    'badge_class' => 'badge-info',
                    'icon'        => '💳',
                    'desc'        => 'Simulated card gateway with test 4242 4242 numbers.',
                    'enabled'     => true,
                ],
                [
                    'id'          => Payment::METHOD_DUMMY_FPX,
                    'name'        => 'Mock FPX Online Banking',
                    'badge'       => 'Maybank2u / CIMB',
                    'badge_class' => 'badge-primary',
                    'icon'        => '🏦',
                    'desc'        => 'Simulated Malaysian online direct banking transfer.',
                    'enabled'     => true,
                ],
                [
                    'id'          => 'stripe_live',
                    'name'        => 'Stripe Live API Gateway',
                    'badge'       => 'Coming Soon',
                    'badge_class' => 'badge-secondary',
                    'icon'        => '🔒',
                    'desc'        => 'Production Stripe Elements payment intent integration (Scheduled after base rollout).',
                    'enabled'     => false,
                ],
            ],
        ]);
    }

    /**
     * Process checkout form submission.
     */
    public function process(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'customer_name'    => ['required', 'string', 'max:100'],
            'customer_phone'   => ['required', 'string', 'max:50'],
            'customer_email'   => ['required', 'email', 'max:100'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'payment_method'   => ['required', 'string'],
            'items'            => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity'   => ['nullable', 'integer', 'min:1'],
        ]);

        $requiresAssembly = Auth::user()->cartItems()->where('is_pc_build', true)->exists()
            || $request->boolean('requires_assembly');

        $customerData = [
            'customer_id'       => Auth::id(),
            'customer_name'     => $validated['customer_name'],
            'customer_phone'    => $validated['customer_phone'],
            'customer_email'    => $validated['customer_email'],
            'shipping_address'  => $validated['shipping_address'],
            'requires_assembly' => $requiresAssembly,
        ];

        // Ensure supported dummy payment method (fallback if Stripe was selected)
        $method = $validated['payment_method'];
        if ($method === 'stripe_live' || ! in_array($method, Payment::METHODS, true)) {
            $method = Payment::METHOD_DUMMY_SANDBOX;
        }

        $order = $this->checkoutService->createOrderFromCart(
            $customerData,
            $validated['items'],
            $method,
            true // Auto-confirm dummy payment
        );

        Auth::user()->cartItems()->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'        => true,
                'order_number'   => $order->order_number,
                'transaction_id' => $order->payment?->transaction_id,
                'tracking_url'   => route('orders.track', ['query' => $order->order_number]),
                'receipt_url'    => route('checkout.success', $order->order_number),
                'message'        => $order->requires_assembly
                    ? 'Payment confirmed! Order has been received and routed to technical assembly.'
                    : 'Payment confirmed! Order has been received and routed to component Testing & QC.',
            ]);
        }

        return redirect()->route('checkout.success', $order->order_number)
            ->with('success', 'Order created & payment verified successfully!');
    }

    /**
     * Display order success receipt page.
     */
    public function success(string $orderNumber): View
    {
        $order = Order::where('order_number', $orderNumber)
            ->with(['items.product', 'payment', 'serialNumbers'])
            ->firstOrFail();

        $user = Auth::user();
        abort_unless($user && ($order->customer_id === $user->id || $user->isStaff()), 403);

        return view('checkout.success', [
            'order' => $order,
        ]);
    }
}
