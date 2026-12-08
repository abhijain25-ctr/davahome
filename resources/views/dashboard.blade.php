@extends('layouts.app')

@section('title', 'Pharmacy Dashboard - DAVAHOME')

@section('content')
<style>
.pharma-dashboard-shell {
    display: flex;
    flex-direction: column;
    gap: 16px;
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    box-sizing: border-box;
}

.pharma-dash-header-row {
    padding: 4px 2px;
}

.pharma-kpi-grid-4 {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    width: 100% !important;
    max-width: 100% !important;
    box-sizing: border-box;
}

@media (max-width: 1024px) {
    .pharma-kpi-grid-4 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 640px) {
    .pharma-kpi-grid-4 {
        grid-template-columns: repeat(1, minmax(0, 1fr));
    }
}

.pharma-kpi-card {
    background: rgba(255, 255, 255, 0.65) !important;
    backdrop-filter: blur(20px) !important;
    -webkit-backdrop-filter: blur(20px) !important;
    border: 1px solid rgba(255, 255, 255, 0.55) !important;
    border-radius: 14px;
    padding: 14px 16px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1), inset 0 1px 0 rgba(255, 255, 255, 0.85);
    transition: transform 0.22s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.22s cubic-bezier(0.4, 0, 0.2, 1), border-color 0.22s ease, background-color 0.22s ease;
    display: flex;
    align-items: center;
    gap: 14px;
    height: 100%;
    min-height: 92px;
    width: 100% !important;
    min-width: 0 !important;
    box-sizing: border-box;
    text-decoration: none !important;
    position: relative;
    overflow: hidden;
}

.pharma-kpi-card:hover, .pharma-kpi-card:focus-visible {
    background: rgba(255, 255, 255, 0.8) !important;
    transform: translateY(-3px) scale(1.008) !important;
    outline: none;
}

/* Glass Water Reflection Sweep Pseudo-Element */
.pharma-kpi-card::before, .pharma-quick-card::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -100%;
    width: 60%;
    height: 200%;
    background: linear-gradient(
        120deg,
        rgba(255, 255, 255, 0) 0%,
        rgba(255, 255, 255, 0.5) 50%,
        rgba(255, 255, 255, 0) 100%
    );
    transform: rotate(25deg);
    pointer-events: none;
    opacity: 0;
}

.pharma-kpi-card:hover::before, .pharma-kpi-card:focus-visible::before,
.pharma-quick-card:hover::before, .pharma-quick-card:focus-visible::before {
    animation: dhWaterSweep 0.65s cubic-bezier(0.4, 0, 0.2, 1) forwards;
}

@keyframes dhWaterSweep {
    0% {
        left: -100%;
        opacity: 0;
    }
    30% {
        opacity: 1;
    }
    100% {
        left: 170%;
        opacity: 0;
    }
}

.pharma-kpi-card .pharma-arrow-icon {
    transition: transform 0.22s ease;
    display: inline-block;
}

.pharma-kpi-card:hover .pharma-arrow-icon, .pharma-kpi-card:focus-visible .pharma-arrow-icon {
    transform: translateX(4px);
}

/* Category Accent Specifics & Soft Glow */
.card-accent-green:hover, .card-accent-green:focus-visible {
    border-color: #34D399 !important;
    background-color: #F0FDF4 !important;
    box-shadow: 0 8px 20px rgba(16, 185, 129, 0.12), 0 0 0 1px rgba(52, 211, 153, 0.3) !important;
}
.card-accent-green:hover .pharma-kpi-icon, .card-accent-green:focus-visible .pharma-kpi-icon {
    background-color: #D1FAE5 !important;
}

.card-accent-red:hover, .card-accent-red:focus-visible {
    border-color: #FCA5A5 !important;
    background-color: #FEF2F2 !important;
    box-shadow: 0 8px 20px rgba(239, 68, 68, 0.12), 0 0 0 1px rgba(248, 113, 113, 0.3) !important;
}
.card-accent-red:hover .pharma-kpi-icon, .card-accent-red:focus-visible .pharma-kpi-icon {
    background-color: #FEE2E2 !important;
}

