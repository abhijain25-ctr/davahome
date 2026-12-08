@extends('layouts.app')

@section('title', 'Store Performance Report - DAVAHOME Admin')

@section('content')
<style>
.perf-report-shell {
    background-color: #f8fafc;
    min-height: 100vh;
    padding-bottom: 30px;
}
.report-card {
    background: #ffffff;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
}
.report-table th {
    background-color: #0f172a !important;
    color: #ffffff !important;
    font-size: 0.775rem;
    font-weight: 700;
    text-transform: uppercase;
    padding: 8px 12px !important;
}
.report-table td {
    padding: 8px 12px !important;
    font-size: 0.825rem;
    vertical-align: middle;
}
@media print {
    .dh-top-header, .dh-horizontal-nav, .report-actions, .filter-bar, .btn {
        display: none !important;
    }
    body { background: #ffffff !important; }
    .report-card { border: none !important; box-shadow: none !important; }
}
</style>

<div class="perf-report-shell container-fluid p-0">
    
    <!-- BREADCRUMB NAVIGATION -->
    <div class="mb-2">
        <x-breadcrumb :items="[
            ['label' => 'Dashboard', 'url' => (Auth::check() && Auth::user()->isAdmin()) ? route('admin.dashboard') : route('dashboard')],
            ['label' => 'Sales & Reports', 'url' => route('reports.index')],
            ['label' => 'Store Performance Ranking']
        ]" />
    </div>

    <!-- HEADER BAR -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h4 class="fw-extrabold m-0 text-dark">
                    <i class="bi bi-speedometer text-primary me-2"></i> STORE PERFORMANCE REPORT
                </h4>
                <span class="badge bg-primary text-white px-2.5 py-1 fw-bold">Multi-Outlet KPI</span>
            </div>
            <p class="text-muted small mb-0">
                Comparative outlet sales volume, turnover, payment modes & returns &bull; Period: <strong>{{ strtoupper(str_replace('_', ' ', $period)) }}</strong>
            </p>
        </div>

        <!-- ACTION BUTTONS -->
        <div class="d-flex align-items-center gap-2 report-actions">
            <a href="{{ route('reports.sales.export-csv', ['type' => 'performance', 'store' => $selectedStore, 'period' => $period, 'start_date' => request('start_date'), 'end_date' => request('end_date')]) }}" class="btn btn-sm btn-outline-success fw-bold px-3">
                <i class="bi bi-file-earmark-excel me-1"></i> Export Excel (CSV)
            </a>
            <button type="button" class="btn btn-sm btn-dark fw-bold px-3" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Print Report
            </button>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card border-0 shadow-sm rounded-3 p-3 mb-3 bg-white filter-bar">
        <form action="{{ route('reports.sales.store-performance') }}" method="GET" class="row g-2 align-items-center">
            <!-- STORE FILTER -->
            <div class="col-md-4">
                <label class="form-label extra-small fw-bold text-dark mb-1">STORE / LOCATION</label>
                <select name="store" class="form-select form-select-sm fw-bold border-success" onchange="this.form.submit()">
                    <option value="ALL STORES" {{ $selectedStore == 'ALL STORES' ? 'selected' : '' }}>ALL STORES (Consolidated)</option>
                    @foreach($storesList as $st)
                        <option value="{{ $st }}" {{ $selectedStore == $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>

            <!-- DATE PERIOD FILTER -->
            <div class="col-md-4">
                <label class="form-label extra-small fw-bold text-dark mb-1">DATE PERIOD</label>
                <select name="period" class="form-select form-select-sm font-monospace fw-bold" onchange="this.form.submit()">
                    <option value="today" {{ $period == 'today' ? 'selected' : '' }}>TODAY</option>
                    <option value="yesterday" {{ $period == 'yesterday' ? 'selected' : '' }}>YESTERDAY</option>
                    <option value="this_week" {{ $period == 'this_week' ? 'selected' : '' }}>THIS WEEK</option>
                    <option value="this_month" {{ $period == 'this_month' ? 'selected' : '' }}>THIS MONTH</option>
                    <option value="last_month" {{ $period == 'last_month' ? 'selected' : '' }}>LAST MONTH</option>
                    <option value="this_year" {{ $period == 'this_year' ? 'selected' : '' }}>THIS YEAR</option>
                    <option value="custom" {{ $period == 'custom' ? 'selected' : '' }}>CUSTOM DATE RANGE</option>
                </select>
            </div>

            <div class="col-md-4 mt-auto">
                <button type="submit" class="btn btn-sm btn-success fw-bold w-100" style="background-color: #16833B !important;">
                    <i class="bi bi-funnel me-1"></i> Apply Filter
                </button>
            </div>
        </form>
    </div>

    <!-- STORE PERFORMANCE TABLE -->
    <div class="report-card overflow-hidden">
        <div class="p-2.5 bg-dark text-white fw-bold fs-7 d-flex align-items-center justify-content-between">
            <span><i class="bi bi-trophy me-2 text-warning"></i> MULTI-OUTLET PERFORMANCE DIRECTORY</span>
            <span class="badge bg-secondary font-monospace">{{ count($performanceData) }} Outlets</span>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle report-table mb-0">
                <thead>
                    <tr>
                        <th>STORE LOCATION</th>
                        <th>STATE</th>
                        <th>GSTIN SNAPSHOT</th>
                        <th class="text-center">BILLS</th>
                        <th class="text-center">QTY</th>
                        <th class="text-end">GROSS SALES (₹)</th>
                        <th class="text-end">DISCOUNT (₹)</th>
                        <th class="text-end">TAXABLE (₹)</th>
                        <th class="text-end">GST (₹)</th>
                        <th class="text-end">RETURNS (₹)</th>
                        <th class="text-end">NET SALES (₹)</th>
                        <th>PAYMENT BREAKDOWN (CASH / UPI / CARD)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($performanceData as $pd)
                        <tr>
                            <td>
                                <strong class="text-dark d-block fs-6">{{ $pd['store_name'] }}</strong>
                            </td>
                            <td><span class="badge bg-light text-dark border extra-small">{{ $pd['state'] }}</span></td>
                            <td><span class="font-monospace text-secondary extra-small fw-bold">{{ $pd['gstin'] }}</span></td>
                            <td class="text-center font-monospace fw-bold">{{ $pd['bills'] }}</td>
                            <td class="text-center font-monospace">{{ $pd['total_qty'] }}</td>
                            <td class="text-end font-monospace">₹ {{ number_format($pd['gross_sales'], 2) }}</td>
                            <td class="text-end font-monospace text-danger">₹ {{ number_format($pd['discount'], 2) }}</td>
                            <td class="text-end font-monospace">₹ {{ number_format($pd['taxable_sales'], 2) }}</td>
                            <td class="text-end font-monospace text-warning-emphasis">₹ {{ number_format($pd['gst'], 2) }}</td>
                            <td class="text-end font-monospace text-danger">₹ {{ number_format($pd['returns'], 2) }}</td>
                            <td class="text-end font-monospace fw-extrabold text-success fs-6">₹ {{ number_format($pd['net_sales'], 2) }}</td>
                            <td>
                                <div class="font-monospace extra-small">
                                    <span class="text-success fw-bold">Cash: ₹{{ number_format($pd['cash'], 0) }}</span> | 
                                    <span class="text-primary fw-bold">UPI: ₹{{ number_format($pd['upi'], 0) }}</span> | 
                                    <span class="text-info fw-bold">Card: ₹{{ number_format($pd['card'], 0) }}</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center text-muted py-4">No store performance metrics available.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
