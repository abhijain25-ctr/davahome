@extends('layouts.admin')

@section('title', 'Cash Overview - DAVAHOME Admin')

@push('styles')
<style>
    .dh-kpi-card-navy {
        transition: all 0.25s ease-in-out;
        background-color: #ffffff;
        color: #0f172a;
        border: 1px solid #e2e8f0;
    }
    .dh-kpi-card-navy:hover {
        background-color: #0f172a !important;
        color: #ffffff !important;
        transform: translateY(-3px);
        box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.25) !important;
    }
    .dh-kpi-card-navy:hover .kpi-title,
    .dh-kpi-card-navy:hover .kpi-sub,
    .dh-kpi-card-navy:hover .kpi-val {
        color: #ffffff !important;
    }
    .dh-kpi-card-navy:hover .kpi-icon {
        background-color: rgba(255, 255, 255, 0.15) !important;
        color: #ffffff !important;
    }
    .store-code-badge {
        font-family: monospace;
        font-weight: 700;
        background-color: #f1f5f9;
        color: #0f172a;
        padding: 2px 6px;
        border-radius: 4px;
        border: 1px solid #cbd5e1;
    }
    @media print {
        body { background: #fff !important; }
        .no-print, .dh-hamburger-btn, form, .pagination { display: none !important; }
        .card, .shadow-sm { box-shadow: none !important; border: 1px solid #ddd !important; }
    }
</style>
<!-- Include ApexCharts for Daily Cash Trend -->
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
@endpush

@section('content')
<div class="container-fluid p-0">

    <!-- BREADCRUMB NAVIGATION -->
    <div class="mb-2 no-print">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb extra-small m-0 align-items-center">
                <li class="breadcrumb-item">
                    <a href="{{ route('admin.dashboard') }}" class="text-decoration-none text-muted fw-semibold">
                        <i class="bi bi-house me-1"></i> Dashboard
                    </a>
                </li>
                <li class="breadcrumb-item active text-dark fw-bold" aria-current="page">
                    Cash Overview
                </li>
            </ol>
        </nav>
    </div>

    <!-- PAGE HEADER BAR -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn no-print" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h5 class="fw-bold text-dark m-0">🏢 CASH OVERVIEW</h5>
                    <span class="badge bg-success-subtle text-success border border-success-subtle extra-small fw-bold px-2 py-1">LIVE DATA</span>
                </div>
                <small class="text-muted">Multi-outlet cash position, collections, deposits, expenses and closing overview</small>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap no-print">
            <div class="text-end me-2 d-none d-md-block">
                <div class="extra-small text-muted">
                    Outlets: <strong class="text-dark">{{ $totalOutletsCount }} Total</strong> ({{ $activeOutletsCount }} Active)
                </div>
                <div class="extra-small text-muted">
                    Updated: <span class="font-monospace fw-semibold">{{ $lastRefreshedAt }}</span>
                </div>
            </div>
            <a href="{{ request()->fullUrl() }}" class="btn btn-sm btn-outline-secondary fw-bold" title="Reload live data">
                <i class="bi bi-arrow-clockwise me-1"></i> Refresh
            </a>
            <a href="{{ route('admin.cash.overview.export', request()->all()) }}" class="btn btn-sm btn-outline-success fw-bold">
                <i class="bi bi-file-earmark-excel me-1"></i> EXPORT EXCEL
            </a>
            <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-dark fw-bold">
                <i class="bi bi-printer me-1"></i> PRINT
            </button>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3 no-print">
        <form action="{{ route('admin.cash.overview') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-4 col-sm-6">
                <label class="form-label extra-small fw-bold text-uppercase text-muted mb-1">
                    <i class="bi bi-shop me-1 text-primary"></i> Outlet / Store
                </label>
                <select name="outlet_id" class="form-select form-select-sm fw-bold">
                    <option value="all" {{ $selectedOutletId === 'all' ? 'selected' : '' }}>[ All Outlets Aggregated ]</option>
                    @foreach($outlets as $o)
                        <option value="{{ $o->id }}" {{ $selectedOutletId == $o->id ? 'selected' : '' }}>
                            {{ $o->store_name }} ({{ $o->store_code }}) - {{ $o->city }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3 col-sm-6">
                <label class="form-label extra-small fw-bold text-uppercase text-muted mb-1">
                    <i class="bi bi-calendar-event me-1 text-primary"></i> From Date
                </label>
                <input type="date" name="from_date" class="form-control form-control-sm font-monospace fw-bold" value="{{ $fromDate }}">
            </div>

            <div class="col-md-3 col-sm-6">
                <label class="form-label extra-small fw-bold text-uppercase text-muted mb-1">
                    <i class="bi bi-calendar-event me-1 text-primary"></i> To Date
                </label>
                <input type="date" name="to_date" class="form-control form-control-sm font-monospace fw-bold" value="{{ $toDate }}">
            </div>

            <div class="col-md-2 col-sm-6 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-success fw-bold flex-fill" style="background-color: #16833B !important;">
                    <i class="bi bi-funnel-fill me-1"></i> APPLY FILTER
                </button>
                <a href="{{ route('admin.cash.overview') }}" class="btn btn-sm btn-secondary font-monospace fw-bold" title="Reset Filters">
                    RESET
                </a>
            </div>
        </form>
    </div>

    <!-- TOP 4 KPI CARDS GRID -->
    <div class="row g-3 mb-3">
        <!-- KPI 1: TOTAL AVAILABLE CASH -->
        <div class="col-lg-3 col-md-6 col-12">
            <div class="card h-100 border rounded-3 p-3 shadow-sm dh-kpi-card-navy">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="extra-small fw-bold text-uppercase tracking-wider kpi-title">TOTAL AVAILABLE CASH</span>
                    <div class="rounded-circle p-2 bg-success bg-opacity-10 text-success kpi-icon">
                        <i class="bi bi-wallet2 fs-5"></i>
                    </div>
                </div>
                <h3 class="fw-bold font-monospace mb-1 text-success kpi-val">
                    ₹{{ number_format($totalAvailableCash, 2) }}
                </h3>
                <div class="extra-small text-muted kpi-sub">
                    Authoritative physical cash available
                </div>
            </div>
        </div>

        <!-- KPI 2: CASH SALES IN PERIOD -->
        <div class="col-lg-3 col-md-6 col-12">
            <div class="card h-100 border rounded-3 p-3 shadow-sm dh-kpi-card-navy">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="extra-small fw-bold text-uppercase tracking-wider kpi-title">CASH SALES (PERIOD)</span>
                    <div class="rounded-circle p-2 bg-primary bg-opacity-10 text-primary kpi-icon">
                        <i class="bi bi-cash-stack fs-5"></i>
                    </div>
                </div>
                <h3 class="fw-bold font-monospace mb-1 text-dark kpi-val">
                    ₹{{ number_format($totalCashSales, 2) }}
                </h3>
                <div class="extra-small text-muted kpi-sub">
                    Completed cash sale transactions
                </div>
            </div>
        </div>

        <!-- KPI 3: APPROVED DEPOSITS -->
        <div class="col-lg-3 col-md-6 col-12">
            <div class="card h-100 border rounded-3 p-3 shadow-sm dh-kpi-card-navy">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="extra-small fw-bold text-uppercase tracking-wider kpi-title">APPROVED DEPOSITS</span>
                    <div class="rounded-circle p-2 bg-info bg-opacity-10 text-info kpi-icon">
                        <i class="bi bi-bank fs-5"></i>
                    </div>
                </div>
                <h3 class="fw-bold font-monospace mb-1 text-info kpi-val">
                    ₹{{ number_format($totalApprovedDeposits, 2) }}
                </h3>
                <div class="extra-small text-muted kpi-sub">
                    Approved bank/cash deposits
                </div>
            </div>
        </div>

        <!-- KPI 4: APPROVED EXPENSES -->
        <div class="col-lg-3 col-md-6 col-12">
            <div class="card h-100 border rounded-3 p-3 shadow-sm dh-kpi-card-navy">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="extra-small fw-bold text-uppercase tracking-wider kpi-title">APPROVED EXPENSES</span>
                    <div class="rounded-circle p-2 bg-danger bg-opacity-10 text-danger kpi-icon">
                        <i class="bi bi-receipt-cutoff fs-5"></i>
                    </div>
                </div>
                <h3 class="fw-bold font-monospace mb-1 text-danger kpi-val">
                    ₹{{ number_format($totalApprovedExpenses, 2) }}
                </h3>
                <div class="extra-small text-muted kpi-sub">
                    Approved daily store expenses
                </div>
            </div>
        </div>
    </div>

    <!-- PENDING APPROVALS SUMMARY BANNER -->
    <div class="bg-warning bg-opacity-10 border border-warning rounded-3 p-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-warning text-dark rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                <i class="bi bi-clock-history fs-5"></i>
            </div>
            <div>
                <h6 class="fw-bold text-dark mb-0">PENDING APPROVALS SUMMARY</h6>
                <div class="extra-small text-muted">
                    Pending Deposits: <strong class="text-warning-emphasis font-monospace fs-7">₹{{ number_format($pendingDeposits, 2) }}</strong>
                    <span class="mx-2">|</span>
                    Pending Expenses: <strong class="text-danger font-monospace fs-7">₹{{ number_format($pendingExpenses, 2) }}</strong>
                </div>
            </div>
        </div>

        <a href="{{ route('admin.cash.approvals') }}" class="btn btn-sm btn-warning font-monospace fw-bold text-dark px-3 no-print">
            [ VIEW APPROVALS &gt; ]
        </a>
    </div>

    <!-- CASH RECONCILIATION & CASH FLOW SECTION (2 COLUMNS) -->
    <div class="row g-3 mb-3">
        <!-- CASH RECONCILIATION CARD -->
        <div class="col-lg-7 col-12">
            <div class="card border rounded-3 p-3 shadow-sm h-100 bg-white">
                <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                    <h6 class="fw-bold text-dark m-0">
                        <i class="bi bi-calculator text-primary me-2"></i> CASH RECONCILIATION & CLOSING POSITION
                    </h6>
                    @if($reconciliationStatus === 'RECONCILED')
                        <span class="badge bg-success px-2 py-1 fs-7">✓ RECONCILED</span>
                    @elseif($reconciliationStatus === 'VARIANCE')
                        <span class="badge bg-danger px-2 py-1 fs-7">⚠️ VARIANCE DETECTED</span>
                    @else
                        <span class="badge bg-secondary px-2 py-1 fs-7">Closing Not Recorded</span>
                    @endif
                </div>

                <div class="row g-2 extra-small text-dark mb-3">
                    <div class="col-6 col-md-3">
                        <div class="p-2 bg-light rounded border">
                            <span class="text-muted d-block uppercase">Opening Cash</span>
                            <strong class="font-monospace fs-7">₹{{ number_format($openingBalance, 2) }}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 bg-light rounded border">
                            <span class="text-muted d-block uppercase">+ Cash Sales</span>
                            <strong class="font-monospace fs-7 text-primary">+₹{{ number_format($totalCashSales, 2) }}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 bg-light rounded border">
                            <span class="text-muted d-block uppercase">+ Appr. Deposits</span>
                            <strong class="font-monospace fs-7 text-info">+₹{{ number_format($totalApprovedDeposits, 2) }}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-2 bg-light rounded border">
                            <span class="text-muted d-block uppercase">- Appr. Expenses</span>
                            <strong class="font-monospace fs-7 text-danger">-₹{{ number_format($totalApprovedExpenses, 2) }}</strong>
                        </div>
                    </div>
                </div>

                <div class="border-top pt-2">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="fw-bold text-dark">Expected Closing Cash:</span>
                        <strong class="font-monospace fs-6 text-dark">₹{{ number_format($expectedClosing, 2) }}</strong>
                    </div>
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="fw-bold text-dark">Actual Closing Cash (Daily Closing):</span>
                        <strong class="font-monospace fs-6 text-primary">
                            @if($actualClosing !== null)
                                ₹{{ number_format($actualClosing, 2) }}
                            @else
                                <span class="text-muted fw-normal fst-italic">Closing not recorded</span>
                            @endif
                        </strong>
                    </div>
                    <div class="d-flex align-items-center justify-content-between pt-1 border-top">
                        <span class="fw-bold text-dark">Variance (Actual - Expected):</span>
                        <strong class="font-monospace fs-6 {{ $variance !== null ? ($variance == 0 ? 'text-success' : ($variance > 0 ? 'text-info' : 'text-danger')) : 'text-muted' }}">
                            @if($variance !== null)
                                ₹{{ number_format($variance, 2) }}
                            @else
                                -
                            @endif
                        </strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- COLLECTION & CASH FLOW BREAKDOWN CARD -->
        <div class="col-lg-5 col-12">
            <div class="card border rounded-3 p-3 shadow-sm h-100 bg-white">
                <div class="d-flex align-items-center justify-content-between mb-2 border-bottom pb-2">
                    <h6 class="fw-bold text-dark m-0">
                        <i class="bi bi-pie-chart text-success me-2"></i> COLLECTION & CASH FLOW BREAKDOWN
                    </h6>
                </div>

                <!-- COLLECTION BREAKDOWN -->
                <div class="mb-3">
                    <span class="extra-small fw-bold text-muted text-uppercase d-block mb-1">Payment Mode Collection (Sales)</span>
                    <div class="row g-2 extra-small">
                        <div class="col-4">
                            <div class="p-2 border rounded bg-success bg-opacity-10 text-center">
                                <span class="d-block text-muted">Cash (Physical)</span>
                                <strong class="font-monospace text-success">₹{{ number_format($cashCollection, 2) }}</strong>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 border rounded bg-primary bg-opacity-10 text-center">
                                <span class="d-block text-muted">UPI (Digital)</span>
                                <strong class="font-monospace text-primary">₹{{ number_format($upiCollection, 2) }}</strong>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 border rounded bg-info bg-opacity-10 text-center">
                                <span class="d-block text-muted">Card (Digital)</span>
                                <strong class="font-monospace text-info">₹{{ number_format($cardCollection, 2) }}</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- CASH FLOW BREAKDOWN -->
                <div class="border-top pt-2">
                    <span class="extra-small fw-bold text-muted text-uppercase d-block mb-1">Physical Cash Movement</span>
                    <div class="d-flex align-items-center justify-content-between extra-small mb-1">
                        <span class="text-dark fw-semibold"><i class="bi bi-arrow-down-left-circle text-success me-1"></i> Cash Inflow (Sales + Deposits In):</span>
                        <strong class="font-monospace text-success">₹{{ number_format($cashInflow, 2) }}</strong>
                    </div>
                    <div class="d-flex align-items-center justify-content-between extra-small mb-1">
                        <span class="text-dark fw-semibold"><i class="bi bi-arrow-up-right-circle text-danger me-1"></i> Cash Outflow (Expenses):</span>
                        <strong class="font-monospace text-danger">₹{{ number_format($cashOutflow, 2) }}</strong>
                    </div>
                    <div class="d-flex align-items-center justify-content-between extra-small pt-1 border-top">
                        <span class="fw-bold text-dark">Net Cash Movement:</span>
                        <strong class="font-monospace fs-7 {{ $netCashMovement >= 0 ? 'text-success' : 'text-danger' }}">
                            ₹{{ number_format($netCashMovement, 2) }}
                        </strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- OUTLET-WISE CASH SUMMARY TABLE -->
    <div class="bg-white rounded-3 shadow-sm border overflow-hidden mb-3">
        <div class="p-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h6 class="fw-bold text-dark m-0">
                <i class="bi bi-building me-2 text-primary"></i> OUTLET-WISE CASH SUMMARY
            </h6>
            <span class="extra-small text-muted">Click any outlet row or ledger button to filter specific store data</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle extra-small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>STORE CODE</th>
                        <th>OUTLET NAME</th>
                        <th class="text-end">AVAILABLE CASH (₹)</th>
                        <th class="text-end">CASH SALES (₹)</th>
                        <th class="text-end">PENDING DEP. (₹)</th>
                        <th class="text-end">APPR. DEP. (₹)</th>
                        <th class="text-end">APPR. EXP. (₹)</th>
                        <th class="text-end">EXPECTED CLOSING (₹)</th>
                        <th class="text-end">ACTUAL CLOSING (₹)</th>
                        <th class="text-end">VARIANCE (₹)</th>
                        <th class="text-center">STATUS</th>
                        <th class="text-end">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($outletSummaries as $row)
                        <tr>
                            <td><span class="store-code-badge py-0 px-1">{{ $row['outlet']->store_code }}</span></td>
                            <td>
                                <a href="{{ route('admin.cash.overview', ['outlet_id' => $row['outlet']->id, 'from_date' => $fromDate, 'to_date' => $toDate]) }}" class="fw-bold text-dark text-decoration-none">
                                    {{ $row['outlet']->store_name }}
                                </a>
                                <small class="text-muted d-block extra-small">{{ $row['outlet']->city }}</small>
                            </td>
                            <td class="text-end font-monospace text-success fw-bold fs-7">
                                ₹{{ number_format($row['available_cash'], 2) }}
                            </td>
                            <td class="text-end font-monospace text-dark fw-bold">
                                ₹{{ number_format($row['cash_sales'], 2) }}
                            </td>
                            <td class="text-end font-monospace text-warning fw-bold">
                                ₹{{ number_format($row['pending_deposits'], 2) }}
                            </td>
                            <td class="text-end font-monospace text-info">
                                ₹{{ number_format($row['approved_deposits'], 2) }}
                            </td>
                            <td class="text-end font-monospace text-danger">
                                ₹{{ number_format($row['approved_expenses'], 2) }}
                            </td>
                            <td class="text-end font-monospace text-dark fw-semibold">
                                ₹{{ number_format($row['expected_closing'], 2) }}
                            </td>
                            <td class="text-end font-monospace text-primary fw-semibold">
                                @if($row['actual_closing'] !== null)
                                    ₹{{ number_format($row['actual_closing'], 2) }}
                                @else
                                    <span class="text-muted fw-normal fst-italic">-</span>
                                @endif
                            </td>
                            <td class="text-end font-monospace fw-bold {{ $row['variance'] !== null ? ($row['variance'] == 0 ? 'text-success' : 'text-danger') : 'text-muted' }}">
                                @if($row['variance'] !== null)
                                    ₹{{ number_format($row['variance'], 2) }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-center">
                                @if($row['status'] === 'RECONCILED')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2">RECONCILED</span>
                                @elseif($row['status'] === 'VARIANCE')
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle py-1 px-2">VARIANCE</span>
                                @else
                                    <span class="badge bg-light text-muted border py-1 px-2">CLOSING PENDING</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.outlets.cash', $row['outlet']->id) }}" class="btn btn-xs btn-outline-dark fw-bold">
                                    <i class="bi bi-journal-text me-1"></i> Ledger
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center text-muted py-4">No outlet cash data found for the selected filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- DAILY CASH TREND CHART -->
    <div class="bg-white rounded-3 p-3 shadow-sm border mb-3">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <h6 class="fw-bold text-dark m-0">
                <i class="bi bi-graph-up text-primary me-2"></i> DAILY CASH TREND (NET MOVEMENT & SALES)
            </h6>
            <span class="extra-small text-muted">Daily cash sales vs deposits vs expenses</span>
        </div>

        @if($hasTrendData)
            <div id="cashTrendChart" style="min-height: 250px;"></div>
            @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    var options = {
                        series: [{
                            name: 'Cash Sales',
                            data: @json($trendSales)
                        }, {
                            name: 'Approved Deposits',
                            data: @json($trendDeposits)
                        }, {
                            name: 'Approved Expenses',
                            data: @json($trendExpenses)
                        }, {
                            name: 'Net Cash Movement',
                            data: @json($trendNet)
                        }],
                        chart: {
                            type: 'line',
                            height: 260,
                            toolbar: { show: false }
                        },
                        stroke: {
                            width: [3, 2, 2, 3],
                            curve: 'smooth',
                            dashArray: [0, 0, 0, 4]
                        },
                        colors: ['#16833B', '#0284C7', '#DC2626', '#0F172A'],
                        xaxis: {
                            categories: @json($trendDates),
                            labels: { style: { fontSize: '11px' } }
                        },
                        yaxis: {
                            labels: {
                                formatter: function (val) {
                                    return '₹' + val.toLocaleString();
                                },
                                style: { fontSize: '11px' }
                            }
                        },
                        tooltip: {
                            y: {
                                formatter: function (val) {
                                    return '₹' + val.toLocaleString();
                                }
                            }
                        },
                        grid: { borderColor: '#f1f5f9' },
                        legend: { position: 'top', horizontalAlign: 'right', fontSize: '12px' }
                    };

                    var chart = new ApexCharts(document.querySelector("#cashTrendChart"), options);
                    chart.render();
                });
            </script>
            @endpush
        @else
            <div class="text-center py-4 text-muted extra-small bg-light rounded border">
                <i class="bi bi-bar-chart fs-3 text-muted d-block mb-1"></i>
                No cash transaction trend data recorded for the selected filter range.
            </div>
        @endif
    </div>

    <!-- RECENT CASH ACTIVITY TABLE -->
    <div class="bg-white rounded-3 shadow-sm border overflow-hidden">
        <div class="p-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h6 class="fw-bold text-dark m-0">
                <i class="bi bi-clock-history me-2 text-primary"></i> RECENT CASH ACTIVITY LOG
            </h6>
            <span class="extra-small text-muted">Sorted latest transactions first (Filtered by date & outlet)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle extra-small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>DATE / TIME</th>
                        <th>OUTLET</th>
                        <th>TRANSACTION TYPE</th>
                        <th>REFERENCE NO</th>
                        <th class="text-end">AMOUNT (₹)</th>
                        <th class="text-center">STATUS</th>
                        <th>SUBMITTED BY</th>
                        <th class="text-end">RECEIPT / DETAIL</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($activities as $act)
                        <tr>
                            <td class="font-monospace text-dark">{{ indian_date($act->transaction_date) }}</td>
                            <td>
                                <strong class="text-dark d-block">{{ $act->outlet->store_name ?? 'N/A' }}</strong>
                                <small class="text-muted extra-small">{{ $act->outlet->store_code ?? '' }}</small>
                            </td>
                            <td>
                                @if($act->transaction_type === 'CASH_SALE')
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle py-1 px-2">CASH SALE</span>
                                @elseif($act->transaction_type === 'CASH_DEPOSIT')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2">CASH DEPOSIT</span>
                                @elseif($act->transaction_type === 'CASH_EXPENSE')
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle py-1 px-2">CASH EXPENSE</span>
                                @else
                                    <span class="badge bg-dark-subtle text-dark border py-1 px-2">{{ $act->transaction_type }}</span>
                                @endif
                            </td>
                            <td class="font-monospace text-muted">{{ $act->reference_no ?: '-' }}</td>
                            <td class="text-end font-monospace fw-bold {{ $act->cash_in > 0 ? 'text-success' : 'text-danger' }}">
                                ₹{{ number_format($act->amount, 2) }}
                            </td>
                            <td class="text-center">
                                @if($act->status === 'APPROVED')
                                    <span class="badge bg-success px-2 py-1">APPROVED</span>
                                @elseif($act->status === 'PENDING')
                                    <span class="badge bg-warning text-dark px-2 py-1">PENDING</span>
                                @else
                                    <span class="badge bg-danger px-2 py-1">REJECTED</span>
                                @endif
                            </td>
                            <td>
                                <strong class="text-dark d-block">{{ $act->submitter_name }}</strong>
                                <small class="text-muted font-monospace extra-small">{{ $act->submitter_code }}</small>
                            </td>
                            <td class="text-end text-nowrap">
                                @if($act->receipt_path)
                                    <a href="{{ route('admin.cash.receipt', $act->id) }}" target="_blank" class="btn btn-xs btn-outline-info fw-bold">
                                        <i class="bi bi-file-earmark-image me-1"></i> Receipt
                                    </a>
                                @else
                                    <span class="text-muted extra-small fst-italic">No Attachment</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No cash activities recorded for the selected filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($activities->hasPages())
            <div class="p-2 border-top bg-light d-flex justify-content-end no-print">
                {{ $activities->links() }}
            </div>
        @endif
    </div>

</div>
@endsection

