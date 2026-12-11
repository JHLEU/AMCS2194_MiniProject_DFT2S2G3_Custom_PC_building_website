@extends('layouts.app')

@section('title', 'My Build Orders — GOPC')

@section('content')
<div class="container storefront-page" style="max-width: 1140px;">
    <!-- Page Header & Action Bar -->
    <div class="storefront-page-header">
        <div class="storefront-intro">
            <div class="page-kicker"><span class="page-kicker-dot"></span>Client Order Management</div>
            <h1 class="storefront-title">My orders</h1>
            <p class="page-lead">Review your placed orders, assembly milestones, and dispatch tracking references.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="{{ route('orders.track') }}" class="btn btn-outline btn-sm">Track by Serial / Phone</a>
            <a href="{{ route('catalog.index') }}" class="btn btn-secondary btn-sm">Browse Catalog</a>
            <a href="{{ route('builder.index') }}" class="btn btn-primary btn-sm">+ Start New Build</a>
        </div>
    </div>

    @if($orders->isEmpty())
        <div class="card empty-state-box">
            <h3 style="font-size: var(--type-section-title); color: var(--text-primary); margin-bottom: 8px;">No Orders Placed Yet</h3>
            <p class="section-subcopy" style="margin: 0 auto 22px;">
                You have not checked out any custom builds or single parts yet. Ready to design your dream PC?
            </p>
            <div style="display: flex; justify-content: center; gap: 12px; flex-wrap: wrap;">
                <a href="{{ route('catalog.index') }}" class="btn btn-outline">Browse Hardware Catalog</a>
                <a href="{{ route('builder.index') }}" class="btn btn-primary">Launch Custom PC Builder &rarr;</a>
            </div>
        </div>
    @else
        <div class="card" style="padding: 0; overflow: hidden;">
            <div class="storefront-table-scroll" tabindex="0" role="region" aria-label="Order history">
                <table class="table" style="margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th style="padding-left: 24px;">Order Number</th>
                            <th>Placement Date</th>
                            <th>Hardware Items</th>
                            <th>Total Settlement</th>
                            <th>Payment State</th>
                            <th>Fulfillment Status</th>
                            <th>Logistics AWB</th>
                            <th style="text-align: right; padding-right: 24px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($orders as $order)
                            <tr>
                                <td style="padding-left: 24px;">
                                    <strong class="font-mono" style="color: var(--text-primary); font-size: 0.9375rem;">{{ $order->order_number }}</strong>
                                </td>
                                <td class="font-mono" style="font-size: 0.85rem; color: var(--text-muted);">
                                    {{ $order->created_at->format('Y-m-d H:i') }}
                                </td>
                                <td>
                                    <span class="badge badge-secondary">{{ $order->items->count() }} Component(s)</span>
                                </td>
                                <td class="font-mono" style="font-weight: 600; color: var(--primary); font-size: 0.9375rem;">
                                    RM {{ number_format($order->total_selling_amount, 2) }}
                                </td>
                                <td>
                                    <span class="badge badge-success">{{ $order->payment?->payment_status ?? 'Paid' }}</span>
                                </td>
                                <td>
                                    <span class="badge badge-info font-mono">● {{ $order->order_status }}</span>
                                </td>
                                <td class="font-mono" style="font-size: 0.85rem; color: var(--text-secondary);">
                                    {{ $order->tracking_number ?? 'In Warehouse' }}
                                </td>
                                <td style="text-align: right; padding-right: 24px; white-space: nowrap;">
                                    @if($order->order_status === \App\Models\Order::STATUS_SHIPPED)
                                        <form action="{{ route('customer.orders.receive', $order) }}" method="POST" style="display: inline-block; margin-right: 6px;">
                                            @csrf
                                            <button type="submit" class="btn btn-primary btn-sm">
                                                Order Received
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('orders.track', ['query' => $order->order_number]) }}" class="btn btn-outline btn-sm">
                                        Track Progress &rarr;
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
