@extends('layouts.erp')

@section('title', 'Operations Dashboard')
@section('page-title', 'Operations Overview')

@section('content')
<div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 12px;">
    <div>
        <h1 style="font-size: 1.375rem; font-weight: 600; color: var(--text-primary); letter-spacing: -0.01em; margin: 0 0 4px 0;">
            Operations metrics
        </h1>
        <p style="color: var(--text-muted); font-size: 0.8125rem; margin: 0;">
            Logged in as <strong style="color: var(--text-primary);">{{ $user->name ?? $user->username }}</strong> ({{ $user->role->name ?? 'Staff' }})
        </p>
    </div>
    <div style="display: flex; align-items: center; gap: 8px;">
        <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: var(--primary);"></span>
        <span class="font-mono" style="font-size: 0.75rem; color: var(--text-secondary);">Core system operational</span>
    </div>
</div>

<!-- Role-Scoped Stat Cards -->
<div class="stat-grid">
    @if($user->isAdmin())
        <div class="stat-card">
            <div class="stat-label">Active hardware models</div>
            <div class="stat-val">{{ number_format($totalProducts) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Active suppliers</div>
            <div class="stat-val">{{ number_format($totalSuppliers) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Low stock alerts</div>
            <div class="stat-val" style="color: var(--warning);">{{ number_format($lowStockCount) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Restock orders pending</div>
            <div class="stat-val">{{ number_format($pendingRestocks) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Assembly &amp; testing orders</div>
            <div class="stat-val" style="color: var(--info);">{{ number_format($techQueueOrders) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Pending assign shipment orders</div>
            <div class="stat-val" style="color: var(--primary);">{{ number_format($pendingShipmentOrders) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Gross revenue</div>
            <div class="stat-val">RM {{ number_format((float) $totalRevenue, 2) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Open tech support tickets</div>
            <div class="stat-val" style="color: var(--danger);">{{ number_format($openTickets) }}</div>
        </div>
    @elseif($user->isWarehouse())
        <div class="stat-card">
            <div class="stat-label">Active hardware models</div>
            <div class="stat-val">{{ number_format($totalProducts) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Active suppliers</div>
            <div class="stat-val">{{ number_format($totalSuppliers) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Low stock alerts</div>
            <div class="stat-val" style="color: var(--warning);">{{ number_format($lowStockCount) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Restock orders pending</div>
            <div class="stat-val">{{ number_format($pendingRestocks) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Pending assign shipment orders</div>
            <div class="stat-val" style="color: var(--primary);">{{ number_format($pendingShipmentOrders) }}</div>
        </div>
    @elseif($user->isTech())
        <div class="stat-card">
            <div class="stat-label">Assembly &amp; testing queue</div>
            <div class="stat-val" style="color: var(--primary);">{{ number_format($techQueueOrders) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Open tech support tickets</div>
            <div class="stat-val" style="color: var(--danger);">{{ number_format($openTickets) }}</div>
        </div>
    @elseif($user->isFinance())
        <div class="stat-card">
            <div class="stat-label">Gross revenue</div>
            <div class="stat-val" style="color: var(--primary);">RM {{ number_format((float) $totalRevenue, 2) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total inventory valuation</div>
            <div class="stat-val" style="color: var(--info);">RM {{ number_format((float) $inventoryValuation, 2) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Restock POs awaiting approval</div>
            <div class="stat-val" style="color: var(--warning);">{{ number_format($pendingRestocks) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Completed procurement spend</div>
            <div class="stat-val">RM {{ number_format((float) $procurementOutflow, 2) }}</div>
        </div>
    @endif
</div>

<!-- Operational Modules Grid -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px;">
    @if($user->isAdmin() || $user->isWarehouse())
        <div class="card" style="margin-bottom: 0;">
            <h3 class="card-title">Warehouse &amp; Supply Chain</h3>
            <p style="color: var(--text-secondary); font-size: 0.8125rem; margin-bottom: 16px; line-height: 1.5;">
                Manage hardware catalog specifications, low-stock alerts, supplier hardware mappings, serialized warehouse stock, and restock purchase orders.
            </p>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="{{ route('erp.products.index') }}" class="btn btn-secondary btn-sm">Hardware catalog</a>
                <a href="{{ route('erp.inventory.index') }}" class="btn btn-outline btn-sm">Inventory status</a>
                <a href="{{ route('erp.inventory.low-stock') }}" class="btn btn-outline btn-sm">Low stock alerts</a>
                <a href="{{ route('erp.suppliers.index') }}" class="btn btn-outline btn-sm">Suppliers &amp; mapping</a>
                <a href="{{ route('erp.restock.index') }}" class="btn btn-outline btn-sm">Restock purchase orders</a>
                <a href="{{ route('erp.serials.index') }}" class="btn btn-outline btn-sm">Component serials</a>
            </div>
        </div>

        <div class="card" style="margin-bottom: 0;">
            <h3 class="card-title">Shipment Dispatch</h3>
            <p style="color: var(--text-secondary); font-size: 0.8125rem; margin-bottom: 16px; line-height: 1.5;">
                Assign courier carrier and tracking numbers for tested orders ready to ship, revert orders back to assembly/testing, or cancel orders.
            </p>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="{{ route('erp.orders.index') }}" class="btn btn-primary btn-sm">Pending shipment orders</a>
            </div>
        </div>
    @endif

    @if($user->isAdmin() || $user->isTech())
        <div class="card" style="margin-bottom: 0;">
            <h3 class="card-title">Bench Assembly &amp; QC</h3>
            <p style="color: var(--text-secondary); font-size: 0.8125rem; margin-bottom: 16px; line-height: 1.5;">
                Advance paid customer builds through bench assembly and thermal/BIOS stress testing before handing off to warehouse dispatch.
            </p>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="{{ route('erp.orders.index') }}" class="btn btn-primary btn-sm">Assembly &amp; testing queue</a>
            </div>
        </div>

        <div class="card" style="margin-bottom: 0;">
            <h3 class="card-title">Workshop Support &amp; RMA</h3>
            <p style="color: var(--text-secondary); font-size: 0.8125rem; margin-bottom: 16px; line-height: 1.5;">
                Distributor warranty validation, customer repair intake, on-site technician scheduling, and live support chat.
            </p>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="{{ route('erp.support.index') }}" class="btn btn-secondary btn-sm">RMA tickets</a>
                <a href="{{ route('erp.support.schedules') }}" class="btn btn-outline btn-sm">Bench schedule</a>
                <a href="{{ route('erp.support.warranties') }}" class="btn btn-outline btn-sm">Warranty registry</a>
                <a href="{{ route('erp.chat.index') }}" class="btn btn-outline btn-sm">Customer live chat</a>
            </div>
        </div>
    @endif

    @if($user->isAdmin() || $user->isFinance())
        <div class="card" style="margin-bottom: 0;">
            <h3 class="card-title">Financial Ledger &amp; Valuation</h3>
            <p style="color: var(--text-secondary); font-size: 0.8125rem; margin-bottom: 16px; line-height: 1.5;">
                Monitor revenue, COGS, monthly Profit &amp; Loss, cashflow inflows/outflows, and physical inventory batch valuation.
            </p>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="{{ route('erp.finance.index') }}" class="btn btn-primary btn-sm">Financial ledger</a>
                <a href="{{ route('erp.finance.pnl') }}" class="btn btn-outline btn-sm">Monthly P&amp;L</a>
                <a href="{{ route('erp.finance.cashflow') }}" class="btn btn-outline btn-sm">Cashflow ledger</a>
                <a href="{{ route('erp.inventory.costing') }}" class="btn btn-outline btn-sm">Costing &amp; valuation</a>
            </div>
        </div>

        <div class="card" style="margin-bottom: 0;">
            <h3 class="card-title">Procurement Approvals</h3>
            <p style="color: var(--text-secondary); font-size: 0.8125rem; margin-bottom: 16px; line-height: 1.5;">
                Review and approve pending warehouse restock purchase orders and audit completed procurement spend.
            </p>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="{{ route('erp.restock.index') }}" class="btn btn-secondary btn-sm">Restock PO approvals</a>
                <a href="{{ route('erp.restock.history') }}" class="btn btn-outline btn-sm">Purchasing history</a>
            </div>
        </div>
    @endif
</div>
@endsection
