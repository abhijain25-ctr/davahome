@extends('layouts.app')

@section('title', 'Sales GST / Tax Report - DAVAHOME Admin')

@section('content')
<style>
.gst-report-shell {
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

<div class="gst-report-shell container-fluid p-0">
    
    <!-- BREADCRUMB NAVIGATION -->
    <div class="mb-2">
        <x-breadcrumb :items="[
            ['label' => 'Dashboard', 'url' => (Auth::check() && Auth::user()->isAdmin()) ? route('admin.dashboard') : route('dashboard')],
            ['label' => 'Sales & Reports', 'url' => route('reports.index')],
            ['label' => 'Sales GST / Tax Report']
        ]" />
    </div>

    <!-- HEADER BAR -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h4 class="fw-extrabold m-0 text-dark">
                    <i class="bi bi-file-earmark-spreadsheet text-warning me-2"></i> SALES GST / TAX REPORT
                </h4>
                <span class="badge bg-warning text-dark px-2.5 py-1 fw-bold">GST Compliance</span>
            </div>
            <p class="text-muted small mb-0">
                Taxable turnover, CGST, SGST, IGST & rate-wise breakdown &bull; Period: <strong>{{ strtoupper(str_replace('_', ' ', $period)) }}</strong>
            </p>
        </div>

        <!-- ACTION BUTTONS -->
        <div class="d-flex align-items-center gap-2 report-actions">
            <a href="{{ route('reports.sales.export-csv', ['type' => 'gst_tax', 'store' => $selectedStore, 'period' => $period, 'start_date' => request('start_date'), 'end_date' => request('end_date')]) }}" class="btn btn-sm btn-outline-success fw-bold px-3">
                <i class="bi bi-file-earmark-excel me-1"></i> Export Excel (CSV)
            </a>
            <button type="button" class="btn btn-sm btn-dark fw-bold px-3" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Print Report
            </button>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card border-0 shadow-sm rounded-3 p-3 mb-3 bg-white filter-bar">
        <form action="{{ route('reports.sales.gst-tax') }}" method="GET" class="row g-2 align-items-center">
            <!-- STORE FILTER -->
            <div class="col-md-3">
                <label class="form-label extra-small fw-bold text-dark mb-1">STORE / LOCATION</label>
                <select name="store" class="form-select form-select-sm fw-bold border-success" onchange="this.form.submit()">
                    <option value="ALL STORES" {{ $selectedStore == 'ALL STORES' ? 'selected' : '' }}>ALL STORES (Consolidated)</option>
                    @foreach($storesList as $st)
                        <option value="{{ $st }}" {{ $selectedStore == $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>

            <!-- GSTIN FILTER -->
            <div class="col-md-3">
                <label class="form-label extra-small fw-bold text-dark mb-1">FILTER GSTIN</label>
                <input type="text" name="gstin" class="form-control form-control-sm font-monospace text-uppercase" placeholder="Filter by GSTIN..." value="{{ request('gstin') }}">
            </div>

            <!-- DATE PERIOD FILTER -->
            <div class="col-md-3">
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

            <div class="col-md-3 mt-auto">
                <button type="submit" class="btn btn-sm btn-success fw-bold w-100" style="background-color: #16833B !important;">
                    <i class="bi bi-funnel me-1"></i> Apply Filter
                </button>
            </div>
        </form>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="row g-2 mb-3">
        <div class="col">
            <div class="p-2.5 bg-white rounded-3 shadow-xs border text-center">
                <small class="text-muted extra-small uppercase d-block fw-bold">TOTAL TAXABLE VALUE</small>
                <strong class="fs-5 text-dark font-monospace">₹ {{ number_format($totalTaxable, 2) }}</strong>
            </div>
        </div>
        <div class="col">
            <div class="p-2.5 bg-white rounded-3 shadow-xs border text-center">
                <small class="text-muted extra-small uppercase d-block fw-bold">CGST (STATE)</small>
                <strong class="fs-5 text-primary font-monospace">₹ {{ number_format($totalCgst, 2) }}</strong>
            </div>
        </div>
        <div class="col">
            <div class="p-2.5 bg-white rounded-3 shadow-xs border text-center">
                <small class="text-muted extra-small uppercase d-block fw-bold">SGST (CENTRAL)</small>
                <strong class="fs-5 text-primary font-monospace">₹ {{ number_format($totalSgst, 2) }}</strong>
            </div>
        </div>
        <div class="col">
            <div class="p-2.5 bg-white rounded-3 shadow-xs border text-center">
                <small class="text-muted extra-small uppercase d-block fw-bold">IGST (INTEGRATED)</small>
                <strong class="fs-5 text-secondary font-monospace">₹ {{ number_format($totalIgst, 2) }}</strong>
            </div>
        </div>
        <div class="col">
            <div class="p-2.5 bg-warning-subtle text-warning-emphasis rounded-3 shadow-xs border text-center">
                <small class="text-muted extra-small uppercase d-block fw-bold">TOTAL GST TAX</small>
                <strong class="fs-4 text-warning-emphasis font-monospace">₹ {{ number_format($totalGst, 2) }}</strong>
            </div>
        </div>
        <div class="col">
            <div class="p-2.5 bg-success text-white rounded-3 shadow-sm border text-center" style="background-color: #16833B !important;">
                <small class="text-white opacity-75 extra-small uppercase d-block fw-bold">TOTAL SALES</small>
                <strong class="fs-4 text-white font-monospace">₹ {{ number_format($totalSales, 2) }}</strong>
            </div>
        </div>
    </div>

    <!-- 1. TAX-RATE BREAKDOWN TABLE (0%, 5%, 12%, 18%, 28%) -->
    <div class="report-card overflow-hidden mb-4">
        <div class="p-2.5 bg-dark text-white fw-bold fs-7 d-flex align-items-center justify-content-between">
            <span><i class="bi bi-percent me-2 text-warning"></i> GST RATE-WISE BREAKDOWN DIRECTORY</span>
            <span class="badge bg-secondary font-monospace">{{ count($itemsBreakdown) }} Rates Active</span>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle report-table mb-0">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 120px;">GST RATE</th>
                        <th class="text-end">TAXABLE VALUE (₹)</th>
                        <th class="text-end">CGST (₹)</th>
                        <th class="text-end">SGST (₹)</th>
                        <th class="text-end">IGST (₹)</th>
                        <th class="text-end">TOTAL GST (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($itemsBreakdown as $ib)
                        <tr>
                            <td class="text-center">
                                <span class="badge bg-warning text-dark font-monospace fs-6 px-3 py-1">{{ $ib['gst_rate'] }}</span>
                            </td>
                            <td class="text-end font-monospace fw-bold">₹ {{ number_format($ib['taxable_value'], 2) }}</td>
                            <td class="text-end font-monospace">₹ {{ number_format($ib['cgst'], 2) }}</td>
                            <td class="text-end font-monospace">₹ {{ number_format($ib['sgst'], 2) }}</td>
                            <td class="text-end font-monospace text-muted">₹ {{ number_format($ib['igst'], 2) }}</td>
                            <td class="text-end font-monospace fw-extrabold text-warning-emphasis">₹ {{ number_format($ib['total_gst'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-3">No GST rate breakdown data available.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 2. STORE-WISE GST BREAKDOWN TABLE -->
    <div class="report-card overflow-hidden">
        <div class="p-2.5 bg-secondary text-white fw-bold fs-7 d-flex align-items-center justify-content-between">
            <span><i class="bi bi-shop me-2"></i> STORE-WISE GST LIABILITY BREAKDOWN</span>
            <span class="badge bg-light text-dark font-monospace">{{ count($storeGstBreakdown) }} Outlets</span>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle report-table mb-0">
                <thead>
                    <tr>
                        <th>STORE / LOCATION</th>
                        <th>GSTIN SNAPSHOT</th>
                        <th>STATE</th>
                        <th class="text-end">TAXABLE VALUE (₹)</th>
                        <th class="text-end">CGST (₹)</th>
                        <th class="text-end">SGST (₹)</th>
                        <th class="text-end">IGST (₹)</th>
                        <th class="text-end">TOTAL GST (₹)</th>
                        <th class="text-end">NET SALES (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($storeGstBreakdown as $sg)
                        <tr>
                            <td><strong>{{ $sg['store_name'] }}</strong></td>
                            <td><span class="font-monospace text-secondary extra-small fw-bold">{{ $sg['gstin'] }}</span></td>
                            <td><span class="badge bg-light text-dark border extra-small">{{ $sg['state'] }}</span></td>
                            <td class="text-end font-monospace">₹ {{ number_format($sg['taxable_value'], 2) }}</td>
                            <td class="text-end font-monospace">₹ {{ number_format($sg['cgst'], 2) }}</td>
                            <td class="text-end font-monospace">₹ {{ number_format($sg['sgst'], 2) }}</td>
                            <td class="text-end font-monospace text-muted">₹ {{ number_format($sg['igst'], 2) }}</td>
                            <td class="text-end font-monospace fw-bold text-warning-emphasis">₹ {{ number_format($sg['total_gst'], 2) }}</td>
                            <td class="text-end font-monospace fw-extrabold text-success">₹ {{ number_format($sg['net_sales'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-3">No store GST breakdown available.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
