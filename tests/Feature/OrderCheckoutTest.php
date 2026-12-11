<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SerialNumber;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $warehouseStaff;
    protected User $techStaff;
    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::where('email', 'admin@custompc.local')->firstOrFail();
        $this->warehouseStaff = User::where('email', 'warehouse@custompc.local')->firstOrFail();
        $this->techStaff = User::where('email', 'tech@custompc.local')->firstOrFail();
        $this->customer = User::where('email', 'customer@custompc.local')->firstOrFail();
    }

    public function test_guest_is_prompted_to_login_before_accessing_checkout(): void
    {
        $this->get(route('checkout.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('auth_prompt');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign in')
            ->assertSee(route('register'));
    }

    public function test_customer_can_view_checkout_screen(): void
    {
        $this->actingAs($this->customer);

        // Empty cart redirects back to shopping cart instead of fabricating a fake bundle
        $this->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');

        $cpu = Product::where('category', 'CPU')->firstOrFail();
        CartItem::create([
            'user_id'    => $this->customer->id,
            'product_id' => $cpu->id,
            'quantity'   => 1,
        ]);

        config(['services.stripe.key' => 'pk_test_x', 'services.stripe.secret' => 'sk_test_x']);
        $response = $this->get(route('checkout.index'));

        $response->assertOk()
            ->assertSee('<h1 class="storefront-title">', false)
            ->assertSee($cpu->name)
            ->assertSee($this->customer->email)
            ->assertSee('Credit / Debit Card')
            ->assertSee('disableLink: true', false)
            ->assertDontSee('Instant Sandbox')
            ->assertDontSee('Mock FPX');
    }

    public function test_customer_can_place_order_via_dummy_checkout_with_auto_sn_reservation(): void
    {
        $cpu = Product::where('name', 'AMD Ryzen 7 7800X3D')->firstOrFail();
        $gpu = Product::where('name', 'NVIDIA GeForce RTX 4070 Super 12GB')->firstOrFail();

        $this->actingAs($this->customer);
        CartItem::create(['user_id' => $this->customer->id, 'product_id' => $cpu->id, 'quantity' => 1]);
        CartItem::create(['user_id' => $this->customer->id, 'product_id' => $gpu->id, 'quantity' => 1]);

        // Count initial In-Stock serial numbers
        $initialCpuInStock = SerialNumber::where('product_id', $cpu->id)->where('status', SerialNumber::STATUS_IN_STOCK)->count();
        $this->assertGreaterThan(0, $initialCpuInStock);

        $payload = [
            'customer_name'    => 'Marcus Sterling',
            'customer_phone'   => '+60 12-998 8776',
            'customer_email'   => 'marcus@example.com',
            'shipping_address' => 'Penthouse 22-A, Pavilion Suites, Bukit Bintang, 55100 Kuala Lumpur',
            'stripe_payment_intent_id' => 'pi_marcus',
            'items'            => [
                ['product_id' => $cpu->id, 'quantity' => 1, 'unit_price' => 399.00],
                ['product_id' => $gpu->id, 'quantity' => 1, 'unit_price' => 599.00],
            ],
        ];
        $this->fakeStripePayment('pi_marcus', 99800);

        // 1. Submit via form POST
        $response = $this->post(route('checkout.process'), $payload);

        $order = Order::where('customer_email', 'marcus@example.com')->first();
        $this->assertNotNull($order);
        $this->assertSame(Order::STATUS_PAID, $order->order_status);
        $this->assertSame('998.00', (string) $order->total_selling_amount);
        $this->assertNull($order->tracking_number);

        // Cart is cleared after checkout
        $this->assertSame(0, CartItem::where('user_id', $this->customer->id)->count());

        // Payment check
        $this->assertNotNull($order->payment);
        $this->assertSame(Payment::STATUS_SUCCESS, $order->payment->payment_status);
        $this->assertSame(Payment::METHOD_STRIPE_MOCK, $order->payment->payment_method);
        $this->assertSame('pi_marcus', $order->payment->transaction_id);

        // Serial numbers should have been reserved
        $reservedSerials = SerialNumber::where('order_id', $order->id)->get();
        $this->assertNotEmpty($reservedSerials);
        foreach ($reservedSerials as $sn) {
            $this->assertSame(SerialNumber::STATUS_RESERVED, $sn->status);
        }

        // Redirects to success receipt
        $response->assertRedirect(route('checkout.success', $order->order_number));

        // 2. View receipt view
        $receiptResponse = $this->get(route('checkout.success', $order->order_number));
        $receiptResponse->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Order confirmed')
            ->assertSee('Marcus Sterling');
    }

    public function test_ajax_checkout_submission_returns_json_receipt(): void
    {
        $cpu = Product::where('name', 'AMD Ryzen 7 7800X3D')->firstOrFail();
        $this->actingAs($this->customer);
        $this->fakeStripePayment('pi_ajax', (int) round($cpu->selling_price * 100));

        $response = $this->postJson(route('checkout.process'), [
            'customer_name'    => 'AJAX Customer',
            'customer_phone'   => '+60 11-2233 4455',
            'customer_email'   => 'ajax.customer@example.com',
            'shipping_address' => 'Cyberjaya Tech Park, 63000 Cyberjaya',
            'stripe_payment_intent_id' => 'pi_ajax',
            'items'            => [
                ['product_id' => $cpu->id, 'quantity' => 1, 'unit_price' => 399.00],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'order_number',
                'transaction_id',
                'tracking_url',
                'receipt_url',
                'message',
            ]);
    }

    public function test_order_lifecycle_transitions_from_paid_to_completed_marks_serials_sold(): void
    {
        $order = Order::where('order_number', 'ORD-20261105-002')->firstOrFail();
        $this->assertSame(Order::STATUS_ASSEMBLING, $order->order_status);

        // 1. Tech advances: Assembling -> Testing -> Ready to Ship
        $this->actingAs($this->techStaff);

        $this->post(route('erp.orders.status', $order), [
            'order_status' => Order::STATUS_TESTING,
        ])->assertRedirect(route('erp.orders.show', $order));
        $this->assertSame(Order::STATUS_TESTING, $order->fresh()->order_status);

        // Tech cannot skip straight to Shipped (403)
        $this->post(route('erp.orders.status', $order), [
            'order_status' => Order::STATUS_SHIPPED,
        ])->assertStatus(403);

        // Tech completes QC -> Ready to Ship (handed off to Warehouse; stays visible as read-only history)
        $this->post(route('erp.orders.status', $order), [
            'order_status' => Order::STATUS_READY_TO_SHIP,
        ])->assertRedirect(route('erp.orders.show', $order));
        $this->assertSame(Order::STATUS_READY_TO_SHIP, $order->fresh()->order_status);

        // 2. Warehouse assigns shipment: Ready to Ship -> Shipped (stays visible as read-only history)
        $this->actingAs($this->warehouseStaff);
        $this->post(route('erp.orders.status', $order), [
            'order_status'    => Order::STATUS_SHIPPED,
            'carrier'         => 'DHL Express MY',
            'tracking_number' => 'DHL-99887766MY',
        ])->assertRedirect(route('erp.orders.show', $order));

        $refreshed = $order->fresh();
        $this->assertSame(Order::STATUS_SHIPPED, $refreshed->order_status);
        $this->assertSame('DHL Express MY', $refreshed->carrier);
        $this->assertSame('DHL-99887766MY', $refreshed->tracking_number);

        // Warehouse can still view Shipped order as read-only history, but cannot mutate or cancel it (403)
        $this->get(route('erp.orders.show', $order))
            ->assertOk()
            ->assertSee('Read-Only History')
            ->assertDontSee('Cancel Order &amp; Release Stock', false);
        $this->post(route('erp.orders.status', $order), [
            'order_status' => Order::STATUS_CANCELLED,
        ])->assertStatus(403);

        // 3. Non-owning customer cannot confirm receipt (403)
        $otherCustomer = User::factory()->create(['role_id' => $this->customer->role_id]);
        $this->actingAs($otherCustomer)
            ->post(route('customer.orders.receive', $order))
            ->assertStatus(403);

        // 4. Owning Customer confirms "Order Received": Shipped -> Completed (Reserved SNs become Sold)
        $this->actingAs($this->customer)
            ->post(route('customer.orders.receive', $order))
            ->assertRedirect(route('customer.orders'));

        $completedOrder = $order->fresh();
        $this->assertSame(Order::STATUS_COMPLETED, $completedOrder->order_status);

        $linkedSerials = SerialNumber::where('order_id', $order->id)->get();
        $this->assertNotEmpty($linkedSerials);
        foreach ($linkedSerials as $sn) {
            $this->assertSame(SerialNumber::STATUS_SOLD, $sn->status);
        }
    }

    public function test_cancelling_order_releases_reserved_serial_numbers_back_to_in_stock(): void
    {
        $order = Order::where('order_number', 'ORD-20261106-003')->firstOrFail();
        $this->assertSame(Order::STATUS_SHIPPED, $order->order_status);

        // Identify serials reserved for this order
        $serialsBefore = SerialNumber::where('order_id', $order->id)->get();
        $this->assertNotEmpty($serialsBefore);
        $snIds = $serialsBefore->pluck('id')->all();

        $this->actingAs($this->admin);

        // Cancel order
        $this->post(route('erp.orders.status', $order), [
            'order_status' => Order::STATUS_CANCELLED,
        ])->assertRedirect(route('erp.orders.show', $order));

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->order_status);

        // Serial numbers must now be In-Stock and order_id must be null
        $releasedSerials = SerialNumber::whereIn('id', $snIds)->get();
        foreach ($releasedSerials as $sn) {
            $this->assertSame(SerialNumber::STATUS_IN_STOCK, $sn->status);
            $this->assertNull($sn->order_id);
        }
    }

    public function test_public_order_tracking_lookup_by_order_number_and_phone(): void
    {
        // 1. Search by exact order number
        $respByCode = $this->get(route('orders.track', ['query' => 'ORD-20261102-001']));
        $respByCode->assertOk()
            ->assertSee('ORD-20261102-001')
            ->assertSee('Bryan Tan (Gamer)')
            ->assertSee('Delivered');

        // 2. Search by phone number
        $respByPhone = $this->get(route('orders.track', ['query' => '+60 16-888 2345']));
        $respByPhone->assertOk()
            ->assertSee('ORD-20261105-002')
            ->assertSee('Darren Lim')
            ->assertSee('Bench Assembly');

        // 3. Search non-existent
        $respNotFound = $this->get(route('orders.track', ['query' => 'NON-EXISTENT-CODE']));
        $respNotFound->assertOk()
            ->assertSee('No orders match');
    }

    public function test_customer_can_view_order_history_and_guest_is_redirected(): void
    {
        // Guest redirected to login
        $this->get(route('customer.orders'))->assertRedirect(route('login'));

        // Customer sees orders
        $response = $this->actingAs($this->customer)->get(route('customer.orders'));
        $response->assertOk()
            ->assertSee('My orders')
            ->assertSee('ORD-20261102-001');
    }

    public function test_erp_orders_management_accessible_to_staff_and_protected_from_customers(): void
    {
        $completedOrder = Order::where('order_number', 'ORD-20261102-001')->firstOrFail();
        $assemblingOrder = Order::where('order_number', 'ORD-20261105-002')->firstOrFail();
        $financeStaff = User::where('email', 'finance@custompc.local')->firstOrFail();

        // Customer & Finance receive 403 on ERP orders queue
        $this->actingAs($this->customer)->get(route('erp.orders.index'))->assertStatus(403);
        $this->actingAs($this->customer)->get(route('erp.orders.show', $completedOrder))->assertStatus(403);
        $this->actingAs($financeStaff)->get(route('erp.orders.index'))->assertStatus(403);

        // Admin sees all orders + financials
        $this->actingAs($this->admin)->get(route('erp.orders.index'))
            ->assertOk()
            ->assertSee('Orders Queue')
            ->assertSee('Total Valid Revenue');

        // Tech sees Assembling + past Completed order as read-only history without financial columns
        $this->actingAs($this->techStaff)->get(route('erp.orders.index'))
            ->assertOk()
            ->assertSee($assemblingOrder->order_number)
            ->assertSee($completedOrder->order_number)
            ->assertDontSee('Total Valid Revenue');
        $this->actingAs($this->techStaff)->get(route('erp.orders.show', $assemblingOrder))
            ->assertOk()
            ->assertDontSee('Financials &amp; Margin Breakdown', false);
        $this->actingAs($this->techStaff)->get(route('erp.orders.show', $completedOrder))
            ->assertOk()
            ->assertSee('Read-Only History')
            ->assertDontSee('Financials &amp; Margin Breakdown', false)
            ->assertDontSee('Cancel Order &amp; Release Stock', false);
        $this->actingAs($this->techStaff)->post(route('erp.orders.status', $completedOrder), [
            'order_status' => Order::STATUS_CANCELLED,
        ])->assertStatus(403);

        // Warehouse sees Ready to Ship + past Shipped/Completed orders without financials, and cannot view Assembling orders
        $this->actingAs($this->warehouseStaff)->get(route('erp.orders.index'))
            ->assertOk()
            ->assertSee($completedOrder->order_number)
            ->assertDontSee($assemblingOrder->order_number)
            ->assertDontSee('Total Valid Revenue');
        $this->actingAs($this->warehouseStaff)->get(route('erp.orders.show', $completedOrder))
            ->assertOk()
            ->assertSee('Read-Only History')
            ->assertDontSee('Financials &amp; Margin Breakdown', false);
        $this->actingAs($this->warehouseStaff)->get(route('erp.orders.show', $assemblingOrder))->assertStatus(403);
    }

    public function test_erp_staff_can_update_order_shipping_consignment(): void
    {
        $order = Order::where('order_number', 'ORD-20261105-002')->firstOrFail();
        $order->update(['order_status' => Order::STATUS_READY_TO_SHIP, 'tracking_number' => null, 'carrier' => null]);

        $this->actingAs($this->warehouseStaff);

        // Warehouse can revert Ready to Ship -> Testing
        $this->post(route('erp.orders.status', $order), [
            'order_status' => Order::STATUS_TESTING,
        ])->assertRedirect(route('erp.orders.index'));
        $this->assertSame(Order::STATUS_TESTING, $order->fresh()->order_status);

        // Move back to Ready to Ship and assign shipment via shipping endpoint
        $order->refresh()->update(['order_status' => Order::STATUS_READY_TO_SHIP]);

        $response = $this->post(route('erp.orders.shipping', $order), [
            'carrier'         => 'Ninja Van Cargo',
            'tracking_number' => 'NINJA-887766MY',
        ]);

        $response->assertRedirect(route('erp.orders.show', $order));

        $updated = $order->fresh();
        $this->assertSame(Order::STATUS_SHIPPED, $updated->order_status);
        $this->assertSame('Ninja Van Cargo', $updated->carrier);
        $this->assertSame('NINJA-887766MY', $updated->tracking_number);
    }

    public function test_checkout_ignores_client_side_price_tampering_and_uses_catalog_price(): void
    {
        $product = Product::firstOrFail();
        $this->assertGreaterThan(1.00, (float) $product->selling_price);
        $this->actingAs($this->customer);
        $this->fakeStripePayment('pi_tamper', (int) round($product->selling_price * 200));

        $payload = [
            'customer_name'    => 'Security Tester',
            'customer_phone'   => '+60 12-345 6789',
            'customer_email'   => 'tester@security.org',
            'shipping_address' => '404 Pentest Lane, Cyberjaya',
            'stripe_payment_intent_id' => 'pi_tamper',
            'items'            => [
                [
                    'product_id' => $product->id,
                    'quantity'   => 2,
                    'unit_price' => 0.01, // Malicious price tampering attempt
                ],
            ],
        ];

        $response = $this->post(route('checkout.process'), $payload);
        $response->assertRedirect();

        $order = Order::where('customer_email', 'tester@security.org')->latest()->first();
        $this->assertNotNull($order);
        // Selling price should be trusted catalog price * 2, not 0.02
        $expectedTotal = (float) $product->selling_price * 2;
        $this->assertSame($expectedTotal, (float) $order->total_selling_amount);
    }

    public function test_public_tracking_prevents_wildcard_leakage_for_short_queries(): void
    {
        // Short queries with < 8 digits must not match arbitrary phone numbers
        $respSingleDigit = $this->get(route('orders.track', ['query' => '0']));
        $respSingleDigit->assertOk()->assertSee('No orders match');

        $respCountryCode = $this->get(route('orders.track', ['query' => '60']));
        $respCountryCode->assertOk()->assertSee('No orders match');
    }

    public function test_reserve_serial_numbers_is_idempotent(): void
    {
        $order = Order::where('order_number', 'ORD-20261105-002')->firstOrFail();
        $initialSerialsCount = SerialNumber::where('order_id', $order->id)->count();

        $checkoutService = app(\App\Services\CheckoutService::class);
        $checkoutService->reserveSerialNumbers($order);
        $checkoutService->reserveSerialNumbers($order);

        $afterSerialsCount = SerialNumber::where('order_id', $order->id)->count();
        $this->assertSame($initialSerialsCount, $afterSerialsCount);
    }

    public function test_hardware_catalog_order_skips_bench_assembly_while_pc_builder_order_includes_it(): void
    {
        $cpu = Product::where('category', 'CPU')->firstOrFail();
        $gpu = Product::where('category', 'GPU')->firstOrFail();

        // 1. Hardware Catalog component order -> requires_assembly = false (Paid -> Testing -> Ready to Ship)
        $this->actingAs($this->customer);
        $this->post(route('cart.add'), [
            'product_id' => $gpu->id,
            'quantity'   => 1,
        ])->assertRedirect(route('cart.index'));

        $this->fakeStripePayment('pi_catalog', (int) round($gpu->selling_price * 100));
        $this->post(route('checkout.process'), [
            'customer_name'    => 'Catalog Buyer',
            'customer_phone'   => '+60 12-555 0101',
            'customer_email'   => 'catalog.buyer@example.com',
            'shipping_address' => '101 Jalan Hardware, Kuala Lumpur',
            'stripe_payment_intent_id' => 'pi_catalog',
            'items'            => [
                ['product_id' => $gpu->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $catalogOrder = Order::where('customer_email', 'catalog.buyer@example.com')->firstOrFail();
        $this->assertFalse($catalogOrder->requires_assembly);
        $this->assertSame(Order::STATUS_PAID, $catalogOrder->order_status);

        // Public tracker hides Bench Assembly stage for catalog component orders
        $this->get(route('orders.track', ['query' => $catalogOrder->order_number]))
            ->assertOk()
            ->assertSee('Testing &amp; QC', false)
            ->assertDontSee('Bench Assembly');

        // Tech sees "Move to QC & Component Testing" (not "Start Bench Assembly") and cannot enter Assembling (422)
        $this->actingAs($this->techStaff);
        $this->get(route('erp.orders.show', $catalogOrder))
            ->assertOk()
            ->assertSee('Move to QC &amp; Component Testing', false)
            ->assertDontSee('Start Bench Assembly');

        $this->post(route('erp.orders.status', $catalogOrder), [
            'order_status' => Order::STATUS_ASSEMBLING,
        ])->assertStatus(422);

        $this->post(route('erp.orders.status', $catalogOrder), [
            'order_status' => Order::STATUS_TESTING,
        ])->assertRedirect(route('erp.orders.show', $catalogOrder));
        $this->assertSame(Order::STATUS_TESTING, $catalogOrder->fresh()->order_status);

        $this->post(route('erp.orders.status', $catalogOrder), [
            'order_status' => Order::STATUS_READY_TO_SHIP,
        ])->assertRedirect(route('erp.orders.show', $catalogOrder));
        $this->assertSame(Order::STATUS_READY_TO_SHIP, $catalogOrder->fresh()->order_status);

        // Warehouse sees "Revert to Testing" (not "Revert to Bench Assembly") and cannot revert to Assembling (422)
        $this->actingAs($this->warehouseStaff);
        $this->get(route('erp.orders.show', $catalogOrder))
            ->assertOk()
            ->assertSee('Revert to Testing', false)
            ->assertDontSee('Revert to Bench Assembly');

        $this->post(route('erp.orders.status', $catalogOrder), [
            'order_status' => Order::STATUS_ASSEMBLING,
        ])->assertStatus(422);

        $this->post(route('erp.orders.status', $catalogOrder), [
            'order_status' => Order::STATUS_TESTING,
        ])->assertRedirect(route('erp.orders.index'));
        $this->assertSame(Order::STATUS_TESTING, $catalogOrder->fresh()->order_status);

        // 2. PC Builder order -> requires_assembly = true (Paid -> Assembling -> Testing -> Ready to Ship)
        $this->actingAs($this->customer);
        $this->post(route('builder.checkout'), [
            'product_ids' => [$cpu->id, $gpu->id],
        ])->assertRedirect(route('cart.index'));

        $this->fakeStripePayment('pi_build', (int) round(($cpu->selling_price + $gpu->selling_price) * 100));
        $this->post(route('checkout.process'), [
            'customer_name'    => 'Builder Buyer',
            'customer_phone'   => '+60 12-555 0202',
            'customer_email'   => 'builder.buyer@example.com',
            'shipping_address' => '202 Jalan Rig, Kuala Lumpur',
            'stripe_payment_intent_id' => 'pi_build',
            'items'            => [
                ['product_id' => $cpu->id, 'quantity' => 1],
                ['product_id' => $gpu->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $buildOrder = Order::where('customer_email', 'builder.buyer@example.com')->firstOrFail();
        $this->assertTrue($buildOrder->requires_assembly);

        $this->get(route('orders.track', ['query' => $buildOrder->order_number]))
            ->assertOk()
            ->assertSee('Bench Assembly');

        // Tech cannot skip straight from Paid -> Testing on a PC Build order (403)
        $this->actingAs($this->techStaff);
        $this->post(route('erp.orders.status', $buildOrder), [
            'order_status' => Order::STATUS_TESTING,
        ])->assertStatus(403);

        $this->post(route('erp.orders.status', $buildOrder), [
            'order_status' => Order::STATUS_ASSEMBLING,
        ])->assertRedirect(route('erp.orders.show', $buildOrder));
        $this->assertSame(Order::STATUS_ASSEMBLING, $buildOrder->fresh()->order_status);
    }

    private function fakeStripePayment(string $intentId, int $amountSen): void
    {
        config(['services.stripe.key' => 'pk_test_x', 'services.stripe.secret' => 'sk_test_x']);
        Http::fake(['api.stripe.com/v1/payment_intents/' . $intentId => Http::response([
            'id'              => $intentId,
            'status'          => 'succeeded',
            'amount_received' => $amountSen,
            'metadata'        => ['user_id' => (string) $this->customer->id],
        ])]);
    }

    private function stripeCheckoutPayload(Product $cpu, string $intentId): array
    {
        return [
            'customer_name'            => 'Stripe Tester',
            'customer_phone'           => '+60 12-111 2222',
            'customer_email'           => 'stripe@example.com',
            'shipping_address'         => '1 Jalan Test, 50000 Kuala Lumpur',
            'stripe_payment_intent_id' => $intentId,
            'items'                    => [['product_id' => $cpu->id, 'quantity' => 1]],
        ];
    }

    public function test_stripe_intent_is_created_with_server_side_cart_total(): void
    {
        config(['services.stripe.key' => 'pk_test_x', 'services.stripe.secret' => 'sk_test_x']);
        Http::fake(['api.stripe.com/v1/payment_intents' => Http::response(['client_secret' => 'pi_123_secret_abc'])]);

        $cpu = Product::where('category', 'CPU')->firstOrFail();
        $this->actingAs($this->customer);
        CartItem::create(['user_id' => $this->customer->id, 'product_id' => $cpu->id, 'quantity' => 2]);

        $this->postJson(route('checkout.stripe-intent'))
            ->assertOk()
            ->assertJson(['client_secret' => 'pi_123_secret_abc']);

        Http::assertSent(fn ($request) => $request['amount'] === (int) round($cpu->selling_price * 200)
            && $request['currency'] === 'myr'
            && ! isset($request['payment_method_types'])
            && $request['automatic_payment_methods'] === ['enabled' => 'true', 'allow_redirects' => 'never']
            && $request->hasHeader('Authorization', 'Bearer sk_test_x'));
    }

    public function test_verified_stripe_payment_creates_paid_order_with_intent_id(): void
    {
        config(['services.stripe.key' => 'pk_test_x', 'services.stripe.secret' => 'sk_test_x']);
        $cpu = Product::where('category', 'CPU')->firstOrFail();

        Http::fake(['api.stripe.com/v1/payment_intents/pi_ok' => Http::response([
            'id'              => 'pi_ok',
            'status'          => 'succeeded',
            'amount_received' => (int) round($cpu->selling_price * 100),
            'metadata'        => ['user_id' => (string) $this->customer->id],
        ])]);

        $this->actingAs($this->customer);
        $this->post(route('checkout.process'), $this->stripeCheckoutPayload($cpu, 'pi_ok'))->assertRedirect();

        $order = Order::where('customer_email', 'stripe@example.com')->firstOrFail();
        $this->assertSame(Order::STATUS_PAID, $order->order_status);
        $this->assertSame(Payment::METHOD_STRIPE_MOCK, $order->payment->payment_method);
        $this->assertSame('pi_ok', $order->payment->transaction_id);

        // Same PaymentIntent cannot be reused for a second order
        $this->post(route('checkout.process'), $this->stripeCheckoutPayload($cpu, 'pi_ok'))
            ->assertSessionHasErrors('payment_method');
        $this->assertSame(1, Order::where('customer_email', 'stripe@example.com')->count());
    }

    public function test_unverified_stripe_payment_is_rejected(): void
    {
        config(['services.stripe.key' => 'pk_test_x', 'services.stripe.secret' => 'sk_test_x']);
        $cpu = Product::where('category', 'CPU')->firstOrFail();

        Http::fake([
            'api.stripe.com/v1/payment_intents/pi_unpaid' => Http::response([
                'status' => 'requires_payment_method', 'amount_received' => 0,
                'metadata' => ['user_id' => (string) $this->customer->id],
            ]),
            'api.stripe.com/v1/payment_intents/pi_cheap' => Http::response([
                'status' => 'succeeded', 'amount_received' => 100,
                'metadata' => ['user_id' => (string) $this->customer->id],
            ]),
        ]);

        $this->actingAs($this->customer);

        foreach (['', 'pi_unpaid', 'pi_cheap'] as $intentId) {
            $this->post(route('checkout.process'), $this->stripeCheckoutPayload($cpu, $intentId))
                ->assertSessionHasErrors('payment_method');
        }

        $this->assertSame(0, Order::where('customer_email', 'stripe@example.com')->count());
    }
}
