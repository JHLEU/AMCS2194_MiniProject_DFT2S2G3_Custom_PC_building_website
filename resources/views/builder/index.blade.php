@extends('layouts.app')

@section('title', 'Custom Rig Configurator — GOPC')

@section('content')
<div class="container storefront-page">
    <!-- Page Header -->
    <div class="storefront-page-header">
        <div class="storefront-intro">
            <div class="page-kicker"><span class="page-kicker-dot"></span>Interactive Configurator</div>
            <h1 class="storefront-title">Build your PC</h1>
            <p class="page-lead">
                Select hardware components. Live engine verifies CPU socket compatibility, memory channel generation, and PSU power headroom.
            </p>
        </div>
        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <a href="{{ route('catalog.index') }}" class="btn btn-outline btn-sm">
                Hardware catalog
            </a>
            <a href="{{ route('calculator.index') }}" class="btn btn-secondary btn-sm">
                Wattage calculator
            </a>
            <button type="button" id="clear-build-btn" class="btn btn-outline btn-sm" style="color: var(--danger);" title="Reset current selection">
                Reset build
            </button>
        </div>
    </div>

    <!-- Main Configurator Grid -->
    <div class="builder-grid">
        <!-- Left: Component Selection Slots -->
        <div class="slots-container">
            @foreach($slotCategories as $catKey => $catInfo)
                @php
                    $preselectedId = $preselectedIds[$catKey] ?? null;
                @endphp
                <div class="slot-card" data-category="{{ $catKey }}" data-preselected-id="{{ $preselectedId }}">
                    <!-- Slot Header -->
                    <div class="builder-slot-header">
                        <div class="builder-slot-title-row">
                            <span class="font-mono builder-slot-index">0{{ $loop->iteration }}</span>
                            <h3 class="builder-slot-name">{{ $catInfo['name'] }}</h3>
                            <span class="builder-slot-desc">&bull; {{ $catInfo['desc'] }}</span>
                        </div>
                    </div>

                    <!-- State 1: Empty Slot -->
                    <div class="empty-slot-state" style="@if($preselectedId) display: none; @else display: block; @endif">
                        <div class="builder-empty-box">
                            <span class="builder-slot-desc">No part selected</span>
                            <button type="button" class="btn btn-secondary btn-sm open-picker-btn">
                                + Choose {{ $catInfo['name'] }}
                            </button>
                        </div>
                    </div>

                    <!-- State 2: Selected Component Card -->
                    <div class="selected-slot-state" style="@if($preselectedId) display: block; @else display: none; @endif">
                        <div class="builder-selected-row">
                            <div class="builder-slot-thumb">
                                <img class="item-thumb" src="{{ asset('images/no-image.svg') }}" alt="{{ $catInfo['name'] }}">
                            </div>
                            <div style="flex: 1; min-width: 200px;">
                                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                                    <span class="badge badge-neutral item-brand font-mono">Brand</span>
                                </div>
                                <h4 class="item-title" style="color: var(--text-primary); font-size: 0.9375rem; font-weight: 600; margin: 0 0 2px 0;">
                                    Product Name
                                </h4>
                                <p class="item-specs font-mono builder-slot-desc" style="margin: 0;"></p>
                            </div>
                            <div style="text-align: right; display: flex; align-items: center; gap: 14px;">
                                <div class="item-price font-mono" style="font-size: 1.0625rem; font-weight: 600; color: var(--text-primary);">
                                    RM 0.00
                                </div>
                                <div style="display: flex; gap: 6px;">
                                    <button type="button" class="btn btn-secondary btn-sm change-component-btn">
                                        Change
                                    </button>
                                    <button type="button" class="btn btn-outline btn-sm remove-component-btn" style="color: var(--danger); padding: 6px 10px;" title="Remove part">
                                        &times;
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Right: Build Summary & Real-time Power Metrics -->
        <div class="storefront-summary">
            <div class="card" style="padding: 20px; margin-bottom: 0;">
                <div class="summary-card-head" style="margin-bottom: 4px; padding-bottom: 0; border-bottom: 0;">
                    <h3>Build specifications</h3>
                    <span id="summary-item-count" class="font-mono builder-slot-desc">
                        0 / 8 Parts
                    </span>
                </div>

                <!-- Subtotal Price -->
                <div class="builder-subtotal-box">
                    <div class="builder-slot-desc">Estimated total (inclusive of assembly &amp; stress test)</div>
                    <div id="summary-subtotal" class="font-mono builder-subtotal-value">
                        RM 0.00
                    </div>
                </div>

                <!-- Dynamic Compatibility Status Box -->
                <div id="compatibility-status-box" style="margin-bottom: 16px;">
                    <div class="builder-empty-box" style="justify-content: center; text-align: center;">
                        <span class="builder-slot-desc">Select CPU, motherboard, and memory to initialize compatibility diagnostics.</span>
                    </div>
                </div>

                <!-- 4-Parameter Rating Panel -->
                <div id="builder-performance-panel" class="builder-perf-panel">
                    <div class="builder-perf-label" style="margin-bottom: 10px;">
                        <span style="font-weight: 600; color: var(--text-primary);">Hardware load benchmark</span>
                        <span id="summary-overall-badge" class="font-mono" style="color: var(--text-muted);">0 / 100</span>
                    </div>

                    <!-- 1. CPU Processing Power -->
                    <div class="builder-perf-row">
                        <div class="builder-perf-label">
                            <span style="color: var(--text-secondary);">CPU compute</span>
                            <span class="font-mono" id="summary-score-cpu" style="color: var(--text-muted);">0/100</span>
                        </div>
                        <div class="builder-perf-track">
                            <div id="summary-bar-cpu" style="height: 100%; width: 0%; background-color: var(--primary); transition: width 0.3s ease;"></div>
                        </div>
                    </div>

                    <!-- 2. GPU Performance -->
                    <div class="builder-perf-row">
                        <div class="builder-perf-label">
                            <span style="color: var(--text-secondary);">Graphics raster</span>
                            <span class="font-mono" id="summary-score-gpu" style="color: var(--text-muted);">0/100</span>
                        </div>
                        <div class="builder-perf-track">
                            <div id="summary-bar-gpu" style="height: 100%; width: 0%; background-color: var(--primary); transition: width 0.3s ease;"></div>
                        </div>
                    </div>

                    <!-- 3. Memory -->
                    <div class="builder-perf-row">
                        <div class="builder-perf-label">
                            <span style="color: var(--text-secondary);">Memory bandwidth</span>
                            <span class="font-mono" id="summary-score-ram" style="color: var(--text-muted);">0/100</span>
                        </div>
                        <div class="builder-perf-track">
                            <div id="summary-bar-ram" style="height: 100%; width: 0%; background-color: var(--primary); transition: width 0.3s ease;"></div>
                        </div>
                    </div>

                    <!-- 4. Storage -->
                    <div class="builder-perf-row">
                        <div class="builder-perf-label">
                            <span style="color: var(--text-secondary);">Storage IOPS</span>
                            <span class="font-mono" id="summary-score-storage" style="color: var(--text-muted);">0/100</span>
                        </div>
                        <div class="builder-perf-track">
                            <div id="summary-bar-storage" style="height: 100%; width: 0%; background-color: var(--primary); transition: width 0.3s ease;"></div>
                        </div>
                    </div>
                </div>

                <!-- Checkout Form -->
                <form id="checkout-submission-form" action="{{ route('builder.checkout') }}" method="POST">
                    @csrf
                    <div id="checkout-product-inputs"></div>
                    <button type="submit" id="proceed-checkout-btn" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 0.875rem;" disabled>
                        Populate components to order
                    </button>
                </form>

                <div style="margin-top: 14px; text-align: center;">
                    <span class="font-mono" style="color: var(--text-muted); font-size: 0.6875rem;">
                        2-Year Warranty • 100% Genuine Components
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Component Picker Modal -->
<div id="component-picker-modal" class="modal-backdrop">
    <div class="modal-content-box picker-modal-split-box">
        <div class="picker-modal-header">
            <h3 id="modal-category-title" style="color: var(--text-primary); font-size: 1.0625rem; font-weight: 600; margin: 0;">Select Component</h3>
            <button type="button" class="close-modal-btn" aria-label="Close component picker" style="background: none; border: none; color: var(--text-muted); font-size: 1.35rem; line-height: 1; cursor: pointer;">&times;</button>
        </div>

        <div class="picker-modal-body">
            <!-- Left: Search & Component List -->
            <div class="picker-list-pane">
                <div style="padding: 12px 20px; border-bottom: 1px solid var(--border-color);">
                    <input type="text" id="modal-search-input" class="form-control" placeholder="Filter by brand, model, or specification...">
                </div>

                <div id="modal-product-list" class="picker-product-list">
                    <!-- Rendered dynamically by builder.js -->
                </div>
            </div>

            <!-- Right: Hover Component Image & Details Preview -->
            <aside id="modal-hover-preview" class="picker-preview-pane" aria-live="polite">
                <div id="picker-preview-empty" class="picker-preview-empty">
                    <div class="picker-preview-stage">
                        <img src="{{ asset('images/no-image.svg') }}" alt="Hover preview placeholder" style="opacity: 0.45;">
                    </div>
                    <p style="color: var(--text-muted); font-size: 0.875rem; text-align: center; margin: 0;">
                        Hover over any component to preview its photo and full specifications
                    </p>
                </div>

                <div id="picker-preview-card" class="picker-preview-card" style="display: none;">
                    <div class="picker-preview-stage">
                        <img id="picker-preview-img" src="{{ asset('images/no-image.svg') }}" alt="Component preview">
                    </div>

                    <div id="picker-preview-badges" class="catalog-card-tags" style="margin-bottom: 10px;"></div>
                    <h4 id="picker-preview-name" style="color: var(--text-primary); font-size: 1.125rem; font-weight: 600; line-height: 1.35; margin: 0 0 6px 0;"></h4>
                    <div id="picker-preview-price" class="font-mono" style="font-size: 1.25rem; font-weight: 600; color: var(--primary); margin-bottom: 12px;"></div>
                    <p id="picker-preview-specs" style="color: var(--text-secondary); font-size: 0.875rem; line-height: 1.55; margin: 0;"></p>
                </div>
            </aside>
        </div>

        <div class="picker-modal-footer">
            <span style="color: var(--text-muted); font-size: 0.8125rem;">Hover a component to preview &bull; Click &ldquo;+ Select Part&rdquo; to add to build</span>
            <button type="button" class="btn btn-secondary btn-sm close-modal-btn">Dismiss</button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    window.catalogData = @json($catalog);
    window.defaultNoImageUrl = "{{ asset('images/no-image.svg') }}";
    window.appRoutes = {
        compatibilityEvaluate: "{{ route('api.compatibility.evaluate') }}",
        compatibleParts: "{{ route('api.compatibility.compatible-parts') }}"
    };
</script>
<script src="{{ asset('js/builder.js') }}"></script>
@endsection
