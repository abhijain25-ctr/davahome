<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'DAVAHOME Pharmacist Panel')</title>
    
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
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 & Icons CDN -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Vite Assets -->
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @stack('styles')

    <style>
        :root {
            --bs-font-sans-serif: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif !important;
            --bs-body-font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif !important;
            --pharma-sidebar-width: 240px;
            --pharma-sidebar-collapsed-width: 64px;
            --pharma-header-height: 44px;
            --pharma-green-dark: #0A3C23;
            --pharma-green-hover: #125433;
            --pharma-green-active: #0D472B;
            --pharma-accent-green: #16833B;
            --pharma-bg: #F3F4F6;
            --pharma-border: #E5E7EB;
        }

        *, body, html, button, input, select, textarea, span, p, div, td, th, h1, h2, h3, h4, h5, h6, label, a, .btn, .badge, .form-control, .form-select, .table, .modal-content, .card, .dropdown-menu {
            font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif !important;
        }

        .font-monospace {
            font-family: 'JetBrains Mono', 'Segoe UI Mono', monospace !important;
        }

        input[type=number]::-webkit-inner-spin-button, 
        input[type=number]::-webkit-outer-spin-button { 
            -webkit-appearance: none; 
            margin: 0; 
        }
        input[type=number] {
            -moz-appearance: textfield;
        }

        /* ---------------------------------------------------- */
        /* PHARMACIST APP SHELL LAYOUT STYLES                  */
        /* ---------------------------------------------------- */
        body.pharma-app-shell {
            background-color: var(--pharma-bg, #F3F4F6);
            color: #1F2937;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: block !important;
            overflow-x: hidden !important;
            overflow-y: auto !important;
            width: 100% !important;
        }

        body.pharma-app-shell.is-dashboard-route {
            background: linear-gradient(rgba(10, 60, 35, 0.45), rgba(4, 47, 46, 0.65)), url('/assets/images/pharmacy_desktop_bg.jpg') center/cover no-repeat fixed, #0A3C23 !important;
        }

        /* ---------------------------------------------------- */
        /* REPORTS SECTION — DAVAHOME GREEN BRANDED BACKGROUND  */
        /* ---------------------------------------------------- */
        body.pharma-app-shell.is-reports-route {
            background-color: #f0fdf4 !important;
            background-image: linear-gradient(180deg, #e6f4ea 0%, #f0fdf4 250px, #f4fbf7 100%) !important;
            background-attachment: fixed !important;
        }

        body.is-reports-route .gst-report-shell,
        body.is-reports-route .store-wise-report-shell,
        body.is-reports-route .store-performance-report-shell,
        body.is-reports-route .stock-audit-container {
            background-color: transparent !important;
            background: transparent !important;
        }

        /* Header Containers on Reports Pages */
        body.is-reports-route .reports-header-card,
        body.is-reports-route .dh-reports-header,
        body.is-reports-route .container-fluid > .bg-white.border:first-child,
        body.is-reports-route .container-fluid > div:first-child.bg-white {
            background: linear-gradient(135deg, #ffffff 0%, #f4fbf7 50%, #e6f4ea 100%) !important;
            border: 1px solid #dcfce7 !important;
            border-left: 4px solid #16833B !important;
            box-shadow: 0 4px 12px rgba(22, 131, 59, 0.06) !important;
        }

        /* Ensure report cards and content containers stay clean white */
        body.is-reports-route .category-overview-card,
        body.is-reports-route .gst-report-card,
        body.is-reports-route .stock-report-card,
        body.is-reports-route .customer-report-card,
        body.is-reports-route .report-card {
            background-color: #ffffff;
        }

        /* Maintain Approved Deep Navy Hover on Directory Cards */
        body.is-reports-route .category-overview-card:hover,
        body.is-reports-route .gst-report-card:hover,
        body.is-reports-route .stock-report-card:hover,
        body.is-reports-route .customer-report-card:hover {
            background-color: #0F1B33 !important;
        }

        /* 1. LEFT PHARMACIST SIDEBAR DRAWER */
        .pharma-sidebar {
            width: var(--pharma-sidebar-width) !important;
            min-width: var(--pharma-sidebar-width) !important;
            max-width: var(--pharma-sidebar-width) !important;
            background-color: var(--pharma-green-dark);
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

        body.sidebar-open .pharma-sidebar {
            transform: translateX(0) !important;
        }

        /* 2. SIDEBAR BACKDROP OVERLAY */
        .pharma-sidebar-backdrop {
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

        body.sidebar-open .pharma-sidebar-backdrop {
            opacity: 1;
            visibility: visible;
        }

        .pharma-sidebar-brand {
            padding: 16px 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            min-height: 78px;
            box-sizing: border-box;
            position: relative;
        }

        .pharma-sidebar-brand img {
            max-width: 170px !important;
            width: auto !important;
            height: auto !important;
            max-height: 48px !important;
            object-fit: contain;
        }

        .pharma-sidebar-menu {
            list-style: none;
            padding: 12px 10px;
            margin: 0;
            flex-grow: 1;
            overflow-y: auto;
        }

        .pharma-sidebar-item {
            margin-bottom: 3px;
        }

        .pharma-sidebar-link {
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

        .pharma-sidebar-link:hover {
            color: #ffffff !important;
            background-color: var(--pharma-green-hover);
        }

        .pharma-sidebar-link.active {
            color: #ffffff !important;
            background-color: var(--pharma-green-active);
            font-weight: 700;
            box-shadow: inset 3px 0 0 #34D399;
        }

        .pharma-sidebar-link i {
            font-size: 1.1rem;
            opacity: 0.9;
            flex-shrink: 0;
            width: 20px;
            text-align: center;
        }

        .pharma-sidebar-user-footer {
            padding: 14px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            background-color: rgba(0, 0, 0, 0.2);
        }

        .pharma-sidebar-outlet-card {
            padding: 10px 12px;
            margin: 10px 10px 4px 10px;
            background-color: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            box-sizing: border-box;
        }

        /* 3. TOP HEADER & MAIN WORKSPACE WRAPPER */
        .pharma-wrapper {
            margin-left: 0 !important;
            width: 100% !important;
            min-width: 0 !important;
            display: flex !important;
            flex-direction: column !important;
            min-height: 100vh !important;
            box-sizing: border-box !important;
        }

        .pharma-top-header {
            height: 48px !important;
            background-color: #0f172a !important;
            border-bottom: 1px solid #1e293b !important;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 22px !important;
            position: sticky;
            top: 0;
            z-index: 1030;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
            width: 100% !important;
            box-sizing: border-box !important;
            flex-shrink: 0;
        }

        .pharma-toggle-btn {
            background: transparent;
            border: none;
            color: #4B5563;
            font-size: 1.25rem;
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.15s ease;
        }

        .pharma-toggle-btn:hover {
            background-color: #F3F4F6;
            color: #111827;
        }

        .pharma-workspace {
            padding: 1rem 1.25rem 30px 1.25rem;
            flex: 1 1 auto !important;
            width: 100% !important;
            max-width: 100% !important;
            min-width: 0 !important;
            box-sizing: border-box !important;
        }

        body.route-pos-billing .pharma-workspace {
            padding: 0 !important;
            margin: 0 !important;
            flex: 1 1 0px !important;
            min-height: 0 !important;
            height: 100vh !important;
            max-height: 100vh !important;
            display: flex !important;
            flex-direction: column !important;
            overflow: hidden !important;
        }

        /* ---------------------------------------------------- */
        /* GLOBAL PHARMACY LOADER OVERRIDES                     */
        /* ---------------------------------------------------- */
        .dh-loader-wrapper.full-page {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            background: rgba(4, 47, 46, 0.78) !important;
            backdrop-filter: blur(5px) !important;
            -webkit-backdrop-filter: blur(5px) !important;
            z-index: 9999999 !important;
        }

        /* Modal backdrop fix */
        .modal-backdrop {
            z-index: 100000 !important;
        }
        .modal {
            z-index: 100005 !important;
        }
    </style>

    <script>
        window.openSidebar = function() {
            document.body.classList.add('sidebar-open');
        };

        window.closeSidebar = function() {
            document.body.classList.remove('sidebar-open');
        };

        window.toggleSidebar = function() {
            if (document.body.classList.contains('sidebar-open')) {
                window.closeSidebar();
            } else {
                window.openSidebar();
            }
        };

        window.addEventListener('DOMContentLoaded', function() {
            // Default state: CLOSED on fresh load
            document.body.classList.remove('sidebar-open');

            // Global ESC key listener
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' || e.key === 'Esc' || e.keyCode === 27) {
                    window.closeSidebar();
                }
            });
        });

        window.goBackInApp = function() {
            window.location.href = "{{ route('dashboard') }}";
        };
    </script>
</head>
<body class="pharma-app-shell {{ request()->routeIs('dashboard') ? 'is-dashboard-route' : '' }} {{ request()->routeIs('billing.index') || request()->routeIs('sale-invoice.*') || request()->routeIs('billing.new') ? 'route-pos-billing' : '' }} {{ request()->routeIs('reports.*') || request()->routeIs('purchase.reports.*') || request()->routeIs('purchase.history') || request()->is('reports*') || request()->is('purchase/reports*') ? 'is-reports-route' : '' }}">

    <!-- UNIFIED DAVAHOME GLOBAL PHARMACY LOADER -->
    @include('partials.global_loader')

    <!-- SIDEBAR BACKDROP OVERLAY -->
    <div class="pharma-sidebar-backdrop" onclick="closeSidebar()"></div>

    <!-- 1. LEFT PHARMACIST SIDEBAR DRAWER -->
    <aside class="pharma-sidebar">
        <div class="pharma-sidebar-brand">
            <x-app-logo variant="header" width="165px" />
            <button class="pharma-toggle-btn text-white position-absolute end-0 me-2" onclick="closeSidebar()" title="Close Sidebar (✕)">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <!-- COMPACT OUTLET IDENTITY CARD -->
        @php
            $navUser = Auth::user();
            $navOutlet = $navUser && $navUser->outlet_id ? \App\Models\Outlet::find($navUser->outlet_id) : null;
            $navOutletName = $navOutlet ? $navOutlet->store_name : \App\Models\Setting::get('store_name', 'DAVAHOME Central');
            $navOutletCode = $navOutlet ? $navOutlet->store_code : \App\Models\Setting::get('store_code', 'DAV-UDR-001');
            $navOutletId = $navUser ? ($navUser->outlet_id ?: 1) : 1;
            $navUnread = \App\Models\Notification::where('outlet_id', $navOutletId)->where('is_read', false)->count();
        @endphp
        <div class="pharma-sidebar-outlet-card">
            <div class="d-flex align-items-center justify-content-between text-white fw-bold mb-1" style="font-size: 0.775rem;">
                <div>
                    <i class="bi bi-shop text-warning me-1"></i> {{ $navOutletName }}
                </div>
                @if($navUnread > 0)
                    <a href="{{ route('pharmacist.cash.index') }}" class="badge bg-danger text-white text-decoration-none" title="{{ $navUnread }} unread notifications">
                        <i class="bi bi-bell-fill me-1"></i> {{ $navUnread }}
                    </a>
                @endif
            </div>
            <div class="extra-small" style="font-size: 0.675rem; color: #D1D5DB; line-height: 1.25;">
                <span>Store Code:</span> <strong class="text-white font-monospace">{{ $navOutletCode }}</strong>
            </div>
        </div>

        <ul class="pharma-sidebar-menu">
            <!-- 1. Dashboard -->
            <li class="pharma-sidebar-item">
                <a href="{{ route('dashboard') }}" class="pharma-sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <!-- 2. POS Billing -->
            <li class="pharma-sidebar-item">
                <a href="{{ route('billing.index') }}" class="pharma-sidebar-link {{ request()->routeIs('billing.*') ? 'active' : '' }}">
                    <i class="bi bi-calculator"></i>
                    <span>POS Billing</span>
                </a>
            </li>

            <!-- 3. Inventory & Stock -->
            <li class="pharma-sidebar-item">
                <a href="{{ route('inventory.index') }}" class="pharma-sidebar-link {{ request()->routeIs('inventory.*') ? 'active' : '' }}">
                    <i class="bi bi-boxes"></i>
                    <span>Inventory & Stock</span>
                </a>
            </li>

            <!-- 4. Purchase Order -->
            <li class="pharma-sidebar-item">
                <a href="{{ route('outlet-po.index') }}" class="pharma-sidebar-link {{ request()->routeIs('outlet-po.*') ? 'active' : '' }}">
                    <i class="bi bi-cart-check"></i>
                    <span>Purchase Order</span>
                </a>
            </li>

            <!-- 5. Shortbook -->
            <li class="pharma-sidebar-item">
                <a href="{{ route('shortbook.index') }}" class="pharma-sidebar-link {{ request()->routeIs('shortbook.*') ? 'active' : '' }}">
                    <i class="bi bi-book-half text-warning"></i>
                    <span>Shortbook</span>
                </a>
            </li>

            <!-- 6. Cash Management -->
            <li class="pharma-sidebar-item">
                <a href="{{ route('pharmacist.cash.index') }}" class="pharma-sidebar-link {{ request()->routeIs('pharmacist.cash.*') ? 'active' : '' }}">
                    <i class="bi bi-wallet2 text-success"></i>
                    <span>Cash Management</span>
                </a>
            </li>

            <!-- 7. Home Delivery -->
            <li class="pharma-sidebar-item">
                <a href="{{ Auth::user() && Auth::user()->isRider() ? route('rider.deliveries') : route('deliveries.index') }}" class="pharma-sidebar-link {{ request()->routeIs('deliveries.*') || request()->routeIs('rider.*') ? 'active' : '' }}">
                    <i class="bi bi-truck text-emerald-400"></i>
                    <span>Home Delivery</span>
                </a>
            </li>

            <!-- 7. Reports & Logs -->
            <li class="pharma-sidebar-item">
                <a href="{{ route('reports.index') }}" class="pharma-sidebar-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <i class="bi bi-graph-up-arrow"></i>
                    <span>Reports & Logs</span>
                </a>
            </li>

            <!-- 8. Masters -->
            <li class="pharma-sidebar-item">
                <a href="{{ route('masters.doctors') }}" class="pharma-sidebar-link {{ request()->routeIs('masters.*') ? 'active' : '' }}">
                    <i class="bi bi-folder2-open"></i>
                    <span>Masters</span>
                </a>
            </li>
        </ul>

        <!-- Sidebar Bottom POS Logout Footer -->
        <div class="pharma-sidebar-user-footer">
            <form action="{{ route('logout') }}" method="POST" class="w-100 m-0">
                @csrf
                <button type="submit" class="btn w-100 d-flex align-items-center justify-content-center gap-2 py-2 text-white fw-bold shadow-sm" style="background-color: rgba(220, 38, 38, 0.25); border: 1px solid rgba(239, 68, 68, 0.4); border-radius: 8px; font-size: 0.875rem; letter-spacing: 0.5px;">
                    <i class="bi bi-power text-danger fs-5"></i>
                    <span>POS LOGOUT</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- 2. RIGHT MAIN WRAPPER (CONTENT WORKSPACE) -->
    <div class="pharma-wrapper">
        
        <!-- Main Workspace Area -->
        <main class="pharma-workspace">
            @yield('content')
        </main>

    </div>

    <!-- ACTIVE MINIMIZED BILLS MODAL -->
    <div class="modal fade" id="activeBillsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-window-stack text-warning me-2"></i> Active Minimized Billing Workspaces</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3" id="activeBillsModalBody">
                    <p class="text-muted extra-small">No active minimized billing workspaces.</p>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
