@extends('layouts.app')

@section('title', 'Shopping Cart — GOPC')

@section('content')
<div class="container storefront-page">
    <div class="storefront-page-header">
        <div class="storefront-intro">
            <div class="page-kicker"><span class="page-kicker-dot"></span>Customer Cart</div>
            <h1 class="storefront-title">Shopping cart</h1>
            <p class="page-lead">Review your selected hardware components or custom build before proceeding to checkout.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="{{ route('catalog.index') }}" class="btn btn-outline btn-sm">Browse hardware catalog</a>
            <a href="{{ route('builder.index') }}" class="btn btn-secondary btn-sm">Open PC Builder</a>
        </div>
    </div>

    @if($cartItems->isEmpty())
        <div class="card empty-state-box">
            <h2 style="font-size: var(--type-section-title); margin-bottom: 8px;">Your shopping cart is empty</h2>
            <p class="section-subcopy" style="margin: 0 auto 20px;">
                Browse individual GPUs, CPUs, motherboards, RAM, and cooling in the Hardware Catalog, or configure a complete rig in PC Builder.
            </p>
            <div style="display: flex; justify-content: center; gap: 12px; flex-wrap: wrap;">
                <a href="{{ route('catalog.index') }}" class="btn btn-primary">Browse Hardware Catalog</a>
                <a href="{{ route('builder.index') }}" class="btn btn-outline">Start a Custom Build</a>
            </div>
        </div>
    @else
        <div class="storefront-split">
            <div class="cart-list">
                @foreach($cartItems as $item)
                    @php $product = $item->product; @endphp
                    <article class="card cart-row">
                        <div class="cart-item-main">
                            <div class="builder-slot-thumb" style="width: 84px; height: 64px;">
                                <img src="{{ $product->resolved_image_url }}" alt="{{ $product->name }}">
                            </div>
                            <div style="min-width: 0;">
                                <div class="catalog-card-tags" style="margin-bottom: 4px;">
                                    <span class="badge badge-neutral">{{ $product->category }}</span>
                                    @if($product->brand)
                                        <span class="font-mono" style="font-size: 0.78rem; color: var(--text-muted);">{{ $product->brand }}</span>
                                    @endif
                                </div>
                                <h3 class="catalog-card-title" style="margin-bottom: 4px;">
                                    <a href="{{ route('catalog.show', $product) }}">{{ $product->name }}</a>
                                </h3>
                                <div class="font-mono" style="font-size: var(--type-meta); color: var(--text-muted);">
                                    RM {{ number_format((float) $product->selling_price, 2) }} each
                                </div>
                            </div>
                        </div>

                        <div class="cart-item-controls">
                            <form action="{{ route('cart.update', $item) }}" method="POST" style="display: flex; align-items: center; gap: 6px; margin: 0;">
                                @csrf
                                @method('PATCH')
                                <label for="qty-{{ $item->id }}" class="sr-only">Quantity</label>
                                <input id="qty-{{ $item->id }}" type="number" name="quantity" min="1" max="20" value="{{ $item->quantity }}" class="form-input" style="width: 72px; padding: 6px 10px;">
                                <button type="submit" class="btn btn-outline btn-sm">Update</button>
                            </form>

                            <div class="font-mono" style="min-width: 100px; text-align: right; font-weight: 600; color: var(--text-primary);">
                                RM {{ number_format((float) $product->selling_price * $item->quantity, 2) }}
                            </div>

                            <form action="{{ route('cart.remove', $item) }}" method="POST" style="margin: 0;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline btn-sm" style="color: var(--danger);">Remove</button>
                            </form>
                        </div>
                    </article>
                @endforeach

                <div style="display: flex; justify-content: flex-end; margin-top: 4px;">
                    <form action="{{ route('cart.clear') }}" method="POST" style="margin: 0;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline btn-sm" style="color: var(--danger);">Clear shopping cart</button>
                    </form>
                </div>
            </div>

            <aside class="storefront-summary">
                <div class="card" style="margin-bottom: 0;">
                    <div class="summary-card-head">
                        <h2>Order summary</h2>
                    </div>
                    <div class="summary-row">
                        <span>Total components</span>
                        <span class="font-mono">{{ $totalQuantity }}</span>
                    </div>
                    <div class="summary-row">
                        <span>Order type</span>
                        <span class="badge {{ $requiresAssembly ? 'badge-primary' : 'badge-neutral' }}">
                            {{ $requiresAssembly ? 'Custom PC Build' : 'Hardware Components' }}
                        </span>
                    </div>
                    <div class="summary-total-row">
                        <span>Subtotal</span>
                        <span class="font-mono summary-total-amount">RM {{ number_format($subtotal, 2) }}</span>
                    </div>
                    <a href="{{ route('checkout.index') }}" class="btn btn-primary" style="width: 100%; margin-top: 20px;">
                        Proceed to checkout &rarr;
                    </a>
                </div>
            </aside>
        </div>
    @endif
</div>
@endsection
