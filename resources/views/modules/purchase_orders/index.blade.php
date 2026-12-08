@extends('layouts.app')

@section('title', 'Outlet Purchase Order / Stock Requisition - DAVAHOME')

@section('content')
<style>
.po-workspace-card {
    background: #ffffff;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
}

.po-table th {
    background-color: #0f172a !important;
    color: #ffffff !important;
    font-size: 0.775rem;
    font-weight: 700;
    text-transform: uppercase;
    padding: 8px 10px !important;
    vertical-align: middle;
}

.po-table td {
    padding: 8px 10px !important;
    vertical-align: middle;
    font-size: 0.85rem;
}

.po-table tr.selected-row {
    background-color: #f0fdf4 !important;
}

.po-qty-input {
    width: 85px;
    font-weight: 700;
    text-align: center;
    font-family: monospace;
    font-size: 0.95rem;
}

.po-qty-input:disabled {
    background-color: #f8fafc;
    color: #94a3b8;
}

.po-secondary-stock {
    font-size: 0.7rem;
    color: #475569;
    display: block;
    margin-top: 2px;
}
</style>

<div class="container-fluid p-0">

    <!-- TOP APPLICATION HEADER BANNER -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h4 class="fw-extrabold m-0 text-dark">
                    <i class="bi bi-cart-check-fill text-success me-2"></i> PURCHASE ORDER
                </h4>
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 fw-bold">
                    <i class="bi bi-shop me-1"></i> {{ strtoupper($storeName) }}
                </span>
                <span class="badge bg-dark text-white font-monospace">
                    {{ $storeCode }}
                </span>
            </div>
            <p class="text-muted small mb-0">
                Stock Requisition & Daily Shortage Planning &bull; State: <strong>{{ $storeState }}</strong> &bull; GSTIN: <strong>{{ $storeGstin }}</strong>
            </p>
        </div>

        <!-- ACTION BUTTONS -->
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-outline-danger fw-bold btn-sm px-3 shadow-sm" onclick="clearRequisitionDraft()">
                <i class="bi bi-trash me-1"></i> CLEAR DRAFT
            </button>
            <a href="{{ route('outlet-po.my-drafts') }}" class="btn btn-outline-warning text-dark fw-bold btn-sm px-3 shadow-sm">
                <i class="bi bi-journal-bookmark me-1"></i> MY DRAFTS
            </a>
            <a href="{{ route('outlet-po.my-orders') }}" class="btn btn-dark fw-bold btn-sm px-3 shadow-sm">
                <i class="bi bi-journal-text me-1"></i> MY ORDERS HISTORY
            </a>
            <button type="button" class="btn btn-warning fw-bold btn-sm px-3 shadow-sm text-dark btn-save-draft" onclick="saveRequisitionDraft(false)">
                <i class="bi bi-save-fill me-1"></i> SAVE AS DRAFT
            </button>
            <button type="button" class="btn btn-success fw-bold btn-sm px-4 shadow-sm" style="background-color: #16833B !important;" onclick="submitRequisitionOrder()">
                <i class="bi bi-send-fill me-1"></i> SUBMIT ORDER
            </button>
        </div>
    </div>

    <!-- DRAFT STATUS NOTIFICATION BAR -->
    <div id="draftNotificationAlert" class="alert alert-info border-info d-flex align-items-center justify-content-between py-2 px-3 mb-3 {{ $activeDraft ? '' : 'd-none' }}">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-bookmark-check-fill fs-5 text-primary"></i>
            <div>
                <strong>Active Requisition Draft #<span id="activeDraftNo" data-order-id="{{ $activeDraft->id ?? '' }}">{{ $activeDraft->order_number ?? '' }}</span></strong>
                <span class="text-muted extra-small ms-2">Last saved: <span id="activeDraftSavedAt">{{ $activeDraft ? date('d-m-Y h:i A', strtotime($activeDraft->updated_at)) : '' }}</span></span>
            </div>
        </div>
        <div class="d-flex align-items-center gap-3 font-monospace">
            <span>Items: <strong id="activeDraftItemsCount">{{ $activeDraft->total_items ?? 0 }}</strong></span>
            <span>Total Qty: <strong id="activeDraftTotalQty">{{ $activeDraft->total_qty ?? 0 }}</strong></span>
            <span>Net Est: <strong id="activeDraftNetAmt">₹ {{ number_format($activeDraft->total_discount_amount ?? 0, 2) }}</strong></span>
        </div>
    </div>

    <!-- SEARCH & FILTER TOOLBAR -->
    <div class="po-workspace-card p-3 mb-3">
        <form method="GET" action="{{ route('outlet-po.index') }}" id="poSearchForm" class="row g-2 align-items-center" onsubmit="event.preventDefault(); triggerLiveSearch(0);">
            <div class="col-md-6">
                <div class="input-group position-relative">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" 
                           name="search" 
                           id="poSearchInput"
                           class="form-control border-start-0 ps-0" 
                           placeholder="Live Search by Product Name, Code, Generic/Salt Composition..."
                           value="{{ request('search') }}"
                           autocomplete="off">
                    <div class="position-absolute end-0 top-50 translate-middle-y me-3 d-flex align-items-center gap-1" style="z-index: 10;">
                        <span class="spinner-border spinner-border-sm text-success d-none" id="poSearchSpinner" role="status"></span>
                        <small class="text-muted extra-small d-none" id="poSearchStatusText">Searching...</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <select name="sort" id="poSortSelect" class="form-select" onchange="triggerLiveSearch(0)">
                    <option value="name_asc" {{ request('sort') === 'name_asc' ? 'selected' : '' }}>Sort: Product Name A–Z</option>
                    <option value="stock_low" {{ request('sort') === 'stock_low' ? 'selected' : '' }}>Sort: Low Warehouse Stock</option>
                    <option value="stock_high" {{ request('sort') === 'stock_high' ? 'selected' : '' }}>Sort: High Warehouse Stock</option>
                    <option value="code" {{ request('sort') === 'code' ? 'selected' : '' }}>Sort: Product Code</option>
                </select>
            </div>
            <div class="col-md-3 text-end d-flex gap-2 justify-content-end">
                <button type="button" class="btn btn-outline-danger fw-bold px-3" onclick="resetLiveSearch()">Reset</button>
            </div>
        </form>
    </div>

    <!-- REQUISITION ORDER TABLE (EXACT 9 SPECIFIED COLUMNS) -->
    <div class="po-workspace-card overflow-hidden mb-3">
        <div class="table-responsive">
            <table class="table table-bordered align-middle po-table mb-0">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 4%;">
                            <input class="form-check-input" type="checkbox" id="selectAllPoCheckbox" onclick="toggleSelectAllRows(this)">
                        </th>
                        <th class="text-center" style="width: 5%;">SR. NO.</th>
                        <th style="width: 11%;">PRODUCT CODE</th>
                        <th style="width: 25%;">PRODUCT NAME</th>
                        <th style="width: 20%;">SALT / COMPOSITION</th>
                        <th style="width: 10%;">PACK SIZE</th>
                        <th class="text-center" style="width: 12%;">ORDER QUANTITY</th>
                        <th class="text-end" style="width: 8%;">MRP</th>
                        <th class="text-end" style="width: 9%;">DISCOUNT PRICE</th>
                    </tr>
                </thead>
                <tbody id="poTableBody">
                    @include('modules.purchase_orders.partials.product_table_rows')
                </tbody>
            </table>
        </div>

        <div class="p-3 border-top d-flex justify-content-between align-items-center bg-light">
            <div id="poShowingInfo">
                Showing {{ $products->firstItem() ?? 0 }} to {{ $products->lastItem() ?? 0 }} of {{ $products->total() }} available warehouse items
            </div>
            <div id="poPaginationContainer">
                {{ $products->withQueryString()->links() }}
            </div>
        </div>
    </div>

    <!-- BOTTOM REQUISITION SUMMARY BAR -->
    <div class="po-workspace-card p-3 d-flex align-items-center justify-content-between bg-dark text-white">
        <div class="d-flex align-items-center gap-4">
            <div>
                <span class="text-muted extra-small uppercase d-block">Selected Products</span>
                <strong class="fs-5 font-monospace text-warning" id="barSelectedCount">0 Items</strong>
            </div>
            <div>
                <span class="text-muted extra-small uppercase d-block">Total Order Units</span>
                <strong class="fs-5 font-monospace text-info" id="barTotalUnits">0 Qty</strong>
            </div>
            <div>
                <span class="text-muted extra-small uppercase d-block">Est. Requisition Value</span>
                <strong class="fs-5 font-monospace text-success" id="barTotalNet">₹ 0.00</strong>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-success fw-bold px-4" style="background-color: #16833B !important;" onclick="submitRequisitionOrder()">
                <i class="bi bi-send-fill me-1"></i> Submit Purchase Order
            </button>
        </div>
    </div>
</div>

<!-- DAVAHOME BRANDED SUBMIT PURCHASE ORDER CONFIRMATION MODAL -->
<div class="modal fade" id="submitPoModal" tabindex="-1" aria-labelledby="submitPoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header text-white" style="background-color: #0A3C23; border-bottom: 3px solid #16833B;">
                <h5 class="modal-title fw-bold fs-6 d-flex align-items-center" id="submitPoModalLabel">
                    <i class="bi bi-cart-check-fill text-warning me-2 fs-5"></i> SUBMIT PURCHASE ORDER REQUISITION
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light">
                <p class="text-dark fw-semibold mb-3">
                    Are you sure you want to submit this Purchase Order requisition to Central Warehouse?
                </p>
                <div class="bg-white p-3 rounded-3 border mb-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted extra-small uppercase">Target Outlet:</span>
                        <strong class="text-dark font-monospace extra-small">{{ $storeName }} ({{ $storeCode }})</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted extra-small uppercase">Selected Products:</span>
                        <strong class="text-dark font-monospace text-warning-emphasis" id="modalSelectedItems">0 Items</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted extra-small uppercase">Total Requisition Qty:</span>
                        <strong class="text-primary font-monospace" id="modalTotalQty">0 Qty</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted extra-small uppercase">Est. Requisition Value:</span>
                        <strong class="text-success font-monospace" id="modalEstValue">₹ 0.00</strong>
                    </div>
                </div>
                <p class="extra-small text-muted mb-0">
                    <i class="bi bi-info-circle text-primary me-1"></i> Stock availability is verified against Central Warehouse stock. Physical stock movement occurs upon warehouse dispatch.
                </p>
            </div>
            <div class="modal-footer bg-white border-top py-2 px-3 justify-content-between">
                <button type="button" class="btn btn-outline-secondary fw-bold px-4" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i> CANCEL
                </button>
                <button type="button" class="btn btn-success fw-bold px-4" id="confirmSubmitPoBtn" style="background-color: #16833B !important;" onclick="confirmAndSendPurchaseOrder()">
                    <i class="bi bi-send-fill me-1"></i> SUBMIT ORDER
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
// Map storing product selections: { product_id: { qty: order_qty, dprice: price, whStock: stock, name: name } }
let selectedItemsMap = {};

// Initialize state from existing draft server values
@foreach($draftQtyMap as $pId => $qty)
    selectedItemsMap[{{ $pId }}] = { qty: {{ $qty }}, dprice: 0, whStock: 99999, name: '' };
@endforeach

let liveSearchTimer = null;
let activeSearchController = null;

function showPoSuccessToast(message) {
    let toast = document.getElementById('poSuccessToast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'poSuccessToast';
        toast.className = 'alert alert-success alert-dismissible fade show position-fixed top-0 end-0 m-3 shadow-lg';
        toast.style.zIndex = '99999';
        toast.style.maxWidth = '420px';
        toast.style.backgroundColor = '#f0fdf4';
        toast.style.borderColor = '#bbf7d0';
        toast.style.color = '#166534';
        document.body.appendChild(toast);
    }
    toast.innerHTML = `
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-check-circle-fill fs-5 text-success"></i>
            <div><strong>Success:</strong> ${message}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    `;
    toast.style.display = 'block';
    setTimeout(function() {
        if (toast) toast.style.display = 'none';
    }, 5000);
}

window.showDavahomeSuccess = showPoSuccessToast;

function showStockWarningToast(message) {
    let toast = document.getElementById('poStockWarningToast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'poStockWarningToast';
        toast.className = 'alert alert-warning alert-dismissible fade show position-fixed top-0 end-0 m-3 shadow-lg';
        toast.style.zIndex = '99999';
        toast.style.maxWidth = '420px';
        document.body.appendChild(toast);
    }
    toast.innerHTML = `
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-triangle-fill fs-5 text-warning-emphasis"></i>
            <div><strong>Stock Warning:</strong> ${message}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    `;
    toast.style.display = 'block';
    setTimeout(function() {
        if (toast) toast.style.display = 'none';
    }, 6000);
}

