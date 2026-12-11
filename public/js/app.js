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

    // 5. Restock Order Dynamic Item Builder (Category -> Brand -> Component)
    const $restockForm = $('#restock-order-form');
    const $restockSupplierSelect = $('#restock-supplier-select');
    const $restockItemsContainer = $('#restock-items-table-body');
    const $grandTotal = $('#restock-grand-total');
    let supplierMappingsById = {};
    let catalogProducts = [];
    let catalogCategories = [];
    let nextRestockRowIndex = $restockItemsContainer.length ? $restockItemsContainer.children().length : 0;

    try {
        const rawCatalog = $('#restock-catalog-json').text();
        if (rawCatalog) catalogProducts = JSON.parse(rawCatalog);
    } catch (_) {
        catalogProducts = [];
    }

    try {
        const rawCategories = $('#restock-categories-json').text();
        if (rawCategories) catalogCategories = JSON.parse(rawCategories);
    } catch (_) {
        catalogCategories = [];
    }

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
            supplierMappingsById = {};
            return $.Deferred().resolve().promise();
        }

        return $.getJSON(baseUrl, { supplier_id: supplierId })
            .done(function (data) {
                const map = {};
                if (data.success && Array.isArray(data.products)) {
                    $.each(data.products, function (_, item) {
                        map[Number(item.product_id)] = item;
                    });
                }
                supplierMappingsById = map;
            })
            .fail(function () {
                supplierMappingsById = {};
            });
    }

    function recalcRestockRow($row) {
        const q = parseInt($row.find('.item-qty').val(), 10) || 0;
        const c = parseFloat($row.find('.item-cost').val()) || 0;
        $row.find('.item-subtotal-input').val((q * c).toFixed(2));
        updateGrandTotal();
    }

    function getBrandsForCategory(category) {
        if (!category) return [];
        const seen = {};
        const brands = [];
        $.each(catalogProducts, function (_, p) {
            if (p.category === category && p.brand && !seen[p.brand]) {
                seen[p.brand] = true;
                brands.push(p.brand);
            }
        });
        return brands.sort();
    }

    function getComponentsFor(category, brand) {
        if (!category || !brand) return [];
        return $.grep(catalogProducts, function (p) {
            return p.category === category && p.brand === brand;
        });
    }

    function buildComponentOptionsHtml(category, brand, selectedProductId) {
        const components = getComponentsFor(category, brand);
        let html = '<option value="">-- Choose Component --</option>';
        $.each(components, function (_, p) {
            const mapping = supplierMappingsById[Number(p.id)];
            const unitPrice = mapping ? Number(mapping.agreed_unit_price) : Number(p.cost_price);
            const priceLabel = mapping
                ? `Agreed: RM ${unitPrice.toFixed(2)}` + (mapping.supplier_sku ? ` (${esc(mapping.supplier_sku)})` : '')
                : `Catalog: RM ${unitPrice.toFixed(2)}`;
            const selectedAttr = Number(p.id) === Number(selectedProductId) ? 'selected' : '';
            html += `<option value="${esc(p.id)}" data-price="${unitPrice.toFixed(2)}" ${selectedAttr}>${esc(p.name)} - ${priceLabel}</option>`;
        });
        return html;
    }

    function refreshAllRowComponentPricing(applyAgreedPrices) {
        $restockItemsContainer.children('tr').each(function () {
            const $row = $(this);
            const category = $row.find('.item-category-select').val();
            const brand = $row.find('.item-brand-select').val();
            const $prodSelect = $row.find('.product-select');
            const currentProdId = $prodSelect.val();

            if (!category || !brand || $prodSelect.prop('disabled')) {
                return;
            }

            $prodSelect.html(buildComponentOptionsHtml(category, brand, currentProdId));

            if (applyAgreedPrices && currentProdId) {
                const mapping = supplierMappingsById[Number(currentProdId)];
                if (mapping) {
                    $row.find('.item-cost').val(Number(mapping.agreed_unit_price).toFixed(2));
                    recalcRestockRow($row);
                }
            }
        });
    }

    function appendRestockRow() {
        const rowIndex = nextRestockRowIndex++;
        let categoryOptions = '<option value="">-- Category --</option>';
        $.each(catalogCategories, function (_, cat) {
            categoryOptions += `<option value="${esc(cat)}">${esc(cat)}</option>`;
        });

        const $row = $(`
            <tr>
                <td style="width: 160px;">
                    <select class="form-input item-category-select" aria-label="Category">
                        ${categoryOptions}
                    </select>
                </td>
                <td style="width: 160px;">
                    <select class="form-input item-brand-select" aria-label="Brand" disabled>
                        <option value="">-- Select Category --</option>
                    </select>
                </td>
                <td style="min-width: 240px;">
                    <select name="items[${rowIndex}][product_id]" class="form-input product-select" aria-label="Hardware Component" required disabled>
                        <option value="">-- Select Brand --</option>
                    </select>
                </td>
                <td style="width: 110px;">
                    <input type="number" name="items[${rowIndex}][quantity]" class="form-input item-qty" min="1" value="1" required>
                </td>
                <td style="width: 145px;">
                    <input type="number" step="0.01" name="items[${rowIndex}][unit_cost]" class="form-input item-cost" min="0" value="0.00" required>
                </td>
                <td style="width: 145px;">
                    <input type="number" step="0.01" class="form-input item-subtotal-input" value="0.00" readonly style="opacity: 0.85; font-weight: 600;">
                </td>
                <td style="width: 48px; text-align: center;">
                    <button type="button" class="btn btn-outline btn-sm remove-row-btn" style="color: var(--danger);" title="Remove Line">&times;</button>
                </td>
            </tr>
        `);

        $restockItemsContainer.append($row);
        recalcRestockRow($row);
    }

    if ($restockItemsContainer.length) {
        $restockItemsContainer.on('change', '.item-category-select', function () {
            const $row = $(this).closest('tr');
            const category = $(this).val();
            const $brandSelect = $row.find('.item-brand-select');
            const $prodSelect = $row.find('.product-select');

            if (!category) {
                $brandSelect.html('<option value="">-- Select Category --</option>').prop('disabled', true);
            } else {
                let brandHtml = '<option value="">-- Brand --</option>';
                $.each(getBrandsForCategory(category), function (_, brand) {
                    brandHtml += `<option value="${esc(brand)}">${esc(brand)}</option>`;
                });
                $brandSelect.html(brandHtml).prop('disabled', false);
            }

            $prodSelect.html('<option value="">-- Select Brand --</option>').prop('disabled', true);
            $row.find('.item-cost').val('0.00');
            recalcRestockRow($row);
        });

        $restockItemsContainer.on('change', '.item-brand-select', function () {
            const $row = $(this).closest('tr');
            const category = $row.find('.item-category-select').val();
            const brand = $(this).val();
            const $prodSelect = $row.find('.product-select');

            if (!category || !brand) {
                $prodSelect.html('<option value="">-- Select Brand --</option>').prop('disabled', true);
            } else {
                $prodSelect.html(buildComponentOptionsHtml(category, brand, 0)).prop('disabled', false);
            }

            $row.find('.item-cost').val('0.00');
            recalcRestockRow($row);
        });

        $restockItemsContainer.on('change', '.product-select', function () {
            const $row = $(this).closest('tr');
            const agreed = $(this).find('option:selected').data('price');
            if (agreed !== undefined && agreed !== '') {
                $row.find('.item-cost').val(parseFloat(agreed).toFixed(2));
            } else {
                $row.find('.item-cost').val('0.00');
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
        const isEditMode = $restockForm.data('mode') === 'edit';
        loadSupplierProducts($restockSupplierSelect.val()).always(function () {
            if ($restockItemsContainer.children().length === 0) {
                appendRestockRow();
            } else {
                refreshAllRowComponentPricing(!isEditMode);
                updateGrandTotal();
            }
        });

        $restockSupplierSelect.on('change', function () {
            loadSupplierProducts($(this).val()).always(function () {
                refreshAllRowComponentPricing(true);
            });
        });
    }

    $('#add-restock-item-btn').on('click', function () {
        if ($restockItemsContainer.length) appendRestockRow();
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
