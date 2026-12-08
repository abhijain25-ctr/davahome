@extends('layouts.admin')

@section('title', 'GST Reports Directory - DAVAHOME Admin')

@push('styles')
<style>
    .gst-header-banner {
        background: linear-gradient(135deg, #F0FDF4 0%, #ECFDF5 100%);
        border: 1px solid #DCFCE7;
        border-left: 4px solid #16833B;
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 20px;
    }

    .gst-icon-badge {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        background: #16833B;
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        box-shadow: 0 4px 12px rgba(22, 131, 59, 0.25);
    }

    .gst-filter-card {
        background: #ffffff;
        border: 1px solid #E5E7EB;
        border-radius: 12px;
        padding: 16px 20px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        margin-bottom: 24px;
    }

    .gst-kpi-card {
        background: #ffffff;
        border: 1px solid #E5E7EB;
        border-radius: 10px;
        padding: 14px 16px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        transition: transform 0.15s ease;
    }

    .gst-kpi-card:hover {
        transform: translateY(-2px);
    }

    /* 4-COLUMN DESKTOP REPORT DIRECTORY CARDS */
    .gst-directory-card {
        background: #ffffff;
        border: 1px solid #E5E7EB;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        height: 100%;
        min-height: 155px;
        cursor: pointer;
        transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        text-decoration: none !important;
        position: relative;
        overflow: hidden;
    }

    .gst-card-icon {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        margin-bottom: 12px;
        transition: transform 0.2s ease;
    }

    .gst-card-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: #1F2937;
        margin-bottom: 4px;
        line-height: 1.3;
        transition: color 0.2s ease;
    }

    .gst-card-sub {
        font-size: 0.775rem;
        color: #6B7280;
        margin-bottom: 12px;
        transition: color 0.2s ease;
    }

    .gst-card-action {
        font-size: 0.8rem;
        font-weight: 700;
        color: #16833B;
        display: flex;
        align-items: center;
        gap: 6px;
        margin-top: auto;
        transition: color 0.2s ease, transform 0.2s ease;
    }

    /* APPROVED HOVER STATE: DEEP NAVY BACKGROUND */
    .gst-directory-card:hover {
        background-color: #0A3C23 !important;
        border-color: #0A3C23 !important;
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(10, 60, 35, 0.25);
    }

    .gst-directory-card:hover .gst-card-title {
        color: #ffffff !important;
    }

    .gst-directory-card:hover .gst-card-sub {
        color: #D1D5DB !important;
    }

    .gst-directory-card:hover .gst-card-action {
        color: #34D399 !important;
        transform: translateX(3px);
    }

    .gst-directory-card:hover .gst-card-icon {
        transform: scale(1.08);
    }
</style>
@endpush

