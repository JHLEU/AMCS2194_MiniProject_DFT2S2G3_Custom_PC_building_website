// jQuery Application Helper (requires public/js/vendor/jquery-3.7.1.min.js loaded first)
$(function () {
    // Send the CSRF token with every jQuery AJAX request (needed for POST routes in web.php)
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
    });

    // Escape untrusted text before inserting it as HTML
    function esc(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function formatMoney(value) {
        return Number(value || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    // 1. Quick-fill login helper chips
    $('.chip[data-login]').on('click', function () {
        $('#login').val($(this).data('login'));
        $('#password').val($(this).data('password') || 'password123');
    });

    // 2. Auto-dismiss alerts after 5 seconds
    setTimeout(function () {
        $('.alert-dismissible').fadeOut(500, function () {
            $(this).remove();
        });
    }, 5000);

    // 3. Table Real-Time Filter / Search
    $('[data-table-search]').each(function () {
        const $table = $($(this).data('table-search'));
        if (!$table.length) return;

        $(this).on('input', function () {
            const query = $(this).val().toLowerCase().trim();
            $table.find('tbody tr').each(function () {
                $(this).toggle($(this).text().toLowerCase().includes(query));
            });
        });
    });

    // 4. Serial Number Single vs Bulk toggle
    const $singleSection = $('#single-sn-section');
    const $bulkSection = $('#bulk-sn-section');

    if ($singleSection.length && $bulkSection.length) {
        $('input[name="mode"]').on('change', function () {
            const isBulk = $(this).val() === 'bulk';
            $singleSection.toggle(!isBulk);
            $bulkSection.toggle(isBulk);
        });
    }

    // 5. Restock Order Dynamic Item Builder
    const $restockForm = $('#restock-order-form');
    const $restockSupplierSelect = $('#restock-supplier-select');
    const $restockItemsContainer = $('#restock-items-table-body');
    const $grandTotal = $('#restock-grand-total');
    let currentSupplierProducts = [];

    function updateGrandTotal() {
        let total = 0;
        $('.item-subtotal-input').each(function () {
            total += parseFloat($(this).val()) || 0;
        });
        $grandTotal.text(formatMoney(total));
    }

    function loadSupplierProducts(supplierId) {
        const baseUrl = $restockForm.data('supplier-products-url');
        if (!supplierId || !baseUrl) {
            currentSupplierProducts = [];
            return $.Deferred().resolve().promise();
        }

        return $.getJSON(baseUrl, { supplier_id: supplierId })
            .done(function (data) {
                currentSupplierProducts = (data.success && Array.isArray(data.products)) ? data.products : [];
            })
            .fail(function () {
                currentSupplierProducts = [];
            });
    }

    function recalcRestockRow($row) {
        const q = parseInt($row.find('.item-qty').val(), 10) || 0;
        const c = parseFloat($row.find('.item-cost').val()) || 0;
        $row.find('.item-subtotal-input').val((q * c).toFixed(2));
        updateGrandTotal();
    }

    function appendRestockRow(preselectedProductId) {
        const rowIndex = $restockItemsContainer.children().length;

        let productOptionsHtml = '<option value="">-- Choose Hardware Product --</option>';
        if (currentSupplierProducts.length > 0) {
            $.each(currentSupplierProducts, function (_, p) {
                const selectedAttr = Number(p.product_id) === Number(preselectedProductId) ? 'selected' : '';
                productOptionsHtml += `<option value="${esc(p.product_id)}" data-price="${esc(p.agreed_unit_price)}" ${selectedAttr}>${esc(p.product_name)} (${esc(p.product_category)}) - Agreed: RM ${Number(p.agreed_unit_price).toFixed(2)}</option>`;
            });
        } else if ($('#global-products-template').length) {
            productOptionsHtml = $('#global-products-template').html();
        }

        const $row = $(`
            <tr>
                <td>
                    <select name="items[${rowIndex}][product_id]" class="form-input product-select" required>
                        ${productOptionsHtml}
                    </select>
                </td>
                <td style="width: 130px;">
                    <input type="number" name="items[${rowIndex}][quantity]" class="form-input item-qty" min="1" value="1" required>
                </td>
                <td style="width: 170px;">
                    <input type="number" step="0.01" name="items[${rowIndex}][unit_cost]" class="form-input item-cost" min="0" value="0.00" required>
                </td>
                <td style="width: 170px;">
                    <input type="number" step="0.01" class="form-input item-subtotal-input" value="0.00" readonly style="opacity: 0.85; font-weight: 600;">
                </td>
                <td style="width: 50px; text-align: center;">
                    <button type="button" class="btn btn-outline btn-sm remove-row-btn" style="color: var(--danger);" title="Remove Line">&times;</button>
                </td>
            </tr>
        `);

        $restockItemsContainer.append($row);

        const $prodSelect = $row.find('.product-select');
        if ($prodSelect.val()) {
            const agreed = $prodSelect.find('option:selected').data('price');
            if (agreed !== undefined && agreed !== '') {
                $row.find('.item-cost').val(parseFloat(agreed).toFixed(2));
            }
        }
        recalcRestockRow($row);
    }

    if ($restockItemsContainer.length) {
        $restockItemsContainer.on('change', '.product-select', function () {
            const $row = $(this).closest('tr');
            const agreed = $(this).find('option:selected').data('price');
            if (agreed !== undefined && agreed !== '') {
                $row.find('.item-cost').val(parseFloat(agreed).toFixed(2));
            }
            recalcRestockRow($row);
        });

        $restockItemsContainer.on('input', '.item-qty, .item-cost', function () {
            recalcRestockRow($(this).closest('tr'));
        });

        $restockItemsContainer.on('click', '.remove-row-btn', function () {
            $(this).closest('tr').remove();
            updateGrandTotal();
        });
    }

    if ($restockSupplierSelect.length && $restockItemsContainer.length) {
        const preselectedProd = parseInt($restockForm.data('preselected-product') || 0, 10);
        loadSupplierProducts($restockSupplierSelect.val()).always(function () {
            if ($restockItemsContainer.children().length === 0) {
                appendRestockRow(preselectedProd);
            } else {
                updateGrandTotal();
            }
        });

        $restockSupplierSelect.on('change', function () {
            loadSupplierProducts($(this).val());
        });
    }

    $('#add-restock-item-btn').on('click', function () {
        if ($restockItemsContainer.length) appendRestockRow(0);
    });

    // 6. Default cost auto-fill (Serial Number registration & Supplier mapping forms)
    $('#serial-product-select').on('change', function () {
        const defaultCost = $(this).find('option:selected').data('cost');
        const $costInput = $('#batch-cost-input');
        if (defaultCost !== undefined && !$costInput.val()) {
            $costInput.val(parseFloat(defaultCost).toFixed(2));
        }
    });

    $('#mapping-product-select').on('change', function () {
        const defaultCost = $(this).find('option:selected').data('cost');
        if (defaultCost !== undefined) {
            $('#mapping-price-input').val(parseFloat(defaultCost).toFixed(2));
        }
    });
});