function initPoLiveSearch() {
    // Populate initial prices into selectedItemsMap from rendered inputs
    document.querySelectorAll('.po-qty-input').forEach(input => {
        const pId = input.getAttribute('data-product-id');
        const dprice = parseFloat(input.getAttribute('data-dprice')) || 0;
        const whStock = parseInt(input.getAttribute('data-wh-stock')) || 0;
        const pName = input.getAttribute('data-product-name') || '';
        const val = parseInt(input.value) || 0;
        if (val > 0) {
            selectedItemsMap[pId] = { qty: val, dprice: dprice, whStock: whStock, name: pName };
        }
    });

    recalculateSummary();

    // Attach input event listener for true live search without ENTER
    const searchInput = document.getElementById('poSearchInput');
    if (searchInput && !searchInput.hasAttribute('data-live-bound')) {
        searchInput.setAttribute('data-live-bound', 'true');
        
        searchInput.addEventListener('input', function() {
            if (liveSearchTimer) clearTimeout(liveSearchTimer);
            liveSearchTimer = setTimeout(function() {
                triggerLiveSearch(300);
            }, 300);
        });

        // Keydown Enter handler - prevent full page submit, trigger live search
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                triggerLiveSearch(0);
            }
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPoLiveSearch);
} else {
    initPoLiveSearch();
}

function handleQtyPaste(e, pId) {
    setTimeout(function() {
        updateRowTotal(pId);
    }, 20);
}

function toggleRowSelection(pId) {
    const chk = document.getElementById('chk_' + pId);
    const qtyInput = document.getElementById('qty_' + pId);
    const row = document.getElementById('po_row_' + pId);

    if (!qtyInput) return;

    const dprice = parseFloat(qtyInput.getAttribute('data-dprice')) || 0;
    const whStock = parseInt(qtyInput.getAttribute('data-wh-stock')) || 0;
    const pName = qtyInput.getAttribute('data-product-name') || 'Product';

    if (chk && chk.checked) {
        if (whStock <= 0) {
            chk.checked = false;
            qtyInput.disabled = true;
            showStockWarningToast(`"${pName}" currently has 0 available stock in Central Warehouse.`);
            return;
        }

        qtyInput.disabled = false;
        let defaultQty = 10;
        if (whStock < 10) defaultQty = whStock;

        if (!qtyInput.value || parseInt(qtyInput.value) <= 0) {
            qtyInput.value = defaultQty;
        }

        let val = parseInt(qtyInput.value) || defaultQty;
        if (val > whStock) {
            val = whStock;
            qtyInput.value = whStock;
        }

        if (row) row.classList.add('selected-row');
        selectedItemsMap[pId] = { qty: val, dprice: dprice, whStock: whStock, name: pName };
        qtyInput.focus();
    } else {
        qtyInput.value = '';
        qtyInput.disabled = true;
        if (row) row.classList.remove('selected-row');
        delete selectedItemsMap[pId];
    }
    recalculateSummary();
}

