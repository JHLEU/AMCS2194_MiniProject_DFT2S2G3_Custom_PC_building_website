@extends('layouts.erp')

@section('title', 'Edit Restock Order: ' . $order->order_code)
@section('page-title', 'Edit Restock Purchase Order')

@section('content')
<!-- Hidden template select for dynamically added rows -->
<select id="global-products-template" style="display: none;">
    <option value="">-- Choose Hardware Product --</option>
    @foreach($allProducts as $p)
        <option value="{{ $p->id }}" data-price="{{ $p->cost_price }}">
            {{ $p->name }} ({{ $p->category }}) - Catalog: RM {{ number_format((float) $p->cost_price, 2) }}
        </option>
    @endforeach
</select>

<div class="card" style="max-width: 980px; margin: 0 auto;">
    <div class="card-header">
        <span class="card-title" style="margin: 0;">Edit Pending Purchase Order: <span class="font-mono" style="color: var(--accent);">{{ $order->order_code }}</span></span>
        <a href="{{ route('erp.restock.show', $order) }}" class="btn btn-outline btn-sm">&larr; Back to Order</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger" style="margin-top: 16px;">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ route('erp.restock.update', $order) }}" method="POST" id="restock-order-form" style="margin-top: 20px;" data-supplier-products-url="{{ route('erp.restock.supplier-products') }}" data-preselected-product="0">
        @csrf
        @method('PUT')
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Vendor / Supplier *</label>
                <select name="supplier_id" id="restock-supplier-select" class="form-input" required>
                    <option value="">-- Choose Supplier --</option>
                    @foreach($suppliers as $s)
                        <option value="{{ $s->id }}" {{ (int) old('supplier_id', $order->supplier_id) === (int) $s->id ? 'selected' : '' }}>
                            {{ $s->company_name }} ({{ (int) $s->mapped_products_count }} mapped products)
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Order Date *</label>
                <input type="date" name="order_date" class="form-input" value="{{ old('order_date', $order->order_date?->format('Y-m-d')) }}" required>
            </div>

            <div class="form-group">
                <label class="form-label">Expected Delivery Date</label>
                <input type="date" name="expected_date" class="form-input" value="{{ old('expected_date', $order->expected_date?->format('Y-m-d')) }}">
            </div>

            <div class="form-group">
                <label class="form-label">Order Notes / Purchase Instructions</label>
                <input type="text" name="notes" class="form-input" value="{{ old('notes', $order->notes) }}" placeholder="e.g., Urgent restock for weekend custom builds">
            </div>
        </div>

        <!-- Line Items Table -->
        <div style="margin-top: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <h3 style="font-size: 1rem; font-weight: 700; color: #fff;">Purchase Order Line Items</h3>
                <button type="button" id="add-restock-item-btn" class="btn btn-outline btn-sm">+ Add Item Row</button>
            </div>

            <div class="table-responsive" style="border: 1px solid var(--border-color); border-radius: var(--radius-md);">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Hardware Product</th>
                            <th style="width: 130px;">Quantity</th>
                            <th style="width: 170px;">Unit Cost (RM)</th>
                            <th style="width: 170px;">Line Subtotal</th>
                            <th style="width: 50px;"></th>
                        </tr>
                    </thead>
                    <tbody id="restock-items-table-body">
                        @foreach($order->items as $idx => $item)
                            <tr>
                                <td>
                                    <select name="items[{{ $idx }}][product_id]" class="form-input product-select" required>
                                        <option value="">-- Choose Hardware Product --</option>
                                        @foreach($allProducts as $p)
                                            <option value="{{ $p->id }}" data-price="{{ $p->cost_price }}" {{ (int) $item->product_id === (int) $p->id ? 'selected' : '' }}>
                                                {{ $p->name }} ({{ $p->category }}) - Catalog: RM {{ number_format((float) $p->cost_price, 2) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td style="width: 130px;">
                                    <input type="number" name="items[{{ $idx }}][quantity]" class="form-input item-qty" min="1" value="{{ (int) $item->quantity }}" required>
                                </td>
                                <td style="width: 170px;">
                                    <input type="number" step="0.01" name="items[{{ $idx }}][unit_cost]" class="form-input item-cost" min="0" value="{{ number_format((float) $item->unit_cost, 2, '.', '') }}" required>
                                </td>
                                <td style="width: 170px;">
                                    <input type="number" step="0.01" class="form-input item-subtotal-input" value="{{ number_format((float) $item->subtotal, 2, '.', '') }}" readonly style="opacity: 0.85; font-weight: 600;">
                                </td>
                                <td style="width: 50px; text-align: center;">
                                    <button type="button" class="btn btn-outline btn-sm remove-row-btn" style="color: var(--danger);" title="Remove Line">&times;</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="background: rgba(15, 23, 42, 0.6); font-weight: 700;">
                            <td colspan="3" class="text-right" style="padding: 14px;">Grand Total Purchase Cost:</td>
                            <td class="font-mono" style="font-size: 1.1rem; color: var(--accent); padding: 14px;">
                                RM <span id="restock-grand-total">{{ number_format((float) $order->total_amount, 2) }}</span>
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div style="margin-top: 24px; display: flex; justify-content: flex-end; gap: 10px;">
            <a href="{{ route('erp.restock.show', $order) }}" class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
    </form>
</div>
@endsection
