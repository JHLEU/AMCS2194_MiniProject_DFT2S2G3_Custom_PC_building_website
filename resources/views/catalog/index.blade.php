@extends('layouts.app')

@section('title', 'Hardware Catalog — GOPC')

@section('content')
<div class="container storefront-page">
    <div class="storefront-page-header">
        <div class="storefront-intro">
            <div class="page-kicker"><span class="page-kicker-dot"></span>Retail Components &amp; Custom Rigs</div>
            <h1 class="storefront-title">Hardware catalog</h1>
            <p class="page-lead">
                Browse and purchase individual components, or launch the Interactive PC Builder to assemble and compatibility-check a full custom system.
            </p>
        </div>
        <div>
            <a href="{{ route('cart.index') }}" class="btn btn-outline btn-sm">
                View Shopping Cart
            </a>
        </div>
    </div>

    <!-- Integrated PC Builder Option inside Hardware Catalog -->
    <section class="card catalog-builder-banner" aria-labelledby="catalog-builder-option">
        <div style="max-width: 680px;">
            <span class="badge badge-primary">Custom System Option</span>
            <h2 id="catalog-builder-option">Building a complete PC? Use our Interactive PC Builder</h2>
            <p class="section-subcopy">
                Select CPU, Motherboard, RAM, GPU, Storage, PSU, Cooling, and Case with live socket, memory, and wattage compatibility checks.
            </p>
        </div>
        <div>
            <a href="{{ route('builder.index') }}" class="btn btn-primary">Open PC Builder &rarr;</a>
        </div>
    </section>

    <!-- Filter & Search Toolbar -->
    <section class="card catalog-toolbar">
        <div class="catalog-filter-pills">
            <a href="{{ route('catalog.index', array_filter(['search' => $search, 'sort' => $sort !== 'featured' ? $sort : null])) }}"
               class="btn btn-sm {{ $selectedCategory === '' ? 'btn-primary' : 'btn-outline' }}">
                All Parts
            </a>
            @foreach($categories as $cat)
                <a href="{{ route('catalog.index', array_filter(['category' => $cat->name, 'search' => $search, 'sort' => $sort !== 'featured' ? $sort : null])) }}"
                   class="btn btn-sm {{ $selectedCategory === $cat->name ? 'btn-primary' : 'btn-outline' }}">
                    {{ $cat->name }} ({{ $cat->products_count }})
                </a>
            @endforeach
        </div>

        <form action="{{ route('catalog.index') }}" method="GET" class="catalog-search-row">
            @if($selectedCategory !== '')
                <input type="hidden" name="category" value="{{ $selectedCategory }}">
            @endif
            <input type="text" name="search" value="{{ $search }}" class="form-input catalog-search-input" placeholder="Search by component name, brand, socket, or specs...">
            <select name="sort" class="form-input catalog-sort-select">
                <option value="featured" {{ $sort === 'featured' ? 'selected' : '' }}>Sort: Category &amp; Price</option>
                <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Price: Low to High</option>
                <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Price: High to Low</option>
                <option value="rating" {{ $sort === 'rating' ? 'selected' : '' }}>Performance Rating</option>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">Apply</button>
            @if($selectedCategory !== '' || $search !== '' || $sort !== 'featured')
                <a href="{{ route('catalog.index') }}" class="btn btn-outline btn-sm">Reset</a>
            @endif
        </form>
    </section>

    @if($products->isEmpty())
        <div class="card empty-state-box">
            <h3>No components match your filters</h3>
            <p class="section-subcopy" style="margin: 8px auto 18px;">Try clearing your search query or selecting another hardware category.</p>
            <a href="{{ route('catalog.index') }}" class="btn btn-primary btn-sm">View all components</a>
        </div>
    @else
        <div class="catalog-grid">
            @foreach($products as $product)
                <article class="card catalog-card">
                    <a href="{{ route('catalog.show', $product) }}" class="catalog-thumb-wrap">
                        <img src="{{ $product->resolved_image_url }}" alt="{{ $product->name }}">
                    </a>

                    <div class="catalog-card-meta">
                        <span class="badge badge-neutral">{{ $product->category }}</span>
                        @if((int) $product->in_stock_count > 0)
                            <span class="badge badge-instock">{{ (int) $product->in_stock_count }} in stock</span>
                        @else
                            <span class="badge badge-warning">Pre-order / Restocking</span>
                        @endif
                    </div>

                    <div style="flex: 1;">
                        @if($product->brand)
                            <div class="font-mono catalog-card-brand">{{ $product->brand }}</div>
                        @endif
                        <h3 class="catalog-card-title">
                            <a href="{{ route('catalog.show', $product) }}">{{ $product->name }}</a>
                        </h3>
                        <p class="catalog-card-specs">
                            {{ Str::limit($product->specs ?: 'Genuine serialized retail hardware component.', 95) }}
                        </p>
                    </div>

                    <div class="catalog-card-tags">
                        @if($product->socket_type)
                            <span class="badge badge-info">{{ $product->socket_type }}</span>
                        @endif
                        @if($product->ram_type)
                            <span class="badge badge-accent">{{ $product->ram_type }}</span>
                        @endif
                        @if($product->tdp_wattage > 0)
                            <span class="badge badge-secondary">{{ $product->category === 'PSU' ? $product->tdp_wattage . 'W PSU' : $product->tdp_wattage . 'W TDP' }}</span>
                        @endif
                    </div>

                    <div class="catalog-card-footer">
                        <div>
                            <div class="catalog-price-label">Unit price</div>
                            <div class="font-mono catalog-price-value">
                                RM {{ number_format((float) $product->selling_price, 2) }}
                            </div>
                        </div>

                        <div style="display: flex; gap: 8px; align-items: center;">
                            <a href="{{ route('catalog.show', $product) }}" class="btn btn-outline btn-sm">Details</a>
                            <form action="{{ route('cart.add') }}" method="POST" style="margin: 0;">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="btn btn-primary btn-sm">
                                    @auth Add to cart @else Sign in to buy @endauth
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection
