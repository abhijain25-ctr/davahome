@extends('layouts.app')

@section('title', 'DAVAHOME Admin Control Center')

@section('content')
<style>
.admin-shell {
    background-color: #f8fafc;
    min-height: 100vh;
    padding-bottom: 24px;
}

.admin-card {
    background: #ffffff;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
}

.admin-alert-strip {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 8px 14px;
}

.admin-alert-item {
    font-size: 0.8rem;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 6px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: transform 0.15s ease;
}

.admin-alert-item:hover {
    transform: translateY(-1px);
}

.admin-kpi-card {
    background: #ffffff;
    border-left: 4px solid #16833B;
    border-radius: 8px;
    padding: 12px 16px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}

.admin-kpi-card.kpi-purple { border-left-color: #7c3aed; }
.admin-kpi-card.kpi-blue { border-left-color: #0284c7; }
.admin-kpi-card.kpi-gold { border-left-color: #f59e0b; }

.admin-table th {
    background-color: #0f172a !important;
    color: #ffffff !important;
    font-size: 0.775rem;
    font-weight: 700;
    text-transform: uppercase;
    padding: 8px 10px !important;
}

.admin-table td {
    padding: 8px 10px !important;
    font-size: 0.85rem;
    vertical-align: middle;
}
</style>

<div class="admin-shell container-fluid p-0">

    <!-- 1. DASHBOARD TITLE HEADER BANNER -->
    <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-3 shadow-sm border">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h4 class="fw-extrabold m-0 text-dark">
                    <i class="bi bi-shield-lock-fill text-success me-2"></i> DAVAHOME ADMIN CONTROL CENTER
                </h4>
                <span class="badge bg-success text-white px-3 py-1 fw-bold">
                    <i class="bi bi-person-badge me-1"></i> Administrator
                </span>
                <span class="badge bg-dark text-white font-monospace">
                    Scope: {{ strtoupper($scope === 'all' ? 'All Locations' : $scope) }}
                </span>
            </div>
            <p class="text-muted small mb-0">
                Central business, warehouse & outlet management &bull; Logged in as: <strong>{{ $user->name }}</strong>
            </p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <!-- LOCATION SCOPE SELECTOR -->
            <form method="GET" action="{{ route('dashboard') }}" id="scopeFilterForm" class="d-inline">
                <input type="hidden" name="time" value="{{ $timeFilter }}">
                <select name="scope" class="form-select form-select-sm fw-bold border-success text-success shadow-sm" style="min-width: 190px;" onchange="document.getElementById('scopeFilterForm').submit()">
                    <option value="all" {{ $scope === 'all' ? 'selected' : '' }}>[ ALL LOCATIONS ▼ ]</option>
                    <option value="warehouse" {{ $scope === 'warehouse' ? 'selected' : '' }}>Central Warehouse</option>
                    <option value="udr-001" {{ $scope === 'udr-001' ? 'selected' : '' }}>DAVAHOME Udaipur Outlet</option>
                    <option value="jpr-002" {{ $scope === 'jpr-002' ? 'selected' : '' }}>DAVAHOME Jaipur Outlet</option>
                    <option value="amd-003" {{ $scope === 'amd-003' ? 'selected' : '' }}>DAVAHOME Ahmedabad Outlet</option>
                    <option value="bsw-004" {{ $scope === 'bsw-004' ? 'selected' : '' }}>DAVAHOME Banswara Outlet</option>
                </select>
            </form>

            <!-- TIME FILTER DROPDOWN -->
            <form method="GET" action="{{ route('dashboard') }}" id="timeFilterForm" class="d-inline">
                <input type="hidden" name="scope" value="{{ $scope }}">
                <select name="time" class="form-select form-select-sm fw-bold border-secondary shadow-sm" onchange="document.getElementById('timeFilterForm').submit()">
                    <option value="today" {{ $timeFilter === 'today' ? 'selected' : '' }}>Filter: Today</option>
                    <option value="week" {{ $timeFilter === 'week' ? 'selected' : '' }}>Filter: 7 Days</option>
                    <option value="month" {{ $timeFilter === 'month' ? 'selected' : '' }}>Filter: This Month</option>
                    <option value="year" {{ $timeFilter === 'year' ? 'selected' : '' }}>Filter: This Year</option>
                </select>
            </form>

            <a href="{{ route('admin.purchase-entry') }}" class="btn btn-success btn-sm fw-bold px-3 shadow-sm" style="background-color: #16833B !important;">
                <i class="bi bi-plus-lg me-1"></i> NEW PURCHASE
            </a>
            <a href="{{ route('outlet-po.admin-index') }}" class="btn btn-dark btn-sm fw-bold px-3 shadow-sm">
                <i class="bi bi-cart-check me-1"></i> PO REQUISITIONS
            </a>
        </div>
    </div>

    <!-- ROW 1: CRITICAL ALERT STRIP -->
    <div class="admin-alert-strip d-flex align-items-center justify-content-between mb-3 shadow-sm">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="text-muted extra-small uppercase fw-bold me-2"><i class="bi bi-exclamation-triangle-fill text-warning me-1"></i> ACTION REQUIRED:</span>
            
            <a href="{{ route('outlet-po.admin-index', ['status' => 'SENT']) }}" class="admin-alert-item bg-danger-subtle text-danger border border-danger-subtle">
                🔴 <strong>{{ $pendingPoCount }}</strong> Purchase Orders Awaiting Approval
            </a>

            <a href="{{ route('reports.stock.available') }}" class="admin-alert-item bg-warning-subtle text-dark border border-warning-subtle">
                🟠 <strong>{{ $lowStockCount }}</strong> Low Stock Items
            </a>

            <a href="{{ route('reports.stock.available') }}" class="admin-alert-item bg-info-subtle text-info-emphasis border border-info-subtle">
                🟡 <strong>{{ $nearExpiryCount }}</strong> Near Expiry Batches
            </a>

            <a href="{{ route('reports.stock.available') }}" class="admin-alert-item bg-danger-subtle text-danger border border-danger-subtle">
                🔴 <strong>{{ $expiredCount }}</strong> Expired Batches
            </a>

            <a href="{{ route('outlet-po.my-orders') }}" class="admin-alert-item bg-primary-subtle text-primary border border-primary-subtle">
                🔵 <strong>{{ $pendingTransferCount }}</strong> Stock Transfers Pending Receipt
            </a>
        </div>
        <small class="text-muted font-monospace extra-small">Live Sync: {{ date('h:i A') }}</small>
    </div>

    <!-- PROMINENT NEW PURCHASE ORDER BELL BANNER NOTIFICATION -->
    @if($latestPendingPo)
        <div class="alert alert-warning border-warning shadow-sm d-flex align-items-center justify-content-between p-3 mb-3">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-warning text-dark p-2 rounded-circle fs-4 animate-bounce">
                    <i class="bi bi-bell-fill"></i>
                </div>
                <div>
                    <h6 class="m-0 fw-extrabold text-dark">NEW REQUISITION ORDER: {{ strtoupper($latestPendingPo->outlet_name_snapshot) }}</h6>
                    <span class="text-muted small">
                        Order #: <strong>{{ $latestPendingPo->order_number }}</strong> &bull; 
                        <strong>{{ $latestPendingPo->total_items }} Products</strong> ({{ $latestPendingPo->total_qty }} Units) &bull; 
                        Requested By: <strong>{{ $latestPendingPo->created_by_name }}</strong> on {{ $latestPendingPo->created_at->format('d-m-Y h:i A') }}
                    </span>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('outlet-po.show', $latestPendingPo->id) }}" class="btn btn-dark fw-bold btn-sm px-4">
                    [ VIEW ORDER ]
                </a>
                <form method="POST" action="{{ route('outlet-po.approve', $latestPendingPo->id) }}">
                    @csrf
                    <button type="submit" class="btn btn-success fw-bold btn-sm px-3" style="background-color: #16833B !important;">
                        Approve Order
                    </button>
                </form>
            </div>
        </div>
    @endif

    <!-- ROW 2: BUSINESS KPI CARDS -->
    <div class="row g-3 mb-3">
        <!-- 1. TOTAL SALES -->
        <div class="col-md-3">
            <div class="admin-kpi-card">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted extra-small uppercase fw-bold">TOTAL SALES</span>
                    <i class="bi bi-currency-rupee text-success fs-5"></i>
                </div>
                <h3 class="fw-extrabold text-dark font-monospace m-0">₹ {{ number_format($totalSalesVal, 2) }}</h3>
                <div class="d-flex align-items-center justify-content-between mt-1">
                    <span class="text-success extra-small fw-bold"><i class="bi bi-arrow-up-right me-1"></i> Verified Revenue</span>
                    <a href="{{ route('reports.sales.store-wise') }}" class="extra-small font-monospace fw-bold text-success text-decoration-none">[ VIEW SALES REPORT ]</a>
                </div>
            </div>
        </div>

        <!-- 2. TOTAL PURCHASE -->
        <div class="col-md-3">
            <div class="admin-kpi-card kpi-blue">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted extra-small uppercase fw-bold">TOTAL PURCHASES</span>
                    <i class="bi bi-cart-plus text-primary fs-5"></i>
                </div>
                <h3 class="fw-extrabold text-dark font-monospace m-0">₹ {{ number_format($totalPurchaseVal, 2) }}</h3>
                <span class="text-primary extra-small fw-bold mt-1 d-block"><i class="bi bi-box-seam me-1"></i> Inward Procurement</span>
            </div>
        </div>

        <!-- 3. NET SALES -->
        <div class="col-md-3">
            <div class="admin-kpi-card kpi-purple">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted extra-small uppercase fw-bold">NET SALES</span>
                    <i class="bi bi-graph-up-arrow text-purple fs-5"></i>
                </div>
                <h3 class="fw-extrabold text-dark font-monospace m-0">₹ {{ number_format($netSalesVal, 2) }}</h3>
                <span class="text-secondary extra-small fw-bold mt-1 d-block">Sales minus Returns</span>
            </div>
        </div>

        <!-- 4. TOTAL STOCK VALUE -->
        <div class="col-md-3">
            <div class="admin-kpi-card kpi-gold">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted extra-small uppercase fw-bold">TOTAL STOCK VALUE</span>
                    <i class="bi bi-bank text-warning fs-5"></i>
                </div>
                <h3 class="fw-extrabold text-dark font-monospace m-0">₹ {{ number_format($totalStockVal, 2) }}</h3>
                <span class="text-warning-emphasis extra-small fw-bold mt-1 d-block">Current Inventory Valuation</span>
            </div>
        </div>
    </div>

    <!-- ROW 3: OUTLET PERFORMANCE DIRECTORY -->
    <div class="admin-card overflow-hidden mb-3">
        <div class="card-header bg-dark text-white d-flex align-items-center justify-content-between py-2.5">
            <h6 class="m-0 fw-bold"><i class="bi bi-shop me-2 text-warning"></i> OUTLET PERFORMANCE DIRECTORY</h6>
            <span class="badge bg-success font-monospace">5 Active Locations</span>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle admin-table mb-0">
                <thead>
                    <tr>
                        <th>OUTLET NAME</th>
                        <th>STATE</th>
                        <th>GSTIN</th>
                        <th class="text-end">TODAY SALES</th>
                        <th class="text-end">MONTH SALES</th>
                        <th class="text-end">STOCK VALUE</th>
                        <th class="text-center">LOW STOCK</th>
                        <th class="text-center">PENDING ORDERS</th>
                        <th class="text-center">STATUS</th>
                        <th class="text-end">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($outlets as $ot)
                        <tr>
                            <td>
                                <strong class="text-dark d-block fs-6">{{ $ot['name'] }}</strong>
                                <small class="text-muted font-monospace extra-small">Code: {{ $ot['code'] }} &bull; License: {{ $ot['dl_no'] }}</small>
                            </td>
                            <td>{{ $ot['state'] }}</td>
                            <td><span class="font-monospace extra-small">{{ $ot['gstin'] }}</span></td>
                            <td class="text-end font-monospace fw-bold">₹ {{ number_format($ot['today_sales'], 2) }}</td>
                            <td class="text-end font-monospace fw-bold text-success">₹ {{ number_format($ot['month_sales'], 2) }}</td>
                            <td class="text-end font-monospace">₹ {{ number_format($ot['stock_value'], 2) }}</td>
                            <td class="text-center font-monospace fw-bold text-warning">{{ $ot['low_stock'] }}</td>
                            <td class="text-center font-monospace fw-bold text-primary">{{ $ot['pending_orders'] }}</td>
                            <td class="text-center">
                                <span class="badge bg-success px-2.5 py-1">ACTIVE</span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('dashboard', ['scope' => strtolower($ot['code'])]) }}" class="btn btn-xs btn-outline-primary fw-bold px-2 py-0.5">
                                    View Scope
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- ROW 4: WAREHOUSE CONTROL & STOCK MOVEMENT -->
    <div class="row g-3 mb-3">
        <!-- WAREHOUSE CONTROL -->
        <div class="col-md-6">
            <div class="admin-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2 border-bottom pb-2">
                    <h6 class="fw-bold m-0 text-dark"><i class="bi bi-building me-1 text-primary"></i> WAREHOUSE CONTROL</h6>
                    <span class="badge bg-light text-dark border">Central Warehouse</span>
                </div>
                <div class="row g-2 text-dark font-monospace extra-small">
                    <div class="col-6 border-end">
                        <div class="py-1">Warehouse Stock Value: <strong class="fs-6 text-success">₹ {{ number_format($warehouseStats['stock_value'], 2) }}</strong></div>
                        <div class="py-1">Available SKUs: <strong class="fs-6 text-dark">{{ $warehouseStats['available_skus'] }}</strong></div>
                        <div class="py-1">Low Stock SKUs: <strong class="fs-6 text-warning">{{ $warehouseStats['low_stock'] }}</strong></div>
                    </div>
                    <div class="col-6 ps-3">
                        <div class="py-1">Near Expiry SKUs: <strong class="fs-6 text-info">{{ $warehouseStats['near_expiry'] }}</strong></div>
                        <div class="py-1">Expired SKUs: <strong class="fs-6 text-danger">{{ $warehouseStats['expired'] }}</strong></div>
                        <div class="py-1">Pending Receipts / Dispatches: <strong class="fs-6 text-primary">{{ $warehouseStats['pending_receipts'] }} / {{ $warehouseStats['pending_dispatches'] }}</strong></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- STOCK MOVEMENT -->
        <div class="col-md-6">
            <div class="admin-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2 border-bottom pb-2">
                    <h6 class="fw-bold m-0 text-dark"><i class="bi bi-arrows-move me-1 text-success"></i> TODAY'S STOCK MOVEMENT</h6>
                    <small class="text-muted">Inter-Location Transfers</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle mb-0" style="font-size: 0.8rem;">
                        <thead class="table-light">
                            <tr>
                                <th>Movement Flow</th>
                                <th>Source</th>
                                <th>Destination</th>
                                <th class="text-center">Units</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong class="text-primary">Stock Replenishment</strong></td>
                                <td>Central Warehouse</td>
                                <td>DAVAHOME Udaipur</td>
                                <td class="text-center font-monospace fw-bold">120 Units</td>
                            </tr>
                            <tr>
                                <td><strong class="text-success">Stock Replenishment</strong></td>
                                <td>Central Warehouse</td>
                                <td>DAVAHOME Jaipur</td>
                                <td class="text-center font-monospace fw-bold">230 Units</td>
                            </tr>
                            <tr>
                                <td><strong class="text-warning">Stock Return</strong></td>
                                <td>DAVAHOME Ahmedabad</td>
                                <td>Central Warehouse</td>
                                <td class="text-center font-monospace fw-bold">40 Units</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- ROW 5: PURCHASE ORDERS CONTROL & SUPPLIER PURCHASES -->
    <div class="row g-3 mb-3">
        <!-- PURCHASE ORDERS HUB -->
        <div class="col-md-6">
            <div class="admin-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2 border-bottom pb-2">
                    <h6 class="fw-bold m-0 text-dark"><i class="bi bi-cart-check me-1 text-warning"></i> REQUISITION PURCHASE ORDERS</h6>
                    <a href="{{ route('outlet-po.admin-index') }}" class="btn btn-xs btn-outline-warning text-dark fw-bold">Manage Orders</a>
                </div>
                <div class="row g-2 text-center font-monospace my-2">
                    <div class="col">
                        <div class="p-2 border rounded bg-light">
                            <span class="extra-small text-muted d-block">NEW / SENT</span>
                            <strong class="fs-5 text-danger">{{ $poCounts['new'] }}</strong>
                        </div>
                    </div>
                    <div class="col">
                        <div class="p-2 border rounded bg-light">
                            <span class="extra-small text-muted d-block">APPROVED</span>
                            <strong class="fs-5 text-info">{{ $poCounts['approved'] }}</strong>
                        </div>
                    </div>
                    <div class="col">
                        <div class="p-2 border rounded bg-light">
                            <span class="extra-small text-muted d-block">DISPATCHED</span>
                            <strong class="fs-5 text-primary">{{ $poCounts['dispatched'] }}</strong>
                        </div>
                    </div>
                    <div class="col">
                        <div class="p-2 border rounded bg-light">
                            <span class="extra-small text-muted d-block">COMPLETED</span>
                            <strong class="fs-5 text-success">{{ $poCounts['completed'] }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SUPPLIER PURCHASES OVERVIEW -->
        <div class="col-md-6">
            <div class="admin-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2 border-bottom pb-2">
                    <h6 class="fw-bold m-0 text-dark"><i class="bi bi-truck me-1 text-primary"></i> SUPPLIER PROCUREMENT OVERVIEW</h6>
                    <a href="{{ route('purchase.history') }}" class="btn btn-xs btn-outline-primary fw-bold">Purchase History</a>
                </div>
                <div class="row g-2 text-dark font-monospace extra-small">
                    <div class="col-6 border-end">
                        <div class="py-1">Today's Purchases: <strong class="fs-6 text-dark">₹ {{ number_format($todayPurchase, 2) }}</strong></div>
                        <div class="py-1">Month's Purchases: <strong class="fs-6 text-primary">₹ {{ number_format($monthPurchase, 2) }}</strong></div>
                    </div>
                    <div class="col-6 ps-3">
                        <div class="py-1">Supplier Credit Payable: <strong class="fs-6 text-danger">₹ {{ number_format($outstandingSupplierPayable, 2) }}</strong></div>
                        <div class="py-1">Active Distributors: <strong class="fs-6 text-success">{{ $topSuppliers->count() }} Suppliers</strong></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ROW 6: GST OVERVIEW & RECENT ADMIN AUDIT TRAIL -->
    <div class="row g-3 mb-3">
        <!-- GST OVERVIEW -->
        <div class="col-md-4">
            <div class="admin-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2 border-bottom pb-2">
                    <h6 class="fw-bold m-0 text-dark"><i class="bi bi-receipt me-1 text-info"></i> GST & TAX LIABILITY</h6>
                    <a href="{{ route('reports.sales.gst-tax') }}" class="btn btn-xs btn-outline-warning text-dark fw-bold">[ VIEW GST REPORT ]</a>
                </div>
                <div class="lh-sm font-monospace extra-small">
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Output GST (Sales):</span>
                        <strong class="text-dark">₹ {{ number_format($outputGst, 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Input Tax Credit (Purchase):</span>
                        <strong class="text-success">₹ {{ number_format($inputGst, 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 my-1 bg-dark text-white px-2 rounded">
                        <span class="uppercase fw-bold">NET GST LIABILITY:</span>
                        <strong class="text-warning">₹ {{ number_format($netGstLiability, 2) }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- EXPIRY CONTROL -->
        <div class="col-md-4">
            <div class="admin-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2 border-bottom pb-2">
                    <h6 class="fw-bold m-0 text-dark"><i class="bi bi-calendar-event me-1 text-danger"></i> EXPIRY CONTROL</h6>
                    <span class="badge bg-danger-subtle text-danger border">Alerts</span>
                </div>
                <div class="lh-sm font-monospace extra-small">
                    <div class="d-flex justify-content-between py-1 border-bottom text-danger">
                        <span>Expired Batches:</span>
                        <strong>{{ $expiryBreakdown['expired'] }} Batches</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom text-warning">
                        <span>Expiring in 30 Days:</span>
                        <strong>{{ $expiryBreakdown['days_30'] }} Batches</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-bottom text-info">
                        <span>Expiring in 90 Days:</span>
                        <strong>{{ $expiryBreakdown['days_90'] }} Batches</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- RECENT AUDIT TRAIL -->
        <div class="col-md-4">
            <div class="admin-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2 border-bottom pb-2">
                    <h6 class="fw-bold m-0 text-dark"><i class="bi bi-clock-history me-1 text-secondary"></i> RECENT AUDIT TRAIL</h6>
                    <small class="text-muted">System Activity</small>
                </div>
                <div class="extra-small">
                    @foreach($recentAudit as $log)
                        <div class="mb-1 pb-1 border-bottom">
                            <strong class="text-dark d-block">{{ $log->description ?? 'Activity performed' }}</strong>
                            <small class="text-muted font-monospace">{{ date('d-m-Y h:i A', strtotime($log->created_at)) }}</small>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- ROW 7: ADMIN QUICK ACTIONS TOOLBAR -->
    <div class="admin-card p-3 bg-light border-dark">
        <div class="d-flex align-items-center justify-content-between">
            <strong class="text-dark uppercase fs-7"><i class="bi bi-lightning-charge-fill text-warning me-1"></i> ADMIN QUICK ACTIONS:</strong>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('admin.purchase-entry') }}" class="btn btn-sm btn-success fw-bold px-3">
                    + PURCHASE ENTRY
                </a>
                <a href="{{ route('outlet-po.admin-index') }}" class="btn btn-sm btn-primary fw-bold px-3">
                    + VIEW PURCHASE ORDERS
                </a>
                <a href="{{ route('purchase.history') }}" class="btn btn-sm btn-outline-dark fw-bold px-3">
                    + PURCHASE HISTORY
                </a>
                <a href="{{ route('masters.products') }}" class="btn btn-sm btn-outline-secondary fw-bold px-3">
                    + ADD PRODUCT
                </a>
                <a href="{{ route('masters.suppliers') }}" class="btn btn-sm btn-outline-secondary fw-bold px-3">
                    + ADD SUPPLIER
                </a>
                <a href="{{ route('reports.stock.available') }}" class="btn btn-sm btn-outline-info fw-bold px-3">
                    + STOCK REPORTS
                </a>
            </div>
        </div>
    </div>

</div>
@endsection
