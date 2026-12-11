@extends('layouts.app')

@section('title', 'My Hardware Warranties — GOPC')

@section('content')
<div class="container storefront-page">
    <!-- Breadcrumb & Nav -->
    <div class="storefront-page-header">
        <div class="storefront-intro">
            <div class="page-kicker"><span class="page-kicker-dot"></span>Hardware Protection &amp; Warranty Registry</div>
            <h1 class="storefront-title">Hardware warranties</h1>
            <p class="page-lead">
                Official store and manufacturer warranty coverage tied to your purchased hardware serial numbers.
            </p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="{{ route('customer.orders') }}" class="btn btn-outline btn-sm">My Order History</a>
            <a href="{{ route('customer.support.index') }}" class="btn btn-primary btn-sm">Support &amp; Claims</a>
        </div>
    </div>

    <div class="card" style="padding: 0; overflow: hidden;">
        <div class="section-heading-row" style="padding: 18px 24px; margin-bottom: 0;">
            <h3>Active Hardware Coverage</h3>
            <span class="badge badge-secondary font-mono">{{ $warranties->total() }} Units Registered</span>
        </div>

        @if($warranties->isEmpty())
            <div style="text-align: center; padding: 56px 24px;">
                <h4 style="font-weight: 600; color: var(--text-primary); margin-bottom: 8px; font-size: var(--type-section-title);">No Hardware Warranties Registered Yet</h4>
                <p class="section-subcopy" style="margin: 0 auto 22px;">
                    When your custom PC or component orders are fulfilled, your hardware serial numbers and warranty protections will appear here automatically.
                </p>
                <a href="{{ route('customer.orders') }}" class="btn btn-primary">Track My Orders</a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table" style="margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th style="padding-left: 24px;">Hardware Component</th>
                            <th>Serial Number (SN)</th>
                            <th>Origin Order</th>
                            <th>Coverage Period</th>
                            <th>Remaining Protection</th>
                            <th>Warranty State</th>
                            <th style="text-align: right; padding-right: 24px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($warranties as $warranty)
                            @php
                                $remaining = $warranty->daysRemaining();
                                $product = $warranty->serialNumber->product ?? null;
                            @endphp
                            <tr>
                                <td style="padding-left: 24px;">
                                    <div style="font-weight: 700; color: #fff; font-size: 0.95rem;">{{ $product->name ?? 'Hardware Component' }}</div>
                                    <small style="color: var(--text-muted); font-size: 0.8rem;">{{ $product->category->name ?? ($product->category ?? 'Hardware') }}</small>
                                </td>
                                <td>
                                    <span style="font-family: monospace; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); padding: 4px 10px; border-radius: 6px; font-size: 0.82rem; color: #e2e8f0;">
                                        {{ $warranty->serialNumber->sn_code ?? 'N/A' }}
                                    </span>
                                </td>
                                <td>
                                    @if($warranty->order)
                                        <a href="{{ route('orders.track', ['query' => $warranty->order->order_number]) }}" style="font-family: monospace; color: var(--primary); font-weight: 600; text-decoration: none;">
                                            {{ $warranty->order->order_number }}
                                        </a>
                                    @else
                                        <span style="color: var(--text-muted); font-family: monospace;">—</span>
                                    @endif
                                </td>
                                <td>
                                    <div style="font-family: monospace; font-size: 0.85rem; color: #fff;">{{ $warranty->start_date ? $warranty->start_date->format('Y-m-d') : '—' }}</div>
                                    <small style="color: var(--text-muted); font-family: monospace; font-size: 0.75rem;">to {{ $warranty->end_date ? $warranty->end_date->format('Y-m-d') : '—' }}</small>
                                </td>
                                <td>
                                    @if($warranty->status === 'Active' && $remaining > 0)
                                        <span style="color: var(--primary); font-weight: 700; font-family: monospace; font-size: 0.9rem;">{{ $remaining }} days</span>
                                    @else
                                        <span style="color: var(--text-muted); font-family: monospace;">0 days</span>
                                    @endif
                                </td>
                                <td>
                                    @if($warranty->status === 'Active' && !$warranty->isExpired())
                                        <span class="badge badge-success" style="font-size: 0.75rem; font-family: monospace;">● ACTIVE</span>
                                    @else
                                        <span class="badge badge-secondary" style="font-size: 0.75rem; font-family: monospace;">EXPIRED</span>
                                    @endif
                                </td>
                                <td style="text-align: right; padding-right: 24px;">
                                    @if($warranty->status === 'Active' && !$warranty->isExpired())
                                        <a href="{{ route('customer.support.create', ['warranty_id' => $warranty->id]) }}" class="btn btn-outline btn-sm" style="border-color: rgba(34,197,94,0.3); color: var(--primary); padding: 5px 14px;">
                                            Claim RMA &rarr;
                                        </a>
                                    @else
                                        <a href="{{ route('customer.support.create') }}" class="btn btn-outline btn-sm" style="border-color: rgba(255,255,255,0.15); color: var(--text-muted); padding: 5px 14px;">
                                            Consult Desk
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($warranties->hasPages())
                <div style="padding: 16px 24px; border-top: 1px solid var(--border-color);">
                    {{ $warranties->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
