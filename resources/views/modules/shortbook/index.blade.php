@extends('layouts.app')

@section('title', 'Shortbook - DAVAHOME')

@section('content')
<style>
.dh-shortbook-card {
    background: #ffffff;
    border: 1px solid rgba(46, 125, 50, 0.15);
    border-radius: 16px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.03);
    padding: 1.15rem;
    height: 100%;
}
</style>

<div class="container-fluid p-0">
    
    <!-- HEADER BAR -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border border-start border-4 border-success" style="border-radius: 16px !important;">
        <div>
            <div class="small text-muted mb-1">
                <a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Dashboard</a> &bull; 
                <span class="text-muted">Inventory</span> &bull; 
                <strong class="text-success">SHORTBOOK</strong>
            </div>
            <h4 class="fw-bold mb-0 text-dark">
                <i class="bi bi-book-half text-success me-2"></i> SHORTBOOK — LOW STOCK AUTO-TRACKING
            </h4>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-outline-success fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#thresholdModal">
                <i class="bi bi-sliders me-1"></i> Configure Thresholds
            </button>
            <a href="{{ route('shortbook.history') }}" class="btn btn-outline-secondary fw-bold shadow-sm">
                <i class="bi bi-clock-history me-1"></i> View History
            </a>
            <a href="{{ route('shortbook.export', request()->all()) }}" class="btn btn-success fw-bold shadow-sm d-flex align-items-center gap-2" style="background-color: #2E7D32;">
                <i class="bi bi-file-earmark-excel-fill fs-5"></i> Export Excel (.xlsx)
            </a>
        </div>
    </div>

    <!-- SUMMARY METRIC CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="dh-shortbook-card d-flex align-items-center gap-3">
                <div class="p-3 rounded-3 bg-success-subtle text-success fs-3">
                    <i class="bi bi-book"></i>
                </div>
                <div>
                    <span class="text-muted extra-small uppercase fw-bold">SHORTBOOK ITEMS</span>
                    <h3 class="fw-bold text-dark font-monospace m-0">{{ $totalItems }}</h3>
                    <small class="text-success fw-semibold extra-small"><i class="bi bi-arrow-repeat me-1"></i> Auto-tracked Low Stock</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="dh-shortbook-card d-flex align-items-center gap-3 border-start border-4 border-danger">
                <div class="p-3 rounded-3 bg-danger-subtle text-danger fs-3">
                    <i class="bi bi-x-circle-fill"></i>
                </div>
                <div>
                    <span class="text-muted extra-small uppercase fw-bold">OUT OF STOCK</span>
                    <h3 class="fw-bold text-danger font-monospace m-0">{{ $outOfStockCount }}</h3>
                    <small class="text-danger fw-bold extra-small"><i class="bi bi-exclamation-octagon me-1"></i> Immediate Restock</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="dh-shortbook-card d-flex align-items-center gap-3 border-start border-4 border-warning">
                <div class="p-3 rounded-3 bg-warning-subtle text-warning fs-3">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                </div>
                <div>
                    <span class="text-muted extra-small uppercase fw-bold">LOW STOCK ITEMS</span>
                    <h3 class="fw-bold text-warning-dark font-monospace m-0" style="color: #d97706;">{{ $lowStockCount }}</h3>
                    <small class="text-warning-dark fw-semibold extra-small" style="color: #d97706;"><i class="bi bi-dash-circle me-1"></i> Below Threshold</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="dh-shortbook-card d-flex align-items-center gap-3 border-start border-4 border-info">
                <div class="p-3 rounded-3 bg-info-subtle text-info fs-3">
                    <i class="bi bi-check2-circle"></i>
                </div>
                <div>
                    <span class="text-muted extra-small uppercase fw-bold">AUTO-REMOVE STATUS</span>
                    <h4 class="fw-bold text-info font-monospace m-0">ACTIVE</h4>
                    <small class="text-muted extra-small"><i class="bi bi-shield-check me-1"></i> Auto-Removes on Restock</small>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER TOOLBAR -->
    <div class="card dh-card mb-3 shadow-sm">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('shortbook.index') }}" id="shortbookFilterForm" class="row g-2 align-items-center">
                
                <!-- LIVE SEARCH INPUT -->
                <div class="col-md-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" 
                               id="shortbookSearchInput" 
                               name="search" 
                               class="form-control fw-semibold" 
                               placeholder="Search Product Name, Salt, Batch, Rack..." 
                               value="{{ $search }}" 
                               autocomplete="off">
                    </div>
                </div>

                <!-- STATUS FILTER DROPDOWN -->
                <div class="col-md-4">
                    <select name="status" class="form-select form-select-sm fw-semibold" onchange="document.getElementById('shortbookFilterForm').submit()">
                        <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>All Statuses (Out of Stock & Low Stock)</option>
                        <option value="out_of_stock" {{ $statusFilter === 'out_of_stock' ? 'selected' : '' }}>Out of Stock Only</option>
                        <option value="low_stock" {{ $statusFilter === 'low_stock' ? 'selected' : '' }}>Low Stock Only</option>
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-success fw-bold w-50" style="background-color: #2E7D32;">Filter</button>
                    <a href="{{ route('shortbook.index') }}" class="btn btn-sm btn-outline-secondary w-50">Reset</a>
                </div>

            </form>
        </div>
    </div>

    <!-- ACTIVE SHORTBOOK TABLE GRID -->
    <div class="card dh-card shadow-sm">
        <div class="card-header-clean bg-light d-flex align-items-center justify-content-between">
            <h6 class="fw-bold m-0 text-dark">
                <i class="bi bi-table me-2 text-success"></i> Active Shortbook Reorder List
            </h6>
            <span class="badge bg-secondary-subtle text-secondary border">Showing {{ count($shortbookItems) }} Low-Stock Items</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="shortbookTable" style="font-size: 0.85rem;">
                    <thead class="table-dark">
                        <tr>
                            <th style="width: 50px;">Sr.</th>
                            <th>Product Name</th>
                            <th>Salt / Generic Composition</th>
                            <th>Pack Size</th>
                            <th>Stock Unit</th>
                            <th>Rack</th>
                            <th>Batch</th>
                            <th>Expiry Date</th>
                            <th class="text-center">Current Stock</th>
                            <th class="text-center">Threshold</th>
                            <th class="text-center">Required Qty</th>
                            <th class="text-end">MRP (₹)</th>
                            <th class="text-end">PTR (₹)</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $sr = 1; @endphp
                        @forelse($shortbookItems as $item)
                            @php
                                $product = $item->product;
                            @endphp
                            <tr class="shortbook-row">
                                <td class="text-muted small">{{ $sr++ }}</td>
                                <td>
                                    <strong class="text-dark fs-6 d-block">{{ $product->name ?? 'N/A' }}</strong>
                                </td>
                                <td class="small text-muted">{{ $product->composition ?? 'Generic' }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $product->pack_size ?? '10' }}</span></td>
                                <td><span class="badge bg-light text-dark border">{{ $product->unit ?? 'Strip' }}</span></td>
                                <td><span class="badge bg-light text-dark border">{{ $product->rack_number ?? 'General' }}</span></td>
                                <td><strong class="font-monospace text-secondary">{{ $item->batch_no }}</strong></td>
                                <td><span class="fw-semibold font-monospace">{{ $item->expiry_date ? indian_date($item->expiry_date) : 'N/A' }}</span></td>
                                <td class="text-center font-monospace fw-bold fs-6 {{ $item->current_stock <= 0 ? 'text-danger' : 'text-warning-dark' }}">
                                    {{ $item->current_stock }}
                                </td>
                                <td class="text-center font-monospace fw-bold text-secondary">
                                    {{ $item->threshold_val }}
                                </td>
                                <td class="text-center font-monospace fw-bold text-primary">
                                    +{{ $item->suggested_restock }}
                                </td>
                                <td class="text-end font-monospace">₹ {{ number_format($item->mrp, 2) }}</td>
                                <td class="text-end font-monospace">₹ {{ number_format($item->purchase_rate, 2) }}</td>
                                <td class="text-center">
                                    @if($item->status === 'OUT OF STOCK')
                                        <span class="badge bg-danger text-white font-monospace"><i class="bi bi-x-circle me-1"></i> OUT OF STOCK</span>
                                    @else
                                        <span class="badge bg-warning text-dark font-monospace"><i class="bi bi-exclamation-triangle me-1"></i> LOW STOCK</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if(Auth::user()->isAdmin())
                                        <a href="{{ route('purchase.index') }}" class="btn btn-sm btn-outline-success py-0 me-1">
                                            <i class="bi bi-cart-plus me-1"></i> Create Purchase
                                        </a>
                                    @endif
                                    <button type="button" 
                                            class="btn btn-sm btn-outline-secondary py-0" 
                                            onclick="openThresholdModal({{ $product->id }}, '{{ addslashes($product->name) }}', {{ $item->threshold_val }}, {{ $product->preferred_stock_level ?? 0 }})">
                                        <i class="bi bi-gear me-1"></i> Threshold
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="16" class="text-center text-muted py-4">
                                    <i class="bi bi-check-circle text-success fs-3 d-block mb-2"></i>
                                    Shortbook is clean! All products are currently stocked above their threshold levels.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- CONFIGURE THRESHOLD MODAL -->
