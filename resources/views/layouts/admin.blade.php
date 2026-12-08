<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'DAVAHOME Admin Panel')</title>

    <!-- PWA Desktop App Installation Assets -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#16833B">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('/sw.js').catch(function(err) {
                    console.log('ServiceWorker registration failed: ', err);
                });
            });
        }
    </script>

    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Google Fonts (Inter) -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --sidebar-width: 250px;
            --admin-green: #0A3C23;
            --admin-green-hover: #125433;
            --admin-green-active: #0D472B;
            --admin-accent-green: #16833B;
            --admin-bg: #F3F4F6;
            --admin-card-bg: #FFFFFF;
            --admin-border: #E5E7EB;
            --admin-text: #1F2937;
            --admin-text-muted: #6B7280;
        }

        body.admin-layout-shell {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--admin-bg);
            color: var(--admin-text);
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: block !important;
            overflow-x: hidden !important;
            overflow-y: auto !important;
            width: 100% !important;
        }

        /* 1. LEFT ADMIN SIDEBAR DRAWER */
        .admin-sidebar {
            width: var(--sidebar-width) !important;
            min-width: var(--sidebar-width) !important;
            max-width: var(--sidebar-width) !important;
            background-color: var(--admin-green);
            color: #ffffff;
            flex-shrink: 0 !important;
            display: flex !important;
            flex-direction: column !important;
            height: 100vh !important;
            position: fixed !important;
            top: 0 !important;
            bottom: 0 !important;
            left: 0 !important;
            z-index: 1050 !important;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.25);
            transform: translateX(-100%);
            transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
            overflow: hidden !important;
        }

        body.sidebar-open .admin-sidebar {
            transform: translateX(0) !important;
        }

        /* 2. SIDEBAR BACKDROP OVERLAY */
        .admin-sidebar-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background-color: rgba(0, 0, 0, 0.45);
            backdrop-filter: blur(2px);
            -webkit-backdrop-filter: blur(2px);
            z-index: 1045;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.25s ease, visibility 0.25s ease;
        }

        body.sidebar-open .admin-sidebar-backdrop {
            opacity: 1;
            visibility: visible;
        }

        .sidebar-brand {
            padding: 16px 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            min-height: 78px;
            box-sizing: border-box;
            position: relative;
            background-color: var(--admin-green);
            flex-shrink: 0;
        }

        .sidebar-brand img {
            max-width: 170px !important;
            width: auto !important;
            height: auto !important;
            max-height: 48px !important;
            object-fit: contain;
        }

        .sidebar-menu {
            list-style: none;
            padding: 12px 10px;
            margin: 0;
            flex-grow: 1;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .sidebar-menu::-webkit-scrollbar {
            width: 4px;
        }

        .sidebar-menu::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.1);
        }

        .sidebar-menu::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 4px;
        }

        .sidebar-menu::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.35);
        }

        .sidebar-item {
            margin-bottom: 3px;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 14px;
            color: #D1D5DB;
            text-decoration: none !important;
            font-size: 0.85rem;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.15s ease;
            white-space: nowrap;
        }

        .sidebar-link:hover {
            color: #ffffff !important;
            background-color: var(--admin-green-hover);
        }

        .sidebar-link.active {
            color: #ffffff !important;
            background-color: var(--admin-green-active);
            font-weight: 700;
            box-shadow: inset 3px 0 0 #34D399;
        }

        .sidebar-link i {
            font-size: 1.1rem;
            opacity: 0.9;
            flex-shrink: 0;
            width: 20px;
            text-align: center;
        }

        .sidebar-user-footer {
            padding: 14px 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            background-color: rgba(0, 0, 0, 0.2);
            display: flex;
            align-items: center;
            gap: 10px;
            box-sizing: border-box;
            flex-shrink: 0;
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.15);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.875rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            flex-shrink: 0;
        }

        /* 3. MAIN WORKSPACE WRAPPER */
        .admin-wrapper {
            margin-left: 0 !important;
            width: 100% !important;
            min-width: 0 !important;
            display: flex !important;
            flex-direction: column !important;
            min-height: 100vh !important;
            box-sizing: border-box !important;
            transition: margin-left 0.25s cubic-bezier(0.4, 0, 0.2, 1), width 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
        }

        @media (min-width: 768px) {
            body.sidebar-open .admin-wrapper {
                margin-left: var(--sidebar-width) !important;
                width: calc(100% - var(--sidebar-width)) !important;
            }
        }

        /* 4. SURFACE HAMBURGER BUTTON (UNCONTAINED SURFACE CONTROL) */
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
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            flex-shrink: 0;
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

        /* 5. MAIN CONTENT AREA */
        .admin-content {
            padding: 20px 24px;
            flex-grow: 1;
            min-width: 0;
            width: 100%;
            box-sizing: border-box;
        }

        /* COMMON UI CARD ENHANCEMENTS */
        .admin-kpi-card {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid var(--admin-border);
            padding: 16px 20px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        }

        .badge-active {
            background-color: #DEF7EC;
            color: #03543F;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.725rem;
        }

        .badge-inactive {
            background-color: #FDE8E8;
            color: #9B1C1C;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.725rem;
        }

        .btn-admin-primary {
            background-color: var(--admin-accent-green);
            color: #ffffff;
            font-weight: 600;
            border-radius: 8px;
            padding: 8px 16px;
            border: none;
        }

        .btn-admin-primary:hover {
            background-color: #11682F;
            color: #ffffff;
        }
    </style>

    <script>
        window.openAdminSidebar = function() {
            document.body.classList.add('sidebar-open');
        };

        window.closeAdminSidebar = function() {
            document.body.classList.remove('sidebar-open');
        };

        window.toggleAdminSidebar = function() {
            if (document.body.classList.contains('sidebar-open')) {
                window.closeAdminSidebar();
            } else {
                window.openAdminSidebar();
            }
        };

        window.addEventListener('DOMContentLoaded', function() {
            // Default state: CLOSED on fresh load (matching Pharmacist Panel)
            document.body.classList.remove('sidebar-open');

            // Global ESC key listener
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' || e.key === 'Esc' || e.keyCode === 27) {
                    window.closeAdminSidebar();
                }
            });
        });
    </script>

    @stack('styles')
