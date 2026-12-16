<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Services\CheckoutService;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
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

        $stripeEnabled = filled(config('services.stripe.key')) && filled(config('services.stripe.secret'));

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
            'stripeKey' => $stripeEnabled ? config('services.stripe.key') : null,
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
            'stripe_payment_intent_id' => ['nullable', 'string', 'max:100'],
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

        $transactionId = $this->verifyStripePayment(
            (string) ($validated['stripe_payment_intent_id'] ?? ''),
            $validated['items']
        );

        $order = $this->checkoutService->createOrderFromCart(
            $customerData,
            $validated['items'],
            Payment::METHOD_STRIPE_MOCK,
            true, // Stripe payment was verified above
            $transactionId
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
     * Create a Stripe (test mode) PaymentIntent for the user's current cart total.
     * The amount is always computed server-side from catalog prices.
     */
    public function createStripeIntent(): JsonResponse
    {
        abort_unless(filled(config('services.stripe.secret')), 503, 'Stripe is not configured.');

        $items = Auth::user()->cartItems()->get(['product_id', 'quantity'])->toArray();
        $amountSen = $this->cartTotalInSen($items);
        abort_if($amountSen <= 0, 422, 'Your cart is empty.');

        $response = $this->stripeHttp()
            ->asForm()
            ->post('https://api.stripe.com/v1/payment_intents', [
                'amount'                 => $amountSen,
                'currency'               => 'myr',
                'automatic_payment_methods' => ['enabled' => 'true', 'allow_redirects' => 'never'],
                'metadata'               => ['user_id' => Auth::id()],
            ]);

        if ($response->failed()) {
            return response()->json([
                'message' => $response->json('error.message', 'Unable to start Stripe payment.'),
            ], 502);
        }

        return response()->json(['client_secret' => $response->json('client_secret')]);
    }

    /**
     * Confirm with Stripe that the PaymentIntent succeeded, belongs to this user,
     * matches the order total and has not been used before. Returns the PaymentIntent ID.
     */
    private function verifyStripePayment(string $intentId, array $items): string
    {
        $fail = fn (string $msg) => throw ValidationException::withMessages(['payment_method' => $msg]);

        if ($intentId === '') {
            $fail('Card payment was not completed. Please try again.');
        }

        if (Payment::where('transaction_id', $intentId)->exists()) {
            $fail('This payment has already been used for another order.');
        }

        $response = $this->stripeHttp()
            ->get('https://api.stripe.com/v1/payment_intents/' . urlencode($intentId));

        if ($response->failed()
            || $response->json('status') !== 'succeeded'
            || (string) $response->json('metadata.user_id') !== (string) Auth::id()
            || (int) $response->json('amount_received') !== $this->cartTotalInSen($items)) {
            $fail('Stripe could not verify this payment. You have not been charged for an order.');
        }

        return $intentId;
    }

    /**
     * Build an HTTP client for Stripe API calls, enabling Windows native CA store
     * so cURL verifies TLS certificates without a manual php.ini curl.cainfo path.
     */
    private function stripeHttp(): PendingRequest
    {
        $client = Http::withToken((string) config('services.stripe.secret'));

        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            $client->withOptions(['curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]]);
        }

        return $client;
    }

    /**
     * @param  array<int, array{product_id: int|string, quantity?: int|string|null}>  $items
     */
    private function cartTotalInSen(array $items): int
    {
        $prices = Product::whereIn('id', array_column($items, 'product_id'))->pluck('selling_price', 'id');
        $total = 0.0;

        foreach ($items as $item) {
            $price = $prices[(int) $item['product_id']] ?? null;
            if ($price !== null) {
                $total += (float) $price * max(1, (int) ($item['quantity'] ?? 1));
            }
        }

        return (int) round($total * 100);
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
