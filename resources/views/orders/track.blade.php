@extends('layouts.app')

@section('title', 'Live Assembly & Delivery Tracking — GOPC')

@section('content')
<div class="container storefront-page" style="max-width: 1040px;">
    <!-- Search Section -->
    <div class="card" style="margin-bottom: 24px;">
        <div class="page-kicker"><span class="page-kicker-dot"></span>Hardware Workshop Telemetry</div>
        <h1 class="storefront-title">Track your PC order</h1>
        <p class="page-lead" style="margin-bottom: 20px;">
            Enter your official Order Number (e.g. <code>ORD-20261102-001</code>) or phone number to view hardware staging, 24-hr stress test telemetry, and courier dispatch status.
        </p>

        <form action="{{ route('orders.track') }}" method="GET" style="display: flex; gap: 12px; flex-wrap: wrap;">
            <input type="text" name="query" class="form-input font-mono" style="flex: 1; min-width: min(100%, 240px);"
                   placeholder="Enter Order Reference Number or Contact Phone..."
                   value="{{ $query }}" required>
            <button type="submit" class="btn btn-primary">
                Query Telemetry &rarr;
            </button>
        </form>
    </div>

    @if($searched && !$trackedOrder)
        <div class="alert alert-danger" style="margin-bottom: 24px;">
            No orders match "<strong>{{ $query }}</strong>". Check your order number or phone number and try again.
        </div>
    @endif

    @if($trackedOrder)
        @php
            $statuses = [
                \App\Models\Order::STATUS_PENDING,
                \App\Models\Order::STATUS_PAID,
                \App\Models\Order::STATUS_ASSEMBLING,
                \App\Models\Order::STATUS_TESTING,
                \App\Models\Order::STATUS_READY_TO_SHIP,
                \App\Models\Order::STATUS_SHIPPED,
                \App\Models\Order::STATUS_COMPLETED,
            ];
            $currentIdx = array_search($trackedOrder->order_status, $statuses, true);
            $phone = (string) $trackedOrder->customer_phone;
            $maskedPhone = Str::mask($phone, '*', 0, max(1, strlen($phone) - 4));
            if ($currentIdx === false && $trackedOrder->order_status === \App\Models\Order::STATUS_CANCELLED) {
                $isCancelled = true;
            } else {
                $isCancelled = false;
            }
        @endphp

        <!-- Tracked Order Main Card -->
        <div class="card" style="margin-bottom: 24px;">
            <div class="section-heading-row">
                <div>
                    <span style="font-size: var(--type-meta); color: var(--text-muted);">Order Tracking Reference</span>
                    <h2 class="font-mono" style="font-size: var(--type-section-title); font-weight: 600; color: var(--text-primary); margin-top: 2px;">
                        {{ $trackedOrder->order_number }}
                    </h2>
                </div>
                <div style="text-align: right;">
                    <span style="font-size: var(--type-meta); color: var(--text-muted); display: block; margin-bottom: 4px;">Current Milestone</span>
                    @if($isCancelled)
                        <span class="badge badge-danger" style="font-size: 0.85rem; padding: 6px 14px;">Cancelled</span>
                    @else
                        <span class="badge badge-success font-mono" style="font-size: 0.85rem; padding: 6px 14px; font-weight: 600;">
                            ● {{ $trackedOrder->order_status }}
                        </span>
                    @endif
                </div>
            </div>

            <!-- 6-Stage Visual Milestone Stepper -->
            @if(!$isCancelled)
                <div class="tracking-stepper">
                    @foreach($milestoneSteps as $key => $step)
                        @php
                            $stepIdx = array_search($key, $statuses, true);
                            $isDone = ($stepIdx !== false && $stepIdx <= $currentIdx);
                            $isCurrent = ($stepIdx === $currentIdx);
                        @endphp
                        <div style="text-align: center; position: relative;" @if($isCurrent) aria-current="step" @endif>
                            <div style="width: 38px; height: 38px; border-radius: 50%; margin: 0 auto 8px; display: flex; align-items: center; justify-content: center; font-size: 0.85rem; font-weight: 700; transition: all 0.3s;
                                        background: {{ $isDone ? 'rgba(34,197,94,0.15)' : 'rgba(255,255,255,0.03)' }};
                                        border: 2px solid {{ $isDone ? 'var(--primary)' : 'var(--border-color)' }};
                                        color: {{ $isDone ? 'var(--primary)' : 'var(--text-muted)' }};
                                        ">
                                {{ $loop->iteration }}
                            </div>
                            <div style="font-size: 0.8rem; font-weight: {{ $isCurrent ? '700' : '500' }}; color: {{ $isDone ? '#fff' : 'var(--text-muted)' }}; line-height: 1.3;">
                                {{ $step['title'] }}
                            </div>
                            <small style="font-size: 0.7rem; color: var(--text-muted); display: block; margin-top: 2px;">
                                {{ $step['desc'] }}
                            </small>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- Customer & Shipping Summary Grid -->
            <div class="telemetry-summary-box">
                <div>
                    <span style="color: var(--text-muted); display: block; margin-bottom: 2px;">Customer Recipient</span>
                    <div style="font-weight: 600; color: var(--text-primary);">{{ $trackedOrder->customer_name }}</div>
                </div>
                <div>
                    <span style="color: var(--text-muted); display: block; margin-bottom: 2px;">Contact Phone</span>
                    <div class="font-mono" style="font-weight: 600; color: var(--text-primary);">{{ $maskedPhone }}</div>
                </div>
                <div>
                    <span style="color: var(--text-muted); display: block; margin-bottom: 2px;">Courier Carrier</span>
                    <div style="font-weight: 600; color: var(--text-primary);">{{ $trackedOrder->carrier ?? 'Pending Assignment' }}</div>
                </div>
                <div>
                    <span style="color: var(--text-muted); display: block; margin-bottom: 2px;">Air Waybill Consignment</span>
                    <div class="font-mono" style="font-weight: 600; color: var(--primary);">
                        {{ $trackedOrder->tracking_number ?? 'Pending Allocation' }}
                    </div>
                </div>
            </div>

            <!-- Hardware Item Spec List -->
            <h3 style="font-size: var(--type-card-title); font-weight: 600; color: var(--text-primary); margin-bottom: 14px;">
                Ordered Hardware Build Manifest
            </h3>
            <div class="storefront-table-scroll" tabindex="0" role="region" aria-label="Order items">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Hardware Item</th>
                            <th>Category</th>
                            <th style="text-align: center;">Qty</th>
                            <th style="text-align: right;">Unit Price</th>
                            <th style="text-align: right;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($trackedOrder->items as $item)
                            <tr>
                                <td>
                                    <strong style="color: var(--text-primary); display: block;">{{ $item->product?->name ?? 'Hardware Component' }}</strong>
                                    <small style="color: var(--text-muted); font-size: 0.78rem;">SKU #{{ $item->product_id }}</small>
                                </td>
                                <td><span class="badge badge-secondary">{{ $item->product?->category ?? 'Part' }}</span></td>
                                <td class="font-mono" style="text-align: center;">{{ $item->quantity }}</td>
                                <td class="font-mono" style="text-align: right; color: var(--text-secondary);">RM {{ number_format($item->unit_price, 2) }}</td>
                                <td class="font-mono" style="text-align: right; font-weight: 600; color: var(--text-primary);">
                                    RM {{ number_format($item->subtotal, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4" style="text-align: right; font-weight: 600; color: var(--text-primary); padding-top: 14px;">Total Settled:</td>
                            <td class="font-mono" style="text-align: right; font-weight: 700; font-size: 1.1875rem; color: var(--primary); padding-top: 14px;">
                                RM {{ number_format($trackedOrder->total_selling_amount, 2) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @if($trackedOrder->serialNumbers->isNotEmpty())
                <div style="margin-top: 18px; background: var(--bg-deep); border: 1px solid var(--border-color); border-radius: var(--radius-sm); padding: 14px 18px;">
                    <span class="font-mono" style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">
                        Verified Physical Serial Numbers on Build
                    </span>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 8px;">
                        @foreach($trackedOrder->serialNumbers as $sn)
                            <span class="badge badge-primary font-mono">
                                {{ $sn->sn_code }} ({{ $sn->status }})
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
