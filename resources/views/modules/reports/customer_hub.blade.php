@extends('layouts.app')

@section('title', 'Customer Reports - DAVAHOME')

@push('styles')
<style>
.customer-report-card {
    background: #ffffff;
    border: 1px solid #e2e8f0 !important;
    border-radius: 12px !important;
    transition: background-color 0.28s ease, transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.28s ease, border-color 0.28s ease !important;
    cursor: pointer;
    overflow: hidden;
}

.customer-report-card:hover {
    background-color: #0F1B33 !important;
    transform: translateY(-4px);
    box-shadow: 0 16px 32px rgba(15, 27, 51, 0.25) !important;
    border-color: #16833B !important;
}

.customer-report-card:hover h5 {
    color: #ffffff !important;
}

.customer-report-card:hover p {
    color: #cbd5e1 !important;
}

.customer-icon-box {
    width: 48px;
    height: 48px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: all 0.25s ease;
}

.customer-report-card:hover .customer-icon-box {
    background-color: #16833B !important;
    color: #ffffff !important;
}

.customer-report-card:hover .text-success {
    color: #4ade80 !important;
}

.customer-report-card .bi-arrow-right {
    transition: transform 0.2s ease;
}

.customer-report-card:hover .bi-arrow-right {
    transform: translateX(4px);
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
                <strong class="text-success">Customer Reports</strong>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="reports-header-icon-box">
                    <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="cstPieGreenGrad" x1="3" y1="3" x2="25" y2="25" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#16833B"/>
                                <stop offset="100%" stop-color="#22c55e"/>
                            </linearGradient>
                            <linearGradient id="cstPieCyanGrad" x1="17" y1="1" x2="30" y2="14" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#0284c7"/>
                                <stop offset="100%" stop-color="#38bdf8"/>
                            </linearGradient>
                            <linearGradient id="cstPieNavyGrad" x1="17" y1="16" x2="30" y2="26" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#0F1B33"/>
                                <stop offset="100%" stop-color="#1e293b"/>
                            </linearGradient>
                            <filter id="cstPieDropShadow" x="-10%" y="-10%" width="130%" height="130%">
                                <feDropShadow dx="0.5" dy="1" stdDeviation="0.8" flood-color="#0F1B33" flood-opacity="0.2"/>
                            </filter>
                        </defs>
                        <path d="M 15 16 L 15 3 A 13 13 0 1 0 24.19 25.19 Z" fill="url(#cstPieGreenGrad)" filter="url(#cstPieDropShadow)"/>
                        <path d="M 17 14 L 17 1 A 13 13 0 0 1 30 14 Z" fill="url(#cstPieCyanGrad)" filter="url(#cstPieDropShadow)"/>
                        <path d="M 17 16 L 30 16 A 13 13 0 0 1 26.19 25.19 Z" fill="url(#cstPieNavyGrad)" filter="url(#cstPieDropShadow)"/>
                        <circle cx="16" cy="15" r="1.2" fill="#ffffff" opacity="0.85"/>
                    </svg>
                </div>
                <div>
                    <h4 class="fw-bold mb-0 text-dark">CUSTOMER REPORTS</h4>
                    <p class="text-muted small mb-0">Customer activity, analytics and re-engagement</p>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ Route::has('masters.customers') ? route('masters.customers') : '#' }}" class="btn btn-outline-secondary btn-sm fw-bold">
                <i class="bi bi-person-lines-fill me-1"></i> Customer Master
            </a>
            <a href="{{ route('reports.index') }}" class="btn btn-success btn-sm fw-bold" style="background-color: #16833B; border-color: #16833B;">
                <i class="bi bi-grid me-1"></i> Reports Overview
            </a>
        </div>
    </div>

    <!-- EXTENSIBLE CUSTOMER REPORT CARDS GRID -->
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 g-4 mb-4">
        @foreach($customerReports as $card)
            <div class="col">
                <a href="{{ $card['route'] }}" class="card h-100 border-0 shadow-sm text-decoration-none customer-report-card">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div class="mb-3">
                            <div class="customer-icon-box {{ $card['icon_class'] }}">
                                <i class="bi {{ $card['icon'] }} fs-3"></i>
                            </div>
                        </div>
                        <div>
                            <h5 class="fw-bold text-dark mb-1">{{ $card['title'] }}</h5>
                            <p class="text-muted small mb-3">{{ $card['subtitle'] }}</p>
                        </div>
                        <div class="d-flex align-items-center text-success fw-bold small mt-auto">
                            <span>View report</span>
                            <i class="bi bi-arrow-right ms-1"></i>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

</div>
@endsection
