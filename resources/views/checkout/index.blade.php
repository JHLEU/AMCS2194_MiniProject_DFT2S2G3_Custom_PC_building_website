@extends('layouts.app')

@section('title', 'Secure Checkout — GOPC')

@section('content')
<div class="container storefront-page">
    <!-- Section Title & Status Header -->
    <div class="storefront-page-header">
        <div class="storefront-intro">
            <div class="page-kicker"><span class="page-kicker-dot"></span>Hardware Order Cashier</div>
            <h1 class="storefront-title">Checkout</h1>
            <p class="page-lead">Confirm delivery details and pay by card to place your order.</p>
        </div>
        <div>
            <a href="{{ route('cart.index') }}" class="btn btn-outline btn-sm">
                &larr; Back to Cart
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger" style="margin-bottom: 20px;">{{ $errors->first() }}</div>
    @endif

    <form action="{{ route('checkout.process') }}" method="POST" id="checkoutForm">
        @csrf
        <input type="hidden" name="stripe_payment_intent_id" id="stripe_payment_intent_id">
        <div class="storefront-split">
            <!-- Left Column: Shipping & Payment Method -->
            <div style="display: flex; flex-direction: column; gap: 24px;">
                <!-- 1. Customer Shipping Details -->
                <div class="card" style="margin-bottom: 0;">
                    <div class="section-heading-row">
                        <h3>1. Delivery &amp; Contact Details</h3>
                        <small style="color: var(--text-muted); font-size: 0.8125rem;">* Required fields</small>
                    </div>

                    <div class="storefront-form-grid">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="customer_name" class="form-label">Full Name *</label>
                            <input type="text" name="customer_name" id="customer_name" class="form-input"
                                   value="{{ old('customer_name', $defaultCustomer['name']) }}" placeholder="Enter recipient full name" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="customer_phone" class="form-label">Phone / WhatsApp *</label>
                            <input type="text" name="customer_phone" id="customer_phone" class="form-input"
                                   value="{{ old('customer_phone', $defaultCustomer['phone']) }}" placeholder="+60 12-345 6789" required>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 16px;">
                        <label for="customer_email" class="form-label">Email Address (For Serial Manifest &amp; Tracking) *</label>
                        <input type="email" name="customer_email" id="customer_email" class="form-input"
                               value="{{ old('customer_email', $defaultCustomer['email']) }}" placeholder="name@domain.com" required>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="shipping_address" class="form-label">Shipping Destination / Workshop Pickup Address *</label>
                        <textarea name="shipping_address" id="shipping_address" class="form-input" rows="3" placeholder="Unit, Street Address, Postcode, City, State" required>{{ old('shipping_address', $defaultCustomer['address']) }}</textarea>
                    </div>
                </div>

                <!-- 2. Payment Method Selector -->
                <div class="card" style="margin-bottom: 0;">
                    <div class="section-heading-row">
                        <h3>2. Payment</h3>
                        <span class="badge badge-info">Stripe Test Mode</span>
                    </div>

                    @if($stripeKey)
                        <div id="stripeCardPanel" style="margin-bottom: 18px;">
                            <label for="stripeCardElement" class="form-label">Credit / Debit Card *</label>
                            <div id="stripeCardElement" class="form-input" style="padding: 12px;"></div>
                            <div id="stripeCardError" role="alert" style="color: var(--danger); font-size: 0.8125rem; margin-top: 6px;"></div>
                            <small style="color: var(--text-muted); font-size: 0.78rem;">
                                Sandbox mode &mdash; no real charge. Test card: 4242 4242 4242 4242, any future expiry, any CVC.
                            </small>
                        </div>
                    @else
                        <div class="alert alert-danger" style="margin-bottom: 18px;">
                            Card payment is unavailable: Stripe test keys are not configured (set STRIPE_KEY and STRIPE_SECRET in .env).
                        </div>
                    @endif

                    <div class="alert alert-info" style="font-size: 0.875rem; margin-bottom: 0;">
                        <strong>Developer Notice:</strong> Payments run through the Stripe sandbox. No real card is charged.
                    </div>
                </div>
            </div>

            <!-- Right Column: Sticky Order Summary & Action -->
            <div class="storefront-summary">
                <div class="card" style="margin-bottom: 0;">
                    <div class="summary-card-head">
                        <h3>Hardware Summary</h3>
                        <span class="badge badge-secondary font-mono">{{ count($items) }} Parts</span>
                    </div>

                    <div class="checkout-item-list">
                        @foreach($items as $i => $item)
                            <input type="hidden" name="items[{{ $i }}][product_id]" value="{{ $item['product']->id }}">
                            <input type="hidden" name="items[{{ $i }}][quantity]" value="{{ $item['quantity'] }}">

                            <div class="checkout-item-row">
                                <div style="min-width: 0;">
                                    <div style="font-weight: 600; color: var(--text-primary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        {{ $item['product']->name }}
                                    </div>
                                    <div class="font-mono" style="font-size: 0.78rem; color: var(--text-muted);">
                                        {{ $item['product']->category }} &bull; Qty: {{ $item['quantity'] }}
                                    </div>
                                </div>
                                <div class="font-mono" style="font-weight: 600; color: var(--text-primary); flex-shrink: 0;">
                                    RM {{ number_format($item['subtotal'], 2) }}
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div style="border-top: 1px solid var(--border-color); padding-top: 14px; margin-bottom: 20px;">
                        <div class="summary-row">
                            <span>Subtotal (Hardware)</span>
                            <span class="font-mono">RM {{ number_format($totalAmount, 2) }}</span>
                        </div>
                        <div class="summary-row">
                            <span>{{ $requiresAssembly ? 'Assembly & 24hr Stress Test' : 'Component Testing & QC' }}</span>
                            <span style="color: var(--primary); font-weight: 600;">FREE (Included)</span>
                        </div>
                        <div class="summary-row">
                            <span>Insured Expandable Shipping</span>
                            <span style="color: var(--primary); font-weight: 600;">FREE (Covered)</span>
                        </div>
                        <div class="summary-total-row">
                            <span>Grand Total</span>
                            <span class="font-mono summary-total-amount">
                                RM {{ number_format($totalAmount, 2) }}
                            </span>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" id="btnPlaceOrder" style="width: 100%; justify-content: center;" {{ $stripeKey ? '' : 'disabled' }}>
                        Place &amp; Confirm Order &rarr;
                    </button>

                    <div style="text-align: center; margin-top: 12px; font-size: 0.78rem; color: var(--text-muted);">
                        256-Bit SSL Encrypted Sandbox Session
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@if($stripeKey)
@section('scripts')
<script src="https://js.stripe.com/v3/"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('checkoutForm');
    const errorBox = document.getElementById('stripeCardError');
    const submitBtn = document.getElementById('btnPlaceOrder');
    const intentInput = document.getElementById('stripe_payment_intent_id');

    const stripe = Stripe(@json($stripeKey));
    const card = stripe.elements().create('card', {
        hidePostalCode: true,
        disableLink: true,
        style: { base: { color: '#ededed', fontSize: '15px', '::placeholder': { color: '#8a8a8e' } } },
    });
    card.mount('#stripeCardElement');
    card.on('change', function (e) { errorBox.textContent = e.error ? e.error.message : ''; });

    form.addEventListener('submit', async function (e) {
        if (intentInput.value) return; // payment already confirmed, submit to server
        e.preventDefault();
        if (!form.reportValidity()) return;

        const originalLabel = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Processing payment...';
        errorBox.textContent = '';

        try {
            const res = await fetch(@json(route('checkout.stripe-intent')), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value, 'Accept': 'application/json' },
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Unable to start payment.');

            const result = await stripe.confirmCardPayment(data.client_secret, {
                payment_method: {
                    card: card,
                    billing_details: {
                        name: document.getElementById('customer_name').value,
                        email: document.getElementById('customer_email').value,
                    },
                },
            });
            if (result.error) throw new Error(result.error.message);

            intentInput.value = result.paymentIntent.id;
            form.submit();
        } catch (err) {
            errorBox.textContent = err.message;
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalLabel;
        }
    });
});
</script>
@endsection
@endif
