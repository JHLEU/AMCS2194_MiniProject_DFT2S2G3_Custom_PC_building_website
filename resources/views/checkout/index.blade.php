@extends('layouts.app')

@section('title', 'Secure Checkout — GOPC')

@section('content')
<div class="container storefront-page">
    <!-- Section Title & Status Header -->
    <div class="storefront-page-header">
        <div class="storefront-intro">
            <div class="page-kicker"><span class="page-kicker-dot"></span>Hardware Order Cashier</div>
            <h1 class="storefront-title">Checkout</h1>
            <p class="page-lead">Confirm delivery details and select a sandbox payment method to place your order.</p>
        </div>
        <div>
            <a href="{{ route('cart.index') }}" class="btn btn-outline btn-sm">
                &larr; Back to Cart
            </a>
        </div>
    </div>

    <form action="{{ route('checkout.process') }}" method="POST" id="checkoutForm">
        @csrf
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
                        <h3>2. Payment Gateway Mode</h3>
                        <span class="badge badge-primary">Verified Protocol</span>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr; gap: 12px; margin-bottom: 18px;">
                        @foreach($paymentMethods as $idx => $pm)
                            <label class="payment-option-card {{ $pm['enabled'] ? '' : 'disabled' }}"
                                   style="cursor: {{ $pm['enabled'] ? 'pointer' : 'not-allowed' }}; opacity: {{ $pm['enabled'] ? '1' : '0.5' }};">
                                <div style="display: flex; align-items: center; gap: 14px;">
                                    <input type="radio" name="payment_method" value="{{ $pm['id'] }}"
                                           {{ $idx === 0 ? 'checked' : '' }}
                                           {{ $pm['enabled'] ? '' : 'disabled' }}
                                           style="accent-color: var(--primary); width: 18px; height: 18px;">
                                    <div>
                                        <div style="font-weight: 600; color: var(--text-primary); font-size: 0.9375rem; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                            <span>{{ $pm['name'] }}</span>
                                            <span class="badge {{ $pm['badge_class'] }}">{{ $pm['badge'] }}</span>
                                        </div>
                                        <div style="font-size: 0.8125rem; color: var(--text-muted); margin-top: 2px;">
                                            {{ $pm['desc'] }}
                                        </div>
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    <div class="alert alert-info" style="font-size: 0.875rem; margin-bottom: 0;">
                        <strong>Developer Notice:</strong> This checkout runs in a dedicated local sandbox. Authentic component serial numbers will be allocated without live credit card charges.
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

                    <button type="submit" class="btn btn-primary" id="btnPlaceOrder" style="width: 100%; justify-content: center;">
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
