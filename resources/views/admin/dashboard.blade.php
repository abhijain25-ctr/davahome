@extends('layouts.admin')

@section('title', 'DAVAHOME ADMIN DASHBOARD - Central Pharmacy Management')

@section('content')
<style>
/* ADMIN DASHBOARD BRANDED CONTAINER */
.admin-dashboard-page {
    background: linear-gradient(180deg, #F0FDF4 0%, #F8FAFC 140px, #F8FAFC 100%);
    min-height: calc(100vh - 40px);
    margin: -20px -24px;
    padding: 20px 24px;
}

/* 1. HAMBURGER BUTTON (UNCONTAINED SURFACE CONTROL) */

.dh-hamburger-btn {
    background-color: #ffffff !important;
    border: 1.5px solid #E2E8F0 !important;
    color: #0F172A !important;
    width: 42px;
    height: 42px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px !important;
    transition: all 0.15s ease-in-out;
}

.dh-hamburger-btn:hover {
    background-color: #F0FDF4 !important;
    border-color: #16833B !important;
    color: #16833B !important;
    box-shadow: 0 2px 6px rgba(22, 131, 59, 0.15);
}

.dh-hamburger-btn:active {
    transform: translateY(1px);
}

/* 2. SUMMARY KPI CARDS */
.dh-summary-card {
    background: #ffffff;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    padding: 16px 18px;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.02);
    transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.25s cubic-bezier(0.4, 0, 0.2, 1), border-color 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    height: 100%;
    position: relative;
    overflow: hidden;
    cursor: pointer;
    text-decoration: none !important;
    color: inherit;
    display: block;
}

.dh-summary-card:focus-visible {
    outline: 2px solid #16833B;
    outline-offset: 2px;
}

.dh-summary-card:hover {
    background-color: #0F172A !important;
    transform: translateY(-4px);
    box-shadow: 0 12px 28px rgba(15, 23, 42, 0.28) !important;
}

.dh-summary-card.card-outlets:hover {
    border-color: #16833B !important;
}
.dh-summary-card.card-active:hover {
    border-color: #15803D !important;
}
.dh-summary-card.card-inactive:hover {
    border-color: #DC2626 !important;
}
.dh-summary-card.card-pharmacists:hover {
    border-color: #2563EB !important;
}

.dh-summary-card:hover small.text-muted,
.dh-summary-card:hover small.text-success {
    color: #94A3B8 !important;
}

.dh-summary-card:hover h3.font-monospace {
    color: #FFFFFF !important;
}

.dh-icon-box {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
    flex-shrink: 0;
}

.dh-summary-card:hover .dh-icon-box {
    background-color: rgba(255, 255, 255, 0.12) !important;
    transform: scale(1.12) rotate(3deg);
}

.dh-icon-outlets { background-color: #DCFCE7; color: #16833B; }
.dh-summary-card:hover .dh-icon-outlets { color: #4ADE80 !important; }

.dh-icon-active { background-color: #DCFCE7; color: #15803D; }
.dh-summary-card:hover .dh-icon-active { color: #4ADE80 !important; }

.dh-icon-inactive { background-color: #FEE2E2; color: #DC2626; }
.dh-summary-card:hover .dh-icon-inactive { color: #F87171 !important; }

.dh-icon-pharmacists { background-color: #DBEAFE; color: #2563EB; }
.dh-summary-card:hover .dh-icon-pharmacists { color: #60A5FA !important; }

/* 3. CENTRAL CONTROL MODULE CARDS */
.dh-module-card {
    background: #ffffff;
    border: 1.5px solid #E2E8F0;
    border-radius: 14px;
    padding: 18px 20px;
    transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
    text-decoration: none !important;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 125px;
    position: relative;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02);
}

.dh-module-card:hover {
    background-color: #0F172A !important;
    border-color: #16833B !important;
    transform: translateY(-4px);
    box-shadow: 0 12px 28px rgba(15, 23, 42, 0.28) !important;
}

.dh-module-card .dh-card-title {
    color: #0F172A;
    font-weight: 700;
    font-size: 0.95rem;
    transition: color 0.2s ease;
}

.dh-module-card:hover .dh-card-title {
    color: #FFFFFF !important;
}

.dh-module-card .dh-card-subtitle {
    color: #64748B;
    font-size: 0.775rem;
    transition: color 0.2s ease;
}

.dh-module-card:hover .dh-card-subtitle {
    color: #94A3B8 !important;
}

.dh-module-icon-box {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    transition: all 0.22s ease;
}

.dh-module-card:hover .dh-module-icon-box {
    background-color: rgba(255, 255, 255, 0.12) !important;
    transform: scale(1.12);
}

/* Module Specific Icon Colors */
.icon-outlets { background-color: #DCFCE7; color: #16833B; }
.dh-module-card:hover .icon-outlets { color: #4ADE80 !important; }

.icon-cash { background-color: #DBEAFE; color: #2563EB; }
.dh-module-card:hover .icon-cash { color: #60A5FA !important; }

.icon-offers { background-color: #FFE4E6; color: #E11D48; }
.dh-module-card:hover .icon-offers { color: #FB7185 !important; }

.icon-staff { background-color: #EDE9FE; color: #7C3AED; }
.dh-module-card:hover .icon-staff { color: #A78BFA !important; }

.icon-inventory { background-color: #FEF3C7; color: #D97706; }
.dh-module-card:hover .icon-inventory { color: #FBBF24 !important; }

.icon-purchase { background-color: #D1FAE5; color: #059669; }
.dh-module-card:hover .icon-purchase { color: #34D399 !important; }

.icon-po { background-color: #FEF3C7; color: #B45309; }
.dh-module-card:hover .icon-po { color: #FBBF24 !important; }

.icon-sales { background-color: #CCFBF1; color: #0D9488; }
.dh-module-card:hover .icon-sales { color: #2DD4BF !important; }

.icon-notif { background-color: #FEF9C3; color: #CA8A04; }
.dh-module-card:hover .icon-notif { color: #FACC15 !important; }

/* Arrow indicator on module card hover */
.dh-card-arrow {
    font-size: 0.875rem;
    opacity: 0;
    transform: translateX(-6px);
    transition: all 0.2s ease;
    color: #16833B;
}

.dh-module-card:hover .dh-card-arrow {
    opacity: 1;
    transform: translateX(0);
    color: #4ADE80 !important;
}

/* SECTION HEADER */
.dh-section-title {
    font-size: 0.85rem;
    font-weight: 700;
    letter-spacing: 0.5px;
    color: #1E293B;
}
</style>

<div class="admin-dashboard-page">

    <!-- FLASH MESSAGES -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show extra-small py-2 px-3 mb-2" role="alert">
            <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show extra-small py-2 px-3 mb-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- 1. MAIN ADMIN DASHBOARD HEADER (UNCONTAINED & COMPACT SURFACE HEADER) -->
    <div class="d-flex align-items-center gap-3 mb-3 pt-1">
        <button type="button" class="btn btn-light border text-dark shadow-sm dh-hamburger-btn" onclick="toggleAdminSidebar()" title="Toggle Admin Menu" aria-label="Toggle Navigation">
            <i class="bi bi-list fs-4"></i>
        </button>
        <div>
            <h4 class="fw-extrabold text-dark mb-0.5" style="letter-spacing: -0.3px;">DAVAHOME ADMIN DASHBOARD</h4>
            <p class="text-muted extra-small mb-0 fw-medium">
                Central Pharmacy Management & Multi-Outlet Operations
            </p>
        </div>
    </div>

    <!-- 2. TOP SUMMARY CARDS (LIVE DATABASE DRIVEN & FULLY FUNCTIONAL NAVIGATION SHORTCUTS) -->
    <div class="row g-3 mb-3">
        <div class="col-xl-3 col-md-6">
            <a href="{{ route('admin.outlets.index') }}" class="dh-summary-card card-outlets">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <small class="text-muted extra-small uppercase fw-bold" style="font-size: 0.68rem; letter-spacing: 0.5px;">TOTAL OUTLETS</small>
                    <div class="dh-icon-box dh-icon-outlets">
                        <i class="bi bi-shop"></i>
                    </div>
                </div>
                <h3 class="fw-extrabold text-dark m-0 font-monospace" style="font-size: 1.75rem;">{{ $totalOutlets }}</h3>
                <small class="text-muted extra-small d-block mt-1">Registered Pharmacy Stores</small>
            </a>
        </div>

        <div class="col-xl-3 col-md-6">
            <a href="{{ route('admin.outlets.index', ['status' => 'Active']) }}" class="dh-summary-card card-active">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <small class="text-muted extra-small uppercase fw-bold" style="font-size: 0.68rem; letter-spacing: 0.5px;">ACTIVE OUTLETS</small>
                    <div class="dh-icon-box dh-icon-active">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                </div>
                <h3 class="fw-extrabold text-success m-0 font-monospace" style="font-size: 1.75rem; color: #16833B !important;">{{ $activeOutlets }}</h3>
                <small class="text-success extra-small d-block mt-1 fw-semibold" style="color: #16833B !important;">Active Outlets</small>
            </a>
        </div>

        <div class="col-xl-3 col-md-6">
            <a href="{{ route('admin.outlets.index', ['status' => 'Inactive']) }}" class="dh-summary-card card-inactive">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <small class="text-muted extra-small uppercase fw-bold" style="font-size: 0.68rem; letter-spacing: 0.5px;">INACTIVE OUTLETS</small>
                    <div class="dh-icon-box dh-icon-inactive">
                        <i class="bi bi-slash-circle-fill"></i>
                    </div>
                </div>
                <h3 class="fw-extrabold text-danger m-0 font-monospace" style="font-size: 1.75rem;">{{ $inactiveOutlets }}</h3>
                <small class="text-muted extra-small d-block mt-1">Disabled Outlets</small>
            </a>
        </div>

        <div class="col-xl-3 col-md-6">
            <a href="{{ route('admin.users.index', ['role' => 'pharmacist']) }}" class="dh-summary-card card-pharmacists">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <small class="text-muted extra-small uppercase fw-bold" style="font-size: 0.68rem; letter-spacing: 0.5px;">TOTAL PHARMACISTS</small>
                    <div class="dh-icon-box dh-icon-pharmacists">
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
                <h3 class="fw-extrabold text-primary m-0 font-monospace" style="font-size: 1.75rem;">{{ $totalPharmacists }}</h3>
                <small class="text-muted extra-small d-block mt-1">Assigned User Accounts</small>
            </a>
        </div>
    </div>

    <!-- 3. FUNCTIONAL MODULE CARDS (RECLAIMED VERTICAL SPACE) -->
    <div class="row g-3 mb-4">
        <!-- 1. OUTLETS / STORES -->
            <div class="col-xl-3 col-md-6">
                <a href="{{ route('admin.outlets.index') }}" class="dh-module-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="dh-module-icon-box icon-outlets">
                            <i class="bi bi-shop"></i>
                        </div>
                        <i class="bi bi-arrow-right dh-card-arrow"></i>
                    </div>
                    <div>
                        <h6 class="dh-card-title mb-0.5">Outlets / Stores</h6>
                        <small class="dh-card-subtitle d-block">Directory & Store Dashboards</small>
                    </div>
                </a>
            </div>

            <!-- 2. CASH MANAGEMENT -->
            <div class="col-xl-3 col-md-6">
                <a href="{{ route('admin.cash.approvals') }}" class="dh-module-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="dh-module-icon-box icon-cash">
                            <i class="bi bi-wallet2"></i>
                        </div>
                        <div class="d-flex align-items-center gap-1.5">
                            @if($totalPendingActions > 0)
                                <span class="badge bg-warning-subtle text-warning extra-small font-monospace fw-bold">{{ $totalPendingActions }} Pending</span>
                            @endif
                            <i class="bi bi-arrow-right dh-card-arrow"></i>
                        </div>
                    </div>
                    <div>
                        <h6 class="dh-card-title mb-0.5">Cash Management</h6>
                        <small class="dh-card-subtitle d-block">Deposits & Expense Approvals</small>
                    </div>
                </a>
            </div>

            <!-- 3. MARKETING & OFFERS -->
            <div class="col-xl-3 col-md-6">
                <a href="{{ route('admin.offers.index') }}" class="dh-module-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="dh-module-icon-box icon-offers">
                            <i class="bi bi-gift-fill"></i>
                        </div>
                        <div class="d-flex align-items-center gap-1.5">
                            <span class="badge bg-success-subtle text-success extra-small fw-bold" style="color: #16833B !important;">{{ $activeOffersCount }} Active</span>
                            <i class="bi bi-arrow-right dh-card-arrow"></i>
                        </div>
                    </div>
                    <div>
                        <h6 class="dh-card-title mb-0.5">Marketing & Offers</h6>
                        <small class="dh-card-subtitle d-block">Discounts & Promotion Rules</small>
                    </div>
                </a>
            </div>

            <!-- 4. STAFF & USERS -->
            <div class="col-xl-3 col-md-6">
                <a href="{{ route('admin.users.index') }}" class="dh-module-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="dh-module-icon-box icon-staff">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <i class="bi bi-arrow-right dh-card-arrow"></i>
                    </div>
                    <div>
                        <h6 class="dh-card-title mb-0.5">Staff & Users</h6>
                        <small class="dh-card-subtitle d-block">Pharmacists & Outlet Employees</small>
                    </div>
                </a>
            </div>

            <!-- 5. INVENTORY -->
            <div class="col-xl-3 col-md-6">
                <a href="{{ route('admin.products.index') }}" class="dh-module-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="dh-module-icon-box icon-inventory">
                            <i class="bi bi-boxes"></i>
                        </div>
                        <div class="d-flex align-items-center gap-1.5">
                            @if($lowStockCount > 0)
                                <span class="badge bg-danger-subtle text-danger extra-small fw-bold">{{ $lowStockCount }} Low</span>
                            @endif
                            <i class="bi bi-arrow-right dh-card-arrow"></i>
                        </div>
                    </div>
                    <div>
                        <h6 class="dh-card-title mb-0.5">Inventory</h6>
                        <small class="dh-card-subtitle d-block">Stock, Batches & Expiry</small>
                    </div>
                </a>
            </div>

            <!-- 6. PURCHASE -->
            <div class="col-xl-3 col-md-6">
                <a href="{{ route('purchase.history') }}" class="dh-module-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="dh-module-icon-box icon-purchase">
                            <i class="bi bi-cart-check-fill"></i>
                        </div>
                        <i class="bi bi-arrow-right dh-card-arrow"></i>
                    </div>
                    <div>
                        <h6 class="dh-card-title mb-0.5">Purchase</h6>
                        <small class="dh-card-subtitle d-block">Inward Stock & Suppliers</small>
                    </div>
                </a>
            </div>

            <!-- 7. PURCHASE ORDERS -->
            <div class="col-xl-3 col-md-6">
                <a href="{{ route('outlet-po.admin-index') }}" class="dh-module-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="dh-module-icon-box icon-po">
                            <i class="bi bi-file-earmark-text-fill"></i>
                        </div>
                        <div class="d-flex align-items-center gap-1.5">
                            @if($pendingPOsCount > 0)
                                <span class="badge bg-warning-subtle text-warning extra-small font-monospace fw-bold">{{ $pendingPOsCount }} Pending</span>
                            @endif
                            <i class="bi bi-arrow-right dh-card-arrow"></i>
                        </div>
                    </div>
                    <div>
                        <h6 class="dh-card-title mb-0.5">Purchase Orders</h6>
                        <small class="dh-card-subtitle d-block">Indent Approvals</small>
                    </div>
                </a>
            </div>

            <!-- 8. SALES & REPORTS -->
            <div class="col-xl-3 col-md-6">
                <a href="{{ route('reports.sales.store-wise') }}" class="dh-module-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="dh-module-icon-box icon-sales">
                            <i class="bi bi-graph-up-arrow"></i>
                        </div>
                        <i class="bi bi-arrow-right dh-card-arrow"></i>
                    </div>
                    <div>
                        <h6 class="dh-card-title mb-0.5">Sales & Reports</h6>
                        <small class="dh-card-subtitle d-block">Multi-Outlet GST & History</small>
                    </div>
                </a>
            </div>

            <!-- 9. NOTIFICATIONS -->
            <div class="col-xl-3 col-md-6">
                <a href="{{ route('admin.cash.approvals') }}" class="dh-module-card">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="dh-module-icon-box icon-notif">
                            <i class="bi bi-bell-fill"></i>
                        </div>
                        <div class="d-flex align-items-center gap-1.5">
                            @php
                                $unreadNotifCount = $totalPendingActions + $lowStockCount + $nearExpiryCount;
                            @endphp
                            @if($unreadNotifCount > 0)
                                <span class="badge bg-danger-subtle text-danger extra-small font-monospace fw-bold">{{ $unreadNotifCount }} New</span>
                            @else
                                <span class="badge bg-success-subtle text-success extra-small font-monospace fw-bold">Clear</span>
                            @endif
                            <i class="bi bi-arrow-right dh-card-arrow"></i>
                        </div>
                    </div>
                    <div>
                        <h6 class="dh-card-title mb-0.5">Notifications</h6>
                        <small class="dh-card-subtitle d-block">
                            @if($unreadNotifCount > 0)
                                {{ $unreadNotifCount }} Action Alerts & Notifications
                            @else
                                No new notifications
                            @endif
                        </small>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
