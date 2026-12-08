@extends('layouts.app')

@section('title', 'Inventory & Stock Audit - DAVAHOME')

<style>
    .pagination svg { width: 14px !important; height: 14px !important; max-width: 14px !important; max-height: 14px !important; }
</style>

<div class="container-fluid p-0">
    <!-- TOP HEADER -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-success text-white p-3 rounded-3 shadow-sm" style="background-color: #16833B !important;">
                <i class="bi bi-boxes fs-2"></i>
            </div>
            <div>
                <h4 class="fw-extrabold mb-1 text-dark">Central Inventory & Stock Batch Management</h4>
                <p class="text-muted small mb-0">Multi-location stock monitoring, batch lifecycle control, zero-stock automation, and audit integrity.</p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button" onclick="exportInventoryExcel()" class="btn btn-success fw-bold shadow-sm d-flex align-items-center gap-2" style="background-color: #16833B; border-color: #16833B;">
                <i class="bi bi-file-earmark-excel fs-6"></i> EXPORT EXCEL
            </button>
            @if (Auth::user()->isAdmin())
                <button type="button" class="btn btn-outline-warning fw-bold" data-bs-toggle="modal" data-bs-target="#stockAuditModal">
                    <i class="bi bi-sliders me-1"></i> Stock Adjustment
                </button>
                <button type="button" class="btn btn-success fw-bold shadow-sm" style="background-color: #16833B !important;" data-bs-toggle="modal" data-bs-target="#newBatchModal">
                    <i class="bi bi-plus-circle me-1"></i> Add Stock Batch
                </button>
            @endif
        </div>
    </div>

    <!-- KPI SUMMARY CARDS -->
    <div class="row g-2 mb-3">
        <div class="col-md-2.4 col-6">
            <a href="{{ route('inventory.index', ['filter' => 'active']) }}" class="text-decoration-none">
                <div class="p-3 bg-white rounded-3 shadow-sm border border-start border-4 border-success">
                    <span class="text-muted extra-small d-block uppercase fw-bold">ACTIVE STOCK</span>
                    <strong class="fs-4 text-success font-monospace">{{ $kpiActiveStockCount }}</strong>
                    <small class="text-muted d-block extra-small">Batches in stock</small>
                </div>
            </a>
        </div>
        <div class="col-md-2.4 col-6">
            <a href="{{ route('inventory.index', ['filter' => 'low_stock']) }}" class="text-decoration-none">
                <div class="p-3 bg-white rounded-3 shadow-sm border border-start border-4 border-warning">
                    <span class="text-muted extra-small d-block uppercase fw-bold">LOW STOCK ALERTS</span>
                    <strong class="fs-4 text-warning font-monospace">{{ $kpiLowStockCount }}</strong>
                    <small class="text-muted d-block extra-small">Below reorder level</small>
                </div>
            </a>
        </div>
        <div class="col-md-2.4 col-6">
            <a href="{{ route('inventory.index', ['filter' => 'zero_stock']) }}" class="text-decoration-none">
                <div class="p-3 bg-white rounded-3 shadow-sm border border-start border-4 border-danger">
                    <span class="text-muted extra-small d-block uppercase fw-bold">OUT OF STOCK</span>
                    <strong class="fs-4 text-danger font-monospace">{{ $kpiOutOfStockCount }}</strong>
                    <small class="text-muted d-block extra-small">Zero stock batches</small>
                </div>
            </a>
        </div>
        <div class="col-md-2.4 col-6">
            <a href="{{ route('inventory.index', ['filter' => 'expired']) }}" class="text-decoration-none">
                <div class="p-3 bg-white rounded-3 shadow-sm border border-start border-4 border-secondary">
                    <span class="text-muted extra-small d-block uppercase fw-bold">EXPIRED BATCHES</span>
                    <strong class="fs-4 text-secondary font-monospace">{{ $kpiExpiredCount }}</strong>
                    <small class="text-muted d-block extra-small">Passed expiry date</small>
                </div>
            </a>
        </div>
        <div class="col-md-2.4 col-6">
            <a href="{{ route('inventory.index', ['filter' => 'inactive']) }}" class="text-decoration-none">
                <div class="p-3 bg-white rounded-3 shadow-sm border border-start border-4 border-dark">
                    <span class="text-muted extra-small d-block uppercase fw-bold">INACTIVE BATCHES</span>
                    <strong class="fs-4 text-dark font-monospace">{{ $kpiInactiveCount }}</strong>
                    <small class="text-muted d-block extra-small">Deactivated by Admin</small>
                </div>
            </a>
        </div>
    </div>

    <!-- INVENTORY TABLE CARD WITH FILTERS -->
    <div class="card dh-card mb-4 shadow-sm border">
        <div class="card-header bg-light py-2 px-3 border-bottom">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <!-- FILTER TABS -->
                <div class="d-flex align-items-center gap-1 flex-wrap font-monospace extra-small">
                    <a href="{{ route('inventory.index', ['filter' => 'active']) }}" class="btn btn-sm px-2 py-1 {{ (!request('filter') || request('filter') === 'active') ? 'btn-success fw-bold' : 'btn-light border text-dark' }}">
                        Active Stock ({{ $kpiActiveStockCount }})
                    </a>
                    <a href="{{ route('inventory.index', ['filter' => 'low_stock']) }}" class="btn btn-sm px-2 py-1 {{ request('filter') === 'low_stock' ? 'btn-warning fw-bold text-dark' : 'btn-light border text-dark' }}">
                        <i class="bi bi-exclamation-triangle me-1"></i> Low Stock ({{ $kpiLowStockCount }})
                    </a>
                    <a href="{{ route('inventory.index', ['filter' => 'zero_stock']) }}" class="btn btn-sm px-2 py-1 {{ request('filter') === 'zero_stock' ? 'btn-danger fw-bold' : 'btn-light border text-dark' }}">
                        <i class="bi bi-dash-circle me-1"></i> Show Zero Stock ({{ $kpiOutOfStockCount }})
                    </a>
                    <a href="{{ route('inventory.index', ['filter' => 'expired']) }}" class="btn btn-sm px-2 py-1 {{ request('filter') === 'expired' ? 'btn-secondary fw-bold' : 'btn-light border text-dark' }}">
                        <i class="bi bi-calendar-x me-1"></i> Expired ({{ $kpiExpiredCount }})
                    </a>
                    <a href="{{ route('inventory.index', ['filter' => 'inactive']) }}" class="btn btn-sm px-2 py-1 {{ request('filter') === 'inactive' ? 'btn-dark fw-bold' : 'btn-light border text-dark' }}">
                        <i class="bi bi-slash-circle me-1"></i> Show Inactive ({{ $kpiInactiveCount }})
                    </a>
                    <a href="{{ route('inventory.index', ['filter' => 'all']) }}" class="btn btn-sm px-2 py-1 {{ request('filter') === 'all' ? 'btn-primary fw-bold' : 'btn-light border text-dark' }}">
                        All Batches
                    </a>
                </div>

                <!-- SEARCH FORM -->
                <form action="{{ route('inventory.index') }}" method="GET" class="d-flex gap-1" style="max-width: 320px;">
                    <input type="hidden" name="filter" value="{{ request('filter', 'active') }}">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control form-control-sm fw-semibold" placeholder="Search medicine, batch, SKU..." value="{{ request('search') }}">
                        <button type="submit" class="btn btn-sm btn-dark">Search</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-dark">
                        <tr>
                            <th style="width: 26%;">MEDICINE / PRODUCT</th>
                            <th style="width: 12%;">BATCH NO</th>
                            <th style="width: 11%; text-align: center;">EXPIRY</th>
                            <th style="width: 10%; text-align: center;">STATUS</th>
                            <th style="width: 11%; text-align: right;">CONSOLIDATED QTY</th>
                            <th style="width: 9%; text-align: right;">MRP (₹)</th>
                            <th style="width: 9%; text-align: right;">D. PRICE (₹)</th>
                            @if(Auth::user()->isAdmin())
                                <th style="width: 12%; text-align: center;">ACTIONS</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($batches as $b)
                            @php
                                $isExpired = $b->isExpired();
                                $isLowStock = $b->isLowStock();
                                $isZeroStock = ($b->stock_qty == 0);
                            @endphp
                            <tr class="{{ !$b->is_active ? 'table-secondary opacity-75' : '' }}">
                                <td>
                                    <strong class="text-dark d-block fs-7">{{ $b->product->name ?? 'Product' }}</strong>
                                    <small class="text-muted font-monospace extra-small">
                                        {{ $b->product->company->name ?? 'Pharma' }} &bull; 
                                        Code: {{ $b->product->product_code ?? 'N/A' }} &bull; 
                                        Pack: {{ $b->product->pack_size ?? '10 Tab' }}
                                    </small>
                                </td>
                                <td>
                                    <span class="font-monospace fw-bold text-dark">{{ $b->batch_no }}</span>
                                    @if(!$b->is_active)
                                        <small class="d-block text-danger font-monospace extra-small">Reason: {{ $b->deactivation_reason ?? 'Deactivated' }}</small>
                                    @endif
                                </td>
                                <td class="text-center font-monospace">
                                    @if($isExpired)
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-bold">
                                            EXPIRED ({{ indian_date($b->expiry_date) }})
                                        </span>
                                    @elseif($b->isExpiringSoon())
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle fw-bold">
                                            {{ indian_date($b->expiry_date) }}
                                        </span>
                                    @else
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                            {{ indian_date($b->expiry_date) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center font-monospace">
                                    @if(!$b->is_active)
                                        <span class="badge bg-dark text-white fw-bold">INACTIVE</span>
                                    @elseif($isZeroStock)
                                        <span class="badge bg-danger text-white fw-bold">OUT OF STOCK</span>
                                    @elseif($isLowStock)
                                        <span class="badge bg-warning text-dark fw-bold">LOW STOCK</span>
                                    @else
                                        <span class="badge bg-success text-white fw-bold">ACTIVE</span>
                                    @endif
                                </td>
                                <td class="text-end font-monospace">
                                    @if(!$b->is_active)
                                        <strong class="text-muted">{{ $b->stock_qty }} Units</strong>
                                    @elseif($isZeroStock)
                                        <strong class="text-danger fw-bold">0 Units</strong>
                                    @elseif($isLowStock)
                                        <strong class="text-warning fw-bold fs-6">{{ $b->stock_qty }} Units</strong>
                                    @else
                                        <strong class="text-success fw-bold fs-6">{{ $b->stock_qty }} Units</strong>
                                    @endif
                                </td>
                                <td class="text-end font-monospace"><strong>{{ inr_format($b->mrp) }}</strong></td>
                                <td class="text-end font-monospace"><strong class="text-dark">{{ inr_format($b->selling_price) }}</strong></td>
                                @if(Auth::user()->isAdmin())
                                    <td class="text-center text-nowrap">
                                        <button type="button" class="btn btn-xs btn-outline-info me-1" title="View Batch Details & Outlets" onclick="openBatchDetailModal({{ $b->id }})">
                                            <i class="bi bi-eye"></i> Details
                                        </button>
                                        
                                        @if($b->is_active)
                                            <button type="button" class="btn btn-xs btn-outline-danger me-1" title="Deactivate Batch" onclick="openDeactivateModal({{ $b->id }}, '{{ addslashes($b->batch_no) }}', '{{ addslashes($b->product->name ?? '') }}')">
                                                <i class="bi bi-power"></i> Deactivate
                                            </button>
                                        @else
                                            <button type="button" class="btn btn-xs btn-outline-success me-1" title="Reactivate Batch" onclick="reactivateBatch({{ $b->id }}, '{{ addslashes($b->batch_no) }}')">
                                                <i class="bi bi-check-circle"></i> Reactivate
                                            </button>
                                        @endif
                                        
                                        <button type="button" class="btn btn-xs btn-outline-secondary" title="Edit Rate" onclick="openEditRateModal({{ $b->id }}, '{{ addslashes($b->product->name ?? '') }}', '{{ $b->batch_no }}', {{ $b->mrp }}, {{ $b->selling_price }}, {{ $b->purchase_rate }})">
                                            <i class="bi bi-pencil"></i> Rate
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                                    No batch records found for the selected filter or search query.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top bg-light">
                {{ $batches->appends(request()->query())->links() }}
            </div>
        </div>
    </div>

    <!-- PHYSICAL STOCK AUDIT HISTORY TABLE -->
    <div class="card dh-card border shadow-sm mb-4">
        <div class="card-header bg-light py-2">
            <h6 class="fw-bold m-0 text-dark">
                <i class="bi bi-journal-check text-warning me-2"></i> Physical Stock Audit & Adjustment History Log
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-light">
                        <tr>
                            <th>Adjustment No</th>
                            <th>Product Name</th>
                            <th>Batch No</th>
                            <th>Type</th>
                            <th>Adjusted Qty</th>
                            <th>Reason / Remark</th>
                            <th>Audited By</th>
                            <th>Date & Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($adjustments as $adj)
                            <tr>
                                <td><span class="font-monospace text-dark fw-bold">{{ $adj->adjustment_no }}</span></td>
                                <td><strong>{{ $adj->product->name ?? 'Product' }}</strong></td>
                                <td><span class="font-monospace">{{ $adj->batch->batch_no ?? 'Batch' }}</span></td>
                                <td>
                                    @if($adj->type === 'Add')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">+ Stock Add</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">- Stock Deduct</span>
                                    @endif
                                </td>
                                <td><strong>{{ $adj->quantity }}</strong></td>
                                <td>{{ $adj->reason }}</td>
                                <td>{{ $adj->creator->name ?? 'Staff' }}</td>
                                <td>{{ indian_date($adj->created_at, true) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- BATCH DETAIL & MULTI-LOCATION BREAKDOWN MODAL -->
<div class="modal fade" id="batchDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white py-2.5">
                <h5 class="modal-title fw-bold fs-6"><i class="bi bi-building text-info me-2"></i> CONSOLIDATED BATCH & LOCATION BREAKDOWN</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 font-monospace extra-small">
                <div class="p-3 bg-light rounded border mb-3">
                    <div class="row g-2">
                        <div class="col-md-6">
                            Medicine: <strong id="detail_prod_name" class="text-dark fs-6 d-block">--</strong>
                            Company: <span id="detail_company">--</span> &bull; Code: <span id="detail_code">--</span>
                        </div>
                        <div class="col-md-6 text-end">
                            Batch No: <strong id="detail_batch_no" class="text-primary fs-6 d-block">--</strong>
                            Expiry: <span id="detail_expiry">--</span> &bull; MRP: <strong id="detail_mrp" class="text-success">--</strong>
                        </div>
                    </div>
                </div>

                <!-- ACTION RECOMMENDATION BOX -->
                <div id="actionRecommendationBox" class="alert alert-warning p-2.5 mb-3 d-none d-flex align-items-center justify-content-between">
                    <div>
                        <i class="bi bi-lightbulb-fill text-warning fs-5 me-2"></i>
                        <span id="actionRecommendationText" class="fw-bold text-dark">--</span>
                    </div>
                    <a href="#" id="actionRecommendationBtn" class="btn btn-sm btn-dark fw-bold px-3">
                        --
                    </a>
                </div>

                <!-- LOCATION-WISE STOCK BREAKDOWN TABLE -->
                <h6 class="fw-bold text-dark mb-2"><i class="bi bi-geo-alt-fill me-1 text-danger"></i> Location-Wise Stock Distribution</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-bordered table-sm align-middle bg-white">
                        <thead class="table-secondary">
                            <tr>
                                <th>LOCATION / OUTLET</th>
                                <th>CODE</th>
                                <th class="text-end">AVAILABLE STOCK</th>
                                <th class="text-center">STATUS</th>
                            </tr>
                        </thead>
                        <tbody id="locationBreakdownTbody">
                            <!-- Populated dynamically via JS -->
                        </tbody>
                    </table>
                </div>

                <div id="deactivationAuditInfo" class="alert alert-secondary p-2.5 d-none">
                    <strong class="text-danger d-block mb-1"><i class="bi bi-slash-circle me-1"></i> BATCH DEACTIVATED RECORD</strong>
                    Reason: <span id="deact_reason" class="fw-bold">--</span><br>
                    Deactivated By: <span id="deact_user">--</span> &bull; Date: <span id="deact_date">--</span>
                </div>
            </div>
            <div class="modal-footer bg-light p-2">
                <button type="button" class="btn btn-sm btn-secondary font-monospace fw-bold px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- MANUALLY DEACTIVATE BATCH MODAL -->
<div class="modal fade" id="deactivateBatchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="deactivateBatchForm" method="POST" action="" onsubmit="submitDeactivationForm(event)" class="modal-content border-0 shadow-lg">
            @csrf
            <div class="modal-header bg-danger text-white py-2.5">
                <h5 class="modal-title fw-bold fs-6"><i class="bi bi-exclamation-triangle-fill me-2"></i> DEACTIVATE BATCH</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div class="p-2 bg-light rounded border mb-3 extra-small">
                    Product: <strong id="deact_prod_display" class="text-dark">--</strong><br>
                    Batch No: <span id="deact_batch_display" class="font-monospace text-danger fw-bold">--</span>
                </div>

                <div class="mb-3">
                    <label class="form-label extra-small fw-bold text-dark mb-1">Deactivation Reason *</label>
                    <select name="reason" id="deact_reason_select" class="form-select form-select-sm fw-bold" required>
                        <option value="">-- Select Reason --</option>
                        <option value="Expired">Expired</option>
                        <option value="Damaged">Damaged / Breakage</option>
                        <option value="Supplier Return">Supplier Return / Recall</option>
                        <option value="Written Off">Written Off / Stock Loss</option>
                        <option value="Obsolete">Obsolete / Banned</option>
                        <option value="Zero Stock">Zero Stock</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label extra-small fw-bold text-dark mb-1">Additional Notes / Remarks</label>
                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="e.g. Returned to supplier ABC Wholesaler">
                </div>

                <div class="alert alert-warning p-2 extra-small m-0">
                    <i class="bi bi-info-circle-fill me-1"></i> <strong>Note:</strong> Deactivating a batch removes it from Active Inventory view. <strong>Historical purchase, sales, returns, and tax records are NEVER deleted.</strong>
                </div>
            </div>
            <div class="modal-footer bg-light p-2">
                <button type="button" class="btn btn-sm btn-secondary font-monospace fw-bold px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-danger fw-bold px-4"><i class="bi bi-power me-1"></i> CONFIRM DEACTIVATION</button>
            </div>
        </form>
    </div>
</div>

<!-- ADD NEW STOCK BATCH MODAL -->
<div class="modal fade" id="newBatchModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('inventory.store-batch') }}" method="POST" class="modal-content border-0 shadow-lg">
            @csrf
            <div class="modal-header bg-success text-white py-2.5" style="background-color: #16833B !important;">
                <h5 class="modal-title fw-bold fs-6"><i class="bi bi-plus-circle me-2"></i> Add Stock Batch</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3 extra-small">
                <div class="mb-2">
                    <label class="form-label fw-bold text-dark mb-1">Product *</label>
                    <select name="product_id" class="form-select form-select-sm fw-bold" required>
                        <option value="">-- Choose Medicine --</option>
                        @foreach($products as $prod)
                            <option value="{{ $prod->id }}">{{ $prod->name }} ({{ $prod->company->name ?? 'Pharma' }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark mb-1">Batch No *</label>
                        <input type="text" name="batch_no" class="form-control form-control-sm font-monospace fw-bold" placeholder="e.g. DL-9982" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark mb-1">Expiry Date *</label>
                        <input type="date" name="expiry_date" class="form-control form-control-sm font-monospace" required>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark mb-1">Stock Qty *</label>
                        <input type="number" name="stock_qty" class="form-control form-control-sm font-monospace fw-bold" value="100" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark mb-1">Purchase Rate (₹)</label>
                        <input type="number" name="purchase_rate" class="form-control form-control-sm font-monospace" step="0.01" value="20.00" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark mb-1">MRP (₹) *</label>
                        <input type="number" name="mrp" class="form-control form-control-sm font-monospace fw-bold" step="0.01" value="35.00" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-bold text-dark mb-1">Selling Price / D.Price (₹) *</label>
                    <input type="number" name="selling_price" class="form-control form-control-sm font-monospace fw-bold text-success" step="0.01" value="30.00" required>
                </div>
            </div>
            <div class="modal-footer bg-light p-2">
                <button type="button" class="btn btn-sm btn-secondary font-monospace fw-bold px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-success fw-bold px-4" style="background-color: #16833B !important;">Add Stock Batch</button>
            </div>
        </form>
    </div>
</div>

<!-- PHYSICAL STOCK AUDIT MODAL -->
<div class="modal fade" id="stockAuditModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('inventory.adjust') }}" method="POST" class="modal-content border-0 shadow-lg">
            @csrf
            <input type="hidden" name="batch_id" id="audit_batch_id">
            <div class="modal-header bg-warning text-dark py-2.5">
                <h5 class="modal-title fw-bold fs-6"><i class="bi bi-sliders me-2"></i> Physical Stock Audit / Adjustment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3 extra-small">
                <div class="p-2 bg-light rounded border mb-3">
                    Product: <strong id="audit_prod_name" class="text-dark">Select below</strong><br>
                    Batch: <span id="audit_batch_no" class="font-monospace text-dark">--</span> | Current Stock: <strong id="audit_current_qty" class="text-success">0</strong>
                </div>

                <div class="mb-2" id="batchSelectContainer">
                    <label class="form-label fw-bold text-dark mb-1">Select Batch to Audit</label>
                    <select class="form-select form-select-sm fw-bold" onchange="selectBatchForAudit(this)">
                        <option value="">-- Choose Batch --</option>
                        @foreach($batches as $b)
                            <option value="{{ $b->id }}" data-name="{{ $b->product->name ?? '' }}" data-batch="{{ $b->batch_no }}" data-qty="{{ $b->stock_qty }}">
                                {{ $b->product->name ?? 'Product' }} (Batch: {{ $b->batch_no }} - Stock: {{ $b->stock_qty }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark mb-1">Adjustment Type</label>
                        <select name="type" class="form-select form-select-sm fw-bold" required>
                            <option value="Add">+ Add Stock (Found Extra)</option>
                            <option value="Subtract">- Subtract Stock (Damaged / Lost)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark mb-1">Quantity</label>
                        <input type="number" name="quantity" class="form-control form-control-sm font-monospace fw-bold" value="1" min="1" required>
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label fw-bold text-dark mb-1">Audit Remark / Reason</label>
                    <input type="text" name="reason" class="form-control form-control-sm" placeholder="e.g. Damaged during bottle transport" required>
                </div>
            </div>
            <div class="modal-footer bg-light p-2">
                <button type="button" class="btn btn-sm btn-secondary font-monospace fw-bold px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-warning fw-bold text-dark px-3">Process Adjustment</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT BATCH RATE / PRICE MODAL -->
<div class="modal fade" id="editBatchRateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="editBatchRateForm" method="POST" action="" class="modal-content border-0 shadow-lg">
            @csrf
            <div class="modal-header bg-primary text-white py-2.5">
                <h5 class="modal-title fw-bold fs-6"><i class="bi bi-tag-fill me-2"></i> EDIT BATCH RATE / PRICE</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 extra-small">
                <div class="p-2 bg-light rounded border mb-3">
                    Product: <strong id="rate_prod_name" class="text-dark">Select below</strong><br>
                    Batch: <span id="rate_batch_no" class="font-monospace text-primary fw-bold">--</span>
                </div>

                <div class="mb-2">
                    <label class="form-label fw-bold text-dark mb-1">MRP (Per Pack) ₹ *</label>
                    <input type="number" step="0.01" min="0" name="mrp" id="rate_mrp" class="form-control form-control-sm font-monospace fw-bold" required>
                </div>

                <div class="mb-2">
                    <label class="form-label fw-bold text-dark mb-1">Selling Price / D.Price (Per Pack) ₹ *</label>
                    <input type="number" step="0.01" min="0" name="selling_price" id="rate_selling_price" class="form-control form-control-sm font-monospace fw-bold text-success" required>
                </div>

                <div class="mb-2">
                    <label class="form-label fw-bold text-dark mb-1">PTR / Purchase Rate (Per Pack) ₹</label>
                    <input type="number" step="0.01" min="0" name="purchase_rate" id="rate_purchase_rate" class="form-control form-control-sm font-monospace text-secondary">
                </div>

                <div class="alert alert-info p-2 mt-2 extra-small m-0">
                    <i class="bi bi-info-circle-fill me-1"></i> Updating rate here will immediately reflect on the <strong>Sale Bill / POS Invoice across ALL outlets</strong> when this batch is selected.
                </div>
            </div>
            <div class="modal-footer bg-light p-2">
                <button type="button" class="btn btn-sm btn-secondary font-monospace fw-bold px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary fw-bold px-3"><i class="bi bi-check-circle-fill me-1"></i> Update Batch Rate</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAuditModal(batchId, prodName, batchNo, qty) {
    document.getElementById('audit_batch_id').value = batchId;
    document.getElementById('audit_prod_name').textContent = prodName;
    document.getElementById('audit_batch_no').textContent = batchNo;
    document.getElementById('audit_current_qty').textContent = qty;
    new bootstrap.Modal(document.getElementById('stockAuditModal')).show();
}

function selectBatchForAudit(sel) {
    const opt = sel.options[sel.selectedIndex];
    if (opt && opt.value) {
        document.getElementById('audit_batch_id').value = opt.value;
        document.getElementById('audit_prod_name').textContent = opt.dataset.name;
        document.getElementById('audit_batch_no').textContent = opt.dataset.batch;
        document.getElementById('audit_current_qty').textContent = opt.dataset.qty;
    }
}

function openEditRateModal(batchId, prodName, batchNo, mrp, sellingPrice, purchaseRate) {
    document.getElementById('rate_prod_name').textContent = prodName;
    document.getElementById('rate_batch_no').textContent = batchNo;
    document.getElementById('rate_mrp').value = parseFloat(mrp).toFixed(2);
    document.getElementById('rate_selling_price').value = parseFloat(sellingPrice).toFixed(2);
    document.getElementById('rate_purchase_rate').value = parseFloat(purchaseRate || 0).toFixed(2);
    
    document.getElementById('editBatchRateForm').action = '/inventory/batch/' + batchId + '/update-rate';
    new bootstrap.Modal(document.getElementById('editBatchRateModal')).show();
}

function openDeactivateModal(batchId, batchNo, prodName) {
    document.getElementById('deact_batch_display').textContent = batchNo;
    document.getElementById('deact_prod_display').textContent = prodName;
    document.getElementById('deactivateBatchForm').action = '/admin/inventory/batch/' + batchId + '/deactivate';
    new bootstrap.Modal(document.getElementById('deactivateBatchModal')).show();
}

function openBatchDetailModal(batchId) {
    fetch('/admin/inventory/batch/' + batchId + '/detail')
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            const b = data.batch;
            const p = b.product || {};

            document.getElementById('detail_prod_name').textContent = p.name || 'Medicine Product';
            document.getElementById('detail_company').textContent = (p.company ? p.company.name : 'Pharma');
            document.getElementById('detail_code').textContent = p.product_code || 'N/A';
            document.getElementById('detail_batch_no').textContent = b.batch_no;
            document.getElementById('detail_expiry').textContent = b.expiry_date || 'N/A';
            document.getElementById('detail_mrp').textContent = '₹ ' + parseFloat(b.mrp).toFixed(2);

            // Populate Location Breakdown Table
            const tbody = document.getElementById('locationBreakdownTbody');
            tbody.innerHTML = '';

            // Central Warehouse Row
            const whTr = document.createElement('tr');
            whTr.className = 'table-primary fw-bold';
            whTr.innerHTML = `
                <td><i class="bi bi-building text-primary me-1"></i> Central Warehouse (Primary Hub)</td>
                <td>WH-001</td>
                <td class="text-end font-monospace">${data.warehouse_qty} Units</td>
                <td class="text-center">${data.warehouse_qty > 0 ? '<span class="badge bg-success">Available</span>' : '<span class="badge bg-danger">Out of Stock</span>'}</td>
            `;
            tbody.appendChild(whTr);

            // Outlet Rows
            if (data.outlets && data.outlets.length > 0) {
                data.outlets.forEach(o => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td><i class="bi bi-shop me-1 text-secondary"></i> ${o.store_name}</td>
                        <td class="font-monospace">${o.store_code}</td>
                        <td class="text-end font-monospace fw-bold">${o.qty} Units</td>
                        <td class="text-center">${o.qty > 0 ? '<span class="badge bg-success-subtle text-success">Available</span>' : '<span class="badge bg-secondary-subtle text-secondary">0 Units</span>'}</td>
                    `;
                    tbody.appendChild(tr);
                });
            }

            // Consolidated Total Row
            const totalTr = document.createElement('tr');
            totalTr.className = 'table-dark fw-extrabold';
            totalTr.innerHTML = `
                <td>CONSOLIDATED TOTAL STOCK (ALL LOCATIONS)</td>
                <td>TOTAL</td>
                <td class="text-end font-monospace fs-6">${data.consolidated_total_qty} Units</td>
                <td class="text-center">${data.consolidated_total_qty > 0 ? '<span class="badge bg-success">IN STOCK</span>' : '<span class="badge bg-danger">OUT OF STOCK</span>'}</td>
            `;
            tbody.appendChild(totalTr);

            // Action Recommendation Box
            const recBox = document.getElementById('actionRecommendationBox');
            const recText = document.getElementById('actionRecommendationText');
            const recBtn = document.getElementById('actionRecommendationBtn');

            if (data.action_recommendation && data.action_recommendation.type !== 'NONE') {
                const rec = data.action_recommendation;
                recText.textContent = rec.type === 'TRANSFER_STOCK'
                    ? 'Outlet stock is low/zero, but Central Warehouse has ' + data.warehouse_qty + ' units available.'
                    : 'Entire network is OUT OF STOCK across Central Warehouse and all Outlets!';
                
                recBtn.textContent = rec.label;
                recBtn.href = rec.url;

                if (rec.type === 'TRANSFER_STOCK') {
                    recBox.className = 'alert alert-info p-2.5 mb-3 d-flex align-items-center justify-content-between';
                    recBtn.className = 'btn btn-sm btn-info text-white fw-bold px-3';
                } else {
                    recBox.className = 'alert alert-warning p-2.5 mb-3 d-flex align-items-center justify-content-between';
                    recBtn.className = 'btn btn-sm btn-warning text-dark fw-bold px-3';
                }
                recBox.classList.remove('d-none');
            } else {
                recBox.classList.add('d-none');
            }

            // Deactivation Info
            const deactBox = document.getElementById('deactivationAuditInfo');
            if (!b.is_active) {
                document.getElementById('deact_reason').textContent = b.deactivation_reason || 'Manual Deactivation';
                document.getElementById('deact_user').textContent = (b.deactivator ? b.deactivator.name : 'System Admin');
                document.getElementById('deact_date').textContent = b.deactivated_at || 'N/A';
                deactBox.classList.remove('d-none');
            } else {
                deactBox.classList.add('d-none');
            }

            new bootstrap.Modal(document.getElementById('batchDetailModal')).show();
        })
        .catch(err => console.error('Error loading batch detail:', err));
}

function reactivateBatch(batchId, batchNo) {
    if (!confirm(`Are you sure you want to reactivate Batch '${batchNo}'?`)) return;

    fetch('/admin/inventory/batch/' + batchId + '/reactivate', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            window.location.reload();
        } else {
            alert(data.message || 'Error reactivating batch');
        }
    })
    .catch(err => alert('Server error: ' + err.message));
}

function exportInventoryExcel() {
    const urlParams = new URLSearchParams(window.location.search);
    const exportUrl = '{{ route("inventory.export-excel") }}?' + urlParams.toString();

    if (typeof window.showDavahomeLoader === 'function') {
        window.showDavahomeLoader('Generating inventory report...', 'Please wait');
        setTimeout(() => {
            if (typeof window.hideDavahomeLoader === 'function') {
                window.hideDavahomeLoader(true);
            }
        }, 1800);
    }

    window.location.href = exportUrl;
}
</script>
@endsection