function updateRowTotal(pId) {
    const qtyInput = document.getElementById('qty_' + pId);
    const chk = document.getElementById('chk_' + pId);
    const row = document.getElementById('po_row_' + pId);

    if (!qtyInput) return;

    const whStock = parseInt(qtyInput.getAttribute('data-wh-stock')) || 0;
    const pName = qtyInput.getAttribute('data-product-name') || 'Product';
    const dprice = parseFloat(qtyInput.getAttribute('data-dprice')) || 0;

    let val = parseInt(qtyInput.value) || 0;

    if (val < 0) {
        val = 0;
        qtyInput.value = '';
    }

    if (whStock > 0 && val > whStock) {
        val = whStock;
        qtyInput.value = whStock;
        showStockWarningToast(`Maximum available warehouse stock for "${pName}" is ${whStock}. Quantity adjusted to ${whStock}.`);
    } else if (whStock <= 0 && val > 0) {
        val = 0;
        qtyInput.value = '';
        if (chk) chk.checked = false;
        if (row) row.classList.remove('selected-row');
        delete selectedItemsMap[pId];
        showStockWarningToast(`"${pName}" currently has 0 available stock in Central Warehouse.`);
        recalculateSummary();
        return;
    }

    if (val > 0) {
        if (chk) chk.checked = true;
        if (row) row.classList.add('selected-row');
        selectedItemsMap[pId] = { qty: val, dprice: dprice, whStock: whStock, name: pName };
    } else {
        if (chk) chk.checked = false;
        if (row) row.classList.remove('selected-row');
        delete selectedItemsMap[pId];
    }
    recalculateSummary();
}

function toggleSelectAllRows(masterChk) {
    const checkboxes = document.querySelectorAll('.po-row-checkbox');
    checkboxes.forEach(chk => {
        const pId = chk.getAttribute('data-product-id');
        chk.checked = masterChk.checked;
        toggleRowSelection(pId);
    });
}

function applySelectedStateToTable() {
    // Re-apply selectedItemsMap state to table rows after live search AJAX update
    document.querySelectorAll('.po-row-checkbox').forEach(chk => {
        const pId = chk.getAttribute('data-product-id');
        const qtyInput = document.getElementById('qty_' + pId);
        const row = document.getElementById('po_row_' + pId);

        if (selectedItemsMap[pId] && selectedItemsMap[pId].qty > 0) {
            chk.checked = true;
            if (qtyInput) {
                const whStock = parseInt(qtyInput.getAttribute('data-wh-stock')) || selectedItemsMap[pId].whStock;
                let val = selectedItemsMap[pId].qty;
                if (whStock > 0 && val > whStock) {
                    val = whStock;
                    selectedItemsMap[pId].qty = val;
                }
                qtyInput.disabled = false;
                qtyInput.value = val;
            }
            if (row) row.classList.add('selected-row');
        } else {
            chk.checked = false;
            if (qtyInput) {
                qtyInput.disabled = true;
                qtyInput.value = '';
            }
            if (row) row.classList.remove('selected-row');
        }
    });
}

function getSelectedOrderItems() {
    const items = [];
    for (const [pId, info] of Object.entries(selectedItemsMap)) {
        if (info.qty > 0) {
            items.push({
                product_id: parseInt(pId),
                order_qty: info.qty
            });
        }
    }
    return items;
}

function recalculateSummary() {
    let selectedCount = 0;
    let totalUnits = 0;
    let totalNet = 0;

    for (const [pId, info] of Object.entries(selectedItemsMap)) {
        if (info.qty > 0) {
            selectedCount++;
            totalUnits += info.qty;
            totalNet += (info.dprice * info.qty);
        }
    }

    document.getElementById('barSelectedCount').textContent = selectedCount + ' Items';
    document.getElementById('barTotalUnits').textContent = totalUnits + ' Qty';
    document.getElementById('barTotalNet').textContent = '₹ ' + totalNet.toFixed(2);
}

