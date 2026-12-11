@extends('layouts.erp')

@section('title', 'Orders Management')
@section('page-title', Auth::user()->isWarehouse() ? 'Pending Shipment Dispatch Queue' : (Auth::user()->isTech() ? 'Assembly & QC Queue' : 'Sales & Assembly Orders Queue'))

@section('content')
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
    <div>
        <h1 style="font-size: 1.5rem; font-weight: 700; color: #fff; margin-bottom: 4px;">
            @if(Auth::user()->isWarehouse())
                Pending Shipment Orders Queue
            @elseif(Auth::user()->isTech())
                Bench Assembly &amp; QC Queue
            @else
                Custom PC Orders Queue
            @endif
        </h1>
        <p style="color: var(--text-muted); font-size: 0.9rem;">
            @if(Auth::user()->isWarehouse())
                Orders that have passed bench assembly and testing. Assign courier shipment, revert to assembly/testing, or cancel.
            @elseif(Auth::user()->isTech())
                Advance paid orders through bench assembly and stress testing before handing over to Warehouse dispatch.
            @else
                Track customer orders across the pipeline: Paid &rarr; Assembling &rarr; Testing &rarr; Ready to Ship &rarr; Shipped &rarr; Completed.
            @endif
        </p>
    </div>
    @if(Auth::user()->isAdmin())
        <div>
            <a href="{{ route('checkout.index') }}" class="btn btn-outline btn-sm" target="_blank">
                + New Sandbox Order
            </a>
        </div>
    @endif
</div>

<!-- Role-Scoped KPI Cards -->
<div class="stat-grid" style="margin-bottom: 24px;">
    @if(Auth::user()->isWarehouse())
        <div class="stat-card">
            <div>
                <div class="stat-label">Pending Assign Shipment</div>
                <div class="stat-val" style="color: var(--primary);">{{ number_format($metrics['ready_to_ship']) }}</div>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Dispatched / Shipped</div>
                <div class="stat-val" style="color: var(--success);">{{ number_format($metrics['shipped']) }}</div>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Completed Orders</div>
                <div class="stat-val">{{ number_format($metrics['completed']) }}</div>
            </div>
        </div>
    @elseif(Auth::user()->isTech())
        <div class="stat-card">
            <div>
                <div class="stat-label">Paid (Awaiting Assembly)</div>
                <div class="stat-val" style="color: var(--accent);">{{ number_format($metrics['paid']) }}</div>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">In Bench Assembly</div>
                <div class="stat-val" style="color: var(--warning);">{{ number_format($metrics['assembling']) }}</div>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">In Testing / QC</div>
                <div class="stat-val" style="color: var(--info);">{{ number_format($metrics['testing']) }}</div>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Completed / Handed Off</div>
                <div class="stat-val" style="color: var(--success);">{{ number_format($metrics['ready_to_ship'] + $metrics['shipped'] + $metrics['completed']) }}</div>
            </div>
        </div>
    @else
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Orders</div>
                <div class="stat-val">{{ number_format($metrics['total']) }}</div>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Paid (Awaiting Assembly)</div>
                <div class="stat-val" style="color: var(--accent);">{{ number_format($metrics['paid']) }}</div>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">In Bench Assembly</div>
                <div class="stat-val" style="color: var(--warning);">{{ number_format($metrics['assembling']) }}</div>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">In Testing / QC</div>
                <div class="stat-val" style="color: var(--info);">{{ number_format($metrics['testing']) }}</div>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Ready to Ship</div>
                <div class="stat-val" style="color: var(--primary);">{{ number_format($metrics['ready_to_ship']) }}</div>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Dispatched / Shipped</div>
                <div class="stat-val" style="color: var(--success);">{{ number_format($metrics['shipped']) }}</div>
            </div>
        </div>
        @if(Auth::user()->canViewFinancials() && isset($metrics['revenue']))
            <div class="stat-card">
                <div>
                    <div class="stat-label">Total Valid Revenue</div>
                    <div class="stat-val" style="color: #34d399; font-size: 1.25rem;">RM {{ number_format($metrics['revenue'], 2) }}</div>
                </div>
            </div>
        @endif
    @endif
