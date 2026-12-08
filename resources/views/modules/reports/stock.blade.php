@extends('layouts.app')

@section('title', 'Current Stock Report - DAVAHOME')

@section('content')
<div class="container-fluid p-0">
    
    <!-- HEADER BAR -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div>
            <div class="small text-muted mb-1">
                <a href="{{ route('reports.index') }}" class="text-decoration-none text-secondary">Reports</a> &bull; 
                <span class="text-muted">Inventory</span> &bull; 
                <strong class="text-success">CURRENT STOCK REPORT</strong>
            </div>
            <h4 class="fw-bold mb-0 text-dark">
                <i class="bi bi-box-seam-fill text-success me-2"></i> CURRENT STOCK REPORT & INVENTORY VALUATION
            </h4>
        </div>

        <a href="{{ route('reports.stock.export', request()->all()) }}" class="btn btn-success fw-bold shadow-sm d-flex align-items-center gap-2" style="background-color: #2E7D32;">
            <i class="bi bi-file-earmark-excel-fill fs-5"></i> Export Excel (.xlsx)
        </a>
    </div>

    <!-- STOCK VALUATION SUMMARY BAR -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card dh-card shadow-sm border-start border-4 border-success">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted extra-small uppercase fw-bold">TOTAL STOCK VALUE BY COST (PTR)</span>
                        <h3 class="fw-bold text-success font-monospace m-0">{{ inr_format($totalStockValPtr) }}</h3>
                        <small class="text-muted extra-small"><i class="bi bi-boxes me-1"></i> Sum(Stock Qty &times; Historical Purchase Rate)</small>
                    </div>
                    <div class="p-3 bg-success-subtle text-success rounded-circle fs-3">
                        <i class="bi bi-box-seam"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card dh-card shadow-sm border-start border-4 border-info">
                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted extra-small uppercase fw-bold">TOTAL STOCK VALUE BY RETAIL (MRP)</span>
                        <h3 class="fw-bold text-info font-monospace m-0">{{ inr_format($totalStockValMrp) }}</h3>
                        <small class="text-muted extra-small"><i class="bi bi-tag-fill me-1"></i> Sum(Stock Qty &times; Stored Batch MRP)</small>
                    </div>
                    <div class="p-3 bg-info-subtle text-info rounded-circle fs-3">
                        <i class="bi bi-currency-rupee"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER TOOLBAR -->
    <div class="card dh-card mb-3 shadow-sm">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('reports.stock') }}" id="stockFilterForm" class="row g-2 align-items-center">
                
                <!-- LIVE SEARCH INPUT -->
                <div class="col-md-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" 
                               id="stockSearchInput" 
                               name="search" 
                               class="form-control fw-semibold" 
                               placeholder="Search Product, Salt, Batch, Rack..." 
                               value="{{ $search }}" 
                               autocomplete="off">
                    </div>
                </div>

                <!-- STOCK STATUS FILTER -->
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm fw-semibold" onchange="document.getElementById('stockFilterForm').submit()">
                        <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Stock Statuses</option>
                        <option value="in_stock" {{ $status === 'in_stock' ? 'selected' : '' }}>In Stock</option>
                        <option value="low_stock" {{ $status === 'low_stock' ? 'selected' : '' }}>Low Stock</option>
                        <option value="near_expiry" {{ $status === 'near_expiry' ? 'selected' : '' }}>Near Expiry (6M)</option>
                        <option value="expired" {{ $status === 'expired' ? 'selected' : '' }}>Expired</option>
                        <option value="out_of_stock" {{ $status === 'out_of_stock' ? 'selected' : '' }}>Out of Stock</option>
                    </select>
                </div>

                <!-- EXPIRY FILTER -->
                <div class="col-md-3">
                    <select name="expiry_filter" class="form-select form-select-sm fw-semibold" onchange="document.getElementById('stockFilterForm').submit()">
                        <option value="all" {{ $expiryFilter === 'all' ? 'selected' : '' }}>All Expiry Dates</option>
                        <option value="next_1_month" {{ $expiryFilter === 'next_1_month' ? 'selected' : '' }}>Next 1 Month</option>
                        <option value="next_3_months" {{ $expiryFilter === 'next_3_months' ? 'selected' : '' }}>Next 3 Months</option>
                        <option value="next_6_months" {{ $expiryFilter === 'next_6_months' ? 'selected' : '' }}>Next 6 Months</option>
                    </select>
                </div>

                <!-- INCLUDE ZERO STOCK CHECKBOX -->
                <div class="col-md-2">
                    <div class="form-check form-switch small">
                        <input class="form-check-input" type="checkbox" name="include_zero_stock" value="1" id="chkZeroStock" {{ $includeZero ? 'checked' : '' }} onchange="document.getElementById('stockFilterForm').submit()">
                        <label class="form-check-input-label small fw-semibold" for="chkZeroStock">Include Zero Stock</label>
                    </div>
                </div>

            </form>
        </div>
    </div>

    <!-- STOCK REPORT TABLE GRID -->
    <div class="card dh-card shadow-sm">
        <div class="card-header-clean bg-light d-flex align-items-center justify-content-between">
            <h6 class="fw-bold m-0 text-dark">
                <i class="bi bi-table me-2 text-success"></i> Active Inventory Batch List
            </h6>
            <span class="badge bg-secondary-subtle text-secondary border">Showing {{ count($batches) }} Batches</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-dark">
                        <tr>
                            <th style="width: 50px;">Sr.</th>
                            <th>Product Name</th>
                            <th>Salt / Generic Composition</th>
                            <th>Pack Size</th>
                            <th>Rack</th>
                            <th>Batch No.</th>
                            <th>Expiry Date</th>
                            <th class="text-end">MRP (₹)</th>
                            <th class="text-end">PTR (₹)</th>
                            <th class="text-center">GST %</th>
                            <th class="text-center">Stock Qty</th>
                            <th class="text-end">Value by PTR (₹)</th>
                            <th class="text-end">Value by MRP (₹)</th>
                            <th class="text-center">Stock Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $sr = 1; @endphp
                        @forelse($batches as $b)
                            @php
                                $ptrVal = $b->stock_qty * $b->purchase_rate;
                                $mrpVal = $b->stock_qty * $b->mrp;
                            @endphp
                            <tr class="stock-row">
                                <td class="text-muted small">{{ $sr++ }}</td>
                                <td><strong class="text-dark fs-6 d-block">{{ $b->product->name ?? 'N/A' }}</strong></td>
                                <td class="small text-muted">{{ $b->product->composition ?? 'Generic' }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $b->product->pack_size ?? '10' }}</span></td>
                                <td><span class="badge bg-light text-dark border">{{ $b->product->rack_number ?? 'General' }}</span></td>
                                <td><strong class="font-monospace text-secondary">{{ $b->batch_no }}</strong></td>
                                <td><span class="fw-semibold font-monospace">{{ indian_date($b->expiry_date) }}</span></td>
                                <td class="text-end font-monospace">₹ {{ number_format($b->mrp, 2) }}</td>
                                <td class="text-end font-monospace">₹ {{ number_format($b->purchase_rate, 2) }}</td>
                                <td class="text-center font-monospace">{{ $b->product->gst_rate ?? 12 }}%</td>
                                <td class="text-center font-monospace fw-bold fs-6">{{ $b->stock_qty }}</td>
                                <td class="text-end font-monospace fw-bold text-success">₹ {{ number_format($ptrVal, 2) }}</td>
                                <td class="text-end font-monospace fw-bold text-info">₹ {{ number_format($mrpVal, 2) }}</td>
                                <td class="text-center">
                                    @if($b->stock_status === 'Expired')
                                        <span class="badge bg-danger text-white font-monospace"><i class="bi bi-x-circle me-1"></i> Expired</span>
                                    @elseif($b->stock_status === 'Near Expiry')
                                        <span class="badge bg-warning text-dark font-monospace"><i class="bi bi-exclamation-triangle me-1"></i> Near Expiry</span>
                                    @elseif($b->stock_status === 'Low Stock')
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle"><i class="bi bi-arrow-down-circle me-1"></i> Low Stock</span>
                                    @elseif($b->stock_status === 'Out of Stock')
                                        <span class="badge bg-secondary"><i class="bi bi-dash-circle me-1"></i> Out of Stock</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle me-1"></i> In Stock</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14" class="text-center text-muted py-4">No inventory batches match the specified criteria.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script>
// LIVE SEARCH ON KEYPRESS (WITHOUT REQUIRING ENTER)
document.getElementById('stockSearchInput').addEventListener('keyup', function() {
    const q = this.value.toLowerCase().trim();
    const rows = document.querySelectorAll('.stock-row');
    rows.forEach(row => {
        const txt = row.textContent.toLowerCase();
        row.style.display = txt.includes(q) ? '' : 'none';
    });
});
</script>
@endsection