<div class="modal fade" id="thresholdModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('shortbook.update-threshold') }}" class="modal-content">
            @csrf
            <div class="modal-header bg-success text-white" style="background-color: #2E7D32 !important;">
                <h5 class="modal-title fw-bold"><i class="bi bi-sliders me-2"></i> Configure Shortbook Threshold</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-bold">Select Product</label>
                    <select name="product_id" id="modalProductId" class="form-select fw-semibold" required>
                        <option value="">-- Choose Product --</option>
                        @foreach($allProducts as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} (Pack: {{ $p->pack_size ?? '10' }}, Unit: {{ $p->unit ?? 'Strip' }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Shortbook Threshold</label>
                        <input type="number" name="shortbook_threshold" id="modalThreshold" class="form-control fw-bold" value="10" min="1" required>
                        <small class="text-muted extra-small">Auto-adds to Shortbook when stock &le; threshold</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Preferred Stock Level</label>
                        <input type="number" name="preferred_stock_level" id="modalPreferred" class="form-control fw-bold" placeholder="e.g. 20" min="1">
                        <small class="text-muted extra-small">Target restock quantity benchmark</small>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success fw-bold" style="background-color: #2E7D32;">Save Threshold</button>
            </div>
        </form>
    </div>
</div>

<script>
function openThresholdModal(productId, productName, threshold, preferred) {
    document.getElementById('modalProductId').value = productId;
    document.getElementById('modalThreshold').value = threshold;
    document.getElementById('modalPreferred').value = preferred > 0 ? preferred : '';
    
    var modal = new bootstrap.Modal(document.getElementById('thresholdModal'));
    modal.show();
}

// LIVE SEARCH ON KEYPRESS (WITHOUT REQUIRING ENTER)
document.getElementById('shortbookSearchInput').addEventListener('keyup', function() {
    const q = this.value.toLowerCase().trim();
    const rows = document.querySelectorAll('.shortbook-row');
    rows.forEach(row => {
        const txt = row.textContent.toLowerCase();
        row.style.display = txt.includes(q) ? '' : 'none';
    });
});
</script>
@endsection
