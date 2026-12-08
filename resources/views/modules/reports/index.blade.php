@extends('layouts.app')

@section('title', 'GST Reports & Audit Hub - DAVAHOME')

@push('styles')
<style>
.gst-report-card {
    background: #ffffff;
    border: 1px solid #e2e8f0 !important;
    border-radius: 12px !important;
    transition: background-color 0.28s ease, transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.28s ease, border-color 0.28s ease !important;
    cursor: pointer;
    overflow: hidden;
    min-height: 145px;
}

.gst-report-card:hover {
    background-color: #0F1B33 !important;
    transform: translateY(-4px);
    box-shadow: 0 12px 24px rgba(15, 27, 51, 0.25) !important;
    border-color: #16833B !important;
}

.gst-report-card:hover h6 {
    color: #ffffff !important;
}

.gst-report-card:hover p {
    color: #cbd5e1 !important;
}

.gst-icon-box {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: all 0.25s ease;
}

.gst-report-card:hover .gst-icon-box {
    background-color: #16833B !important;
    color: #ffffff !important;
}

.gst-report-card:hover .text-success {
    color: #4ade80 !important;
}

.gst-report-card .bi-arrow-right {
    transition: transform 0.2s ease;
}

.gst-report-card:hover .bi-arrow-right {
    transform: translateX(4px);
}

.dh-breadcrumb-link {
    color: #64748b;
    text-decoration: none;
    transition: color 0.15s ease-in-out;
}

.dh-breadcrumb-link:hover {
    color: #16833B !important;
}

