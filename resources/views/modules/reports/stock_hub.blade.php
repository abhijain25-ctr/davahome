@extends('layouts.app')

@section('title', 'Stock Reports Hub - DAVAHOME')

@push('styles')
<style>
.stock-report-card {
    background: #ffffff;
    border: 1px solid #e2e8f0 !important;
    border-radius: 12px !important;
    transition: background-color 0.28s ease, transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.28s ease, border-color 0.28s ease !important;
    cursor: pointer;
    overflow: hidden;
}

.stock-report-card:hover {
    background-color: #0F1B33 !important;
    transform: translateY(-4px);
    box-shadow: 0 16px 32px rgba(15, 27, 51, 0.25) !important;
    border-color: #16833B !important;
}

.stock-report-card:hover h5 {
    color: #ffffff !important;
}

.stock-report-card:hover p {
    color: #cbd5e1 !important;
}

.stock-icon-box {
    width: 48px;
    height: 48px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: all 0.25s ease;
}

.stock-report-card:hover .stock-icon-box {
    background-color: #16833B !important;
    color: #ffffff !important;
}

.stock-report-card:hover .text-success {
    color: #4ade80 !important;
}

.stock-report-card .bi-arrow-right {
    transition: transform 0.2s ease;
}

.stock-report-card:hover .bi-arrow-right {
    transform: translateX(4px);
}

.dh-breadcrumb-link {
    color: #64748b;
    text-decoration: none;
    transition: color 0.15s ease-in-out;
    cursor: pointer;
    display: inline-block;
}

