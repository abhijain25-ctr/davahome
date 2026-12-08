@extends('layouts.app')

@section('title', 'Complete Available Stock Report - DAVAHOME')

@section('content')
<div class="container-fluid p-3">
    <x-breadcrumb :items="[
        ['label' => 'Reports & Logs', 'url' => route('reports.index')],
        ['label' => 'Stock Reports', 'url' => route('reports.stock-hub')],
        ['label' => 'Available Stock']
    ]" />

    <!-- PAGE HEADER -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div class="d-flex align-items-center gap-3">
            <div class="p-2.5 rounded-3 border bg-primary-subtle text-primary">
                <i class="bi bi-boxes fs-3"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0 text-dark">COMPLETE AVAILABLE STOCK REPORT</h4>
                <p class="text-muted small mb-0">Full saleable stock audit statement with batch, location & valuation</p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('reports.stock.available.export', request()->query()) }}" class="btn btn-success btn-sm fw-bold" style="background-color: #16833B; border-color: #16833B;">
                <i class="bi bi-file-earmark-excel me-1"></i> EXPORT EXCEL
            </a>
        </div>
    </div>

    <!-- SUMMARY KPI METRICS CARDS -->
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm bg-white p-3 rounded-3 border-start border-success border-4">
                <small class="text-muted extra-small uppercase fw-bold">TOTAL SALEABLE QUANTITY</small>
                <h4 class="fw-extrabold font-monospace text-dark mb-0">{{ number_format($totalStockQty) }} Units</h4>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm bg-white p-3 rounded-3 border-start border-primary border-4">
                <small class="text-muted extra-small uppercase fw-bold">TOTAL STOCK VALUATION (AT SALE RATE)</small>
                <h4 class="fw-extrabold font-monospace text-primary mb-0">₹ {{ number_format($totalStockVal, 2) }}</h4>
            </div>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card border-0 shadow-sm bg-white mb-3 p-3 rounded-3 border">
        <form method="GET" action="{{ route('reports.stock.available') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label extra-small font-monospace fw-bold text-muted uppercase mb-1">VIEW MODE</label>
                <select name="view_mode" class="form-select form-select-sm fw-bold border-primary">
                    <option value="By Batch" {{ $viewMode === 'By Batch' ? 'selected' : '' }}>By Batch (Default)</option>
                    <option value="By Product" {{ $viewMode === 'By Product' ? 'selected' : '' }}>By Product</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label extra-small font-monospace fw-bold text-muted uppercase mb-1">STOCK STATUS</label>
                <select name="status" class="form-select form-select-sm fw-bold border-primary">
                    <option value="All" {{ $status === 'All' ? 'selected' : '' }}>All Available Stock</option>
                    <option value="Available" {{ $status === 'Available' ? 'selected' : '' }}>Available (Normal)</option>
                    <option value="Low Stock" {{ $status === 'Low Stock' ? 'selected' : '' }}>Low Stock</option>
                    <option value="Near Expiry" {{ $status === 'Near Expiry' ? 'selected' : '' }}>Near Expiry</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label extra-small font-monospace fw-bold text-muted uppercase mb-1">SEARCH MEDICINE / BATCH / CODE</label>
                <input type="text" name="search" class="form-control form-control-sm font-monospace" placeholder="e.g. Paracetamol / BATCH-01" value="{{ $search }}">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary fw-bold w-100">
                    <i class="bi bi-filter me-1"></i> Filter
                </button>
                <a href="{{ route('reports.stock.available') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- DATA TABLE -->
    <div class="card border-0 shadow-sm bg-white rounded-3 border">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-dark font-monospace extra-small">
                        <tr>
                            <th>#</th>
                            <th>PRODUCT CODE</th>
                            <th>PRODUCT NAME</th>
                            <th>SALT / COMPOSITION</th>
                            <th>PACK</th>
                            <th>BATCH NO</th>
                            <th>LOCATION</th>
                            <th>EXPIRY DATE</th>
                            <th class="text-end">MRP (₹)</th>
                            <th class="text-end">SALE RATE (₹)</th>
                            <th class="text-center">AVAILABLE QTY</th>
                            <th class="text-end">STOCK VALUE (₹)</th>
                            <th class="text-center">STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $idx => $row)
                            <tr>
                                <td class="font-monospace text-muted">{{ $idx + 1 }}</td>
                                <td class="font-monospace fw-bold text-dark">{{ $row->product_code }}</td>
                                <td><strong class="text-dark">{{ $row->product_name }}</strong></td>
                                <td><small class="text-muted extra-small">{{ $row->composition }}</small></td>
                                <td><span class="badge bg-light text-dark border">{{ $row->pack_size }}</span></td>
                                <td class="font-monospace fw-bold text-dark">{{ $row->batch_no }}</td>
                                <td><span class="badge bg-secondary-subtle text-secondary border">{{ $row->location }}</span></td>
                                <td class="font-monospace text-muted">{{ $row->expiry_date }}</td>
                                <td class="text-end font-monospace">₹ {{ number_format($row->mrp, 2) }}</td>
                                <td class="text-end font-monospace fw-bold">₹ {{ number_format($row->sale_rate, 2) }}</td>
                                <td class="text-center font-monospace fw-bold fs-6 text-success">{{ $row->stock_qty }}</td>
                                <td class="text-end font-monospace fw-bold text-success">₹ {{ number_format($row->stock_value, 2) }}</td>
                                <td class="text-center">
                                    @if($row->status === 'Low Stock')
                                        <span class="badge bg-warning text-dark">Low Stock</span>
                                    @elseif($row->status === 'Near Expiry')
                                        <span class="badge bg-danger text-white">Near Expiry</span>
                                    @else
                                        <span class="badge bg-success text-white">Available</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" class="text-center text-muted py-4 font-monospace">No saleable stock records found matching current criteria.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