.reports-header-icon-box {
    width: 52px;
    height: 52px;
    border-radius: 12px;
    background: linear-gradient(135deg, #e6f4ea 0%, #e0f2fe 100%) !important;
    border: 1px solid #93c5fd !important;
    box-shadow: 0 4px 10px rgba(2, 132, 199, 0.12);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.reports-header-icon-box i {
    background: linear-gradient(135deg, #16833B 0%, #0284c7 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    display: inline-block;
}
</style>
@endpush

@section('content')
<div class="container-fluid p-3">

    <!-- PAGE HEADER & BREADCRUMB -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div>
            <div class="small text-muted mb-1 font-monospace extra-small">
                <a href="{{ route('reports.index') }}" class="dh-breadcrumb-link">Reports & Logs</a> &gt; 
                <strong class="text-success">GST Reports</strong>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="reports-header-icon-box">
                    <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="gstPieGreenGrad" x1="3" y1="3" x2="25" y2="25" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#16833B"/>
                                <stop offset="100%" stop-color="#22c55e"/>
                            </linearGradient>
                            <linearGradient id="gstPieCyanGrad" x1="17" y1="1" x2="30" y2="14" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#0284c7"/>
                                <stop offset="100%" stop-color="#38bdf8"/>
                            </linearGradient>
                            <linearGradient id="gstPieNavyGrad" x1="17" y1="16" x2="30" y2="26" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#0F1B33"/>
                                <stop offset="100%" stop-color="#1e293b"/>
                            </linearGradient>
                            <filter id="gstPieDropShadow" x="-10%" y="-10%" width="130%" height="130%">
                                <feDropShadow dx="0.5" dy="1" stdDeviation="0.8" flood-color="#0F1B33" flood-opacity="0.2"/>
                            </filter>
                        </defs>
                        <path d="M 15 16 L 15 3 A 13 13 0 1 0 24.19 25.19 Z" fill="url(#gstPieGreenGrad)" filter="url(#gstPieDropShadow)"/>
                        <path d="M 17 14 L 17 1 A 13 13 0 0 1 30 14 Z" fill="url(#gstPieCyanGrad)" filter="url(#gstPieDropShadow)"/>
                        <path d="M 17 16 L 30 16 A 13 13 0 0 1 26.19 25.19 Z" fill="url(#gstPieNavyGrad)" filter="url(#gstPieDropShadow)"/>
                        <circle cx="16" cy="15" r="1.2" fill="#ffffff" opacity="0.85"/>
                    </svg>
                </div>
                <div>
                    <h4 class="fw-bold mb-0 text-dark">GST REPORTS</h4>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('reports.gst.export', ['report_code' => 'SALES_REGISTER']) }}" class="btn btn-success btn-sm fw-bold" style="background-color: #16833B; border-color: #16833B;">
                <i class="bi bi-file-earmark-excel me-1"></i> EXPORT EXCEL
            </a>
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm fw-bold">
                <i class="bi bi-printer me-1"></i> Print Summary
            </button>
        </div>
    </div>

    <!-- INDIVIDUAL GST REPORT BUTTON CARDS GRID -->
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-3 mb-3">

        <!-- 1. PURCHASE REGISTER -->
        <div class="col">
            <a href="{{ route('purchase.reports.gst') }}" class="card h-100 border-0 shadow-sm text-decoration-none gst-report-card">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="mb-2">
                        <div class="gst-icon-box bg-success-subtle text-success">
                            <i class="bi bi-receipt-cutoff fs-5"></i>
                        </div>
                    </div>
                    <div class="mb-2">
                        <h6 class="fw-bold text-dark mb-0">Purchase Register</h6>
                    </div>
                    <div class="d-flex align-items-center text-success fw-bold extra-small mt-auto">
                        <span>View report</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </div>
                </div>
            </a>
        </div>

        <!-- 2. PURCHASE BILLS (ADMIN ONLY) -->
        @if(Auth::user()->isAdmin())
        <div class="col">
            <a href="{{ route('purchase.history') }}" class="card h-100 border-0 shadow-sm text-decoration-none gst-report-card">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="mb-2">
                        <div class="gst-icon-box bg-primary-subtle text-primary">
                            <i class="bi bi-file-earmark-text fs-5"></i>
                        </div>
                    </div>
                    <div class="mb-2">
                        <h6 class="fw-bold text-dark mb-0">Purchase Bills</h6>
                    </div>
                    <div class="d-flex align-items-center text-success fw-bold extra-small mt-auto">
                        <span>View report</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </div>
                </div>
            </a>
        </div>
        @endif

        <!-- 3. SALES REGISTER -->
        <div class="col">
            <a href="{{ route('reports.sales-register') }}" class="card h-100 border-0 shadow-sm text-decoration-none gst-report-card">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="mb-2">
                        <div class="gst-icon-box bg-success-subtle text-success">
                            <i class="bi bi-graph-up-arrow fs-5"></i>
                        </div>
                    </div>
                    <div class="mb-2">
                        <h6 class="fw-bold text-dark mb-0">Sales Register</h6>
                    </div>
                    <div class="d-flex align-items-center text-success fw-bold extra-small mt-auto">
                        <span>View report</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </div>
                </div>
            </a>
        </div>

        <!-- 4. SALES BILLS -->
        <div class="col">
            <a href="{{ route('billing.history') }}" class="card h-100 border-0 shadow-sm text-decoration-none gst-report-card">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="mb-2">
                        <div class="gst-icon-box bg-info-subtle text-info">
                            <i class="bi bi-clock-history fs-5"></i>
                        </div>
                    </div>
                    <div class="mb-2">
                        <h6 class="fw-bold text-dark mb-0">Sales Bills</h6>
                    </div>
                    <div class="d-flex align-items-center text-success fw-bold extra-small mt-auto">
                        <span>View report</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </div>
                </div>
            </a>
        </div>

        <!-- 5. DAY WISE SUMMARY -->
        <div class="col">
            <a href="{{ route('reports.day-wise') }}" class="card h-100 border-0 shadow-sm text-decoration-none gst-report-card">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="mb-2">
                        <div class="gst-icon-box bg-warning-subtle text-warning">
                            <i class="bi bi-calendar-check fs-5"></i>
                        </div>
                    </div>
                    <div class="mb-2">
                        <h6 class="fw-bold text-dark mb-0">Day Wise Summary</h6>
                    </div>
                    <div class="d-flex align-items-center text-success fw-bold extra-small mt-auto">
                        <span>View report</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </div>
                </div>
            </a>
        </div>

        <!-- 6. GSTR-3B -->
        <div class="col">
            <a href="{{ route('reports.gstr3b') }}" class="card h-100 border-0 shadow-sm text-decoration-none gst-report-card">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="mb-2">
                        <div class="gst-icon-box bg-danger-subtle text-danger">
                            <i class="bi bi-file-earmark-spreadsheet fs-5"></i>
                        </div>
                    </div>
                    <div class="mb-2">
                        <h6 class="fw-bold text-dark mb-0">GSTR-3B</h6>
                    </div>
                    <div class="d-flex align-items-center text-success fw-bold extra-small mt-auto">
                        <span>View report</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </div>
                </div>
            </a>
        </div>

        <!-- 7. GSTR-1 -->
        <div class="col">
            <a href="{{ route('reports.gstr1') }}" class="card h-100 border-0 shadow-sm text-decoration-none gst-report-card">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="mb-2">
                        <div class="gst-icon-box bg-success-subtle text-success">
                            <i class="bi bi-journal-check fs-5"></i>
                        </div>
                    </div>
                    <div class="mb-2">
                        <h6 class="fw-bold text-dark mb-0">GSTR-1</h6>
                    </div>
                    <div class="d-flex align-items-center text-success fw-bold extra-small mt-auto">
                        <span>View report</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </div>
                </div>
            </a>
        </div>

        <!-- 8. GSTR-2A -->
        <div class="col">
            <a href="{{ route('reports.gstr2a') }}" class="card h-100 border-0 shadow-sm text-decoration-none gst-report-card">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="mb-2">
                        <div class="gst-icon-box bg-secondary-subtle text-secondary">
                            <i class="bi bi-arrow-down-left-square fs-5"></i>
                        </div>
                    </div>
                    <div class="mb-2">
                        <h6 class="fw-bold text-dark mb-0">GSTR-2A</h6>
                    </div>
                    <div class="d-flex align-items-center text-success fw-bold extra-small mt-auto">
                        <span>View report</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </div>
                </div>
            </a>
        </div>

        <!-- 9. HSN WISE GST -->
        <div class="col">
            <a href="{{ route('reports.hsn-gst') }}" class="card h-100 border-0 shadow-sm text-decoration-none gst-report-card">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="mb-2">
                        <div class="gst-icon-box bg-primary-subtle text-primary">
                            <i class="bi bi-upc-scan fs-5"></i>
                        </div>
                    </div>
                    <div class="mb-2">
                        <h6 class="fw-bold text-dark mb-0">HSN Wise GST</h6>
                    </div>
                    <div class="d-flex align-items-center text-success fw-bold extra-small mt-auto">
                        <span>View report</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </div>
                </div>
            </a>
        </div>

        <!-- 10. COMPOSITION GST REPORT -->
        <div class="col">
            <a href="{{ route('reports.composition-gst') }}" class="card h-100 border-0 shadow-sm text-decoration-none gst-report-card">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="mb-2">
                        <div class="gst-icon-box bg-warning-subtle text-dark">
                            <i class="bi bi-building-check fs-5"></i>
                        </div>
                    </div>
                    <div class="mb-2">
                        <h6 class="fw-bold text-dark mb-0">Composition GST Report</h6>
                    </div>
                    <div class="d-flex align-items-center text-success fw-bold extra-small mt-auto">
                        <span>View report</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </div>
                </div>
            </a>
        </div>

        <!-- 11. GSTR-2B -->
        <div class="col">
            <a href="{{ route('reports.gstr2b') }}" class="card h-100 border-0 shadow-sm text-decoration-none gst-report-card">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="mb-2">
                        <div class="gst-icon-box bg-info-subtle text-info">
                            <i class="bi bi-clipboard2-check fs-5"></i>
                        </div>
                    </div>
                    <div class="mb-2">
                        <h6 class="fw-bold text-dark mb-0">GSTR-2B</h6>
                    </div>
                    <div class="d-flex align-items-center text-success fw-bold extra-small mt-auto">
                        <span>View report</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </div>
                </div>
            </a>
        </div>
    </div>

</div>
@endsection
