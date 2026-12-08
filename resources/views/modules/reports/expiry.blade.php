@extends('layouts.app')

@section('title', 'Expiry Management - DAVAHOME')

@section('content')
<div class="container-fluid p-0">
    
    <!-- HEADER BAR -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div>
            <div class="small text-muted mb-1">
                <a href="{{ route('reports.index') }}" class="text-decoration-none text-secondary">Reports</a> &bull; 
                <span class="text-muted">Inventory</span> &bull; 
                <strong class="text-danger">EXPIRY MANAGEMENT</strong>
            </div>
            <h4 class="fw-bold mb-0 text-dark">
                <i class="bi bi-hourglass-split text-danger me-2"></i> EXPIRY MANAGEMENT (6-MONTH THRESHOLD)
            </h4>
        </div>

        <a href="{{ route('reports.expiry.export', request()->all()) }}" class="btn btn-success fw-bold shadow-sm d-flex align-items-center gap-2" style="background-color: #2E7D32;">
            <i class="bi bi-file-earmark-excel-fill fs-5"></i> Export Excel (.xlsx)
        </a>
    </div>

    <!-- SUMMARY CARDS (ADMIN FINANCIAL VALUATION) -->
    @if(Auth::user()->isAdmin())
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card dh-card shadow-sm border-start border-4 border-warning h-100">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted extra-small uppercase fw-bold">NEAR EXPIRY (6 MONTHS)</span>
                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle font-monospace">{{ $nearExpiryCount }} Batches</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-end">
                            <div>
                                <small class="text-muted extra-small d-block">Cost Value (PTR)</small>
                                <h4 class="fw-bold text-dark font-monospace m-0">{{ inr_format($nearExpiryPtrVal) }}</h4>
                            </div>
                            <div class="text-end">
                                <small class="text-muted extra-small d-block">Potential Revenue (MRP)</small>
                                <h5 class="fw-bold text-warning font-monospace m-0">{{ inr_format($nearExpiryMrpVal) }}</h5>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card dh-card shadow-sm border-start border-4 border-danger h-100">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted extra-small uppercase fw-bold">EXPIRED STOCK VALUE</span>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle font-monospace">{{ $expiredCount }} Batches</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-end">
                            <div>
                                <small class="text-muted extra-small d-block">Cost/PTR Value</small>
                                <h4 class="fw-bold text-danger font-monospace m-0">{{ inr_format($expiredPtrVal) }}</h4>
                            </div>
                            <div class="text-end">
                                <small class="text-muted extra-small d-block">Potential MRP Loss</small>
                                <h5 class="fw-bold text-danger font-monospace m-0">{{ inr_format($expiredMrpVal) }}</h5>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card dh-card shadow-sm border-start border-4 border-info h-100">
                    <div class="card-body p-3 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted extra-small uppercase fw-bold">TOTAL EXPIRING QUANTITY</span>
                            <h2 class="fw-bold text-info m-0 font-monospace">{{ number_format($totalExpiringUnits) }}</h2>
                            <small class="text-info fw-semibold extra-small"><i class="bi bi-box-seam me-1"></i> Stock Units Expiring / Expired</small>
                        </div>
                        <div class="p-3 bg-info-subtle text-info rounded-circle fs-3">
                            <i class="bi bi-boxes"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- FILTER TOOLBAR & TABS -->
    <div class="card dh-card mb-3 shadow-sm">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('reports.expiry') }}" id="expiryFilterForm" class="row g-2 align-items-center">
                <input type="hidden" name="status" id="statusInput" value="{{ $status }}">
                
                <!-- STATUS TABS -->
                <div class="col-md-5">
                    <div class="btn-group w-100" role="group">
                        <button type="button" class="btn btn-sm btn-outline-warning {{ $status === 'near_expiry' ? 'active fw-bold' : '' }}" onclick="setStatusTab('near_expiry')">
                            Near Expiry (6M)
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary {{ $status === 'expiring' ? 'active fw-bold' : '' }}" onclick="setStatusTab('expiring')">
                            Expiring / Expired
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger {{ $status === 'expired' ? 'active fw-bold' : '' }}" onclick="setStatusTab('expired')">
                            Expired
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-dark {{ $status === 'all' ? 'active fw-bold' : '' }}" onclick="setStatusTab('all')">
                            All Stock
                        </button>
                    </div>
                </div>

                <!-- LIVE SEARCH INPUT -->
                <div class="col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" 
                               id="expirySearchInput" 
                               name="search" 
                               class="form-control fw-semibold" 
                               placeholder="Search Product Name, Salt, or Batch Number..." 
                               value="{{ $search }}" 
                               autocomplete="off">
                    </div>
                </div>

                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-danger fw-bold w-50">Filter</button>
                    <a href="{{ route('reports.expiry') }}" class="btn btn-sm btn-outline-secondary w-50">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- EXPIRY REPORT TABLE GRID -->
    <div class="card dh-card shadow-sm">
        <div class="card-header-clean bg-light d-flex align-items-center justify-content-between">
            <h6 class="fw-bold m-0 text-dark">
                <i class="bi bi-table me-2 text-danger"></i> Batch-Level Expiry Audit List
            </h6>
            <span class="badge bg-secondary-subtle text-secondary border">Showing {{ count($batches) }} Batch Records</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="expiryReportTable" style="font-size: 0.85rem;">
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
                            <th class="text-center">Stock Qty</th>
                            <th class="text-end">Value by PTR (₹)</th>
                            <th class="text-end">Value by MRP (₹)</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $sr = 1; @endphp
                        @forelse($batches as $b)
                            @php
                                $ptrVal = $b->stock_qty * $b->purchase_rate;
                                $mrpVal = $b->stock_qty * $b->mrp;
                            @endphp
                            <tr class="expiry-row">
                                <td class="text-muted small">{{ $sr++ }}</td>
                                <td><strong class="text-dark fs-6 d-block">{{ $b->product->name ?? 'N/A' }}</strong></td>
                                <td class="small text-muted">{{ $b->product->composition ?? 'Generic' }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $b->product->pack_size ?? '10' }}</span></td>
                                <td><span class="badge bg-light text-dark border">{{ $b->product->rack_number ?? 'General' }}</span></td>
                                <td><strong class="font-monospace text-secondary">{{ $b->batch_no }}</strong></td>
                                <td><span class="fw-semibold font-monospace">{{ indian_date($b->expiry_date) }}</span></td>
                                <td class="text-end font-monospace">₹ {{ number_format($b->mrp, 2) }}</td>
                                <td class="text-end font-monospace">₹ {{ number_format($b->purchase_rate, 2) }}</td>
                                <td class="text-center font-monospace fw-bold fs-6">{{ $b->stock_qty }}</td>
                                <td class="text-end font-monospace fw-bold text-secondary">₹ {{ number_format($ptrVal, 2) }}</td>
                                <td class="text-end font-monospace fw-bold text-danger">₹ {{ number_format($mrpVal, 2) }}</td>
                                <td class="text-center">
                                    @if($b->expiry_status === 'EXPIRED')
                                        <span class="badge bg-danger text-white font-monospace"><i class="bi bi-x-circle me-1"></i> EXPIRED</span>
                                    @elseif($b->expiry_status === 'NEAR EXPIRY')
                                        <span class="badge bg-warning text-dark font-monospace"><i class="bi bi-exclamation-triangle me-1"></i> NEAR EXPIRY</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle me-1"></i> ACTIVE</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" class="text-center text-muted py-4">No inventory batches match the specified criteria.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script>
function setStatusTab(val) {
    document.getElementById('statusInput').value = val;
    document.getElementById('expiryFilterForm').submit();
}

// LIVE SEARCH ON KEYPRESS (WITHOUT REQUIRING ENTER)
document.getElementById('expirySearchInput').addEventListener('keyup', function() {
    const q = this.value.toLowerCase().trim();
    const rows = document.querySelectorAll('.expiry-row');
    rows.forEach(row => {
        const txt = row.textContent.toLowerCase();
        row.style.display = txt.includes(q) ? '' : 'none';
    });
});
</script>
@endsection
