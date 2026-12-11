@extends('layouts.app')

@section('title', $product->name . ' — Hardware Catalog | GOPC')

@section('content')
<div class="container storefront-page">
    <nav aria-label="Breadcrumb" class="catalog-breadcrumb">
        <a href="{{ route('catalog.index') }}">Hardware catalog</a>
        <span> / </span>
        <a href="{{ route('catalog.index', ['category' => $product->category]) }}">{{ $product->category }}</a>
        <span> / </span>
        <span style="color: var(--text-primary);">{{ $product->name }}</span>
    </nav>

    <div class="storefront-split" style="margin-bottom: 40px;">
        <div class="card" style="margin-bottom: 0;">
            <div class="catalog-detail-layout">
                <div class="catalog-thumb-wrap">
                    <img src="{{ $product->resolved_image_url }}" alt="{{ $product->name }}">
                </div>

                <div>
                    <div class="catalog-card-tags" style="margin-bottom: 10px;">
                        <span class="badge badge-neutral">{{ $product->category }}</span>
                        @if($product->brand)
                            <span class="badge badge-secondary">{{ $product->brand }}</span>
                        @endif
                        @if((int) $product->in_stock_count > 0)
                            <span class="badge badge-instock">{{ (int) $product->in_stock_count }} Units In Stock</span>
                        @else
                            <span class="badge badge-warning">Restocking Soon</span>
                        @endif
                    </div>

                    <h1 class="storefront-title">{{ $product->name }}</h1>
                    <p class="page-lead" style="margin-bottom: 18px;">
                        {{ $product->specs ?: 'Authentic retail PC hardware component backed by serialized workshop warranty.' }}
                    </p>

                    <dl class="catalog-spec-grid">
                        <div>
                            <dt>Warranty</dt>
                            <dd class="font-mono">{{ $product->warranty_months }} Months</dd>
                        </div>
                        <div>
                            <dt>{{ $product->category === 'PSU' ? 'Capacity' : 'Rated TDP' }}</dt>
                            <dd class="font-mono">{{ $product->tdp_wattage > 0 ? $product->tdp_wattage . ' W' : 'N/A' }}</dd>
                        </div>
                        @if($product->socket_type)
                            <div>
                                <dt>Socket</dt>
                                <dd class="font-mono">{{ $product->socket_type }}</dd>
                            </div>
                        @endif
                        @if($product->ram_type)
                            <div>
                                <dt>Memory Standard</dt>
                                <dd class="font-mono">{{ $product->ram_type }}</dd>
                            </div>
                        @endif
                        @if($product->performance_score > 0)
                            <div>
                                <dt>Benchmark Score</dt>
                                <dd class="font-mono">{{ $product->performance_score }} / 100</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </div>
        </div>

        <aside class="storefront-summary">
            <div class="card" style="margin-bottom: 0;">
                <div class="catalog-price-label">Retail unit price</div>
                <div class="font-mono summary-total-amount" style="margin: 4px 0 16px;">
                    RM {{ number_format((float) $product->selling_price, 2) }}
                </div>

                <form action="{{ route('cart.add') }}" method="POST" style="display: flex; flex-direction: column; gap: 12px;">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="part-quantity" class="form-label">Quantity</label>
                        <input id="part-quantity" type="number" name="quantity" value="1" min="1" max="20" class="form-input">
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        @auth Add single component to cart @else Sign in / Register to add to cart @endauth
                    </button>
                </form>

                @guest
                    <p style="font-size: 0.8125rem; color: var(--text-muted); margin-top: 10px; line-height: 1.5;">
                        Guests can browse freely. Sign in or register an account before adding items to your shopping cart.
                    </p>
                @endguest

                <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--border-color); display: flex; flex-direction: column; gap: 8px;">
                    <a href="{{ route('builder.index', ['product_ids' => $product->id]) }}" class="btn btn-outline btn-sm" style="width: 100%;">
                        Use this part in PC Builder &rarr;
                    </a>
                    <a href="{{ route('catalog.index', ['category' => $product->category]) }}" class="btn btn-secondary btn-sm" style="width: 100%;">
                        Back to {{ $product->category }} catalog
                    </a>
                </div>
            </div>
        </aside>
    </div>

    @if($relatedProducts->isNotEmpty())
        <section>
            <h2 style="font-size: var(--type-section-title); margin-bottom: 16px;">More in {{ $product->category }}</h2>
            <div class="catalog-grid">
                @foreach($relatedProducts as $rel)
                    <article class="card catalog-card">
                        <a href="{{ route('catalog.show', $rel) }}" class="catalog-thumb-wrap">
                            <img src="{{ $rel->resolved_image_url }}" alt="{{ $rel->name }}">
                        </a>
                        <h3 class="catalog-card-title">
                            <a href="{{ route('catalog.show', $rel) }}">{{ $rel->name }}</a>
                        </h3>
                        <div class="font-mono catalog-price-value">
                            RM {{ number_format((float) $rel->selling_price, 2) }}
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
