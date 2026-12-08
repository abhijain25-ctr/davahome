@extends('layouts.app')

@section('title', 'Reports & Logs Hub - DAVAHOME')

@push('styles')
<style>
.dh-breadcrumb-link {
    color: #64748b;
    text-decoration: none;
    transition: color 0.2s ease;
    cursor: pointer;
}

.dh-breadcrumb-link:hover {
    color: #16833B;
    text-decoration: underline;
}

.reports-header-card {
    background: linear-gradient(135deg, #ffffff 0%, #f4fbf7 50%, #e6f4ea 100%) !important;
    border: 1px solid #dcfce7 !important;
    border-left: 4px solid #16833B !important;
    border-radius: 14px !important;
    box-shadow: 0 4px 12px rgba(22, 131, 59, 0.06) !important;
    position: relative;
    overflow: hidden;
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

.category-overview-card {
    background: #ffffff;
    border: 1px solid #e2e8f0 !important;
    border-radius: 16px !important;
    transition: background-color 0.28s ease, transform 0.28s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.28s ease, border-color 0.28s ease !important;
    cursor: pointer;
    overflow: hidden;
    min-height: 300px;
}

.category-overview-card:hover {
    background-color: #0F1B33 !important;
    transform: translateY(-6px);
    box-shadow: 0 20px 40px rgba(15, 27, 51, 0.25) !important;
}

.category-overview-card:hover h4,
.category-overview-card:hover .category-title {
    color: #ffffff !important;
}

.category-overview-card:hover p {
    color: #cbd5e1 !important;
}

.category-overview-card:hover .border-top {
    border-color: rgba(255, 255, 255, 0.15) !important;
}

.category-icon-box {
    width: 64px;
    height: 64px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: all 0.25s ease;
}

.gst-card:hover {
    border-color: #16833B !important;
}
.gst-card:hover .category-icon-box {
    background-color: #16833B !important;
    color: #ffffff !important;
}
.gst-card:hover .text-success {
    color: #4ade80 !important;
}

.stock-card:hover {
    border-color: #0284c7 !important;
}
.stock-card:hover .category-icon-box {
    background-color: #0284c7 !important;
    color: #ffffff !important;
}
.stock-card:hover .text-info {
    color: #38bdf8 !important;
}

.customer-card:hover {
    border-color: #d97706 !important;
}
.customer-card:hover .category-icon-box {
    background-color: #d97706 !important;
    color: #ffffff !important;
}
.customer-card:hover .text-warning-emphasis {
    color: #fbbf24 !important;
}

.arrow-icon {
    transition: transform 0.2s ease;
}
.category-overview-card:hover .arrow-icon {
    transform: translateX(5px);
}
</style>
@endpush

@section('content')
<div class="container-fluid p-4" style="max-width: 1440px; margin: 0 auto;">

    <!-- ENHANCED BREADCRUMB & HEADER CARD -->
    <div class="mb-4 p-4 reports-header-card">
        <!-- SUBTLE RIGHT DECORATIVE WATERMARK ACCENT -->
        <div class="position-absolute end-0 top-50 translate-middle-y me-4 d-none d-md-block pointer-events-none" style="user-select: none; opacity: 0.15;">
            <svg width="90" height="90" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M 15 16 L 15 3 A 13 13 0 1 0 24.19 25.19 Z" fill="#16833B"/>
                <path d="M 17 14 L 17 1 A 13 13 0 0 1 30 14 Z" fill="#0284c7"/>
                <path d="M 17 16 L 30 16 A 13 13 0 0 1 26.19 25.19 Z" fill="#0F1B33"/>
            </svg>
        </div>

        <div class="position-relative z-1">
            <!-- BREADCRUMB NAVIGATION -->
            <div class="small text-muted mb-2 font-monospace extra-small">
                <a href="{{ route('dashboard') }}" class="dh-breadcrumb-link">Dashboard</a> &gt; 
                <strong class="text-success">Reports & Logs</strong>
            </div>

            <!-- HEADER TITLE & ICON -->
            <div class="d-flex align-items-center gap-3">
                <div class="reports-header-icon-box">
                    <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="pieGreenGrad" x1="3" y1="3" x2="25" y2="25" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#16833B"/>
                                <stop offset="100%" stop-color="#22c55e"/>
                            </linearGradient>
                            <linearGradient id="pieCyanGrad" x1="17" y1="1" x2="30" y2="14" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#0284c7"/>
                                <stop offset="100%" stop-color="#38bdf8"/>
                            </linearGradient>
                            <linearGradient id="pieNavyGrad" x1="17" y1="16" x2="30" y2="26" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#0F1B33"/>
                                <stop offset="100%" stop-color="#1e293b"/>
                            </linearGradient>
                            <filter id="pieDropShadow" x="-10%" y="-10%" width="130%" height="130%">
                                <feDropShadow dx="0.5" dy="1" stdDeviation="0.8" flood-color="#0F1B33" flood-opacity="0.2"/>
                            </filter>
                        </defs>
                        <path d="M 15 16 L 15 3 A 13 13 0 1 0 24.19 25.19 Z" fill="url(#pieGreenGrad)" filter="url(#pieDropShadow)"/>
                        <path d="M 17 14 L 17 1 A 13 13 0 0 1 30 14 Z" fill="url(#pieCyanGrad)" filter="url(#pieDropShadow)"/>
                        <path d="M 17 16 L 30 16 A 13 13 0 0 1 26.19 25.19 Z" fill="url(#pieNavyGrad)" filter="url(#pieDropShadow)"/>
                        <circle cx="16" cy="15" r="1.2" fill="#ffffff" opacity="0.85"/>
                    </svg>
                </div>
                <div>
                    <h3 class="fw-bold mb-0 text-dark" style="letter-spacing: 0.5px;">REPORTS & LOGS</h3>
                    <p class="text-muted small mb-0">GST, inventory and customer reporting</p>
                </div>
            </div>
        </div>
    </div>

    <!-- 3 TOP-LEVEL CATEGORY CARDS GRID -->
    <div class="row row-cols-1 row-cols-md-3 g-4 mb-4">

        <!-- 1. GST REPORTS -->
        <div class="col">
            <a href="{{ route('reports.gst-hub') }}" class="card h-100 border-0 shadow-sm text-decoration-none category-overview-card gst-card">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="mb-4">
                            <div class="category-icon-box bg-success-subtle text-success">
                                <i class="bi bi-file-earmark-bar-graph fs-2"></i>
                            </div>
                        </div>
                        <h4 class="fw-bold text-dark mb-2 category-title">GST REPORTS</h4>
                        <p class="text-muted small mb-3">GST, sales and purchase reporting</p>
                    </div>
                    <div class="pt-3 border-top d-flex align-items-center justify-content-between text-success fw-bold font-monospace small">
                        <span>View Reports</span>
                        <i class="bi bi-arrow-right fs-5 arrow-icon"></i>
                    </div>
                </div>
            </a>
        </div>

        <!-- 2. STOCK REPORTS -->
        <div class="col">
            <a href="{{ route('reports.stock-hub') }}" class="card h-100 border-0 shadow-sm text-decoration-none category-overview-card stock-card">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="mb-4">
                            <div class="category-icon-box bg-info-subtle text-info">
                                <i class="bi bi-box-seam fs-2"></i>
                            </div>
                        </div>
                        <h4 class="fw-bold text-dark mb-2 category-title">STOCK REPORTS</h4>
                        <p class="text-muted small mb-3">Inventory, stock movement and expiry reports</p>
                    </div>
                    <div class="pt-3 border-top d-flex align-items-center justify-content-between text-info fw-bold font-monospace small">
                        <span>View Reports</span>
                        <i class="bi bi-arrow-right fs-5 arrow-icon"></i>
                    </div>
                </div>
            </a>
        </div>

        <!-- 3. CUSTOMER REPORTS -->
        <div class="col">
            <a href="{{ route('reports.customer-hub') }}" class="card h-100 border-0 shadow-sm text-decoration-none category-overview-card customer-card">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="mb-4">
                            <div class="category-icon-box bg-warning-subtle text-warning-emphasis">
                                <i class="bi bi-people fs-2"></i>
                            </div>
                        </div>
                        <h4 class="fw-bold text-dark mb-2 category-title">CUSTOMER REPORTS</h4>
                        <p class="text-muted small mb-3">Customer activity and re-engagement reports</p>
                    </div>
                    <div class="pt-3 border-top d-flex align-items-center justify-content-between text-warning-emphasis fw-bold font-monospace small">
                        <span>View Reports</span>
                        <i class="bi bi-arrow-right fs-5 arrow-icon"></i>
                    </div>
                </div>
            </a>
        </div>

    </div>

</div>
@endsection

