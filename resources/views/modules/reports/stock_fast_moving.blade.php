@extends('layouts.app')

@section('title', 'Fast-Moving Stock Report - DAVAHOME')

@section('content')
<div class="container-fluid p-3">
    <x-breadcrumb :items="[
        ['label' => 'Reports & Logs', 'url' => route('reports.index')],
        ['label' => 'Stock Reports', 'url' => route('reports.stock-hub')],
        ['label' => 'Fast-Moving Stock']
    ]" />

    <!-- PAGE HEADER -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div class="d-flex align-items-center gap-3">
            <div class="p-2.5 rounded-3 border bg-success-subtle text-success">
                <i class="bi bi-lightning-charge fs-3"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0 text-dark">FAST-MOVING STOCK REPORT</h4>
                <p class="text-muted small mb-0">Highest selling medicines ranked by units sold</p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('reports.stock.fast-moving.export', request()->query()) }}" class="btn btn-success btn-sm fw-bold" style="background-color: #16833B; border-color: #16833B;">
                <i class="bi bi-file-earmark-excel me-1"></i> EXPORT EXCEL
            </a>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card border-0 shadow-sm bg-white mb-3 p-3 rounded-3 border">
        <form method="GET" action="{{ route('reports.stock.fast-moving') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label extra-small font-monospace fw-bold text-muted uppercase mb-1">TIME PERIOD</label>
                <select name="period" class="form-select form-select-sm fw-bold border-success">
                    <option value="7_days" {{ $period === '7_days' ? 'selected' : '' }}>7 Days</option>
                    <option value="15_days" {{ $period === '15_days' ? 'selected' : '' }}>15 Days</option>
                    <option value="1_month" {{ $period === '1_month' ? 'selected' : '' }}>1 Month (30 Days)</option>
                    <option value="2_months" {{ $period === '2_months' ? 'selected' : '' }}>2 Months (60 Days)</option>
                    <option value="3_months" {{ $period === '3_months' ? 'selected' : '' }}>3 Months (90 Days)</option>
                    <option value="6_months" {{ $period === '6_months' ? 'selected' : '' }}>6 Months (180 Days)</option>
                    <option value="12_months" {{ $period === '12_months' ? 'selected' : '' }}>12 Months (365 Days)</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label extra-small font-monospace fw-bold text-muted uppercase mb-1">TOP ITEMS</label>
                <select name="top" class="form-select form-select-sm fw-bold border-success">
                    <option value="10" {{ $top === '10' ? 'selected' : '' }}>Top 10</option>
                    <option value="25" {{ $top === '25' ? 'selected' : '' }}>Top 25 (Default)</option>
                    <option value="50" {{ $top === '50' ? 'selected' : '' }}>Top 50</option>
                    <option value="all" {{ $top === 'all' ? 'selected' : '' }}>All Items</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label extra-small font-monospace fw-bold text-muted uppercase mb-1">SEARCH MEDICINE</label>
                <input type="text" name="search" class="form-control form-control-sm font-monospace" placeholder="e.g. Dolo / Augmentin" value="{{ $search }}">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-success fw-bold w-100" style="background-color: #16833B; border-color: #16833B;">
                    <i class="bi bi-filter me-1"></i> Filter
                </button>
                <a href="{{ route('reports.stock.fast-moving') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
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
                            <th class="text-center" style="width: 50px;">RANK</th>
                            <th>PRODUCT CODE</th>
                            <th>PRODUCT NAME</th>
                            <th>SALT / COMPOSITION</th>
                            <th>PACK</th>
                            <th class="text-center text-warning">UNITS SOLD</th>
                            <th class="text-center">BILLS SOLD</th>
                            <th>LAST SALE DATE</th>
                            <th class="text-center">CURRENT STOCK</th>
                            <th class="text-end">SALE RATE (₹)</th>
                            <th class="text-end">STOCK VALUE (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $idx => $row)
                            <tr>
                                <td class="text-center font-monospace fw-bold fs-6 {{ $idx < 3 ? 'text-warning' : 'text-muted' }}">#{{ $idx + 1 }}</td>
                                <td class="font-monospace fw-bold text-dark">{{ $row->product_code }}</td>
                                <td><strong class="text-dark">{{ $row->product_name }}</strong></td>
                                <td><small class="text-muted extra-small">{{ $row->composition }}</small></td>
                                <td><span class="badge bg-light text-dark border">{{ $row->pack_size }}</span></td>
                                <td class="text-center font-monospace fw-bold fs-5 text-success">{{ $row->units_sold }}</td>
                                <td class="text-center font-monospace font-semibold">{{ $row->bills_sold }} Bills</td>
                                <td class="font-monospace text-muted">{{ $row->last_sale_date }}</td>
                                <td class="text-center font-monospace fw-bold">{{ $row->current_stock }}</td>
                                <td class="text-end font-monospace">₹ {{ number_format($row->sale_rate, 2) }}</td>
                                <td class="text-end font-monospace fw-bold text-success">₹ {{ number_format($row->stock_value, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center text-muted py-4 font-monospace">No sales records found for the selected time period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