// TRUE LIVE SEARCH ENGINE (NO ENTER REQUIREMENT, DEBOUNCED, STALE REQUEST PROTECTED)
function triggerLiveSearch(delayMs = 0) {
    const searchInput = document.getElementById('poSearchInput');
    const sortSelect = document.getElementById('poSortSelect');
    const spinner = document.getElementById('poSearchSpinner');
    const statusText = document.getElementById('poSearchStatusText');
    const tableBody = document.getElementById('poTableBody');

    const query = searchInput ? searchInput.value.trim() : '';
    const sort = sortSelect ? sortSelect.value : 'name_asc';

    // Show localized searching indicator
    if (spinner) spinner.classList.remove('d-none');
    if (statusText) statusText.classList.remove('d-none');

    // Abort previous in-flight request to prevent stale out-of-order responses
    if (activeSearchController) {
        activeSearchController.abort();
    }
    activeSearchController = new AbortController();

    const fetchUrl = `{{ route('outlet-po.index') }}?search=${encodeURIComponent(query)}&sort=${encodeURIComponent(sort)}&json=1`;

    fetch(fetchUrl, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        },
        signal: activeSearchController.signal
    })
    .then(r => r.json())
    .then(data => {
        if (spinner) spinner.classList.add('d-none');
        if (statusText) statusText.classList.add('d-none');

        if (data.success) {
            // Update table body
            tableBody.innerHTML = data.rows_html;

            // Update URL without page reload
            const newUrl = query ? `?search=${encodeURIComponent(query)}&sort=${encodeURIComponent(sort)}` : `?sort=${encodeURIComponent(sort)}`;
            window.history.replaceState(null, '', newUrl);

            // Update showing info & pagination
            const showingEl = document.getElementById('poShowingInfo');
            if (showingEl) {
                showingEl.innerHTML = `Showing ${data.first_item} to ${data.last_item} of ${data.total} available warehouse items`;
            }

            const pageEl = document.getElementById('poPaginationContainer');
            if (pageEl) {
                pageEl.innerHTML = data.pagination_html;
            }

            // Restore selected items state across search results
            applySelectedStateToTable();
            recalculateSummary();

            // Maintain focus in search input
            if (searchInput) searchInput.focus();
        }
    })
    .catch(err => {
        if (err.name === 'AbortError') return; // Cancelled stale request

        if (spinner) spinner.classList.add('d-none');
        if (statusText) statusText.classList.add('d-none');

        tableBody.innerHTML = `
            <tr>
                <td colspan="9" class="text-center text-danger py-4">
                    <i class="bi bi-exclamation-circle fs-3 d-block mb-1"></i>
                    Unable to load search results. 
                    <button type="button" class="btn btn-sm btn-outline-danger ms-2" onclick="triggerLiveSearch(0)">RETRY</button>
                </td>
            </tr>
        `;
    });
}

function resetLiveSearch() {
    const searchInput = document.getElementById('poSearchInput');
    const sortSelect = document.getElementById('poSortSelect');
    if (searchInput) searchInput.value = '';
    if (sortSelect) sortSelect.value = 'name_asc';
    triggerLiveSearch(0);
}

// PERSISTENT DRAFT SAVE VIA AJAX
function saveRequisitionDraft(silent = false) {
    const saveBtns = document.querySelectorAll('.btn-save-draft');

    const items = getSelectedOrderItems();
    if (items.length === 0) {
        if (!silent) {
            showStockWarningToast('Please select at least one product with Order Quantity > 0 before saving the draft.');
            saveBtns.forEach(btn => {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-save-fill me-1"></i> SAVE AS DRAFT';
            });
        }
        return Promise.reject(new Error('No products selected'));
    }

    if (!silent) {
        saveBtns.forEach(btn => {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> SAVING...';
        });
    }

    const activeDraftNoEl = document.getElementById('activeDraftNo');

    return fetch("{{ route('outlet-po.save-draft') }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ 
            items: items,
            order_id: activeDraftNoEl ? activeDraftNoEl.getAttribute('data-order-id') : null
        })
    })
    .then(r => r.json())
    .then(data => {
        if (!silent) {
            saveBtns.forEach(btn => {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-save me-1"></i> SAVE AS DRAFT';
            });
        }

        if (data.success) {
            if (!silent) {
                showPoSuccessToast(data.message);
            }
            const alertEl = document.getElementById('draftNotificationAlert');
            if (alertEl) alertEl.classList.remove('d-none');
            if (document.getElementById('activeDraftNo')) {
                document.getElementById('activeDraftNo').textContent = data.order_number;
                document.getElementById('activeDraftNo').setAttribute('data-order-id', data.order_id);
            }
            if (document.getElementById('activeDraftItemsCount')) document.getElementById('activeDraftItemsCount').textContent = data.total_items;
            if (document.getElementById('activeDraftTotalQty')) document.getElementById('activeDraftTotalQty').textContent = data.total_qty;
        } else if (!silent) {
            alert('Failed to save draft: ' + data.message);
        }
        return data;
    })
    .catch(err => {
        if (!silent) {
            saveBtns.forEach(btn => {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-save me-1"></i> SAVE AS DRAFT';
            });
            console.error('Save Draft Error:', err);
        }
    });
}