.card-accent-amber:hover, .card-accent-amber:focus-visible {
    border-color: #FCD34D !important;
    background-color: #FFFBEB !important;
    box-shadow: 0 8px 20px rgba(245, 158, 11, 0.12), 0 0 0 1px rgba(251, 191, 36, 0.3) !important;
}
.card-accent-amber:hover .pharma-kpi-icon, .card-accent-amber:focus-visible .pharma-kpi-icon {
    background-color: #FEF3C7 !important;
}

.card-accent-blue:hover, .card-accent-blue:focus-visible {
    border-color: #93C5FD !important;
    background-color: #EFF6FF !important;
    box-shadow: 0 8px 20px rgba(59, 130, 246, 0.12), 0 0 0 1px rgba(96, 165, 250, 0.3) !important;
}
.card-accent-blue:hover .pharma-kpi-icon, .card-accent-blue:focus-visible .pharma-kpi-icon {
    background-color: #DBEAFE !important;
}

.card-accent-teal:hover, .card-accent-teal:focus-visible {
    border-color: #99F6E4 !important;
    background-color: #F0FDFA !important;
    box-shadow: 0 8px 20px rgba(20, 184, 166, 0.12), 0 0 0 1px rgba(45, 212, 191, 0.3) !important;
}
.card-accent-teal:hover .pharma-kpi-icon, .card-accent-teal:focus-visible .pharma-kpi-icon {
    background-color: #CCFBF1 !important;
}

.card-accent-purple:hover, .card-accent-purple:focus-visible {
    border-color: #DDD6FE !important;
    background-color: #F5F3FF !important;
    box-shadow: 0 8px 20px rgba(139, 92, 246, 0.12), 0 0 0 1px rgba(167, 139, 250, 0.3) !important;
}
.card-accent-purple:hover .pharma-kpi-icon, .card-accent-purple:focus-visible .pharma-kpi-icon {
    background-color: #EDE9FE !important;
}

/* Icon Micro-Animations */
.pharma-kpi-icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    background-color: #ECFDF5;
    color: #16833B;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.35rem;
    flex-shrink: 0;
    transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), background-color 0.22s ease !important;
}

.pharma-kpi-icon i {
    transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
    display: inline-block;
}

/* Icon Animations on Hover */
.pharma-kpi-card:hover .bi-currency-rupee, .pharma-kpi-card:focus-visible .bi-currency-rupee {
    animation: dhPulseIcon 0.4s ease forwards;
}

.pharma-kpi-card:hover .bi-arrow-return-left, .pharma-kpi-card:focus-visible .bi-arrow-return-left {
    transform: rotate(-18deg) translateX(-2px);
}

.pharma-kpi-card:hover .bi-graph-up-arrow, .pharma-kpi-card:focus-visible .bi-graph-up-arrow {
    transform: translateY(-3px) scale(1.1);
}

.pharma-kpi-card:hover .bi-arrow-counterclockwise, .pharma-kpi-card:focus-visible .bi-arrow-counterclockwise {
    transform: rotate(-30deg);
}

.pharma-kpi-card:hover .bi-exclamation-triangle-fill, .pharma-kpi-card:focus-visible .bi-exclamation-triangle-fill {
    animation: dhBounceIcon 0.4s ease forwards;
}

.pharma-kpi-card:hover .bi-hourglass-split, .pharma-kpi-card:focus-visible .bi-hourglass-split {
    transform: rotate(18deg) scale(1.12);
}

.pharma-kpi-card:hover .bi-x-circle, .pharma-kpi-card:focus-visible .bi-x-circle {
    transform: scale(1.2);
}

.pharma-kpi-card:hover .bi-credit-card-2-back, .pharma-kpi-card:focus-visible .bi-credit-card-2-back {
    transform: translateX(4px);
}

.pharma-kpi-card:hover .bi-receipt, .pharma-kpi-card:focus-visible .bi-receipt,
.pharma-kpi-card:hover .bi-receipt-cutoff, .pharma-kpi-card:focus-visible .bi-receipt-cutoff {
    transform: translateY(-3px);
}

.pharma-kpi-card:hover .bi-people-fill, .pharma-kpi-card:focus-visible .bi-people-fill {
    transform: scale(1.18);
}

