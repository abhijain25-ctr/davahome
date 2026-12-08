@extends('layouts.app')

@section('title', 'Store-Wise Sales Report - DAVAHOME Admin')

@section('content')
<style>
.sales-report-shell {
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
    .dh-top-header, .dh-horizontal-nav, .report-actions, .filter-bar, .pagination, .btn {
        display: none !important;
    }
    body {
        background: #ffffff !important;
    }
    .report-card {
        border: none !important;
        box-shadow: none !important;
    }
}
</style>

<div class="sales-report-shell container-fluid p-0">
    
    <!-- BREADCRUMB NAVIGATION -->
    <div class="mb-2">
        <x-breadcrumb :items="[
            ['label' => 'Dashboard', 'url' => (Auth::check() && Auth::user()->isAdmin()) ? route('admin.dashboard') : route('dashboard')],
            ['label' => 'Sales & Reports', 'url' => route('reports.index')],
            ['label' => 'Store-Wise Sales Report']
        ]" />
    </div>

    <!-- HEADER BAR -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h4 class="fw-extrabold m-0 text-dark">
                    <i class="bi bi-graph-up-arrow text-success me-2"></i> STORE-WISE SALES REPORT
                </h4>
                <span class="badge bg-success text-white px-2.5 py-1 fw-bold">Admin Analytics</span>
            </div>
            <p class="text-muted small mb-0">
                Consolidated & Store-isolated retail sales audit &bull; Period: <strong>{{ strtoupper(str_replace('_', ' ', $period)) }}</strong>
            </p>
        </div>

        <!-- ACTION BUTTONS -->
        <div class="d-flex align-items-center gap-2 report-actions">
            <a href="{{ route('reports.sales.export-csv', ['type' => 'store_wise', 'store' => $selectedStore, 'period' => $period, 'start_date' => request('start_date'), 'end_date' => request('end_date')]) }}" class="btn btn-sm btn-outline-success fw-bold px-3">
                <i class="bi bi-file-earmark-excel me-1"></i> Export Excel (CSV)
            </a>
            <button type="button" class="btn btn-sm btn-dark fw-bold px-3" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Print Report
            </button>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="card border-0 shadow-sm rounded-3 p-3 mb-3 bg-white filter-bar">
        <form action="{{ route('reports.sales.store-wise') }}" method="GET" class="row g-2 align-items-center">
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

            @if($period == 'custom')
                <div class="col-md-2">
                    <label class="form-label extra-small fw-bold text-dark mb-1">START DATE</label>
                    <input type="date" name="start_date" class="form-control form-control-sm font-monospace" value="{{ request('start_date') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label extra-small fw-bold text-dark mb-1">END DATE</label>
                    <input type="date" name="end_date" class="form-control form-control-sm font-monospace" value="{{ request('end_date') }}">
                </div>
            @endif

            <div class="col-md-2 mt-auto">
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
                <small class="text-muted extra-small uppercase d-block fw-bold">TOTAL BILLS</small>
                <strong class="fs-5 text-dark font-monospace">{{ $totalBills }}</strong>
            </div>
        </div>
        <div class="col">
            <div class="p-2.5 bg-white rounded-3 shadow-xs border text-center">
                <small class="text-muted extra-small uppercase d-block fw-bold">TOTAL QTY</small>
                <strong class="fs-5 text-primary font-monospace">{{ $totalQty }} Units</strong>
            </div>
        </div>
        <div class="col">
            <div class="p-2.5 bg-white rounded-3 shadow-xs border text-center">
                <small class="text-muted extra-small uppercase d-block fw-bold">GROSS MRP</small>
                <strong class="fs-5 text-dark font-monospace">₹ {{ number_format($totalMrp, 2) }}</strong>
            </div>
        </div>
        <div class="col">
            <div class="p-2.5 bg-white rounded-3 shadow-xs border text-center">
                <small class="text-muted extra-small uppercase d-block fw-bold">DISCOUNT</small>
                <strong class="fs-5 text-danger font-monospace">₹ {{ number_format($totalDiscount, 2) }}</strong>
            </div>
        </div>
        <div class="col">
            <div class="p-2.5 bg-white rounded-3 shadow-xs border text-center">
                <small class="text-muted extra-small uppercase d-block fw-bold">TAXABLE SALES</small>
                <strong class="fs-5 text-dark font-monospace">₹ {{ number_format($taxableSales, 2) }}</strong>
            </div>
        </div>
        <div class="col">
            <div class="p-2.5 bg-white rounded-3 shadow-xs border text-center">
                <small class="text-muted extra-small uppercase d-block fw-bold">TOTAL GST</small>
                <strong class="fs-5 text-warning-emphasis font-monospace">₹ {{ number_format($totalGst, 2) }}</strong>
            </div>
        </div>
        <div class="col">
            <div class="p-2.5 bg-white rounded-3 shadow-xs border text-center">
                <small class="text-muted extra-small uppercase d-block fw-bold">TOTAL RETURNS</small>
                <strong class="fs-5 text-danger font-monospace">₹ {{ number_format($totalReturns, 2) }}</strong>
            </div>
        </div>
        <div class="col">
            <div class="p-2.5 bg-success text-white rounded-3 shadow-sm border text-center" style="background-color: #16833B !important;">
                <small class="text-white opacity-75 extra-small uppercase d-block fw-bold">NET SALES</small>
                <strong class="fs-4 text-white font-monospace">₹ {{ number_format($netSalesAfterReturn, 2) }}</strong>
            </div>
        </div>
    </div>

    <!-- STORE COMPARISON SUMMARY TABLE -->
    <div class="report-card overflow-hidden mb-4">
        <div class="p-2.5 bg-dark text-white fw-bold fs-7 d-flex align-items-center justify-content-between">
            <span><i class="bi bi-shop me-2 text-warning"></i> STORE SALES SUMMARY DIRECTORY</span>
            <span class="badge bg-secondary font-monospace">{{ count($storeSummaries) }} Stores</span>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle report-table mb-0">
                <thead>
                    <tr>
                        <th>STORE / OUTLET LOCATION</th>
                        <th class="text-center">BILLS</th>
                        <th class="text-center">TOTAL QTY</th>
                        <th class="text-end">GROSS MRP (₹)</th>
                        <th class="text-end">DISCOUNT (₹)</th>
                        <th class="text-end">TAXABLE (₹)</th>
                        <th class="text-end">GST (₹)</th>
                        <th class="text-end">RETURNS (₹)</th>
                        <th class="text-end">NET SALES (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($storeSummaries as $ss)
                        <tr>
                            <td>
                                <a href="{{ route('reports.sales.store-wise', ['store' => $ss['store_name'], 'period' => $period]) }}" class="fw-bold text-dark text-decoration-none">
                                    <i class="bi bi-building me-1 text-success"></i> {{ $ss['store_name'] }}
                                </a>
                            </td>
                            <td class="text-center font-monospace fw-bold">{{ $ss['bills'] }}</td>
                            <td class="text-center font-monospace">{{ $ss['qty'] }}</td>
                            <td class="text-end font-monospace">₹ {{ number_format($ss['gross_mrp'], 2) }}</td>
                            <td class="text-end font-monospace text-danger">₹ {{ number_format($ss['discount'], 2) }}</td>
                            <td class="text-end font-monospace">₹ {{ number_format($ss['taxable'], 2) }}</td>
                            <td class="text-end font-monospace text-warning-emphasis">₹ {{ number_format($ss['gst'], 2) }}</td>
                            <td class="text-end font-monospace text-danger">₹ {{ number_format($ss['returns'], 2) }}</td>
                            <td class="text-end font-monospace fw-extrabold text-success">₹ {{ number_format($ss['net_sales'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-3">No store sales summary data available.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- INVOICE TRANSACTIONS TABLE -->
    <div class="report-card overflow-hidden">
        <div class="p-2.5 bg-secondary text-white fw-bold fs-7 d-flex align-items-center justify-content-between">
            <span><i class="bi bi-receipt me-2"></i> ITEMIZED SALES TRANSACTIONS</span>
            <span class="badge bg-light text-dark font-monospace">{{ $bills->total() }} Invoices</span>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle report-table mb-0">
                <thead>
                    <tr>
                        <th style="width: 90px;">DATE</th>
                        <th style="width: 140px;">STORE</th>
                        <th style="width: 120px;">GSTIN</th>
                        <th style="width: 120px;">INVOICE NO.</th>
                        <th>CUSTOMER</th>
                        <th class="text-center" style="width: 70px;">ITEMS</th>
                        <th class="text-center" style="width: 60px;">QTY</th>
                        <th class="text-end" style="width: 90px;">TAXABLE (₹)</th>
                        <th class="text-end" style="width: 80px;">GST (₹)</th>
                        <th class="text-end" style="width: 70px;">ROUND</th>
                        <th class="text-end" style="width: 100px;">NET SALE (₹)</th>
                        <th class="text-center" style="width: 80px;">MODE</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bills as $b)
                        @php
                            $iCount = $b->items->count();
                            $qCount = $b->items->sum('quantity');
                        @endphp
                        <tr>
                            <td class="font-monospace extra-small">{{ indian_date($b->bill_date) }}</td>
                            <td><span class="badge bg-light text-dark border extra-small font-monospace">{{ $b->store_name ?: 'DAVAHOME Udaipur' }}</span></td>
                            <td><span class="font-monospace extra-small text-secondary">{{ $b->gstin ?: '08AAAAA0000A1Z5' }}</span></td>
                            <td>
                                <a href="{{ route('billing.show', $b->id) }}" class="font-monospace fw-bold text-success text-decoration-none">
                                    {{ $b->bill_no }}
                                </a>
                            </td>
                            <td><strong>{{ $b->customer_name }}</strong></td>
                            <td class="text-center font-monospace">{{ $iCount }}</td>
                            <td class="text-center font-monospace fw-bold">{{ $qCount }}</td>
                            <td class="text-end font-monospace">₹ {{ number_format($b->total_amount, 2) }}</td>
                            <td class="text-end font-monospace text-warning-emphasis">₹ {{ number_format($b->gst_amount, 2) }}</td>
                            <td class="text-end font-monospace extra-small">{{ number_format($b->round_off, 2) }}</td>
                            <td class="text-end font-monospace fw-bold text-dark">₹ {{ number_format($b->net_amount, 2) }}</td>
                            <td class="text-center">
                                <span class="badge bg-secondary-subtle text-secondary border font-monospace">{{ $b->payment_mode }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center text-muted py-4">No completed sales invoices found for selected store and date.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($bills->hasPages())
            <div class="card-footer bg-white p-2">
                {{ $bills->appends(request()->query())->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
