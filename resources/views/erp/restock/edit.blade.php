@extends('layouts.erp')

@section('title', 'Edit Restock Order: ' . $order->order_code)
@section('page-title', 'Edit Restock Purchase Order')

@section('content')
<script type="application/json" id="restock-categories-json">@json($categories)</script>
<script type="application/json" id="restock-catalog-json">@json($catalogProducts)</script>

<div class="card" style="max-width: 1140px; margin: 0 auto;">
    <div class="card-header">
        <span class="card-title" style="margin: 0;">Edit Pending Purchase Order: <span class="font-mono" style="color: var(--accent);">{{ $order->order_code }}</span></span>
        <a href="{{ route('erp.restock.show', $order) }}" class="btn btn-outline btn-sm">&larr; Back to Order</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger" style="margin-top: 16px;">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ route('erp.restock.update', $order) }}" method="POST" id="restock-order-form" style="margin-top: 20px;" data-supplier-products-url="{{ route('erp.restock.supplier-products') }}" data-preselected-product="0" data-mode="edit">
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
                            <th style="width: 160px;">Category</th>
                            <th style="width: 160px;">Brand</th>
                            <th style="min-width: 240px;">Hardware Component</th>
                            <th style="width: 110px;">Quantity</th>
                            <th style="width: 145px;">Unit Cost (RM)</th>
                            <th style="width: 145px;">Line Subtotal</th>
                            <th style="width: 48px;"></th>
                        </tr>
                    </thead>
                    <tbody id="restock-items-table-body">
                        @php $catalogCollection = collect($catalogProducts); @endphp
                        @foreach($order->items as $idx => $item)
                            @php
                                $itemCategory = $item->product?->category ?? '';
                                $rawBrand = trim((string) ($item->product?->brand ?? ''));
                                $itemBrand = $rawBrand !== '' ? $rawBrand : 'Generic';
                                $rowBrands = $itemCategory !== ''
                                    ? $catalogCollection->where('category', $itemCategory)->pluck('brand')->unique()->sort()->values()
                                    : collect();
                                $rowComponents = ($itemCategory !== '' && $itemBrand !== '')
                                    ? $catalogCollection->where('category', $itemCategory)->where('brand', $itemBrand)->values()
                                    : collect();
                            @endphp
                            <tr>
                                <td style="width: 160px;">
                                    <select class="form-input item-category-select" aria-label="Category">
                                        <option value="">-- Category --</option>
                                        @foreach($categories as $cat)
                                            <option value="{{ $cat }}" {{ $itemCategory === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td style="width: 160px;">
                                    <select class="form-input item-brand-select" aria-label="Brand" {{ $itemCategory === '' ? 'disabled' : '' }}>
                                        <option value="">-- Brand --</option>
                                        @foreach($rowBrands as $brandOption)
                                            <option value="{{ $brandOption }}" {{ $itemBrand === $brandOption ? 'selected' : '' }}>{{ $brandOption }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td style="min-width: 240px;">
                                    <select name="items[{{ $idx }}][product_id]" class="form-input product-select" aria-label="Hardware Component" required {{ ($itemCategory === '' || $itemBrand === '') ? 'disabled' : '' }}>
                                        <option value="">-- Choose Component --</option>
                                        @foreach($rowComponents as $comp)
                                            <option value="{{ $comp['id'] }}" data-price="{{ $comp['cost_price'] }}" {{ (int) $item->product_id === (int) $comp['id'] ? 'selected' : '' }}>
                                                {{ $comp['name'] }} - Catalog: RM {{ number_format((float) $comp['cost_price'], 2) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td style="width: 110px;">
                                    <input type="number" name="items[{{ $idx }}][quantity]" class="form-input item-qty" min="1" value="{{ (int) $item->quantity }}" required>
                                </td>
                                <td style="width: 145px;">
                                    <input type="number" step="0.01" name="items[{{ $idx }}][unit_cost]" class="form-input item-cost" min="0" value="{{ number_format((float) $item->unit_cost, 2, '.', '') }}" required>
                                </td>
                                <td style="width: 145px;">
                                    <input type="number" step="0.01" class="form-input item-subtotal-input" value="{{ number_format((float) $item->subtotal, 2, '.', '') }}" readonly style="opacity: 0.85; font-weight: 600;">
                                </td>
                                <td style="width: 48px; text-align: center;">
                                    <button type="button" class="btn btn-outline btn-sm remove-row-btn" style="color: var(--danger);" title="Remove Line">&times;</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="background: rgba(15, 23, 42, 0.6); font-weight: 700;">
                            <td colspan="5" class="text-right" style="padding: 14px;">Grand Total Purchase Cost:</td>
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