/* Pharmacy Storage Box Micro-Animation for Current Stock */
.pharma-kpi-card:hover .bi-boxes, .pharma-kpi-card:focus-visible .bi-boxes {
    transform: translateY(-4px) scale(1.16);
}

.pharma-kpi-card:hover .bi-book-half, .pharma-kpi-card:focus-visible .bi-book-half {
    transform: rotate(-12deg) scale(1.12);
}

.pharma-kpi-card:hover .bi-wallet2, .pharma-kpi-card:focus-visible .bi-wallet2 {
    transform: translateY(-3px) scale(1.1);
}

.pharma-kpi-card:hover .bi-cart-check, .pharma-kpi-card:focus-visible .bi-cart-check {
    transform: translateX(4px) scale(1.1);
}

@keyframes dhPulseIcon {
    0% { transform: scale(1); }
    50% { transform: scale(1.28); }
    100% { transform: scale(1.12); }
}

@keyframes dhBounceIcon {
    0% { transform: translateY(0); }
    40% { transform: translateY(-4px); }
    80% { transform: translateY(1px); }
    100% { transform: translateY(0); }
}

.pharma-kpi-title {
    font-size: 0.725rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #6B7280;
    margin-bottom: 2px;
    line-height: 1.1;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.pharma-kpi-value {
    font-size: 1.35rem;
    font-weight: 800;
    color: #111827;
    margin-bottom: 2px;
    line-height: 1.1;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.pharma-kpi-subtext {
    font-size: 0.725rem;
    font-weight: 600;
    color: #16833B;
    line-height: 1.1;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.pharma-quick-card {
    background: rgba(255, 255, 255, 0.65) !important;
    backdrop-filter: blur(20px) !important;
    -webkit-backdrop-filter: blur(20px) !important;
    border: 1px solid rgba(255, 255, 255, 0.55) !important;
    border-radius: 14px;
    padding: 12px 14px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1), inset 0 1px 0 rgba(255, 255, 255, 0.85);
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 6px;
    height: 100%;
    min-height: 92px;
    width: 100% !important;
    min-width: 0 !important;
    box-sizing: border-box;
    transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
    position: relative;
    overflow: hidden;
}

.pharma-quick-card:hover, .pharma-quick-card:focus-visible {
    background: rgba(255, 255, 255, 0.8) !important;
    border-color: rgba(255, 255, 255, 0.9) !important;
    box-shadow: 0 10px 36px rgba(0, 0, 0, 0.12);
}

.pharma-quick-card-title {
    font-size: 0.725rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #6B7280;
    display: flex;
    align-items: center;
    gap: 4px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.pharma-quick-btn-group {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.pharma-quick-btn {
    font-size: 0.7rem;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 6px;
    text-align: center;
    text-decoration: none !important;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
    white-space: nowrap;
}

.pharma-quick-btn:hover, .pharma-quick-btn:focus-visible {
    transform: translateX(3px);
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
}

/* Integrated Page Hamburger Button */
.pharma-page-hamburger {
    width: 42px;
    height: 42px;
    padding: 0;
    border-radius: 10px;
    background: #ffffff !important;
    border: 1px solid rgba(229, 231, 235, 0.8) !important;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08) !important;
    transition: all 0.18s ease;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    z-index: 100;
}

.pharma-page-hamburger:hover, .pharma-page-hamburger:focus-visible {
    background: #F9FAFB !important;
    border-color: #D1D5DB !important;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12) !important;
    outline: none;
}

/* Transparent Floating Logo Container (Directly Over Pharmacy Background) */
.pharma-top-logo-badge {
    background: transparent !important;
    border: none !important;
    box-shadow: none !important;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 54px;
    padding: 0;
    box-sizing: border-box;
    z-index: 100;
    transition: opacity 0.2s ease;
}

body.sidebar-open .pharma-top-logo-badge {
    opacity: 0;
    pointer-events: none;
}

.pharma-top-logo-badge img {
    height: 44px !important;
    width: auto !important;
    max-width: 170px !important;
    object-fit: contain;
    filter: drop-shadow(0 2px 10px rgba(0, 0, 0, 0.45)) drop-shadow(0 0 1px rgba(255, 255, 255, 0.6));
}

/* Trust Footer Bar */
.pharma-trust-footer {
    margin-top: 6px;
    padding: 10px 20px;
    background: rgba(255, 255, 255, 0.65);
    backdrop-filter: blur(18px);
    -webkit-backdrop-filter: blur(18px);
    border: 1px solid rgba(255, 255, 255, 0.55);
    border-radius: 14px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
}

.pharma-trust-badge {
    display: inline-flex;
    align-items: center;
    white-space: nowrap;
}

.pharma-trust-divider {
    width: 1px;
    height: 18px;
    background: rgba(0, 0, 0, 0.12);
}

@media (max-width: 640px) {
    .pharma-trust-divider {
        display: none;
    }
}

@media (prefers-reduced-motion: reduce) {
    .pharma-kpi-card, .pharma-kpi-card:hover, .pharma-kpi-icon, .pharma-kpi-icon i, .pharma-quick-btn, .pharma-arrow-icon {
        transform: none !important;
        animation: none !important;
        transition: color 0.15s ease, background-color 0.15s ease, border-color 0.15s ease !important;
    }
    .pharma-kpi-card::before, .pharma-quick-card::before {
        display: none !important;
    }
}
</style>

<div class="pharma-dashboard-shell">
    
    <!-- TOP COMPACT BAND: HAMBURGER (LEFT) & SOLID WHITE LOGO BADGE (RIGHT) -->
    <div class="d-flex align-items-center justify-content-between w-100 mb-1" style="min-height: 54px;">
        <!-- 1. Left: Integrated Clean Floating Hamburger Button -->
        <button type="button" 
                class="pharma-page-hamburger" 
                onclick="toggleSidebar()" 
                id="dashboardHamburgerBtn"
                title="Toggle Navigation Menu"
                aria-label="Open navigation">
            <i class="bi bi-list fs-4 text-dark"></i>
        </button>

        <!-- 2. Right: Crisp Solid White Logo Container (Only Official Logo Image) -->
        <div class="pharma-top-logo-badge">
            <x-app-logo variant="header" width="155px" />
        </div>
    </div>

    <!-- 1. ROW 1 KPI CARDS: SALES & RETURNS -->
    <div class="pharma-kpi-grid-4">
        <!-- 1. TODAY'S SALES CARD -->
        <a href="{{ route('billing.history') }}" class="pharma-kpi-card card-accent-green">
            <div class="pharma-kpi-icon">
                <i class="bi bi-currency-rupee"></i>
            </div>
            <div>
                <div class="pharma-kpi-title">Today's Sales</div>
                <div class="pharma-kpi-value font-monospace text-success">{{ inr_format($stats['today_sales']) }}</div>
                <div class="pharma-kpi-subtext"><i class="bi bi-wallet2 me-1"></i> Cash + UPI + Card &bull; View History <span class="pharma-arrow-icon">→</span></div>
            </div>
        </a>

        <!-- 2. TODAY'S RETURN CARD -->
        <a href="{{ route('sales-return.index') }}" class="pharma-kpi-card card-accent-red">
            <div class="pharma-kpi-icon" style="background-color: #FEF2F2; color: #DC2626;">
                <i class="bi bi-arrow-return-left"></i>
            </div>
            <div>
                <div class="pharma-kpi-title">Today's Return</div>
                <div class="pharma-kpi-value font-monospace">{{ inr_format($stats['today_return']) }}</div>
                <div class="pharma-kpi-subtext" style="color: #DC2626;"><i class="bi bi-arrow-left-right me-1"></i> View Sales Returns <span class="pharma-arrow-icon">→</span></div>
            </div>
        </a>

        <!-- 3. MONTHLY SALES CARD -->
        <a href="{{ route('reports.day-wise') }}" class="pharma-kpi-card card-accent-green">
            <div class="pharma-kpi-icon">
                <i class="bi bi-graph-up-arrow"></i>
            </div>
            <div>
                <div class="pharma-kpi-title">Monthly Sales</div>
                <div class="pharma-kpi-value font-monospace text-success">{{ inr_format($stats['monthly_sales']) }}</div>
                <div class="pharma-kpi-subtext"><i class="bi bi-calendar-month me-1"></i> Revenue Register <span class="pharma-arrow-icon">→</span></div>
            </div>
        </a>

        <!-- 4. MONTHLY RETURN CARD -->
        <a href="{{ route('reports.index') }}" class="pharma-kpi-card card-accent-red">
            <div class="pharma-kpi-icon" style="background-color: #FEF2F2; color: #DC2626;">
                <i class="bi bi-arrow-counterclockwise"></i>
            </div>
            <div>
                <div class="pharma-kpi-title">Monthly Return</div>
                <div class="pharma-kpi-value font-monospace">{{ inr_format($stats['monthly_return']) }}</div>
                <div class="pharma-kpi-subtext" style="color: #DC2626;"><i class="bi bi-arrow-return-left me-1"></i> Return Audit <span class="pharma-arrow-icon">→</span></div>
            </div>
        </a>
    </div>

    <!-- 3. ROW 2 KPI CARDS: INVENTORY & CREDIT ALERTS -->
    <div class="pharma-kpi-grid-4">
        <!-- 5. LOW STOCK CARD -->
        <a href="{{ route('inventory.index', ['filter' => 'low_stock']) }}" class="pharma-kpi-card card-accent-amber">
            <div class="pharma-kpi-icon" style="background-color: #FFFBEB; color: #D97706;">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </div>
            <div>
                <div class="pharma-kpi-title">
                    Low Stock
                    @if($stats['low_stock_count'] > 0)
                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle extra-small ms-1">Alert</span>
                    @endif
                </div>
                <div class="pharma-kpi-value">{{ $stats['low_stock_count'] }} <span class="fs-6 text-muted fw-normal">Products</span></div>
                <div class="pharma-kpi-subtext" style="color: #D97706;"><i class="bi bi-arrow-right-circle me-1"></i> Reorder Required <span class="pharma-arrow-icon">→</span></div>
            </div>
        </a>

        <!-- 6. NEAR EXPIRY CARD -->
        <a href="{{ route('reports.stock.expiry') }}" class="pharma-kpi-card card-accent-amber">
            <div class="pharma-kpi-icon" style="background-color: #FFFBEB; color: #D97706;">
                <i class="bi bi-hourglass-split"></i>
            </div>
            <div>
                <div class="pharma-kpi-title">
                    Near Expiry
                    @if($stats['near_expiry_count'] > 0)
                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle extra-small ms-1">6 Months</span>
                    @endif
                </div>
                <div class="pharma-kpi-value">{{ $stats['near_expiry_count'] }} <span class="fs-6 text-muted fw-normal">Batches</span></div>
                <div class="pharma-kpi-subtext" style="color: #D97706;"><i class="bi bi-arrow-right-circle me-1"></i> Expiry Report <span class="pharma-arrow-icon">→</span></div>
            </div>
        </a>

        <!-- 7. EXPIRED STOCK CARD -->
        <a href="{{ route('reports.stock.expiry') }}?status=expired" class="pharma-kpi-card card-accent-red">
            <div class="pharma-kpi-icon" style="background-color: #FEF2F2; color: #DC2626;">
                <i class="bi bi-x-circle"></i>
            </div>
            <div>
                <div class="pharma-kpi-title">
                    Expired Stock
                    @if($stats['expired_count'] > 0)
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle extra-small ms-1">Expired</span>
                    @endif
                </div>
                <div class="pharma-kpi-value">{{ $stats['expired_count'] }} <span class="fs-6 text-muted fw-normal">Batches</span></div>
                <div class="pharma-kpi-subtext" style="color: #DC2626;"><i class="bi bi-arrow-right-circle me-1"></i> Quarantined List <span class="pharma-arrow-icon">→</span></div>
            </div>
        </a>

        <!-- 8. PENDING CREDIT CARD -->
        <a href="{{ route('masters.customers') }}" class="pharma-kpi-card card-accent-blue">
            <div class="pharma-kpi-icon" style="background-color: #EFF6FF; color: #2563EB;">
                <i class="bi bi-credit-card-2-back"></i>
            </div>
            <div>
                <div class="pharma-kpi-title">Pending Credit</div>
                <div class="pharma-kpi-value font-monospace">{{ inr_format($stats['pending_credit']) }}</div>
                <div class="pharma-kpi-subtext" style="color: #2563EB;"><i class="bi bi-people me-1"></i> Customer Ledger <span class="pharma-arrow-icon">→</span></div>
            </div>
        </a>
    </div>

    <!-- 4. ROW 3 KPI CARDS: VOLUME & CUSTOMER STATS -->
    <div class="pharma-kpi-grid-4">
        <!-- 9. TOTAL BILLS CARD -->
        <a href="{{ route('billing.history') }}" class="pharma-kpi-card card-accent-teal">
            <div class="pharma-kpi-icon" style="background-color: #F0FDFA; color: #0D9488;">
                <i class="bi bi-receipt"></i>
            </div>
            <div>
                <div class="pharma-kpi-title">Total Bills</div>
                <div class="pharma-kpi-value font-monospace text-dark">{{ $stats['total_bills_count'] ?? $stats['bills_today_count'] }} <span class="fs-6 text-muted fw-normal">Bills</span></div>
                <div class="pharma-kpi-subtext" style="color: #0D9488;"><i class="bi bi-clock-history me-1"></i> Sales History <span class="pharma-arrow-icon">→</span></div>
            </div>
        </a>

        <!-- 10. BILLS TODAY CARD -->
        <a href="{{ route('billing.history') }}" class="pharma-kpi-card card-accent-teal">
            <div class="pharma-kpi-icon" style="background-color: #F0FDFA; color: #0D9488;">
                <i class="bi bi-receipt-cutoff"></i>
            </div>
            <div>
                <div class="pharma-kpi-title">Bills Today</div>
                <div class="pharma-kpi-value">{{ $stats['bills_today_count'] }} <span class="fs-6 text-muted fw-normal">Bills</span></div>
                <div class="pharma-kpi-subtext" style="color: #0D9488;"><i class="bi bi-clock-history me-1"></i> Sales History <span class="pharma-arrow-icon">→</span></div>
            </div>
        </a>

        <!-- 11. CUSTOMERS CARD -->
        <a href="{{ route('masters.customers') }}" class="pharma-kpi-card card-accent-purple">
            <div class="pharma-kpi-icon" style="background-color: #F5F3FF; color: #7C3AED;">
                <i class="bi bi-people-fill"></i>
            </div>
            <div>
                <div class="pharma-kpi-title">Customers</div>
                <div class="pharma-kpi-value">{{ $stats['total_customers'] }} <span class="fs-6 text-muted fw-normal">Patients</span></div>
                <div class="pharma-kpi-subtext" style="color: #7C3AED;"><i class="bi bi-arrow-right-circle me-1"></i> Customer Directory <span class="pharma-arrow-icon">→</span></div>
            </div>
        </a>

        <!-- 12. CURRENT STOCK CARD -->
        <a href="{{ route('inventory.index') }}" class="pharma-kpi-card card-accent-green">
            <div class="pharma-kpi-icon">
                <i class="bi bi-boxes"></i>
            </div>
            <div>
                <div class="pharma-kpi-title">Current Stock</div>
                <div class="pharma-kpi-value text-success fs-5">Live Stock</div>
                <div class="pharma-kpi-subtext"><i class="bi bi-box-seam me-1"></i> View Stock <span class="pharma-arrow-icon">→</span></div>
            </div>
        </a>
    </div>

    <!-- 5. ROW 4 OPERATIONAL & QUICK ACTIONS CARDS -->
    <div class="pharma-kpi-grid-4">
        <!-- 13. SHORTBOOK CARD -->
        <a href="{{ route('shortbook.index') }}" class="pharma-kpi-card card-accent-red">
            <div class="pharma-kpi-icon" style="background-color: #FEF2F2; color: #DC2626;">
                <i class="bi bi-book-half"></i>
            </div>
            <div>
                <div class="pharma-kpi-title">
                    Shortbook
                    @if($stats['shortbook_count'] > 0)
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle extra-small ms-1">{{ $stats['shortbook_count'] }} Low</span>
                    @endif
                </div>
                <div class="pharma-kpi-value text-danger font-monospace">{{ $stats['shortbook_count'] }} <span class="fs-6 text-muted fw-normal">Items</span></div>
                <div class="pharma-kpi-subtext" style="color: #DC2626;"><i class="bi bi-arrow-right-circle me-1"></i> View Shortbook <span class="pharma-arrow-icon">→</span></div>
            </div>
        </a>

        <!-- 14. CASHBOOK CARD -->
        <a href="{{ route('pharmacist.cash.index') }}" class="pharma-kpi-card card-accent-green">
            <div class="pharma-kpi-icon" style="background-color: #ECFDF5; color: #16833B;">
                <i class="bi bi-wallet2"></i>
            </div>
            <div>
                <div class="pharma-kpi-title">Cashbook</div>
                <div class="pharma-kpi-value text-success fs-5">Cash Management</div>
                <div class="pharma-kpi-subtext"><i class="bi bi-arrow-right-circle me-1"></i> Open Cash <span class="pharma-arrow-icon">→</span></div>
            </div>
        </a>

        <!-- 15. PURCHASE ORDERS CARD -->
        <a href="{{ route('outlet-po.index') }}" class="pharma-kpi-card card-accent-blue">
            <div class="pharma-kpi-icon" style="background-color: #EFF6FF; color: #2563EB;">
                <i class="bi bi-cart-check"></i>
            </div>
            <div>
                <div class="pharma-kpi-title">Purchase Orders</div>
                <div class="pharma-kpi-value text-primary fs-5">Requisitions</div>
                <div class="pharma-kpi-subtext" style="color: #2563EB;"><i class="bi bi-arrow-right-circle me-1"></i> Create / View Orders <span class="pharma-arrow-icon">→</span></div>
            </div>
        </a>

        <!-- 16. QUICK ACTIONS CARD -->
        <div class="pharma-quick-card">
            <div class="pharma-quick-card-title mb-1">
                <i class="bi bi-lightning-charge-fill text-warning"></i> QUICK ACTIONS
            </div>
            <div class="pharma-quick-btn-group">
                <a href="{{ route('outlet-po.index') }}" class="pharma-quick-btn btn btn-sm btn-outline-info text-dark fw-bold">
                    <i class="bi bi-cart-plus me-1 text-info"></i> NEW PURCHASE ORDER
                </a>
                <a href="{{ route('pharmacist.cash.index') }}" class="pharma-quick-btn btn btn-sm btn-outline-success text-dark fw-bold">
                    <i class="bi bi-box-arrow-in-down me-1 text-success"></i> CASH DEPOSIT
                </a>
                <a href="{{ route('pharmacist.cash.index') }}" class="pharma-quick-btn btn btn-sm btn-outline-danger text-dark fw-bold">
                    <i class="bi bi-journal-minus me-1 text-danger"></i> DAILY EXPENSE
                </a>
            </div>
        </div>
    </div>

    <!-- PHARMACY TRUST BADGES FOOTER -->
    <div class="pharma-trust-footer d-flex align-items-center justify-content-center gap-3 gap-md-5 flex-wrap">
        <div class="pharma-trust-badge">
            <i class="bi bi-shield-check text-success fs-5 me-2"></i>
            <span class="fw-bold text-dark" style="font-size: 0.82rem; letter-spacing: 0.2px;">100% Genuine Medicines</span>
        </div>
        <div class="pharma-trust-divider"></div>
        <div class="pharma-trust-badge">
            <i class="bi bi-heart-pulse-fill text-danger fs-5 me-2"></i>
            <span class="fw-bold text-dark" style="font-size: 0.82rem; letter-spacing: 0.2px;">Healthier Families</span>
        </div>
        <div class="pharma-trust-divider"></div>
        <div class="pharma-trust-badge">
            <i class="bi bi-emoji-smile-fill text-primary fs-5 me-2"></i>
            <span class="fw-bold text-dark" style="font-size: 0.82rem; letter-spacing: 0.2px;">Happier Communities</span>
        </div>
    </div>

</div>
@endsection