@section('content')
<div class="container-fluid p-0">

    <!-- 1. BREADCRUMB -->
    <x-breadcrumb :items="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Reports & Logs', 'url' => '#'],
        ['label' => 'GST Reports']
    ]" />

    <!-- 2. COMPACT GREEN HEADER BANNER -->
    <div class="gst-header-banner d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
                <i class="bi bi-list fs-4"></i>
            </button>
            <div class="gst-icon-badge">
                <i class="bi bi-receipt-cutoff"></i>
            </div>
            <div>
                <h4 class="fw-bold text-dark mb-0 font-monospace">GST REPORTS</h4>
                <p class="text-muted extra-small mb-0">GST, sales and purchase reporting</p>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('admin.reports.gst.export', ['outlet_id' => $selectedOutletId, 'period' => $period, 'from_date' => $fromDate, 'to_date' => $toDate, 'report_type' => 'summary']) }}" class="btn btn-sm btn-outline-success fw-bold bg-white">
                <i class="bi bi-file-earmark-excel me-1"></i> EXPORT EXCEL
            </a>
            <button type="button" class="btn btn-sm btn-admin-primary" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> PRINT SUMMARY
            </button>
        </div>
    </div>

    <!-- 3. COMPACT OUTLET SCOPE & DATE FILTER BAR -->
    <div class="gst-filter-card">
        <form method="GET" action="{{ route('admin.reports.gst.index') }}" class="row g-2 align-items-end">
            <!-- OUTLET SELECTOR -->
            <div class="col-md-4 col-sm-6">
                <label class="form-label extra-small fw-bold text-muted mb-1">REPORTING OUTLET / SCOPE</label>
                <select name="outlet_id" class="form-select form-select-sm fw-bold border-success" onchange="this.form.submit()">
                    <option value="all" {{ $selectedOutletId === 'all' ? 'selected' : '' }}>
                        🌐 All Outlets (Consolidated Management View)
                    </option>
                    @foreach($outlets as $o)
                        <option value="{{ $o->id }}" {{ (string)$selectedOutletId === (string)$o->id ? 'selected' : '' }}>
                            {{ $o->store_name }} ({{ $o->store_code }}) &bull; GSTIN: {{ $o->gstin ?: 'N/A' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- QUICK DATE PERIOD PRESETS -->
            <div class="col-md-4 col-sm-6">
                <label class="form-label extra-small fw-bold text-muted mb-1">DATE PERIOD</label>
                <div class="btn-group w-100" role="group">
                    <a href="{{ route('admin.reports.gst.index', ['outlet_id' => $selectedOutletId, 'period' => 'today']) }}" class="btn btn-xs {{ $period === 'today' ? 'btn-success fw-bold' : 'btn-outline-secondary' }}">Today</a>
                    <a href="{{ route('admin.reports.gst.index', ['outlet_id' => $selectedOutletId, 'period' => 'this_month']) }}" class="btn btn-xs {{ $period === 'this_month' ? 'btn-success fw-bold' : 'btn-outline-secondary' }}">This Month</a>
                    <a href="{{ route('admin.reports.gst.index', ['outlet_id' => $selectedOutletId, 'period' => 'last_month']) }}" class="btn btn-xs {{ $period === 'last_month' ? 'btn-success fw-bold' : 'btn-outline-secondary' }}">Last Month</a>
                    <a href="{{ route('admin.reports.gst.index', ['outlet_id' => $selectedOutletId, 'period' => 'this_quarter']) }}" class="btn btn-xs {{ $period === 'this_quarter' ? 'btn-success fw-bold' : 'btn-outline-secondary' }}">Quarter</a>
                </div>
            </div>

            <!-- FROM DATE & TO DATE -->
            <div class="col-md-2 col-sm-6">
                <label class="form-label extra-small fw-bold text-muted mb-1">FROM DATE</label>
                <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control form-control-sm">
            </div>

            <div class="col-md-2 col-sm-6">
                <label class="form-label extra-small fw-bold text-muted mb-1">TO DATE</label>
                <input type="date" name="to_date" value="{{ $toDate }}" class="form-control form-control-sm">
            </div>

            <input type="hidden" name="period" value="custom">

            <div class="col-12 d-flex justify-content-end gap-2 mt-2">
                <button type="submit" class="btn btn-sm btn-admin-primary px-3">
                    <i class="bi bi-filter me-1"></i> APPLY FILTER
                </button>
                <a href="{{ route('admin.reports.gst.index') }}" class="btn btn-sm btn-outline-secondary px-3">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> RESET
                </a>
            </div>
        </form>

        @if($selectedOutlet)
            <div class="alert alert-success border-success py-1.5 px-3 mb-0 mt-3 extra-small d-flex align-items-center justify-content-between">
                <div>
                    <i class="bi bi-building me-1"></i> Reporting Scope Active: <strong>{{ $selectedOutlet->store_name }} ({{ $selectedOutlet->store_code }})</strong> &bull; GSTIN: <strong class="font-monospace">{{ $selectedOutlet->gstin }}</strong> &bull; State: <strong>{{ $selectedOutlet->state }}</strong>
                </div>
                <span class="badge bg-success text-white">SINGLE OUTLET SCOPE</span>
            </div>
        @else
            <div class="alert alert-info border-info py-1.5 px-3 mb-0 mt-3 extra-small d-flex align-items-center justify-content-between">
                <div>
                    <i class="bi bi-globe me-1"></i> Reporting Scope Active: <strong>All Authorized Outlets (Consolidated Management View)</strong> &bull; Period: <strong>{{ $fromDate }} to {{ $toDate }}</strong>
                </div>
                <span class="badge bg-info text-dark">CONSOLIDATED MANAGEMENT SUMMARY</span>
            </div>
        @endif
    </div>

    <!-- 4. SUMMARY FINANCIAL TAX KPI CARDS -->
    <div class="row g-2 mb-4">
        <div class="col-md">
            <div class="gst-kpi-card border-start border-4 border-success">
                <div class="extra-small text-muted fw-bold">TAXABLE SALES</div>
                <div class="h5 fw-bold text-success mb-0">₹{{ number_format($summary['netTaxableSales'], 2) }}</div>
                <div class="extra-small text-muted mt-1" style="font-size: 0.7rem;">Gross ₹{{ number_format($summary['salesTaxable'], 2) }}</div>
            </div>
        </div>

        <div class="col-md">
            <div class="gst-kpi-card border-start border-4 border-primary">
                <div class="extra-small text-muted fw-bold">OUTPUT GST (SALES)</div>
                <div class="h5 fw-bold text-primary mb-0">₹{{ number_format($summary['netOutputGst'], 2) }}</div>
                <div class="extra-small text-muted mt-1" style="font-size: 0.7rem;">CGST/SGST/IGST Outward</div>
            </div>
        </div>

        <div class="col-md">
            <div class="gst-kpi-card border-start border-4 border-info">
                <div class="extra-small text-muted fw-bold">TAXABLE PURCHASES</div>
                <div class="h5 fw-bold text-info mb-0">₹{{ number_format($summary['netTaxablePurchase'], 2) }}</div>
                <div class="extra-small text-muted mt-1" style="font-size: 0.7rem;">Inward Purchases</div>
            </div>
        </div>

        <div class="col-md">
            <div class="gst-kpi-card border-start border-4 border-warning">
                <div class="extra-small text-muted fw-bold">INPUT GST (PURCHASE)</div>
                <div class="h5 fw-bold text-warning mb-0">₹{{ number_format($summary['netInputGst'], 2) }}</div>
                <div class="extra-small text-muted mt-1" style="font-size: 0.7rem;">Eligible Input Tax Credit</div>
            </div>
        </div>

        <div class="col-md">
            <div class="gst-kpi-card border-start border-4 {{ $summary['netGstPosition'] >= 0 ? 'border-danger' : 'border-success' }}">
                <div class="extra-small text-muted fw-bold">NET GST POSITION</div>
                <div class="h5 fw-bold {{ $summary['netGstPosition'] >= 0 ? 'text-danger' : 'text-success' }} mb-0">
                    ₹{{ number_format(abs($summary['netGstPosition']), 2) }}
                </div>
                <div class="extra-small text-muted mt-1" style="font-size: 0.7rem;">
                    {{ $summary['netGstPosition'] >= 0 ? 'Net Tax Liability Payable' : 'Excess Credit Balance' }}
                </div>
            </div>
        </div>
    </div>

    <!-- 5. 11 REPORT DIRECTORY CARDS (4-COLUMN DESKTOP GRID) -->
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h6 class="fw-bold text-dark font-monospace mb-0 text-uppercase">GST REPORT DIRECTORY</h6>
        <span class="extra-small text-muted">Click any report card to view detailed records</span>
    </div>

    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-3 mb-4">

        <!-- CARD 1: PURCHASE REGISTER -->
        <div class="col">
            <a href="{{ route('admin.reports.gst.purchase-register', ['outlet_id' => $selectedOutletId, 'period' => $period, 'from_date' => $fromDate, 'to_date' => $toDate]) }}" class="gst-directory-card">
                <div>
                    <div class="gst-card-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-journal-arrow-down"></i>
                    </div>
                    <div class="gst-card-title">1. Purchase Register</div>
                    <div class="gst-card-sub">Detailed inward purchase GST ledger & vendor totals.</div>
                </div>
                <div class="gst-card-action">
                    <span>View report</span> <i class="bi bi-arrow-right"></i>
                </div>
            </a>
        </div>

        <!-- CARD 2: PURCHASE BILLS -->
        <div class="col">
            <a href="{{ route('admin.reports.gst.purchase-bills', ['outlet_id' => $selectedOutletId, 'period' => $period, 'from_date' => $fromDate, 'to_date' => $toDate]) }}" class="gst-directory-card">
                <div>
                    <div class="gst-card-icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-file-earmark-spreadsheet"></i>
                    </div>
                    <div class="gst-card-title">2. Purchase Bills</div>
                    <div class="gst-card-sub">Invoice-level inward supplier purchase tax history.</div>
                </div>
                <div class="gst-card-action">
                    <span>View report</span> <i class="bi bi-arrow-right"></i>
                </div>
            </a>
        </div>

        <!-- CARD 3: SALES REGISTER -->
        <div class="col">
            <a href="{{ route('admin.reports.gst.sales-register', ['outlet_id' => $selectedOutletId, 'period' => $period, 'from_date' => $fromDate, 'to_date' => $toDate]) }}" class="gst-directory-card">
                <div>
                    <div class="gst-card-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-journal-arrow-up"></i>
                    </div>
                    <div class="gst-card-title">3. Sales Register</div>
                    <div class="gst-card-sub">Detailed outward sales GST register & tax breakdown.</div>
                </div>
                <div class="gst-card-action">
                    <span>View report</span> <i class="bi bi-arrow-right"></i>
                </div>
            </a>
        </div>

        <!-- CARD 4: SALES BILLS -->
        <div class="col">
            <a href="{{ route('admin.reports.gst.sales-bills', ['outlet_id' => $selectedOutletId, 'period' => $period, 'from_date' => $fromDate, 'to_date' => $toDate]) }}" class="gst-directory-card">
                <div>
                    <div class="gst-card-icon bg-emerald bg-opacity-10 text-success">
                        <i class="bi bi-receipt"></i>
                    </div>
                    <div class="gst-card-title">4. Sales Bills</div>
                    <div class="gst-card-sub">Invoice-level outward sales tax & payment breakdown.</div>
                </div>
                <div class="gst-card-action">
                    <span>View report</span> <i class="bi bi-arrow-right"></i>
                </div>
            </a>
        </div>

        <!-- CARD 5: DAY WISE SUMMARY -->
        <div class="col">
            <a href="{{ route('admin.reports.gst.day-wise', ['outlet_id' => $selectedOutletId, 'period' => $period, 'from_date' => $fromDate, 'to_date' => $toDate]) }}" class="gst-directory-card">
                <div>
                    <div class="gst-card-icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-calendar3-range"></i>
                    </div>
                    <div class="gst-card-title">5. Day Wise Summary</div>
                    <div class="gst-card-sub">Daily sales vs purchase tax movement & net position.</div>
                </div>
                <div class="gst-card-action">
                    <span>View report</span> <i class="bi bi-arrow-right"></i>
                </div>
            </a>
        </div>

        <!-- CARD 6: GSTR-3B -->
        <div class="col">
            <a href="{{ route('admin.reports.gst.gstr3b', ['outlet_id' => $selectedOutletId, 'period' => $period, 'from_date' => $fromDate, 'to_date' => $toDate]) }}" class="gst-directory-card">
                <div>
                    <div class="gst-card-icon bg-purple bg-opacity-10 text-purple" style="color: #8B5CF6;">
                        <i class="bi bi-file-earmark-check"></i>
                    </div>
                    <div class="gst-card-title">6. GSTR-3B</div>
                    <div class="gst-card-sub">Summary tax liability & ITC statutory filing format.</div>
                </div>
                <div class="gst-card-action">
                    <span>View report</span> <i class="bi bi-arrow-right"></i>
                </div>
            </a>
        </div>

        <!-- CARD 7: GSTR-1 -->
        <div class="col">
            <a href="{{ route('admin.reports.gst.gstr1', ['outlet_id' => $selectedOutletId, 'period' => $period, 'from_date' => $fromDate, 'to_date' => $toDate]) }}" class="gst-directory-card">
                <div>
                    <div class="gst-card-icon bg-indigo bg-opacity-10 text-indigo" style="color: #6366F1;">
                        <i class="bi bi-file-earmark-text"></i>
                    </div>
                    <div class="gst-card-title">7. GSTR-1</div>
                    <div class="gst-card-sub">Outward supplies report (B2B, B2C, Sales Returns).</div>
                </div>
                <div class="gst-card-action">
                    <span>View report</span> <i class="bi bi-arrow-right"></i>
                </div>
            </a>
        </div>

        <!-- CARD 8: GSTR-2A -->
        <div class="col">
            <a href="{{ route('admin.reports.gst.gstr2a', ['outlet_id' => $selectedOutletId, 'period' => $period, 'from_date' => $fromDate, 'to_date' => $toDate]) }}" class="gst-directory-card">
                <div>
                    <div class="gst-card-icon bg-teal bg-opacity-10 text-teal" style="color: #14B8A6;">
                        <i class="bi bi-file-earmark-arrow-down"></i>
                    </div>
                    <div class="gst-card-title">8. GSTR-2A</div>
                    <div class="gst-card-sub">Inward purchase tax statement with supplier GSTINs.</div>
                </div>
                <div class="gst-card-action">
                    <span>View report</span> <i class="bi bi-arrow-right"></i>
                </div>
            </a>
        </div>

        <!-- CARD 9: HSN WISE GST -->
        <div class="col">
            <a href="{{ route('admin.reports.gst.hsn', ['outlet_id' => $selectedOutletId, 'period' => $period, 'from_date' => $fromDate, 'to_date' => $toDate]) }}" class="gst-directory-card">
                <div>
                    <div class="gst-card-icon bg-danger bg-opacity-10 text-danger">
                        <i class="bi bi-tags"></i>
                    </div>
                    <div class="gst-card-title">9. HSN Wise GST</div>
                    <div class="gst-card-sub">Product HSN summary, quantities & tax breakdown.</div>
                </div>
                <div class="gst-card-action">
                    <span>View report</span> <i class="bi bi-arrow-right"></i>
                </div>
            </a>
        </div>

        <!-- CARD 10: COMPOSITION GST REPORT -->
        <div class="col">
            <a href="{{ route('admin.reports.gst.composition', ['outlet_id' => $selectedOutletId, 'period' => $period, 'from_date' => $fromDate, 'to_date' => $toDate]) }}" class="gst-directory-card">
                <div>
                    <div class="gst-card-icon bg-warning bg-opacity-10 text-dark">
                        <i class="bi bi-patch-check"></i>
                    </div>
                    <div class="gst-card-title">10. Composition GST Report</div>
                    <div class="gst-card-sub">Composition scheme tax turnover statement.</div>
                </div>
                <div class="gst-card-action">
                    <span>View report</span> <i class="bi bi-arrow-right"></i>
                </div>
            </a>
        </div>

        <!-- CARD 11: GSTR-2B -->
        <div class="col">
            <a href="{{ route('admin.reports.gst.gstr2b', ['outlet_id' => $selectedOutletId, 'period' => $period, 'from_date' => $fromDate, 'to_date' => $toDate]) }}" class="gst-directory-card">
                <div>
                    <div class="gst-card-icon bg-secondary bg-opacity-10 text-secondary">
                        <i class="bi bi-file-earmark-diff"></i>
                    </div>
                    <div class="gst-card-title">11. GSTR-2B</div>
                    <div class="gst-card-sub">System-generated inward ITC reconciliation.</div>
                </div>
                <div class="gst-card-action">
                    <span>View report</span> <i class="bi bi-arrow-right"></i>
                </div>
            </a>
        </div>

    </div>

    <!-- 6. CONSOLIDATED OUTLET-WISE MANAGEMENT TABLE (Visible when ALL OUTLETS scope selected) -->
    @if($selectedOutletId === 'all' && !empty($outletSummaries))
        <div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4">
            <div class="card-header bg-dark text-white py-3 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="fw-bold m-0 font-monospace text-uppercase"><i class="bi bi-diagram-3 me-2"></i> CONSOLIDATED MANAGEMENT SUMMARY — OUTLET WISE BREAKDOWN</h6>
                    <small class="text-white-50 extra-small">Each outlet's independent statutory tax totals across selected date range</small>
                </div>
                <a href="{{ route('admin.reports.gst.outlet-summary', ['outlet_id' => 'all', 'period' => $period, 'from_date' => $fromDate, 'to_date' => $toDate]) }}" class="btn btn-xs btn-outline-light fw-bold">
                    View Full Table <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 extra-small">
                    <thead class="table-light font-monospace text-uppercase">
                        <tr>
                            <th>Outlet / Store Name</th>
                            <th>GSTIN</th>
                            <th class="text-end">Taxable Sales</th>
                            <th class="text-end">Output GST</th>
                            <th class="text-end">Taxable Purchase</th>
                            <th class="text-end">Input GST</th>
                            <th class="text-end">Net GST Position</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($outletSummaries as $item)
                            @php
                                $o = $item['outlet'];
                                $s = $item['summary'];
                            @endphp
                            <tr>
                                <td>
                                    <strong class="text-dark">{{ $o->store_name }}</strong>
                                    <span class="badge bg-light text-dark font-monospace ms-1">{{ $o->store_code }}</span>
                                </td>
                                <td class="font-monospace text-muted">{{ $o->gstin ?: 'N/A' }}</td>
                                <td class="text-end fw-bold text-success">₹{{ number_format($s['netTaxableSales'], 2) }}</td>
                                <td class="text-end font-monospace text-primary">₹{{ number_format($s['netOutputGst'], 2) }}</td>
                                <td class="text-end font-monospace">₹{{ number_format($s['netTaxablePurchase'], 2) }}</td>
                                <td class="text-end font-monospace text-warning">₹{{ number_format($s['netInputGst'], 2) }}</td>
                                <td class="text-end fw-bold {{ $s['netGstPosition'] >= 0 ? 'text-danger' : 'text-success' }}">
                                    ₹{{ number_format(abs($s['netGstPosition']), 2) }}
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('admin.reports.gst.index', ['outlet_id' => $o->id, 'period' => $period, 'from_date' => $fromDate, 'to_date' => $toDate]) }}" class="btn btn-xs btn-outline-success py-0 px-2" title="Switch to {{ $o->store_name }} Scope">
                                        View Scope <i class="bi bi-arrow-right"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

</div>
@endsection