</div>

<!-- Filters Bar -->
<div class="card" style="margin-bottom: 20px; padding: 16px;">
    <form method="GET" action="{{ route('erp.orders.index') }}" style="display: flex; gap: 14px; align-items: center; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 240px;">
            <input type="text" name="search" class="form-input"
                   placeholder="Search by Order #, Customer Name, Phone, Email, Tracking..."
                   value="{{ $search }}">
        </div>

        @if(count($visibleStatuses) > 1)
            <div style="min-width: 180px;">
                <select name="status" class="form-input" onchange="this.form.submit()">
                    <option value="">— All Statuses —</option>
                    @foreach($visibleStatuses as $st)
                        <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>
                            {{ $st }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        @if($status || $search)
            <a href="{{ route('erp.orders.index') }}" class="btn btn-outline btn-sm">Reset</a>
        @endif
    </form>
</div>

<!-- Orders Table -->
<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Order Ref</th>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Items</th>
                    @if(Auth::user()->canViewFinancials())
                        <th>Selling Amount</th>
                        <th>Est. Hardware Cost</th>
                        <th>Gross Profit</th>
                    @endif
                    <th>Status</th>
                    <th>Courier Consignment</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td>
                            <a href="{{ route('erp.orders.show', $order) }}" style="font-weight: 700; color: #fff; font-family: monospace; text-decoration: none;">
                                {{ $order->order_number }}
                            </a>
                        </td>
                        <td style="font-size: 0.8rem; color: var(--text-muted); white-space: nowrap;">
                            {{ $order->created_at->format('Y-m-d H:i') }}
                        </td>
                        <td>
                            <div style="font-weight: 600; color: #fff;">{{ $order->customer_name }}</div>
                            <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $order->customer_phone }}</div>
                        </td>
                        <td>
                            <span class="badge badge-neutral">{{ $order->items->count() }} Part(s)</span>
                            <span class="badge {{ $order->requires_assembly ? 'badge-primary' : 'badge-info' }}" style="margin-left: 4px;">
                                {{ $order->requires_assembly ? 'PC Build' : 'Components' }}
                            </span>
                        </td>
                        @if(Auth::user()->canViewFinancials())
                            <td style="font-weight: 700; color: var(--accent);">
                                RM {{ number_format($order->total_selling_amount, 2) }}
                            </td>
                            <td style="font-size: 0.85rem; color: var(--text-muted);">
                                RM {{ number_format($order->total_cost_amount, 2) }}
                            </td>
                            <td>
                                @php $profit = $order->gross_profit; @endphp
                                <span style="font-weight: 700; color: {{ $profit >= 0 ? 'var(--success)' : 'var(--danger)' }};">
                                    RM {{ number_format($profit, 2) }}
                                </span>
                            </td>
                        @endif
                        <td>
                            <span class="badge {{ $order->status_badge_class }}">
                                {{ $order->order_status }}
                            </span>
                        </td>
                        <td style="font-size: 0.8rem; font-family: monospace; color: var(--info);">
                            {{ $order->tracking_number ?? '—' }}
                        </td>
                        <td style="text-align: right;">
                            @php
                                $isActionable = in_array($order->order_status, $actionableStatuses, true)
                                    && ! in_array($order->order_status, [\App\Models\Order::STATUS_COMPLETED, \App\Models\Order::STATUS_CANCELLED], true);
                            @endphp
                            <a href="{{ route('erp.orders.show', $order) }}" class="btn btn-outline btn-sm">
                                @if($isActionable)
                                    {{ Auth::user()->isWarehouse() ? 'Assign Shipment' : 'View & Process' }} &rarr;
                                @else
                                    View History &rarr;
                                @endif
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ Auth::user()->canViewFinancials() ? 10 : 7 }}" style="text-align: center; padding: 32px; color: var(--text-muted);">
                            No orders found matching the filter criteria.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $orders->links() }}
    </div>
</div>
@endsection
