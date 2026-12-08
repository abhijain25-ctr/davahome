@extends('layouts.app')

@section('title', 'Expiry Report - DAVAHOME')

@section('content')
<div class="container-fluid p-3">
    <x-breadcrumb :items="[
        ['label' => 'Reports & Logs', 'url' => route('reports.index')],
        ['label' => 'Stock Reports', 'url' => route('reports.stock-hub')],
        ['label' => 'Expiry Report']
    ]" />

    <!-- PAGE HEADER -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div class="d-flex align-items-center gap-3">
            <div class="p-2.5 rounded-3 border bg-danger-subtle text-danger">
                <i class="bi bi-hourglass-split fs-3"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0 text-dark">EXPIRY REPORT</h4>
                <p class="text-muted small mb-0">Track batches approaching expiry or already expired</p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('reports.stock.expiry.export', request()->query()) }}" class="btn btn-success btn-sm fw-bold" style="background-color: #16833B; border-color: #16833B;">
                <i class="bi bi-file-earmark-excel me-1"></i> EXPORT EXCEL
            </a>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card border-0 shadow-sm bg-white mb-3 p-3 rounded-3 border">
        <form method="GET" action="{{ route('reports.stock.expiry') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label extra-small font-monospace fw-bold text-muted uppercase mb-1">EXPIRY STATUS</label>
                <select name="expiry_status" class="form-select form-select-sm fw-bold border-danger">
                    <option value="All" {{ $expiryStatus === 'All' ? 'selected' : '' }}>All Batches</option>
                    <option value="Expired" {{ $expiryStatus === 'Expired' ? 'selected' : '' }}>Expired Only</option>
                    <option value="1_month" {{ $expiryStatus === '1_month' ? 'selected' : '' }}>Within 1 Month</option>
                    <option value="3_months" {{ $expiryStatus === '3_months' ? 'selected' : '' }}>Within 3 Months</option>
                    <option value="6_months" {{ $expiryStatus === '6_months' ? 'selected' : '' }}>Within 6 Months</option>
                    <option value="12_months" {{ $expiryStatus === '12_months' ? 'selected' : '' }}>Within 12 Months</option>
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label extra-small font-monospace fw-bold text-muted uppercase mb-1">SEARCH MEDICINE / BATCH NO</label>
                <input type="text" name="search" class="form-control form-control-sm font-monospace" placeholder="e.g. Augmentin / AU69983" value="{{ $search }}">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-danger fw-bold w-100" style="background-color: #DC2626; border-color: #DC2626;">
                    <i class="bi bi-filter me-1"></i> Filter Batches
                </button>
                <a href="{{ route('reports.stock.expiry') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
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
                            <th>MFG DATE</th>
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
                            <tr class="{{ $row->status === 'EXPIRED' ? 'table-danger' : ($row->status === 'EXPIRING SOON' ? 'table-warning' : '') }}">
                                <td class="font-monospace text-muted">{{ $idx + 1 }}</td>
                                <td class="font-monospace fw-bold text-dark">{{ $row->product_code }}</td>
                                <td><strong class="text-dark">{{ $row->product_name }}</strong></td>
                                <td><small class="text-muted extra-small">{{ $row->composition }}</small></td>
                                <td><span class="badge bg-light text-dark border">{{ $row->pack_size }}</span></td>
                                <td class="font-monospace fw-bold text-dark">{{ $row->batch_no }}</td>
                                <td><span class="badge bg-secondary-subtle text-secondary border">{{ $row->location }}</span></td>
                                <td class="font-monospace text-muted">{{ $row->mfg_date }}</td>
                                <td class="font-monospace fw-bold {{ $row->status === 'EXPIRED' ? 'text-danger' : ($row->status === 'EXPIRING SOON' ? 'text-dark' : 'text-success') }}">{{ $row->expiry_date }}</td>
                                <td class="text-end font-monospace">₹ {{ number_format($row->mrp, 2) }}</td>
                                <td class="text-end font-monospace fw-bold">₹ {{ number_format($row->sale_rate, 2) }}</td>
                                <td class="text-center font-monospace fw-bold fs-6 {{ $row->status === 'EXPIRED' ? 'text-danger' : '' }}">{{ $row->stock_qty }}</td>
                                <td class="text-end font-monospace fw-bold text-success">₹ {{ number_format($row->stock_value, 2) }}</td>
                                <td class="text-center">
                                    @if($row->status === 'EXPIRED')
                                        <span class="badge bg-danger text-white">EXPIRED</span>
                                    @elseif($row->status === 'EXPIRING SOON')
                                        <span class="badge bg-warning text-dark">EXPIRING SOON</span>
                                    @else
                                        <span class="badge bg-success text-white">SAFE</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14" class="text-center text-muted py-4 font-monospace">No batches found matching the selected expiry filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