</head>
<body class="admin-layout-shell">

    <!-- MOBILE SIDEBAR BACKDROP OVERLAY -->
    <div class="admin-sidebar-backdrop" onclick="closeAdminSidebar()"></div>

    <!-- 1. LEFT ADMIN SIDEBAR -->
    <aside class="admin-sidebar">
        <!-- TOP BRANDING WITH OFFICIAL DAVAHOME LOGO -->
        <div class="sidebar-brand">
            <x-app-logo variant="header" width="165px" />
            <button class="btn btn-link text-white p-0 position-absolute end-0 me-3" onclick="closeAdminSidebar()" title="Close Sidebar (✕)">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <!-- SCROLLABLE ADMIN NAVIGATION MENU -->
        <ul class="sidebar-menu">
            <li class="sidebar-item">
                <a href="{{ route('admin.dashboard') }}" class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <li class="sidebar-item">
                <a href="{{ route('admin.outlets.index') }}" class="sidebar-link {{ request()->routeIs('admin.outlets.*') ? 'active' : '' }}">
                    <i class="bi bi-shop"></i>
                    <span>Outlets / Stores</span>
                </a>
            </li>

            <li class="sidebar-item">
                <a href="{{ route('admin.cash.approvals') }}" class="sidebar-link {{ request()->routeIs('admin.cash.approvals') ? 'active' : '' }}">
                    <i class="bi bi-clock-history text-warning"></i>
                    <span>Cash Approvals</span>
                    @php
                        $pCount = \App\Models\OutletCashTransaction::where('status', 'PENDING')->whereIn('transaction_type', ['CASH_DEPOSIT', 'CASH_EXPENSE'])->count();
                    @endphp
                    @if($pCount > 0)
                        <span class="badge bg-warning text-dark ms-auto font-monospace">{{ $pCount }}</span>
                    @endif
                </a>
            </li>

            <li class="sidebar-item">
                <a href="{{ route('admin.cash.overview') }}" class="sidebar-link {{ request()->routeIs('admin.cash.overview') ? 'active' : '' }}">
                    <i class="bi bi-wallet2 text-success"></i>
                    <span>Cash Overview</span>
                </a>
            </li>

            <li class="sidebar-item">
                <a href="{{ route('admin.offers.index') }}" class="sidebar-link {{ request()->routeIs('admin.offers.*') ? 'active' : '' }}">
                    <i class="bi bi-gift-fill text-warning"></i>
                    <span>Marketing & Offers</span>
                </a>
            </li>

            <li class="sidebar-item">
                <a href="{{ route('admin.users.index') }}" class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                    <i class="bi bi-people-fill"></i>
                    <span>Users & Roles</span>
                </a>
            </li>

            <li class="sidebar-item">
                <a href="{{ route('admin.staff.index') }}" class="sidebar-link {{ request()->routeIs('admin.staff.*') ? 'active' : '' }}">
                    <i class="bi bi-person-badge-fill"></i>
                    <span>Staff Management</span>
                </a>
            </li>

            <li class="sidebar-item">
                <a href="{{ route('admin.products.index') }}" class="sidebar-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
                    <i class="bi bi-capsule"></i>
                    <span>Products</span>
                </a>
            </li>

            <li class="sidebar-item">
                <a href="{{ route('admin.inventory.batch-pricing') }}" class="sidebar-link {{ request()->routeIs('admin.inventory.*') ? 'active' : '' }}">
                    <i class="bi bi-boxes"></i>
                    <span>Inventory</span>
                </a>
            </li>

            <li class="sidebar-item">
                <a href="{{ route('purchase.index') }}" class="sidebar-link {{ request()->routeIs('purchase.*') ? 'active' : '' }}">
                    <i class="bi bi-cart-check"></i>
                    <span>Purchase</span>
                </a>
            </li>

            <li class="sidebar-item">
                <a href="{{ route('reports.sales.store-wise') }}" class="sidebar-link {{ request()->routeIs('reports.sales.*') ? 'active' : '' }}">
                    <i class="bi bi-graph-up-arrow"></i>
                    <span>Sales</span>
                </a>
            </li>

            <li class="sidebar-item">
                <a href="{{ route('admin.returns.index') }}" class="sidebar-link {{ request()->routeIs('admin.returns.*') ? 'active' : '' }}">
                    <i class="bi bi-arrow-return-left"></i>
                    <span>Returns</span>
                </a>
            </li>

            <li class="sidebar-item">
                <a href="#" class="sidebar-link">
                    <i class="bi bi-arrow-left-right"></i>
                    <span>Stock Transfer</span>
                </a>
            </li>

            <li class="sidebar-item">
                <a href="{{ route('outlet-po.admin-index') }}" class="sidebar-link {{ request()->routeIs('outlet-po.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-text-fill"></i>
                    <span>Purchase Order</span>
                    @php
                        $pendingPoBadgeCount = \App\Models\PurchaseOrder::whereIn('status', ['SENT', 'PENDING'])->count();
                    @endphp
                    @if($pendingPoBadgeCount > 0)
                        <span class="badge bg-warning text-dark ms-auto font-monospace">{{ $pendingPoBadgeCount }}</span>
                    @endif
                </a>
            </li>

            <li class="sidebar-item">
                <a href="#" class="sidebar-link">
                    <i class="bi bi-truck"></i>
                    <span>Suppliers</span>
                </a>
            </li>

            <li class="sidebar-item">
                <a href="#" class="sidebar-link">
                    <i class="bi bi-person-lines-fill"></i>
                    <span>Customers</span>
                </a>
            </li>

            <li class="sidebar-item">
                <a href="#" class="sidebar-link">
                    <i class="bi bi-file-earmark-bar-graph-fill"></i>
                    <span>Reports & Logs</span>
                </a>
            </li>

            <li class="sidebar-item">
                <a href="{{ route('admin.reports.gst.index') }}" class="sidebar-link {{ request()->routeIs('admin.reports.gst.*') ? 'active' : '' }}">
                    <i class="bi bi-receipt-cutoff"></i>
                    <span>GST Reports</span>
                </a>
            </li>

            <li class="sidebar-item">
                <a href="#" class="sidebar-link">
                    <i class="bi bi-percent"></i>
                    <span>Tax Reports</span>
                </a>
            </li>

            <li class="sidebar-item">
                <a href="#" class="sidebar-link">
                    <i class="bi bi-bell-fill"></i>
                    <span>Alerts & Reminders</span>
                </a>
            </li>

            <li class="sidebar-item">
                <a href="#" class="sidebar-link">
                    <i class="bi bi-gear-fill"></i>
                    <span>Settings</span>
                </a>
            </li>

            <li class="sidebar-item">
                <a href="#" class="sidebar-link">
                    <i class="bi bi-journal-check"></i>
                    <span>Audit Logs</span>
                </a>
            </li>

            <li class="sidebar-item mt-2">
                <a href="{{ route('dashboard') }}" class="sidebar-link text-warning" title="Switch to Pharmacist POS Terminal">
                    <i class="bi bi-prescription2"></i>
                    <span>Pharmacist POS View</span>
                </a>
            </li>
        </ul>

        <!-- FIXED BOTTOM USER IDENTITY & LOGOUT FOOTER -->
        <div class="sidebar-user-footer">
            <div class="user-avatar">
                {{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 1)) }}
            </div>
            <div class="overflow-hidden flex-grow-1">
                <div class="fw-bold text-white extra-small text-truncate">{{ Auth::user()->name ?? 'System Admin' }}</div>
                <div class="text-white-50 extra-small" style="font-size: 0.7rem; font-weight: 500;">{{ Auth::user()->getRoleBadgeAttribute() ?? 'Administrator' }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button type="submit" class="btn btn-link text-white-50 p-1 hover-white" title="Logout">
                    <i class="bi bi-power text-danger fs-5"></i>
                </button>
            </form>
        </div>
    </aside>

    <!-- 2. MAIN WRAPPER -->
    <div class="admin-wrapper">

        <!-- MAIN CONTENT AREA -->
        <main class="admin-content">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm mb-3" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-3" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if (session('info'))
                <div class="alert alert-info alert-dismissible fade show shadow-sm mb-3" role="alert">
                    <i class="bi bi-info-circle-fill me-2"></i> {{ session('info') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- JS Libraries -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
    @stack('modals')
    @include('partials.global_loader')
</body>
</html>
