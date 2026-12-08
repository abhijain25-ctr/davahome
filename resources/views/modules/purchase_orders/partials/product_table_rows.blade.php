@forelse($products as $index => $product)
    @php
        $pId = $product->id;
        $hasDraftQty = isset($draftQtyMap[$pId]) && $draftQtyMap[$pId] > 0;
        $draftQtyVal = $hasDraftQty ? $draftQtyMap[$pId] : '';

        $latestBatch = $product->batches->where('stock_qty', '>', 0)->first() ?? $product->batches->first();
        $mrpVal = (float) ($latestBatch->mrp ?? $product->mrp ?? 0);
        $dpriceVal = (float) ($latestBatch->selling_price ?? $product->mrp ?? 0);

        $whStock = (int) ($product->warehouse_stock ?? 0);
        $outletStock = (int) ($latestBatch->stock_qty ?? 0);
    @endphp
    <tr id="po_row_{{ $pId }}" class="po-item-row {{ $hasDraftQty ? 'selected-row' : '' }}">
        <!-- 1. CHECKBOX -->
        <td class="text-center">
            <input class="form-check-input po-row-checkbox" 
                   type="checkbox" 
                   id="chk_{{ $pId }}"
                   data-product-id="{{ $pId }}"
                   {{ $hasDraftQty ? 'checked' : '' }}
                   onchange="toggleRowSelection({{ $pId }})">
        </td>

        <!-- 2. SR. NO. -->
        <td class="text-center font-monospace fw-bold">{{ $products->firstItem() + $index }}</td>

        <!-- 3. PRODUCT CODE -->
        <td>
            <span class="badge bg-light text-dark border font-monospace">{{ $product->product_code ?? 'DAV-'.$pId }}</span>
        </td>

        <!-- 4. PRODUCT NAME -->
        <td>
            <strong class="text-dark d-block fs-7">{{ $product->name }}</strong>
        </td>

        <!-- 5. SALT / COMPOSITION -->
        <td>
            <small class="text-muted extra-small d-block">{{ $product->composition ?? 'Generic Salt' }}</small>
        </td>

        <!-- 6. PACK SIZE -->
        <td>
            <span class="badge bg-light text-secondary border extra-small">{{ $product->pack_size ?? '10 Tab' }}</span>
        </td>

        <!-- 7. ORDER QUANTITY -->
        <td class="text-center">
            <input type="number" 
                   id="qty_{{ $pId }}" 
                   class="form-control form-control-sm po-qty-input mx-auto" 
                   value="{{ $draftQtyVal }}"
                   min="1" 
                   max="{{ $whStock }}"
                   placeholder="0"
                   {{ $hasDraftQty ? '' : 'disabled' }}
                   data-mrp="{{ $mrpVal }}"
                   data-dprice="{{ $dpriceVal }}"
                   data-product-id="{{ $pId }}"
                   data-wh-stock="{{ $whStock }}"
                   data-product-name="{{ $product->name }}"
                   oninput="updateRowTotal({{ $pId }})"
                   onpaste="handleQtyPaste(event, {{ $pId }})"
                   onchange="saveRequisitionDraft(true)">
            <span class="po-secondary-stock">
                Warehouse: <strong class="text-primary">{{ $whStock }}</strong> | Outlet: <strong>{{ $outletStock }}</strong>
            </span>
        </td>

        <!-- 8. MRP -->
        <td class="text-end font-monospace">
            ₹{{ number_format($mrpVal, 2) }}
        </td>

        <!-- 9. DISCOUNT PRICE -->
        <td class="text-end font-monospace fw-bold text-dark">
            ₹{{ number_format($dpriceVal, 2) }}
        </td>
    </tr>
@empty
    <tr>
        <td colspan="9" class="text-center text-muted py-4">
            <i class="bi bi-inbox fs-3 d-block mb-1"></i>
            No products found matching your search.
        </td>
    </tr>
@endforelse