.dh-breadcrumb-link:hover, .dh-breadcrumb-link:focus {
    color: #16833B !important;
    text-decoration: underline;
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
    <div class="d-flex align-items-center justify-content-between mb-4 bg-white p-3 rounded-3 shadow-sm border">
        <div>
            <div class="small text-muted mb-1 font-monospace extra-small">
                <a href="{{ route('reports.index') }}" class="dh-breadcrumb-link">Reports & Logs</a> &gt; 
                <strong class="text-success">Stock Reports</strong>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="reports-header-icon-box">
                    <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="stkPieGreenGrad" x1="3" y1="3" x2="25" y2="25" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#16833B"/>
                                <stop offset="100%" stop-color="#22c55e"/>
                            </linearGradient>
                            <linearGradient id="stkPieCyanGrad" x1="17" y1="1" x2="30" y2="14" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#0284c7"/>
                                <stop offset="100%" stop-color="#38bdf8"/>
                            </linearGradient>
                            <linearGradient id="stkPieNavyGrad" x1="17" y1="16" x2="30" y2="26" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#0F1B33"/>
                                <stop offset="100%" stop-color="#1e293b"/>
                            </linearGradient>
                            <filter id="stkPieDropShadow" x="-10%" y="-10%" width="130%" height="130%">
                                <feDropShadow dx="0.5" dy="1" stdDeviation="0.8" flood-color="#0F1B33" flood-opacity="0.2"/>
                            </filter>
                        </defs>
                        <path d="M 15 16 L 15 3 A 13 13 0 1 0 24.19 25.19 Z" fill="url(#stkPieGreenGrad)" filter="url(#stkPieDropShadow)"/>
                        <path d="M 17 14 L 17 1 A 13 13 0 0 1 30 14 Z" fill="url(#stkPieCyanGrad)" filter="url(#stkPieDropShadow)"/>
                        <path d="M 17 16 L 30 16 A 13 13 0 0 1 26.19 25.19 Z" fill="url(#stkPieNavyGrad)" filter="url(#stkPieDropShadow)"/>
                        <circle cx="16" cy="15" r="1.2" fill="#ffffff" opacity="0.85"/>
                    </svg>
                </div>
                <div>
                    <h4 class="fw-bold mb-0 text-dark">STOCK REPORTS</h4>
                    <p class="text-muted small mb-0">Inventory movement, expiry and stock analysis</p>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-sm fw-bold">
                <i class="bi bi-grid me-1"></i> Reports Overview
            </a>
            <a href="{{ route('inventory.index') }}" class="btn btn-success btn-sm fw-bold" style="background-color: #16833B; border-color: #16833B;">
                <i class="bi bi-boxes me-1"></i> Live Inventory Stock
            </a>
        </div>
    </div>

    <!-- 5 STOCK REPORT CARDS GRID -->
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 mb-4">

        <!-- 1. EXPIRY REPORT -->
        <div class="col">
            <a href="{{ route('reports.stock.expiry') }}" class="card h-100 border-0 shadow-sm text-decoration-none stock-report-card">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div class="stock-icon-box bg-danger-subtle text-danger">
                            <i class="bi bi-hourglass-split fs-3"></i>
                        </div>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-1">1. EXPIRY REPORT</h5>
                        <p class="text-muted small mb-3">Batches approaching expiry or already expired. Filter by 1, 3, 6, 12 months with batch-level details.</p>
                    </div>
                    <div class="d-flex align-items-center text-success fw-bold small mt-auto">
                        <span>View Report</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </div>
                </div>
            </a>
        </div>

        <!-- 2. NON-MOVING STOCK -->
        <div class="col">
            <a href="{{ route('reports.stock.non-moving') }}" class="card h-100 border-0 shadow-sm text-decoration-none stock-report-card">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div class="stock-icon-box bg-warning-subtle text-dark">
                            <i class="bi bi-pause-circle fs-3"></i>
                        </div>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-1">2. NON-MOVING STOCK</h5>
                        <p class="text-muted small mb-3">Products & batches with no sale movement over 1, 2, 3, 6, 9, 12 months. Track idle capital investment.</p>
                    </div>
                    <div class="d-flex align-items-center text-success fw-bold small mt-auto">
                        <span>View Report</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </div>
                </div>
            </a>
        </div>

        <!-- 3. FAST-MOVING STOCK -->
        <div class="col">
            <a href="{{ route('reports.stock.fast-moving') }}" class="card h-100 border-0 shadow-sm text-decoration-none stock-report-card">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div class="stock-icon-box bg-success-subtle text-success">
                            <i class="bi bi-lightning-charge fs-3"></i>
                        </div>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-1">3. FAST-MOVING STOCK</h5>
                        <p class="text-muted small mb-3">Highest selling medicines ranked by units sold over 7 days, 15 days, 1-12 months (Top 10/25/50/All).</p>
                    </div>
                    <div class="d-flex align-items-center text-success fw-bold small mt-auto">
                        <span>View Report</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </div>
                </div>
            </a>
        </div>

        <!-- 4. COMPLETE AVAILABLE STOCK -->
        <div class="col">
            <a href="{{ route('reports.stock.available') }}" class="card h-100 border-0 shadow-sm text-decoration-none stock-report-card">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div class="stock-icon-box bg-primary-subtle text-primary">
                            <i class="bi bi-boxes fs-3"></i>
                        </div>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-1">4. COMPLETE AVAILABLE STOCK</h5>
                        <p class="text-muted small mb-3">Full inventory audit statement of all saleable stock with batch, location, MRP, sale rate & valuation.</p>
                    </div>
                    <div class="d-flex align-items-center text-success fw-bold small mt-auto">
                        <span>View Report</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </div>
                </div>
            </a>
        </div>

        <!-- 5. STOCK AUDIT -->
        <div class="col">
            <a href="{{ route('reports.stock-audit') }}" class="card h-100 border-0 shadow-sm text-decoration-none stock-report-card">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div class="stock-icon-box bg-success-subtle text-success">
                            <i class="bi bi-clipboard-data fs-3"></i>
                        </div>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-1">5. STOCK AUDIT</h5>
                        <p class="text-muted small mb-3">Detailed batch-wise inventory, unit stock conversion and sale-price valuation.</p>
                    </div>
                    <div class="d-flex align-items-center text-success fw-bold small mt-auto">
                        <span>View Report</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </div>
                </div>
            </a>
        </div>

    </div>

</div>
@endsection
