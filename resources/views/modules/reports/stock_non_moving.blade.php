@extends('layouts.app')

@section('title', 'Non-Moving Stock Report - DAVAHOME')

@section('content')
<div class="container-fluid p-3">
    <x-breadcrumb :items="[
        ['label' => 'Reports & Logs', 'url' => route('reports.index')],
        ['label' => 'Stock Reports', 'url' => route('reports.stock-hub')],
        ['label' => 'Non-Moving Stock']
    ]" />

    <!-- PAGE HEADER -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div class="d-flex align-items-center gap-3">
            <div class="p-2.5 rounded-3 border bg-warning-subtle text-dark">
                <i class="bi bi-pause-circle fs-3"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0 text-dark">NON-MOVING STOCK REPORT</h4>
                <p class="text-muted small mb-0">Products & batches with no sale movement for selected period</p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('reports.stock.non-moving.export', request()->query()) }}" class="btn btn-success btn-sm fw-bold" style="background-color: #16833B; border-color: #16833B;">
                <i class="bi bi-file-earmark-excel me-1"></i> EXPORT EXCEL
            </a>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card border-0 shadow-sm bg-white mb-3 p-3 rounded-3 border">
        <form method="GET" action="{{ route('reports.stock.non-moving') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label extra-small font-monospace fw-bold text-muted uppercase mb-1">NON-MOVING FOR</label>
                <select name="period" class="form-select form-select-sm fw-bold border-warning">
                    <option value="1_month" {{ $period === '1_month' ? 'selected' : '' }}>1 Month (30 Days)</option>
                    <option value="2_months" {{ $period === '2_months' ? 'selected' : '' }}>2 Months (60 Days)</option>
                    <option value="3_months" {{ $period === '3_months' ? 'selected' : '' }}>3 Months (90 Days)</option>
                    <option value="6_months" {{ $period === '6_months' ? 'selected' : '' }}>6 Months (180 Days)</option>
                    <option value="9_months" {{ $period === '9_months' ? 'selected' : '' }}>9 Months (270 Days)</option>
                    <option value="12_months" {{ $period === '12_months' ? 'selected' : '' }}>12 Months (365 Days)</option>
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label extra-small font-monospace fw-bold text-muted uppercase mb-1">SEARCH MEDICINE / BATCH NO</label>
                <input type="text" name="search" class="form-control form-control-sm font-monospace" placeholder="e.g. Paracetamol / BATCH-12" value="{{ $search }}">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-warning text-dark fw-bold w-100" style="background-color: #F4B400; border-color: #F4B400;">
                    <i class="bi bi-filter me-1"></i> Filter Non-Moving
                </button>
                <a href="{{ route('reports.stock.non-moving') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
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
                            <th>LAST SALE DATE</th>
                            <th class="text-center">DAYS SINCE LAST SALE</th>
                            <th class="text-center">AVAILABLE QTY</th>
                            <th class="text-end">SALE RATE (₹)</th>
                            <th class="text-end">STOCK VALUE (₹)</th>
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
                                <td>
                                    @if($row->last_sale_date === 'Never Sold')
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Never Sold</span>
                                    @else
                                        <span class="font-monospace text-dark">{{ $row->last_sale_date }}</span>
                                    @endif
                                </td>
                                <td class="text-center font-monospace fw-bold text-warning">{{ $row->days_since_sale }} Days</td>
                                <td class="text-center font-monospace fw-bold fs-6">{{ $row->stock_qty }}</td>
                                <td class="text-end font-monospace">₹ {{ number_format($row->sale_rate, 2) }}</td>
                                <td class="text-end font-monospace fw-bold text-success">₹ {{ number_format($row->stock_value, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center text-muted py-4 font-monospace">No non-moving products found for the selected period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