// SUBMIT REQUISITION ORDER WITH DAVAHOME CUSTOM CONFIRMATION MODAL
function submitRequisitionOrder() {
    const items = getSelectedOrderItems();
    if (items.length === 0) {
        showStockWarningToast('Please check at least one product and enter Order Quantity > 0 before submitting.');
        return;
    }

    // Validate warehouse stock limits before opening modal
    for (const item of items) {
        const info = selectedItemsMap[item.product_id];
        if (info && info.whStock > 0 && item.order_qty > info.whStock) {
            showStockWarningToast(`Quantity for product "${info.name || item.product_id}" exceeds available warehouse stock (${info.whStock}). Please adjust quantity.`);
            return;
        }
    }

    // Calculate totals for custom confirmation modal
    let totalItems = 0;
    let totalQty = 0;
    let totalNet = 0;

    for (const [pId, info] of Object.entries(selectedItemsMap)) {
        if (info.qty > 0) {
            totalItems++;
            totalQty += info.qty;
            totalNet += (info.dprice * info.qty);
        }
    }

    document.getElementById('modalSelectedItems').textContent = totalItems + ' Items';
    document.getElementById('modalTotalQty').textContent = totalQty + ' Qty';
    document.getElementById('modalEstValue').textContent = '₹ ' + totalNet.toFixed(2);

    const modalEl = document.getElementById('submitPoModal');
    const modal = new bootstrap.Modal(modalEl);
    modal.show();
}

function confirmAndSendPurchaseOrder() {
    const confirmBtn = document.getElementById('confirmSubmitPoBtn');
    if (confirmBtn) {
        confirmBtn.disabled = true;
        confirmBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> SUBMITTING...';
    }

    const items = getSelectedOrderItems();
    const activeDraftNoEl = document.getElementById('activeDraftNo');
    const orderId = activeDraftNoEl ? activeDraftNoEl.getAttribute('data-order-id') : null;

    // Save current draft state first, then submit order
    saveRequisitionDraft(true).then(() => {
        fetch("{{ route('outlet-po.send-order') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ 
                items: items,
                order_id: orderId
            })
        })
        .then(r => r.json().then(data => ({ status: r.status, body: data })))
        .then(res => {
            if (res.body.success) {
                const modalEl = document.getElementById('submitPoModal');
                const modalInstance = bootstrap.Modal.getInstance(modalEl);
                if (modalInstance) modalInstance.hide();

                window.location.href = "{{ route('outlet-po.my-orders') }}";
            } else {
                alert('Submission Rejected: ' + res.body.message);
                if (confirmBtn) {
                    confirmBtn.disabled = false;
                    confirmBtn.innerHTML = '<i class="bi bi-send-fill me-1"></i> SUBMIT ORDER';
                }
            }
        })
        .catch(err => {
            alert('Failed to submit order: ' + err.message);
            if (confirmBtn) {
                confirmBtn.disabled = false;
                confirmBtn.innerHTML = '<i class="bi bi-send-fill me-1"></i> SUBMIT ORDER';
            }
        });
    });
}

function clearRequisitionDraft() {
    if (!confirm('Are you sure you want to clear this active requisition draft?')) {
        return;
    }

    fetch("{{ route('outlet-po.clear-draft') }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(r => r.json())
    .then(data => {
        window.location.reload();
    });
}
</script>
@endpush
@endsection
